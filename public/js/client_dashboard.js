// Variables globales
let balanceChart;

// Initialisation au chargement de la page
document.addEventListener('DOMContentLoaded', function() {
    initializeDashboard();
    initializeChart();
    setupEventListeners();
    calculateLoan(); // Calculer le prêt initial
});

// Initialisation du dashboard
function initializeDashboard() {
    // Animation d'entrée
    document.body.style.opacity = '0';
    document.body.style.transition = 'opacity 0.8s ease-in';
    
    setTimeout(() => {
        document.body.style.opacity = '1';
    }, 100);
    
    // Afficher la section dashboard par défaut
    showSection('dashboard');
    
    // Animation des cartes de statistiques
    animateElements();
}

// Configuration du graphique d'évolution du solde
function initializeChart() {
    const ctx = document.getElementById('balanceChart');
    if (!ctx) return;
    
    // Configuration globale de Chart.js
    Chart.defaults.font.family = 'Poppins';
    Chart.defaults.font.size = 12;
    Chart.defaults.color = '#718096';
    
    // Générer des données simulées d'évolution du solde
    const months = [];
    const balanceData = [];
    const currentDate = new Date();
    const currentBalance = parseFloat(compteData.solde);
    
    // Générer 6 mois de données
    for (let i = 5; i >= 0; i--) {
        const date = new Date(currentDate.getFullYear(), currentDate.getMonth() - i, 1);
        months.push(date.toLocaleDateString('fr-FR', { month: 'short', year: '2-digit' }));
        
        // Simuler une évolution du solde
        const variation = (Math.random() - 0.5) * 1000; // Variation aléatoire
        const balance = i === 0 ? currentBalance : currentBalance + variation * (i + 1);
        balanceData.push(Math.max(0, balance));
    }
    
    balanceChart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: months,
            datasets: [{
                label: 'Solde (TND)',
                data: balanceData,
                borderColor: '#4a90e2',
                backgroundColor: 'rgba(74, 144, 226, 0.1)',
                borderWidth: 3,
                fill: true,
                tension: 0.4,
                pointBackgroundColor: '#4a90e2',
                pointBorderColor: '#ffffff',
                pointBorderWidth: 2,
                pointRadius: 6,
                pointHoverRadius: 8
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                },
                tooltip: {
                    backgroundColor: 'rgba(45, 55, 72, 0.9)',
                    titleColor: '#ffffff',
                    bodyColor: '#ffffff',
                    borderColor: '#4a90e2',
                    borderWidth: 1,
                    cornerRadius: 8,
                    callbacks: {
                        label: function(context) {
                            return `Solde: ${formatCurrency(context.parsed.y)}`;
                        }
                    }
                }
            },
            scales: {
                x: {
                    grid: {
                        color: 'rgba(226, 232, 240, 0.5)'
                    },
                    ticks: {
                        font: {
                            weight: '500'
                        }
                    }
                },
                y: {
                    grid: {
                        color: 'rgba(226, 232, 240, 0.5)'
                    },
                    ticks: {
                        callback: function(value) {
                            return formatCurrency(value);
                        },
                        font: {
                            weight: '500'
                        }
                    }
                }
            },
            animation: {
                duration: 2000,
                easing: 'easeOutQuart'
            },
            interaction: {
                intersect: false,
                mode: 'index'
            }
        }
    });
}

// Configuration des événements
function setupEventListeners() {
    // Fermeture automatique des alertes
    setTimeout(() => {
        const alerts = document.querySelectorAll('.alert');
        alerts.forEach(alert => {
            alert.style.opacity = '0';
            alert.style.transform = 'translateY(-20px)';
            setTimeout(() => {
                if (alert.parentNode) {
                    alert.remove();
                }
            }, 300);
        });
    }, 6000);
    
    // Gestion du redimensionnement
    window.addEventListener('resize', handleResize);
    
    // Animation des éléments au scroll
    setupScrollAnimations();
    
    // Validation du formulaire de prêt
    setupLoanFormValidation();
}

// Gestion des sections
function showSection(sectionId) {
    // Masquer toutes les sections
    const sections = document.querySelectorAll('.content-section');
    sections.forEach(section => {
        section.classList.remove('active');
    });
    
    // Afficher la section demandée
    const targetSection = document.getElementById(sectionId);
    if (targetSection) {
        targetSection.classList.add('active');
    }
    
    // Mettre à jour la navigation
    const navItems = document.querySelectorAll('.nav-item');
    navItems.forEach(item => {
        item.classList.remove('active');
    });
    
    const activeNavItem = document.querySelector(`[onclick="showSection('${sectionId}')"]`);
    if (activeNavItem) {
        activeNavItem.classList.add('active');
    }
    
    // Rafraîchir le graphique si nécessaire
    if (sectionId === 'dashboard') {
        setTimeout(() => {
            if (balanceChart) {
                balanceChart.update();
            }
        }, 300);
    }
}

// Animation des éléments
function animateElements() {
    const elements = document.querySelectorAll('.stat-card, .quick-actions, .chart-container');
    
    elements.forEach((element, index) => {
        element.style.opacity = '0';
        element.style.transform = 'translateY(30px)';
        
        setTimeout(() => {
            element.style.transition = 'all 0.6s cubic-bezier(0.68, -0.55, 0.265, 1.55)';
            element.style.opacity = '1';
            element.style.transform = 'translateY(0)';
        }, index * 150);
    });
}

// Mettre à jour le graphique selon la période
function updateChart() {
    const period = document.getElementById('chartPeriod').value;
    
    if (!balanceChart) return;
    
    // Générer de nouvelles données selon la période
    const months = [];
    const balanceData = [];
    const currentDate = new Date();
    const currentBalance = parseFloat(compteData.solde);
    const periodMonths = parseInt(period);
    
    for (let i = periodMonths - 1; i >= 0; i--) {
        const date = new Date(currentDate.getFullYear(), currentDate.getMonth() - i, 1);
        months.push(date.toLocaleDateString('fr-FR', { month: 'short', year: '2-digit' }));
        
        // Simuler une évolution du solde
        const variation = (Math.random() - 0.5) * 500;
        const balance = i === 0 ? currentBalance : currentBalance + variation * (i + 1);
        balanceData.push(Math.max(0, balance));
    }
    
    balanceChart.data.labels = months;
    balanceChart.data.datasets[0].data = balanceData;
    balanceChart.update('active');
}

// Filtrer l'historique des transactions
function filterHistory() {
    const filter = document.getElementById('historyFilter').value;
    const transactions = document.querySelectorAll('.transaction-item');
    
    transactions.forEach(transaction => {
        const type = transaction.getAttribute('data-type');
        
        if (filter === 'all' || type === filter) {
            transaction.style.display = 'flex';
        } else {
            transaction.style.display = 'none';
        }
    });
}

// Calculer le prêt (simulateur)
function calculateLoan() {
    const montant = parseFloat(document.getElementById('sim_montant').value) || 0;
    const duree = parseInt(document.getElementById('sim_duree').value) || 0;
    const taux = parseFloat(document.getElementById('sim_taux').value) || 0;
    
    if (montant <= 0 || duree <= 0 || taux <= 0) {
        document.getElementById('mensualite').textContent = '-';
        document.getElementById('cout_total').textContent = '-';
        document.getElementById('interets').textContent = '-';
        return;
    }
    
    // Calcul de la mensualité avec la formule standard
    const tauxMensuel = taux / 100 / 12;
    const mensualite = montant * (tauxMensuel * Math.pow(1 + tauxMensuel, duree)) / (Math.pow(1 + tauxMensuel, duree) - 1);
    const coutTotal = mensualite * duree;
    const interets = coutTotal - montant;
    
    document.getElementById('mensualite').textContent = formatCurrency(mensualite);
    document.getElementById('cout_total').textContent = formatCurrency(coutTotal);
    document.getElementById('interets').textContent = formatCurrency(interets);
}

// Validation du formulaire de prêt
function setupLoanFormValidation() {
    const form = document.querySelector('.loan-form');
    if (!form) return;
    
    const montantInput = document.getElementById('montant_demande');
    const revenus = document.getElementById('revenus');
    
    // Validation en temps réel
    if (montantInput && revenus) {
        [montantInput, revenus].forEach(input => {
            input.addEventListener('input', function() {
                validateLoanForm();
            });
        });
    }
    
    // Validation à la soumission
    form.addEventListener('submit', function(e) {
        if (!validateLoanForm()) {
            e.preventDefault();
            showAlert('Veuillez corriger les erreurs dans le formulaire.', 'error');
        }
    });
}

// Valider le formulaire de prêt
function validateLoanForm() {
    const montant = parseFloat(document.getElementById('montant_demande').value) || 0;
    const revenus = parseFloat(document.getElementById('revenus').value) || 0;
    
    let isValid = true;
    
    // Vérifier que le montant demandé n'excède pas 10 fois les revenus
    if (revenus > 0 && montant > revenus * 10) {
        showFieldError('montant_demande', 'Le montant demandé ne peut pas excéder 10 fois vos revenus mensuels');
        isValid = false;
    } else {
        clearFieldError('montant_demande');
    }
    
    // Vérifier que les revenus sont suffisants (au moins 500 TND)
    if (revenus > 0 && revenus < 500) {
        showFieldError('revenus', 'Les revenus mensuels doivent être d\'au moins 500 TND');
        isValid = false;
    } else {
        clearFieldError('revenus');
    }
    
    return isValid;
}

// Afficher une erreur sur un champ
function showFieldError(fieldId, message) {
    const field = document.getElementById(fieldId);
    if (!field) return;
    
    // Supprimer l'erreur existante
    clearFieldError(fieldId);
    
    // Ajouter la classe d'erreur
    field.style.borderColor = '#f56565';
    
    // Créer le message d'erreur
    const errorDiv = document.createElement('div');
    errorDiv.className = 'field-error';
    errorDiv.style.cssText = `
        color: #f56565;
        font-size: 0.8rem;
        margin-top: 0.3rem;
        font-weight: 500;
    `;
    errorDiv.textContent = message;
    
    // Insérer après le champ
    field.parentNode.insertBefore(errorDiv, field.nextSibling);
}

// Supprimer l'erreur d'un champ
function clearFieldError(fieldId) {
    const field = document.getElementById(fieldId);
    if (!field) return;
    
    field.style.borderColor = '';
    
    const errorDiv = field.parentNode.querySelector('.field-error');
    if (errorDiv) {
        errorDiv.remove();
    }
}

// Réinitialiser le formulaire
function resetForm() {
    const form = document.querySelector('.loan-form');
    if (form) {
        form.reset();
        
        // Supprimer toutes les erreurs
        const errors = form.querySelectorAll('.field-error');
        errors.forEach(error => error.remove());
        
        // Réinitialiser les styles des champs
        const inputs = form.querySelectorAll('input, select, textarea');
        inputs.forEach(input => {
            input.style.borderColor = '';
        });
        
        // Décocher tous les radio buttons
        const radios = form.querySelectorAll('input[type="radio"]');
        radios.forEach(radio => {
            radio.checked = false;
        });
    }
}

// Imprimer le relevé de compte
function printAccountSummary() {
    const printContent = `
        ================================
           ZITOUNA BANQUE
        ================================
        
        RELEVÉ DE COMPTE
        
        Date: ${new Date().toLocaleString('fr-FR')}
        
        ================================
        INFORMATIONS DU COMPTE
        ================================
        
        Titulaire: ${compteData.prenom} ${compteData.nom}
        Numéro de compte: ${compteData.numero_compte}
        Type de compte: ${compteData.type_client === 'vip' ? 'VIP' : 'Standard'}
        
        ================================
        SOLDE ACTUEL
        ================================
        
        ${formatCurrency(compteData.solde)}
        
        ================================
        DERNIÈRES TRANSACTIONS
        ================================
        
        ${generateTransactionsSummary()}
        
        ================================
        Merci de votre confiance
        ================================
    `;
    
    // Créer une fenêtre d'impression
    const printWindow = window.open('', '_blank', 'width=400,height=600');
    
    printWindow.document.write(`
        <!DOCTYPE html>
        <html>
        <head>
            <title>Relevé de Compte</title>
            <style>
                body { 
                    font-family: 'Courier New', monospace; 
                    margin: 20px; 
                    white-space: pre-line;
                    font-size: 12px;
                }
                @media print { body { margin: 0; } }
            </style>
        </head>
        <body>${printContent}</body>
        </html>
    `);
    
    printWindow.document.close();
    
    setTimeout(() => {
        printWindow.print();
    }, 500);
}

// Générer un résumé des transactions pour l'impression
function generateTransactionsSummary() {
    if (!historiqueData || historiqueData.length === 0) {
        return 'Aucune transaction récente';
    }
    
    let summary = '';
    const recentTransactions = historiqueData.slice(0, 5); // 5 dernières transactions
    
    recentTransactions.forEach(transaction => {
        const date = new Date(transaction.date_transaction).toLocaleDateString('fr-FR');
        const type = transaction.type.toUpperCase();
        const montant = formatCurrency(transaction.montant);
        const signe = transaction.type === 'depot' ? '+' : '-';
        
        summary += `${date} - ${type}: ${signe}${montant}\n`;
    });
    
    return summary;
}

// Imprimer l'historique complet
function printHistory() {
    if (!historiqueData || historiqueData.length === 0) {
        showAlert('Aucune transaction à imprimer.', 'error');
        return;
    }
    
    let historyContent = `
        ================================
           ZITOUNA BANQUE
        ================================
        
        HISTORIQUE DES TRANSACTIONS
        
        Compte: ${compteData.numero_compte}
        Titulaire: ${compteData.prenom} ${compteData.nom}
        Date d'impression: ${new Date().toLocaleString('fr-FR')}
        
        ================================
        TRANSACTIONS
        ================================
        
    `;
    
    historiqueData.forEach(transaction => {
        const date = new Date(transaction.date_transaction).toLocaleString('fr-FR');
        const type = transaction.type.toUpperCase();
        const montant = formatCurrency(transaction.montant);
        const signe = transaction.type === 'depot' ? '+' : '-';
        const description = transaction.description || 'Transaction bancaire';
        
        historyContent += `${date}\n`;
        historyContent += `${type}: ${signe}${montant}\n`;
        historyContent += `${description}\n`;
        historyContent += `--------------------------------\n`;
    });
    
    historyContent += `
        ================================
        RÉSUMÉ
        ================================
        
        Nombre de transactions: ${historiqueData.length}
        Solde actuel: ${formatCurrency(compteData.solde)}
        
        ================================
    `;
    
    // Créer une fenêtre d'impression
    const printWindow = window.open('', '_blank', 'width=800,height=600');
    
    printWindow.document.write(`
        <!DOCTYPE html>
        <html>
        <head>
            <title>Historique des Transactions</title>
            <style>
                body { 
                    font-family: 'Courier New', monospace; 
                    margin: 20px; 
                    white-space: pre-line;
                    font-size: 11px;
                }
                @media print { body { margin: 0; } }
            </style>
        </head>
        <body>${historyContent}</body>
        </html>
    `);
    
    printWindow.document.close();
    
    setTimeout(() => {
        printWindow.print();
    }, 500);
}

// Afficher une alerte
function showAlert(message, type = 'info') {
    const alertDiv = document.createElement('div');
    alertDiv.className = `alert alert-${type}`;
    alertDiv.innerHTML = `
        <i class="fas ${type === 'success' ? 'fa-check-circle' : type === 'error' ? 'fa-exclamation-triangle' : 'fa-info-circle'}"></i>
        <span>${message}</span>
        <button class="alert-close" onclick="this.parentElement.remove()">
            <i class="fas fa-times"></i>
        </button>
    `;
    
    // Insérer au début du contenu principal
    const mainContent = document.querySelector('.main-content');
    mainContent.insertBefore(alertDiv, mainContent.firstChild);
    
    // Supprimer automatiquement après 5 secondes
    setTimeout(() => {
        if (alertDiv.parentNode) {
            alertDiv.style.opacity = '0';
            alertDiv.style.transform = 'translateY(-20px)';
            setTimeout(() => {
                if (alertDiv.parentNode) {
                    alertDiv.remove();
                }
            }, 300);
        }
    }, 5000);
}

// Gestion du redimensionnement
function handleResize() {
    // Rafraîchir le graphique
    if (balanceChart) {
        setTimeout(() => {
            balanceChart.resize();
        }, 100);
    }
}

// Animations au scroll
function setupScrollAnimations() {
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.style.animation = 'fadeInUp 0.6s ease-out forwards';
            }
        });
    }, {
        threshold: 0.1,
        rootMargin: '0px 0px -50px 0px'
    });
    
    const animatedElements = document.querySelectorAll('.detail-card, .transaction-item, .pret-card');
    animatedElements.forEach(el => observer.observe(el));
}

// Fonction utilitaire pour formater les devises
function formatCurrency(amount) {
    return new Intl.NumberFormat('fr-TN', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    }).format(amount) + ' TND';
}

// Fonction utilitaire pour formater les nombres
function formatNumber(number, decimals = 0) {
    return new Intl.NumberFormat('fr-TN', {
        minimumFractionDigits: decimals,
        maximumFractionDigits: decimals
    }).format(number);
}

// Styles d'animation supplémentaires
const additionalStyles = document.createElement('style');
additionalStyles.textContent = `
    @keyframes fadeInUp {
        from {
            opacity: 0;
            transform: translateY(30px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
    
    .field-error {
        animation: shake 0.5s ease-in-out;
    }
    
    @keyframes shake {
        0%, 100% { transform: translateX(0); }
        25% { transform: translateX(-5px); }
        75% { transform: translateX(5px); }
    }
    
    .loan-type-card {
        transition: all 0.3s ease;
    }
    
    .loan-type-card:hover .card-content {
        transform: translateY(-3px);
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
    }
    
    .transaction-item {
        animation: slideInLeft 0.5s ease-out;
    }
    
    @keyframes slideInLeft {
        from {
            opacity: 0;
            transform: translateX(-30px);
        }
        to {
            opacity: 1;
            transform: translateX(0);
        }
    }
`;
document.head.appendChild(additionalStyles);

// Gestion des erreurs globales
window.addEventListener('error', function(e) {
    console.error('Erreur JavaScript:', e.error);
});

// Animation d'entrée de page
window.addEventListener('load', function() {
    const elements = document.querySelectorAll('.balance-card, .stats-grid, .quick-actions');
    elements.forEach((element, index) => {
        setTimeout(() => {
            element.style.animation = 'fadeInUp 0.8s ease-out forwards';
        }, index * 200);
    });
});

// Mise à jour automatique du simulateur quand les champs changent
document.addEventListener('DOMContentLoaded', function() {
    const simulatorInputs = document.querySelectorAll('#sim_montant, #sim_duree, #sim_taux');
    simulatorInputs.forEach(input => {
        input.addEventListener('input', calculateLoan);
    });
});

