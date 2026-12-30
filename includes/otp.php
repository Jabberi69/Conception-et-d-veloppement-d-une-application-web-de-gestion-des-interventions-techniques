<?php
// ============================================================
// OTP HELPER — Tunisair Handling
// ============================================================
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/../vendor/autoload.php';

/**
 * Génère un code OTP à 6 chiffres, l'enregistre en DB et l'envoie par email.
 * Retourne true si envoi OK, false sinon.
 */
function genererEtEnvoyerOTP(PDO $pdo, int $user_id, string $email, string $prenom, ?string &$error_msg = null, ?string &$generated_code = null): bool
{
    // Charger la config SMTP
    $config = require __DIR__ . '/../config/smtp.php';

    // Mode développement/localhost : intercepter la destination réelle si dev_redirect_to est défini
    $original_email = $email;
    $is_localhost = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true) || PHP_SAPI === 'cli';
    $redirect_to = trim($config['dev_redirect_to'] ?? '');
    if ($is_localhost && $redirect_to !== '') {
        $email = $redirect_to;
    }

    // Vérifier si un OTP valide et non utilisé a été généré il y a moins de 60 secondes (il lui reste plus de 240 secondes sur les 300 secondes de validité)
    $stmt = $pdo->prepare("SELECT code, expires_at FROM otp_codes WHERE user_id = ? AND used = 0 ORDER BY id DESC LIMIT 1");
    $stmt->execute([$user_id]);
    $last_otp = $stmt->fetch();

    $code = '';
    $expires = '';

    if ($last_otp) {
        $expires_timestamp = strtotime($last_otp['expires_at']);
        $current_timestamp = time();
        if (($expires_timestamp - $current_timestamp) > 240) {
            $code = $last_otp['code'];
            $expires = $last_otp['expires_at'];
        }
    }

    if (empty($code)) {
        // Invalider les anciens OTP non utilisés pour ce user
        $pdo->prepare("UPDATE otp_codes SET used=1 WHERE user_id=? AND used=0")->execute([$user_id]);

        // Générer code 6 chiffres
        $code    = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $expires = date('Y-m-d H:i:s', time() + 300); // valable 5 minutes

        // Enregistrer en base
        $pdo->prepare("INSERT INTO otp_codes (user_id, code, expires_at) VALUES (?, ?, ?)")
            ->execute([$user_id, $code, $expires]);
    }

    // Exposer le code généré à l'appelant (utilisé uniquement pour le mode secours local si SMTP échoue)
    $generated_code = $code;

    // Chemin du fichier de log
    $log_file = dirname(__DIR__) . '/otp_debug.log';

    // Log du code généré (utile pour debug)
    file_put_contents(
        $log_file,
        "[" . date('Y-m-d H:i:s') . "] OTP généré pour {$prenom} ({$original_email}) [Redirigé vers {$email}] : {$code}\n",
        FILE_APPEND
    );

    // Corps de l'email HTML
    $subject  = 'Votre code de vérification — Tunisair Handling';
    if ($is_localhost && $original_email !== $email) {
        $subject = "[DEV: {$original_email}] " . $subject;
    }

    $bodyHtml = "
    <div style='font-family:Arial,sans-serif;max-width:500px;margin:auto;border:1px solid #e0e0e0;border-radius:8px;overflow:hidden;'>
      <div style='background:#003580;padding:20px 30px;'>
        <h2 style='color:#fff;margin:0;'>Tunisair Handling</h2>
      </div>
      <div style='padding:30px;'>
        <p style='font-size:16px;'>Bonjour <strong>{$prenom}</strong>,</p>
        " . ($is_localhost && $original_email !== $email ? "
        <div style='background:#FFF9E6; border:1px solid #FFE0B2; padding:10px 14px; border-radius:6px; font-size:13px; color:#B78103; margin-bottom:18px;'>
            <strong>[MODE DÉVELOPPEMENT]</strong><br>
            Cet email de test est destiné à l'utilisateur : <code>{$original_email}</code>.
        </div>" : "") . "
        <p style='font-size:15px;'>Votre code de vérification est :</p>
        <div style='text-align:center;margin:24px 0;'>
          <span style='font-size:40px;font-weight:bold;letter-spacing:12px;color:#003580;'>{$code}</span>
        </div>
        <p style='font-size:13px;color:#666;'>Ce code est valable <strong>5 minutes</strong>.<br>
        Si vous n'avez pas demandé ce code, ignorez cet email.</p>
        <hr style='border:none;border-top:1px solid #eee;margin:24px 0;'>
        <p style='font-size:12px;color:#999;text-align:center;'>Tunisair Handling — Système de gestion des interventions</p>
      </div>
    </div>";

    $bodyText = "Bonjour {$prenom},\n\n" . ($is_localhost && $original_email !== $email ? "[MODE DÉVELOPPEMENT] Destiné à : {$original_email}\n\n" : "") . "Votre code de vérification est : {$code}\n\nCe code est valable 5 minutes.\nSi vous n'avez pas demandé ce code, ignorez cet email.\n\n— Tunisair Handling";

    $mail = new PHPMailer(true);
    try {
        // ---- Serveur SMTP ----
        $mail->isSMTP();
        $mail->Host        = $config['host'];
        $mail->Port        = (int)$config['port'];
        $mail->Timeout     = (int)($config['timeout'] ?? 10);
        $mail->CharSet     = 'UTF-8';
        $mail->SMTPDebug   = 0; // 0 = off, 2 = verbose (pour debug avancé)

        if (!empty($config['encryption'])) {
            $mail->SMTPSecure = $config['encryption']; // 'tls' ou 'ssl'
        }

        if (!empty($config['username'])) {
            $mail->SMTPAuth = true;
            $mail->AuthType = 'LOGIN';
            $mail->Username = $config['username'];
            $mail->Password = $config['password'];
        } else {
            $mail->SMTPAuth = false;
        }

        // Bypass SSL certificate verification for local environments (common XAMPP/Windows issue)
        if ($is_localhost) {
            $mail->SMTPOptions = [
                'ssl' => [
                    'verify_peer'       => false,
                    'verify_peer_name'  => false,
                    'allow_self_signed' => true
                ]
            ];
        }

        // ---- Expéditeur & Destinataire ----
        $mail->setFrom($config['from_email'], $config['from_name']);
        $mail->addAddress($email, $prenom);
        $mail->addReplyTo($config['from_email'], $config['from_name']);

        // ---- Contenu ----
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $bodyHtml;
        $mail->AltBody = $bodyText;

        $mail->send();

        file_put_contents(
            $log_file,
            "[" . date('Y-m-d H:i:s') . "] ✅ Email OTP envoyé avec succès à {$email}\n",
            FILE_APPEND
        );

        return true;

    } catch (Exception $e) {
        $error_msg = $mail->ErrorInfo ?: $e->getMessage();
        file_put_contents(
            $log_file,
            "[" . date('Y-m-d H:i:s') . "] ❌ PHPMailer error pour {$email}: " . $error_msg . "\n",
            FILE_APPEND
        );
        return false;
    }
}

/**
 * Vérifie un OTP. Retourne true si valide + le marque comme utilisé.
 */
function verifierOTP(PDO $pdo, int $user_id, string $code): bool
{
    $now = date('Y-m-d H:i:s');
    $stmt = $pdo->prepare(
        "SELECT id FROM otp_codes
         WHERE user_id=? AND code=? AND used=0 AND expires_at > ?
         ORDER BY id DESC LIMIT 1"
    );
    $stmt->execute([$user_id, $code, $now]);
    $row = $stmt->fetch();

    if ($row) {
        $pdo->prepare("UPDATE otp_codes SET used=1 WHERE id=?")->execute([$row['id']]);
        return true;
    }
    return false;
}
