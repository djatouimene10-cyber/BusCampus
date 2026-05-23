<?php
session_start();
require_once 'config/database.php';

if(!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>BusCampus - Carte interactive des lignes</title>
    
    <!-- Leaflet CSS + JS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    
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

        .navbar {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
        }

        .logo h1 {
            font-size: 24px;
        }

        .nav-links {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
        }

        .nav-links a {
            color: white;
            text-decoration: none;
            padding: 8px 15px;
            border-radius: 20px;
        }

        .nav-links a:hover {
            background: rgba(255,255,255,0.2);
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .btn-logout {
            background: rgba(255,255,255,0.2);
            padding: 8px 15px;
            border-radius: 20px;
            color: white;
            text-decoration: none;
        }

        .container {
            max-width: 1300px;
            margin: 0 auto;
            padding: 20px;
        }

        .card {
            background: white;
            border-radius: 20px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .card-header {
            border-bottom: 2px solid #667eea;
            padding-bottom: 15px;
            margin-bottom: 20px;
        }

        h2 {
            color: #333;
            font-size: 24px;
        }

        h3 {
            color: #555;
            margin-bottom: 15px;
        }

        #map {
            height: 500px;
            width: 100%;
            border-radius: 15px;
            background: #e9ecef;
        }

        .lignes-container {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            justify-content: center;
        }

        .ligne-btn {
            padding: 12px 25px;
            border: none;
            border-radius: 40px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s;
            color: white;
        }

        .ligne-btn-A { background: #dc2626; }
        .ligne-btn-B { background: #16a34a; }
        .ligne-btn-C { background: #2563eb; }
        .ligne-btn-D { background: #d97706; }

        .ligne-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }

        .ligne-btn.active {
            transform: scale(1.05);
            box-shadow: 0 0 0 3px white, 0 0 0 6px currentColor;
        }

        .info-ligne {
            margin-top: 15px;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 12px;
            text-align: center;
        }

        .btn {
            display: inline-block;
            padding: 10px 20px;
            background: #6c757d;
            color: white;
            text-decoration: none;
            border-radius: 10px;
            margin-top: 15px;
        }

        @media (max-width: 768px) {
            .navbar {
                flex-direction: column;
                gap: 15px;
                text-align: center;
            }
            .nav-links {
                justify-content: center;
            }
            #map {
                height: 400px;
            }
            .ligne-btn {
                padding: 8px 18px;
                font-size: 14px;
            }
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="logo">
            <h1>🚌 BusCampus | Carte interactive</h1>
        </div>
        <div class="nav-links">
            <a href="dashboard.php">🏠 Accueil</a>
            <a href="demandes.php">✏️ Demande</a>
            <a href="annonces.php">📢 Annonces</a>
            <a href="profil.php">👤 Mon profil</a>
        </div>
        <div class="user-info">
            <span>👋 <?php echo $_SESSION['prenom'] . ' ' . $_SESSION['nom']; ?></span>
            <a href="logout.php" class="btn-logout">🚪 Déconnexion</a>
        </div>
    </nav>

    <div class="container">
        <div class="card">
            <div class="card-header">
                <h2>🗺️ Carte interactive des lignes de bus</h2>
                <p>Cliquez sur une ligne pour voir son itinéraire réel sur les routes d'Oran</p>
            </div>
            <div id="map"></div>
        </div>

        <div class="card">
            <h3 style="text-align: center;">🚌 Choisissez votre ligne</h3>
            <div class="lignes-container">
                <button class="ligne-btn ligne-btn-A" onclick="showLigne('A')">🚌 Ligne A - Cité Belgaid</button>
                <button class="ligne-btn ligne-btn-B" onclick="showLigne('B')">🚌 Ligne B - Cité USTO</button>
                <button class="ligne-btn ligne-btn-C" onclick="showLigne('C')">🚌 Ligne C - Cité Es-Sénia</button>
                <button class="ligne-btn ligne-btn-D" onclick="showLigne('D')">🚌 Ligne D - Centre-ville</button>
            </div>
            <div id="infoLigne" class="info-ligne">
                <span>ℹ️ Cliquez sur une ligne pour voir son itinéraire réel</span>
            </div>
        </div>

        <div style="text-align: center;">
            <a href="dashboard.php" class="btn">← Retour au tableau de bord</a>
        </div>
    </div>

    <script>
        // ============================================
        // Initialisation de la carte (Oran)
        // ============================================
        var map = L.map('map').setView([35.6969, -0.6331], 12.5);

        // Fond de carte
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; OpenStreetMap contributors'
        }).addTo(map);

        // ============================================
        // Marqueur de l'université (point de départ)
        // ============================================
        var universiteIcon = L.divIcon({
            html: '<div style="background: #667eea; color: white; padding: 6px 12px; border-radius: 20px; font-size: 12px;">🏛️ Université Oran 1 (Départ)</div>',
            iconSize: [160, 30]
        });
        var universite = L.marker([35.6969, -0.6331], { icon: universiteIcon }).addTo(map);
        universite.bindPopup("<b>🏛️ Université Oran 1 - Ahmed Ben Bella</b><br>Point de départ de toutes les lignes");

        // Variables
        var currentPolyline = null;
        var currentMarkers = [];

        // ============================================
        // LIGNE A - Cité Belgaid (المسار الحقيقي عبر الطرق)
        // ============================================
        var ligneA_points = [
            [35.6969, -0.6331],  // Université
            [35.6980, -0.6340],  // Rue de l'Université
            [35.7000, -0.6355],  // Avenue de la République
            [35.7020, -0.6370],  // Carrefour
            [35.7040, -0.6385],  // Rue Belgaid
            [35.7060, -0.6395],  // Entrée cité
            [35.7080, -0.6400],  // Cité Belgaid
            [35.7100, -0.6400]   // Arrivée Belgaid
        ];

        // ============================================
        // LIGNE B - Cité USTO (المسار الحقيقي)
        // ============================================
        var ligneB_points = [
            [35.6969, -0.6331],  // Université
            [35.6975, -0.6350],  // Rue des Facultés
            [35.6985, -0.6380],  // Boulevard
            [35.6995, -0.6410],  // Route d'Es-Sénia
            [35.7005, -0.6440],  // Carrefour USTO
            [35.7020, -0.6465],  // Entrée USTO
            [35.7040, -0.6480],  // Cité USTO
            [35.7050, -0.6500]   // Arrivée USTO
        ];

        // ============================================
        // LIGNE C - Cité Es-Sénia (المسار الحقيقي)
        // ============================================
        var ligneC_points = [
            [35.6969, -0.6331],  // Université
            [35.6950, -0.6350],  // Route d'Es-Sénia
            [35.6920, -0.6380],  // Zone industrielle
            [35.6880, -0.6420],  // Carrefour
            [35.6840, -0.6460],  // Route principale
            [35.6780, -0.6500],  // Entrée Es-Sénia
            [35.6700, -0.6550],  // Avenue d'Es-Sénia
            [35.6600, -0.6100],  // Centre Es-Sénia
            [35.6500, -0.6000]   // Arrivée Es-Sénia
        ];

        // ============================================
        // LIGNE D - Centre-ville (المسار الحقيقي)
        // ============================================
        var ligneD_points = [
            [35.6969, -0.6331],  // Université
            [35.6975, -0.6320],  // Rue du 1er Novembre
            [35.6985, -0.6305],  // Place de l'Université
            [35.6995, -0.6290],  // Boulevard Front de Mer
            [35.7005, -0.6300],  // Rue de la Liberté
            [35.7015, -0.6320],  // Place du 1er Novembre
            [35.7025, -0.6345],  // Rue Larbi Ben M'hidi
            [35.7035, -0.6370],  // Place d'Armes
            [35.7040, -0.6390],  // Centre-ville
            [35.7035, -0.6410]   // Arrivée Centre-ville
        ];

        // ============================================
        // Informations sur les lignes
        // ============================================
        var lignes = {
            'A': {
                nom: 'Ligne A - Cité Belgaid',
                destination: '🏠 Cité Belgaid',
                horaires: '🕐 08h00 - 12h00 - 16h00',
                couleur: '#dc2626',
                points: ligneA_points,
                duree: '15 minutes',
                distance: '4.5 km'
            },
            'B': {
                nom: 'Ligne B - Cité USTO',
                destination: '🏠 Cité USTO',
                horaires: '🕐 07h30 - 13h00 - 17h30',
                couleur: '#16a34a',
                points: ligneB_points,
                duree: '20 minutes',
                distance: '6 km'
            },
            'C': {
                nom: 'Ligne C - Cité Es-Sénia',
                destination: '🏠 Cité Es-Sénia',
                horaires: '🕐 08h30 - 14h00 - 18h00',
                couleur: '#2563eb',
                points: ligneC_points,
                duree: '30 minutes',
                distance: '12 km'
            },
            'D': {
                nom: 'Ligne D - Centre-ville',
                destination: '📍 Centre-ville Oran',
                horaires: '🕐 09h00 - 15h00 - 19h00',
                couleur: '#d97706',
                points: ligneD_points,
                duree: '12 minutes',
                distance: '3.5 km'
            }
        };

        // ============================================
        // Fonction pour afficher une ligne
        // ============================================
        function showLigne(ligneId) {
            // Supprimer l'ancien tracé et les marqueurs
            if(currentPolyline) {
                map.removeLayer(currentPolyline);
            }
            currentMarkers.forEach(function(marker) {
                map.removeLayer(marker);
            });
            currentMarkers = [];

            var ligne = lignes[ligneId];
            if(!ligne) return;

            // Afficher les informations
            var infoDiv = document.getElementById('infoLigne');
            infoDiv.innerHTML = `
                <strong style="color: ${ligne.couleur};">🚌 ${ligne.nom}</strong><br>
                📍 ${ligne.horaires}<br>
                🏁 Départ: <strong>🏛️ Université</strong> → Destination: <strong>${ligne.destination}</strong><br>
                ⏱️ Durée: ${ligne.duree} | 📏 Distance: ${ligne.distance}
            `;

            // Dessiner le tracé réel (ligne qui suit les routes)
            currentPolyline = L.polyline(ligne.points, {
                color: ligne.couleur,
                weight: 5,
                opacity: 0.9,
                smoothFactor: 1
            }).addTo(map);

            // Ajuster la carte pour voir tout le trajet
            map.fitBounds(currentPolyline.getBounds());

            // ============================================
            // Marqueur de départ
            // ============================================
            var startIcon = L.divIcon({
                html: '<div style="background: #667eea; color: white; width: 36px; height:36px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 16px; border: 2px solid white;">🚌</div>',
                iconSize: [36, 36]
            });
            var startMarker = L.marker(ligne.points[0], { icon: startIcon }).addTo(map);
            startMarker.bindPopup("<b>🏛️ Université Oran 1</b><br>🚏 Point de départ");
            currentMarkers.push(startMarker);

            // ============================================
            // Marqueur d'arrivée
            // ============================================
            var endIcon = L.divIcon({
                html: `<div style="background: ${ligne.couleur}; color: white; width: 36px; height:36px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 16px; border: 2px solid white;">🏁</div>`,
                iconSize: [36, 36]
            });
            var endMarker = L.marker(ligne.points[ligne.points.length - 1], { icon: endIcon }).addTo(map);
            endMarker.bindPopup(`<b>${ligne.destination}</b><br>📍 Arrivée<br>⏱️ ${ligne.duree}`);
            currentMarkers.push(endMarker);

            // ============================================
            // Ajouter des petits marqueurs aux intersections
            // ============================================
            for(var i = 1; i < ligne.points.length - 1; i++) {
                var dotIcon = L.divIcon({
                    html: '<div style="background: white; width: 6px; height: 6px; border-radius: 50%; border: 2px solid ' + ligne.couleur + ';"></div>',
                    iconSize: [10, 10]
                });
                var dotMarker = L.marker(ligne.points[i], { icon: dotIcon }).addTo(map);
                currentMarkers.push(dotMarker);
            }

            // Activer le bouton
            document.querySelectorAll('.ligne-btn').forEach(function(btn) {
                btn.classList.remove('active');
            });
            event.target.classList.add('active');
        }

        // ============================================
        // Initialiser avec la ligne A
        // ============================================
        setTimeout(function() {
            showLigne('A');
            document.querySelector('.ligne-btn-A').classList.add('active');
        }, 500);
    </script>
</body>
</html>


