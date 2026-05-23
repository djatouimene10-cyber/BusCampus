<?php
session_start();
require_once 'config/database.php';
require_once 'config/functions.php';

// ============================================
// IDENTIFIANTS INTÉGRÉS DANS LE CODE (Hardcoded)
// ============================================

// Liste des utilisateurs (matricule => [mot_de_passe, nom, prenom, role, residence])
$utilisateurs = [
    '20231238' => [
        'id' => 1,
        'password' => 'test123',
        'nom' => 'Djatou',
        'prenom' => 'Imene',
        'role' => 'etudiant',
        'residence' => 'non_resident'
    ],
    '20231235' => [
        'id' => 2,
        'password' => 'test123',
        'nom' => 'Djatou',
        'prenom' => 'Kawther',
        'role' => 'etudiant',
        'residence' => 'resident'
    ],
    '20231236' => [
        'id' => 3,
        'password' => 'test123',
        'nom' => 'Djatou',
        'prenom' => 'Driss',
        'role' => 'etudiant',
        'residence' => 'non_resident'
    ],
    '771111001' => [
        'id' => 4,
        'password' => 'admin123',
        'nom' => 'Admin',
        'prenom' => 'Système',
        'role' => 'moderateur',
        'residence' => 'resident'
    ],
    '772222002' => [
        'id' => 5,
        'password' => 'compta123',
        'nom' => 'Compta',
        'prenom' => 'Agent',
        'role' => 'comptable',
        'residence' => 'resident'
    ]
];

// ============================================
// Traitement du formulaire de connexion
// ============================================
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $matricule = trim($_POST['matricule']);
    $password = $_POST['password'];
    $ip_address = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    
    // Vérifier si le matricule existe
    if (isset($utilisateurs[$matricule])) {
        $user = $utilisateurs[$matricule];
        
        // Vérifier le mot de passe
        if ($password == $user['password']) {
            // Stocker les informations en session
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['matricule'] = $matricule;
            $_SESSION['nom'] = $user['nom'];
            $_SESSION['prenom'] = $user['prenom'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['residence'] = $user['residence'];
            
            // ============================================
            // ✅ إضافة سجل في logs_activite (بعد نجاح تسجيل الدخول)
            // ============================================
            addLog($conn, $user['id'], "Connexion à la plateforme", 
                   "Utilisateur connecté avec succès - Rôle: " . $user['role']);
            
            // ============================================
            // ✅ إرسال إشعار للمستخدم
            // ============================================
            sendNotification($conn, $user['id'], "🔐 Connexion réussie", 
                             "Bienvenue sur BusCampus, " . $user['prenom'] . " " . $user['nom'] . " !", 
                             "success");
            
            // ============================================
            // Redirection selon le rôle
            // ============================================
            if($user['role'] == 'etudiant') {
                header('Location: dashboard.php');
            } elseif($user['role'] == 'moderateur' || $user['role'] == 'admin') {
                header('Location: admin/dashboard.php');
            } elseif($user['role'] == 'comptable') {
                header('Location: comptable/dashboard.php');
            } else {
                header('Location: dashboard.php');
            }
            exit();
            
        } else {
            // Mot de passe incorrect
            addLog($conn, null, "Tentative de connexion échouée", 
                   "Matricule: $matricule - Mot de passe incorrect - IP: $ip_address");
            header('Location: index.php?error=1');
            exit();
        }
    } else {
        // Matricule inexistant
        addLog($conn, null, "Tentative de connexion échouée", 
               "Matricule: $matricule - Utilisateur non trouvé - IP: $ip_address");
        header('Location: index.php?error=1');
        exit();
    }
    
} else {
    // Accès direct sans POST
    header('Location: index.php');
    exit();
}
?>
