/**
 * Script pour gérer la modification des rôles utilisateurs
 */

document.addEventListener('DOMContentLoaded', function() {
    // Définir la fonction pour initialiser les modals
    function initializeRoleModals() {
        // Initialiser les modals Bootstrap
        const roleModals = document.querySelectorAll('.role-modal');
        roleModals.forEach(modal => {
            // Animation d'entrée améliorée
            modal.addEventListener('show.bs.modal', function() {
                setTimeout(() => {
                    const modalDialog = this.querySelector('.modal-dialog');
                    if (modalDialog) {
                        modalDialog.classList.add('modal-animation');
                    }
                }, 50);
            });
            
            // Réinitialiser l'animation à la fermeture
            modal.addEventListener('hidden.bs.modal', function() {
                const modalDialog = this.querySelector('.modal-dialog');
                if (modalDialog) {
                    modalDialog.classList.remove('modal-animation');
                }
            });
        });
        
        // Gérer les sélecteurs de rôle personnalisés
        const roleSelectors = document.querySelectorAll('.role-selector');
        roleSelectors.forEach(selector => {
            const options = selector.querySelectorAll('.role-option');
            const hiddenInput = selector.querySelector('input[type="hidden"]');
            
            if (!hiddenInput) return;
            
            options.forEach(option => {
                option.addEventListener('click', function() {
                    if (this.hasAttribute('disabled') || this.style.pointerEvents === 'none') {
                        return; // Ne rien faire si l'option est désactivée
                    }
                    
                    // Supprimer la classe active de toutes les options
                    options.forEach(opt => opt.classList.remove('active'));
                    
                    // Ajouter la classe active à l'option sélectionnée
                    this.classList.add('active');
                    
                    // Mettre à jour la valeur cachée
                    hiddenInput.value = this.dataset.value;
                    
                    console.log('Rôle sélectionné:', this.dataset.value);
                });
            });
        });
    }
    
    // Gérer la soumission du formulaire avec animation
    function initializeRoleForms() {
        const roleForms = document.querySelectorAll('.role-form');
        roleForms.forEach(form => {
            form.addEventListener('submit', function(e) {
                // Ne pas empêcher la soumission par défaut
                // e.preventDefault();
                
                // Ajouter une animation de chargement au bouton
                const submitBtn = this.querySelector('[type="submit"]');
                if (submitBtn && !submitBtn.disabled) {
                    submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Enregistrement...';
                    submitBtn.disabled = true;
                }
            });
        });
    }
    
    // Initialiser les fonctionnalités
    initializeRoleModals();
    initializeRoleForms();
    
    // Exposer les fonctions pour une utilisation externe si nécessaire
    window.roleManager = {
        initializeRoleModals,
        initializeRoleForms
    };
});
