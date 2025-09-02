<?php
// Configuration de la base de données
define('DB_HOST', 'localhost');
define('DB_NAME', 'zitouna_bank');
define('DB_USER', 'root');
define('DB_PASS', '');

// Configuration générale de l'application
define('APP_NAME', 'Zitouna Banque');
define('APP_VERSION', '1.0.0');

// Configuration de sécurité
define('HASH_ALGO', PASSWORD_DEFAULT);
define('SESSION_TIMEOUT', 3600); // 1 heure

// Démarrage de la session
session_start();

// Fonction de connexion à la base de données
function getDBConnection() {
    try {
        $pdo = new PDO(
            "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8",
            DB_USER,
            DB_PASS,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false
            ]
        );
        return $pdo;
    } catch (PDOException $e) {
        die("Erreur de connexion à la base de données: " . $e->getMessage());
    }
}

// Fonction pour générer un numéro de compte unique
function generateAccountNumber() {
    return str_pad(mt_rand(1, 999999999999), 12, '0', STR_PAD_LEFT);
}

// Fonction pour vérifier si un utilisateur est connecté
function isLoggedIn() {
    return isset($_SESSION['user_id']) && isset($_SESSION['user_type']);
}

// Fonction pour vérifier le type d'utilisateur
function getUserType() {
    return $_SESSION['user_type'] ?? null;
}

// Fonction pour rediriger selon le type d'utilisateur
function redirectToDashboard() {
    $userType = getUserType();
    switch ($userType) {
        case 'admin':
            header('Location: admin_dashboard.php');
            break;
        case 'employe':
            header('Location: employee_dashboard.php');
            break;
        case 'client':
            header('Location: client_dashboard.php');
            break;
        default:
            header('Location: login.php');
    }
    exit();
}

// Fonction pour sécuriser les données d'entrée
function sanitizeInput($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}

// Fonction pour valider l'email
function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}
?>

