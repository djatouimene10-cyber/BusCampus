<?php
// =====================================================
// auth.php - Fichier d'authentification et gestion des sessions
// =====================================================

session_start();
require_once '../config/database.php';

class Auth {
    private $conn;
    
    public function __construct($conn) {
        $this->conn = $conn;
    }
    
    // ============================================
    // Vérifier si l'utilisateur est connecté
    // ============================================
    public function isLoggedIn() {
        return isset($_SESSION['user_id']);
    }
    
    // ============================================
    // Vérifier le rôle de l'utilisateur
    // ============================================
    public function hasRole($role) {
        return isset($_SESSION['role']) && $_SESSION['role'] == $role;
    }
    
    // ============================================
    // Vérifier si l'utilisateur a l'un des rôles
    // ============================================
    public function hasAnyRole($roles) {
        if(!isset($_SESSION['role'])) return false;
        return in_array($_SESSION['role'], $roles);
    }
    
    // ============================================
    // Connexion de l'utilisateur
    // ============================================
    public function login($matricule, $password) {
        $sql = "SELECT * FROM utilisateurs WHERE matricule = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([$matricule]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if($user && password_verify($password, $user['mot_de_passe'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['matricule'] = $user['matricule'];
            $_SESSION['nom'] = $user['nom'];
            $_SESSION['prenom'] = $user['prenom'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['residence'] = $user['residence'];
            return true;
        }
        return false;
    }
    
    // ============================================
    // Déconnexion
    // ============================================
    public function logout() {
        session_destroy();
        return true;
    }
    
    // ============================================
    // Récupérer les informations de l'utilisateur connecté
    // ============================================
    public function getUser() {
        if(!$this->isLoggedIn()) return null;
        
        $sql = "SELECT * FROM utilisateurs WHERE id = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([$_SESSION['user_id']]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    // ============================================
    // Rediriger si non connecté
    // ============================================
    public function requireLogin() {
        if(!$this->isLoggedIn()) {
            header('Location: index.php');
            exit();
        }
    }
    
    // ============================================
    // Rediriger si rôle non autorisé
    // ============================================
    public function requireRole($role) {
        $this->requireLogin();
        if(!$this->hasRole($role)) {
            header('Location: dashboard.php');
            exit();
        }
    }
    
    // ============================================
    // Rediriger si rôle non autorisé (plusieurs rôles)
    // ============================================
    public function requireAnyRole($roles) {
        $this->requireLogin();
        if(!$this->hasAnyRole($roles)) {
            header('Location: dashboard.php');
            exit();
        }
    }
}

// =====================================================
// Création de l'instance Auth
// =====================================================
$auth = new Auth($conn);

// =====================================================
// Fonctions globales pour faciliter l'utilisation
// =====================================================

function isLoggedIn() {
    global $auth;
    return $auth->isLoggedIn();
}

function hasRole($role) {
    global $auth;
    return $auth->hasRole($role);
}

function requireLogin() {
    global $auth;
    $auth->requireLogin();
}

function requireRole($role) {
    global $auth;
    $auth->requireRole($role);
}

function getCurrentUser() {
    global $auth;
    return $auth->getUser();
}

function logout() {
    global $auth;
    return $auth->logout();
}
?>
