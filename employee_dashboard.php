<?php
require_once 'src/php/config.php';
require_once 'src/php/classes/Employe.php';
require_once 'src/php/classes/CompteBancaire.php';
require_once 'src/php/classes/DemandePret.php';
require_once 'src/php/classes/Ticket.php';

// Vérifier si l'utilisateur est connecté et est employé
if (!isLoggedIn() || getUserType() !== 'employe') {
    header('Location: login.php');
    exit();
}

$employe = new Employe();
$compte = new CompteBancaire();
$demandePret = new DemandePret();
$ticket = new Ticket();

$message = '';
$error = '';
$ticketGenerated = false;
$ticketId = null;

// Récupérer les informations de l'employé connecté
$employeData = $employe->getById($_SESSION['user_id']);

// Traitement des actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    switch ($action) {
        case 'create_compte':
            $nom = sanitizeInput($_POST['nom']);
            $prenom = sanitizeInput($_POST['prenom']);
            $age = intval($_POST['age']);
            $cin = sanitizeInput($_POST['cin']);
            $soldeInitial = floatval($_POST['solde_initial']);
            $email = sanitizeInput($_POST['email']);
            $motDePasse = $_POST['mot_de_passe'];
            $typeClient = sanitizeInput($_POST['type_client']);
            
            $numeroCompte = $compte->create($nom, $prenom, $age, $cin, $soldeInitial, $email, $motDePasse, $typeClient, $_SESSION['user_id']);
            
            if ($numeroCompte) {
                $message = "Compte créé avec succès. Numéro: $numeroCompte";
            } else {
                $error = 'Erreur lors de la création du compte.';
            }
            break;
            
        case 'depot':
            $numeroCompte = sanitizeInput($_POST['numero_compte']);
            $montant = floatval($_POST['montant']);
            
            if ($compte->depot($numeroCompte, $montant, $_SESSION['user_id'])) {
                $compteData = $compte->getByNumero($numeroCompte);
                $ticketId = $ticket->generateDepotTicket($numeroCompte, $montant, $compteData['solde'], $_SESSION['user_name']);
                $message = 'Dépôt effectué avec succès.';
                $ticketGenerated = true;
            } else {
                $error = 'Erreur lors du dépôt.';
            }
            break;
            
        case 'retrait':
            $numeroCompte = sanitizeInput($_POST['numero_compte']);
            $montant = floatval($_POST['montant']);
            
            if ($compte->retrait($numeroCompte, $montant, $_SESSION['user_id'])) {
                $compteData = $compte->getByNumero($numeroCompte);
                $ticketId = $ticket->generateRetraitTicket($numeroCompte, $montant, $compteData['solde'], $_SESSION['user_name']);
                $message = 'Retrait effectué avec succès.';
                $ticketGenerated = true;
            } else {
                $error = 'Erreur lors du retrait. Vérifiez le solde disponible.';
            }
            break;
            
        case 'transfert':
            $compteSource = sanitizeInput($_POST['compte_source']);
            $compteDestination = sanitizeInput($_POST['compte_destination']);
            $montant = floatval($_POST['montant']);
            
            if ($compte->transfert($compteSource, $compteDestination, $montant, $_SESSION['user_id'])) {
                $compteData = $compte->getByNumero($compteSource);
                $ticketId = $ticket->generateTransfertTicket($compteSource, $compteDestination, $montant, $compteData['solde'], $_SESSION['user_name']);
                $message = 'Transfert effectué avec succès.';
                $ticketGenerated = true;
            } else {
                $error = 'Erreur lors du transfert. Vérifiez les comptes et le solde disponible.';
            }
            break;
            
        case 'traiter_pret':
            $pretId = intval($_POST['pret_id']);
            $statut = sanitizeInput($_POST['statut']);
            
            if ($demandePret->traiter($pretId, $statut, $_SESSION['user_id'])) {
                $pretData = $demandePret->getById($pretId);
                $ticketId = $ticket->generatePretTicket($pretData, $statut, $_SESSION['user_name']);
                $message = "Demande de prêt $statut avec succès.";
                $ticketGenerated = true;
            } else {
                $error = 'Erreur lors du traitement de la demande de prêt.';
            }
            break;
    }
}

// Récupération des données pour l'affichage
$mesComptes = $employe->getComptesCreated($_SESSION['user_id']);
$demandesPrets = $demandePret->getEnAttenteForEmployee($_SESSION['user_id']);
$statsEmploye = $employe->getStats($_SESSION['user_id']);

// Calcul des statistiques
$totalComptes = count($mesComptes);
$totalFonds = array_sum(array_column($mesComptes, 'solde'));
$comptesVIP = count(array_filter($mesComptes, function($c) { return $c['type_client'] === 'vip'; }));
$demandesEnAttente = count($demandesPrets);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Employé - Zitouna Banque</title>
    <link rel="stylesheet" href="public/css/employee_dashboard.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-header">
            <div class="logo">
                <img src="public/img/logo.png" alt="Zitouna Banque" style="width: 40px; height: auto; margin-right: 10px;">
                <span>Espace Employé</span>
            </div>
        </div>
        
        <nav class="sidebar-nav">
            <a href="#dashboard" class="nav-item active" onclick="showSection('dashboard')">
                <i class="fas fa-chart-line"></i>
                <span>Tableau de Bord</span>
            </a>
            <a href="#comptes" class="nav-item" onclick="showSection('comptes')">
                <i class="fas fa-users"></i>
                <span>Comptes Clients</span>
            </a>
            <a href="#operations" class="nav-item" onclick="showSection('operations')">
                <i class="fas fa-exchange-alt"></i>
                <span>Opérations</span>
            </a>
            <a href="#prets" class="nav-item" onclick="showSection('prets')">
                <i class="fas fa-hand-holding-usd"></i>
                <span>Demandes de Prêts</span>
            </a>
            <a href="#historique" class="nav-item" onclick="showSection('historique')">
                <i class="fas fa-history"></i>
                <span>Historique</span>
            </a>
            <a href="#statistiques" class="nav-item" onclick="showSection('statistiques')">
                <i class="fas fa-chart-pie"></i>
                <span>Statistiques</span>
            </a>
        </nav>
        
        <div class="sidebar-footer">
            <div class="user-info">
                <i class="fas fa-user-tie"></i>
                <div class="user-details">
                    <span class="user-name"><?php echo htmlspecialchars($_SESSION['user_name']); ?></span>
                    <span class="user-role">Employé</span>
                </div>
            </div>
            <a href="logout.php" class="logout-btn">
                <i class="fas fa-sign-out-alt"></i>
                <span>Déconnexion</span>
            </a>
        </div>
    </div>

    <!-- Contenu principal -->
    <div class="main-content">
        <!-- Header -->
        <header class="header">
            <div class="header-left">
                <button class="sidebar-toggle" onclick="toggleSidebar()">
                    <i class="fas fa-bars"></i>
                </button>
                <h1 class="page-title">Dashboard Employé</h1>
            </div>
            <div class="header-right">
                <div class="header-stats">
                    <div class="stat-item">
                        <i class="fas fa-users"></i>
                        <span><?php echo $totalComptes; ?> Comptes</span>
                    </div>
                    <div class="stat-item">
                        <i class="fas fa-star"></i>
                        <span><?php echo $comptesVIP; ?> VIP</span>
                    </div>
                    <div class="stat-item">
                        <i class="fas fa-bell"></i>
                        <span><?php echo $demandesEnAttente; ?> Demandes</span>
                    </div>
                </div>
            </div>
        </header>

        <!-- Messages -->
        <?php if ($message): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <span><?php echo htmlspecialchars($message); ?></span>
                <?php if ($ticketGenerated && $ticketId): ?>
                    <button class="btn-print" onclick="printTicket(<?php echo $ticketId; ?>)">
                        <i class="fas fa-print"></i>
                        Imprimer le ticket
                    </button>
                <?php endif; ?>
                <button class="alert-close" onclick="this.parentElement.remove()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-triangle"></i>
                <span><?php echo htmlspecialchars($error); ?></span>
                <button class="alert-close" onclick="this.parentElement.remove()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        <?php endif; ?>

        <!-- Section Dashboard -->
        <div id="dashboard" class="content-section active">
            <div class="dashboard-grid">
                <!-- Cartes de statistiques -->
                <div class="stats-cards">
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-users"></i>
                        </div>
                        <div class="stat-content">
                            <h3><?php echo $totalComptes; ?></h3>
                            <p>Comptes Créés</p>
                        </div>
                        <div class="stat-trend">
                            <i class="fas fa-arrow-up"></i>
                            <span>+5%</span>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-coins"></i>
                        </div>
                        <div class="stat-content">
                            <h3><?php echo number_format($totalFonds, 0); ?></h3>
                            <p>Fonds Gérés (TND)</p>
                        </div>
                        <div class="stat-trend">
                            <i class="fas fa-arrow-up"></i>
                            <span>+12%</span>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-star"></i>
                        </div>
                        <div class="stat-content">
                            <h3><?php echo $comptesVIP; ?></h3>
                            <p>Clients VIP</p>
                        </div>
                        <div class="stat-trend">
                            <i class="fas fa-arrow-up"></i>
                            <span>+8%</span>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-hand-holding-usd"></i>
                        </div>
                        <div class="stat-content">
                            <h3><?php echo $demandesEnAttente; ?></h3>
                            <p>Prêts en Attente</p>
                        </div>
                        <div class="stat-trend">
                            <i class="fas fa-clock"></i>
                            <span>Urgent</span>
                        </div>
                    </div>
                </div>

                <!-- Actions rapides -->
                <div class="quick-actions">
                    <div class="actions-header">
                        <h3>Actions Rapides</h3>
                    </div>
                    <div class="actions-grid">
                        <button class="action-btn" onclick="openModal('compteModal')">
                            <i class="fas fa-user-plus"></i>
                            <span>Nouveau Compte</span>
                        </button>
                        <button class="action-btn" onclick="openModal('depotModal')">
                            <i class="fas fa-plus-circle"></i>
                            <span>Dépôt</span>
                        </button>
                        <button class="action-btn" onclick="openModal('retraitModal')">
                            <i class="fas fa-minus-circle"></i>
                            <span>Retrait</span>
                        </button>
                        <button class="action-btn" onclick="openModal('transfertModal')">
                            <i class="fas fa-exchange-alt"></i>
                            <span>Transfert</span>
                        </button>
                    </div>
                </div>

                <!-- Comptes récents -->
                <div class="recent-accounts">
                    <div class="section-header">
                        <h3>Comptes Récents</h3>
                        <button class="btn-primary" onclick="showSection('comptes')">
                            Voir Tous
                        </button>
                    </div>
                    <div class="accounts-list">
                        <?php foreach (array_slice($mesComptes, 0, 5) as $compteItem): ?>
                        <div class="account-item">
                            <div class="account-avatar">
                                <i class="fas fa-user"></i>
                            </div>
                            <div class="account-info">
                                <h4><?php echo htmlspecialchars($compteItem['prenom'] . ' ' . $compteItem['nom']); ?></h4>
                                <p><?php echo htmlspecialchars($compteItem['numero_compte']); ?></p>
                            </div>
                            <div class="account-balance">
                                <span class="balance"><?php echo number_format($compteItem['solde'], 2); ?> TND</span>
                                <?php if ($compteItem['type_client'] === 'vip'): ?>
                                    <span class="vip-badge">VIP</span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Section Comptes -->
        <div id="comptes" class="content-section">
            <div class="section-header">
                <h2>Gestion des Comptes Clients</h2>
                <button class="btn-primary" onclick="openModal('compteModal')">
                    <i class="fas fa-plus"></i>
                    Nouveau Compte
                </button>
            </div>
            
            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Numéro de Compte</th>
                            <th>Client</th>
                            <th>Email</th>
                            <th>Solde</th>
                            <th>Type</th>
                            <th>Date Création</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($mesComptes as $compteItem): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($compteItem['numero_compte']); ?></td>
                            <td><?php echo htmlspecialchars($compteItem['prenom'] . ' ' . $compteItem['nom']); ?></td>
                            <td><?php echo htmlspecialchars($compteItem['email']); ?></td>
                            <td><?php echo number_format($compteItem['solde'], 2); ?> TND</td>
                            <td>
                                <?php if ($compteItem['type_client'] === 'vip'): ?>
                                    <span class="status-badge status-vip">VIP</span>
                                <?php else: ?>
                                    <span class="status-badge status-normal">Normal</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo date('d/m/Y', strtotime($compteItem['date_creation'])); ?></td>
                            <td>
                                <div class="action-buttons">
                                    <button class="btn-view" onclick="viewAccount('<?php echo $compteItem['numero_compte']; ?>')">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <button class="btn-history" onclick="viewHistory('<?php echo $compteItem['numero_compte']; ?>')">
                                        <i class="fas fa-history"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Section Opérations -->
        <div id="operations" class="content-section">
            <div class="section-header">
                <h2>Opérations Bancaires</h2>
            </div>
            
            <div class="operations-grid">
                <div class="operation-card">
                    <div class="operation-header">
                        <i class="fas fa-plus-circle"></i>
                        <h3>Dépôt</h3>
                    </div>
                    <p>Effectuer un dépôt sur un compte client</p>
                    <button class="btn-operation" onclick="openModal('depotModal')">
                        Effectuer un Dépôt
                    </button>
                </div>
                
                <div class="operation-card">
                    <div class="operation-header">
                        <i class="fas fa-minus-circle"></i>
                        <h3>Retrait</h3>
                    </div>
                    <p>Effectuer un retrait d'un compte client</p>
                    <button class="btn-operation" onclick="openModal('retraitModal')">
                        Effectuer un Retrait
                    </button>
                </div>
                
                <div class="operation-card">
                    <div class="operation-header">
                        <i class="fas fa-exchange-alt"></i>
                        <h3>Transfert</h3>
                    </div>
                    <p>Transférer des fonds entre deux comptes</p>
                    <button class="btn-operation" onclick="openModal('transfertModal')">
                        Effectuer un Transfert
                    </button>
                </div>
                
                <div class="operation-card">
                    <div class="operation-header">
                        <i class="fas fa-search"></i>
                        <h3>Consultation</h3>
                    </div>
                    <p>Consulter l'historique d'un compte</p>
                    <button class="btn-operation" onclick="openModal('historiqueModal')">
                        Consulter l'Historique
                    </button>
                </div>
            </div>
        </div>

        <!-- Section Prêts -->
        <div id="prets" class="content-section">
            <div class="section-header">
                <h2>Demandes de Prêts</h2>
                <div class="filter-controls">
                    <select id="pretFilter" onchange="filterPrets()">
                        <option value="all">Toutes les demandes</option>
                        <option value="en_attente">En attente</option>
                        <option value="approuve">Approuvées</option>
                        <option value="rejete">Rejetées</option>
                    </select>
                </div>
            </div>
            
            <div class="prets-grid">
                <?php foreach ($demandesPrets as $pret): ?>
                <div class="pret-card">
                    <div class="pret-header">
                        <div class="client-info">
                            <h4><?php echo htmlspecialchars($pret['prenom'] . ' ' . $pret['nom']); ?></h4>
                            <p><?php echo htmlspecialchars($pret['numero_compte']); ?></p>
                        </div>
                        <div class="pret-amount">
                            <span><?php echo number_format($pret['montant_demande'], 2); ?> TND</span>
                        </div>
                    </div>
                    <div class="pret-details">
                        <div class="detail-item">
                            <span class="label">Type:</span>
                            <span class="value"><?php echo ucfirst($pret['type_pret']); ?></span>
                        </div>
                        <div class="detail-item">
                            <span class="label">Durée:</span>
                            <span class="value"><?php echo $pret['duree_mois']; ?> mois</span>
                        </div>
                        <div class="detail-item">
                            <span class="label">Solde actuel:</span>
                            <span class="value"><?php echo number_format($pret['solde'], 2); ?> TND</span>
                        </div>
                    </div>
                    <div class="pret-description">
                        <p><?php echo htmlspecialchars($pret['description']); ?></p>
                    </div>
                    <div class="pret-actions">
                        <button class="btn-approve" onclick="traiterPret(<?php echo $pret['id']; ?>, 'approuve')">
                            <i class="fas fa-check"></i>
                            Approuver
                        </button>
                        <button class="btn-reject" onclick="traiterPret(<?php echo $pret['id']; ?>, 'rejete')">
                            <i class="fas fa-times"></i>
                            Rejeter
                        </button>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Section Historique -->
        <div id="historique" class="content-section">
            <div class="section-header">
                <h2>Historique des Opérations</h2>
                <button class="btn-primary" onclick="openModal('historiqueModal')">
                    <i class="fas fa-search"></i>
                    Consulter un Compte
                </button>
            </div>
            
            <div id="historique-content">
                <div class="empty-state">
                    <i class="fas fa-search"></i>
                    <h3>Sélectionnez un compte</h3>
                    <p>Utilisez le bouton "Consulter un Compte" pour afficher l'historique des transactions</p>
                </div>
            </div>
        </div>

        <!-- Section Statistiques -->
        <div id="statistiques" class="content-section">
            <div class="section-header">
                <h2>Mes Statistiques</h2>
                <button class="btn-primary" onclick="generateStatsTicket()">
                    <i class="fas fa-print"></i>
                    Imprimer les Statistiques
                </button>
            </div>
            
            <div class="stats-dashboard">
                <div class="chart-container">
                    <div class="chart-card">
                        <div class="chart-header">
                            <h3>Répartition des Comptes</h3>
                        </div>
                        <div class="chart-content">
                            <canvas id="comptesTypeChart"></canvas>
                        </div>
                    </div>
                    
                    <div class="chart-card">
                        <div class="chart-header">
                            <h3>Évolution Mensuelle</h3>
                        </div>
                        <div class="chart-content">
                            <canvas id="evolutionChart"></canvas>
                        </div>
                    </div>
                </div>
                
                <div class="performance-metrics">
                    <h3>Indicateurs de Performance</h3>
                    <div class="metrics-grid">
                        <div class="metric-item">
                            <div class="metric-value"><?php echo $statsEmploye['nb_comptes_crees']; ?></div>
                            <div class="metric-label">Comptes Créés</div>
                        </div>
                        <div class="metric-item">
                            <div class="metric-value"><?php echo $statsEmploye['nb_transactions']; ?></div>
                            <div class="metric-label">Transactions</div>
                        </div>
                        <div class="metric-item">
                            <div class="metric-value"><?php echo number_format($totalFonds / 1000, 1); ?>K</div>
                            <div class="metric-label">Fonds Gérés (TND)</div>
                        </div>
                        <div class="metric-item">
                            <div class="metric-value"><?php echo round(($comptesVIP / max($totalComptes, 1)) * 100, 1); ?>%</div>
                            <div class="metric-label">Taux VIP</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modals -->
    <!-- Modal Nouveau Compte -->
    <div id="compteModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Nouveau Compte Client</h3>
                <button class="modal-close" onclick="closeModal('compteModal')">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="create_compte">
                <div class="modal-body">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="nom">Nom</label>
                            <input type="text" id="nom" name="nom" required>
                        </div>
                        <div class="form-group">
                            <label for="prenom">Prénom</label>
                            <input type="text" id="prenom" name="prenom" required>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="age">Âge</label>
                            <input type="number" id="age" name="age" min="18" max="100" required>
                        </div>
                        <div class="form-group">
                            <label for="cin">CIN</label>
                            <input type="text" id="cin" name="cin" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" required>
                    </div>
                    <div class="form-group">
                        <label for="mot_de_passe">Mot de Passe</label>
                        <input type="password" id="mot_de_passe" name="mot_de_passe" required>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="solde_initial">Solde Initial (TND)</label>
                            <input type="number" id="solde_initial" name="solde_initial" step="0.01" min="0" required>
                        </div>
                        <div class="form-group">
                            <label for="type_client">Type de Client</label>
                            <select id="type_client" name="type_client" required>
                                <option value="normal">Normal</option>
                                <option value="vip">VIP</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-secondary" onclick="closeModal('compteModal')">Annuler</button>
                    <button type="submit" class="btn-primary">Créer le Compte</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Dépôt -->
    <div id="depotModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Effectuer un Dépôt</h3>
                <button class="modal-close" onclick="closeModal('depotModal')">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="depot">
                <div class="modal-body">
                    <div class="form-group">
                        <label for="depot_numero_compte">Numéro de Compte</label>
                        <select id="depot_numero_compte" name="numero_compte" required>
                            <option value="">Sélectionnez un compte</option>
                            <?php foreach ($mesComptes as $compteItem): ?>
                            <option value="<?php echo $compteItem['numero_compte']; ?>">
                                <?php echo $compteItem['numero_compte'] . ' - ' . $compteItem['prenom'] . ' ' . $compteItem['nom']; ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="depot_montant">Montant (TND)</label>
                        <input type="number" id="depot_montant" name="montant" step="0.01" min="0.01" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-secondary" onclick="closeModal('depotModal')">Annuler</button>
                    <button type="submit" class="btn-primary">Effectuer le Dépôt</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Retrait -->
    <div id="retraitModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Effectuer un Retrait</h3>
                <button class="modal-close" onclick="closeModal('retraitModal')">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="retrait">
                <div class="modal-body">
                    <div class="form-group">
                        <label for="retrait_numero_compte">Numéro de Compte</label>
                        <select id="retrait_numero_compte" name="numero_compte" required>
                            <option value="">Sélectionnez un compte</option>
                            <?php foreach ($mesComptes as $compteItem): ?>
                            <option value="<?php echo $compteItem['numero_compte']; ?>" data-solde="<?php echo $compteItem['solde']; ?>">
                                <?php echo $compteItem['numero_compte'] . ' - ' . $compteItem['prenom'] . ' ' . $compteItem['nom'] . ' (Solde: ' . number_format($compteItem['solde'], 2) . ' TND)'; ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="retrait_montant">Montant (TND)</label>
                        <input type="number" id="retrait_montant" name="montant" step="0.01" min="0.01" required>
                        <small class="form-help">Solde disponible: <span id="solde_disponible">-</span></small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-secondary" onclick="closeModal('retraitModal')">Annuler</button>
                    <button type="submit" class="btn-primary">Effectuer le Retrait</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Transfert -->
    <div id="transfertModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Effectuer un Transfert</h3>
                <button class="modal-close" onclick="closeModal('transfertModal')">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="transfert">
                <div class="modal-body">
                    <div class="form-group">
                        <label for="compte_source">Compte Source</label>
                        <select id="compte_source" name="compte_source" required>
                            <option value="">Sélectionnez le compte source</option>
                            <?php foreach ($mesComptes as $compteItem): ?>
                            <option value="<?php echo $compteItem['numero_compte']; ?>" data-solde="<?php echo $compteItem['solde']; ?>">
                                <?php echo $compteItem['numero_compte'] . ' - ' . $compteItem['prenom'] . ' ' . $compteItem['nom'] . ' (Solde: ' . number_format($compteItem['solde'], 2) . ' TND)'; ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="compte_destination">Compte Destination</label>
                        <input type="text" id="compte_destination" name="compte_destination" placeholder="Numéro de compte destination" required>
                    </div>
                    <div class="form-group">
                        <label for="transfert_montant">Montant (TND)</label>
                        <input type="number" id="transfert_montant" name="montant" step="0.01" min="0.01" required>
                        <small class="form-help">Solde disponible: <span id="solde_source">-</span></small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-secondary" onclick="closeModal('transfertModal')">Annuler</button>
                    <button type="submit" class="btn-primary">Effectuer le Transfert</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Historique -->
    <div id="historiqueModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Consulter l'Historique</h3>
                <button class="modal-close" onclick="closeModal('historiqueModal')">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label for="historique_compte">Numéro de Compte</label>
                    <select id="historique_compte" onchange="loadHistory()">
                        <option value="">Sélectionnez un compte</option>
                        <?php foreach ($mesComptes as $compteItem): ?>
                        <option value="<?php echo $compteItem['numero_compte']; ?>">
                            <?php echo $compteItem['numero_compte'] . ' - ' . $compteItem['prenom'] . ' ' . $compteItem['nom']; ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div id="history-results">
                    <div class="empty-state">
                        <i class="fas fa-history"></i>
                        <p>Sélectionnez un compte pour voir l'historique</p>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-secondary" onclick="closeModal('historiqueModal')">Fermer</button>
                <button type="button" class="btn-primary" onclick="printHistory()" disabled id="printHistoryBtn">
                    <i class="fas fa-print"></i>
                    Imprimer l'Historique
                </button>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script>
        // Données pour les graphiques
        const mesComptesData = <?php echo json_encode($mesComptes); ?>;
        const statsEmploye = <?php echo json_encode($statsEmploye); ?>;
    </script>
    <script src="public/js/employee_dashboard.js"></script>
</body>
</html>
