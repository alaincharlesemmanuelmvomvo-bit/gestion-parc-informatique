<?php
session_start();
require_once "./config/connexion.php";
if($_SERVER["REQUEST_METHOD"] == "POST"){
    $email = $_POST["email"];
    $mot_de_passe = $_POST["mot_de_passe"];
    if(empty($email) || empty($mot_de_passe)){
        die("Veuillez remplir les champs vides.");
    }
    $sql_verification = "SELECT * FROM utilisateurs WHERE email = ?";
    $stmt_verification = $connexion->prepare($sql_verification);
    $stmt_verification->bind_param("s", $email);
    $stmt_verification->execute();
    $resultat_verification = $stmt_verification->get_result();
    $utilisateur = $resultat_verification->fetch_assoc();
    if($resultat_verification->num_rows == 0){
        die("Vos informations ne sont pas correctes.");
    }
    if(password_verify($mot_de_passe, $utilisateur["mot_de_passe"])){
        $_SESSION["id_utilisateur"] = $utilisateur["id_utilisateur"];
        header("Location: ./dashboard/dashboard.php?success=connexion_reussie");
        exit;
    } else {
        header("Location: index.php?error=mot_de_passe_incorrect");
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion - Parc Informatique</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
 
    <div class="auth-page">
        <div class="card auth-card">
            <h1 class="auth-titre">Connexion</h1>
 
            <?php if (isset($_GET["error"]) && $_GET["error"] === "mot_de_passe_incorrect"): ?>
                <div class="message message-error">Email ou mot de passe incorrect.</div>
            <?php endif; ?>
 
            <?php if (isset($_GET["success"]) && $_GET["success"] === "inscription_reussie"): ?>
                <div class="message message-success">Inscription réussie, vous pouvez vous connecter.</div>
            <?php endif; ?>
 
            <?php if (isset($_GET["success"]) && $_GET["success"] === "deconnexion_reussie"): ?>
                <div class="message message-info">Vous avez été déconnecté.</div>
            <?php endif; ?>
 
            <form method="post" action="index.php">
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" required>
                </div>
 
                <div class="form-group">
                    <label for="mot_de_passe">Mot de passe</label>
                    <input type="password" id="mot_de_passe" name="mot_de_passe" required>
                </div>
 
                <button type="submit" class="btn btn-primary auth-btn">Se connecter</button>
            </form>
 
            <p class="auth-lien">Pas encore de compte ? <a href="inscription.php">S'inscrire</a></p>
        </div>
    </div>
 
</body>
</html>
 