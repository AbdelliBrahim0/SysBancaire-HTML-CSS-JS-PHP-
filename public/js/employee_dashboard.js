// Variables globales
let comptesTypeChart, evolutionChart;
let sidebarCollapsed = false;

// Initialisation au chargement de la page
document.addEventListener('DOMContentLoaded', function() {
    initializeDashboard();
    initializeCharts();
    setupEventListeners();
    setupFormValidation();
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
    animateStatCards();
    
    // Configuration des tooltips
    setupTooltips();
}

// Configuration des graphiques
function initializeCharts() {
    // Configuration globale de Chart.js
    Chart.defaults.font.family = 'Poppins';
    Chart.defaults.font.size = 12;
    Chart.defaults.color = '#718096';
    
    // Graphique des types de comptes
    initComptesTypeChart();
    
    // Graphique d'évolution
    initEvolutionChart();
}

// Graphique des types de comptes
function initComptesTypeChart() {
    const ctx = document.getElementById('comptesTypeChart');
    if (!ctx) return;
    
    // Calculer les données à partir de mesComptesData
    const normalCount = mesComptesData.filter(c => c.type_client === 'normal').length;
    const vipCount = mesComptesData.filter(c => c.type_client === 'vip').length;
    
    comptesTypeChart = new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: ['Clients Normaux', 'Clients VIP'],
            datasets: [{
                data: [normalCount, vipCount],
                backgroundColor: [
                    '#4a90e2',
                    '#ffd700'
                ],
                borderWidth: 0,
                hoverBorderWidth: 3,
                hoverBorderColor: '#ffffff'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        padding: 20,
                        usePointStyle: true,
                        font: {
                            size: 11,
                            weight: '500'
                        }
                    }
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
                            const total = context.dataset.data.reduce((a, b) => a + b, 0);
                            const percentage = total > 0 ? ((context.parsed / total) * 100).toFixed(1) : 0;
                            return `${context.label}: ${context.parsed} comptes (${percentage}%)`;
                        }
                    }
                }
            },
            animation: {
                animateRotate: true,
                duration: 2000,
                easing: 'easeOutQuart'
            }
        }
    });
}

// Graphique d'évolution
function initEvolutionChart() {
    const ctx = document.getElementById('evolutionChart');
    if (!ctx) return;
    
    // Données simulées pour l'évolution mensuelle
    const months = ['Jan', 'Fév', 'Mar', 'Avr', 'Mai', 'Jun'];
    const comptesData = [5, 8, 12, 15, 18, mesComptesData.length];
    const transactionsData = [20, 35, 45, 60, 75, statsEmploye.nb_transactions];
    
    evolutionChart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: months,
            datasets: [
                {
                    label: 'Comptes Créés',
                    data: comptesData,
                    borderColor: '#4a90e2',
                    backgroundColor: 'rgba(74, 144, 226, 0.1)',
                    borderWidth: 3,
                    fill: true,
                    tension: 0.4,
                    yAxisID: 'y'
                },
                {
                    label: 'Transactions',
                    data: transactionsData,
                    borderColor: '#48bb78',
                    backgroundColor: 'rgba(72, 187, 120, 0.1)',
                    borderWidth: 3,
                    fill: true,
                    tension: 0.4,
                    yAxisID: 'y1'
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: {
                mode: 'index',
                intersect: false,
            },
            plugins: {
                legend: {
                    position: 'top',
                    labels: {
                        usePointStyle: true,
                        padding: 20
                    }
                },
                tooltip: {
                    backgroundColor: 'rgba(45, 55, 72, 0.9)',
                    titleColor: '#ffffff',
                    bodyColor: '#ffffff',
                    borderColor: '#4a90e2',
                    borderWidth: 1,
                    cornerRadius: 8
                }
            },
            scales: {
                x: {
                    grid: {
                        color: 'rgba(226, 232, 240, 0.5)'
                    }
                },
                y: {
                    type: 'linear',
                    display: true,
                    position: 'left',
                    grid: {
                        color: 'rgba(226, 232, 240, 0.5)'
                    },
                    title: {
                        display: true,
                        text: 'Nombre de Comptes'
                    }
                },
                y1: {
                    type: 'linear',
                    display: true,
                    position: 'right',
                    grid: {
                        drawOnChartArea: false,
                    },
                    title: {
                        display: true,
                        text: 'Transactions'
                    }
                }
            },
            animation: {
                duration: 2000,
                easing: 'easeOutQuart'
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
    }, 8000);
    
    // Gestion des modals
    setupModalEvents();
    
    // Gestion du redimensionnement
    window.addEventListener('resize', handleResize);
    
    // Animation des éléments au scroll
    setupScrollAnimations();
    
    // Gestion des sélecteurs de comptes
    setupAccountSelectors();
}

// Configuration de la validation des formulaires
function setupFormValidation() {
    // Validation du solde disponible pour les retraits
    const retraitSelect = document.getElementById('retrait_numero_compte');
    const retraitMontant = document.getElementById('retrait_montant');
    const soldeDisponible = document.getElementById('solde_disponible');
    
    if (retraitSelect) {
        retraitSelect.addEventListener('change', function() {
            const selectedOption = this.options[this.selectedIndex];
            const solde = selectedOption.getAttribute('data-solde');
            if (solde) {
                soldeDisponible.textContent = formatCurrency(parseFloat(solde));
                retraitMontant.max = solde;
            } else {
                soldeDisponible.textContent = '-';
                retraitMontant.max = '';
            }
        });
    }
    
    // Validation pour les transferts
    const compteSource = document.getElementById('compte_source');
    const soldeSource = document.getElementById('solde_source');
    const transfertMontant = document.getElementById('transfert_montant');
    
    if (compteSource) {
        compteSource.addEventListener('change', function() {
            const selectedOption = this.options[this.selectedIndex];
            const solde = selectedOption.getAttribute('data-solde');
            if (solde) {
                soldeSource.textContent = formatCurrency(parseFloat(solde));
                transfertMontant.max = solde;
            } else {
                soldeSource.textContent = '-';
                transfertMontant.max = '';
            }
        });
    }
    
    // Validation des montants
    const montantInputs = document.querySelectorAll('input[type="number"][name*="montant"]');
    montantInputs.forEach(input => {
        input.addEventListener('input', function() {
            const value = parseFloat(this.value);
            const max = parseFloat(this.max);
            
            if (max && value > max) {
                this.setCustomValidity('Le montant ne peut pas dépasser le solde disponible');
            } else if (value <= 0) {
                this.setCustomValidity('Le montant doit être positif');
            } else {
                this.setCustomValidity('');
            }
        });
    });
}

// Configuration des sélecteurs de comptes
function setupAccountSelectors() {
    // Recherche dans les sélecteurs de comptes
    const accountSelects = document.querySelectorAll('select[name*="compte"]');
    
    accountSelects.forEach(select => {
        // Ajouter une fonction de recherche simple
        select.addEventListener('keyup', function(e) {
            if (e.key.length === 1) {
                const searchTerm = e.key.toLowerCase();
                const options = Array.from(this.options);
                
                const matchingOption = options.find(option => 
                    option.text.toLowerCase().includes(searchTerm)
                );
                
                if (matchingOption) {
                    this.value = matchingOption.value;
                    this.dispatchEvent(new Event('change'));
                }
            }
        });
    });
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
    
    // Rafraîchir les graphiques si nécessaire
    if (sectionId === 'dashboard' || sectionId === 'statistiques') {
        setTimeout(() => {
            refreshCharts();
        }, 300);
    }
}

// Basculer la sidebar
function toggleSidebar() {
    const sidebar = document.querySelector('.sidebar');
    sidebarCollapsed = !sidebarCollapsed;
    
    if (sidebarCollapsed) {
        sidebar.classList.add('collapsed');
    } else {
        sidebar.classList.remove('collapsed');
    }
}

// Animation des cartes de statistiques
function animateStatCards() {
    const statCards = document.querySelectorAll('.stat-card');
    
    statCards.forEach((card, index) => {
        card.style.opacity = '0';
        card.style.transform = 'translateY(30px)';
        
        setTimeout(() => {
            card.style.transition = 'all 0.6s cubic-bezier(0.68, -0.55, 0.265, 1.55)';
            card.style.opacity = '1';
            card.style.transform = 'translateY(0)';
        }, index * 150);
    });
}

// Rafraîchir les graphiques
function refreshCharts() {
    if (comptesTypeChart) comptesTypeChart.update();
    if (evolutionChart) evolutionChart.update();
}

// Gestion des modals
function setupModalEvents() {
    // Fermer les modals en cliquant à l'extérieur
    document.addEventListener('click', function(e) {
        if (e.target.classList.contains('modal')) {
            closeModal(e.target.id);
        }
    });
    
    // Fermer les modals avec Échap
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            const openModals = document.querySelectorAll('.modal[style*="block"]');
            openModals.forEach(modal => {
                closeModal(modal.id);
            });
        }
    });
}

// Ouvrir un modal
function openModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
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
        
        // Focus sur le premier champ
        const firstInput = modal.querySelector('input, select, textarea');
        if (firstInput) {
            setTimeout(() => firstInput.focus(), 300);
        }
    }
}

// Fermer un modal
function closeModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        const modalContent = modal.querySelector('.modal-content');
        
        modalContent.style.transform = 'translate(-50%, -50%) scale(0.8)';
        modalContent.style.opacity = '0';
        
        setTimeout(() => {
            modal.style.display = 'none';
            
            // Réinitialiser le formulaire
            const form = modal.querySelector('form');
            if (form) {
                form.reset();
            }
            
            // Réinitialiser les affichages de solde
            const soldeElements = modal.querySelectorAll('[id*="solde"]');
            soldeElements.forEach(el => {
                if (el.textContent !== undefined) {
                    el.textContent = '-';
                }
            });
        }, 300);
    }
}

// Voir les détails d'un compte
function viewAccount(numeroCompte) {
    const compte = mesComptesData.find(c => c.numero_compte === numeroCompte);
    if (!compte) return;
    
    // Créer un modal dynamique pour afficher les détails
    const modalHtml = `
        <div id="accountDetailsModal" class="modal" style="display: block;">
            <div class="modal-content">
                <div class="modal-header">
                    <h3>Détails du Compte</h3>
                    <button class="modal-close" onclick="closeModal('accountDetailsModal')">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="account-details">
                        <div class="detail-row">
                            <span class="label">Numéro de compte:</span>
                            <span class="value">${compte.numero_compte}</span>
                        </div>
                        <div class="detail-row">
                            <span class="label">Titulaire:</span>
                            <span class="value">${compte.prenom} ${compte.nom}</span>
                        </div>
                        <div class="detail-row">
                            <span class="label">Email:</span>
                            <span class="value">${compte.email}</span>
                        </div>
                        <div class="detail-row">
                            <span class="label">Âge:</span>
                            <span class="value">${compte.age} ans</span>
                        </div>
                        <div class="detail-row">
                            <span class="label">CIN:</span>
                            <span class="value">${compte.cin}</span>
                        </div>
                        <div class="detail-row">
                            <span class="label">Solde actuel:</span>
                            <span class="value balance">${formatCurrency(compte.solde)}</span>
                        </div>
                        <div class="detail-row">
                            <span class="label">Type de client:</span>
                            <span class="value">
                                ${compte.type_client === 'vip' ? 
                                    '<span class="status-badge status-vip">VIP</span>' : 
                                    '<span class="status-badge status-normal">Normal</span>'
                                }
                            </span>
                        </div>
                        <div class="detail-row">
                            <span class="label">Date de création:</span>
                            <span class="value">${new Date(compte.date_creation).toLocaleDateString('fr-FR')}</span>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-secondary" onclick="closeModal('accountDetailsModal')">Fermer</button>
                    <button type="button" class="btn-primary" onclick="viewHistory('${compte.numero_compte}')">
                        <i class="fas fa-history"></i>
                        Voir l'Historique
                    </button>
                </div>
            </div>
        </div>
    `;
    
    // Supprimer le modal existant s'il y en a un
    const existingModal = document.getElementById('accountDetailsModal');
    if (existingModal) {
        existingModal.remove();
    }
    
    // Ajouter le nouveau modal
    document.body.insertAdjacentHTML('beforeend', modalHtml);
    
    // Ajouter les styles pour les détails du compte
    const style = document.createElement('style');
    style.textContent = `
        .account-details {
            display: grid;
            gap: 1rem;
        }
        .detail-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.8rem;
            background: var(--bg-light);
            border-radius: var(--border-radius);
        }
        .detail-row .label {
            font-weight: 600;
            color: var(--text-gray);
        }
        .detail-row .value {
            font-weight: 600;
            color: var(--text-dark);
        }
        .detail-row .balance {
            font-size: 1.2rem;
            color: var(--accent-color);
        }
    `;
    document.head.appendChild(style);
}

// Voir l'historique d'un compte
function viewHistory(numeroCompte) {
    // Fermer le modal des détails s'il est ouvert
    closeModal('accountDetailsModal');
    
    // Ouvrir le modal d'historique
    openModal('historiqueModal');
    
    // Sélectionner le compte
    const historiqueSelect = document.getElementById('historique_compte');
    if (historiqueSelect) {
        historiqueSelect.value = numeroCompte;
        loadHistory();
    }
}

// Charger l'historique d'un compte
function loadHistory() {
    const numeroCompte = document.getElementById('historique_compte').value;
    const resultsContainer = document.getElementById('history-results');
    const printBtn = document.getElementById('printHistoryBtn');
    
    if (!numeroCompte) {
        resultsContainer.innerHTML = `
            <div class="empty-state">
                <i class="fas fa-history"></i>
                <p>Sélectionnez un compte pour voir l'historique</p>
            </div>
        `;
        printBtn.disabled = true;
        return;
    }
    
    // Simuler le chargement de l'historique
    resultsContainer.innerHTML = `
        <div class="loading-state">
            <i class="fas fa-spinner fa-spin"></i>
            <p>Chargement de l'historique...</p>
        </div>
    `;
    
    // Simuler un délai de chargement
    setTimeout(() => {
        // Données simulées d'historique
        const transactions = [
            {
                date: '2024-01-15 10:30:00',
                type: 'depot',
                montant: 1000.00,
                description: 'Dépôt en espèces'
            },
            {
                date: '2024-01-14 14:20:00',
                type: 'retrait',
                montant: 500.00,
                description: 'Retrait DAB'
            },
            {
                date: '2024-01-13 09:15:00',
                type: 'transfert',
                montant: 250.00,
                description: 'Transfert vers compte 123456789012'
            }
        ];
        
        let historyHtml = `
            <div class="history-header">
                <h4>Historique du compte ${numeroCompte}</h4>
                <p>${transactions.length} transaction(s) trouvée(s)</p>
            </div>
            <div class="transactions-list">
        `;
        
        transactions.forEach(transaction => {
            const typeIcon = {
                'depot': 'fa-plus-circle',
                'retrait': 'fa-minus-circle',
                'transfert': 'fa-exchange-alt'
            };
            
            const typeColor = {
                'depot': 'success',
                'retrait': 'error',
                'transfert': 'info'
            };
            
            historyHtml += `
                <div class="transaction-item">
                    <div class="transaction-icon ${typeColor[transaction.type]}">
                        <i class="fas ${typeIcon[transaction.type]}"></i>
                    </div>
                    <div class="transaction-details">
                        <div class="transaction-type">${transaction.type.toUpperCase()}</div>
                        <div class="transaction-date">${new Date(transaction.date).toLocaleString('fr-FR')}</div>
                        <div class="transaction-description">${transaction.description}</div>
                    </div>
                    <div class="transaction-amount ${typeColor[transaction.type]}">
                        ${transaction.type === 'depot' ? '+' : '-'}${formatCurrency(transaction.montant)}
                    </div>
                </div>
            `;
        });
        
        historyHtml += '</div>';
        
        resultsContainer.innerHTML = historyHtml;
        printBtn.disabled = false;
        
        // Ajouter les styles pour l'historique
        const style = document.createElement('style');
        style.textContent = `
            .history-header {
                margin-bottom: 1.5rem;
                padding-bottom: 1rem;
                border-bottom: 1px solid var(--border-color);
            }
            .history-header h4 {
                font-size: 1.1rem;
                font-weight: 600;
                color: var(--text-dark);
                margin-bottom: 0.5rem;
            }
            .history-header p {
                color: var(--text-gray);
                font-size: 0.9rem;
            }
            .transactions-list {
                display: grid;
                gap: 1rem;
            }
            .transaction-item {
                display: flex;
                align-items: center;
                gap: 1rem;
                padding: 1rem;
                background: var(--bg-light);
                border-radius: var(--border-radius);
                transition: var(--transition-smooth);
            }
            .transaction-item:hover {
                transform: translateY(-2px);
                box-shadow: var(--shadow-soft);
            }
            .transaction-icon {
                width: 40px;
                height: 40px;
                border-radius: 50%;
                display: flex;
                align-items: center;
                justify-content: center;
                color: white;
            }
            .transaction-icon.success {
                background: var(--success-color);
            }
            .transaction-icon.error {
                background: var(--error-color);
            }
            .transaction-icon.info {
                background: var(--info-color);
            }
            .transaction-details {
                flex: 1;
            }
            .transaction-type {
                font-weight: 600;
                color: var(--text-dark);
                margin-bottom: 0.2rem;
            }
            .transaction-date {
                font-size: 0.8rem;
                color: var(--text-gray);
                margin-bottom: 0.2rem;
            }
            .transaction-description {
                font-size: 0.9rem;
                color: var(--text-gray);
            }
            .transaction-amount {
                font-size: 1.1rem;
                font-weight: 700;
            }
            .transaction-amount.success {
                color: var(--success-color);
            }
            .transaction-amount.error {
                color: var(--error-color);
            }
            .transaction-amount.info {
                color: var(--info-color);
            }
            .loading-state {
                text-align: center;
                padding: 2rem;
                color: var(--text-gray);
            }
            .loading-state i {
                font-size: 2rem;
                margin-bottom: 1rem;
            }
        `;
        document.head.appendChild(style);
    }, 1000);
}

// Traiter une demande de prêt
function traiterPret(pretId, statut) {
    const action = statut === 'approuve' ? 'approuver' : 'rejeter';
    
    if (confirm(`Êtes-vous sûr de vouloir ${action} cette demande de prêt ?`)) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <input type="hidden" name="action" value="traiter_pret">
            <input type="hidden" name="pret_id" value="${pretId}">
            <input type="hidden" name="statut" value="${statut}">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}

// Filtrer les prêts
function filterPrets() {
    const filter = document.getElementById('pretFilter').value;
    const pretCards = document.querySelectorAll('.pret-card');
    
    pretCards.forEach(card => {
        if (filter === 'all') {
            card.style.display = 'block';
        } else {
            // Cette fonctionnalité nécessiterait des données de statut dans le HTML
            // Pour l'instant, on affiche tous les prêts
            card.style.display = 'block';
        }
    });
}

// Imprimer un ticket
function printTicket(ticketId) {
    // Ouvrir une nouvelle fenêtre pour l'impression
    const printWindow = window.open(`print_ticket.php?id=${ticketId}`, '_blank', 'width=400,height=600');
    
    // Attendre que la page se charge puis imprimer
    printWindow.onload = function() {
        setTimeout(() => {
            printWindow.print();
        }, 500);
    };
}

// Imprimer l'historique
function printHistory() {
    const numeroCompte = document.getElementById('historique_compte').value;
    if (!numeroCompte) return;
    
    // Créer une page d'impression pour l'historique
    const printContent = document.getElementById('history-results').innerHTML;
    const printWindow = window.open('', '_blank', 'width=800,height=600');
    
    printWindow.document.write(`
        <!DOCTYPE html>
        <html>
        <head>
            <title>Historique du Compte ${numeroCompte}</title>
            <style>
                body { font-family: Arial, sans-serif; margin: 20px; }
                .header { text-align: center; margin-bottom: 30px; }
                .transaction-item { margin-bottom: 15px; padding: 10px; border: 1px solid #ddd; }
                .transaction-type { font-weight: bold; }
                .transaction-date { color: #666; font-size: 0.9em; }
                .transaction-amount { float: right; font-weight: bold; }
                @media print { body { margin: 0; } }
            </style>
        </head>
        <body>
            <div class="header">
                <h1>ZITOUNA BANQUE</h1>
                <h2>Historique du Compte ${numeroCompte}</h2>
                <p>Date d'impression: ${new Date().toLocaleString('fr-FR')}</p>
            </div>
            ${printContent}
        </body>
        </html>
    `);
    
    printWindow.document.close();
    
    setTimeout(() => {
        printWindow.print();
    }, 500);
}

// Générer un ticket de statistiques
function generateStatsTicket() {
    const statsContent = `
        ================================
           ZITOUNA BANQUE
        ================================
        
        RAPPORT DE STATISTIQUES
        
        Date: ${new Date().toLocaleString('fr-FR')}
        Employé: ${document.querySelector('.user-name').textContent}
        
        ================================
        INDICATEURS DE PERFORMANCE
        ================================
        
        Comptes créés: ${statsEmploye.nb_comptes_crees}
        Transactions effectuées: ${statsEmploye.nb_transactions}
        Clients VIP: ${mesComptesData.filter(c => c.type_client === 'vip').length}
        Fonds gérés: ${formatCurrency(mesComptesData.reduce((sum, c) => sum + parseFloat(c.solde), 0))}
        
        ================================
        Merci de votre engagement
        ================================
    `;
    
    // Créer une fenêtre d'impression
    const printWindow = window.open('', '_blank', 'width=400,height=600');
    
    printWindow.document.write(`
        <!DOCTYPE html>
        <html>
        <head>
            <title>Statistiques Employé</title>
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
        <body>${statsContent}</body>
        </html>
    `);
    
    printWindow.document.close();
    
    setTimeout(() => {
        printWindow.print();
    }, 500);
}

// Configuration des tooltips
function setupTooltips() {
    const elements = document.querySelectorAll('[data-tooltip]');
    
    elements.forEach(element => {
        element.addEventListener('mouseenter', showTooltip);
        element.addEventListener('mouseleave', hideTooltip);
    });
}

// Afficher un tooltip
function showTooltip(e) {
    const text = e.target.getAttribute('data-tooltip');
    if (!text) return;
    
    const tooltip = document.createElement('div');
    tooltip.className = 'tooltip';
    tooltip.textContent = text;
    tooltip.style.cssText = `
        position: absolute;
        background: rgba(45, 55, 72, 0.9);
        color: white;
        padding: 0.5rem 0.8rem;
        border-radius: 6px;
        font-size: 0.8rem;
        z-index: 10000;
        pointer-events: none;
        white-space: nowrap;
    `;
    
    document.body.appendChild(tooltip);
    
    const rect = e.target.getBoundingClientRect();
    tooltip.style.left = rect.left + (rect.width / 2) - (tooltip.offsetWidth / 2) + 'px';
    tooltip.style.top = rect.top - tooltip.offsetHeight - 8 + 'px';
    
    e.target._tooltip = tooltip;
}

// Masquer un tooltip
function hideTooltip(e) {
    if (e.target._tooltip) {
        e.target._tooltip.remove();
        delete e.target._tooltip;
    }
}

// Gestion du redimensionnement
function handleResize() {
    // Adapter la sidebar sur mobile
    if (window.innerWidth <= 768) {
        const sidebar = document.querySelector('.sidebar');
        if (!sidebar.classList.contains('collapsed')) {
            sidebar.classList.add('mobile-hidden');
        }
    }
    
    // Rafraîchir les graphiques
    setTimeout(refreshCharts, 100);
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
    
    const animatedElements = document.querySelectorAll('.operation-card, .pret-card, .chart-card');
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
    
    .sidebar.mobile-hidden {
        transform: translateX(-100%);
    }
    
    @media (max-width: 768px) {
        .sidebar.open {
            transform: translateX(0) !important;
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
    const elements = document.querySelectorAll('.stat-card, .quick-actions, .recent-accounts');
    elements.forEach((element, index) => {
        setTimeout(() => {
            element.style.animation = 'fadeInUp 0.6s ease-out forwards';
        }, index * 200);
    });
});

