<?php
session_start();
// Si l'utilisateur est déjà connecté, rediriger
if(isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit();
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title>BusCampus - Connexion</title>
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

        .container {
            max-width: 400px;
            width: 100%;
            background: white;
            border-radius: 25px;
            padding: 35px 25px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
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

        .logo {
            text-align: center;
            margin-bottom: 20px;
        }

        .logo h1 {
            font-size: 32px;
            color: #667eea;
            margin-bottom: 5px;
        }

        .logo p {
            color: #888;
            font-size: 14px;
        }

        h2 {
            text-align: center;
            color: #333;
            margin-bottom: 25px;
            font-size: 22px;
            font-weight: 500;
        }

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

        input {
            width: 100%;
            padding: 14px 15px;
            border: 2px solid #e1e5e9;
            border-radius: 12px;
            font-size: 16px;
            transition: all 0.3s;
            background: #f8f9fa;
        }

        input:focus {
            outline: none;
            border-color: #667eea;
            background: white;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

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
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(102, 126, 234, 0.4);
        }

        .btn:active {
            transform: translateY(0);
        }

        .alert {
            padding: 12px 15px;
            border-radius: 12px;
            margin-bottom: 20px;
            font-size: 14px;
            text-align: center;
        }

        .alert-danger {
            background: #fee2e2;
            color: #dc2626;
            border: 1px solid #fecaca;
        }

        .alert-success {
            background: #dcfce7;
            color: #16a34a;
            border: 1px solid #bbf7d0;
        }

        .links {
            text-align: center;
            margin-top: 25px;
        }

        .links a {
            color: #667eea;
            text-decoration: none;
            font-size: 14px;
            margin: 0 10px;
        }

        .links a:hover {
            text-decoration: underline;
        }

        .separator {
            text-align: center;
            margin: 20px 0;
            color: #aaa;
            font-size: 14px;
            position: relative;
        }

        .separator::before,
        .separator::after {
            content: "";
            position: absolute;
            top: 50%;
            width: 35%;
            height: 1px;
            background: #e1e5e9;
        }

        .separator::before {
            left: 0;
        }

        .separator::after {
            right: 0;
        }

        .info-card {
            background: #f0f4ff;
            padding: 15px;
            border-radius: 12px;
            margin-top: 20px;
        }

        .info-card p {
            font-size: 12px;
            color: #555;
            margin: 5px 0;
        }

        .info-card .demo {
            color: #667eea;
            font-weight: bold;
        }

        .info-card .matricule {
            font-family: monospace;
            background: #e0e7ff;
            padding: 2px 5px;
            border-radius: 5px;
        }

        @media (max-width: 480px) {
            .container {
                padding: 25px 20px;
            }
            
            .logo h1 {
                font-size: 28px;
            }
            
            input {
                padding: 12px 15px;
            }
            
            .btn {
                padding: 12px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="logo">
            <h1>🚌 BusCampus</h1>
            <p>Gestion du transport universitaire</p>
        </div>
        
        <h2>🔐 Connexion</h2>
        
        <?php if(isset($_GET['error'])): ?>
            <div class="alert alert-danger">
                ⚠️ Matricule ou mot de passe incorrect. Veuillez réessayer.
            </div>
        <?php endif; ?>
        
        <?php if(isset($_GET['inscrit'])): ?>
            <div class="alert alert-success">
                ✅ Inscription réussie ! Connectez-vous avec vos identifiants.
            </div>
        <?php endif; ?>
        
        <form action="login.php" method="POST">
            <div class="form-group">
                <label>📌 Matricule universitaire</label>
                <input type="text" name="matricule" placeholder="Ex: 20231238" required autofocus>
            </div>
            
            <div class="form-group">
                <label>🔒 Mot de passe</label>
                <input type="password" name="password" placeholder="Entrez votre mot de passe" required>
            </div>
            
            <button type="submit" class="btn">Se connecter</button>
        </form>
        
        <div class="separator">ou</div>
        
        <div class="links">
            <a href="register.php">📝 Créer un compte</a>
            <a href="#">❓ Mot de passe oublié ?</a>
        </div>
        
        <div class="info-card">
            <p>📌 <span class="demo">Comptes de démonstration :</span></p>
            <p>🎓 <strong>Étudiante</strong> : <span class="matricule">20231238</span> | mot de passe = <span class="matricule">test123</span></p>
            <p>🎓 <strong>Étudiant résident</strong> : <span class="matricule">20231235</span> | mot de passe = <span class="matricule">test123</span></p>
            <p>👨‍💼 <strong>Modérateur</strong> : <span class="matricule">771111001</span> | mot de passe = <span class="matricule">admin123</span></p>
            <p>💰 <strong>Agent comptabilité</strong> : <span class="matricule">772222002</span> | mot de passe = <span class="matricule">compta123</span></p>
        </div>
    </div>
</body>
</html>
