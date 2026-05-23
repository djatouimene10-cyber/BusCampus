<?php
session_start();
require_once 'config/database.php';
require_once 'config/functions.php';

// ============================================
// التحقق من وجود جلسة مستخدم نشطة
// ============================================
if(!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];
$message_success = '';
$message_error = '';

// ============================================
// جلب معلومات المستخدم من قاعدة البيانات مع التحقق من الأخطاء
// ============================================
$sql = "SELECT * FROM utilisateurs WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// ============================================
// التحقق: إذا لم يتم العثور على المستخدم
// ============================================
if (!$user) {
    session_destroy();
    header('Location: index.php?error=session_expired');
    exit();
}

// ============================================
// معالجة تحديث المعلومات الشخصية
// ============================================
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_profil'])) {
    $email = trim($_POST['email']);
    $telephone = trim($_POST['telephone']);
    
    if(empty($email)) {
        $message_error = "L'email est obligatoire.";
    } else {
        $sql_update = "UPDATE utilisateurs SET email = ?, telephone = ? WHERE id = ?";
        $stmt_update = $conn->prepare($sql_update);
        
        if($stmt_update->execute([$email, $telephone, $user_id])) {
            $_SESSION['email'] = $email;
            $message_success = "✅ Vos informations ont été mises à jour avec succès !";
            // Rafraîchir les données
            $stmt->execute([$user_id]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
        } else {
            $message_error = "❌ Erreur lors de la mise à jour.";
        }
    }
}

// ============================================
// معالجة تغيير كلمة المرور
// ============================================
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['change_password'])) {
    $old_password = $_POST['old_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    if (!password_verify($old_password, $user['mot_de_passe'])) {
        $message_error = "❌ L'ancien mot de passe est incorrect.";
    } elseif (strlen($new_password) < 6) {
        $message_error = "❌ Le nouveau mot de passe doit contenir au moins 6 caractères.";
    } elseif ($new_password != $confirm_password) {
        $message_error = "❌ Les nouveaux mots de passe ne correspondent pas.";
    } else {
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        $sql_update = "UPDATE utilisateurs SET mot_de_passe = ? WHERE id = ?";
        $stmt_update = $conn->prepare($sql_update);
        
        if($stmt_update->execute([$hashed_password, $user_id])) {
            $message_success = "✅ Votre mot de passe a été changé avec succès !";
        } else {
            $message_error = "❌ Erreur lors du changement de mot de passe.";
        }
    }
}

// ============================================
// معالجة رفع ملف (justificatif de résidence) للطلاب
// ============================================
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['upload_justificatif']) && $role == 'etudiant') {
    if(isset($_FILES['justificatif']) && $_FILES['justificatif']['error'] == 0) {
        $allowed = ['pdf', 'jpg', 'jpeg', 'png'];
        $filename = $_FILES['justificatif']['name'];
        $fileext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        
        if(in_array($fileext, $allowed)) {
            $new_filename = 'justificatif_' . $user['matricule'] . '_' . time() . '.' . $fileext;
            $upload_path = 'uploads/' . $new_filename;
            
            if(!is_dir('uploads')) {
                mkdir('uploads', 0777, true);
            }
            
            if(move_uploaded_file($_FILES['justificatif']['tmp_name'], $upload_path)) {
                $sql_update = "UPDATE utilisateurs SET justificatif = ? WHERE id = ?";
                $stmt_update = $conn->prepare($sql_update);
                
                if($stmt_update->execute([$new_filename, $user_id])) {
                    $message_success = "✅ Justificatif téléchargé avec succès !";
                    $stmt->execute([$user_id]);
                    $user = $stmt->fetch(PDO::FETCH_ASSOC);
                } else {
                    $message_error = "❌ Erreur lors de l'enregistrement.";
                }
            } else {
                $message_error = "❌ Erreur lors du téléchargement.";
            }
        } else {
            $message_error = "❌ Format non autorisé. Utilisez PDF, JPG, JPEG ou PNG.";
        }
    } else {
        $message_error = "❌ Veuillez sélectionner un fichier.";
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title>BusCampus - Mon profil</title>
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
            max-width: 1000px;
            margin: 0 auto;
        }

        .card {
            background: white;
            border-radius: 20px;
            padding: 25px;
            margin-bottom: 20px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            animation: fadeIn 0.5s ease;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .card-header {
            border-bottom: 2px solid #667eea;
            padding-bottom: 15px;
            margin-bottom: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
        }

        .card-header h2 {
            color: #333;
            font-size: 24px;
        }

        .badge {
            display: inline-block;
            padding: 6px 15px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
        }

        .badge-etudiant { background: #dbeafe; color: #1e40af; }
        .badge-moderateur { background: #fef3c7; color: #92400e; }
        .badge-admin { background: #fed7d7; color: #742a2a; }
        .badge-comptable { background: #dcfce7; color: #166534; }
        .badge-resident { background: #e0e7ff; color: #3730a3; }
        .badge-non_resident { background: #fee2e2; color: #991b1b; }

        .info-row {
            display: flex;
            padding: 12px 0;
            border-bottom: 1px solid #e1e5e9;
        }

        .info-label {
            width: 140px;
            font-weight: 600;
            color: #555;
        }

        .info-value {
            flex: 1;
            color: #333;
        }

        .form-group {
            margin-bottom: 20px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            color: #333;
            font-weight: 500;
        }

        input, select {
            width: 100%;
            padding: 12px;
            border: 2px solid #e1e5e9;
            border-radius: 12px;
            font-size: 16px;
            transition: all 0.3s;
        }

        input:focus {
            outline: none;
            border-color: #667eea;
        }

        .btn {
            display: inline-block;
            padding: 12px 24px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(102, 126, 234, 0.4);
        }

        .btn-danger { background: #dc2626; }
        .btn-secondary { background: #6c757d; }

        .alert {
            padding: 12px 15px;
            border-radius: 12px;
            margin-bottom: 20px;
        }

        .alert-success { background: #dcfce7; color: #16a34a; border: 1px solid #bbf7d0; }
        .alert-danger { background: #fee2e2; color: #dc2626; border: 1px solid #fecaca; }
        .alert-info { background: #dbeafe; color: #1e40af; border: 1px solid #bfdbfe; }

        .file-info {
            background: #f0f4ff;
            padding: 10px;
            border-radius: 10px;
            margin-top: 10px;
            font-size: 14px;
        }

        .file-info a { color: #667eea; text-decoration: none; }

        /* Tableau des paiements */
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #e1e5e9;
        }
        th { background: #f8f9fa; }
        .btn-small {
            display: inline-block;
            padding: 5px 12px;
            background: #667eea;
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-size: 12px;
        }

        @media (max-width: 768px) {
            .info-row { flex-direction: column; gap: 5px; }
            .info-label { width: 100%; }
            .card-header { flex-direction: column; gap: 10px; }
            table { font-size: 12px; }
            th, td { padding: 8px; }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- ========== Informations personnelles ========== -->
        <div class="card">
            <div class="card-header">
                <h2>👤 Mon profil</h2>
                <div>
                    <span class="badge badge-<?php echo $user['role']; ?>">
                        <?php 
                            if($user['role'] == 'etudiant') echo '🎓 Étudiant';
                            elseif($user['role'] == 'moderateur') echo '👨‍💼 Modérateur';
                            elseif($user['role'] == 'admin') echo '👑 Administrateur';
                            elseif($user['role'] == 'comptable') echo '💰 Agent comptabilité';
                        ?>
                    </span>
                    <span class="badge badge-<?php echo $user['residence']; ?>">
                        <?php echo $user['residence'] == 'resident' ? '🏠 Résident' : '🚗 Non résident'; ?>
                    </span>
                </div>
            </div>
            
            <?php if($message_success): ?>
                <div class="alert alert-success"><?php echo $message_success; ?></div>
            <?php endif; ?>
            
            <?php if($message_error): ?>
                <div class="alert alert-danger"><?php echo $message_error; ?></div>
            <?php endif; ?>
            
            <div class="info-row">
                <div class="info-label">📌 Matricule :</div>
                <div class="info-value"><?php echo isset($user['matricule']) ? htmlspecialchars($user['matricule']) : 'Non défini'; ?></div>
            </div>
            
            <div class="info-row">
                <div class="info-label">👤 Nom complet :</div>
                <div class="info-value"><?php echo isset($user['prenom']) && isset($user['nom']) ? htmlspecialchars($user['prenom'] . ' ' . $user['nom']) : 'Non défini'; ?></div>
            </div>
            
            <div class="info-row">
                <div class="info-label">📧 Email :</div>
                <div class="info-value"><?php echo isset($user['email']) ? htmlspecialchars($user['email']) : 'Non défini'; ?></div>
            </div>
            
            <div class="info-row">
                <div class="info-label">📞 Téléphone :</div>
                <div class="info-value"><?php echo isset($user['telephone']) && $user['telephone'] ? htmlspecialchars($user['telephone']) : 'Non renseigné'; ?></div>
            </div>
            
            <div class="info-row">
                <div class="info-label">🚌 Code bus :</div>
                <div class="info-value">
                    <code style="background: #f0f4ff; padding: 5px 10px; border-radius: 8px; font-size: 18px; font-weight: bold;">
                        <?php echo isset($user['code_bus']) && $user['code_bus'] ? htmlspecialchars($user['code_bus']) : 'Non généré'; ?>
                    </code>
                </div>
            </div>
            
            <div class="info-row">
                <div class="info-label">📅 Date d'inscription :</div>
                <div class="info-value"><?php echo isset($user['date_inscription']) ? date('d/m/Y', strtotime($user['date_inscription'])) : 'Non défini'; ?></div>
            </div>
        </div>
        
        <!-- ========== Formulaire de modification ========== -->
        <div class="card">
            <div class="card-header">
                <h2>✏️ Modifier mes informations</h2>
            </div>
            
            <form method="POST">
                <div class="form-group">
                    <label>📧 Email *</label>
                    <input type="email" name="email" value="<?php echo isset($user['email']) ? htmlspecialchars($user['email']) : ''; ?>" required>
                </div>
                
                <div class="form-group">
                    <label>📞 Téléphone</label>
                    <input type="tel" name="telephone" value="<?php echo isset($user['telephone']) ? htmlspecialchars($user['telephone']) : ''; ?>" placeholder="Ex: 0555123456">
                </div>
                
                <button type="submit" name="update_profil" class="btn">💾 Mettre à jour</button>
            </form>
        </div>
        
        <!-- ========== Formulaire de changement de mot de passe ========== -->
        <div class="card">
            <div class="card-header">
                <h2>🔒 Changer mon mot de passe</h2>
            </div>
            
            <form method="POST">
                <div class="form-group">
                    <label>🔑 Ancien mot de passe *</label>
                    <input type="password" name="old_password" placeholder="Entrez votre ancien mot de passe" required>
                </div>
                
                <div class="form-group">
                    <label>🆕 Nouveau mot de passe *</label>
                    <input type="password" name="new_password" placeholder="Minimum 6 caractères" required>
                </div>
                
                <div class="form-group">
                    <label>✅ Confirmer le nouveau mot de passe *</label>
                    <input type="password" name="confirm_password" placeholder="Confirmez votre nouveau mot de passe" required>
                </div>
                
                <button type="submit" name="change_password" class="btn">🔐 Changer le mot de passe</button>
            </form>
        </div>
        
        <!-- ========== HISTORIQUE DES PAIEMENTS (NOUVEAU) ========== -->
        <div class="card">
            <div class="card-header">
                <h2>💰 Historique de mes paiements</h2>
            </div>
            
            <?php
            // جلب جميع دفوعات الطالب مرتبة حسب السنة
            $sql_paiements = "SELECT p.*, 
                                YEAR(p.date_paiement) as annee,
                                DATE_FORMAT(p.date_paiement, '%d/%m/%Y') as date_fr
                              FROM paiements p 
                              WHERE p.etudiant_id = ? AND p.statut = 'paye'
                              ORDER BY p.date_paiement DESC";
            $stmt_paiements = $conn->prepare($sql_paiements);
            $stmt_paiements->execute([$user_id]);
            $paiements = $stmt_paiements->fetchAll(PDO::FETCH_ASSOC);
            
            // تجميع الدفوعات حسب السنة
            $paiements_par_annee = [];
            foreach($paiements as $paiement) {
                $annee = $paiement['annee'];
                if(!isset($paiements_par_annee[$annee])) {
                    $paiements_par_annee[$annee] = [];
                }
                $paiements_par_annee[$annee][] = $paiement;
            }
            ?>
            
            <?php if(count($paiements) == 0): ?>
                <div class="alert alert-info">
                    📌 Aucun paiement enregistré pour le moment.
                    <?php if($user['residence'] == 'non_resident'): ?>
                        <a href="paiement.php">Effectuer un paiement →</a>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                
                <?php foreach($paiements_par_annee as $annee => $paiements_annee): ?>
                    <div style="margin-bottom: 25px;">
                        <h3 style="background: #667eea; color: white; padding: 10px 15px; border-radius: 10px; margin-bottom: 10px;">
                            📅 Année universitaire <?php echo $annee; ?> - <?php echo $annee + 1; ?>
                        </h3>
                        
                        <div style="overflow-x: auto;">
                            <table>
                                <thead>
                                    <tr style="background: #f0f2f5;">
                                        <th>📅 Date</th>
                                        <th>💰 Montant</th>
                                        <th>💳 Mode de paiement</th>
                                        <th>📌 Référence</th>
                                        <th>🧾 Facture</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    $total_annee = 0;
                                    foreach($paiements_annee as $paiement): 
                                        $total_annee += $paiement['montant'];
                                    ?>
                                    <tr>
                                        <td><?php echo $paiement['date_fr']; ?></td>
                                        <td style="font-weight: bold; color: #28a745;">
                                            <?php echo number_format($paiement['montant'], 0, ',', ' '); ?> DA
                                        </td>
                                        <td>
                                            <?php 
                                                if($paiement['mode_paiement'] == 'carte_bancaire') echo '💳 Carte bancaire';
                                                elseif($paiement['mode_paiement'] == 'ccp') echo '📧 CCP';
                                                elseif($paiement['mode_paiement'] == 'edahabia') echo '💳 Edahabia';
                                                else echo $paiement['mode_paiement'];
                                            ?>
                                        </td>
                                        <td style="font-family: monospace; font-size: 12px;"><?php echo $paiement['reference_paiement']; ?></td>
                                        <td>
                                            <a href="ticket_demande.php?type=facture&id=<?php echo $paiement['id']; ?>" 
                                               class="btn-small">🧾 Voir</a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                    <tr style="background: #f0f4ff; font-weight: bold;">
                                        <td><strong>Total <?php echo $annee; ?></strong></td>
                                        <td style="color: #667eea;">
                                            <strong><?php echo number_format($total_annee, 0, ',', ' '); ?> DA</strong>
                                        </td>
                                        <td colspan="3"></td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                <?php endforeach; ?>
                
                <!-- Total général -->
                <?php 
                $total_general = array_sum(array_column($paiements, 'montant'));
                ?>
                <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 15px; border-radius: 15px; text-align: center; margin-top: 10px;">
                    <strong>💰 Total général payé : <?php echo number_format($total_general, 0, ',', ' '); ?> DA</strong>
                </div>
                
            <?php endif; ?>
        </div>
        
        <!-- ========== Section justificatif (pour les étudiants uniquement) ========== -->
        <?php if($role == 'etudiant'): ?>
        <div class="card">
            <div class="card-header">
                <h2>📎 Justificatif de résidence</h2>
            </div>
            
            <form method="POST" enctype="multipart/form-data">
                <div class="form-group">
                    <label>📄 Télécharger un justificatif (PDF, JPG, PNG)</label>
                    <input type="file" name="justificatif" accept=".pdf,.jpg,.jpeg,.png">
                </div>
                
                <?php if(isset($user['justificatif']) && $user['justificatif']): ?>
                    <div class="file-info">
                        📄 Fichier actuel : 
                        <a href="uploads/<?php echo $user['justificatif']; ?>" target="_blank">
                            <?php echo $user['justificatif']; ?>
                        </a>
                    </div>
                <?php else: ?>
                    <div class="file-info">
                        ⚠️ Aucun justificatif téléchargé. Veuillez fournir un justificatif de résidence.
                    </div>
                <?php endif; ?>
                
                <button type="submit" name="upload_justificatif" class="btn" style="margin-top: 15px;">📤 Télécharger</button>
            </form>
        </div>
        <?php endif; ?>
        
        <!-- ========== Boutons de navigation ========== -->
        <div style="display: flex; gap: 15px; justify-content: center; flex-wrap: wrap;">
            <a href="dashboard.php" class="btn btn-secondary">← Retour au tableau de bord</a>
            <a href="logout.php" class="btn btn-danger">🚪 Déconnexion</a>
        </div>
    </div>
</body>
</html>




