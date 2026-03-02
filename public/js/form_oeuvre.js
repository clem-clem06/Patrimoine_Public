document.addEventListener('DOMContentLoaded', function() {

    // ============================================================
    // CONFIGURATION
    // ============================================================
    const MAX_SIZE_MO = 100; // Poids total max (Mo)
    const MAX_FILES_COUNT = 50; // Nombre max de fichiers simultanés
    const MAX_SIZE_BYTES = MAX_SIZE_MO * 1024 * 1024;

    // ============================================================
    // SÉLECTEURS
    // ============================================================
    const container = document.getElementById('images-list');
    const addButton = document.getElementById('add-image-btn');
    const massInput = document.getElementById('mass-upload-input');
    const flashContainer = document.getElementById('flash-messages-container');
    const form = container ? container.closest('form') : null;

    // ============================================================
    // FONCTIONS UTILITAIRES
    // ============================================================

    const showFlashError = (message) => {
        if (!flashContainer) return;
        const errorHtml = `
            <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2"></i>
                ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        `;
        flashContainer.innerHTML = errorHtml + flashContainer.innerHTML;
        window.scrollTo({ top: 0, behavior: 'smooth' });
    };

    // Nouvelle fonction optimisée : Calcule le poids total ET le nombre en une seule boucle
    const getFileStats = () => {
        let totalSize = 0;
        let count = 0;
        if (container) {
            container.querySelectorAll('input[type="file"]').forEach(input => {
                if (input.files && input.files.length > 0) {
                    count++;
                    totalSize += input.files[0].size;
                }
            });
        }
        return { count, totalSize };
    };

    const addImageRow = () => {
        if (!container) return null;
        const prototype = container.dataset.prototype;
        const index = container.querySelectorAll('.input-group').length;
        const newForm = prototype.replace(/__name__/g, index);
        const div = document.createElement('div');
        div.classList.add('input-group', 'mb-2');
        div.innerHTML = newForm + '<button type="button" class="btn btn-outline-danger remove-image" style="font-weight: bold; font-size: 1.2rem; line-height: 1;">&times;</button>';
        container.appendChild(div);
        return div.querySelector('input[type="file"]');
    };

    // ============================================================
    // LOGIQUE IMAGES
    // ============================================================

    if (container && addButton) {

        // 1. AJOUT MANUEL
        addButton.addEventListener('click', (e) => {
            e.preventDefault();
            // On utilise getFileStats().count
            if (getFileStats().count >= MAX_FILES_COUNT) {
                showFlashError(`<strong>Limite atteinte !</strong> Vous ne pouvez pas envoyer plus de ${MAX_FILES_COUNT} fichiers à la fois.`);
                return;
            }
            addImageRow();
        });

        // 2. AJOUT EN MASSE (Vérification DIRECTE)
        if (massInput) {
            massInput.addEventListener('change', function() {
                const newFiles = this.files;
                if (newFiles.length === 0) return;

                // On récupère les stats actuelles
                const stats = getFileStats();

                // A. Vérif du NOMBRE de fichiers
                if ((stats.count + newFiles.length) > MAX_FILES_COUNT) {
                    showFlashError(`<strong>Trop de fichiers !</strong><br>La limite est de ${MAX_FILES_COUNT} fichiers. Vous essayez d'en mettre ${stats.count + newFiles.length}.`);
                    this.value = '';
                    return;
                }

                // B. Vérif du POIDS TOTAL
                let newFilesSize = 0;
                for (let i = 0; i < newFiles.length; i++) newFilesSize += newFiles[i].size;
                const finalTotalSize = stats.totalSize + newFilesSize;

                if (finalTotalSize > MAX_SIZE_BYTES) {
                    showFlashError(`<strong>Trop lourd !</strong> Le total dépasse ${MAX_SIZE_MO}Mo.`);
                    this.value = '';
                    return;
                }

                // C. NETTOYAGE : On supprime TOUTES les lignes vides existantes
                const existingInputs = container.querySelectorAll('input[type="file"]');
                existingInputs.forEach(input => {
                    if (input.files.length === 0) {
                        input.closest('.input-group').remove();
                    }
                });

                // D. On ajoute les nouvelles lignes
                for (let i = 0; i < newFiles.length; i++) {
                    const newInput = addImageRow();
                    if (newInput) {
                        const dt = new DataTransfer();
                        dt.items.add(newFiles[i]);
                        newInput.files = dt.files;
                    }
                }
                this.value = '';
            });
        }

        // 3. SUPPRESSION
        container.addEventListener('click', (e) => {
            const btn = e.target.closest('.remove-image');
            if (btn) {
                e.preventDefault();
                btn.closest('.input-group').remove();
            }
        });

        // Auto-start
        if (container.children.length === 0) addButton.click();
    }

    // ============================================================
    // GESTION DES IMAGES EXISTANTES (SUPPRESSION BDD)
    // ============================================================
    // Seulement utile pour la page d'édition, mais ne gêne pas sur la page création
    document.querySelectorAll('.delete-photo-checkbox').forEach(function(checkbox) {
        checkbox.addEventListener('change', function() {
            let card = this.closest('.photo-existante-card');
            if(this.checked) {
                card.style.opacity = '0.5';
                card.style.border = '2px solid #dc3545'; // Rouge
            } else {
                card.style.opacity = '1';
                card.style.border = 'none';
            }
        });
    });

    // ============================================================
    // VALIDATION GLOBALE DU FORMULAIRE (IMAGES + CHAMPS REQUIS)
    // ============================================================
    if (form) {
        // Désactive la validation HTML5 par défaut
        form.setAttribute('novalidate', 'novalidate');

        // 1. On crée une fonction de validation indépendante
        const validateForm = () => {
            let hasErrors = false;
            let firstErrorField = null;

            // Vérification des images vides
            if (container) {
                const fileInputs = container.querySelectorAll('input[type="file"]');
                fileInputs.forEach(input => {
                    if (input.files.length === 0) {
                        hasErrors = true;
                        input.classList.add('is-invalid');
                        input.addEventListener('change', function() { this.classList.remove('is-invalid'); }, {once: true});
                    }
                });
            }

            // Vérification des champs requis
            const requiredFields = form.querySelectorAll('input[required], select[required], textarea[required]');
            requiredFields.forEach(field => {
                if (!field.value.trim()) {
                    hasErrors = true;
                    field.classList.add('is-invalid');
                    field.addEventListener('input', function() {
                        if(this.value.trim()) this.classList.remove('is-invalid');
                    });
                    if (!firstErrorField) firstErrorField = field;
                }
            });

            // Vérification poids final
            if (getFileStats().totalSize > MAX_SIZE_BYTES) {
                hasErrors = true;
                showFlashError(`<strong>Fichiers trop lourds !</strong> Limite de ${MAX_SIZE_MO} Mo dépassée.`);
            }

            // Conclusion
            if (hasErrors) {
                showFlashError("<strong>Formulaire incomplet ou incorrect.</strong><br>Veuillez vérifier les champs encadrés en rouge.");
                if (firstErrorField) {
                    firstErrorField.scrollIntoView({behavior: 'smooth', block: 'center'});
                    firstErrorField.focus();
                }
                return false; // Il y a des erreurs
            }
            return true; // Tout est parfait !
        };


        // ----------------------------------------------------
        // SCÉNARIO A : Page CRÉATION (Le bouton est un type="submit")
        // ----------------------------------------------------
        form.addEventListener('submit', function(event) {
            // Si la modale est en train de forcer l'envoi (Page Edit), on laisse passer
            if (form.dataset.isSubmitting === 'true') return;

            // Sinon on valide le formulaire
            if (!validateForm()) {
                event.preventDefault(); // Bloque l'envoi car il y a des erreurs
            }
        });

        // ----------------------------------------------------
        // SCÉNARIO B : Page ÉDITION (Bouton jaune + Modale de confirmation)
        // ----------------------------------------------------
        const btnPreSubmit = document.getElementById('btn-pre-submit');
        const btnHiddenTrigger = document.getElementById('btn-hidden-modal-trigger');
        const btnFinalSubmit = document.getElementById('btn-final-submit');

        // 1. Clic sur le bouton Jaune (Vérifie, puis ouvre la modale)
        if (btnPreSubmit && btnHiddenTrigger) {
            btnPreSubmit.addEventListener('click', function(event) {
                event.preventDefault();
                if (validateForm()) {
                    btnHiddenTrigger.click(); // Tout est bon, on ouvre la modale
                }
            });
        }

        // 2. Clic sur le bouton de la Modale (Envoie vraiment le formulaire)
        if (btnFinalSubmit) {
            btnFinalSubmit.addEventListener('click', function() {
                this.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Enregistrement...';
                this.classList.add('disabled');

                // On met un marqueur pour que le listener 'submit' plus haut ne bloque pas l'envoi
                form.dataset.isSubmitting = 'true';
                form.submit();
            });
        }
    }

    // ============================================================
    // GESTION DU PRÊT
    // ============================================================
    const checkboxPret = document.querySelector('.js-pret-toggle');
    const blockPret = document.getElementById('pret-fields');

    if (checkboxPret && blockPret) {
        const togglePret = () => { blockPret.style.display = checkboxPret.checked ? 'block' : 'none'; };
        checkboxPret.addEventListener('change', togglePret);
        togglePret();
    }
});
