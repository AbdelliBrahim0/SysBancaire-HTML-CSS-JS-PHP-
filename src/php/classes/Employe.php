<?php
require_once(__DIR__ . '/../config.php');

class Employe {
    private $pdo;
    
    public function __construct() {
        $this->pdo = getDBConnection();
    }
    
    // Créer un nouvel employé
    public function create($nom, $prenom, $cin, $email, $motDePasse, $codeSuccursale) {
        try {
            $hashedPassword = password_hash($motDePasse, HASH_ALGO);
            $stmt = $this->pdo->prepare("
                INSERT INTO employes (nom, prenom, cin, email, mot_de_passe, code_succursale) 
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            return $stmt->execute([$nom, $prenom, $cin, $email, $hashedPassword, $codeSuccursale]);
        } catch (PDOException $e) {
            error_log("Erreur lors de la création de l'employé: " . $e->getMessage());
            return false;
        }
    }
    
    // Lire tous les employés
    public function getAll() {
        $stmt = $this->pdo->query("
            SELECT e.*, s.nom as nom_succursale 
            FROM employes e 
            LEFT JOIN succursales s ON e.code_succursale = s.code_bancaire 
            ORDER BY e.nom, e.prenom
        ");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // Lire un employé par ID
    public function getById($id) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT e.*, s.nom as nom_succursale 
                FROM employes e 
                LEFT JOIN succursales s ON e.code_succursale = s.code_bancaire 
                WHERE e.id = ?
            ");
            $stmt->execute([$id]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Erreur lors de la récupération de l'employé: " . $e->getMessage());
            return false;
        }
    }
    
    // Lire un employé par email
    public function getByEmail($email) {
        try {
            $stmt = $this->pdo->prepare("SELECT * FROM employes WHERE email = ?");
            $stmt->execute([$email]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Erreur lors de la récupération de l'employé par email: " . $e->getMessage());
            return false;
        }
    }
    
    // Mettre à jour un employé
    public function update($id, $nom, $prenom, $cin, $email, $codeSuccursale, $motDePasse = null) {
        try {
            if ($motDePasse) {
                $hashedPassword = password_hash($motDePasse, HASH_ALGO);
                $stmt = $this->pdo->prepare("
                    UPDATE employes 
                    SET nom = ?, prenom = ?, cin = ?, email = ?, mot_de_passe = ?, code_succursale = ? 
                    WHERE id = ?
                ");
                return $stmt->execute([$nom, $prenom, $cin, $email, $hashedPassword, $codeSuccursale, $id]);
            } else {
                $stmt = $this->pdo->prepare("
                    UPDATE employes 
                    SET nom = ?, prenom = ?, cin = ?, email = ?, code_succursale = ? 
                    WHERE id = ?
                ");
                return $stmt->execute([$nom, $prenom, $cin, $email, $codeSuccursale, $id]);
            }
        } catch (PDOException $e) {
            error_log("Erreur lors de la mise à jour de l'employé: " . $e->getMessage());
            return false;
        }
    }
    
    // Supprimer un employé
    public function delete($id) {
        try {
            $stmt = $this->pdo->prepare("DELETE FROM employes WHERE id = ?");
            return $stmt->execute([$id]);
        } catch (PDOException $e) {
            error_log("Erreur lors de la suppression de l'employé: " . $e->getMessage());
            return false;
        }
    }
    
    // Authentifier un employé
    public function authenticate($email, $motDePasse) {
        $employe = $this->getByEmail($email);
        if ($employe && password_verify($motDePasse, $employe['mot_de_passe'])) {
            return $employe;
        }
        return false;
    }
    
    // Obtenir les statistiques d'un employé
    public function getStats($employeId) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT COUNT(*) as nb_comptes_crees 
                FROM comptes_bancaires 
                WHERE employe_createur = ?
            ");
            $stmt->execute([$employeId]);
            $nbComptesCreated = $stmt->fetch(PDO::FETCH_ASSOC)['nb_comptes_crees'];
            
            $stmt = $this->pdo->prepare("
                SELECT COUNT(*) as nb_transactions 
                FROM transactions 
                WHERE employe_executeur = ?
            ");
            $stmt->execute([$employeId]);
            $nbTransactions = $stmt->fetch(PDO::FETCH_ASSOC)['nb_transactions'];
            
            return [
                'nb_comptes_crees' => $nbComptesCreated,
                'nb_transactions' => $nbTransactions
            ];
        } catch (PDOException $e) {
            error_log("Erreur lors de la récupération des statistiques de l'employé: " . $e->getMessage());
            return ['nb_comptes_crees' => 0, 'nb_transactions' => 0];
        }
    }
    
    // Récupérer les comptes créés par un employé
    public function getComptesCreated($employeId) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT cb.*, COALESCE(cb.solde, 0) as solde
                FROM comptes_bancaires cb 
                WHERE cb.employe_createur = ?
                ORDER BY cb.date_creation DESC
            ");
            $stmt->execute([$employeId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Erreur lors de la récupération des comptes créés: " . $e->getMessage());
            return [];
        }
    }
}
?>
