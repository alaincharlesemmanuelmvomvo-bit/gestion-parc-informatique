<?php 
$connexion = new mysqli(
    "localhost",
    "root",
    "",
    "parc_informatique"
);
if($connexion->connect_error){
    die("Erreur de connexion: " . $connexion->connect_error);
}
?>