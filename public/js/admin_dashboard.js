// Variables globales
let comptesChart, fondsChart, evolutionChart, pretsChart;
let sidebarCollapsed = false;

// Initialisation au chargement de la page
document.addEventListener('DOMContentLoaded', function() {
    initializeDashboard();
    initializeCharts();
    setupEventListeners();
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
    
    // Graphique des comptes par succursale
    initComptesChart();
    
    // Graphique des fonds par succursale
    initFondsChart();
    
    // Graphique d'évolution
    initEvolutionChart();
    
    // Graphique des prêts
    initPretsChart();
}

// Graphique des comptes par succursale
function initComptesChart() {
    const ctx = document.getElementById('comptesChart');
    if (!ctx) return;
    
    const labels = succursalesData.map(s => s.nom);
    const data = succursalesData.map(s => s.nb_comptes);
    
    comptesChart = new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: labels,
            datasets: [{
                data: data,
                backgroundColor: [
                    '#4a90e2',
                    '#ffd700',
                    '#48bb78',
                    '#ed8936',
                    '#9f7aea'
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
                            const percentage = ((context.parsed / total) * 100).toFixed(1);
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

// Graphique des fonds par succursale
function initFondsChart() {
    const ctx = document.getElementById('fondsChart');
    if (!ctx) return;
    
    const labels = succursalesData.map(s => s.nom);
    const data = succursalesData.map(s => parseFloat(s.fonds_total) || 0);
    
    fondsChart = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [{
                label: 'Fonds (TND)',
                data: data,
                backgroundColor: 'rgba(74, 144, 226, 0.8)',
                borderColor: '#4a90e2',
                borderWidth: 2,
                borderRadius: 8,
                borderSkipped: false,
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
                            return `Fonds: ${new Intl.NumberFormat('fr-TN').format(context.parsed.y)} TND`;
                        }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    grid: {
                        color: 'rgba(226, 232, 240, 0.5)'
                    },
                    ticks: {
                        callback: function(value) {
                            return new Intl.NumberFormat('fr-TN', {
                                notation: 'compact',
                                compactDisplay: 'short'
                            }).format(value) + ' TND';
                        }
                    }
                },
                x: {
                    grid: {
                        display: false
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

// Graphique d'évolution
function initEvolutionChart() {
    const ctx = document.getElementById('evolutionChart');
    if (!ctx) return;
    
    // Données simulées pour l'évolution
    const months = ['Jan', 'Fév', 'Mar', 'Avr', 'Mai', 'Jun'];
    const comptesData = [120, 135, 148, 162, 178, 195];
    const fondsData = [1200000, 1350000, 1480000, 1620000, 1780000, 1950000];
    
    evolutionChart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: months,
            datasets: [
                {
                    label: 'Nombre de Comptes',
                    data: comptesData,
                    borderColor: '#4a90e2',
                    backgroundColor: 'rgba(74, 144, 226, 0.1)',
                    borderWidth: 3,
                    fill: true,
                    tension: 0.4,
                    yAxisID: 'y'
                },
                {
                    label: 'Fonds Total (TND)',
                    data: fondsData,
                    borderColor: '#ffd700',
                    backgroundColor: 'rgba(255, 215, 0, 0.1)',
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
                        text: 'Fonds (TND)'
                    },
                    ticks: {
                        callback: function(value) {
                            return new Intl.NumberFormat('fr-TN', {
                                notation: 'compact'
                            }).format(value);
                        }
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

// Graphique des prêts
function initPretsChart() {
    const ctx = document.getElementById('pretsChart');
    if (!ctx) return;
    
    // Données des prêts par type
    const pretsData = [
        { type: 'Voiture', count: 15, color: '#4a90e2' },
        { type: 'Maison', count: 8, color: '#48bb78' },
        { type: 'Commercial', count: 12, color: '#ed8936' },
        { type: 'Autre', count: 5, color: '#9f7aea' }
    ];
    
    pretsChart = new Chart(ctx, {
        type: 'polarArea',
        data: {
            labels: pretsData.map(p => p.type),
            datasets: [{
                data: pretsData.map(p => p.count),
                backgroundColor: pretsData.map(p => p.color + '80'),
                borderColor: pretsData.map(p => p.color),
                borderWidth: 2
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
                        usePointStyle: true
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
                r: {
                    beginAtZero: true,
                    grid: {
                        color: 'rgba(226, 232, 240, 0.5)'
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
    }, 5000);
    
    // Gestion des modals
    setupModalEvents();
    
    // Gestion du redimensionnement
    window.addEventListener('resize', handleResize);
    
    // Animation des éléments au scroll
    setupScrollAnimations();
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
    if (comptesChart) comptesChart.update();
    if (fondsChart) fondsChart.update();
    if (evolutionChart) evolutionChart.update();
    if (pretsChart) pretsChart.update();
}

// Mettre à jour un graphique spécifique
function updateChart(chartType) {
    const button = event.target.closest('.btn-chart');
    const icon = button.querySelector('i');
    
    // Animation de rotation
    icon.style.animation = 'spin 1s linear';
    
    setTimeout(() => {
        icon.style.animation = '';
        
        // Simuler la mise à jour des données
        if (chartType === 'comptes' && comptesChart) {
            comptesChart.update('active');
        } else if (chartType === 'fonds' && fondsChart) {
            fondsChart.update('active');
        }
    }, 1000);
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
                
                // Réinitialiser les champs cachés
                const actionField = form.querySelector('input[name="action"]');
                const idField = form.querySelector('input[name="id"]');
                
                if (modalId === 'succursaleModal') {
                    actionField.value = 'create_succursale';
                    document.getElementById('succursaleModalTitle').textContent = 'Nouvelle Succursale';
                    document.getElementById('code_bancaire').disabled = false;
                } else if (modalId === 'employeModal') {
                    actionField.value = 'create_employe';
                    document.getElementById('employeModalTitle').textContent = 'Nouvel Employé';
                    if (idField) idField.value = '';
                }
            }
        }, 300);
    }
}

// Éditer une succursale
function editSuccursale(codeBancaire) {
    // Afficher un indicateur de chargement
    const modal = document.getElementById('succursaleModal');
    const form = modal.querySelector('form');
    form.innerHTML = '<div class="loading">Chargement des données de la succursale...</div>';
    
    // Récupérer les données complètes de la succursale
    fetch(`admin_dashboard.php?action=get_succursale&code=${encodeURIComponent(codeBancaire)}`)
        .then(response => response.json())
        .then(succursale => {
            if (!succursale) {
                alert('Erreur lors du chargement des données de la succursale');
                closeModal('succursaleModal');
                return;
            }
            
            // Reconstruire le formulaire
            form.innerHTML = `
                <input type="hidden" name="action" id="succursaleAction" value="update_succursale">
                <div class="form-group">
                    <label for="code_bancaire">Code Bancaire</label>
                    <input type="text" id="code_bancaire" name="code_bancaire" value="${succursale.code_bancaire}" readonly>
                </div>
                <div class="form-group">
                    <label for="nom">Nom de la succursale</label>
                    <input type="text" id="nom" name="nom" value="${succursale.nom || ''}" required>
                </div>
                <div class="form-group">
                    <label for="lieu">Lieu</label>
                    <input type="text" id="lieu" name="lieu" value="${succursale.lieu || ''}" required>
                </div>
                <div class="form-group">
                    <label for="stock_monnaie">Stock de monnaie (TND)</label>
                    <input type="number" id="stock_monnaie" name="stock_monnaie" value="${succursale.stock_monnaie || 0}" step="0.01" min="0" required>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-secondary" onclick="closeModal('succursaleModal')">Annuler</button>
                    <button type="submit" class="btn-primary">Enregistrer</button>
                </div>
            `;
            
            // Mettre à jour le titre du modal
            document.getElementById('succursaleModalTitle').textContent = 'Modifier la Succursale';
            
            // Réinitialiser les écouteurs d'événements
            setupModalEvents();
        })
        .catch(error => {
            console.error('Erreur:', error);
            alert('Une erreur est survenue lors du chargement des données de la succursale');
            closeModal('succursaleModal');
        });
}

// Supprimer une succursale
function deleteSuccursale(codeBancaire) {
    if (confirm('Êtes-vous sûr de vouloir supprimer cette succursale ?')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <input type="hidden" name="action" value="delete_succursale">
            <input type="hidden" name="code_bancaire" value="${codeBancaire}">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}

// Éditer un employé
function editEmploye(employeId) {
    // Cette fonction nécessiterait les données complètes de l'employé
    // Pour l'instant, on ouvre juste le modal
    document.getElementById('employeAction').value = 'update_employe';
    document.getElementById('employeModalTitle').textContent = 'Modifier l\'Employé';
    document.getElementById('employe_id').value = employeId;
    
    openModal('employeModal');
}

// Supprimer un employé
function deleteEmploye(employeId) {
    if (confirm('Êtes-vous sûr de vouloir supprimer cet employé ?')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <input type="hidden" name="action" value="delete_employe">
            <input type="hidden" name="id" value="${employeId}">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}

// Mettre à jour les statistiques
function updateStats() {
    const period = document.getElementById('statsPeriod').value;
    
    // Simuler la mise à jour des données selon la période
    console.log('Mise à jour des statistiques pour la période:', period);
    
    // Ici, on pourrait faire un appel AJAX pour récupérer les nouvelles données
    // et mettre à jour les graphiques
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
    
    const animatedElements = document.querySelectorAll('.chart-card, .table-container, .summary-table');
    animatedElements.forEach(el => observer.observe(el));
}

// Styles d'animation supplémentaires
const additionalStyles = document.createElement('style');
additionalStyles.textContent = `
    @keyframes spin {
        from { transform: rotate(0deg); }
        to { transform: rotate(360deg); }
    }
    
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

// Fonction utilitaire pour formater les nombres
function formatNumber(number, decimals = 2) {
    return new Intl.NumberFormat('fr-TN', {
        minimumFractionDigits: decimals,
        maximumFractionDigits: decimals
    }).format(number);
}

// Fonction utilitaire pour formater les devises
function formatCurrency(amount) {
    return new Intl.NumberFormat('fr-TN', {
        style: 'currency',
        currency: 'TND'
    }).format(amount);
}
