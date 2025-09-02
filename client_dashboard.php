<?php
require_once 'src/php/config.php';
require_once 'src/php/classes/CompteBancaire.php';
require_once 'src/php/classes/DemandePret.php';

// Vérifier si l'utilisateur est connecté et est client
if (!isLoggedIn() || getUserType() !== 'client') {
    header('Location: login.php');
    exit();
}

$compte = new CompteBancaire();
$demandePret = new DemandePret();

$message = '';
$error = '';

// Récupérer les informations du compte client
$compteData = $compte->getByUserId($_SESSION['user_id']);

// Initialiser les variables
$historique = [];
$mesDemandes = [];

if (!$compteData) {
    $error = 'Compte non trouvé.';
} else {
    // Récupérer l'historique des transactions
    $historiqueRaw = $compte->getHistorique($compteData['numero_compte']);
    
    // Nettoyer et formater les données de l'historique
    $historique = array_map(function($transaction) {
        return [
            'type' => $transaction['type_transaction'] ?? 'inconnu',
            'montant' => (float)($transaction['montant'] ?? 0),
            'date_transaction' => $transaction['date_transaction'] ?? date('Y-m-d H:i:s'),
            'description' => $transaction['description'] ?? 'Transaction bancaire',
            'compte_source' => $transaction['compte_source'] ?? '',
            'compte_destination' => $transaction['compte_destination'] ?? ''
        ];
    }, $historiqueRaw);
    
    // Récupérer les demandes de prêts du client
    $mesDemandes = $demandePret->getByClient($compteData['numero_compte']);
}

// Traitement des actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'demande_pret') {
        $typePret = sanitizeInput($_POST['type_pret']);
        $montantDemande = floatval($_POST['montant_demande']);
        $dureeMois = intval($_POST['duree_mois']);
        $description = sanitizeInput($_POST['description']);
        $revenus = floatval($_POST['revenus']);
        $profession = sanitizeInput($_POST['profession']);
        
        if ($demandePret->create($_SESSION['user_id'], $typePret, $montantDemande, $dureeMois, $description, $revenus, $profession)) {
            $message = 'Votre demande de prêt a été soumise avec succès. Elle sera examinée par notre équipe.';
        } else {
            $error = 'Erreur lors de la soumission de la demande de prêt.';
        }
        
        // Recharger les demandes
        $mesDemandes = $demandePret->getByClient($_SESSION['user_id']);
    }
}

// Calculer les statistiques du compte
$totalTransactions = count($historique);
$totalDepots = 0;
$totalRetraits = 0;
$derniereMouvement = null;

foreach ($historique as $transaction) {
    if ($transaction['type'] === 'depot') {
        $totalDepots += $transaction['montant'];
    } elseif ($transaction['type'] === 'retrait') {
        $totalRetraits += $transaction['montant'];
    }
}

if (!empty($historique)) {
    $derniereMouvement = $historique[0];
}

// Calculer le statut du compte
$statusCompte = $compteData['type_client'] === 'vip' ? 'VIP' : 'Standard';
$statusColor = $compteData['type_client'] === 'vip' ? 'gold' : 'blue';
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mon Espace Client - Zitouna Banque</title>
    <link rel="stylesheet" href="public/css/client_dashboard.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <!-- Header -->
    <header class="header">
        <div class="header-content">
            <div class="logo">
                <i class="fas fa-university"></i>
                <span>Zitouna Banque</span>
            </div>
            <div class="user-info">
                <div class="user-details">
                    <span class="user-name"><?php echo htmlspecialchars($compteData['prenom'] . ' ' . $compteData['nom']); ?></span>
                    <span class="user-status status-<?php echo $statusColor; ?>"><?php echo $statusCompte; ?></span>
                </div>
                <div class="user-avatar">
                    <i class="fas fa-user"></i>
                </div>
                <a href="logout.php" class="logout-btn" title="Déconnexion">
                    <i class="fas fa-sign-out-alt"></i>
                </a>
            </div>
        </div>
    </header>

    <!-- Navigation -->
    <nav class="navigation">
        <div class="nav-content">
            <a href="#dashboard" class="nav-item active" onclick="showSection('dashboard')">
                <i class="fas fa-chart-line"></i>
                <span>Tableau de Bord</span>
            </a>
            <a href="#compte" class="nav-item" onclick="showSection('compte')">
                <i class="fas fa-credit-card"></i>
                <span>Mon Compte</span>
            </a>
            <a href="#historique" class="nav-item" onclick="showSection('historique')">
                <i class="fas fa-history"></i>
                <span>Historique</span>
            </a>
            <a href="#prets" class="nav-item" onclick="showSection('prets')">
                <i class="fas fa-hand-holding-usd"></i>
                <span>Mes Prêts</span>
            </a>
            <a href="#demande-pret" class="nav-item" onclick="showSection('demande-pret')">
                <i class="fas fa-plus-circle"></i>
                <span>Demander un Prêt</span>
            </a>
        </div>
    </nav>

    <!-- Contenu principal -->
    <main class="main-content">
        <!-- Messages -->
        <?php if ($message): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <span><?php echo htmlspecialchars($message); ?></span>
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
        <section id="dashboard" class="content-section active">
            <div class="section-header">
                <h1>Bienvenue, <?php echo htmlspecialchars($compteData['prenom']); ?> !</h1>
                <p>Voici un aperçu de votre compte bancaire</p>
            </div>

            <!-- Carte de solde principale -->
            <div class="balance-card">
                <div class="balance-header">
                    <div class="balance-info">
                        <h2>Solde Actuel</h2>
                        <p>Compte N° <?php echo htmlspecialchars($compteData['numero_compte']); ?></p>
                    </div>
                    <div class="balance-status">
                        <span class="status-badge status-<?php echo $statusColor; ?>"><?php echo $statusCompte; ?></span>
                    </div>
                </div>
                <div class="balance-amount">
                    <span class="amount"><?php echo number_format($compteData['solde'], 2); ?></span>
                    <span class="currency">TND</span>
                </div>
                <div class="balance-footer">
                    <div class="last-update">
                        <i class="fas fa-clock"></i>
                        <span>Dernière mise à jour: <?php echo date('d/m/Y H:i'); ?></span>
                    </div>
                    <?php if ($derniereMouvement): ?>
                    <div class="last-transaction">
                        <i class="fas fa-exchange-alt"></i>
                        <span>Dernier mouvement: <?php echo ucfirst($derniereMouvement['type']); ?> de <?php echo number_format($derniereMouvement['montant'], 2); ?> TND</span>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Statistiques rapides -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-arrow-up"></i>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo number_format($totalDepots, 2); ?> TND</h3>
                        <p>Total Dépôts</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-arrow-down"></i>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo number_format($totalRetraits, 2); ?> TND</h3>
                        <p>Total Retraits</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-exchange-alt"></i>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo $totalTransactions; ?></h3>
                        <p>Transactions</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-hand-holding-usd"></i>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo count($mesDemandes); ?></h3>
                        <p>Demandes de Prêts</p>
                    </div>
                </div>
            </div>

            <!-- Actions rapides -->
            <div class="quick-actions">
                <h3>Actions Rapides</h3>
                <div class="actions-grid">
                    <button class="action-btn" onclick="showSection('historique')">
                        <i class="fas fa-history"></i>
                        <span>Voir l'Historique</span>
                    </button>
                    <button class="action-btn" onclick="showSection('demande-pret')">
                        <i class="fas fa-plus-circle"></i>
                        <span>Demander un Prêt</span>
                    </button>
                    <button class="action-btn" onclick="showSection('compte')">
                        <i class="fas fa-user-edit"></i>
                        <span>Mes Informations</span>
                    </button>
                    <button class="action-btn" onclick="printAccountSummary()">
                        <i class="fas fa-print"></i>
                        <span>Imprimer Relevé</span>
                    </button>
                </div>
            </div>

            <!-- Graphique des transactions -->
            <div class="chart-container">
                <div class="chart-header">
                    <h3>Évolution de votre Solde</h3>
                    <select id="chartPeriod" onchange="updateChart()">
                        <option value="6">6 derniers mois</option>
                        <option value="12">12 derniers mois</option>
                        <option value="24">24 derniers mois</option>
                    </select>
                </div>
                <div class="chart-content">
                    <canvas id="balanceChart"></canvas>
                </div>
            </div>
        </section>

        <!-- Section Mon Compte -->
        <section id="compte" class="content-section">
            <div class="section-header">
                <h2>Informations de Mon Compte</h2>
                <p>Détails de votre compte bancaire</p>
            </div>

            <div class="account-details">
                <div class="detail-card">
                    <div class="detail-header">
                        <i class="fas fa-user"></i>
                        <h3>Informations Personnelles</h3>
                    </div>
                    <div class="detail-content">
                        <div class="detail-row">
                            <span class="label">Nom complet:</span>
                            <span class="value"><?php echo htmlspecialchars($compteData['prenom'] . ' ' . $compteData['nom']); ?></span>
                        </div>
                        <div class="detail-row">
                            <span class="label">Âge:</span>
                            <span class="value"><?php echo htmlspecialchars($compteData['age']); ?> ans</span>
                        </div>
                        <div class="detail-row">
                            <span class="label">CIN:</span>
                            <span class="value"><?php echo htmlspecialchars($compteData['cin']); ?></span>
                        </div>
                        <div class="detail-row">
                            <span class="label">Email:</span>
                            <span class="value"><?php echo htmlspecialchars($compteData['email']); ?></span>
                        </div>
                    </div>
                </div>

                <div class="detail-card">
                    <div class="detail-header">
                        <i class="fas fa-credit-card"></i>
                        <h3>Informations du Compte</h3>
                    </div>
                    <div class="detail-content">
                        <div class="detail-row">
                            <span class="label">Numéro de compte:</span>
                            <span class="value"><?php echo htmlspecialchars($compteData['numero_compte']); ?></span>
                        </div>
                        <div class="detail-row">
                            <span class="label">Type de compte:</span>
                            <span class="value">
                                <span class="status-badge status-<?php echo $statusColor; ?>"><?php echo $statusCompte; ?></span>
                            </span>
                        </div>
                        <div class="detail-row">
                            <span class="label">Date d'ouverture:</span>
                            <span class="value"><?php echo date('d/m/Y', strtotime($compteData['date_creation'])); ?></span>
                        </div>
                        <div class="detail-row">
                            <span class="label">Solde actuel:</span>
                            <span class="value balance-amount"><?php echo number_format($compteData['solde'], 2); ?> TND</span>
                        </div>
                    </div>
                </div>

                <div class="detail-card">
                    <div class="detail-header">
                        <i class="fas fa-shield-alt"></i>
                        <h3>Sécurité du Compte</h3>
                    </div>
                    <div class="detail-content">
                        <div class="detail-row">
                            <span class="label">Statut du compte:</span>
                            <span class="value">
                                <span class="status-badge status-green">Actif</span>
                            </span>
                        </div>
                        <div class="detail-row">
                            <span class="label">Dernière connexion:</span>
                            <span class="value"><?php echo date('d/m/Y H:i'); ?></span>
                        </div>
                        <div class="detail-row">
                            <span class="label">Niveau de sécurité:</span>
                            <span class="value">
                                <span class="security-level">
                                    <i class="fas fa-star"></i>
                                    <i class="fas fa-star"></i>
                                    <i class="fas fa-star"></i>
                                    <i class="fas fa-star"></i>
                                    <i class="far fa-star"></i>
                                    Élevé
                                </span>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Section Historique -->
        <section id="historique" class="content-section">
            <div class="section-header">
                <h2>Historique des Transactions</h2>
                <div class="header-actions">
                    <select id="historyFilter" onchange="filterHistory()">
                        <option value="all">Toutes les transactions</option>
                        <option value="depot">Dépôts</option>
                        <option value="retrait">Retraits</option>
                        <option value="transfert">Transferts</option>
                    </select>
                    <button class="btn-primary" onclick="printHistory()">
                        <i class="fas fa-print"></i>
                        Imprimer
                    </button>
                </div>
            </div>

            <div class="transactions-container">
                <?php if (empty($historique)): ?>
                    <div class="empty-state">
                        <i class="fas fa-history"></i>
                        <h3>Aucune transaction</h3>
                        <p>Vous n'avez encore effectué aucune transaction</p>
                    </div>
                <?php else: ?>
                    <div class="transactions-list">
                        <?php 
                        foreach ($historique as $transaction): 
                            // Définir les icônes par type de transaction
                            $transactionType = in_array($transaction['type'], ['depot', 'retrait', 'transfert']) 
                                ? $transaction['type'] 
                                : 'inconnu';
                            
                            $icons = [
                                'depot' => 'fa-plus-circle',
                                'retrait' => 'fa-minus-circle',
                                'transfert' => 'fa-exchange-alt',
                                'inconnu' => 'fa-circle'
                            ];
                            
                            $iconClass = $icons[$transactionType] ?? 'fa-circle';
                            $typeLabel = ucfirst($transactionType);
                            $montantPrefix = $transactionType === 'depot' ? '+' : '-';
                            $montant = number_format($transaction['montant'], 2);
                        ?>
                        <div class="transaction-item" data-type="<?php echo htmlspecialchars($transactionType); ?>">
                            <div class="transaction-icon <?php echo htmlspecialchars($transactionType); ?>">
                                <i class="fas <?php echo $iconClass; ?>"></i>
                            </div>
                            <div class="transaction-details">
                                <div class="transaction-type"><?php echo $typeLabel; ?></div>
                                <div class="transaction-date"><?php echo date('d/m/Y H:i', strtotime($transaction['date_transaction'])); ?></div>
                                <div class="transaction-description">
                                    <?php echo htmlspecialchars($transaction['description']); ?>
                                </div>
                            </div>
                            <div class="transaction-amount <?php echo htmlspecialchars($transactionType); ?>">
                                <?php echo $montantPrefix . $montant; ?> TND
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </section>

        <!-- Section Mes Prêts -->
        <section id="prets" class="content-section">
            <div class="section-header">
                <h2>Mes Demandes de Prêts</h2>
                <button class="btn-primary" onclick="showSection('demande-pret')">
                    <i class="fas fa-plus"></i>
                    Nouvelle Demande
                </button>
            </div>

            <div class="prets-container">
                <?php if (empty($mesDemandes)): ?>
                    <div class="empty-state">
                        <i class="fas fa-hand-holding-usd"></i>
                        <h3>Aucune demande de prêt</h3>
                        <p>Vous n'avez pas encore fait de demande de prêt</p>
                        <button class="btn-primary" onclick="showSection('demande-pret')">
                            <i class="fas fa-plus"></i>
                            Faire une Demande
                        </button>
                    </div>
                <?php else: ?>
                    <div class="prets-grid">
                        <?php foreach ($mesDemandes as $pret): ?>
                        <div class="pret-card">
                            <div class="pret-header">
                                <div class="pret-type">
                                    <i class="fas <?php echo $pret['type_pret'] === 'voiture' ? 'fa-car' : ($pret['type_pret'] === 'maison' ? 'fa-home' : 'fa-briefcase'); ?>"></i>
                                    <span><?php echo ucfirst($pret['type_pret']); ?></span>
                                </div>
                                <div class="pret-status">
                                    <?php
                                    $statusClasses = [
                                        'en_attente' => 'status-warning',
                                        'approuve' => 'status-success',
                                        'rejete' => 'status-error'
                                    ];
                                    $statusTexts = [
                                        'en_attente' => 'En Attente',
                                        'approuve' => 'Approuvé',
                                        'rejete' => 'Rejeté'
                                    ];
                                    ?>
                                    <span class="status-badge <?php echo $statusClasses[$pret['statut']]; ?>">
                                        <?php echo $statusTexts[$pret['statut']]; ?>
                                    </span>
                                </div>
                            </div>
                            <div class="pret-content">
                                <div class="pret-amount">
                                    <span class="amount"><?php echo number_format($pret['montant_demande'], 2); ?></span>
                                    <span class="currency">TND</span>
                                </div>
                                <div class="pret-details">
                                    <div class="detail-item">
                                        <span class="label">Durée:</span>
                                        <span class="value"><?php echo $pret['duree_mois']; ?> mois</span>
                                    </div>
                                    <div class="detail-item">
                                        <span class="label">Date de demande:</span>
                                        <span class="value"><?php echo date('d/m/Y', strtotime($pret['date_demande'])); ?></span>
                                    </div>
                                </div>
                                <div class="pret-description">
                                    <p><?php echo htmlspecialchars($pret['description']); ?></p>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </section>

        <!-- Section Demande de Prêt -->
        <section id="demande-pret" class="content-section">
            <div class="section-header">
                <h2>Demander un Prêt</h2>
                <p>Remplissez le formulaire ci-dessous pour soumettre votre demande</p>
            </div>

            <div class="loan-form-container">
                <form method="POST" class="loan-form">
                    <input type="hidden" name="action" value="demande_pret">
                    
                    <div class="form-section">
                        <h3>Type de Prêt</h3>
                        <div class="loan-types">
                            <label class="loan-type-card">
                                <input type="radio" name="type_pret" value="voiture" required>
                                <div class="card-content">
                                    <i class="fas fa-car"></i>
                                    <h4>Prêt Auto</h4>
                                    <p>Pour l'achat d'un véhicule neuf ou d'occasion</p>
                                </div>
                            </label>
                            
                            <label class="loan-type-card">
                                <input type="radio" name="type_pret" value="maison" required>
                                <div class="card-content">
                                    <i class="fas fa-home"></i>
                                    <h4>Prêt Immobilier</h4>
                                    <p>Pour l'achat ou la construction d'un logement</p>
                                </div>
                            </label>
                            
                            <label class="loan-type-card">
                                <input type="radio" name="type_pret" value="commercial" required>
                                <div class="card-content">
                                    <i class="fas fa-briefcase"></i>
                                    <h4>Prêt Commercial</h4>
                                    <p>Pour vos projets professionnels et commerciaux</p>
                                </div>
                            </label>
                            
                            <label class="loan-type-card">
                                <input type="radio" name="type_pret" value="personnel" required>
                                <div class="card-content">
                                    <i class="fas fa-user"></i>
                                    <h4>Prêt Personnel</h4>
                                    <p>Pour vos besoins personnels et familiaux</p>
                                </div>
                            </label>
                        </div>
                    </div>

                    <div class="form-section">
                        <h3>Détails du Prêt</h3>
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="montant_demande">Montant Demandé (TND)</label>
                                <input type="number" id="montant_demande" name="montant_demande" step="0.01" min="1000" max="1000000" required>
                                <small class="form-help">Montant minimum: 1,000 TND</small>
                            </div>
                            
                            <div class="form-group">
                                <label for="duree_mois">Durée (en mois)</label>
                                <select id="duree_mois" name="duree_mois" required>
                                    <option value="">Sélectionnez la durée</option>
                                    <option value="12">12 mois</option>
                                    <option value="24">24 mois</option>
                                    <option value="36">36 mois</option>
                                    <option value="48">48 mois</option>
                                    <option value="60">60 mois</option>
                                    <option value="84">84 mois</option>
                                    <option value="120">120 mois</option>
                                    <option value="180">180 mois</option>
                                    <option value="240">240 mois</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="form-section">
                        <h3>Informations Financières</h3>
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="revenus">Revenus Mensuels (TND)</label>
                                <input type="number" id="revenus" name="revenus" step="0.01" min="0" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="profession">Profession</label>
                                <input type="text" id="profession" name="profession" required>
                            </div>
                        </div>
                    </div>

                    <div class="form-section">
                        <h3>Description du Projet</h3>
                        <div class="form-group">
                            <label for="description">Décrivez votre projet</label>
                            <textarea id="description" name="description" rows="4" placeholder="Décrivez en détail l'utilisation prévue du prêt..." required></textarea>
                        </div>
                    </div>

                    <div class="form-actions">
                        <button type="button" class="btn-secondary" onclick="resetForm()">
                            <i class="fas fa-undo"></i>
                            Réinitialiser
                        </button>
                        <button type="submit" class="btn-primary">
                            <i class="fas fa-paper-plane"></i>
                            Soumettre la Demande
                        </button>
                    </div>
                </form>

                <!-- Simulateur de prêt -->
                <div class="loan-simulator">
                    <h3>Simulateur de Prêt</h3>
                    <div class="simulator-content">
                        <div class="simulator-inputs">
                            <div class="input-group">
                                <label>Montant (TND)</label>
                                <input type="number" id="sim_montant" value="10000" min="1000" max="1000000" onchange="calculateLoan()">
                            </div>
                            <div class="input-group">
                                <label>Durée (mois)</label>
                                <input type="number" id="sim_duree" value="60" min="12" max="240" onchange="calculateLoan()">
                            </div>
                            <div class="input-group">
                                <label>Taux (%)</label>
                                <input type="number" id="sim_taux" value="7.5" min="1" max="20" step="0.1" onchange="calculateLoan()">
                            </div>
                        </div>
                        <div class="simulator-results">
                            <div class="result-item">
                                <span class="label">Mensualité:</span>
                                <span class="value" id="mensualite">-</span>
                            </div>
                            <div class="result-item">
                                <span class="label">Coût total:</span>
                                <span class="value" id="cout_total">-</span>
                            </div>
                            <div class="result-item">
                                <span class="label">Intérêts:</span>
                                <span class="value" id="interets">-</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <!-- Scripts -->
    <script>
        // Données pour les graphiques
        const compteData = <?php echo json_encode($compteData); ?>;
        const historiqueData = <?php echo json_encode($historique); ?>;
    </script>
    <script src="public/js/client_dashboard.js"></script>
</body>
</html>
