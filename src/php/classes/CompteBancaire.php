<?php
require_once(__DIR__ . '/../config.php');

class CompteBancaire {
    private $pdo;

    public function __construct() {
        $this->pdo = getDBConnection();
    }

    // Créer un nouveau compte bancaire
    public function create($nom, $prenom, $age, $cin, $soldeInitial, $email, $motDePasse, $typeClient, $employeCreateur) {
        try {
            $numeroCompte = $this->generateUniqueAccountNumber();
            $hashedPassword = password_hash($motDePasse, HASH_ALGO);

            $stmt = $this->pdo->prepare("
                INSERT INTO comptes_bancaires 
                (numero_compte, nom, prenom, age, cin, solde, email, mot_de_passe, type_client, employe_createur) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");

            $result = $stmt->execute([
                $numeroCompte, $nom, $prenom, $age, $cin, $soldeInitial,
                $email, $hashedPassword, $typeClient, $employeCreateur
            ]);

            return $result ? $numeroCompte : false;
        } catch (PDOException $e) {
            error_log("Erreur création compte: " . $e->getMessage());
            return false;
        }
    }

    // Générer un numéro de compte unique
    private function generateUniqueAccountNumber() {
        do {
            $numeroCompte = str_pad(mt_rand(1, 999999999999), 12, '0', STR_PAD_LEFT);
            $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM comptes_bancaires WHERE numero_compte = ?");
            $stmt->execute([$numeroCompte]);
        } while ($stmt->fetchColumn() > 0);

        return $numeroCompte;
    }

    // Lire tous les comptes bancaires
    public function getAll() {
        $stmt = $this->pdo->query("
            SELECT cb.*, e.nom AS nom_employe, e.prenom AS prenom_employe
            FROM comptes_bancaires cb
            LEFT JOIN employes e ON cb.employe_createur = e.id
            ORDER BY cb.date_creation DESC
        ");
        return $stmt->fetchAll();
    }

    // Lire un compte par numéro
    public function getByNumero($numeroCompte) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT cb.*, e.nom AS nom_employe, e.prenom AS prenom_employe
                FROM comptes_bancaires cb
                LEFT JOIN employes e ON cb.employe_createur = e.id
                WHERE cb.numero_compte = ?
            ");
            $stmt->execute([$numeroCompte]);
            return $stmt->fetch();
        } catch (PDOException $e) {
            error_log("Erreur récupération compte: " . $e->getMessage());
            return false;
        }
    }

    // Lire un compte par email
    public function getByEmail($email) {
        $stmt = $this->pdo->prepare("SELECT * FROM comptes_bancaires WHERE email = ?");
        $stmt->execute([$email]);
        return $stmt->fetch();
    }

    // Récupérer un compte par numéro de compte (user_id)
    public function getByUserId($userId) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT cb.*, e.nom as nom_employe, e.prenom as prenom_employe 
                FROM comptes_bancaires cb
                LEFT JOIN employes e ON cb.employe_createur = e.id
                WHERE cb.numero_compte = ?
            ");
            $stmt->execute([$userId]);
            $compte = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$compte) {
                return false;
            }
            
            return $compte;
        } catch (PDOException $e) {
            error_log("Erreur lors de la récupération du compte par ID utilisateur: " . $e->getMessage());
            return false;
        }
    }

    // Mettre à jour un compte
    public function update($numeroCompte, $nom, $prenom, $age, $cin, $email, $typeClient, $motDePasse = null) {
        try {
            if ($motDePasse) {
                $hashedPassword = password_hash($motDePasse, HASH_ALGO);
                $stmt = $this->pdo->prepare("
                    UPDATE comptes_bancaires 
                    SET nom = ?, prenom = ?, age = ?, cin = ?, email = ?, type_client = ?, mot_de_passe = ?
                    WHERE numero_compte = ?
                ");
                return $stmt->execute([$nom, $prenom, $age, $cin, $email, $typeClient, $hashedPassword, $numeroCompte]);
            } else {
                $stmt = $this->pdo->prepare("
                    UPDATE comptes_bancaires 
                    SET nom = ?, prenom = ?, age = ?, cin = ?, email = ?, type_client = ?
                    WHERE numero_compte = ?
                ");
                return $stmt->execute([$nom, $prenom, $age, $cin, $email, $typeClient, $numeroCompte]);
            }
        } catch (PDOException $e) {
            error_log("Erreur mise à jour compte: " . $e->getMessage());
            return false;
        }
    }

    // Supprimer un compte
    public function delete($numeroCompte) {
        try {
            $stmt = $this->pdo->prepare("DELETE FROM comptes_bancaires WHERE numero_compte = ?");
            return $stmt->execute([$numeroCompte]);
        } catch (PDOException $e) {
            error_log("Erreur suppression compte: " . $e->getMessage());
            return false;
        }
    }

    // Authentifier un client
    public function authenticate($email, $motDePasse) {
        $compte = $this->getByEmail($email);
        if ($compte && password_verify($motDePasse, $compte['mot_de_passe'])) {
            return $compte;
        }
        return false;
    }

    // Effectuer un dépôt
    public function depot($numeroCompte, $montant, $employeExecuteur) {
        try {
            $this->pdo->beginTransaction();
            $compte = $this->getByNumero($numeroCompte);
            if (!$compte) throw new Exception("Compte non trouvé");

            $stmt = $this->pdo->prepare("UPDATE comptes_bancaires SET solde = solde + ? WHERE numero_compte = ?");
            $stmt->execute([$montant, $numeroCompte]);

            $stmt = $this->pdo->prepare("
                INSERT INTO transactions (type_transaction, compte_destination, montant, employe_executeur)
                VALUES ('depot', ?, ?, ?)
            ");
            $stmt->execute([$numeroCompte, $montant, $employeExecuteur]);

            $this->pdo->commit();
            return true;
        } catch (Exception $e) {
            $this->pdo->rollBack();
            error_log("Erreur dépôt: " . $e->getMessage());
            return false;
        }
    }

    // Effectuer un retrait
    public function retrait($numeroCompte, $montant, $employeExecuteur) {
        try {
            $compte = $this->getByNumero($numeroCompte);
            if (!$compte || $compte['solde'] < $montant) return false;

            $this->pdo->beginTransaction();

            $stmt = $this->pdo->prepare("UPDATE comptes_bancaires SET solde = solde - ? WHERE numero_compte = ?");
            $stmt->execute([$montant, $numeroCompte]);

            $stmt = $this->pdo->prepare("
                INSERT INTO transactions (type_transaction, compte_source, montant, employe_executeur)
                VALUES ('retrait', ?, ?, ?)
            ");
            $stmt->execute([$numeroCompte, $montant, $employeExecuteur]);

            $this->pdo->commit();
            return true;
        } catch (Exception $e) {
            $this->pdo->rollBack();
            error_log("Erreur retrait: " . $e->getMessage());
            return false;
        }
    }

    // Effectuer un transfert
    public function transfert($compteSource, $compteDestination, $montant, $employeExecuteur) {
        try {
            $source = $this->getByNumero($compteSource);
            $destination = $this->getByNumero($compteDestination);
            if (!$source || !$destination || $source['solde'] < $montant) return false;

            $this->pdo->beginTransaction();

            $stmt = $this->pdo->prepare("UPDATE comptes_bancaires SET solde = solde - ? WHERE numero_compte = ?");
            $stmt->execute([$montant, $compteSource]);

            $stmt = $this->pdo->prepare("UPDATE comptes_bancaires SET solde = solde + ? WHERE numero_compte = ?");
            $stmt->execute([$montant, $compteDestination]);

            $stmt = $this->pdo->prepare("
                INSERT INTO transactions (type_transaction, compte_source, compte_destination, montant, employe_executeur)
                VALUES ('transfert', ?, ?, ?, ?)
            ");
            $stmt->execute([$compteSource, $compteDestination, $montant, $employeExecuteur]);

            $this->pdo->commit();
            return true;
        } catch (Exception $e) {
            $this->pdo->rollBack();
            error_log("Erreur transfert: " . $e->getMessage());
            return false;
        }
    }

    // Obtenir l'historique d'un compte
    public function getHistorique($numeroCompte, $limit = 50) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT t.*, e.nom AS nom_employe, e.prenom AS prenom_employe
                FROM transactions t
                LEFT JOIN employes e ON t.employe_executeur = e.id
                WHERE t.compte_source = ? OR t.compte_destination = ?
                ORDER BY t.date_transaction DESC
                LIMIT ?
            ");
            $stmt->execute([$numeroCompte, $numeroCompte, $limit]);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Erreur lors de la récupération de l'historique: " . $e->getMessage());
            return [];
        }
    }
}
?>
