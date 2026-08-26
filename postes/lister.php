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
    AJOUT D'UN POSTE
    =====================================================
    */

    if ($action === "ajouter") {

        $numero_poste = trim($_POST["numero_poste"] ?? "");
        $id_domaine = (int)($_POST["id_domaine"] ?? 0);
        $statut = trim($_POST["statut"] ?? "actif");

        if (empty($numero_poste) || $id_domaine <= 0) {
            die("Veuillez remplir tous les champs obligatoires.");
        }

        /*
        Le domaine choisi doit exister et être actif.
        Un poste appartient obligatoirement à un domaine.
        */

        $sql_domaine = "SELECT id_domaine
                        FROM domaines
                        WHERE id_domaine = ?
                        AND statut = 'actif'";

        $stmt_domaine = $connexion->prepare($sql_domaine);
        $stmt_domaine->bind_param("i", $id_domaine);
        $stmt_domaine->execute();

        $resultat_domaine = $stmt_domaine->get_result();

        if ($resultat_domaine->num_rows === 0) {
            die("Le domaine sélectionné n'existe pas ou est inactif.");
        }


        /*
        Vérification de la cardinalité :
        un même numéro de poste ne peut pas être
        enregistré deux fois dans le même domaine.
        */

        $sql_verification = "SELECT id_poste
                             FROM postes
                             WHERE id_domaine = ?
                             AND numero_poste = ?";

        $stmt_verification = $connexion->prepare($sql_verification);
        $stmt_verification->bind_param(
            "is",
            $id_domaine,
            $numero_poste
        );
        $stmt_verification->execute();

        $resultat_verification = $stmt_verification->get_result();

        if ($resultat_verification->num_rows > 0) {
            die("Ce numéro de poste existe déjà dans ce domaine.");
        }


        /*
        Insertion du poste.
        */

        $sql_ajout = "INSERT INTO postes
                      (numero_poste, id_domaine, statut)
                      VALUES (?, ?, ?)";

        $stmt_ajout = $connexion->prepare($sql_ajout);
        $stmt_ajout->bind_param(
            "sis",
            $numero_poste,
            $id_domaine,
            $statut
        );
        $stmt_ajout->execute();

        header("Location: lister.php");
        exit;
    }


    /*
    =====================================================
    MODIFICATION D'UN POSTE
    =====================================================
    */

    if ($action === "modifier") {

        $id_poste = (int)($_POST["id_poste"] ?? 0);
        $numero_poste = trim($_POST["numero_poste"] ?? "");
        $id_domaine = (int)($_POST["id_domaine"] ?? 0);
        $statut = trim($_POST["statut"] ?? "actif");

        if (
            $id_poste <= 0 ||
            empty($numero_poste) ||
            $id_domaine <= 0
        ) {
            die("Veuillez remplir tous les champs obligatoires.");
        }


        /*
        Le domaine doit exister.
        On ne force pas ici son statut à actif :
        cela permet de modifier un poste qui appartient
        déjà à un domaine devenu inactif.
        */

        $sql_domaine = "SELECT id_domaine
                        FROM domaines
                        WHERE id_domaine = ?";

        $stmt_domaine = $connexion->prepare($sql_domaine);
        $stmt_domaine->bind_param("i", $id_domaine);
        $stmt_domaine->execute();

        $resultat_domaine = $stmt_domaine->get_result();

        if ($resultat_domaine->num_rows === 0) {
            die("Le domaine sélectionné n'existe pas.");
        }


        /*
        Vérification du doublon :
        même numéro + même domaine,
        sauf pour le poste actuellement modifié.
        */

        $sql_verification = "SELECT id_poste
                             FROM postes
                             WHERE id_domaine = ?
                             AND numero_poste = ?
                             AND id_poste != ?";

        $stmt_verification = $connexion->prepare($sql_verification);
        $stmt_verification->bind_param(
            "isi",
            $id_domaine,
            $numero_poste,
            $id_poste
        );
        $stmt_verification->execute();

        $resultat_verification = $stmt_verification->get_result();

        if ($resultat_verification->num_rows > 0) {
            die("Ce numéro de poste existe déjà dans ce domaine.");
        }


        /*
        Modification du poste.
        */

        $sql_modification = "UPDATE postes
                             SET numero_poste = ?,
                                 id_domaine = ?,
                                 statut = ?
                             WHERE id_poste = ?";

        $stmt_modification = $connexion->prepare($sql_modification);
        $stmt_modification->bind_param(
            "sisi",
            $numero_poste,
            $id_domaine,
            $statut,
            $id_poste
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

        $id_poste = (int)($_POST["id_poste"] ?? 0);

        if ($id_poste <= 0) {
            die("Poste invalide.");
        }

        $nouveau_statut =
            ($action === "desactiver")
            ? "inactif"
            : "actif";

        $sql_statut = "UPDATE postes
                       SET statut = ?
                       WHERE id_poste = ?";

        $stmt_statut = $connexion->prepare($sql_statut);
        $stmt_statut->bind_param(
            "si",
            $nouveau_statut,
            $id_poste
        );
        $stmt_statut->execute();

        header("Location: lister.php");
        exit;
    }
}


/*
=========================================================
 RÉCUPÉRATION DES POSTES
=========================================================
*/

$sql_postes = "SELECT
                    p.id_poste,
                    p.numero_poste,
                    p.id_domaine,
                    p.statut,
                    d.nom_domaine
               FROM postes AS p
               INNER JOIN domaines AS d
                    ON p.id_domaine = d.id_domaine
               ORDER BY p.id_poste DESC";

$resultat_postes = $connexion->query($sql_postes);


/*
=========================================================
 RÉCUPÉRATION DES DOMAINES
=========================================================
*/

$sql_domaines = "SELECT
                    id_domaine,
                    nom_domaine,
                    statut
                 FROM domaines
                 ORDER BY nom_domaine ASC";

$resultat_domaines = $connexion->query($sql_domaines);

?>

<!DOCTYPE html>
<html lang="fr">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Postes - Parc Informatique</title>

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

            <a href="lister.php" class="sidebar-item active">
                <span class="material-symbols-outlined">computer</span>
                <span>Postes</span>
            </a>

            <a href="../domaines/lister.php" class="sidebar-item">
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
                    Postes
                </h1>

            </div>


            <div class="search">

                <span class="material-symbols-outlined">
                    search
                </span>

                <input
                    type="search"
                    id="recherchePoste"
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
                        Gestion des postes
                    </h2>

                    <p>
                        Gérez les postes associés aux différents domaines.
                    </p>

                </div>


                <button
                    type="button"
                    class="btn btn-primary"
                    onclick="ouvrirModal('modalAjouterPoste')"
                >

                    <span class="material-symbols-outlined">
                        add
                    </span>

                    Ajouter un poste

                </button>

            </div>


            <!-- =================================================
                 BLOCS DES POSTES
            ================================================== -->

            <div class="cards-grid" id="listePostes">

                <?php if ($resultat_postes->num_rows > 0): ?>

                    <?php while ($poste = $resultat_postes->fetch_assoc()): ?>

                        <article
                            class="card poste-card"
                            data-recherche="<?= htmlspecialchars(
                                strtolower(
                                    $poste["numero_poste"] . " " .
                                    $poste["nom_domaine"] . " " .
                                    $poste["statut"]
                                ),
                                ENT_QUOTES,
                                "UTF-8"
                            ) ?>"
                        >

                            <div class="card-header">

                                <div>

                                    <h3>
                                        Poste
                                        <?= htmlspecialchars(
                                            $poste["numero_poste"],
                                            ENT_QUOTES,
                                            "UTF-8"
                                        ) ?>
                                    </h3>

                                    <p>
                                        Domaine :
                                        <?= htmlspecialchars(
                                            $poste["nom_domaine"],
                                            ENT_QUOTES,
                                            "UTF-8"
                                        ) ?>
                                    </p>

                                </div>


                                <span class="badge
                                    <?= strtolower($poste["statut"]) === "actif"
                                        ? "badge-success"
                                        : "badge-warning" ?>"
                                >

                                    <?= htmlspecialchars(
                                        $poste["statut"],
                                        ENT_QUOTES,
                                        "UTF-8"
                                    ) ?>

                                </span>

                            </div>


                            <div class="card-body">

                                <div class="card-info">

                                    <span class="material-symbols-outlined">
                                        domain
                                    </span>

                                    <span>
                                        Domaine :
                                        <?= htmlspecialchars(
                                            $poste["nom_domaine"],
                                            ENT_QUOTES,
                                            "UTF-8"
                                        ) ?>
                                    </span>

                                </div>


                                <div class="card-info">

                                    <span class="material-symbols-outlined">
                                        computer
                                    </span>

                                    <span>
                                        Numéro :
                                        <?= htmlspecialchars(
                                            $poste["numero_poste"],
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
                                    onclick='ouvrirModifierPoste(
                                        <?= json_encode(
                                            $poste,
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


                                <?php if (strtolower($poste["statut"]) === "actif"): ?>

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
                                            name="id_poste"
                                            value="<?= (int)$poste["id_poste"] ?>"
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
                                            name="id_poste"
                                            value="<?= (int)$poste["id_poste"] ?>"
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

                    <p id="aucunPoste">
                        Aucun poste enregistré.
                    </p>

                <?php endif; ?>

            </div>

        </section>

    </main>

</div>


<!-- =========================================================
     MODAL AJOUT
========================================================== -->

<div class="modal-overlay" id="modalAjouterPoste" style="display: none;">

    <div class="modal">

        <div class="modal-header">

            <h2>
                Ajouter un poste
            </h2>

            <button
                type="button"
                class="modal-close"
                onclick="fermerModal('modalAjouterPoste')"
            >

                <span class="material-symbols-outlined">
                    close
                </span>

            </button>

        </div>


        <form method="POST">

            <div class="modal-body">

                <div class="form-group">

                    <label for="ajouter_numero_poste">
                        Numéro du poste
                    </label>

                    <input
                        type="text"
                        id="ajouter_numero_poste"
                        name="numero_poste"
                        maxlength="50"
                        required
                    >

                </div>


                <div class="form-group">

                    <label for="ajouter_id_domaine">
                        Domaine
                    </label>

                    <select
                        id="ajouter_id_domaine"
                        name="id_domaine"
                        required
                    >

                        <option value="">
                            Sélectionner un domaine
                        </option>

                        <?php
                        $resultat_domaines->data_seek(0);

                        while ($domaine = $resultat_domaines->fetch_assoc()):

                            if (strtolower($domaine["statut"]) !== "actif") {
                                continue;
                            }
                        ?>

                            <option
                                value="<?= (int)$domaine["id_domaine"] ?>"
                            >

                                <?= htmlspecialchars(
                                    $domaine["nom_domaine"],
                                    ENT_QUOTES,
                                    "UTF-8"
                                ) ?>

                            </option>

                        <?php endwhile; ?>

                    </select>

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
                    onclick="fermerModal('modalAjouterPoste')"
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

<div class="modal-overlay" id="modalModifierPoste" style="display: none;">

    <div class="modal">

        <div class="modal-header">

            <h2>
                Modifier un poste
            </h2>

            <button
                type="button"
                class="modal-close"
                onclick="fermerModal('modalModifierPoste')"
            >

                <span class="material-symbols-outlined">
                    close
                </span>

            </button>

        </div>


        <form method="POST">

            <input
                type="hidden"
                id="modifier_id_poste"
                name="id_poste"
            >


            <div class="modal-body">

                <div class="form-group">

                    <label for="modifier_numero_poste">
                        Numéro du poste
                    </label>

                    <input
                        type="text"
                        id="modifier_numero_poste"
                        name="numero_poste"
                        maxlength="50"
                        required
                    >

                </div>


                <div class="form-group">

                    <label for="modifier_id_domaine">
                        Domaine
                    </label>

                    <select
                        id="modifier_id_domaine"
                        name="id_domaine"
                        required
                    >

                        <option value="">
                            Sélectionner un domaine
                        </option>

                        <?php
                        $resultat_domaines->data_seek(0);

                        while ($domaine = $resultat_domaines->fetch_assoc()):
                        ?>

                            <option
                                value="<?= (int)$domaine["id_domaine"] ?>"
                            >

                                <?= htmlspecialchars(
                                    $domaine["nom_domaine"],
                                    ENT_QUOTES,
                                    "UTF-8"
                                ) ?>

                                <?php if (strtolower($domaine["statut"]) !== "actif"): ?>
                                    (Inactif)
                                <?php endif; ?>

                            </option>

                        <?php endwhile; ?>

                    </select>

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
                    onclick="fermerModal('modalModifierPoste')"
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
 OUVERTURE DU MODAL DE MODIFICATION
=========================================================
*/

function ouvrirModifierPoste(poste) {

    document.getElementById("modifier_id_poste").value =
        poste.id_poste;

    document.getElementById("modifier_numero_poste").value =
        poste.numero_poste;

    document.getElementById("modifier_id_domaine").value =
        poste.id_domaine;

    document.getElementById("modifier_statut").value =
        poste.statut;

    ouvrirModal("modalModifierPoste");
}


/*
=========================================================
 RECHERCHE SIMPLE
=========================================================
*/

const recherchePoste =
    document.getElementById("recherchePoste");

const effacerRecherche =
    document.getElementById("effacerRecherche");

const postes =
    document.querySelectorAll(".poste-card");


if (recherchePoste) {

    recherchePoste.addEventListener("input", function () {

        const recherche =
            this.value.trim().toLowerCase();

        postes.forEach(function (poste) {

            const texte =
                poste.dataset.recherche;

            poste.style.display =
                texte.includes(recherche)
                    ? ""
                    : "none";

        });

    });

}


if (effacerRecherche) {

    effacerRecherche.addEventListener("click", function () {

        recherchePoste.value = "";

        postes.forEach(function (poste) {
            poste.style.display = "";
        });

        recherchePoste.focus();

    });

}


/*
=========================================================
 CONFIRMATION DE DÉSACTIVATION
=========================================================
*/

function confirmerDesactivation() {

    return confirm(
        "Voulez-vous vraiment désactiver ce poste ?"
    );

}


/*
=========================================================
 FERMETURE AVEC ESC
=========================================================
*/

document.addEventListener("keydown", function (event) {

    if (event.key === "Escape") {

        fermerModal("modalAjouterPoste");
        fermerModal("modalModifierPoste");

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
