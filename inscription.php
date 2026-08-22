<?php 
require_once "./config/connexion.php";
if($_SERVER["REQUEST_METHOD"]  === "POST"){
    $nom = $_POST["nom"];
    $prenom = $_POST["prenom"];
    $email = $_POST["email"];
    $mot_de_passe = $_POST["mot_de_passe"];
    if(empty($nom) || empty($prenom) || empty($email) || empty($mot_de_passe)){
        die("Veuillez remplir les champs manquants.");
    }
    $nouveauMotdepasse = password_hash($mot_de_passe, PASSWORD_DEFAULT);
    $sql_verification = "SELECT * FROM utilisateurs WHERE email = ?";
    $stmt_verification = $connexion->prepare($sql_verification);
    $stmt_verification->bind_param("s", $email);
    $stmt_verification->execute();
    $resultat_verification = $stmt_verification->get_result();
    if($resultat_verification->num_rows > 0){
        die("Ce compte est utilisé par un autre.");
    }
    //Insertion des informations
    $sql_envoi = "INSERT INTO utilisateurs(nom, prenom, email,mot_de_passe) VALUES (?, ?, ?, ?)";
    $stmt_envoi = $connexion->prepare($sql_envoi);
    $stmt_envoi->bind_param("ssss", $nom, $prenom, $email, $nouveauMotdepasse);
    $stmt_envoi->execute();
    header("Location: index.php?success=inscription_reussie");
    exit();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inscription - Parc Informatique</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
 
    <div class="auth-page">
        <div class="card auth-card">
            <h1 class="auth-titre">Inscription</h1>
 
            <form method="post" action="inscription.php">
                <div class="form-group">
                    <label for="nom">Nom</label>
                    <input type="text" id="nom" name="nom" required>
                </div>
 
                <div class="form-group">
                    <label for="prenom">Prénom</label>
                    <input type="text" id="prenom" name="prenom" required>
                </div>
 
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" required>
                </div>
 
                <div class="form-group">
                    <label for="mot_de_passe">Mot de passe</label>
                    <input type="password" id="mot_de_passe" name="mot_de_passe" required>
                </div>
 
                <button type="submit" class="btn btn-primary auth-btn">S'inscrire</button>
            </form>
 
            <p class="auth-lien">Déjà un compte ? <a href="index.php">Se connecter</a></p>
        </div>
    </div>
 
</body>
</html>
 