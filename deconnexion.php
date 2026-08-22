<?php 
session_start();
session_destroy();
header("Location: index.php?success=deconnexion_reussie");
exit();
?>