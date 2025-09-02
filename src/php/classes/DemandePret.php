<?php
require_once(__DIR__ . '/../config.php');

class DemandePret {
    private $pdo;
    
    public function __construct() {
        $this->pdo = getDBConnection();
    }
    
    // Créer une nouvelle demande de prêt
    public function create($numeroCompte, $typePret, $montantDemande, $dureeMois, $description) {
        try {
            $stmt = $this->pdo->prepare("
                INSERT INTO demandes_prets (numero_compte, type_pret, montant_demande, duree_mois, description) 
                VALUES (?, ?, ?, ?, ?)
            ");
            return $stmt->execute([$numeroCompte, $typePret, $montantDemande, $dureeMois, $description]);
        } catch (PDOException $e) {
            error_log("Erreur lors de la création du prêt: " . $e->getMessage());
            return false;
        }
    }
    
    // Lire toutes les demandes de prêts
    public function getAll() {
        $stmt = $this->pdo->query("
            SELECT dp.*, cb.nom, cb.prenom, cb.email, e.nom as nom_employe, e.prenom as prenom_employe 
            FROM demandes_prets dp 
            JOIN comptes_bancaires cb ON dp.numero_compte = cb.numero_compte 
            LEFT JOIN employes e ON dp.employe_traiteur = e.id 
            ORDER BY dp.date_demande DESC
        ");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // Lire les demandes de prêts en attente pour un employé
    public function getEnAttenteForEmployee($employeId) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT dp.*, cb.nom, cb.prenom, cb.email, cb.solde 
                FROM demandes_prets dp 
                JOIN comptes_bancaires cb ON dp.numero_compte = cb.numero_compte 
                WHERE dp.statut = 'en_attente' AND cb.employe_createur = ? 
                ORDER BY dp.date_demande ASC
            ");
            $stmt->execute([$employeId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Erreur lors de la récupération des demandes en attente: " . $e->getMessage());
            return [];
        }
    }
    
    // Lire les demandes de prêts d'un client
    public function getByClient($numeroCompte) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT dp.*, e.nom as nom_employe, e.prenom as prenom_employe 
                FROM demandes_prets dp 
                LEFT JOIN employes e ON dp.employe_traiteur = e.id 
                WHERE dp.numero_compte = ? 
                ORDER BY dp.date_demande DESC
            ");
            $stmt->execute([$numeroCompte]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Erreur lors de la récupération des demandes du client: " . $e->getMessage());
            return [];
        }
    }
    
    // Lire une demande par ID
    public function getById($id) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT dp.*, cb.nom, cb.prenom, cb.email, cb.solde, e.nom as nom_employe, e.prenom as prenom_employe 
                FROM demandes_prets dp 
                JOIN comptes_bancaires cb ON dp.numero_compte = cb.numero_compte 
                LEFT JOIN employes e ON dp.employe_traiteur = e.id 
                WHERE dp.id = ?
            ");
            $stmt->execute([$id]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Erreur lors de la récupération de la demande: " . $e->getMessage());
            return false;
        }
    }
    
    // Traiter une demande de prêt (approuver ou rejeter)
    public function traiter($id, $statut, $employeTraiteur) {
        try {
            $stmt = $this->pdo->prepare("
                UPDATE demandes_prets 
                SET statut = ?, employe_traiteur = ?, date_traitement = NOW() 
                WHERE id = ?
            ");
            return $stmt->execute([$statut, $employeTraiteur, $id]);
        } catch (PDOException $e) {
            error_log("Erreur lors du traitement de la demande: " . $e->getMessage());
            return false;
        }
    }
    
    // Supprimer une demande de prêt
    public function delete($id) {
        try {
            $stmt = $this->pdo->prepare("DELETE FROM demandes_prets WHERE id = ?");
            return $stmt->execute([$id]);
        } catch (PDOException $e) {
            error_log("Erreur lors de la suppression de la demande: " . $e->getMessage());
            return false;
        }
    }
    
    // Obtenir les statistiques des prêts
    public function getStats() {
        try {
            $total = $this->pdo->query("SELECT COUNT(*) as total FROM demandes_prets")->fetch()['total'];
            $enAttente = $this->pdo->query("SELECT COUNT(*) as en_attente FROM demandes_prets WHERE statut = 'en_attente'")->fetch()['en_attente'];
            $approuvees = $this->pdo->query("SELECT COUNT(*) as approuvees FROM demandes_prets WHERE statut = 'approuve'")->fetch()['approuvees'];
            $rejetees = $this->pdo->query("SELECT COUNT(*) as rejetees FROM demandes_prets WHERE statut = 'rejete'")->fetch()['rejetees'];
            $montantTotal = $this->pdo->query("SELECT SUM(montant_demande) as montant_total FROM demandes_prets WHERE statut = 'approuve'")->fetch()['montant_total'] ?? 0;
            
            return [
                'total' => $total,
                'en_attente' => $enAttente,
                'approuvees' => $approuvees,
                'rejetees' => $rejetees,
                'montant_total' => $montantTotal
            ];
        } catch (PDOException $e) {
            error_log("Erreur lors de la récupération des statistiques: " . $e->getMessage());
            return [];
        }
    }
    
    // Obtenir les statistiques par type de prêt
    public function getStatsByType() {
        try {
            $stmt = $this->pdo->query("
                SELECT type_pret, COUNT(*) as nombre, SUM(montant_demande) as montant_total 
                FROM demandes_prets 
                WHERE statut = 'approuve' 
                GROUP BY type_pret
            ");
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Erreur lors de la récupération des stats par type: " . $e->getMessage());
            return [];
        }
    }
}
?>
