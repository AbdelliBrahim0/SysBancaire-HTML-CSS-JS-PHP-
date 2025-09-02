<?php
require_once 'src/php/config.php';
require_once 'src/php/classes/Succursale.php';
require_once 'src/php/classes/Employe.php';
require_once 'src/php/classes/CompteBancaire.php';
require_once 'src/php/classes/DemandePret.php';

// Vérifier si l'utilisateur est connecté et est admin
if (!isLoggedIn() || getUserType() !== 'admin') {
    header('Location: login.php');
    exit();
}

$succursale = new Succursale();
$employe = new Employe();
$compte = new CompteBancaire();
$demandePret = new DemandePret();

$message = '';
$error = '';

// Traitement des actions AJAX
if (isset($_GET['action']) && $_GET['action'] === 'get_succursale' && !empty($_GET['code'])) {
    header('Content-Type: application/json');
    $code = sanitizeInput($_GET['code']);
    $succursaleData = $succursale->getByCode($code);
    echo json_encode($succursaleData);
    exit();
}

// Traitement des actions CRUD
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['action'])) {
    $action = $_POST['action'];
    
    try {
        switch ($action) {
            case 'create_succursale':
                if (empty($_POST['code_bancaire']) || empty($_POST['nom']) || empty($_POST['lieu'])) {
                    throw new Exception('Tous les champs sont obligatoires');
                }
                $code = sanitizeInput($_POST['code_bancaire']);
                $nom = sanitizeInput($_POST['nom']);
                $lieu = sanitizeInput($_POST['lieu']);
                $stock = !empty($_POST['stock_monnaie']) ? floatval($_POST['stock_monnaie']) : 0;
                
                if ($succursale->create($code, $nom, $lieu, $stock)) {
                    $message = 'Succursale créée avec succès.';
                } else {
                    throw new Exception('Erreur lors de la création de la succursale');
                }
                break;
                
            case 'update_succursale':
                if (empty($_POST['code_bancaire']) || empty($_POST['nom']) || empty($_POST['lieu'])) {
                    throw new Exception('Tous les champs sont obligatoires');
                }
                $code = sanitizeInput($_POST['code_bancaire']);
                $nom = sanitizeInput($_POST['nom']);
                $lieu = sanitizeInput($_POST['lieu']);
                $stock = !empty($_POST['stock_monnaie']) ? floatval($_POST['stock_monnaie']) : 0;
                
                if ($succursale->update($code, $nom, $lieu, $stock)) {
                    $message = 'Succursale mise à jour avec succès.';
                } else {
                    throw new Exception('Erreur lors de la mise à jour de la succursale');
                }
                break;
                
            case 'delete_succursale':
                if (empty($_POST['code_bancaire'])) {
                    throw new Exception('Code bancaire manquant pour la suppression');
                }
                $code = sanitizeInput($_POST['code_bancaire']);
                
                if ($succursale->delete($code)) {
                    $message = 'Succursale supprimée avec succès.';
                } else {
                    throw new Exception('Erreur lors de la suppression de la succursale');
                }
                break;
                
            case 'create_employe':
                if (empty($_POST['nom']) || empty($_POST['prenom']) || empty($_POST['cin']) || empty($_POST['email']) || empty($_POST['mot_de_passe']) || empty($_POST['code_succursale'])) {
                    throw new Exception('Tous les champs sont obligatoires');
                }
                $nom = sanitizeInput($_POST['nom']);
                $prenom = sanitizeInput($_POST['prenom']);
                $cin = sanitizeInput($_POST['cin']);
                $email = sanitizeInput($_POST['email']);
                $motDePasse = $_POST['mot_de_passe'];
                $codeSuccursale = sanitizeInput($_POST['code_succursale']);
                
                if ($employe->create($nom, $prenom, $cin, $email, $motDePasse, $codeSuccursale)) {
                    $message = 'Employé créé avec succès.';
                } else {
                    throw new Exception('Erreur lors de la création de l\'employé');
                }
                break;
                
            case 'update_employe':
                if (empty($_POST['id']) || empty($_POST['nom']) || empty($_POST['prenom']) || empty($_POST['cin']) || empty($_POST['email']) || empty($_POST['code_succursale'])) {
                    throw new Exception('Tous les champs sont obligatoires');
                }
                $id = intval($_POST['id']);
                $nom = sanitizeInput($_POST['nom']);
                $prenom = sanitizeInput($_POST['prenom']);
                $cin = sanitizeInput($_POST['cin']);
                $email = sanitizeInput($_POST['email']);
                $codeSuccursale = sanitizeInput($_POST['code_succursale']);
                $motDePasse = !empty($_POST['mot_de_passe']) ? $_POST['mot_de_passe'] : null;
                
                if ($employe->update($id, $nom, $prenom, $cin, $email, $codeSuccursale, $motDePasse)) {
                    $message = 'Employé mis à jour avec succès.';
                } else {
                    throw new Exception('Erreur lors de la mise à jour de l\'employé');
                }
                break;
                
            case 'delete_employe':
                if (empty($_POST['id'])) {
                    throw new Exception('ID manquant pour la suppression');
                }
                $id = intval($_POST['id']);
                
                if ($employe->delete($id)) {
                    $message = 'Employé supprimé avec succès.';
                } else {
                    throw new Exception('Erreur lors de la suppression de l\'employé');
                }
                break;
                
            default:
                $error = 'Action non reconnue';
        }
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Récupération des données pour l'affichage
try {
    $succursales = $succursale->getAll();
    $employes = $employe->getAll();
    $statsGlobales = [
        'nb_succursales' => count($succursales),
        'nb_employes' => count($employes),
        'nb_comptes' => count($compte->getAll()),
        'nb_demandes' => count($demandePret->getAll())
    ];
    
    // Calcul des statistiques par succursale
    $statsBySuccursale = [];
    foreach ($succursales as $s) {
        $stats = $succursale->getStats($s['code_bancaire']);
        $statsBySuccursale[] = [
            'nom' => $s['nom'],
            'nb_comptes' => $stats['nb_comptes'],
            'fonds_total' => $stats['fonds_total']
        ];
    }
} catch (Exception $e) {
    $error = 'Erreur lors du chargement des données : ' . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Administrateur - Zitouna Banque</title>
    <link rel="stylesheet" href="public/css/admin_dashboard.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-header">
            <div class="logo">
                <i class="fas fa-university"></i>
                <span>Zitouna Admin</span>
            </div>
        </div>
        
        <nav class="sidebar-nav">
            <a href="#dashboard" class="nav-item active" onclick="showSection('dashboard')">
                <i class="fas fa-chart-line"></i>
                <span>Tableau de Bord</span>
            </a>
            <a href="#succursales" class="nav-item" onclick="showSection('succursales')">
                <i class="fas fa-building"></i>
                <span>Succursales</span>
            </a>
            <a href="#employes" class="nav-item" onclick="showSection('employes')">
                <i class="fas fa-users"></i>
                <span>Employés</span>
            </a>
            <a href="#statistiques" class="nav-item" onclick="showSection('statistiques')">
                <i class="fas fa-chart-pie"></i>
                <span>Statistiques</span>
            </a>
        </nav>
        
        <div class="sidebar-footer">
            <div class="user-info">
                <i class="fas fa-user-shield"></i>
                <span><?php echo htmlspecialchars($_SESSION['user_name']); ?></span>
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
                <h1 class="page-title">Dashboard Administrateur</h1>
            </div>
            <div class="header-right">
                <div class="header-stats">
                    <div class="stat-item">
                        <i class="fas fa-building"></i>
                        <span><?php echo count($succursales); ?> Succursales</span>
                    </div>
                    <div class="stat-item">
                        <i class="fas fa-users"></i>
                        <span><?php echo count($employes); ?> Employés</span>
                    </div>
                    <div class="stat-item">
                        <i class="fas fa-wallet"></i>
                        <span><?php echo number_format($statsGlobales['nb_comptes'], 0); ?> Comptes</span>
                    </div>
                </div>
            </div>
        </header>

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
        <div id="dashboard" class="content-section active">
            <div class="dashboard-grid">
                <!-- Cartes de statistiques -->
                <div class="stats-cards">
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-building"></i>
                        </div>
                        <div class="stat-content">
                            <h3><?php echo count($succursales); ?></h3>
                            <p>Succursales</p>
                        </div>
                        <div class="stat-trend">
                            <i class="fas fa-arrow-up"></i>
                            <span>+12%</span>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-users"></i>
                        </div>
                        <div class="stat-content">
                            <h3><?php echo count($employes); ?></h3>
                            <p>Employés</p>
                        </div>
                        <div class="stat-trend">
                            <i class="fas fa-arrow-up"></i>
                            <span>+8%</span>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-user-friends"></i>
                        </div>
                        <div class="stat-content">
                            <h3><?php echo $statsGlobales['nb_comptes']; ?></h3>
                            <p>Comptes Clients</p>
                        </div>
                        <div class="stat-trend">
                            <i class="fas fa-arrow-up"></i>
                            <span>+15%</span>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-coins"></i>
                        </div>
                        <div class="stat-content">
                            <h3><?php echo number_format($statsGlobales['nb_comptes'], 0); ?></h3>
                            <p>Fonds Total (TND)</p>
                        </div>
                        <div class="stat-trend">
                            <i class="fas fa-arrow-up"></i>
                            <span>+22%</span>
                        </div>
                    </div>
                </div>

                <!-- Graphiques -->
                <div class="charts-container">
                    <div class="chart-card">
                        <div class="chart-header">
                            <h3>Comptes par Succursale</h3>
                            <div class="chart-controls">
                                <button class="btn-chart" onclick="updateChart('comptes')">
                                    <i class="fas fa-sync-alt"></i>
                                </button>
                            </div>
                        </div>
                        <div class="chart-content">
                            <canvas id="comptesChart"></canvas>
                        </div>
                    </div>
                    
                    <div class="chart-card">
                        <div class="chart-header">
                            <h3>Fonds par Succursale</h3>
                            <div class="chart-controls">
                                <button class="btn-chart" onclick="updateChart('fonds')">
                                    <i class="fas fa-sync-alt"></i>
                                </button>
                            </div>
                        </div>
                        <div class="chart-content">
                            <canvas id="fondsChart"></canvas>
                        </div>
                    </div>
                </div>

                <!-- Tableau récapitulatif -->
                <div class="summary-table">
                    <div class="table-header">
                        <h3>Résumé des Succursales</h3>
                        <button class="btn-primary" onclick="showSection('succursales')">
                            <i class="fas fa-plus"></i>
                            Gérer les Succursales
                        </button>
                    </div>
                    <div class="table-content">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Code</th>
                                    <th>Nom</th>
                                    <th>Comptes</th>
                                    <th>Fonds Clients</th>
                                    <th>Stock Monnaie</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($statsBySuccursale as $stat): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($stat['nom']); ?></td>
                                    <td><?php echo htmlspecialchars($stat['nom']); ?></td>
                                    <td><?php echo $stat['nb_comptes']; ?></td>
                                    <td><?php echo number_format($stat['fonds_total'], 2); ?> TND</td>
                                    <td><?php echo number_format($stat['fonds_total'], 2); ?> TND</td>
                                    <td>
                                        <span class="status-badge status-active">Actif</span>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Section Succursales -->
        <div id="succursales" class="content-section">
            <div class="section-header">
                <h2>Gestion des Succursales</h2>
                <button class="btn-primary" onclick="openModal('succursaleModal')">
                    <i class="fas fa-plus"></i>
                    Nouvelle Succursale
                </button>
            </div>
            
            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Code Bancaire</th>
                            <th>Nom</th>
                            <th>Lieu</th>
                            <th>Stock Monnaie</th>
                            <th>Employés</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($succursales as $succ): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($succ['code_bancaire']); ?></td>
                            <td><?php echo htmlspecialchars($succ['nom']); ?></td>
                            <td><?php echo htmlspecialchars($succ['lieu']); ?></td>
                            <td><?php echo number_format($succ['stock_monnaie'], 2); ?> TND</td>
                            <td>
                                <?php 
                                $employesSuccursale = $succursale->getEmployees($succ['code_bancaire']);
                                echo count($employesSuccursale);
                                ?>
                            </td>
                            <td>
                                <div class="action-buttons">
                                    <button class="btn-edit" onclick="editSuccursale('<?php echo $succ['code_bancaire']; ?>')">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button class="btn-delete" onclick="deleteSuccursale('<?php echo $succ['code_bancaire']; ?>')">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Section Employés -->
        <div id="employes" class="content-section">
            <div class="section-header">
                <h2>Gestion des Employés</h2>
                <button class="btn-primary" onclick="openModal('employeModal')">
                    <i class="fas fa-plus"></i>
                    Nouvel Employé
                </button>
            </div>
            
            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nom Complet</th>
                            <th>CIN</th>
                            <th>Email</th>
                            <th>Succursale</th>
                            <th>Date Création</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($employes as $emp): ?>
                        <tr>
                            <td><?php echo $emp['id']; ?></td>
                            <td><?php echo htmlspecialchars($emp['prenom'] . ' ' . $emp['nom']); ?></td>
                            <td><?php echo htmlspecialchars($emp['cin']); ?></td>
                            <td><?php echo htmlspecialchars($emp['email']); ?></td>
                            <td><?php echo htmlspecialchars($emp['nom_succursale'] ?? 'Non assigné'); ?></td>
                            <td><?php echo date('d/m/Y', strtotime($emp['date_creation'])); ?></td>
                            <td>
                                <div class="action-buttons">
                                    <button class="btn-edit" onclick="editEmploye(<?php echo $emp['id']; ?>)">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button class="btn-delete" onclick="deleteEmploye(<?php echo $emp['id']; ?>)">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Section Statistiques -->
        <div id="statistiques" class="content-section">
            <div class="section-header">
                <h2>Statistiques Avancées</h2>
                <div class="stats-controls">
                    <select id="statsPeriod" onchange="updateStats()">
                        <option value="month">Ce mois</option>
                        <option value="quarter">Ce trimestre</option>
                        <option value="year">Cette année</option>
                    </select>
                </div>
            </div>
            
            <div class="advanced-stats">
                <div class="chart-card large">
                    <div class="chart-header">
                        <h3>Évolution des Comptes</h3>
                    </div>
                    <div class="chart-content">
                        <canvas id="evolutionChart"></canvas>
                    </div>
                </div>
                
                <div class="chart-card">
                    <div class="chart-header">
                        <h3>Répartition des Prêts</h3>
                    </div>
                    <div class="chart-content">
                        <canvas id="pretsChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modals -->
    <!-- Modal Succursale -->
    <div id="succursaleModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 id="succursaleModalTitle">Nouvelle Succursale</h3>
                <button class="modal-close" onclick="closeModal('succursaleModal')">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form id="succursaleForm" method="POST">
                <input type="hidden" name="action" id="succursaleAction" value="create_succursale">
                <div class="modal-body">
                    <div class="form-group">
                        <label for="code_bancaire">Code Bancaire</label>
                        <input type="text" id="code_bancaire" name="code_bancaire" required>
                    </div>
                    <div class="form-group">
                        <label for="nom">Nom de la Succursale</label>
                        <input type="text" id="nom" name="nom" required>
                    </div>
                    <div class="form-group">
                        <label for="lieu">Lieu</label>
                        <input type="text" id="lieu" name="lieu" required>
                    </div>
                    <div class="form-group">
                        <label for="stock_monnaie">Stock de Monnaie (TND)</label>
                        <input type="number" id="stock_monnaie" name="stock_monnaie" step="0.01" min="0" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-secondary" onclick="closeModal('succursaleModal')">Annuler</button>
                    <button type="submit" class="btn-primary">Enregistrer</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Employé -->
    <div id="employeModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 id="employeModalTitle">Nouvel Employé</h3>
                <button class="modal-close" onclick="closeModal('employeModal')">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form id="employeForm" method="POST">
                <input type="hidden" name="action" id="employeAction" value="create_employe">
                <input type="hidden" name="id" id="employe_id">
                <div class="modal-body">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="emp_nom">Nom</label>
                            <input type="text" id="emp_nom" name="nom" required>
                        </div>
                        <div class="form-group">
                            <label for="emp_prenom">Prénom</label>
                            <input type="text" id="emp_prenom" name="prenom" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="emp_cin">CIN</label>
                        <input type="text" id="emp_cin" name="cin" required>
                    </div>
                    <div class="form-group">
                        <label for="emp_email">Email</label>
                        <input type="email" id="emp_email" name="email" required>
                    </div>
                    <div class="form-group">
                        <label for="emp_mot_de_passe">Mot de Passe</label>
                        <input type="password" id="emp_mot_de_passe" name="mot_de_passe">
                        <small class="form-help">Laissez vide pour conserver le mot de passe actuel (modification uniquement)</small>
                    </div>
                    <div class="form-group">
                        <label for="emp_code_succursale">Succursale</label>
                        <select id="emp_code_succursale" name="code_succursale" required>
                            <option value="">Sélectionnez une succursale</option>
                            <?php foreach ($succursales as $succ): ?>
                            <option value="<?php echo $succ['code_bancaire']; ?>">
                                <?php echo htmlspecialchars($succ['nom']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-secondary" onclick="closeModal('employeModal')">Annuler</button>
                    <button type="submit" class="btn-primary">Enregistrer</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Scripts -->
    <script>
        // Données pour les graphiques
        const succursalesData = <?php echo json_encode($statsBySuccursale); ?>;
        const statsGlobales = <?php echo json_encode($statsGlobales); ?>;
    </script>
    <script src="public/js/admin_dashboard.js"></script>
</body>
</html>
