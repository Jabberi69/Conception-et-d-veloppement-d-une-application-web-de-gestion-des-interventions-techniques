// ============================================================
// JAVASCRIPT PRINCIPAL - Tunisair Handling
// ============================================================

// Calcul automatique de la durée
function calculerDuree() {
    const dateDebut = document.getElementById('date_debut');
    const dateFin   = document.getElementById('date_fin');
    const duree     = document.getElementById('duree');

    if (dateDebut && dateFin && duree) {
        dateDebut.addEventListener('change', updateDuree);
        dateFin.addEventListener('change', updateDuree);
    }

    function updateDuree() {
        if (dateDebut.value && dateFin.value) {
            const debut = new Date(dateDebut.value);
            const fin   = new Date(dateFin.value);
            if (fin > debut) {
                const diffMs  = fin - debut;
                const diffMin = Math.floor(diffMs / 60000);
                const heures  = Math.floor(diffMin / 60);
                const minutes = diffMin % 60;
                duree.value = heures + 'h ' + (minutes > 0 ? minutes + 'min' : '');
            } else {
                duree.value = 'Date fin invalide';
            }
        }
    }
}

// Sélection priorité
function initPriorite() {
    const btns  = document.querySelectorAll('.priority-btn');
    const input = document.getElementById('priorite_input');

    btns.forEach(btn => {
        btn.addEventListener('click', () => {
            btns.forEach(b => b.classList.remove('selected'));
            btn.classList.add('selected');
            if (input) input.value = btn.dataset.value;
        });
    });
}

// Confirmation suppression
function confirmerSuppression(message) {
    return confirm(message || 'Êtes-vous sûr de vouloir supprimer cet élément ?');
}

// Confirmation escalade
function confirmerEscalade() {
    return confirm('Voulez-vous escalader cette intervention vers un niveau supérieur ?\nElle sera soumise à la validation du responsable.');
}

// Auto-hide alertes
function autoHideAlerts() {
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        setTimeout(() => {
            alert.style.opacity = '0';
            alert.style.transition = 'opacity 0.5s';
            setTimeout(() => alert.remove(), 500);
        }, 4000);
    });
}

// Init au chargement
document.addEventListener('DOMContentLoaded', () => {
    calculerDuree();
    initPriorite();
    autoHideAlerts();
});
