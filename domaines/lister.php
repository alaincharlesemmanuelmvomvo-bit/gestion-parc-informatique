<?php

require_once "../config/connexion.php";

/*
=========================================================
 TRAITEMENT DES ACTIONS
 AJOUT / MODIFICATION / DÉSACTIVATION / RÉACTIVATION
=========================================================
*/

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $action = $_POST["action"] ?? "";

    /*
    =====================================================
    AJOUT
    =====================================================
    */

    if ($action === "ajouter") {

        $id_entreprise = (int)($_POST["id_entreprise"] ?? 0);
        $nom_domaine = trim($_POST["nom_domaine"] ?? "");
        $statut = trim($_POST["statut"] ?? "actif");

        if ($id_entreprise <= 0 || empty($nom_domaine)) {
            die("Veuillez remplir tous les champs obligatoires.");
        }

        $sql_verification = "SELECT id_domaine
                             FROM domaines
                             WHERE id_entreprise = ?
                             AND nom_domaine = ?";

        $stmt_verification = $connexion->prepare($sql_verification);
        $stmt_verification->bind_param(
            "is",
            $id_entreprise,
            $nom_domaine
        );
        $stmt_verification->execute();

        $resultat_verification = $stmt_verification->get_result();

        if ($resultat_verification->num_rows > 0) {
            die("Ce domaine existe déjà pour cette entreprise.");
        }

        $sql_ajout = "INSERT INTO domaines
                      (id_entreprise, nom_domaine, statut)
                      VALUES (?, ?, ?)";

        $stmt_ajout = $connexion->prepare($sql_ajout);
        $stmt_ajout->bind_param(
            "iss",
            $id_entreprise,
            $nom_domaine,
            $statut
        );
        $stmt_ajout->execute();

        header("Location: lister.php");
        exit;
    }


    /*
    =====================================================
    MODIFICATION
    =====================================================
    */

    if ($action === "modifier") {

        $id_domaine = (int)($_POST["id_domaine"] ?? 0);
        $id_entreprise = (int)($_POST["id_entreprise"] ?? 0);
        $nom_domaine = trim($_POST["nom_domaine"] ?? "");
        $statut = trim($_POST["statut"] ?? "actif");

        if (
            $id_domaine <= 0 ||
            $id_entreprise <= 0 ||
            empty($nom_domaine)
        ) {
            die("Veuillez remplir tous les champs obligatoires.");
        }

        $sql_verification = "SELECT id_domaine
                             FROM domaines
                             WHERE id_entreprise = ?
                             AND nom_domaine = ?
                             AND id_domaine != ?";

        $stmt_verification = $connexion->prepare($sql_verification);
        $stmt_verification->bind_param(
            "isi",
            $id_entreprise,
            $nom_domaine,
            $id_domaine
        );
        $stmt_verification->execute();

        $resultat_verification = $stmt_verification->get_result();

        if ($resultat_verification->num_rows > 0) {
            die("Ce domaine existe déjà pour cette entreprise.");
        }

        $sql_modification = "UPDATE domaines
                             SET id_entreprise = ?,
                                 nom_domaine = ?,
                                 statut = ?
                             WHERE id_domaine = ?";

        $stmt_modification = $connexion->prepare($sql_modification);
        $stmt_modification->bind_param(
            "issi",
            $id_entreprise,
            $nom_domaine,
            $statut,
            $id_domaine
        );
        $stmt_modification->execute();

        header("Location: lister.php");
        exit;
    }


    /*
    =====================================================
    DÉSACTIVATION / RÉACTIVATION
    =====================================================
    */

    if (
        $action === "desactiver" ||
        $action === "reactiver"
    ) {

        $id_domaine = (int)($_POST["id_domaine"] ?? 0);

        if ($id_domaine <= 0) {
            die("Domaine invalide.");
        }

        $nouveau_statut =
            ($action === "desactiver")
            ? "inactif"
            : "actif";

        $sql_statut = "UPDATE domaines
                       SET statut = ?
                       WHERE id_domaine = ?";

        $stmt_statut = $connexion->prepare($sql_statut);
        $stmt_statut->bind_param(
            "si",
            $nouveau_statut,
            $id_domaine
        );
        $stmt_statut->execute();

        header("Location: lister.php");
        exit;
    }
}


/*
=========================================================
 RÉCUPÉRATION DES DOMAINES
=========================================================
*/

$sql_domaines = "SELECT
                    d.id_domaine,
                    d.id_entreprise,
                    d.nom_domaine,
                    d.statut,
                    e.nom_entreprise
                 FROM domaines AS d
                 INNER JOIN entreprises AS e
                    ON d.id_entreprise = e.id_entreprise
                 ORDER BY d.id_domaine DESC";

$resultat_domaines = $connexion->query($sql_domaines);


/*
=========================================================
 RÉCUPÉRATION DES ENTREPRISES
=========================================================
*/

$sql_entreprises = "SELECT
                        id_entreprise,
                        nom_entreprise
                     FROM entreprises
                     WHERE statut = 'Actif'
                     ORDER BY nom_entreprise ASC";

$resultat_entreprises = $connexion->query($sql_entreprises);

?>

<!DOCTYPE html>
<html lang="fr">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Domaines - Parc Informatique</title>

    <link rel="stylesheet" href="../css/style.css">

</head>


<body>

<div class="app">

    <!-- =====================================================
         SIDEBAR
    ====================================================== -->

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
                <span class="material-symbols-outlined">dashboard</span>
                <span>Dashboard</span>
            </a>

            <a href="../materiels/lister.php" class="sidebar-item">
                <span class="material-symbols-outlined">devices</span>
                <span>Matériels</span>
            </a>

            <a href="../postes/lister.php" class="sidebar-item">
                <span class="material-symbols-outlined">computer</span>
                <span>Postes</span>
            </a>

            <a href="lister.php" class="sidebar-item active">
                <span class="material-symbols-outlined">domain</span>
                <span>Domaines</span>
            </a>

            <a href="../affectations/lister.php" class="sidebar-item">
                <span class="material-symbols-outlined">assignment_ind</span>
                <span>Affectations</span>
            </a>

            <a href="../livraisons/lister.php" class="sidebar-item">
                <span class="material-symbols-outlined">local_shipping</span>
                <span>Livraisons</span>
            </a>

            <a href="../sorties/lister.php" class="sidebar-item">
                <span class="material-symbols-outlined">output</span>
                <span>Sorties</span>
            </a>

            <a href="../interventions/lister.php" class="sidebar-item">
                <span class="material-symbols-outlined">build</span>
                <span>Interventions</span>
            </a>

            <a href="../fournisseurs/lister.php" class="sidebar-item">
                <span class="material-symbols-outlined">business</span>
                <span>Fournisseurs</span>
            </a>

            <a href="../entreprises/lister.php" class="sidebar-item">
                <span class="material-symbols-outlined">apartment</span>
                <span>Entreprises</span>
            </a>

        </nav>


        <div class="sidebar-footer">

            <a href="../profil/lister.php" class="sidebar-item">
                <span class="material-symbols-outlined">person</span>
                <span>Mon profil</span>
            </a>

            <a href="../deconnexion.php" class="sidebar-item">
                <span class="material-symbols-outlined">logout</span>
                <span>Déconnexion</span>
            </a>

            <a href="../assistant/llama.php" class="sidebar-item">
                <span class="material-symbols-outlined">smart_toy</span>
                <span>Assistant</span>
            </a>

        </div>

    </aside>


    <!-- =====================================================
         CONTENU PRINCIPAL
    ====================================================== -->

    <main class="main">

        <header class="topbar">

            <div class="topbar-title">

                <h1>
                    Domaines
                </h1>

            </div>


            <div class="search">

                <span class="material-symbols-outlined">
                    search
                </span>

                <input
                    type="search"
                    id="rechercheDomaine"
                    placeholder="Rechercher..."
                >

                <button
                    class="search-clear"
                    id="effacerRecherche"
                    type="button"
                >

                    <span class="material-symbols-outlined">
                        close
                    </span>

                </button>

            </div>

        </header>


        <section class="content">

            <div class="page-header">

                <div>

                    <h2>
                        Gestion des domaines
                    </h2>

                    <p>
                        Gérez les domaines associés aux entreprises.
                    </p>

                </div>


                <button
                    type="button"
                    class="btn btn-primary"
                    onclick="ouvrirModal('modalAjouterDomaine')"
                >

                    <span class="material-symbols-outlined">
                        add
                    </span>

                    Ajouter un domaine

                </button>

            </div>


            <!-- =================================================
                 BLOCS DES DOMAINES
            ================================================== -->

            <div class="cards-grid" id="listeDomaines">

                <?php if ($resultat_domaines->num_rows > 0): ?>

                    <?php while ($domaine = $resultat_domaines->fetch_assoc()): ?>

                        <article
                            class="card domaine-card"
                            data-recherche="<?= htmlspecialchars(
                                strtolower(
                                    $domaine["nom_domaine"] . " " .
                                    $domaine["nom_entreprise"] . " " .
                                    $domaine["statut"]
                                ),
                                ENT_QUOTES,
                                "UTF-8"
                            ) ?>"
                        >

                            <div class="card-header">

                                <div>

                                    <h3>
                                        <?= htmlspecialchars(
                                            $domaine["nom_domaine"],
                                            ENT_QUOTES,
                                            "UTF-8"
                                        ) ?>
                                    </h3>

                                    <p>
                                        <?= htmlspecialchars(
                                            $domaine["nom_entreprise"],
                                            ENT_QUOTES,
                                            "UTF-8"
                                        ) ?>
                                    </p>

                                </div>


                                <span class="badge
                                    <?= strtolower($domaine["statut"]) === "actif"
                                        ? "badge-success"
                                        : "badge-warning" ?>"
                                >

                                    <?= htmlspecialchars(
                                        $domaine["statut"],
                                        ENT_QUOTES,
                                        "UTF-8"
                                    ) ?>

                                </span>

                            </div>


                            <div class="card-body">

                                <div class="card-info">

                                    <span class="material-symbols-outlined">
                                        apartment
                                    </span>

                                    <span>
                                        Entreprise :
                                        <?= htmlspecialchars(
                                            $domaine["nom_entreprise"],
                                            ENT_QUOTES,
                                            "UTF-8"
                                        ) ?>
                                    </span>

                                </div>

                            </div>


                            <div class="card-footer">

                                <button
                                    type="button"
                                    class="btn btn-secondary"
                                    onclick='ouvrirModifierDomaine(
                                        <?= json_encode(
                                            $domaine,
                                            JSON_HEX_TAG |
                                            JSON_HEX_APOS |
                                            JSON_HEX_QUOT |
                                            JSON_HEX_AMP
                                        ) ?>
                                    )'
                                >

                                    <span class="material-symbols-outlined">
                                        edit
                                    </span>

                                    Modifier

                                </button>


                                <?php if (strtolower($domaine["statut"]) === "actif"): ?>

                                    <form
                                        method="POST"
                                        onsubmit="return confirmerDesactivation();"
                                    >

                                        <input
                                            type="hidden"
                                            name="action"
                                            value="desactiver"
                                        >

                                        <input
                                            type="hidden"
                                            name="id_domaine"
                                            value="<?= (int)$domaine["id_domaine"] ?>"
                                        >

                                        <button
                                            type="submit"
                                            class="btn btn-danger"
                                        >

                                            <span class="material-symbols-outlined">
                                                block
                                            </span>

                                            Désactiver

                                        </button>

                                    </form>

                                <?php else: ?>

                                    <form method="POST">

                                        <input
                                            type="hidden"
                                            name="action"
                                            value="reactiver"
                                        >

                                        <input
                                            type="hidden"
                                            name="id_domaine"
                                            value="<?= (int)$domaine["id_domaine"] ?>"
                                        >

                                        <button
                                            type="submit"
                                            class="btn btn-primary"
                                        >

                                            <span class="material-symbols-outlined">
                                                check_circle
                                            </span>

                                            Réactiver

                                        </button>

                                    </form>

                                <?php endif; ?>

                            </div>

                        </article>

                    <?php endwhile; ?>

                <?php else: ?>

                    <p id="aucunDomaine">
                        Aucun domaine enregistré.
                    </p>

                <?php endif; ?>

            </div>

        </section>

    </main>

</div>


<!-- =========================================================
     MODAL AJOUT
========================================================== -->

<div class="modal-overlay" id="modalAjouterDomaine" style="display: none;">

    <div class="modal">

        <div class="modal-header">

            <h2>
                Ajouter un domaine
            </h2>

            <button
                type="button"
                class="modal-close"
                onclick="fermerModal('modalAjouterDomaine')"
            >

                <span class="material-symbols-outlined">
                    close
                </span>

            </button>

        </div>


        <form method="POST">

            <div class="modal-body">

                <div class="form-group">

                    <label for="ajouter_id_entreprise">
                        Entreprise
                    </label>

                    <select
                        id="ajouter_id_entreprise"
                        name="id_entreprise"
                        required
                    >

                        <option value="">
                            Sélectionner une entreprise
                        </option>

                        <?php
                        $resultat_entreprises->data_seek(0);
                        while ($entreprise = $resultat_entreprises->fetch_assoc()):
                        ?>

                            <option value="<?= (int)$entreprise["id_entreprise"] ?>">

                                <?= htmlspecialchars(
                                    $entreprise["nom_entreprise"],
                                    ENT_QUOTES,
                                    "UTF-8"
                                ) ?>

                            </option>

                        <?php endwhile; ?>

                    </select>

                </div>


                <div class="form-group">

                    <label for="ajouter_nom_domaine">
                        Nom du domaine
                    </label>

                    <input
                        type="text"
                        id="ajouter_nom_domaine"
                        name="nom_domaine"
                        maxlength="150"
                        required
                    >

                </div>


                <div class="form-group">

                    <label for="ajouter_statut">
                        Statut
                    </label>

                    <select
                        id="ajouter_statut"
                        name="statut"
                        required
                    >

                        <option value="actif">
                            Actif
                        </option>

                        <option value="inactif">
                            Inactif
                        </option>

                    </select>

                </div>

            </div>


            <div class="modal-footer">

                <button
                    type="button"
                    class="btn btn-secondary"
                    onclick="fermerModal('modalAjouterDomaine')"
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
========================================================== -->

<div class="modal-overlay" id="modalModifierDomaine" style="display: none;">

    <div class="modal">

        <div class="modal-header">

            <h2>
                Modifier un domaine
            </h2>

            <button
                type="button"
                class="modal-close"
                onclick="fermerModal('modalModifierDomaine')"
            >

                <span class="material-symbols-outlined">
                    close
                </span>

            </button>

        </div>


        <form method="POST">

            <input
                type="hidden"
                id="modifier_id_domaine"
                name="id_domaine"
            >


            <div class="modal-body">

                <div class="form-group">

                    <label for="modifier_id_entreprise">
                        Entreprise
                    </label>

                    <select
                        id="modifier_id_entreprise"
                        name="id_entreprise"
                        required
                    >

                        <option value="">
                            Sélectionner une entreprise
                        </option>

                        <?php
                        $resultat_entreprises->data_seek(0);
                        while ($entreprise = $resultat_entreprises->fetch_assoc()):
                        ?>

                            <option value="<?= (int)$entreprise["id_entreprise"] ?>">

                                <?= htmlspecialchars(
                                    $entreprise["nom_entreprise"],
                                    ENT_QUOTES,
                                    "UTF-8"
                                ) ?>

                            </option>

                        <?php endwhile; ?>

                    </select>

                </div>


                <div class="form-group">

                    <label for="modifier_nom_domaine">
                        Nom du domaine
                    </label>

                    <input
                        type="text"
                        id="modifier_nom_domaine"
                        name="nom_domaine"
                        maxlength="150"
                        required
                    >

                </div>


                <div class="form-group">

                    <label for="modifier_statut">
                        Statut
                    </label>

                    <select
                        id="modifier_statut"
                        name="statut"
                        required
                    >

                        <option value="actif">
                            Actif
                        </option>

                        <option value="inactif">
                            Inactif
                        </option>

                    </select>

                </div>

            </div>


            <div class="modal-footer">

                <button
                    type="button"
                    class="btn btn-secondary"
                    onclick="fermerModal('modalModifierDomaine')"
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


<script>

/*
=========================================================
 OUVERTURE / FERMETURE DES MODALS
=========================================================
*/

function ouvrirModal(idModal) {

    document.getElementById(idModal).style.display = 'flex';
}


function fermerModal(idModal) {

    document.getElementById(idModal).style.display = 'none';
}


/*
=========================================================
 MODIFICATION
=========================================================
*/

function ouvrirModifierDomaine(domaine) {

    document.getElementById("modifier_id_domaine").value =
        domaine.id_domaine;

    document.getElementById("modifier_id_entreprise").value =
        domaine.id_entreprise;

    document.getElementById("modifier_nom_domaine").value =
        domaine.nom_domaine;

    document.getElementById("modifier_statut").value =
        domaine.statut;

    ouvrirModal("modalModifierDomaine");
}


/*
=========================================================
 RECHERCHE SIMPLE
=========================================================
*/

const rechercheDomaine =
    document.getElementById("rechercheDomaine");

const effacerRecherche =
    document.getElementById("effacerRecherche");

const domaines =
    document.querySelectorAll(".domaine-card");


if (rechercheDomaine) {

    rechercheDomaine.addEventListener("input", function () {

        const recherche =
            this.value.trim().toLowerCase();

        domaines.forEach(function (domaine) {

            const texte =
                domaine.dataset.recherche;

            domaine.style.display =
                texte.includes(recherche)
                    ? ""
                    : "none";

        });

    });

}


if (effacerRecherche) {

    effacerRecherche.addEventListener("click", function () {

        rechercheDomaine.value = "";

        domaines.forEach(function (domaine) {
            domaine.style.display = "";
        });

        rechercheDomaine.focus();

    });

}


/*
=========================================================
 CONFIRMATION DE DÉSACTIVATION
=========================================================
*/

function confirmerDesactivation() {

    return confirm(
        "Voulez-vous vraiment désactiver ce domaine ?"
    );

}


/*
=========================================================
 FERMETURE AVEC ÉCHAP
=========================================================
*/

document.addEventListener("keydown", function (event) {

    if (event.key === "Escape") {

        fermerModal("modalAjouterDomaine");
        fermerModal("modalModifierDomaine");

    }

});


/*
=========================================================
 FERMETURE EN CLIQUANT SUR L'ARRIÈRE-PLAN
=========================================================
*/

document.querySelectorAll(".modal-overlay").forEach(function (overlay) {

    overlay.addEventListener("click", function (event) {

        if (event.target === overlay) {
            overlay.classList.remove("active");
        }

    });

});

</script>

</body>
</html>
