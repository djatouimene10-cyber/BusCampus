<?php
session_start();
require_once '../config/database.php';

// ============================================
// Vérifier si l'utilisateur est connecté et est modérateur ou admin
// ============================================
if(!isset($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit();
}

//if($_SESSION['role'] != 'moderateur' && $_SESSION['role'] != 'admin') {
  //  header('Location: ../dashboard.php');
    //exit();
//}

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];
$nom = $_SESSION['nom'];
$prenom = $_SESSION['prenom'];

// ============================================
// Récupérer les statistiques principales
// ============================================

// Nombre total de demandes
$sql = "SELECT COUNT(*) as total FROM demandes";
$stmt = $conn->prepare($sql);
$stmt->execute();
$total_demandes = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Demandes en attente
$sql = "SELECT COUNT(*) as attente FROM demandes WHERE statut = 'en_attente'";
$stmt = $conn->prepare($sql);
$stmt->execute();
$demandes_attente = $stmt->fetch(PDO::FETCH_ASSOC)['attente'];

// Demandes acceptées
$sql = "SELECT COUNT(*) as acceptee FROM demandes WHERE statut = 'acceptee'";
$stmt = $conn->prepare($sql);
$stmt->execute();
$demandes_acceptees = $stmt->fetch(PDO::FETCH_ASSOC)['acceptee'];

// Demandes refusées
$sql = "SELECT COUNT(*) as refusee FROM demandes WHERE statut = 'refusee'";
$stmt = $conn->prepare($sql);
$stmt->execute();
$demandes_refusees = $stmt->fetch(PDO::FETCH_ASSOC)['refusee'];

// Nombre total d'étudiants
$sql = "SELECT COUNT(*) as total FROM utilisateurs WHERE role = 'etudiant'";
$stmt = $conn->prepare($sql);
$stmt->execute();
$total_etudiants = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Nombre de lignes actives
$sql = "SELECT COUNT(*) as total FROM lignes_bus WHERE statut = 'active'";
$stmt = $conn->prepare($sql);
$stmt->execute();
$total_lignes = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Nombre total de lignes
$sql = "SELECT COUNT(*) as total FROM lignes_bus";
$stmt = $conn->prepare($sql);
$stmt->execute();
$total_lignes_all = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// ============================================
// إحصائيات المحاسبة (للمشرف والموديراتور)
// ============================================

// Montant total collecté
$sql = "SELECT SUM(montant) as total FROM paiements WHERE statut = 'paye'";
$stmt = $conn->prepare($sql);
$stmt->execute();
$total_montant = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
$total_montant = $total_montant ? $total_montant : 0;

// Nombre de paiements
$sql = "SELECT COUNT(*) as total FROM paiements WHERE statut = 'paye'";
$stmt = $conn->prepare($sql);
$stmt->execute();
$total_paiements = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Nombre d'étudiants non résidents
$sql = "SELECT COUNT(*) as total FROM utilisateurs WHERE role = 'etudiant' AND residence = 'non_resident'";
$stmt = $conn->prepare($sql);
$stmt->execute();
$non_residents = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Nombre d'étudiants résidents
$sql = "SELECT COUNT(*) as total FROM utilisateurs WHERE role = 'etudiant' AND residence = 'resident'";
$stmt = $conn->prepare($sql);
$stmt->execute();
$residents = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// ============================================
// Récupérer les dernières demandes
// ============================================
$sql = "SELECT d.*, u.nom, u.prenom, u.matricule, l.nom_ligne 
        FROM demandes d 
        JOIN utilisateurs u ON d.etudiant_id = u.id 
        JOIN lignes_bus l ON d.ligne_id = l.id 
        ORDER BY d.date_demande DESC LIMIT 10";
$stmt = $conn->prepare($sql);
$stmt->execute();
$dernieres_demandes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ============================================
// Récupérer les dernières annonces
// ============================================
$sql = "SELECT a.*, u.nom, u.prenom 
        FROM annonces a 
        JOIN utilisateurs u ON a.moderateur_id = u.id 
        ORDER BY a.date_publication DESC LIMIT 5";
$stmt = $conn->prepare($sql);
$stmt->execute();
$dernieres_annonces = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title>BusCampus - Administration</title>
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
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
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

        /* ========== Cartes de bienvenue ========== */
        .welcome-card {
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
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
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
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

        .stat-card.total .nombre { color: #667eea; }
        .stat-card.attente .nombre { color: #ed8936; }
        .stat-card.acceptee .nombre { color: #48bb78; }
        .stat-card.refusee .nombre { color: #dc2626; }
        .stat-card.etudiants .nombre { color: #9b59b6; }
        .stat-card.lignes .nombre { color: #3498db; }
        .stat-card.montant .nombre { color: #28a745; }
        .stat-card.paiements .nombre { color: #17a2b8; }

        /* ========== Actions rapides ========== */
        .actions-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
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
            font-size: 16px;
            margin-bottom: 5px;
        }

        .action-card .info p {
            font-size: 12px;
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
            background: #667eea;
            color: white;
            padding: 8px 20px;
            border-radius: 10px;
            text-decoration: none;
            font-size: 14px;
        }

        .btn-link:hover {
            background: #5a67d8;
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

        .statut-en_attente { color: #ed8936; font-weight: bold; }
        .statut-acceptee { color: #48bb78; font-weight: bold; }
        .statut-refusee { color: #dc2626; font-weight: bold; }

        .btn-small {
            display: inline-block;
            padding: 5px 12px;
            background: #667eea;
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-size: 12px;
        }

        /* ========== Responsive ========== */
        @media (max-width: 768px) {
            .container { padding: 15px; }
            .navbar { flex-direction: column; gap: 15px; text-align: center; }
            .nav-links { justify-content: center; }
            .stats-grid { grid-template-columns: repeat(2, 1fr); }
            table { font-size: 12px; }
            th, td { padding: 8px; }
        }
    </style>
</head>
<body>
    <!-- ========== Navbar ========== -->
    <nav class="navbar">
        <div class="logo">
            <h1>🚌 BusCampus | Administration</h1>
        </div>
        <div class="nav-links">
            <a href="dashboard.php">🏠 Accueil</a>
            <a href="gestion_lignes.php">🚌 Lignes</a>
            <a href="gestion_demandes.php">📋 Demandes</a>
            <a href="gestion_etudiants.php">👨‍🎓 Étudiants</a>
            <a href="gestion_annonces.php">📢 Annonces</a>
            <a href="gestion_reclamations.php">📝 Réclamations</a>
            <a href="../profil.php">👤 Mon profil</a>
        </div>
        <div class="user-info">
            <span class="user-name"><?php echo $role == 'admin' ? '👑' : '👨‍💼'; ?> <?php echo $prenom . ' ' . $nom; ?></span>
            <a href="../logout.php" class="btn-logout">🚪 Déconnexion</a>
        </div>
    </nav>

    <div class="container">
        <!-- ========== Carte de bienvenue ========== -->
        <div class="welcome-card">
            <h2>Bonjour, <?php echo $prenom . ' ' . $nom; ?> !</h2>
            <p>Bienvenue dans l'espace d'administration de BusCampus. Gérez l'ensemble du système de transport universitaire.</p>
            <span class="badge-role"><?php echo $role == 'admin' ? '👑 Administrateur' : '👨‍💼 Modérateur'; ?> - Accès complet</span>
        </div>

        <!-- ========== Statistiques principales ========== -->
        <div class="stats-grid">
            <div class="stat-card total"><div class="icon">📋</div><div class="nombre"><?php echo $total_demandes; ?></div><div class="label">Total demandes</div></div>
            <div class="stat-card attente"><div class="icon">⏳</div><div class="nombre"><?php echo $demandes_attente; ?></div><div class="label">En attente</div></div>
            <div class="stat-card acceptee"><div class="icon">✅</div><div class="nombre"><?php echo $demandes_acceptees; ?></div><div class="label">Acceptées</div></div>
            <div class="stat-card refusee"><div class="icon">❌</div><div class="nombre"><?php echo $demandes_refusees; ?></div><div class="label">Refusées</div></div>
            <div class="stat-card etudiants"><div class="icon">👨‍🎓</div><div class="nombre"><?php echo $total_etudiants; ?></div><div class="label">Étudiants</div></div>
            <div class="stat-card lignes"><div class="icon">🚌</div><div class="nombre"><?php echo $total_lignes; ?>/<?php echo $total_lignes_all; ?></div><div class="label">Lignes actives</div></div>
        </div>

        <!-- ========== Statistiques financières (pour Admin ET Modérateur) ========== -->
        <div class="stats-grid">
            <div class="stat-card montant"><div class="icon">💰</div><div class="nombre"><?php echo number_format($total_montant, 0, ',', ' '); ?> DA</div><div class="label">Montant collecté</div></div>
            <div class="stat-card paiements"><div class="icon">💳</div><div class="nombre"><?php echo $total_paiements; ?></div><div class="label">Paiements effectués</div></div>
            <div class="stat-card"><div class="icon">🚗</div><div class="nombre"><?php echo $non_residents; ?></div><div class="label">Non résidents</div></div>
            <div class="stat-card"><div class="icon">🏠</div><div class="nombre"><?php echo $residents; ?></div><div class="label">Résidents (exonérés)</div></div>
        </div>

        <!-- ========== Actions rapides ========== -->
        <div class="actions-grid">
            <a href="gestion_lignes.php" class="action-card"><div class="icon">🚌</div><div class="info"><h3>Gestion des lignes</h3><p>Créer, modifier ou supprimer des lignes de bus</p></div></a>
            <a href="gestion_demandes.php" class="action-card"><div class="icon">📋</div><div class="info"><h3>Demandes d'inscription</h3><p>Consulter et valider les demandes des étudiants</p></div></a>
            <a href="gestion_etudiants.php" class="action-card"><div class="icon">👨‍🎓</div><div class="info"><h3>Comptes étudiants</h3><p>Gérer les comptes et les accès étudiants</p></div></a>
            <a href="gestion_annonces.php" class="action-card"><div class="icon">📢</div><div class="info"><h3>Annonces</h3><p>Diffuser des actualités et notifications</p></div></a>
            <a href="gestion_reclamations.php" class="action-card"><div class="icon">📝</div><div class="info"><h3>Réclamations</h3><p>Consulter et répondre aux réclamations</p></div></a>
        </div>

        <!-- ========== SECTION AGENT DE COMPTABILITÉ (pour Admin ET Modérateur) ========== -->
        <div class="section">
            <div class="section-header">
                <h3>💰 Espace Agent de comptabilité</h3>
                <a href="../comptable/dashboard.php" class="btn-link">Accéder à l'espace complet →</a>
            </div>
            <div class="actions-grid">
                <a href="../comptable/paiements.php" class="action-card">
                    <div class="icon">💳</div>
                    <div class="info">
                        <h3>Gestion des paiements</h3>
                        <p>Consulter et valider les paiements étudiants</p>
                    </div>
                </a>
                <a href="../comptable/exonerations.php" class="action-card">
                    <div class="icon">✅</div>
                    <div class="info">
                        <h3>Exonérations</h3>
                        <p>Gérer les exonérations pour résidents</p>
                    </div>
                </a>
                <a href="../comptable/rapports.php" class="action-card">
                    <div class="icon">📊</div>
                    <div class="info">
                        <h3>Rapports financiers</h3>
                        <p>Générer des rapports et statistiques</p>
                    </div>
                </a>
                <a href="../comptable/etudiants.php" class="action-card">
                    <div class="icon">👨‍🎓</div>
                    <div class="info">
                        <h3>Liste des étudiants</h3>
                        <p>Consulter la situation des étudiants</p>
                    </div>
                </a>
                <a href="envoyer_notification.php" class="action-card">
    <div class="icon">📢</div>
    <div class="info">
        <h3>Envoyer une notification</h3>
        <p>Diffuser des notifications aux étudiants</p>
    </div>
</a>
            </div>
        </div>

        <!-- ========== Dernières demandes ========== -->
        <div class="section">
            <div class="section-header">
                <h3>📋 Dernières demandes d'inscription</h3>
                <a href="gestion_demandes.php" class="btn-link">Voir tout →</a>
            </div>
            <div style="overflow-x: auto;">
                <table>
                    <thead>
                        <tr><th>Matricule</th><th>Étudiant</th><th>Ligne</th><th>Date</th><th>Statut</th><th>Action</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach($dernieres_demandes as $demande): ?>
                        <tr>
                            <td><?php echo $demande['matricule']; ?></td>
                            <td><?php echo $demande['prenom'] . ' ' . $demande['nom']; ?></td>
                            <td><?php echo htmlspecialchars($demande['nom_ligne']); ?></td>
                            <td><?php echo date('d/m/Y', strtotime($demande['date_demande'])); ?></td>
                            <td class="statut-<?php echo $demande['statut']; ?>"><?php echo $demande['statut']; ?></td>
                            <td><a href="gestion_demandes.php" class="btn-small">Traiter</a></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- ========== Dernières annonces ========== -->
        <div class="section">
            <div class="section-header">
                <h3>📢 Dernières annonces publiées</h3>
                <a href="gestion_annonces.php" class="btn-link">Voir tout →</a>
            </div>
            <?php foreach($dernieres_annonces as $annonce): ?>
                <div style="padding: 15px; border-bottom: 1px solid #e1e5e9;">
                    <div style="font-weight: bold; margin-bottom: 5px;">📢 <?php echo htmlspecialchars($annonce['titre']); ?></div>
                    <div style="font-size: 12px; color: #888; margin-bottom: 8px;">Publié par <?php echo $annonce['prenom'] . ' ' . $annonce['nom']; ?> | le <?php echo date('d/m/Y H:i', strtotime($annonce['date_publication'])); ?></div>
                    <div style="color: #555;"><?php echo htmlspecialchars(substr($annonce['contenu'], 0, 150)); ?>...</div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</body>
</html>
