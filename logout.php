<?php
session_start();
session_destroy();
header('Location: index.php');
exit();
?>
<?php
session_start();
session_destroy();
header('Location: index.php?deconnecte=1');
exit();
?>
