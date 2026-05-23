<?php
session_start();
require_once 'config/database.php';

if(!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

$user_id = $_SESSION['user_id'];

// جلب معلومات الطالب
$sql = "SELECT * FROM utilisateurs WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// توليد رمز الحافلة إذا لم يكن موجوداً
if(empty($user['code_bus'])) {
    $code_bus = 'BUS' . str_pad($user['id'], 6, '0', STR_PAD_LEFT);
    $sql_update = "UPDATE utilisateurs SET code_bus = ? WHERE id = ?";
    $stmt_update = $conn->prepare($sql_update);
    $stmt_update->execute([$code_bus, $user_id]);
    $user['code_bus'] = $code_bus;
}

// التحقق من الدفع للسنة الحالية
$annee_courante = date('Y');
$sql_paiement = "SELECT * FROM paiements WHERE etudiant_id = ? AND statut = 'paye' AND YEAR(date_paiement) = ?";
$stmt_paiement = $conn->prepare($sql_paiement);
$stmt_paiement->execute([$user_id, $annee_courante]);
$a_paye = $stmt_paiement->rowCount() > 0;

// معالجة رفع الصورة
$message = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['photo'])) {
    $allowed = ['jpg', 'jpeg', 'png', 'gif'];
    $filename = $_FILES['photo']['name'];
    $fileext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    
    if(in_array($fileext, $allowed)) {
        $new_filename = 'photo_' . $user['matricule'] . '_' . time() . '.' . $fileext;
        $upload_path = 'uploads/photos/' . $new_filename;
        
        if(!is_dir('uploads/photos')) {
            mkdir('uploads/photos', 0777, true);
        }
        
        if(move_uploaded_file($_FILES['photo']['tmp_name'], $upload_path)) {
            $sql_update = "UPDATE utilisateurs SET photo = ? WHERE id = ?";
            $stmt_update = $conn->prepare($sql_update);
            if($stmt_update->execute([$new_filename, $user_id])) {
                $message = "✅ Photo téléchargée avec succès !";
                $user['photo'] = $new_filename;
            } else {
                $message = "❌ Erreur lors de l'enregistrement.";
            }
        } else {
            $message = "❌ Erreur lors du téléchargement.";
        }
    } else {
        $message = "❌ Format non autorisé. Utilisez JPG, JPEG, PNG ou GIF.";
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BusCampus - Carte étudiante</title>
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
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }

        /* ========== بطاقة الطالب ========== */
        .carte {
            max-width: 750px;
            width: 100%;
            background: white;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            transition: transform 0.3s;
        }

        .carte:hover {
            transform: translateY(-5px);
        }

        /* ========== ترويسة الجمهورية ========== */
        .entete {
            background: linear-gradient(135deg, #006633 0%, #004d26 100%);
            color: white;
            padding: 20px;
            text-align: center;
            border-bottom: 3px solid #ffd700;
        }

        .entete h2 {
            font-size: 18px;
            margin-bottom: 5px;
        }

        .entete h3 {
            font-size: 16px;
            font-weight: normal;
        }

        .entete .universite {
            font-size: 14px;
            margin-top: 5px;
            opacity: 0.9;
        }

        /* ========== corps de la carte ========== */
        .corps {
            padding: 25px;
            display: flex;
            gap: 25px;
            flex-wrap: wrap;
        }

        /* ========== section photo ========== */
        .photo-section {
            text-align: center;
            flex: 1;
            min-width: 150px;
        }

        .photo-cadre {
            width: 150px;
            height: 180px;
            background: #f0f2f5;
            border: 3px solid #006633;
            border-radius: 10px;
            margin: 0 auto;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .photo-cadre img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .photo-cadre .no-photo {
            text-align: center;
            color: #888;
            font-size: 12px;
        }

        .btn-photo {
            margin-top: 10px;
            padding: 6px 12px;
            background: #667eea;
            color: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 12px;
        }

        .btn-photo:hover {
            background: #5a67d8;
        }

        /* ========== section informations ========== */
        .info-section {
            flex: 2;
            min-width: 250px;
        }

        .info-row {
            display: flex;
            margin-bottom: 12px;
            padding-bottom: 8px;
            border-bottom: 1px solid #e1e5e9;
        }

        .info-label {
            width: 140px;
            font-weight: bold;
            color: #006633;
        }

        .info-value {
            flex: 1;
            color: #333;
            text-transform: uppercase;
        }

        /* ========== code barre et QR ========== */
        .code-section {
            background: #f8f9fa;
            padding: 15px;
            text-align: center;
            border-top: 2px dashed #ddd;
            border-bottom: 2px dashed #ddd;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
        }

        .code-barre {
            background: white;
            padding: 10px;
            border-radius: 10px;
            flex: 2;
            text-align: center;
        }

        .code-barre .code {
            font-family: monospace;
            font-size: 22px;
            letter-spacing: 3px;
            font-weight: bold;
            color: #333;
        }

        .qr-code {
            flex: 1;
            text-align: center;
        }

        /* ========== pied de carte ========== */
        .pied {
            background: #f0f2f5;
            padding: 12px;
            text-align: center;
            font-size: 11px;
            color: #666;
        }

        .statut-paye {
            background: #dcfce7;
            color: #16a34a;
            padding: 5px 10px;
            border-radius: 20px;
            display: inline-block;
            font-size: 12px;
            margin-top: 5px;
        }

        .statut-impaye {
            background: #fee2e2;
            color: #dc2626;
            padding: 5px 10px;
            border-radius: 20px;
            display: inline-block;
            font-size: 12px;
            margin-top: 5px;
        }

        .btn {
            display: inline-block;
            padding: 10px 20px;
            background: #667eea;
            color: white;
            text-decoration: none;
            border-radius: 10px;
            margin: 10px;
            border: none;
            cursor: pointer;
        }

        .btn-print {
            background: #6c757d;
        }

        .btn-retour {
            background: #28a745;
        }

        .actions {
            text-align: center;
            padding: 15px;
            border-top: 1px solid #e1e5e9;
        }

        .message {
            padding: 10px;
            border-radius: 10px;
            margin: 15px;
            text-align: center;
        }

        .message-success {
            background: #dcfce7;
            color: #16a34a;
        }

        .message-error {
            background: #fee2e2;
            color: #dc2626;
        }

        @media print {
            body {
                background: white;
                padding: 0;
            }
            .actions, .btn-photo, .message, .no-print {
                display: none;
            }
            .carte {
                box-shadow: none;
            }
            .entete {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }

        @media (max-width: 600px) {
            .corps {
                flex-direction: column;
                text-align: center;
            }
            .info-row {
                flex-direction: column;
            }
            .info-label {
                width: 100%;
                margin-bottom: 5px;
            }
            .code-section {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <div class="carte" id="carte">
        <!-- ========== ترويسة الجمهورية ========== -->
        <div class="entete">
            <h2>الجمهورية الجزائرية الديمقراطية الشعبية</h2>
            <h3>وزارة التعليم العالي و البحث العلمي</h3>
            <div class="universite">🏛️ جامعة وهران 1 - أحمد بن بلة</div>
        </div>

        <!-- ========== corps de la carte ========== -->
        <div class="corps">
            <!-- قسم الصورة -->
            <div class="photo-section">
                <div class="photo-cadre">
                    <?php if(isset($user['photo']) && $user['photo']): ?>
                        <img src="uploads/photos/<?php echo $user['photo']; ?>" alt="Photo étudiant">
                    <?php else: ?>
                        <div class="no-photo">
                            <div style="font-size: 40px; margin-top: 40px;">📷</div>
                            <div>Aucune photo</div>
                        </div>
                    <?php endif; ?>
                </div>
                <form method="POST" enctype="multipart/form-data" class="no-print">
                    <input type="file" name="photo" accept="image/jpeg,image/png,image/gif" style="display: none;" id="photoInput">
                    <button type="button" class="btn-photo" onclick="document.getElementById('photoInput').click()">📸 Changer la photo</button>
                    <button type="submit" class="btn-photo" style="background: #28a745;">✅ Valider</button>
                </form>
                <?php if($message): ?>
                    <div class="message message-<?php echo strpos($message, '✅') !== false ? 'success' : 'error'; ?> no-print" style="margin-top: 10px; font-size: 11px;">
                        <?php echo $message; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- قسم المعلومات -->
            <div class="info-section">
                <div class="info-row">
                    <div class="info-label">📌 اللقب و الاسم</div>
                    <div class="info-value"><?php echo strtoupper($user['nom']) . ' ' . ucfirst($user['prenom']); ?></div>
                </div>
                <div class="info-row">
                    <div class="info-label">🎓 المستوى</div>
                    <div class="info-value">Master 2</div>
                </div>
                <div class="info-row">
                    <div class="info-label">📅 تاريخ الميلاد</div>
                    <div class="info-value"><?php echo isset($user['date_naissance']) ? $user['date_naissance'] : '2004/07/09'; ?></div>
                </div>
                <div class="info-row">
                    <div class="info-label">📚 الميدان</div>
                    <div class="info-value">Mathématiques & Informatique</div>
                </div>
                <div class="info-row">
                    <div class="info-label">💻 الفئة</div>
                    <div class="info-value">Informatique</div>
                </div>
                <div class="info-row">
                    <div class="info-label">📌 Matricule</div>
                    <div class="info-value"><?php echo $user['matricule']; ?></div>
                </div>
                <div class="info-row">
                    <div class="info-label">🚌 Code bus</div>
                    <div class="info-value" style="font-family: monospace; font-size: 18px; letter-spacing: 2px;"><?php echo $user['code_bus']; ?></div>
                </div>
                <div class="info-row">
                    <div class="info-label">🏠 Situation</div>
                    <div class="info-value">
                        <?php echo $user['residence'] == 'resident' ? '🏠 Résident (exonéré)' : '🚗 Non résident'; ?>
                        <?php if($a_paye): ?>
                            <span class="statut-paye">✅ Payé <?php echo $annee_courante; ?></span>
                        <?php else: ?>
                            <?php if($user['residence'] == 'non_resident'): ?>
                                <span class="statut-impaye">⚠️ Impayé</span>
                            <?php else: ?>
                                <span class="statut-paye">✅ Exonéré</span>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- ========== code barre et QR ========== -->
        <div class="code-section">
            <div class="code-barre">
                <div class="code"><?php echo $user['matricule']; ?></div>
                <div style="font-size: 10px; color: #888;">Numéro d'inscription</div>
            </div>
            <div class="qr-code">
                <svg width="60" height="60" viewBox="0 0 100 100">
                    <rect width="100" height="100" fill="#006633" rx="10"/>
                    <text x="50" y="55" text-anchor="middle" fill="white" font-size="12" font-weight="bold">BUS</text>
                    <text x="50" y="70" text-anchor="middle" fill="white" font-size="8">CAMPUS</text>
                </svg>
            </div>
        </div>

        <!-- ========== pied ========== -->
        <div class="pied">
            Cette carte est valable pour le transport universitaire - Année <?php echo $annee_courante; ?>
            <br>Présentez-la au conducteur du bus
        </div>
    </div>

    <!-- ========== actions ========== -->
    <div class="actions no-print">
        <button onclick="window.print()" class="btn btn-print">🖨️ Imprimer la carte</button>
        <a href="dashboard.php" class="btn btn-retour">← Retour au tableau de bord</a>
    </div>

    <script>
        document.getElementById('photoInput')?.addEventListener('change', function(e) {
            if(e.target.files.length > 0) {
                // Afficher un aperçu avant validation
                const reader = new FileReader();
                reader.onload = function(event) {
                    const img = document.querySelector('.photo-cadre img');
                    if(img) {
                        img.src = event.target.result;
                    } else {
                        const cadre = document.querySelector('.photo-cadre');
                        cadre.innerHTML = `<img src="${event.target.result}" alt="Photo étudiant">`;
                    }
                };
                reader.readAsDataURL(e.target.files[0]);
            }
        });
    </script>
</body>
</html>