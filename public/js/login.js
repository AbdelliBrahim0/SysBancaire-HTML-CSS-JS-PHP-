// Initialisation au chargement de la page
document.addEventListener('DOMContentLoaded', function() {
    initializeLoginPage();
    setupFormValidation();
    setupAnimations();
});

// Initialisation de la page de login
function initializeLoginPage() {
    // Animation d'entrée de la page
    document.body.style.opacity = '0';
    document.body.style.transition = 'opacity 0.8s ease-in';
    
    setTimeout(() => {
        document.body.style.opacity = '1';
    }, 100);
    
    // Focus automatique sur le premier champ
    const firstInput = document.querySelector('input[name="email"]');
    if (firstInput) {
        setTimeout(() => {
            firstInput.focus();
        }, 1000);
    }
    
    // Gestion des labels flottants
    setupFloatingLabels();
    
    // Effet de particules sur les formes flottantes
    animateFloatingShapes();
}

// Configuration des labels flottants
function setupFloatingLabels() {
    const inputs = document.querySelectorAll('.input-container input');
    
    inputs.forEach(input => {
        // Vérifier si le champ a une valeur au chargement
        if (input.value.trim() !== '') {
            const label = input.nextElementSibling;
            if (label && label.tagName === 'LABEL') {
                label.style.transform = 'translateY(-2.5rem) scale(0.85)';
                label.style.color = 'var(--accent-color)';
            }
        }
        
        // Événements pour les animations des labels
        input.addEventListener('focus', function() {
            const label = this.nextElementSibling;
            const icon = this.previousElementSibling;
            
            if (label && label.tagName === 'LABEL') {
                label.style.transform = 'translateY(-2.5rem) scale(0.85)';
                label.style.color = 'var(--accent-color)';
            }
            
            if (icon && icon.classList.contains('input-icon')) {
                icon.style.color = 'var(--accent-color)';
                icon.style.transform = 'scale(1.1)';
            }
        });
        
        input.addEventListener('blur', function() {
            const label = this.nextElementSibling;
            const icon = this.previousElementSibling;
            
            if (this.value.trim() === '') {
                if (label && label.tagName === 'LABEL') {
                    label.style.transform = 'translateY(-50%)';
                    label.style.color = 'var(--text-gray)';
                }
            }
            
            if (icon && icon.classList.contains('input-icon')) {
                icon.style.color = 'var(--text-gray)';
                icon.style.transform = 'scale(1)';
            }
        });
    });
}

// Validation du formulaire
function setupFormValidation() {
    const form = document.querySelector('.login-form');
    const emailInput = document.querySelector('input[name="email"]');
    const passwordInput = document.querySelector('input[name="password"]');
    const submitButton = document.querySelector('.login-button');
    
    // Validation en temps réel
    emailInput.addEventListener('input', validateForm);
    passwordInput.addEventListener('input', validateForm);
    
    // Soumission du formulaire
    form.addEventListener('submit', function(e) {
        if (!validateForm()) {
            e.preventDefault();
            showError('Veuillez remplir tous les champs correctement.');
            return;
        }
        
        // Animation de chargement
        showLoadingState();
    });
    
    function validateForm() {
        const email = emailInput.value.trim();
        const password = passwordInput.value.trim();
        
        const isValid = email.length > 0 && password.length > 0;
        
        // Mise à jour de l'état du bouton
        if (isValid) {
            submitButton.classList.add('valid');
            submitButton.disabled = false;
        } else {
            submitButton.classList.remove('valid');
            submitButton.disabled = false; // Garder activé pour afficher les erreurs
        }
        
        return isValid;
    }
}

// Affichage de l'état de chargement
function showLoadingState() {
    const button = document.querySelector('.login-button');
    const buttonText = button.querySelector('.button-text');
    const buttonLoader = button.querySelector('.button-loader');
    
    button.disabled = true;
    button.style.pointerEvents = 'none';
    buttonText.style.display = 'none';
    buttonLoader.style.display = 'block';
    
    // Simulation du temps de traitement
    setTimeout(() => {
        // Le formulaire sera soumis naturellement
    }, 1000);
}

// Basculer la visibilité du mot de passe
function togglePassword() {
    const passwordInput = document.querySelector('input[name="password"]');
    const toggleButton = document.querySelector('.password-toggle i');
    
    if (passwordInput.type === 'password') {
        passwordInput.type = 'text';
        toggleButton.classList.remove('fa-eye');
        toggleButton.classList.add('fa-eye-slash');
    } else {
        passwordInput.type = 'password';
        toggleButton.classList.remove('fa-eye-slash');
        toggleButton.classList.add('fa-eye');
    }
    
    // Animation du bouton
    toggleButton.style.transform = 'scale(1.2)';
    setTimeout(() => {
        toggleButton.style.transform = 'scale(1)';
    }, 150);
}

// Animation des formes flottantes
function animateFloatingShapes() {
    const shapes = document.querySelectorAll('.shape');
    
    shapes.forEach((shape, index) => {
        // Animation de mouvement aléatoire
        setInterval(() => {
            const randomX = Math.random() * 20 - 10;
            const randomY = Math.random() * 20 - 10;
            const randomRotation = Math.random() * 360;
            
            shape.style.transform = `translate(${randomX}px, ${randomY}px) rotate(${randomRotation}deg)`;
        }, 3000 + index * 500);
        
        // Effet de pulsation
        shape.addEventListener('mouseenter', function() {
            this.style.transform += ' scale(1.2)';
            this.style.background = 'rgba(255, 215, 0, 0.2)';
        });
        
        shape.addEventListener('mouseleave', function() {
            this.style.transform = this.style.transform.replace(' scale(1.2)', '');
            this.style.background = 'rgba(255, 255, 255, 0.1)';
        });
    });
}

// Configuration des animations
function setupAnimations() {
    // Animation de la carte au survol
    const loginCard = document.querySelector('.login-card');
    
    loginCard.addEventListener('mouseenter', function() {
        this.style.transform = 'translateY(-5px) scale(1.02)';
    });
    
    loginCard.addEventListener('mouseleave', function() {
        this.style.transform = 'translateY(0) scale(1)';
    });
    
    // Animation des comptes de démonstration
    const demoAccounts = document.querySelectorAll('.demo-account');
    
    demoAccounts.forEach(account => {
        account.addEventListener('click', function() {
            const credentials = this.querySelector('.account-credentials');
            const emailInput = document.querySelector('input[name="email"]');
            const passwordInput = document.querySelector('input[name="password"]');
            
            // Remplir automatiquement les champs
            if (credentials.textContent.includes('Admin')) {
                emailInput.value = 'Admin';
                passwordInput.value = 'Admin';
            }
            
            // Animation de remplissage
            emailInput.style.background = '#e6fffa';
            passwordInput.style.background = '#e6fffa';
            
            setTimeout(() => {
                emailInput.style.background = '#ffffff';
                passwordInput.style.background = '#ffffff';
            }, 1000);
            
            // Déclencher les événements pour les labels
            emailInput.dispatchEvent(new Event('input'));
            passwordInput.dispatchEvent(new Event('input'));
            
            // Animation de succès
            this.style.background = '#e6fffa';
            this.style.borderColor = 'var(--success-color)';
            
            setTimeout(() => {
                this.style.background = '#f7fafc';
                this.style.borderColor = '#e2e8f0';
            }, 1500);
        });
    });
    
    // Effet de ripple sur le bouton
    const loginButton = document.querySelector('.login-button');
    
    loginButton.addEventListener('click', function(e) {
        const ripple = this.querySelector('.button-ripple');
        const rect = this.getBoundingClientRect();
        const size = Math.max(rect.width, rect.height);
        const x = e.clientX - rect.left - size / 2;
        const y = e.clientY - rect.top - size / 2;
        
        ripple.style.width = ripple.style.height = size + 'px';
        ripple.style.left = x + 'px';
        ripple.style.top = y + 'px';
        ripple.style.opacity = '1';
        
        setTimeout(() => {
            ripple.style.opacity = '0';
        }, 600);
    });
}

// Afficher le modal d'aide
function showHelp() {
    const modal = document.getElementById('helpModal');
    modal.style.display = 'block';
    
    // Animation d'ouverture
    const modalContent = modal.querySelector('.modal-content');
    modalContent.style.transform = 'translate(-50%, -50%) scale(0.8)';
    modalContent.style.opacity = '0';
    
    setTimeout(() => {
        modalContent.style.transition = 'all 0.3s ease-out';
        modalContent.style.transform = 'translate(-50%, -50%) scale(1)';
        modalContent.style.opacity = '1';
    }, 10);
    
    // Fermer en cliquant à l'extérieur
    modal.addEventListener('click', function(e) {
        if (e.target === modal) {
            closeHelp();
        }
    });
}

// Fermer le modal d'aide
function closeHelp() {
    const modal = document.getElementById('helpModal');
    const modalContent = modal.querySelector('.modal-content');
    
    modalContent.style.transform = 'translate(-50%, -50%) scale(0.8)';
    modalContent.style.opacity = '0';
    
    setTimeout(() => {
        modal.style.display = 'none';
    }, 300);
}

// Afficher un message d'erreur
function showError(message) {
    // Supprimer les alertes existantes
    const existingAlerts = document.querySelectorAll('.alert');
    existingAlerts.forEach(alert => alert.remove());
    
    // Créer une nouvelle alerte
    const alert = document.createElement('div');
    alert.className = 'alert alert-error';
    alert.innerHTML = `
        <i class="fas fa-exclamation-triangle"></i>
        <span>${message}</span>
    `;
    
    // Insérer l'alerte
    const form = document.querySelector('.login-form');
    form.parentNode.insertBefore(alert, form);
    
    // Animation d'apparition
    alert.style.opacity = '0';
    alert.style.transform = 'translateY(-20px)';
    
    setTimeout(() => {
        alert.style.transition = 'all 0.3s ease-out';
        alert.style.opacity = '1';
        alert.style.transform = 'translateY(0)';
    }, 10);
    
    // Supprimer automatiquement après 5 secondes
    setTimeout(() => {
        if (alert.parentNode) {
            alert.style.opacity = '0';
            alert.style.transform = 'translateY(-20px)';
            setTimeout(() => {
                if (alert.parentNode) {
                    alert.remove();
                }
            }, 300);
        }
    }, 5000);
}

// Gestion des raccourcis clavier
document.addEventListener('keydown', function(e) {
    // Échapper pour fermer le modal
    if (e.key === 'Escape') {
        const modal = document.getElementById('helpModal');
        if (modal.style.display === 'block') {
            closeHelp();
        }
    }
    
    // Entrée pour soumettre le formulaire
    if (e.key === 'Enter' && e.target.tagName !== 'BUTTON') {
        const form = document.querySelector('.login-form');
        const submitButton = form.querySelector('.login-button');
        if (submitButton && !submitButton.disabled) {
            submitButton.click();
        }
    }
});

// Effet de parallaxe sur les éléments flottants
document.addEventListener('mousemove', function(e) {
    const mouseX = e.clientX / window.innerWidth;
    const mouseY = e.clientY / window.innerHeight;
    
    const shapes = document.querySelectorAll('.shape');
    shapes.forEach((shape, index) => {
        const speed = (index + 1) * 0.3;
        const x = (mouseX - 0.5) * speed * 30;
        const y = (mouseY - 0.5) * speed * 30;
        
        shape.style.transform += ` translate(${x}px, ${y}px)`;
    });
    
    // Effet sur le logo
    const logoCircle = document.querySelector('.logo-circle');
    if (logoCircle) {
        const x = (mouseX - 0.5) * 10;
        const y = (mouseY - 0.5) * 10;
        logoCircle.style.transform = `translate(${x}px, ${y}px)`;
    }
});

// Animation de chargement de la page
window.addEventListener('load', function() {
    // Masquer le loader si présent
    const loader = document.querySelector('.page-loader');
    if (loader) {
        loader.style.opacity = '0';
        setTimeout(() => {
            loader.remove();
        }, 500);
    }
    
    // Animation finale des éléments
    const elements = document.querySelectorAll('.login-card, .security-indicators, .back-button');
    elements.forEach((element, index) => {
        setTimeout(() => {
            element.style.animation = 'finalFadeIn 0.6s ease-out forwards';
        }, index * 200);
    });
});

// Styles d'animation supplémentaires
const additionalStyles = document.createElement('style');
additionalStyles.textContent = `
    @keyframes finalFadeIn {
        from {
            opacity: 0.8;
            transform: translateY(10px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
    
    .login-button.valid {
        background: var(--gradient-gold);
        color: var(--text-dark);
    }
    
    .input-container input:invalid {
        border-color: var(--error-color);
    }
    
    .input-container input:valid {
        border-color: var(--success-color);
    }
`;
document.head.appendChild(additionalStyles);

