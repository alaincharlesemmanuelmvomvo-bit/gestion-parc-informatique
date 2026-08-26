<?php

require_once "../config/connexion.php";

/*
=========================================================
 TRAITEMENT DES ACTIONS
 AJOUT / MODIFICATION / SUPPRESSION
=========================================================
*/

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $action = $_POST["action"] ?? "";

    /*
    =====================================================
    AJOUT D'UNE SORTIE
    =====================================================
    */

    if ($action === "ajouter") {

        $date_sortie = trim($_POST["date_sortie"] ?? "");
        $motif = trim($_POST["motif"] ?? "");
        $statut = trim($_POST["statut"] ?? "");
        $code_inventaire = trim($_POST["code_inventaire"] ?? "");
        $quantite = (int)($_POST["quantite"] ?? 0);

        if (
            empty($date_sortie) ||
            empty($motif) ||
            empty($statut) ||
            empty($code_inventaire) ||
            $quantite <= 0
        ) {
            die("Veuillez remplir tous les champs obligatoires.");
        }

        /*
        On identifie le matériel uniquement avec son
        code inventaire.
        */

        $sql_materiel = "SELECT id_materiel, statut
                         FROM materiels
                         WHERE code_inventaire = ?";

        $stmt_materiel = $connexion->prepare($sql_materiel);
        $stmt_materiel->bind_param("s", $code_inventaire);
        $stmt_materiel->execute();

        $resultat_materiel = $stmt_materiel->get_result();

        if ($resultat_materiel->num_rows === 0) {
            die("Ce matériel n'existe pas.");
        }

        $materiel = $resultat_materiel->fetch_assoc();

        $id_materiel = (int)$materiel["id_materiel"];
        $statut_materiel = $materiel["statut"];

        /*
        Une sortie concerne un matériel disponible.
        Un matériel déjà en panne ou hors service ne doit
        pas être sorti.
        */

        if (
            $statut_materiel === "En panne" ||
            $statut_materiel === "Hors service"
        ) {
            die("Ce matériel ne peut pas être sorti du parc.");
        }

        /*
        Une sortie est créée avant son détail.
        On utilise une transaction afin que la sortie et
        son détail soient créés ensemble.
        */

        $connexion->begin_transaction();

        try {

            $sql_sortie = "INSERT INTO sorties
                           (date_sortie, motif, statut)
                           VALUES (?, ?, ?)";

            $stmt_sortie = $connexion->prepare($sql_sortie);
            $stmt_sortie->bind_param(
                "sss",
                $date_sortie,
                $motif,
                $statut
            );
            $stmt_sortie->execute();

            $id_sortie = $connexion->insert_id;

            $sql_detail = "INSERT INTO details_sortie
                           (id_sortie, id_materiel, quantite)
                           VALUES (?, ?, ?)";

            $stmt_detail = $connexion->prepare($sql_detail);
            $stmt_detail->bind_param(
                "iii",
                $id_sortie,
                $id_materiel,
                $quantite
            );
            $stmt_detail->execute();

            /*
            Une sortie validée signifie que le matériel quitte
            définitivement le parc.
            */

            if ($statut === "Validée") {

                $nouveau_statut = "Hors service";

                $sql_maj_materiel = "UPDATE materiels
                                     SET statut = ?
                                     WHERE id_materiel = ?";

                $stmt_maj_materiel = $connexion->prepare($sql_maj_materiel);
                $stmt_maj_materiel->bind_param(
                    "si",
                    $nouveau_statut,
                    $id_materiel
                );
                $stmt_maj_materiel->execute();
            }

            $connexion->commit();

            header("Location: lister.php");
            exit;

        } catch (Throwable $e) {

            $connexion->rollback();

            die("Erreur lors de l'enregistrement de la sortie.");
        }
    }


    /*
    =====================================================
    MODIFICATION D'UNE SORTIE
    =====================================================
    */

    if ($action === "modifier") {

        $id_sortie = (int)($_POST["id_sortie"] ?? 0);
        $date_sortie = trim($_POST["date_sortie"] ?? "");
        $motif = trim($_POST["motif"] ?? "");
        $statut = trim($_POST["statut"] ?? "");

        if (
            $id_sortie <= 0 ||
            empty($date_sortie) ||
            empty($motif) ||
            empty($statut)
        ) {
            die("Veuillez remplir tous les champs obligatoires.");
        }

        $sql_sortie = "SELECT statut
                       FROM sorties
                       WHERE id_sortie = ?";

        $stmt_sortie = $connexion->prepare($sql_sortie);
        $stmt_sortie->bind_param("i", $id_sortie);
        $stmt_sortie->execute();

        $resultat_sortie = $stmt_sortie->get_result();

        if ($resultat_sortie->num_rows === 0) {
            die("Cette sortie n'existe pas.");
        }

        $ancienne_sortie = $resultat_sortie->fetch_assoc();
        $ancien_statut = $ancienne_sortie["statut"];

        /*
        Récupération du matériel associé à la sortie.
        */

        $sql_detail = "SELECT id_materiel
                       FROM details_sortie
                       WHERE id_sortie = ?
                       LIMIT 1";

        $stmt_detail = $connexion->prepare($sql_detail);
        $stmt_detail->bind_param("i", $id_sortie);
        $stmt_detail->execute();

        $resultat_detail = $stmt_detail->get_result();

        if ($resultat_detail->num_rows === 0) {
            die("Aucun matériel n'est associé à cette sortie.");
        }

        $detail = $resultat_detail->fetch_assoc();
        $id_materiel = (int)$detail["id_materiel"];


        $connexion->begin_transaction();

        try {

            $sql_modification = "UPDATE sorties
                                 SET date_sortie = ?,
                                     motif = ?,
                                     statut = ?
                                 WHERE id_sortie = ?";

            $stmt_modification = $connexion->prepare($sql_modification);
            $stmt_modification->bind_param(
                "sssi",
                $date_sortie,
                $motif,
                $statut,
                $id_sortie
            );
            $stmt_modification->execute();


            /*
            Si la sortie passe à Validée :
            le matériel quitte le parc.
            */

            if ($statut === "Validée") {

                $nouveau_statut = "Hors service";

                $sql_maj_materiel = "UPDATE materiels
                                     SET statut = ?
                                     WHERE id_materiel = ?";

                $stmt_maj_materiel = $connexion->prepare($sql_maj_materiel);
                $stmt_maj_materiel->bind_param(
                    "si",
                    $nouveau_statut,
                    $id_materiel
                );
                $stmt_maj_materiel->execute();
            }


            /*
            Si la sortie est annulée et qu'elle était auparavant
            validée, on remet le matériel en service.
            */

            if (
                $statut === "Annulée" &&
                $ancien_statut === "Validée"
            ) {

                $nouveau_statut = "En service";

                $sql_maj_materiel = "UPDATE materiels
                                     SET statut = ?
                                     WHERE id_materiel = ?";

                $stmt_maj_materiel = $connexion->prepare($sql_maj_materiel);
                $stmt_maj_materiel->bind_param(
                    "si",
                    $nouveau_statut,
                    $id_materiel
                );
                $stmt_maj_materiel->execute();
            }

            $connexion->commit();

            header("Location: lister.php");
            exit;

        } catch (Throwable $e) {

            $connexion->rollback();

            die("Erreur lors de la modification de la sortie.");
        }
    }


    /*
    =====================================================
    SUPPRESSION D'UNE SORTIE
    =====================================================
    */

    if ($action === "supprimer") {

        $id_sortie = (int)($_POST["id_sortie"] ?? 0);

        if ($id_sortie <= 0) {
            die("Sortie invalide.");
        }

        /*
        On récupère le statut et le matériel avant suppression.
        */

        $sql_sortie = "SELECT statut
                       FROM sorties
                       WHERE id_sortie = ?";

        $stmt_sortie = $connexion->prepare($sql_sortie);
        $stmt_sortie->bind_param("i", $id_sortie);
        $stmt_sortie->execute();

        $resultat_sortie = $stmt_sortie->get_result();

        if ($resultat_sortie->num_rows === 0) {
            die("Cette sortie n'existe pas.");
        }

        $sortie = $resultat_sortie->fetch_assoc();

        $sql_detail = "SELECT id_materiel
                       FROM details_sortie
                       WHERE id_sortie = ?
                       LIMIT 1";

        $stmt_detail = $connexion->prepare($sql_detail);
        $stmt_detail->bind_param("i", $id_sortie);
        $stmt_detail->execute();

        $resultat_detail = $stmt_detail->get_result();

        $id_materiel = null;

        if ($resultat_detail->num_rows > 0) {
            $detail = $resultat_detail->fetch_assoc();
            $id_materiel = (int)$detail["id_materiel"];
        }

        $connexion->begin_transaction();

        try {

            /*
            Si la sortie supprimée était validée, le matériel
            redevient disponible dans le parc.
            */

            if (
                $sortie["statut"] === "Validée" &&
                $id_materiel !== null
            ) {

                $nouveau_statut = "En service";

                $sql_maj_materiel = "UPDATE materiels
                                     SET statut = ?
                                     WHERE id_materiel = ?";

                $stmt_maj_materiel = $connexion->prepare($sql_maj_materiel);
                $stmt_maj_materiel->bind_param(
                    "si",
                    $nouveau_statut,
                    $id_materiel
                );
                $stmt_maj_materiel->execute();
            }


            /*
            Les détails sont supprimés automatiquement grâce
            à ON DELETE CASCADE.
            */

            $sql_suppression = "DELETE FROM sorties
                                WHERE id_sortie = ?";

            $stmt_suppression = $connexion->prepare($sql_suppression);
            $stmt_suppression->bind_param("i", $id_sortie);
            $stmt_suppression->execute();

            $connexion->commit();

            header("Location: lister.php");
            exit;

        } catch (Throwable $e) {

            $connexion->rollback();

            die("Erreur lors de la suppression de la sortie.");
        }
    }
}


/*
=========================================================
RÉCUPÉRATION DES SORTIES
=========================================================
*/

$sql_sorties = "SELECT
                    s.id_sortie,
                    s.date_sortie,
                    s.motif,
                    s.statut,
                    COUNT(ds.id_detail_sortie) AS nombre_details
                FROM sorties AS s
                LEFT JOIN details_sortie AS ds
                    ON s.id_sortie = ds.id_sortie
                GROUP BY
                    s.id_sortie,
                    s.date_sortie,
                    s.motif,
                    s.statut
                ORDER BY s.id_sortie DESC";

$resultat_sorties = $connexion->query($sql_sorties);


/*
=========================================================
RÉCUPÉRATION DES MATÉRIELS DISPONIBLES
=========================================================
*/

$sql_materiels = "SELECT
                    id_materiel,
                    code_inventaire,
                    numero_serie,
                    statut
                  FROM materiels
                  WHERE statut NOT IN ('En panne', 'Hors service')
                  ORDER BY code_inventaire ASC";

$resultat_materiels = $connexion->query($sql_materiels);

?>

<!DOCTYPE html>
<html lang="fr">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Sorties - Parc Informatique</title>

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

            <a href="../sorties/lister.php" class="sidebar-item active">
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
                    Sorties
                </h1>

            </div>


            <div class="search">

                <span class="material-symbols-outlined">
                    search
                </span>

                <input
                    type="search"
                    id="rechercheSortie"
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
                        Gestion des sorties
                    </h2>

                    <p>
                        Gérez les matériels sortant du parc informatique.
                    </p>

                </div>


                <button
                    type="button"
                    class="btn btn-primary"
                    onclick="ouvrirModal('modalAjouterSortie')"
                >

                    <span class="material-symbols-outlined">
                        add
                    </span>

                    Ajouter une sortie

                </button>

            </div>


            <!-- =================================================
                 BLOCS DES SORTIES
            ================================================== -->

            <div class="cards-grid" id="listeSorties">

                <?php if ($resultat_sorties->num_rows > 0): ?>

                    <?php while ($sortie = $resultat_sorties->fetch_assoc()): ?>

                        <article
                            class="card sortie-card"
                            data-recherche="<?= htmlspecialchars(
                                strtolower(
                                    $sortie["motif"] . " " .
                                    $sortie["date_sortie"] . " " .
                                    $sortie["statut"]
                                ),
                                ENT_QUOTES,
                                "UTF-8"
                            ) ?>"
                        >

                            <div class="card-header">

                                <div>

                                    <h3>
                                        Sortie #<?= (int)$sortie["id_sortie"] ?>
                                    </h3>

                                    <p>
                                        <?= htmlspecialchars(
                                            $sortie["motif"],
                                            ENT_QUOTES,
                                            "UTF-8"
                                        ) ?>
                                    </p>

                                </div>


                                <span class="badge
                                    <?= $sortie["statut"] === "Validée"
                                        ? "badge-success"
                                        : "badge-warning" ?>"
                                >

                                    <?= htmlspecialchars(
                                        $sortie["statut"],
                                        ENT_QUOTES,
                                        "UTF-8"
                                    ) ?>

                                </span>

                            </div>


                            <div class="card-body">

                                <div class="card-info">

                                    <span class="material-symbols-outlined">
                                        calendar_month
                                    </span>

                                    <span>
                                        <?= htmlspecialchars(
                                            $sortie["date_sortie"],
                                            ENT_QUOTES,
                                            "UTF-8"
                                        ) ?>
                                    </span>

                                </div>


                                <div class="card-info">

                                    <span class="material-symbols-outlined">
                                        devices
                                    </span>

                                    <span>
                                        <?= (int)$sortie["nombre_details"] ?>
                                        matériel(s)
                                    </span>

                                </div>

                            </div>


                            <div class="card-footer">

                                <button
                                    type="button"
                                    class="btn btn-secondary"
                                    onclick="ouvrirDetailsSortie(<?= (int)$sortie['id_sortie'] ?>)"
                                >

                                    <span class="material-symbols-outlined">
                                        visibility
                                    </span>

                                    Détails

                                </button>


                                <button
                                    type="button"
                                    class="btn btn-secondary"
                                    onclick='ouvrirModifierSortie(
                                        <?= json_encode(
                                            $sortie,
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


                                <form
                                    method="POST"
                                    onsubmit="return confirmerSuppressionSortie();"
                                >

                                    <input
                                        type="hidden"
                                        name="action"
                                        value="supprimer"
                                    >

                                    <input
                                        type="hidden"
                                        name="id_sortie"
                                        value="<?= (int)$sortie["id_sortie"] ?>"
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

                        </article>

                    <?php endwhile; ?>

                <?php else: ?>

                    <p id="aucuneSortie">
                        Aucune sortie enregistrée.
                    </p>

                <?php endif; ?>

            </div>

        </section>

    </main>

</div>


<!-- =========================================================
     MODAL AJOUT
========================================================== -->

<div class="modal-overlay" id="modalAjouterSortie" style="display: none;">

    <div class="modal">

        <div class="modal-header">

            <h2>
                Ajouter une sortie
            </h2>

            <button
                type="button"
                class="modal-close"
                onclick="fermerModal('modalAjouterSortie')"
            >

                <span class="material-symbols-outlined">
                    close
                </span>

            </button>

        </div>


        <form method="POST">

            <div class="modal-body">

                <div class="form-group">

                    <label for="date_sortie">
                        Date de sortie
                    </label>

                    <input
                        type="date"
                        id="date_sortie"
                        name="date_sortie"
                        required
                    >

                </div>


                <div class="form-group">

                    <label for="motif">
                        Motif
                    </label>

                    <input
                        type="text"
                        id="motif"
                        name="motif"
                        maxlength="150"
                        required
                    >

                </div>


                <div class="form-group">

                    <label for="code_inventaire">
                        Code inventaire
                    </label>

                    <input
                        type="text"
                        id="code_inventaire"
                        name="code_inventaire"
                        style="text-transform: uppercase;"
                        placeholder="Ex : APP-208"
                        required
                    >

                </div>


                <div class="form-group">

                    <label for="quantite">
                        Quantité
                    </label>

                    <input
                        type="number"
                        id="quantite"
                        name="quantite"
                        min="1"
                        value="1"
                        required
                    >

                </div>


                <div class="form-group">

                    <label for="statut">
                        Statut
                    </label>

                    <select
                        id="statut"
                        name="statut"
                        required
                    >

                        <option value="Validée">
                            Validée
                        </option>

                        <option value="Annulée">
                            Annulée
                        </option>

                    </select>

                </div>

            </div>


            <div class="modal-footer">

                <button
                    type="button"
                    class="btn btn-secondary"
                    onclick="fermerModal('modalAjouterSortie')"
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

<div class="modal-overlay" id="modalModifierSortie" style="display: none;">

    <div class="modal">

        <div class="modal-header">

            <h2>
                Modifier une sortie
            </h2>

            <button
                type="button"
                class="modal-close"
                onclick="fermerModal('modalModifierSortie')"
            >

                <span class="material-symbols-outlined">
                    close
                </span>

            </button>

        </div>


        <form method="POST">

            <input
                type="hidden"
                id="modifier_id_sortie"
                name="id_sortie"
            >


            <div class="modal-body">

                <div class="form-group">

                    <label for="modifier_date_sortie">
                        Date de sortie
                    </label>

                    <input
                        type="date"
                        id="modifier_date_sortie"
                        name="date_sortie"
                        required
                    >

                </div>


                <div class="form-group">

                    <label for="modifier_motif">
                        Motif
                    </label>

                    <input
                        type="text"
                        id="modifier_motif"
                        name="motif"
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

                        <option value="Validée">
                            Validée
                        </option>

                        <option value="Annulée">
                            Annulée
                        </option>

                    </select>

                </div>

            </div>


            <div class="modal-footer">

                <button
                    type="button"
                    class="btn btn-secondary"
                    onclick="fermerModal('modalModifierSortie')"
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
     MODAL DETAILS
========================================================== -->

<div class="modal-overlay" id="modalDetailsSortie" style="display: none;">

    <div class="modal">

        <div class="modal-header">

            <h2>
                Détails de la sortie
            </h2>

            <button
                type="button"
                class="modal-close"
                onclick="fermerModal('modalDetailsSortie')"
            >

                <span class="material-symbols-outlined">
                    close
                </span>

            </button>

        </div>


        <div class="modal-body" id="contenuDetailsSortie">

            <p>
                Chargement des détails...
            </p>

        </div>


        <div class="modal-footer">

            <button
                type="button"
                class="btn btn-secondary"
                onclick="fermerModal('modalDetailsSortie')"
            >
                Fermer
            </button>

        </div>

    </div>

</div>


<script>

/*
=========================================================
 OUVERTURE D'UN MODAL
=========================================================
*/

function ouvrirModal(idModal) {

    document.getElementById(idModal).style.display = 'flex';
}


/*
=========================================================
 FERMETURE D'UN MODAL
=========================================================
*/

function fermerModal(idModal) {

    document.getElementById(idModal).style.display = 'none';
}


/*
=========================================================
 MODIFICATION
=========================================================
*/

function ouvrirModifierSortie(sortie) {

    document.getElementById("modifier_id_sortie").value =
        sortie.id_sortie;

    document.getElementById("modifier_date_sortie").value =
        sortie.date_sortie;

    document.getElementById("modifier_motif").value =
        sortie.motif;

    document.getElementById("modifier_statut").value =
        sortie.statut;

    ouvrirModal("modalModifierSortie");
}


/*
=========================================================
 DÉTAILS
=========================================================
*/

function ouvrirDetailsSortie(idSortie) {

    const contenu =
        document.getElementById("contenuDetailsSortie");

    contenu.innerHTML =
        "<p>Les détails de la sortie #" +
        idSortie +
        " seront chargés ici.</p>";

    ouvrirModal("modalDetailsSortie");
}


/*
=========================================================
 RECHERCHE
=========================================================
*/

const rechercheSortie =
    document.getElementById("rechercheSortie");

const effacerRecherche =
    document.getElementById("effacerRecherche");

const sorties =
    document.querySelectorAll(".sortie-card");


if (rechercheSortie) {

    rechercheSortie.addEventListener("input", function () {

        const recherche =
            this.value.trim().toLowerCase();

        sorties.forEach(function (sortie) {

            const texte =
                sortie.dataset.recherche;

            sortie.style.display =
                texte.includes(recherche)
                    ? ""
                    : "none";

        });

    });

}


/*
=========================================================
 EFFACER LA RECHERCHE
=========================================================
*/

if (effacerRecherche) {

    effacerRecherche.addEventListener("click", function () {

        rechercheSortie.value = "";

        sorties.forEach(function (sortie) {
            sortie.style.display = "";
        });

        rechercheSortie.focus();

    });

}


/*
=========================================================
 CONFIRMATION DE SUPPRESSION
=========================================================
*/

function confirmerSuppressionSortie() {

    return confirm(
        "Voulez-vous vraiment supprimer cette sortie ?"
    );

}


/*
=========================================================
 FERMETURE AVEC ECHAP
=========================================================
*/

document.addEventListener("keydown", function (event) {

    if (event.key === "Escape") {

        fermerModal("modalAjouterSortie");
        fermerModal("modalModifierSortie");
        fermerModal("modalDetailsSortie");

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
