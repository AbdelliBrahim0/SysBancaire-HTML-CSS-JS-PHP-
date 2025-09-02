<?php
require_once 'src/php/config.php';
require_once 'src/php/classes/Employe.php';
require_once 'src/php/classes/CompteBancaire.php';

// Vérifier si l'utilisateur est déjà connecté
if (isLoggedIn()) {
    redirectToDashboard();
}

$error = '';
$success = '';

// Traitement du formulaire de connexion
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitizeInput($_POST['email'] ?? '');
    $motDePasse = $_POST['password'] ?? '';
    
    if (empty($email) || empty($motDePasse)) {
        $error = 'Veuillez remplir tous les champs.';
    } else {
        // Vérifier si c'est l'admin
        if ($email === 'Admin' && $motDePasse === 'Admin') {
            $_SESSION['user_id'] = 'admin';
            $_SESSION['user_type'] = 'admin';
            $_SESSION['user_name'] = 'Administrateur';
            header('Location: admin_dashboard.php');
            exit();
        }
        
        // Vérifier si c'est un employé
        $employe = new Employe();
        $userData = $employe->authenticate($email, $motDePasse);
        
        if ($userData) {
            $_SESSION['user_id'] = $userData['id'];
            $_SESSION['user_type'] = 'employe';
            $_SESSION['user_name'] = $userData['prenom'] . ' ' . $userData['nom'];
            $_SESSION['user_email'] = $userData['email'];
            $_SESSION['code_succursale'] = $userData['code_succursale'];
            header('Location: employee_dashboard.php');
            exit();
        }
        
        // Vérifier si c'est un client
        $compte = new CompteBancaire();
        $clientData = $compte->authenticate($email, $motDePasse);
        
        if ($clientData) {
            $_SESSION['user_id'] = $clientData['numero_compte'];
            $_SESSION['user_type'] = 'client';
            $_SESSION['user_name'] = $clientData['prenom'] . ' ' . $clientData['nom'];
            $_SESSION['user_email'] = $clientData['email'];
            header('Location: client_dashboard.php');
            exit();
        }
        
        $error = 'Identifiants incorrects. Veuillez réessayer.';
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion - Zitouna Banque</title>
    <link rel="stylesheet" href="public/css/login.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <!-- Arrière-plan animé -->
    <div class="animated-background">
        <div class="floating-shapes">
            <div class="shape shape-1"></div>
            <div class="shape shape-2"></div>
            <div class="shape shape-3"></div>
            <div class="shape shape-4"></div>
            <div class="shape shape-5"></div>
        </div>
    </div>

    <!-- Conteneur principal -->
    <div class="login-container">
        <!-- Bouton de retour -->
        <a href="index.html" class="back-button">
            <i class="fas fa-arrow-left"></i>
            <span>Retour à l'accueil</span>
        </a>
        
        
        <!-- Carte de connexion -->
        <div class="login-card">
            <!-- En-tête de la carte -->
            <div class="card-header">
                <div class="logo-section">
                    <div class="logo-container">
            <img src="public/img/logo.png" alt="Zitouna Banque" class="login-logo" style="max-width: 250px; width: 100%; height: auto; margin: 0 auto 2rem; display: block;">
        </div>
                    <h1 class="bank-title">Zitouna Banque</h1>
                    <p class="subtitle">Système de Gestion Bancaire</p>
                </div>
            </div>

            <!-- Corps de la carte -->
            <div class="card-body">
                <div class="welcome-text">
                    <h2>Bienvenue</h2>
                    <p>Connectez-vous à votre espace sécurisé</p>
                </div>

                <!-- Messages d'erreur/succès -->
                <?php if ($error): ?>
                    <div class="alert alert-error">
                        <i class="fas fa-exclamation-triangle"></i>
                        <span><?php echo htmlspecialchars($error); ?></span>
                    </div>
                <?php endif; ?>

                <?php if ($success): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i>
                        <span><?php echo htmlspecialchars($success); ?></span>
                    </div>
                <?php endif; ?>

                <!-- Formulaire de connexion -->
                <form class="login-form" method="POST" action="">
                    <div class="form-group">
                        <div class="input-container">
                            <i class="fas fa-user input-icon"></i>
                            <input 
                                type="text" 
                                id="email" 
                                name="email" 
                                placeholder="Email ou identifiant"
                                value="<?php echo htmlspecialchars($email ?? ''); ?>"
                                required
                            >
                            <label for="email">Email ou identifiant</label>
                        </div>
                    </div>

                    <div class="form-group">
                        <div class="input-container">
                            <i class="fas fa-lock input-icon"></i>
                            <input 
                                type="password" 
                                id="password" 
                                name="password" 
                                placeholder="Mot de passe"
                                required
                            >
                            <label for="password">Mot de passe</label>
                            <button type="button" class="password-toggle" onclick="togglePassword()">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                    </div>

                    <button type="submit" class="login-button">
                        <span class="button-text">Se connecter</span>
                        <span class="button-loader">
                            <i class="fas fa-spinner fa-spin"></i>
                        </span>
                        <div class="button-ripple"></div>
                    </button>
                </form>

                
            </div>

            <!-- Pied de la carte -->
            <div class="card-footer">
                <div class="security-info">
                    <i class="fas fa-shield-alt"></i>
                    <span>Connexion sécurisée SSL</span>
                </div>
                <div class="help-link">
                    <a href="#" onclick="showHelp()">
                        <i class="fas fa-question-circle"></i>
                        Besoin d'aide ?
                    </a>
                </div>
            </div>
        </div>

        <!-- Indicateurs de sécurité -->
        <div class="security-indicators">
            <div class="indicator">
                <i class="fas fa-lock"></i>
                <span>Chiffrement 256-bit</span>
            </div>
            <div class="indicator">
                <i class="fas fa-shield-alt"></i>
                <span>Protection avancée</span>
            </div>
            <div class="indicator">
                <i class="fas fa-eye-slash"></i>
                <span>Confidentialité garantie</span>
            </div>
        </div>
    </div>

    <!-- Modal d'aide -->
    <div id="helpModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Aide à la connexion</h3>
                <button class="modal-close" onclick="closeHelp()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-body">
                <div class="help-section">
                    <h4>Types de comptes</h4>
                    <ul>
                        <li><strong>Administrateur:</strong> Gestion complète du système</li>
                        <li><strong>Employé:</strong> Gestion des comptes clients</li>
                        <li><strong>Client:</strong> Consultation et demandes de prêts</li>
                    </ul>
                </div>
                <div class="help-section">
                    <h4>Problèmes de connexion ?</h4>
                    <p>Vérifiez vos identifiants ou contactez votre administrateur système.</p>
                </div>
            </div>
        </div>
    </div>

    <script src="public/js/login.js"></script>
</body>
</html>
