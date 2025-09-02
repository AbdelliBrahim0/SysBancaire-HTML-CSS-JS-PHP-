<?php
require_once(__DIR__ . '/../config.php');

class Succursale {
    private $pdo;

    public function __construct() {
        $this->pdo = getDBConnection();
    }

    // Créer une nouvelle succursale
    public function create($codeBancaire, $nom, $lieu, $stockMonnaie = 0) {
        try {
            $stmt = $this->pdo->prepare("
                INSERT INTO succursales (code_bancaire, nom, lieu, stock_monnaie) 
                VALUES (?, ?, ?, ?)
            ");
            return $stmt->execute([$codeBancaire, $nom, $lieu, $stockMonnaie]);
        } catch (PDOException $e) {
            error_log("Erreur lors de la création de la succursale: " . $e->getMessage());
            return false;
        }
    }

    // Lire toutes les succursales
    public function getAll() {
        $stmt = $this->pdo->query("SELECT * FROM succursales ORDER BY nom");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Lire une succursale par code bancaire
    public function getByCode($codeBancaire) {
        try {
            $stmt = $this->pdo->prepare("SELECT * FROM succursales WHERE code_bancaire = ?");
            $stmt->execute([$codeBancaire]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Erreur lors de la récupération de la succursale: " . $e->getMessage());
            return false;
        }
    }

    // Mettre à jour une succursale
    public function update($codeBancaire, $nom, $lieu, $stockMonnaie) {
        try {
            $stmt = $this->pdo->prepare("
                UPDATE succursales 
                SET nom = ?, lieu = ?, stock_monnaie = ? 
                WHERE code_bancaire = ?
            ");
            return $stmt->execute([$nom, $lieu, $stockMonnaie, $codeBancaire]);
        } catch (PDOException $e) {
            error_log("Erreur lors de la mise à jour de la succursale: " . $e->getMessage());
            return false;
        }
    }

    // Supprimer une succursale
    public function delete($codeBancaire) {
        try {
            $stmt = $this->pdo->prepare("DELETE FROM succursales WHERE code_bancaire = ?");
            return $stmt->execute([$codeBancaire]);
        } catch (PDOException $e) {
            error_log("Erreur lors de la suppression de la succursale: " . $e->getMessage());
            return false;
        }
    }

    // Obtenir les employés d'une succursale
    public function getEmployees($codeBancaire) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT * FROM employes 
                WHERE code_succursale = ? 
                ORDER BY nom, prenom
            ");
            $stmt->execute([$codeBancaire]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Erreur lors de la récupération des employés: " . $e->getMessage());
            return [];
        }
    }

    // Obtenir les statistiques d'une succursale
    public function getStats($codeBancaire) {
        try {
            // Nombre de comptes clients
            $stmt = $this->pdo->prepare("
                SELECT COUNT(*) as nb_comptes 
                FROM comptes_bancaires cb 
                JOIN employes e ON cb.employe_createur = e.id 
                WHERE e.code_succursale = ?
            ");
            $stmt->execute([$codeBancaire]);
            $nbComptes = $stmt->fetch(PDO::FETCH_ASSOC)['nb_comptes'];

            // Fonds total des comptes
            $stmt = $this->pdo->prepare("
                SELECT SUM(cb.solde) as fonds_total 
                FROM comptes_bancaires cb 
                JOIN employes e ON cb.employe_createur = e.id 
                WHERE e.code_succursale = ?
            ");
            $stmt->execute([$codeBancaire]);
            $fondsTotal = $stmt->fetch(PDO::FETCH_ASSOC)['fonds_total'] ?? 0;

            return [
                'nb_comptes' => $nbComptes,
                'fonds_total' => $fondsTotal
            ];
        } catch (PDOException $e) {
            error_log("Erreur lors de la récupération des statistiques de la succursale: " . $e->getMessage());
            return ['nb_comptes' => 0, 'fonds_total' => 0];
        }
    }
}
?>
