<?php

require_once "../config/connexion.php";

/* =========================================================
   TRAITEMENT DES FORMULAIRES
   ========================================================= */

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $action = $_POST["action"] ?? "";

    /* =====================================================
       AJOUT
       ===================================================== */

    if ($action == "ajouter") {

        $societe = trim($_POST["societe"] ?? "");
        $nom_fournisseur = trim($_POST["nom_fournisseur"] ?? "");
        $telephone = trim($_POST["telephone"] ?? "");
        $email = trim($_POST["email"] ?? "");

        if (empty($societe) || empty($nom_fournisseur) || empty($telephone) || empty($email)) {
            die("Veuillez remplir tous les champs obligatoires.");
        }

        $sql_ajout = "INSERT INTO fournisseurs
                      (societe, nom_fournisseur, telephone, email)
                      VALUES (?, ?, ?, ?)";

        $statement_ajout = $connexion->prepare($sql_ajout);

        $statement_ajout->bind_param(
            "ssss",
            $societe,
            $nom_fournisseur,
            $telephone,
            $email
        );

        $statement_ajout->execute();

        header("Location: lister.php");
        exit;
    }


    /* =====================================================
       MODIFICATION
       ===================================================== */

    if ($action == "modifier") {

        $id_fournisseur = $_POST["id_fournisseur"] ?? "";
        $societe = trim($_POST["societe"] ?? "");
        $nom_fournisseur = trim($_POST["nom_fournisseur"] ?? "");
        $telephone = trim($_POST["telephone"] ?? "");
        $email = trim($_POST["email"] ?? "");

        if (
            empty($id_fournisseur) ||
            empty($societe) ||
            empty($nom_fournisseur) ||
            empty($telephone) ||
            empty($email)
        ) {
            die("Veuillez remplir tous les champs obligatoires.");
        }

        $sql_modification = "UPDATE fournisseurs
                             SET societe = ?,
                                 nom_fournisseur = ?,
                                 telephone = ?,
                                 email = ?
                             WHERE id_fournisseur = ?";

        $statement_modification = $connexion->prepare($sql_modification);

        $statement_modification->bind_param(
            "ssssi",
            $societe,
            $nom_fournisseur,
            $telephone,
            $email,
            $id_fournisseur
        );

        $statement_modification->execute();

        header("Location: lister.php");
        exit;
    }


    /* =====================================================
       SUPPRESSION
       ===================================================== */

    if ($action == "supprimer") {

        $id_fournisseur = $_POST["id_fournisseur"] ?? "";

        if (empty($id_fournisseur)) {
            die("Fournisseur invalide.");
        }

        $sql_suppression = "DELETE FROM fournisseurs
                            WHERE id_fournisseur = ?";

        $statement_suppression = $connexion->prepare($sql_suppression);

        $statement_suppression->bind_param(
            "i",
            $id_fournisseur
        );

        $statement_suppression->execute();

        header("Location: lister.php");
        exit;
    }
}


/* =========================================================
   RÉCUPÉRATION DES FOURNISSEURS
   ========================================================= */

$sql_fournisseurs = "SELECT
                        id_fournisseur,
                        societe,
                        nom_fournisseur,
                        telephone,
                        email
                     FROM fournisseurs
                     ORDER BY id_fournisseur DESC";

$resultat_fournisseurs = $connexion->query($sql_fournisseurs);

?>

<!DOCTYPE html>
<html lang="fr">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Fournisseurs - Parc Informatique</title>

    <link
        rel="stylesheet"
        href="../css/style.css"
    >

</head>


<body>

<div class="app">

    <!-- =====================================================
         SIDEBAR
         ===================================================== -->

    <aside class="sidebar">

        <div class="sidebar-logo">

            <span class="material-symbols-outlined">
                computer
            </span>

            <span>
                Parc Informatique
            </span>

        </div>


        <nav class="sidebar-nav">

            <a href="../dashboard/dashboard.php" class="sidebar-item">

                <span class="material-symbols-outlined">
                    dashboard
                </span>

                <span>
                    Dashboard
                </span>

            </a>


            <a href="../materiels/lister.php" class="sidebar-item">

                <span class="material-symbols-outlined">
                    devices
                </span>

                <span>
                    Matériels
                </span>

            </a>


            <a href="../postes/lister.php" class="sidebar-item">

                <span class="material-symbols-outlined">
                    computer
                </span>

                <span>
                    Postes
                </span>

            </a>


            <a href="../domaines/lister.php" class="sidebar-item">

                <span class="material-symbols-outlined">
                    domain
                </span>

                <span>
                    Domaines
                </span>

            </a>


            <a href="../affectations/lister.php" class="sidebar-item">

                <span class="material-symbols-outlined">
                    assignment_ind
                </span>

                <span>
                    Affectations
                </span>

            </a>


            <a href="../livraisons/lister.php" class="sidebar-item">

                <span class="material-symbols-outlined">
                    local_shipping
                </span>

                <span>
                    Livraisons
                </span>

            </a>


            <a href="../sorties/lister.php" class="sidebar-item">

                <span class="material-symbols-outlined">
                    output
                </span>

                <span>
                    Sorties
                </span>

            </a>


            <a href="../interventions/lister.php" class="sidebar-item">

                <span class="material-symbols-outlined">
                    build
                </span>

                <span>
                    Interventions
                </span>

            </a>


            <a href="lister.php" class="sidebar-item active">

                <span class="material-symbols-outlined">
                    business
                </span>

                <span>
                    Fournisseurs
                </span>

            </a>


            <a href="../entreprises/lister.php" class="sidebar-item">

                <span class="material-symbols-outlined">
                    apartment
                </span>

                <span>
                    Entreprises
                </span>

            </a>

        </nav>


        <div class="sidebar-footer">

            <a href="../profil/lister.php" class="sidebar-item">

                <span class="material-symbols-outlined">
                    person
                </span>

                <span>
                    Mon profil
                </span>

            </a>


            <a href="../deconnexion.php" class="sidebar-item">

                <span class="material-symbols-outlined">
                    logout
                </span>

                <span>
                    Déconnexion
                </span>

            </a>


            <a href="../assistant/llama.php" class="sidebar-item">

                <span class="material-symbols-outlined">
                    smart_toy
                </span>

                <span>
                    Assistant
                </span>

            </a>

        </div>

    </aside>


    <!-- =====================================================
         CONTENU PRINCIPAL
         ===================================================== -->

    <main class="main">


        <!-- TOPBAR -->

        <header class="topbar">

            <div class="topbar-title">

                <h1>
                    Fournisseurs
                </h1>

            </div>


            <div class="search">

                <span class="material-symbols-outlined">
                    search
                </span>

                <input
                    type="search"
                    id="rechercheFournisseur"
                    placeholder="Rechercher un fournisseur..."
                >

                <button
                    type="button"
                    id="effacerRecherche"
                    style="display:none;"
                >

                    <span class="material-symbols-outlined">
                        close
                    </span>

                </button>

            </div>

        </header>


        <!-- CONTENU -->

        <section class="content">


            <!-- PAGE HEADER -->

            <div class="page-header">

                <div>

                    <h2>
                        Gestion des fournisseurs
                    </h2>

                    <p>
                        Gérez les fournisseurs du parc informatique.
                    </p>

                </div>


                <button
                    type="button"
                    class="btn btn-primary"
                    onclick="ouvrirModal('modalAjouterFournisseur')"
                >

                    <span class="material-symbols-outlined">
                        add
                    </span>

                    Ajouter un fournisseur

                </button>

            </div>


            <!-- =================================================
                 LISTE DES FOURNISSEURS
                 ================================================= -->

            <div class="card">

                <div class="card-header">

                    <h2>
                        Liste des fournisseurs
                    </h2>

                </div>


                <div
                    class="fournisseurs-grid"
                    id="listeFournisseurs"
                >

                    <?php while ($f = $resultat_fournisseurs->fetch_assoc()) { ?>

                        <div
                            class="card fournisseur-card"
                            data-recherche="<?= htmlspecialchars(
                                strtolower(
                                    $f["societe"] . " " .
                                    $f["nom_fournisseur"] . " " .
                                    $f["telephone"] . " " .
                                    $f["email"]
                                )
                            ) ?>"
                        >

                            <div class="card-header">

                                <div>

                                    <span class="material-symbols-outlined">
                                        business
                                    </span>

                                    <h2>
                                        <?= htmlspecialchars($f["societe"]) ?>
                                    </h2>

                                </div>

                            </div>


                            <div class="fournisseur-info">


                                <!-- NOM -->

                                <div class="fournisseur-info-item">

                                    <span class="material-symbols-outlined">
                                        person
                                    </span>

                                    <span>
                                        <?= htmlspecialchars($f["nom_fournisseur"]) ?>
                                    </span>

                                </div>


                                <!-- TELEPHONE -->

                                <div class="fournisseur-info-item">

                                    <span class="material-symbols-outlined">
                                        phone
                                    </span>

                                    <span>
                                        <?= htmlspecialchars($f["telephone"]) ?>
                                    </span>

                                </div>


                                <!-- EMAIL -->

                                <div class="fournisseur-info-item">

                                    <span class="material-symbols-outlined">
                                        mail
                                    </span>

                                    <span>
                                        <?= htmlspecialchars($f["email"]) ?>
                                    </span>

                                </div>

                            </div>


                            <!-- ACTIONS -->

                            <div class="fournisseur-actions">


                                <!-- MODIFIER -->

                                <button
                                    type="button"
                                    class="btn btn-primary"
                                    onclick="ouvrirModification(
                                        <?= $f['id_fournisseur'] ?>,
                                        '<?= htmlspecialchars($f['societe'], ENT_QUOTES) ?>',
                                        '<?= htmlspecialchars($f['nom_fournisseur'], ENT_QUOTES) ?>',
                                        '<?= htmlspecialchars($f['telephone'], ENT_QUOTES) ?>',
                                        '<?= htmlspecialchars($f['email'], ENT_QUOTES) ?>'
                                    )"
                                >

                                    <span class="material-symbols-outlined">
                                        edit
                                    </span>

                                    Modifier

                                </button>


                                <!-- SUPPRIMER -->

                                <form
                                    method="POST"
                                    onsubmit="return confirmerSuppression();"
                                >

                                    <input
                                        type="hidden"
                                        name="action"
                                        value="supprimer"
                                    >

                                    <input
                                        type="hidden"
                                        name="id_fournisseur"
                                        value="<?= $f['id_fournisseur'] ?>"
                                    >

                                    <button
                                        type="submit"
                                        class="btn btn-danger"
                                    >

                                        <span class="material-symbols-outlined">
                                            delete
                                        </span>

                                        Supprimer

                                    </button>

                                </form>

                            </div>

                        </div>

                    <?php } ?>


                    <!-- MESSAGE AUCUN RÉSULTAT -->

                    <div
                        id="aucunResultat"
                        style="display:none;"
                    >

                        <p>
                            Aucun fournisseur ne correspond à votre recherche.
                        </p>

                    </div>

                </div>

            </div>

        </section>

    </main>

</div>


<!-- =========================================================
     MODAL AJOUT
     ========================================================= -->

<div
    class="modal-overlay"
    id="modalAjouterFournisseur"
    style="display:none;"
>

    <div class="modal">


        <div class="modal-header">

            <h2>
                Ajouter un fournisseur
            </h2>

            <button
                type="button"
                class="modal-close"
                onclick="fermerModal('modalAjouterFournisseur')"
            >
                &times;
            </button>

        </div>


        <form
            method="POST"
            action="lister.php"
        >

            <div class="modal-body">


                <!-- SOCIETE -->

                <div class="form-group">

                    <label for="societe">
                        Société
                    </label>

                    <input
                        type="text"
                        id="societe"
                        name="societe"
                        required
                    >

                </div>


                <!-- NOM -->

                <div class="form-group">

                    <label for="nom_fournisseur">
                        Nom du fournisseur
                    </label>

                    <input
                        type="text"
                        id="nom_fournisseur"
                        name="nom_fournisseur"
                        required
                    >

                </div>


                <!-- TELEPHONE -->

                <div class="form-group">

                    <label for="telephone">
                        Téléphone
                    </label>

                    <input
                        type="tel"
                        id="telephone"
                        name="telephone"
                        required
                    >

                </div>


                <!-- EMAIL -->

                <div class="form-group">

                    <label for="email">
                        Email
                    </label>

                    <input
                        type="email"
                        id="email"
                        name="email"
                        required
                    >

                </div>

            </div>


            <div class="modal-footer">

                <button
                    type="button"
                    class="btn btn-secondary"
                    onclick="fermerModal('modalAjouterFournisseur')"
                >
                    Annuler
                </button>


                <button
                    type="submit"
                    class="btn btn-primary"
                    name="action"
                    value="ajouter"
                >
                    Ajouter
                </button>

            </div>

        </form>

    </div>

</div>


<!-- =========================================================
     MODAL MODIFICATION
     ========================================================= -->

<div
    class="modal-overlay"
    id="modalModifierFournisseur"
    style="display:none;"
>

    <div class="modal">


        <div class="modal-header">

            <h2>
                Modifier un fournisseur
            </h2>

            <button
                type="button"
                class="modal-close"
                onclick="fermerModal('modalModifierFournisseur')"
            >
                &times;
            </button>

        </div>


        <form
            method="POST"
            action="lister.php"
        >

            <div class="modal-body">


                <input
                    type="hidden"
                    id="modifier_id_fournisseur"
                    name="id_fournisseur"
                >


                <!-- SOCIETE -->

                <div class="form-group">

                    <label for="modifier_societe">
                        Société
                    </label>

                    <input
                        type="text"
                        id="modifier_societe"
                        name="societe"
                        required
                    >

                </div>


                <!-- NOM -->

                <div class="form-group">

                    <label for="modifier_nom_fournisseur">
                        Nom du fournisseur
                    </label>

                    <input
                        type="text"
                        id="modifier_nom_fournisseur"
                        name="nom_fournisseur"
                        required
                    >

                </div>


                <!-- TELEPHONE -->

                <div class="form-group">

                    <label for="modifier_telephone">
                        Téléphone
                    </label>

                    <input
                        type="tel"
                        id="modifier_telephone"
                        name="telephone"
                        required
                    >

                </div>


                <!-- EMAIL -->

                <div class="form-group">

                    <label for="modifier_email">
                        Email
                    </label>

                    <input
                        type="email"
                        id="modifier_email"
                        name="email"
                        required
                    >

                </div>

            </div>


            <div class="modal-footer">

                <button
                    type="button"
                    class="btn btn-secondary"
                    onclick="fermerModal('modalModifierFournisseur')"
                >
                    Annuler
                </button>


                <button
                    type="submit"
                    class="btn btn-primary"
                    name="action"
                    value="modifier"
                >
                    Enregistrer
                </button>

            </div>

        </form>

    </div>

</div>


<!-- =========================================================
     JAVASCRIPT
     ========================================================= -->

<script>

/* =========================================================
   OUVRIR UNE MODAL
   ========================================================= */

function ouvrirModal(id) {

    document.getElementById(id).style.display = "flex";

}


/* =========================================================
   FERMER UNE MODAL
   ========================================================= */

function fermerModal(id) {

    document.getElementById(id).style.display = "none";

}


/* =========================================================
   OUVRIR LA MODAL DE MODIFICATION
   ========================================================= */

function ouvrirModification(
    id,
    societe,
    nom_fournisseur,
    telephone,
    email
) {

    document.getElementById("modifier_id_fournisseur").value = id;

    document.getElementById("modifier_societe").value = societe;

    document.getElementById("modifier_nom_fournisseur").value = nom_fournisseur;

    document.getElementById("modifier_telephone").value = telephone;

    document.getElementById("modifier_email").value = email;

    ouvrirModal("modalModifierFournisseur");

}


/* =========================================================
   CONFIRMATION DE SUPPRESSION
   ========================================================= */

function confirmerSuppression() {

    return confirm(
        "Voulez-vous vraiment supprimer ce fournisseur ?"
    );

}


/* =========================================================
   RECHERCHE
   ========================================================= */

const rechercheFournisseur =
    document.getElementById("rechercheFournisseur");

const effacerRecherche =
    document.getElementById("effacerRecherche");

const cartesFournisseurs =
    document.querySelectorAll(".fournisseur-card");

const aucunResultat =
    document.getElementById("aucunResultat");


rechercheFournisseur.addEventListener("input", function () {

    const recherche =
        this.value.trim().toLowerCase();

    let nombreResultats = 0;


    cartesFournisseurs.forEach(function (carte) {

        const contenu =
            carte.dataset.recherche;

        if (contenu.includes(recherche)) {

            carte.style.display = "";

            nombreResultats++;

        } else {

            carte.style.display = "none";

        }

    });


    if (recherche !== "") {

        effacerRecherche.style.display = "block";

    } else {

        effacerRecherche.style.display = "none";

    }


    if (nombreResultats === 0 && recherche !== "") {

        aucunResultat.style.display = "block";

    } else {

        aucunResultat.style.display = "none";

    }

});


/* =========================================================
   EFFACER LA RECHERCHE
   ========================================================= */

effacerRecherche.addEventListener("click", function () {

    rechercheFournisseur.value = "";

    cartesFournisseurs.forEach(function (carte) {

        carte.style.display = "";

    });

    aucunResultat.style.display = "none";

    effacerRecherche.style.display = "none";

    rechercheFournisseur.focus();

});


/* =========================================================
   FERMER UNE MODAL EN CLIQUANT SUR L'ARRIÈRE-PLAN
   ========================================================= */

document.querySelectorAll(".modal-overlay").forEach(function (overlay) {

    overlay.addEventListener("click", function (event) {

        if (event.target === overlay) {

            overlay.style.display = "none";

        }

    });

});

</script>

</body>

</html>