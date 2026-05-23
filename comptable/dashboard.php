<?php
session_start();
require_once '../config/database.php';

// ============================================
// Vérifier si l'utilisateur est connecté et est comptable
// ============================================
if(!isset($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit();
}

if($_SESSION['role'] != 'comptable' &&_SESSION['role'] !='admin') {
    header('Location: ../index.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];
$nom = $_SESSION['nom'];
$prenom = $_SESSION['prenom'];
$matricule = $_SESSION['matricule'];

// ============================================
// Récupérer les statistiques financières
// ============================================

// Montant total collecté
$sql = "SELECT SUM(montant) as total FROM paiements WHERE statut = 'paye'";
$stmt = $conn->prepare($sql);
$stmt->execute();
$total_montant = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
$total_montant = $total_montant ? $total_montant : 0;

// Nombre total de paiements effectués
$sql = "SELECT COUNT(*) as total FROM paiements WHERE statut = 'paye'";
$stmt = $conn->prepare($sql);
$stmt->execute();
$total_paiements = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Nombre de paiements en attente
$sql = "SELECT COUNT(*) as total FROM paiements WHERE statut = 'en_attente'";
$stmt = $conn->prepare($sql);
$stmt->execute();
$paiements_attente = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Nombre d'étudiants non résidents (doivent payer)
$sql = "SELECT COUNT(*) as total FROM utilisateurs WHERE role = 'etudiant' AND residence = 'non_resident'";
$stmt = $conn->prepare($sql);
$stmt->execute();
$non_residents = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Nombre d'étudiants résidents (exonérés)
$sql = "SELECT COUNT(*) as total FROM utilisateurs WHERE role = 'etudiant' AND residence = 'resident'";
$stmt = $conn->prepare($sql);
$stmt->execute();
$residents = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Nombre d'étudiants non résidents qui ont payé
$sql = "SELECT COUNT(DISTINCT p.etudiant_id) as total 
        FROM paiements p 
        JOIN utilisateurs u ON p.etudiant_id = u.id 
        WHERE u.role = 'etudiant' AND u.residence = 'non_resident' AND p.statut = 'paye'";
$stmt = $conn->prepare($sql);
$stmt->execute();
$ont_paye = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Nombre d'étudiants non résidents qui n'ont pas encore payé
$impayes = $non_residents - $ont_paye;

// ============================================
// Récupérer les derniers paiements
// ============================================
$sql = "SELECT p.*, u.nom, u.prenom, u.matricule, u.residence 
        FROM paiements p 
        JOIN utilisateurs u ON p.etudiant_id = u.id 
        ORDER BY p.date_paiement DESC LIMIT 10";
$stmt = $conn->prepare($sql);
$stmt->execute();
$derniers_paiements = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ============================================
// Récupérer les paiements par mode
// ============================================
$sql = "SELECT mode_paiement, COUNT(*) as nombre, SUM(montant) as total 
        FROM paiements WHERE statut = 'paye' 
        GROUP BY mode_paiement";
$stmt = $conn->prepare($sql);
$stmt->execute();
$paiements_par_mode = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ============================================
// Récupérer les paiements par mois
// ============================================
$sql = "SELECT DATE_FORMAT(date_paiement, '%Y-%m') as mois, COUNT(*) as nombre, SUM(montant) as total 
        FROM paiements WHERE statut = 'paye' 
        GROUP BY DATE_FORMAT(date_paiement, '%Y-%m') 
        ORDER BY mois DESC LIMIT 6";
$stmt = $conn->prepare($sql);
$stmt->execute();
$paiements_par_mois = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title>BusCampus - Comptabilité</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f0f2f5;
            min-height: 100vh;
        }

        /* ========== Navbar ========== */
        .navbar {
            background: linear-gradient(135deg, #1e7e34 0%, #28a745 100%);
            color: white;
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .logo h1 {
            font-size: 24px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .nav-links {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .nav-links a {
            color: white;
            text-decoration: none;
            padding: 8px 15px;
            border-radius: 20px;
            transition: background 0.3s;
        }

        .nav-links a:hover {
            background: rgba(255,255,255,0.2);
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .user-name {
            font-weight: bold;
        }

        .btn-logout {
            background: rgba(255,255,255,0.2);
            padding: 8px 15px;
            border-radius: 20px;
            color: white;
            text-decoration: none;
        }

        .btn-logout:hover {
            background: rgba(255,255,255,0.3);
        }

        /* ========== Container ========== */
        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 30px;
        }

        /* ========== Carte de bienvenue ========== */
        .welcome-card {
            background: linear-gradient(135deg, #1e7e34 0%, #28a745 100%);
            border-radius: 20px;
            padding: 25px;
            margin-bottom: 30px;
            color: white;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        .welcome-card h2 {
            font-size: 28px;
            margin-bottom: 10px;
        }

        .welcome-card p {
            font-size: 16px;
            opacity: 0.9;
        }

        .badge-role {
            display: inline-block;
            background: rgba(255,255,255,0.2);
            padding: 5px 15px;
            border-radius: 20px;
            margin-top: 10px;
        }

        /* ========== Grille des statistiques ========== */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            border-radius: 20px;
            padding: 20px;
            text-align: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            transition: transform 0.3s;
        }

        .stat-card:hover {
            transform: translateY(-5px);
        }

        .stat-card .icon {
            font-size: 40px;
            margin-bottom: 10px;
        }

        .stat-card .nombre {
            font-size: 32px;
            font-weight: bold;
            margin: 10px 0;
        }

        .stat-card .label {
            color: #666;
            font-size: 14px;
        }

        .stat-card.montant .nombre { color: #28a745; }
        .stat-card.paiements .nombre { color: #17a2b8; }
        .stat-card.attente .nombre { color: #ffc107; }
        .stat-card.non_residents .nombre { color: #dc3545; }
        .stat-card.residents .nombre { color: #fd7e14; }
        .stat-card.impayes .nombre { color: #dc3545; }

        /* ========== Actions rapides ========== */
        .actions-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .action-card {
            background: white;
            border-radius: 20px;
            padding: 20px;
            display: flex;
            align-items: center;
            gap: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            transition: all 0.3s;
            text-decoration: none;
            color: #333;
        }

        .action-card:hover {
            transform: translateX(5px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.15);
        }

        .action-card .icon {
            font-size: 40px;
        }

        .action-card .info h3 {
            font-size: 18px;
            margin-bottom: 5px;
        }

        .action-card .info p {
            font-size: 13px;
            color: #888;
        }

        /* ========== Section ========== */
        .section {
            background: white;
            border-radius: 20px;
            padding: 25px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f0f2f5;
        }

        .section-header h3 {
            font-size: 20px;
            color: #333;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .btn-link {
            background: #28a745;
            color: white;
            padding: 8px 20px;
            border-radius: 10px;
            text-decoration: none;
            font-size: 14px;
        }

        .btn-link:hover {
            background: #218838;
        }

        /* ========== Tableaux ========== */
        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #e1e5e9;
        }

        th {
            background: #f8f9fa;
            color: #333;
            font-weight: 600;
        }

        tr:hover {
            background: #f8f9fa;
        }

        .statut-paye {
            color: #28a745;
            font-weight: bold;
        }

        .badge-resident {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            background: #d4edda;
            color: #155724;
        }

        .badge-non_resident {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            background: #f8d7da;
            color: #721c24;
        }

        /* ========== Chartes ========== */
        .chart-container {
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
            margin-top: 20px;
        }

        .chart-card {
            flex: 1;
            min-width: 250px;
            background: #f8f9fa;
            border-radius: 15px;
            padding: 15px;
        }

        .chart-card h4 {
            margin-bottom: 15px;
            color: #333;
        }

        .bar {
            background: #28a745;
            height: 30px;
            border-radius: 8px;
            margin: 5px 0;
            color: white;
            padding: 5px 10px;
            font-size: 12px;
        }

        /* ========== Responsive ========== */
        @media (max-width: 768px) {
            .container {
                padding: 15px;
            }
            
            .navbar {
                flex-direction: column;
                gap: 15px;
                text-align: center;
            }
            
            .nav-links {
                justify-content: center;
            }
            
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            table {
                font-size: 12px;
            }
            
            th, td {
                padding: 8px;
            }
        }
    </style>
</head>
<body>
    <!-- ========== Navbar ========== -->
    <nav class="navbar">
        <div class="logo">
            <h1>💰 BusCampus | Comptabilité</h1>
        </div>
        <div class="nav-links">
            <a href="dashboard.php">🏠 Accueil</a>
            <a href="paiements.php">💳 Paiements</a>
            <a href="exonerations.php">✅ Exonérations</a>
            <a href="rapports.php">📊 Rapports</a>
            <a href="etudiants.php">👨‍🎓 Étudiants</a>
            <a href="../profil.php">👤 Mon profil</a>
        </div>
        <div class="user-info">
            <span class="user-name">💰 <?php echo $prenom . ' ' . $nom; ?></span>
            <span style="font-size: 12px; background: rgba(255,255,255,0.2); padding: 5px 10px; border-radius: 15px;"><?php echo $matricule; ?></span>
            <a href="../logout.php" class="btn-logout">🚪 Déconnexion</a>
        </div>
    </nav>

    <div class="container">
        <!-- ========== Carte de bienvenue ========== -->
        <div class="welcome-card">
            <h2>Bonjour, <?php echo $prenom . ' ' . $nom; ?> !</h2>
            <p>Bienvenue dans l'espace comptabilité de BusCampus. Gérez les paiements et les exonérations.</p>
            <span class="badge-role">💰 Agent de comptabilité - Gestion financière</span>
        </div>

        <!-- ========== Statistiques ========== -->
        <div class="stats-grid">
            <div class="stat-card montant">
                <div class="icon">💰</div>
                <div class="nombre"><?php echo number_format($total_montant, 0, ',', ' '); ?> DA</div>
                <div class="label">Montant total collecté</div>
            </div>
            <div class="stat-card paiements">
                <div class="icon">💳</div>
                <div class="nombre"><?php echo $total_paiements; ?></div>
                <div class="label">Paiements effectués</div>
            </div>
            <div class="stat-card attente">
                <div class="icon">⏳</div>
                <div class="nombre"><?php echo $paiements_attente; ?></div>
                <div class="label">Paiements en attente</div>
            </div>
            <div class="stat-card non_residents">
                <div class="icon">🚗</div>
                <div class="nombre"><?php echo $non_residents; ?></div>
                <div class="label">Non résidents</div>
            </div>
            <div class="stat-card residents">
                <div class="icon">🏠</div>
                <div class="nombre"><?php echo $residents; ?></div>
                <div class="label">Résidents (exonérés)</div>
            </div>
            <div class="stat-card impayes">
                <div class="icon">⚠️</div>
                <div class="nombre"><?php echo $impayes; ?></div>
                <div class="label">Impayés</div>
            </div>
        </div>

        <!-- ========== Actions rapides ========== -->
        <div class="actions-grid">
            <a href="paiements.php" class="action-card">
                <div class="icon">💳</div>
                <div class="info">
                    <h3>Gestion des paiements</h3>
                    <p>Consulter et enregistrer les paiements étudiants</p>
                </div>
            </a>
            <a href="exonerations.php" class="action-card">
                <div class="icon">✅</div>
                <div class="info">
                    <h3>Exonérations</h3>
                    <p>Gérer les exonérations pour étudiants résidents</p>
                </div>
            </a>
            <a href="rapports.php" class="action-card">
                <div class="icon">📊</div>
                <div class="info">
                    <h3>Rapports financiers</h3>
                    <p>Générer des rapports et statistiques détaillés</p>
                </div>
            </a>
            <a href="etudiants.php" class="action-card">
                <div class="icon">👨‍🎓</div>
                <div class="info">
                    <h3>Liste des étudiants</h3>
                    <p>Consulter la situation des étudiants</p>
                </div>
            </a>
        </div>

        <!-- ========== Derniers paiements ========== -->
        <div class="section">
            <div class="section-header">
                <h3>💳 Derniers paiements effectués</h3>
                <a href="paiements.php" class="btn-link">Voir tout →</a>
            </div>
            <div style="overflow-x: auto;">
                <table>
                    <thead>
                        <tr><th>Matricule</th><th>Étudiant</th><th>Situation</th><th>Montant</th><th>Date</th><th>Mode</th><th>Référence</th></tr>
                    </thead>
                    <tbody>
                        <?php if(count($derniers_paiements) > 0): ?>
                            <?php foreach($derniers_paiements as $p): ?>
                            <tr>
                                <td><?php echo $p['matricule']; ?></td>
                                <td><?php echo $p['prenom'] . ' ' . $p['nom']; ?></td>
                                <td>
                                    <span class="badge-<?php echo $p['residence']; ?>">
                                        <?php echo $p['residence'] == 'resident' ? '🏠 Résident' : '🚗 Non résident'; ?>
                                    </span>
                                </td>
                                <td><?php echo number_format($p['montant'], 0, ',', ' '); ?> DA</td>
                                <td><?php echo date('d/m/Y', strtotime($p['date_paiement'])); ?></td>
                                <td><?php echo $p['mode_paiement']; ?></td>
                                <td><?php echo $p['reference_paiement']; ?></td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="7" style="text-align: center;">Aucun paiement enregistré</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- ========== Statistiques par mode de paiement ========== -->
        <div class="section">
            <div class="section-header">
                <h3>📊 Répartition des paiements par mode</h3>
            </div>
            <div class="chart-container">
                <?php foreach($paiements_par_mode as $mode): ?>
                    <?php 
                        $pourcentage = ($total_paiements > 0) ? round(($mode['nombre'] / $total_paiements) * 100) : 0;
                    ?>
                    <div class="chart-card">
                        <h4>
                            <?php 
                                if($mode['mode_paiement'] == 'carte_bancaire') echo '💳 Carte bancaire';
                                elseif($mode['mode_paiement'] == 'ccp') echo '📧 CCP';
                                elseif($mode['mode_paiement'] == 'edahabia') echo '💳 Edahabia';
                                else echo $mode['mode_paiement'];
                            ?>
                        </h4>
                        <div class="bar" style="width: <?php echo $pourcentage; ?>%; background: #28a745;">
                            <?php echo $mode['nombre']; ?> paiements (<?php echo $pourcentage; ?>%)
                        </div>
                        <div style="margin-top: 10px; font-weight: bold;">
                            Total: <?php echo number_format($mode['total'], 0, ',', ' '); ?> DA
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- ========== Évolution des paiements ========== -->
        <?php if(count($paiements_par_mois) > 0): ?>
        <div class="section">
            <div class="section-header">
                <h3>📈 Évolution des paiements</h3>
            </div>
            <div style="display: flex; flex-direction: column; gap: 10px;">
                <?php foreach($paiements_par_mois as $mois): ?>
                    <?php 
                        $max_paiements = max(array_column($paiements_par_mois, 'nombre'));
                        $largeur = ($max_paiements > 0) ? round(($mois['nombre'] / $max_paiements) * 100) : 0;
                    ?>
                    <div style="display: flex; align-items: center; gap: 15px; flex-wrap: wrap;">
                        <div style="width: 80px; font-weight: bold;"><?php echo $mois['mois']; ?></div>
                        <div style="flex: 1; background: #e9ecef; border-radius: 10px; overflow: hidden;">
                            <div style="background: #28a745; width: <?php echo $largeur; ?>%; padding: 8px; color: white; border-radius: 10px;">
                                <?php echo $mois['nombre']; ?> paiements
                            </div>
                        </div>
                        <div style="width: 100px; color: #28a745; font-weight: bold;">
                            <?php echo number_format($mois['total'], 0, ',', ' '); ?> DA
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</body>
</html>
