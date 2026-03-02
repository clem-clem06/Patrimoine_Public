document.addEventListener('DOMContentLoaded', function() {

    // ============================================================
    // 1. MODIFICATION (Crayon)
    // ============================================================

    // --- GESTION DE LA MODALE TYPE ---
    const btnsEditType = document.querySelectorAll('.btn-edit-type');
    const formEditType = document.getElementById('form-edit-type');
    const inputTypeName = document.getElementById('input-edit-type-nom');
    const inputTypePrefix = document.getElementById('input-edit-type-prefix');

    btnsEditType.forEach(btn => {
        btn.addEventListener('click', function() {
            // Remplissage direct des champs
            inputTypeName.value = this.getAttribute('data-nom');
            inputTypePrefix.value = this.getAttribute('data-prefix');

            // Remplacement direct de l'ID dans l'URL
            const baseUrl = formEditType.getAttribute('data-base-url');
            formEditType.action = baseUrl.replace('ID_PLACEHOLDER', this.getAttribute('data-id'));
        });
    });

    // --- GESTION DE LA MODALE LOCALISATION ---
    const btnsEditLoc = document.querySelectorAll('.btn-edit-loc');
    const formEditLoc = document.getElementById('form-edit-loc');
    const inputLocName = document.getElementById('input-edit-loc-nom');

    btnsEditLoc.forEach(btn => {
        btn.addEventListener('click', function() {
            // Remplissage direct du champ
            inputLocName.value = this.getAttribute('data-nom');

            // Remplacement direct de l'ID dans l'URL
            const baseUrl = formEditLoc.getAttribute('data-base-url');
            formEditLoc.action = baseUrl.replace('ID_PLACEHOLDER', this.getAttribute('data-id'));
        });
    });


    // ============================================================
    // 2. SUPPRESSION (Croix)
    // ============================================================

    // --- GESTION DE LA MODALE SUPPRESSION TYPE ---
    const btnsDeleteType = document.querySelectorAll('.btn-delete-type');
    const confirmDeleteType = document.getElementById('btn-confirm-delete-type');
    const spanDeleteTypeNom = document.getElementById('delete-type-nom');

    btnsDeleteType.forEach(btn => {
        btn.addEventListener('click', function() {
            // On injecte directement le nom et l'URL
            spanDeleteTypeNom.textContent = this.getAttribute('data-nom');
            confirmDeleteType.href = this.getAttribute('data-url');
        });
    });

    // --- GESTION DE LA MODALE SUPPRESSION LOCALISATION ---
    const btnsDeleteLoc = document.querySelectorAll('.btn-delete-loc');
    const confirmDeleteLoc = document.getElementById('btn-confirm-delete-loc');
    const spanDeleteLocNom = document.getElementById('delete-loc-nom');

    btnsDeleteLoc.forEach(btn => {
        btn.addEventListener('click', function() {
            // On injecte directement le nom et l'URL
            spanDeleteLocNom.textContent = this.getAttribute('data-nom');
            confirmDeleteLoc.href = this.getAttribute('data-url');
        });
    });

    // ============================================================
    // 3. STATUT UTILISATEUR (Activation/Désactivation)
    // ============================================================
    const btnsToggleUser = document.querySelectorAll('.btn-toggle-user');
    const confirmToggleUser = document.getElementById('btn-confirm-toggle-user');
    const spanToggleUserNom = document.getElementById('toggle-user-nom');
    const spanToggleUserAction = document.getElementById('toggle-user-action');

    btnsToggleUser.forEach(btn => {
        btn.addEventListener('click', function() {
            // On injecte directement les attributs
            spanToggleUserNom.textContent = this.getAttribute('data-nom');
            spanToggleUserAction.textContent = this.getAttribute('data-action');
            confirmToggleUser.href = this.getAttribute('data-url');
        });
    });

});
