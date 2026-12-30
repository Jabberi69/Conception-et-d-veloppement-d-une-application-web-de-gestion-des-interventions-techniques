<?php
// SMTP Debug — saves full log to smtp_raw.log
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/vendor/autoload.php';
$config = require __DIR__ . '/config/smtp.php';

$logFile = __DIR__ . '/smtp_raw.log';
file_put_contents($logFile, "=== SMTP DEBUG " . date('Y-m-d H:i:s') . " ===\n");
file_put_contents($logFile, "Host: {$config['host']}:{$config['port']} enc={$config['encryption']}\n", FILE_APPEND);
file_put_contents($logFile, "User: {$config['username']}\n", FILE_APPEND);
file_put_contents($logFile, "Pass: " . substr($config['password'],0,20) . "...\n", FILE_APPEND);
file_put_contents($logFile, "From: {$config['from_email']}\n\n", FILE_APPEND);

$mail = new PHPMailer(true);
$mail->isSMTP();
$mail->Host       = $config['host'];
$mail->Port       = (int)$config['port'];
$mail->CharSet    = 'UTF-8';
$mail->SMTPAuth   = true;
$mail->Username   = $config['username'];
$mail->Password   = $config['password'];
$mail->SMTPSecure = $config['encryption'];
$mail->AuthType   = 'LOGIN'; // Force LOGIN instead of CRAM-MD5 to avoid IP restriction
$mail->SMTPDebug  = 4;
$mail->Debugoutput = function($str, $level) use ($logFile) {
    file_put_contents($logFile, "[L{$level}] " . trim($str) . "\n", FILE_APPEND);
};
$mail->SMTPOptions = [
    'ssl' => ['verify_peer'=>false,'verify_peer_name'=>false,'allow_self_signed'=>true]
];

try {
    $mail->setFrom($config['from_email'], $config['from_name']);
    $mail->addAddress('jaberiahmed8@gmail.com', 'Ahmed');
    $mail->isHTML(true);
    $mail->Subject = 'SMTP Test';
    $mail->Body    = 'Test';
    $mail->AltBody = 'Test';
    $mail->send();
    file_put_contents($logFile, "\nRESULT: SUCCESS\n", FILE_APPEND);
    echo '<h2 style="color:green;font-family:Arial">✅ Email sent! Check jaberiahmed8@gmail.com</h2>';
} catch (Exception $e) {
    file_put_contents($logFile, "\nRESULT: FAILED — " . $mail->ErrorInfo . "\n", FILE_APPEND);
    echo '<h2 style="color:red;font-family:Arial">❌ ' . htmlspecialchars($mail->ErrorInfo) . '</h2>';
    echo '<p style="font-family:monospace">Full log written to smtp_raw.log</p>';
}
