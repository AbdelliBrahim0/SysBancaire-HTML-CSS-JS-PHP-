<?php
require_once(__DIR__ . '/../config.php');

class Ticket {
    private $pdo;

    public function __construct() {
        $this->pdo = getDBConnection();
    }

    // Créer un nouveau ticket
    public function create($typeTicket, $numeroCompte, $contenu) {
        try {
            $stmt = $this->pdo->prepare("
                INSERT INTO tickets (type_ticket, numero_compte, contenu) 
                VALUES (?, ?, ?)
            ");
            $stmt->execute([$typeTicket, $numeroCompte, $contenu]);
            return $this->pdo->lastInsertId();
        } catch (PDOException $e) {
            error_log("Erreur lors de la création du ticket: " . $e->getMessage());
            return false;
        }
    }

    // Générer un ticket de dépôt
    public function generateDepotTicket($numeroCompte, $montant, $nouveauSolde, $employeNom) {
        $contenu = "
        ================================
           ZITOUNA BANQUE
        ================================

        REÇU DE DÉPÔT

        Date: " . date('d/m/Y H:i:s') . "
        Numéro de compte: $numeroCompte
        Montant déposé: " . number_format($montant, 2) . " TND
        Nouveau solde: " . number_format($nouveauSolde, 2) . " TND

        Traité par: $employeNom

        ================================
        Merci de votre confiance
        ================================
        ";
        return $this->create('depot', $numeroCompte, $contenu);
    }

    // Générer un ticket de retrait
    public function generateRetraitTicket($numeroCompte, $montant, $nouveauSolde, $employeNom) {
        $contenu = "
        ================================
           ZITOUNA BANQUE
        ================================

        REÇU DE RETRAIT

        Date: " . date('d/m/Y H:i:s') . "
        Numéro de compte: $numeroCompte
        Montant retiré: " . number_format($montant, 2) . " TND
        Nouveau solde: " . number_format($nouveauSolde, 2) . " TND

        Traité par: $employeNom

        ================================
        Merci de votre confiance
        ================================
        ";
        return $this->create('retrait', $numeroCompte, $contenu);
    }

    // Générer un ticket de transfert
    public function generateTransfertTicket($compteSource, $compteDestination, $montant, $nouveauSolde, $employeNom) {
        $contenu = "
        ================================
           ZITOUNA BANQUE
        ================================

        REÇU DE TRANSFERT

        Date: " . date('d/m/Y H:i:s') . "
        Compte source: $compteSource
        Compte destination: $compteDestination
        Montant transféré: " . number_format($montant, 2) . " TND
        Nouveau solde: " . number_format($nouveauSolde, 2) . " TND

        Traité par: $employeNom

        ================================
        Merci de votre confiance
        ================================
        ";
        return $this->create('transfert', $compteSource, $contenu);
    }

    // Générer un ticket d'historique
    public function generateHistoriqueTicket($numeroCompte, $transactions, $clientNom) {
        $contenu = "
        ================================
           ZITOUNA BANQUE
        ================================

        HISTORIQUE DU COMPTE

        Date d'impression: " . date('d/m/Y H:i:s') . "
        Numéro de compte: $numeroCompte
        Titulaire: $clientNom

        ================================
        TRANSACTIONS RÉCENTES
        ================================
        ";

        foreach ($transactions as $transaction) {
            $contenu .= "
        Date: " . date('d/m/Y H:i', strtotime($transaction['date_transaction'])) . "
        Type: " . strtoupper($transaction['type_transaction']) . "
        Montant: " . number_format($transaction['montant'], 2) . " TND
        --------------------------------";
        }

        $contenu .= "
        
        ================================
        Merci de votre confiance
        ================================
        ";

        return $this->create('historique', $numeroCompte, $contenu);
    }

    // Générer un ticket de prêt
    public function generatePretTicket($demandePret, $statut, $employeNom) {
        $statutText = $statut === 'approuve' ? 'APPROUVÉE' : 'REJETÉE';
        $contenu = "
        ================================
           ZITOUNA BANQUE
        ================================

        DEMANDE DE PRÊT $statutText

        Date: " . date('d/m/Y H:i:s') . "
        Numéro de compte: " . $demandePret['numero_compte'] . "
        Type de prêt: " . strtoupper($demandePret['type_pret']) . "
        Montant demandé: " . number_format($demandePret['montant_demande'], 2) . " TND
        Durée: " . $demandePret['duree_mois'] . " mois

        Statut: $statutText
        Traité par: $employeNom

        ================================
        Merci de votre confiance
        ================================
        ";
        return $this->create('pret', $demandePret['numero_compte'], $contenu);
    }

    // Obtenir un ticket par ID
    public function getById($id) {
        try {
            $stmt = $this->pdo->prepare("SELECT * FROM tickets WHERE id = ?");
            $stmt->execute([$id]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Erreur lors de la récupération du ticket: " . $e->getMessage());
            return false;
        }
    }

    // Obtenir tous les tickets d'un compte
    public function getByCompte($numeroCompte) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT * FROM tickets 
                WHERE numero_compte = ? 
                ORDER BY date_creation DESC
            ");
            $stmt->execute([$numeroCompte]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Erreur lors de la récupération des tickets du compte: " . $e->getMessage());
            return [];
        }
    }
}
?>
