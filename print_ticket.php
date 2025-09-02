<?php
require_once 'src/php/config.php';
require_once 'src/php/classes/Ticket.php';

// Vérifier si l'utilisateur est connecté
if (!isLoggedIn()) {
    header('Location: login.php');
    exit();
}

$ticket = new Ticket();
$ticketId = $_GET['id'] ?? null;

if (!$ticketId) {
    die('ID de ticket manquant');
}

// Récupérer les données du ticket
$ticketData = $ticket->getById($ticketId);

if (!$ticketData) {
    die('Ticket non trouvé');
}

// Vérifier que l'utilisateur a le droit d'accéder à ce ticket
$userType = getUserType();
$userId = $_SESSION['user_id'];

// Les employés peuvent voir tous les tickets qu'ils ont générés
// Les clients peuvent voir leurs propres tickets
// Les admins peuvent voir tous les tickets
if ($userType === 'client' && $ticketData['client_id'] != $userId) {
    die('Accès non autorisé');
} elseif ($userType === 'employe' && $ticketData['employe_id'] != $userId) {
    die('Accès non autorisé');
}

// Décoder les données JSON
$data = json_decode($ticketData['data'], true);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ticket - Zitouna Banque</title>
    <style>
        body {
            font-family: 'Courier New', monospace;
            margin: 0;
            padding: 20px;
            background: white;
            color: black;
            font-size: 12px;
            line-height: 1.4;
        }
        
        .ticket {
            max-width: 400px;
            margin: 0 auto;
            border: 2px dashed #333;
            padding: 20px;
            background: white;
        }
        
        .header {
            text-align: center;
            border-bottom: 1px solid #333;
            padding-bottom: 15px;
            margin-bottom: 15px;
        }
        
        .logo {
            font-size: 18px;
            font-weight: bold;
            margin-bottom: 5px;
        }
        
        .bank-name {
            font-size: 16px;
            font-weight: bold;
            margin-bottom: 10px;
        }
        
        .ticket-type {
            font-size: 14px;
            font-weight: bold;
            text-transform: uppercase;
            margin-bottom: 10px;
        }
        
        .ticket-info {
            margin-bottom: 15px;
        }
        
        .info-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 5px;
            border-bottom: 1px dotted #ccc;
            padding-bottom: 2px;
        }
        
        .label {
            font-weight: bold;
        }
        
        .value {
            text-align: right;
        }
        
        .amount {
            font-size: 16px;
            font-weight: bold;
            text-align: center;
            margin: 15px 0;
            padding: 10px;
            border: 1px solid #333;
        }
        
        .footer {
            text-align: center;
            border-top: 1px solid #333;
            padding-top: 15px;
            margin-top: 15px;
            font-size: 10px;
        }
        
        .qr-code {
            text-align: center;
            margin: 15px 0;
            font-size: 10px;
        }
        
        .signature {
            margin-top: 20px;
            text-align: right;
        }
        
        .signature-line {
            border-bottom: 1px solid #333;
            width: 150px;
            margin: 10px 0 5px auto;
        }
        
        @media print {
            body {
                margin: 0;
                padding: 10px;
            }
            
            .ticket {
                border: 1px solid #333;
                box-shadow: none;
            }
            
            .no-print {
                display: none;
            }
        }
        
        .print-button {
            position: fixed;
            top: 20px;
            right: 20px;
            background: #4a90e2;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
        }
        
        .print-button:hover {
            background: #357abd;
        }
    </style>
</head>
<body>
    <button class="print-button no-print" onclick="window.print()">
        Imprimer
    </button>
    
    <div class="ticket">
        <div class="header">
            <div class="logo">🏛️</div>
            <div class="bank-name">ZITOUNA BANQUE</div>
            <div class="ticket-type"><?php echo strtoupper($ticketData['type']); ?></div>
        </div>
        
        <div class="ticket-info">
            <div class="info-row">
                <span class="label">Date:</span>
                <span class="value"><?php echo date('d/m/Y H:i:s', strtotime($ticketData['date_creation'])); ?></span>
            </div>
            <div class="info-row">
                <span class="label">Ticket N°:</span>
                <span class="value"><?php echo str_pad($ticketData['id'], 8, '0', STR_PAD_LEFT); ?></span>
            </div>
            
            <?php if (isset($data['numero_compte'])): ?>
            <div class="info-row">
                <span class="label">Compte:</span>
                <span class="value"><?php echo $data['numero_compte']; ?></span>
            </div>
            <?php endif; ?>
            
            <?php if (isset($data['client_nom'])): ?>
            <div class="info-row">
                <span class="label">Client:</span>
                <span class="value"><?php echo $data['client_nom']; ?></span>
            </div>
            <?php endif; ?>
            
            <?php if (isset($data['employe_nom'])): ?>
            <div class="info-row">
                <span class="label">Employé:</span>
                <span class="value"><?php echo $data['employe_nom']; ?></span>
            </div>
            <?php endif; ?>
        </div>
        
        <?php if ($ticketData['type'] === 'depot'): ?>
            <div class="amount">
                DÉPÔT: +<?php echo number_format($data['montant'], 2); ?> TND
            </div>
            <div class="ticket-info">
                <div class="info-row">
                    <span class="label">Nouveau solde:</span>
                    <span class="value"><?php echo number_format($data['nouveau_solde'], 2); ?> TND</span>
                </div>
            </div>
            
        <?php elseif ($ticketData['type'] === 'retrait'): ?>
            <div class="amount">
                RETRAIT: -<?php echo number_format($data['montant'], 2); ?> TND
            </div>
            <div class="ticket-info">
                <div class="info-row">
                    <span class="label">Nouveau solde:</span>
                    <span class="value"><?php echo number_format($data['nouveau_solde'], 2); ?> TND</span>
                </div>
            </div>
            
        <?php elseif ($ticketData['type'] === 'transfert'): ?>
            <div class="amount">
                TRANSFERT: <?php echo number_format($data['montant'], 2); ?> TND
            </div>
            <div class="ticket-info">
                <div class="info-row">
                    <span class="label">Vers compte:</span>
                    <span class="value"><?php echo $data['compte_destination']; ?></span>
                </div>
                <div class="info-row">
                    <span class="label">Nouveau solde:</span>
                    <span class="value"><?php echo number_format($data['nouveau_solde'], 2); ?> TND</span>
                </div>
            </div>
            
        <?php elseif ($ticketData['type'] === 'pret'): ?>
            <div class="amount">
                DEMANDE DE PRÊT
            </div>
            <div class="ticket-info">
                <div class="info-row">
                    <span class="label">Type:</span>
                    <span class="value"><?php echo ucfirst($data['type_pret']); ?></span>
                </div>
                <div class="info-row">
                    <span class="label">Montant:</span>
                    <span class="value"><?php echo number_format($data['montant_demande'], 2); ?> TND</span>
                </div>
                <div class="info-row">
                    <span class="label">Durée:</span>
                    <span class="value"><?php echo $data['duree_mois']; ?> mois</span>
                </div>
                <div class="info-row">
                    <span class="label">Statut:</span>
                    <span class="value"><?php echo strtoupper($data['statut']); ?></span>
                </div>
            </div>
            
        <?php elseif ($ticketData['type'] === 'historique'): ?>
            <div class="amount">
                CONSULTATION HISTORIQUE
            </div>
            <div class="ticket-info">
                <div class="info-row">
                    <span class="label">Période:</span>
                    <span class="value"><?php echo $data['periode'] ?? 'Toutes'; ?></span>
                </div>
                <div class="info-row">
                    <span class="label">Nb transactions:</span>
                    <span class="value"><?php echo $data['nb_transactions'] ?? '0'; ?></span>
                </div>
            </div>
            
        <?php elseif ($ticketData['type'] === 'statistiques'): ?>
            <div class="amount">
                RAPPORT STATISTIQUES
            </div>
            <div class="ticket-info">
                <?php if (isset($data['nb_comptes'])): ?>
                <div class="info-row">
                    <span class="label">Comptes gérés:</span>
                    <span class="value"><?php echo $data['nb_comptes']; ?></span>
                </div>
                <?php endif; ?>
                
                <?php if (isset($data['nb_transactions'])): ?>
                <div class="info-row">
                    <span class="label">Transactions:</span>
                    <span class="value"><?php echo $data['nb_transactions']; ?></span>
                </div>
                <?php endif; ?>
                
                <?php if (isset($data['fonds_geres'])): ?>
                <div class="info-row">
                    <span class="label">Fonds gérés:</span>
                    <span class="value"><?php echo number_format($data['fonds_geres'], 2); ?> TND</span>
                </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
        
        <?php if (isset($data['description']) && !empty($data['description'])): ?>
        <div class="ticket-info">
            <div class="info-row">
                <span class="label">Description:</span>
            </div>
            <div style="margin-top: 5px; font-style: italic;">
                <?php echo htmlspecialchars($data['description']); ?>
            </div>
        </div>
        <?php endif; ?>
        
        <div class="qr-code">
            <div style="border: 1px solid #333; padding: 10px; margin: 10px 0;">
                [QR CODE]<br>
                Ticket ID: <?php echo $ticketData['id']; ?>
            </div>
        </div>
        
        <div class="signature">
            <div>Signature employé:</div>
            <div class="signature-line"></div>
            <div style="font-size: 10px; margin-top: 5px;">
                <?php echo $data['employe_nom'] ?? 'Système automatique'; ?>
            </div>
        </div>
        
        <div class="footer">
            <div>═══════════════════════════════════</div>
            <div>ZITOUNA BANQUE</div>
            <div>Votre partenaire financier de confiance</div>
            <div>Tél: +216 71 XXX XXX</div>
            <div>www.zitouna-bank.tn</div>
            <div>═══════════════════════════════════</div>
            <div style="margin-top: 10px;">
                Ce ticket fait foi de la transaction<br>
                Conservez-le précieusement
            </div>
        </div>
    </div>
    
    <script>
        // Imprimer automatiquement si demandé
        const urlParams = new URLSearchParams(window.location.search);
        if (urlParams.get('auto_print') === '1') {
            window.onload = function() {
                setTimeout(() => {
                    window.print();
                }, 500);
            };
        }
        
        // Fermer la fenêtre après impression
        window.onafterprint = function() {
            if (window.opener) {
                window.close();
            }
        };
    </script>
</body>
</html>

