// Configuration des particules
particlesJS('particles-js', {
    particles: {
        number: {
            value: 80,
            density: {
                enable: true,
                value_area: 800
            }
        },
        color: {
            value: '#ffffff'
        },
        shape: {
            type: 'circle',
            stroke: {
                width: 0,
                color: '#000000'
            },
            polygon: {
                nb_sides: 5
            }
        },
        opacity: {
            value: 0.5,
            random: false,
            anim: {
                enable: false,
                speed: 1,
                opacity_min: 0.1,
                sync: false
            }
        },
        size: {
            value: 3,
            random: true,
            anim: {
                enable: false,
                speed: 40,
                size_min: 0.1,
                sync: false
            }
        },
        line_linked: {
            enable: true,
            distance: 150,
            color: '#ffffff',
            opacity: 0.4,
            width: 1
        },
        move: {
            enable: true,
            speed: 6,
            direction: 'none',
            random: false,
            straight: false,
            out_mode: 'out',
            bounce: false,
            attract: {
                enable: false,
                rotateX: 600,
                rotateY: 1200
            }
        }
    },
    interactivity: {
        detect_on: 'canvas',
        events: {
            onhover: {
                enable: true,
                mode: 'repulse'
            },
            onclick: {
                enable: true,
                mode: 'push'
            },
            resize: true
        },
        modes: {
            grab: {
                distance: 400,
                line_linked: {
                    opacity: 1
                }
            },
            bubble: {
                distance: 400,
                size: 40,
                duration: 2,
                opacity: 8,
                speed: 3
            },
            repulse: {
                distance: 200,
                duration: 0.4
            },
            push: {
                particles_nb: 4
            },
            remove: {
                particles_nb: 2
            }
        }
    },
    retina_detect: true
});

// Animation des lettres au chargement
document.addEventListener('DOMContentLoaded', function() {
    // Animation séquentielle des lettres
    const letters = document.querySelectorAll('.letter');
    letters.forEach((letter, index) => {
        letter.style.animationDelay = `${index * 0.1}s`;
    });

    // Animation des lignes de slogan
    const sloganLines = document.querySelectorAll('.slogan-line');
    sloganLines.forEach((line, index) => {
        line.style.animationDelay = `${0.5 + index * 0.3}s`;
    });

    // Animation des éléments de fonctionnalités
    const featureItems = document.querySelectorAll('.feature-item');
    featureItems.forEach((item, index) => {
        item.style.animationDelay = `${1.5 + index * 0.2}s`;
    });

    // Effet de parallaxe sur les éléments flottants
    window.addEventListener('mousemove', function(e) {
        const mouseX = e.clientX / window.innerWidth;
        const mouseY = e.clientY / window.innerHeight;
        
        const floatingElements = document.querySelectorAll('.floating-element');
        floatingElements.forEach((element, index) => {
            const speed = (index + 1) * 0.5;
            const x = (mouseX - 0.5) * speed * 50;
            const y = (mouseY - 0.5) * speed * 50;
            
            element.style.transform = `translate(${x}px, ${y}px) rotate(${x * 0.5}deg)`;
        });
    });

    // Effet de typing pour le titre
    typeWriterEffect();
    
    // Animation de pulsation pour les icônes
    animateIcons();
    
    // Effet de vague sur le bouton CTA
    addRippleEffect();
});

// Fonction de redirection vers la page de login
function redirectToLogin() {
    // Animation de sortie
    document.body.style.transition = 'opacity 0.5s ease-out';
    document.body.style.opacity = '0';
    
    setTimeout(() => {
        window.location.href = 'login.php';
    }, 500);
}

// Effet de machine à écrire pour le titre
function typeWriterEffect() {
    const words = document.querySelectorAll('.word');
    
    words.forEach((word, wordIndex) => {
        const letters = word.querySelectorAll('.letter');
        
        letters.forEach((letter, letterIndex) => {
            letter.style.opacity = '0';
            letter.style.transform = 'translateY(50px)';
            
            setTimeout(() => {
                letter.style.transition = 'all 0.6s cubic-bezier(0.68, -0.55, 0.265, 1.55)';
                letter.style.opacity = '1';
                letter.style.transform = 'translateY(0)';
            }, (wordIndex * 500) + (letterIndex * 100));
        });
    });
}

// Animation des icônes
function animateIcons() {
    const icons = document.querySelectorAll('.feature-icon i, .logo-icon');
    
    icons.forEach(icon => {
        icon.addEventListener('mouseenter', function() {
            this.style.transform = 'scale(1.2) rotate(360deg)';
            this.style.transition = 'transform 0.6s cubic-bezier(0.68, -0.55, 0.265, 1.55)';
        });
        
        icon.addEventListener('mouseleave', function() {
            this.style.transform = 'scale(1) rotate(0deg)';
        });
    });
}

// Effet de vague sur le bouton
function addRippleEffect() {
    const button = document.querySelector('.cta-button');
    
    button.addEventListener('click', function(e) {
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

// Animation de scroll fluide
function smoothScroll() {
    window.addEventListener('scroll', function() {
        const scrolled = window.pageYOffset;
        const parallax = document.querySelector('.floating-elements');
        const speed = scrolled * 0.5;
        
        if (parallax) {
            parallax.style.transform = `translateY(${speed}px)`;
        }
    });
}

// Effet de brillance sur le titre
function addShineEffect() {
    const title = document.querySelector('.main-title');
    
    setInterval(() => {
        title.style.background = 'linear-gradient(90deg, #ffd700 0%, #ffffff 50%, #ffd700 100%)';
        title.style.backgroundSize = '200% 100%';
        title.style.animation = 'shine 2s ease-in-out';
        
        setTimeout(() => {
            title.style.animation = '';
        }, 2000);
    }, 5000);
}

// Animation CSS pour l'effet de brillance
const style = document.createElement('style');
style.textContent = `
    @keyframes shine {
        0% {
            background-position: -200% 0;
        }
        100% {
            background-position: 200% 0;
        }
    }
    
    @keyframes glow {
        0%, 100% {
            text-shadow: 0 0 5px #ffd700, 0 0 10px #ffd700, 0 0 15px #ffd700;
        }
        50% {
            text-shadow: 0 0 10px #ffd700, 0 0 20px #ffd700, 0 0 30px #ffd700;
        }
    }
`;
document.head.appendChild(style);

// Initialisation des effets supplémentaires
setTimeout(() => {
    smoothScroll();
    addShineEffect();
}, 1000);

// Gestion du redimensionnement de la fenêtre
window.addEventListener('resize', function() {
    // Réinitialiser les particules
    if (window.pJSDom && window.pJSDom[0] && window.pJSDom[0].pJS) {
        window.pJSDom[0].pJS.fn.particlesRefresh();
    }
});

// Animation d'entrée de page
window.addEventListener('load', function() {
    document.body.style.opacity = '0';
    document.body.style.transition = 'opacity 1s ease-in';
    
    setTimeout(() => {
        document.body.style.opacity = '1';
    }, 100);
});

// Effet de survol sur les éléments interactifs
document.addEventListener('DOMContentLoaded', function() {
    const interactiveElements = document.querySelectorAll('.feature-item, .logo-container');
    
    interactiveElements.forEach(element => {
        element.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-10px) scale(1.05)';
            this.style.boxShadow = '0 20px 40px rgba(0, 0, 0, 0.3)';
        });
        
        element.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0) scale(1)';
            this.style.boxShadow = '0 10px 30px rgba(0, 0, 0, 0.1)';
        });
    });
});

// Fonction pour créer des étoiles scintillantes
function createStars() {
    const starsContainer = document.createElement('div');
    starsContainer.className = 'stars-container';
    starsContainer.style.cssText = `
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        pointer-events: none;
        z-index: 1;
    `;
    
    for (let i = 0; i < 50; i++) {
        const star = document.createElement('div');
        star.className = 'star';
        star.style.cssText = `
            position: absolute;
            width: 2px;
            height: 2px;
            background: #ffffff;
            border-radius: 50%;
            animation: twinkle ${Math.random() * 3 + 1}s infinite;
            top: ${Math.random() * 100}%;
            left: ${Math.random() * 100}%;
        `;
        starsContainer.appendChild(star);
    }
    
    document.body.appendChild(starsContainer);
}

// Animation de scintillement des étoiles
const twinkleStyle = document.createElement('style');
twinkleStyle.textContent = `
    @keyframes twinkle {
        0%, 100% { opacity: 0; }
        50% { opacity: 1; }
    }
`;
document.head.appendChild(twinkleStyle);

// Initialiser les étoiles
createStars();

