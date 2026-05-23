<?php
include '../includes/config.php';

$sql = "SELECT users.*, etudiants.niveau
        FROM users
        JOIN etudiants ON users.id = etudiants.user_id
        WHERE role='etudiant'";

$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html>
<head>
<title>Gestion étudiants</title>
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<h1>Gestion des comptes étudiants</h1>

<table>
<tr>
<th>Matricule</th>
<th>Nom</th>
<th>Email</th>
<th>Niveau</th>
</tr>

<?php while($row = $result->fetch_assoc()) { ?>

<tr>
<td><?= $row['matricule']; ?></td>
<td><?= $row['nom']; ?> <?= $row['prenom']; ?></td>
<td><?= $row['email']; ?></td>
<td><?= $row['niveau']; ?></td>
</tr>

<?php } ?>

</table>

</body>
</html>