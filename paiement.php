<?php
session_start();
require_once 'config/database.php';
require_once 'config/functions.php'; // للدوال المساعدة (addLog, sendNotification)

// ============================================
// Vérifier si l'utilisateur est connecté et est étudiant
// ============================================
if(!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

if($_SESSION['role'] != 'etudiant') {
    header('Location: admin/dashboard.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$nom = $_SESSION['nom'];
$prenom = $_SESSION['prenom'];
$matricule = $_SESSION['matricule'];
$residence = $_SESSION['residence'];
$message_success = '';
$message_error = '';
$montant = 500; // 500 DA

// ============================================
// التحقق إذا كان الطالب قد دفع بالفعل لهذه السنة
// ============================================
$annee_courante = date('Y');
$sql_check = "SELECT * FROM paiements WHERE etudiant_id = ? AND statut = 'paye' AND YEAR(date_paiement) = ?";
$stmt_check = $conn->prepare($sql_check);
$stmt_check->execute([$user_id, $annee_courante]);
$deja_paye = $stmt_check->rowCount() > 0;

// إذا كان قد دفع مسبقاً، نجلب معلومات آخر دفعة
if($deja_paye) {
    $sql_dernier = "SELECT * FROM paiements WHERE etudiant_id = ? AND statut = 'paye' ORDER BY date_paiement DESC LIMIT 1";
    $stmt_dernier = $conn->prepare($sql_dernier);
    $stmt_dernier->execute([$user_id]);
    $dernier_paiement = $stmt_dernier->fetch(PDO::FETCH_ASSOC);
}

// ============================================
// معالجة الدفع الإلكتروني
// ============================================
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['paiement'])) {
    $numero_carte = preg_replace('/\s+/', '', $_POST['numero_carte']);
    $date_exp = $_POST['date_exp'];
    $cvv = $_POST['cvv'];
    $nom_carte = trim($_POST['nom_carte']);
    $mode_paiement = $_POST['mode_paiement'];
    
    // ============================================
    // التحقق من صحة بيانات البطاقة (محاكاة)
    // ============================================
    $erreurs = [];
    
    if(strlen($numero_carte) != 16) {
        $erreurs[] = "Numéro de carte invalide (16 chiffres requis)";
    }
    
    if(strlen($cvv) != 3) {
        $erreurs[] = "Code CVV invalide (3 chiffres requis)";
    }
    
    if(empty($nom_carte)) {
        $erreurs[] = "Nom sur la carte requis";
    }
    
    // Vérification date d'expiration
    $date_exp_clean = str_replace('/', '-', $date_exp);
    $exp_date = DateTime::createFromFormat('m-y', $date_exp_clean);
    $now = new DateTime();
    if(!$exp_date || $exp_date < $now) {
        $erreurs[] = "Date d'expiration invalide ou dépassée";
    }
    
    // ============================================
    // إذا كانت البيانات صحيحة (محاكاة الدفع الناجح)
    // ============================================
    if(count($erreurs) == 0) {
        $reference = 'PAY_' . date('YmdHis') . '_' . $matricule;
        
        $sql = "INSERT INTO paiements (etudiant_id, montant, date_paiement, statut, mode_paiement, reference_paiement) 
                VALUES (?, ?, NOW(), 'paye', ?, ?)";
        $stmt = $conn->prepare($sql);
        
        if($stmt->execute([$user_id, $montant, $mode_paiement, $reference])) {
            $paiement_id = $conn->lastInsertId();
            
            // ============================================
            // 1. إضافة سجل في logs_activite
            // ============================================
            addLog($conn, $user_id, "Paiement effectué", "Montant: " . $montant . " DA, Mode: " . $mode_paiement . ", Référence: " . $reference);
            
            // ============================================
            // 2. إرسال إشعار للطالب
            // ============================================
            sendNotification($conn, $user_id, "✅ Paiement confirmé", 
                "Votre paiement de " . number_format($montant, 0, ',', ' ') . " DA a été effectué avec succès.\nRéférence: " . $reference . "\nMerci de votre confiance.", 
                "success");
            
            // ============================================
            // 3. إنشاء رقم فاتورة فريد
            // ============================================
            $numero_facture = 'FACT-' . date('Y') . '-' . str_pad($paiement_id, 6, '0', STR_PAD_LEFT);
            
            // ============================================
            // 4. تخزين الفاتورة في قاعدة البيانات
            // ============================================
            $sql_facture = "INSERT INTO factures (paiement_id, numero_facture) VALUES (?, ?)";
            $stmt_facture = $conn->prepare($sql_facture);
            $stmt_facture->execute([$paiement_id, $numero_facture]);
            
            // ============================================
            // 5. إنشاء أو تحديث رمز الحافلة للطالب
            // ============================================
            $code_bus = 'BUS' . str_pad($user_id, 6, '0', STR_PAD_LEFT);
            $sql_code = "UPDATE utilisateurs SET code_bus = ? WHERE id = ?";
            $stmt_code = $conn->prepare($sql_code);
            $stmt_code->execute([$code_bus, $user_id]);
            
            $message_success = "✅ Paiement effectué avec succès !";
            $message_success .= "<br>💰 Montant: " . number_format($montant, 0, ',', ' ') . " DA";
            $message_success .= "<br>📌 Référence: " . $reference;
            $message_success .= "<br>🧾 Numéro facture: " . $numero_facture;
            $message_success .= "<br>🚌 Code bus: " . $code_bus;
            
            $deja_paye = true;
            
            // Récupérer les infos du paiement pour l'affichage
            $dernier_paiement = [
                'reference_paiement' => $reference,
                'montant' => $montant,
                'date_paiement' => date('Y-m-d H:i:s'),
                'mode_paiement' => $mode_paiement
            ];
        } else {
            $message_error = "❌ Erreur lors du traitement du paiement.";
            addLog($conn, $user_id, "Échec de paiement", "Erreur lors de l'insertion");
        }
    } else {
        $message_error = implode("<br>", $erreurs);
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title>BusCampus - Paiement en ligne</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }

        .container {
            max-width: 550px;
            margin: 0 auto;
        }

        /* ========== Cartes ========== */
        .card {
            background: white;
            border-radius: 25px;
            padding: 30px;
            margin-bottom: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            animation: fadeIn 0.5s ease;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .header {
            text-align: center;
            margin-bottom: 25px;
        }

        .header h1 {
            font-size: 32px;
            color: #667eea;
            margin-bottom: 5px;
        }

        .header p {
            color: #888;
            font-size: 14px;
        }

        h2 {
            font-size: 20px;
            color: #333;
            margin-bottom: 20px;
            text-align: center;
        }

        /* ========== Formulaire ========== */
        .form-group {
            margin-bottom: 20px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            color: #333;
            font-weight: 500;
            font-size: 14px;
        }

        input, select {
            width: 100%;
            padding: 14px;
            border: 2px solid #e1e5e9;
            border-radius: 12px;
            font-size: 16px;
            transition: all 0.3s;
        }

        input:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .row-2 {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }

        /* ========== Boutons ========== */
        .btn {
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 18px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            margin-top: 10px;
            text-decoration: none;
            display: inline-block;
            text-align: center;
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(102, 126, 234, 0.4);
        }

        .btn-success {
            background: linear-gradient(135deg, #48bb78 0%, #38a169 100%);
        }

        .btn-warning {
            background: linear-gradient(135deg, #ed8936 0%, #dd6b20 100%);
        }

        .btn-secondary {
            background: #6c757d;
        }

        .btn-secondary:hover {
            background: #5a6268;
            transform: translateY(-2px);
        }

        /* ========== Alertes ========== */
        .alert {
            padding: 15px;
            border-radius: 12px;
            margin-bottom: 20px;
        }

        .alert-success {
            background: #dcfce7;
            color: #16a34a;
            border: 1px solid #bbf7d0;
        }

        .alert-danger {
            background: #fee2e2;
            color: #dc2626;
            border: 1px solid #fecaca;
        }

        .alert-info {
            background: #dbeafe;
            color: #1e40af;
            border: 1px solid #bfdbfe;
        }

        /* ========== Informations paiement ========== */
        .info-paiement {
            background: #f0f4ff;
            border-radius: 15px;
            padding: 15px;
            margin-bottom: 20px;
            text-align: center;
        }

        .info-paiement .montant {
            font-size: 36px;
            font-weight: bold;
            color: #667eea;
        }

        .info-paiement .label {
            color: #666;
            font-size: 14px;
        }

        /* ========== Cartes bancaires ========== */
        .cards-icons {
            display: flex;
            justify-content: center;
            gap: 15px;
            margin-bottom: 20px;
        }

        .cards-icons span {
            font-size: 30px;
        }

        hr {
            margin: 20px 0;
            border: none;
            border-top: 1px solid #e1e5e9;
        }

        /* ========== Reçu / Facture ========== */
        .recu {
            background: #f8f9fa;
            border-radius: 15px;
            padding: 20px;
            margin-top: 20px;
        }

        .recu h3 {
            color: #333;
            margin-bottom: 15px;
            text-align: center;
        }

        .recu-row {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid #e1e5e9;
        }

        .code-bus {
            background: #e0e7ff;
            padding: 15px;
            border-radius: 12px;
            text-align: center;
            margin: 15px 0;
        }

        .code-bus .code {
            font-size: 28px;
            font-weight: bold;
            letter-spacing: 3px;
            color: #667eea;
            font-family: monospace;
        }

        /* ========== Responsive ========== */
        @media (max-width: 480px) {
            .card {
                padding: 20px;
            }
            
            .row-2 {
                grid-template-columns: 1fr;
                gap: 15px;
            }
            
            .code-bus .code {
                font-size: 20px;
            }
        }

        /* Styles pour l'impression */
        @media print {
            body {
                background: white;
                padding: 0;
            }
            .no-print {
                display: none;
            }
            .card {
                box-shadow: none;
                padding: 0;
            }
            .recu {
                background: white;
                border: 1px solid #ddd;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Formulaire de paiement -->
        <div class="card no-print">
            <div class="header">
                <h1>💰 Paiement en ligne</h1>
                <p>BusCampus - Transport universitaire</p>
            </div>

            <?php if($deja_paye && !isset($_POST['paiement'])): ?>
                <div class="alert alert-success">
                    ✅ Vous avez déjà effectué votre paiement pour l'année <?php echo $annee_courante; ?>.<br>
                    Votre inscription au transport est confirmée.
                </div>
                
                <!-- Afficher le reçu du dernier paiement -->
                <div class="recu" id="recu">
                    <h3>🧾 Reçu de paiement</h3>
                    <div class="recu-row">
                        <span>📅 Date</span>
                        <span><?php echo date('d/m/Y H:i', strtotime($dernier_paiement['date_paiement'])); ?></span>
                    </div>
                    <div class="recu-row">
                        <span>📌 Étudiant</span>
                        <span><?php echo $prenom . ' ' . $nom; ?> (<?php echo $matricule; ?>)</span>
                    </div>
                    <div class="recu-row">
                        <span>💰 Montant</span>
                        <span><strong><?php echo number_format($dernier_paiement['montant'], 0, ',', ' '); ?> DA</strong></span>
                    </div>
                    <div class="recu-row">
                        <span>💳 Mode de paiement</span>
                        <span><?php echo $dernier_paiement['mode_paiement']; ?></span>
                    </div>
                    <div class="recu-row">
                        <span>📌 Référence</span>
                        <span><?php echo $dernier_paiement['reference_paiement']; ?></span>
                    </div>
                    
                    <div class="code-bus">
                        <div>🚌 Votre code bus</div>
                        <div class="code">
                            <?php 
                                $sql_code = "SELECT code_bus FROM utilisateurs WHERE id = ?";
                                $stmt_code = $conn->prepare($sql_code);
                                $stmt_code->execute([$user_id]);
                                $code = $stmt_code->fetch(PDO::FETCH_ASSOC);
                                echo $code['code_bus'] ?? 'BUS' . str_pad($user_id, 6, '0', STR_PAD_LEFT);
                            ?>
                        </div>
                        <p style="font-size: 12px; margin-top: 5px;">Présentez ce code au conducteur</p>
                    </div>
                </div>
                
                <div style="display: flex; gap: 10px; margin-top: 20px;">
                    <button onclick="window.print()" class="btn btn-secondary" style="width: 50%;">🖨️ Imprimer le reçu</button>
                    <a href="dashboard.php" class="btn" style="width: 50%;">← Retour</a>
                </div>

            <?php elseif($message_success): ?>
                <div class="alert alert-success">
                    <?php echo $message_success; ?>
                </div>
                
                <!-- Afficher le reçu du paiement effectué -->
                <div class="recu" id="recu">
                    <h3>🧾 Reçu de paiement</h3>
                    <div class="recu-row">
                        <span>📅 Date</span>
                        <span><?php echo date('d/m/Y H:i:s'); ?></span>
                    </div>
                    <div class="recu-row">
                        <span>📌 Étudiant</span>
                        <span><?php echo $prenom . ' ' . $nom; ?> (<?php echo $matricule; ?>)</span>
                    </div>
                    <div class="recu-row">
                        <span>💰 Montant</span>
                        <span><strong><?php echo number_format($montant, 0, ',', ' '); ?> DA</strong></span>
                    </div>
                    <div class="recu-row">
                        <span>💳 Mode de paiement</span>
                        <span><?php echo $mode_paiement; ?></span>
                    </div>
                    <div class="recu-row">
                        <span>📌 Référence</span>
                        <span><?php echo $reference; ?></span>
                    </div>
                    
                    <div class="code-bus">
                        <div>🚌 Votre code bus</div>
                        <div class="code">
                            <?php 
                                $sql_code = "SELECT code_bus FROM utilisateurs WHERE id = ?";
                                $stmt_code = $conn->prepare($sql_code);
                                $stmt_code->execute([$user_id]);
                                $code = $stmt_code->fetch(PDO::FETCH_ASSOC);
                                echo $code['code_bus'];
                            ?>
                        </div>
                        <p style="font-size: 12px; margin-top: 5px;">Présentez ce code au conducteur</p>
                    </div>
                </div>
                
                <div style="display: flex; gap: 10px; margin-top: 20px;">
                    <button onclick="window.print()" class="btn btn-secondary" style="width: 50%;">🖨️ Imprimer le reçu</button>
                    <a href="dashboard.php" class="btn" style="width: 50%;">← Retour</a>
                </div>

            <?php else: ?>
                <!-- Informations de paiement -->
                <div class="info-paiement">
                    <div class="label">Montant à payer (Année <?php echo $annee_courante; ?>)</div>
                    <div class="montant"><?php echo number_format($montant, 0, ',', ' '); ?> DA</div>
                    <div class="label">Frais de transport universitaire</div>
                </div>

                <!-- Icons des cartes -->
                <div class="cards-icons">
                    <span>💳 Visa</span>
                    <span>💳 Mastercard</span>
                    <span>💳 CIB</span>
                    <span>📧 CCP</span>
                    <span>💳 Edahabia</span>
                </div>

                <?php if($message_error): ?>
                    <div class="alert alert-danger">
                        ❌ <?php echo $message_error; ?>
                    </div>
                <?php endif; ?>

                <form method="POST" id="paiementForm">
                    <div class="form-group">
                        <label>💳 Numéro de carte</label>
                        <input type="text" name="numero_carte" placeholder="1234 5678 9012 3456" maxlength="19" required 
                               oninput="this.value = this.value.replace(/\s/g, '').replace(/(.{4})/g, '$1 ').trim()">
                    </div>

                    <div class="row-2">
                        <div class="form-group">
                            <label>📅 Date d'expiration (MM/AA)</label>
                            <input type="text" name="date_exp" placeholder="MM/AA" maxlength="5" required 
                                   oninput="this.value = this.value.replace(/[^0-9]/g, '').replace(/(.{2})/, '$1/').slice(0,5)">
                        </div>
                        <div class="form-group">
                            <label>🔒 CVV</label>
                            <input type="password" name="cvv" placeholder="123" maxlength="3" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>👤 Nom sur la carte</label>
                        <input type="text" name="nom_carte" placeholder="<?php echo strtoupper($prenom . ' ' . $nom); ?>" required>
                    </div>

                    <div class="form-group">
                        <label>🏦 Mode de paiement</label>
                        <select name="mode_paiement" required>
                            <option value="carte_bancaire">💳 Carte bancaire</option>
                            <option value="ccp">📧 CCP (virement postal)</option>
                            <option value="edahabia">💳 Edahabia</option>
                            <option value="especes">💰 Espèces (agence)</option>
                        </select>
                    </div>

                    <button type="submit" name="paiement" class="btn">💰 Payer <?php echo number_format($montant, 0, ',', ' '); ?> DA</button>
                </form>

                <hr>

                <div style="text-align: center;">
                    <a href="dashboard.php" class="btn btn-secondary" style="display: inline-block; width: auto; padding: 10px 25px;">← Annuler</a>
                </div>

                <!-- Mode d'emploi (test) -->
                <div style="margin-top: 20px; padding: 15px; background: #f8f9fa; border-radius: 12px;">
                    <p style="font-size: 12px; color: #888; margin-bottom: 5px;">🔐 Mode de test (simulation) :</p>
                    <p style="font-size: 11px; color: #aaa;">Numéro: 1234567812345678 | CVV: 123 | Date: 12/25</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // Empêcher l'envoi multiple du formulaire
        document.getElementById('paiementForm')?.addEventListener('submit', function(e) {
            const btn = this.querySelector('button[type="submit"]');
            btn.disabled = true;
            btn.textContent = '⏳ Traitement en cours...';
        });
    </script>
</body>
</html>


