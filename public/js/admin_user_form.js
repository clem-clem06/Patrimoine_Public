document.addEventListener('DOMContentLoaded', function() {

    const formUser = document.getElementById('form-admin-user');
    const btnPreSubmit = document.getElementById('btn-pre-submit');
    const btnFinalSubmit = document.getElementById('btn-final-submit');
    const btnHiddenTrigger = document.getElementById('btn-hidden-modal-trigger');
    const flashContainer = document.getElementById('flash-messages-container');

    // Fonction pour afficher une bannière rouge en cas d'erreur
    const showFlashError = (message) => {
        if (!flashContainer) return;
        const errorHtml = `
            <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
                <i class="fas fa-exclamation-triangle me-2"></i>
                ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        `;
        flashContainer.innerHTML = errorHtml + flashContainer.innerHTML;
        window.scrollTo({ top: 0, behavior: 'smooth' });
    };

    if (formUser && btnPreSubmit && btnHiddenTrigger) {
        btnPreSubmit.addEventListener('click', function(event) {
            event.preventDefault(); // On bloque l'envoi immédiat

            let hasErrors = false;

            // 1. Vérification de l'identifiant (Ne doit pas être vide)
            const inputIdentifiant = document.getElementById('input-identifiant');
            if (!inputIdentifiant.value.trim()) {
                hasErrors = true;
                inputIdentifiant.classList.add('is-invalid');
                inputIdentifiant.addEventListener('input', function() { this.classList.remove('is-invalid'); }, {once: true});
            }

            // 2. Vérification du mot de passe (Obligatoire uniquement à la création)
            const inputPassword = document.getElementById('input-password');
            if (inputPassword.hasAttribute('required') && !inputPassword.value.trim()) {
                hasErrors = true;
                inputPassword.classList.add('is-invalid');
                inputPassword.addEventListener('input', function() { this.classList.remove('is-invalid'); }, {once: true});
            }

            // 3. Verdict
            if (hasErrors) {
                showFlashError("<strong>Formulaire incomplet.</strong><br>Veuillez remplir les champs obligatoires encadrés en rouge.");
            } else {
                // Tout est bon : on déclenche l'ouverture de la modale de confirmation !
                btnHiddenTrigger.click();
            }
        });
    }

    // Gestion du bouton final DANS la modale
    if (btnFinalSubmit && formUser) {
        btnFinalSubmit.addEventListener('click', function() {
            // Petit effet visuel pour montrer que ça charge
            this.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Traitement...';
            this.classList.add('disabled');

            // On envoie le formulaire au serveur PHP
            formUser.submit();
        });
    }
});
