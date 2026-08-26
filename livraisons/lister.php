
<?php

require_once "../config/connexion.php";


/* =========================================================
   TRAITEMENT DES ACTIONS
   ========================================================= */

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $action = $_POST['action'] ?? '';


    /* =====================================================
       AJOUT D'UNE LIVRAISON
       ===================================================== */

    if ($action == 'ajouter') {

        $id_fournisseur = $_POST['id_fournisseur'] ?? '';
        $numero_livraison = trim($_POST['numero_livraison'] ?? '');
        $date_livraison = $_POST['date_livraison'] ?? '';
        $statut = $_POST['statut'] ?? 'En cours';

        if (
            empty($id_fournisseur) ||
            empty($numero_livraison) ||
            empty($date_livraison) ||
            empty($statut)
        ) {
            die("Veuillez remplir tous les champs obligatoires.");
        }


        if ($statut != "En cours" && $statut != "Livré") {
            die("Statut de livraison invalide.");
        }


        /* Vérifier que le fournisseur existe */

        $sql_fournisseur = "
            SELECT id_fournisseur
            FROM fournisseurs
            WHERE id_fournisseur = ?
        ";

        $statement_fournisseur = $connexion->prepare($sql_fournisseur);

        $statement_fournisseur->bind_param(
            "i",
            $id_fournisseur
        );

        $statement_fournisseur->execute();

        $resultat_fournisseur =
            $statement_fournisseur->get_result();

        if ($resultat_fournisseur->num_rows == 0) {
            die("Ce fournisseur n'existe pas.");
        }


        /* Vérifier l'unicité du numéro de livraison */

        $sql_numero = "
            SELECT id_livraison
            FROM livraisons
            WHERE numero_livraison = ?
        ";

        $statement_numero = $connexion->prepare($sql_numero);

        $statement_numero->bind_param(
            "s",
            $numero_livraison
        );

        $statement_numero->execute();

        $resultat_numero =
            $statement_numero->get_result();

        if ($resultat_numero->num_rows > 0) {
            die("Ce numéro de livraison existe déjà.");
        }


        /* Insertion */

        $sql_ajout = "
            INSERT INTO livraisons
            (
                id_fournisseur,
                numero_livraison,
                date_livraison,
                statut
            )
            VALUES (?, ?, ?, ?)
        ";

        $statement_ajout = $connexion->prepare($sql_ajout);

        $statement_ajout->bind_param(
            "isss",
            $id_fournisseur,
            $numero_livraison,
            $date_livraison,
            $statut
        );

        $statement_ajout->execute();


        $id_livraison = $connexion->insert_id;


        /*
         * Les détails sont ajoutés séparément.
         * Pour cette première étape, la livraison est créée.
         */


        header("Location: lister.php");
        exit;
    }


    /* =====================================================
       MODIFICATION D'UNE LIVRAISON
       ===================================================== */

    if ($action == 'modifier') {

        $id_livraison = $_POST['id_livraison'] ?? '';
        $id_fournisseur = $_POST['id_fournisseur'] ?? '';
        $numero_livraison = trim($_POST['numero_livraison'] ?? '');
        $date_livraison = $_POST['date_livraison'] ?? '';
        $statut = $_POST['statut'] ?? '';


        if (
            empty($id_livraison) ||
            empty($id_fournisseur) ||
            empty($numero_livraison) ||
            empty($date_livraison) ||
            empty($statut)
        ) {
            die("Veuillez remplir tous les champs obligatoires.");
        }


        if ($statut != "En cours" && $statut != "Livré") {
            die("Statut de livraison invalide.");
        }


        /* Vérifier la livraison */

        $sql_livraison = "
            SELECT id_livraison
            FROM livraisons
            WHERE id_livraison = ?
        ";

        $statement_livraison =
            $connexion->prepare($sql_livraison);

        $statement_livraison->bind_param(
            "i",
            $id_livraison
        );

        $statement_livraison->execute();

        $resultat_livraison =
            $statement_livraison->get_result();

        if ($resultat_livraison->num_rows == 0) {
            die("Cette livraison n'existe pas.");
        }


        /* Vérifier le numéro */

        $sql_numero = "
            SELECT id_livraison
            FROM livraisons
            WHERE numero_livraison = ?
            AND id_livraison != ?
        ";

        $statement_numero =
            $connexion->prepare($sql_numero);

        $statement_numero->bind_param(
            "si",
            $numero_livraison,
            $id_livraison
        );

        $statement_numero->execute();

        $resultat_numero =
            $statement_numero->get_result();

        if ($resultat_numero->num_rows > 0) {
            die("Ce numéro de livraison existe déjà.");
        }


        /* Vérifier le fournisseur */

        $sql_fournisseur = "
            SELECT id_fournisseur
            FROM fournisseurs
            WHERE id_fournisseur = ?
        ";

        $statement_fournisseur =
            $connexion->prepare($sql_fournisseur);

        $statement_fournisseur->bind_param(
            "i",
            $id_fournisseur
        );

        $statement_fournisseur->execute();

        $resultat_fournisseur =
            $statement_fournisseur->get_result();

        if ($resultat_fournisseur->num_rows == 0) {
            die("Ce fournisseur n'existe pas.");
        }


        /*
         * Si on passe à Livré,
         * vérifier que tous les détails possèdent
         * un matériel.
         */

        if ($statut == "Livré") {

            $sql_details_non_livres = "
                SELECT id_detail_livraison
                FROM details_livraison
                WHERE id_livraison = ?
                AND id_materiel IS NULL
            ";

            $statement_details_non_livres =
                $connexion->prepare(
                    $sql_details_non_livres
                );

            $statement_details_non_livres->bind_param(
                "i",
                $id_livraison
            );

            $statement_details_non_livres->execute();

            $resultat_details_non_livres =
                $statement_details_non_livres->get_result();

            if ($resultat_details_non_livres->num_rows > 0) {

                die(
                    "Impossible de passer cette livraison à Livré : " .
                    "tous les détails doivent avoir un matériel associé."
                );
            }
        }


        /* Modification */

        $sql_modification = "
            UPDATE livraisons
            SET id_fournisseur = ?,
                numero_livraison = ?,
                date_livraison = ?,
                statut = ?
            WHERE id_livraison = ?
        ";

        $statement_modification =
            $connexion->prepare($sql_modification);

        $statement_modification->bind_param(
            "isssi",
            $id_fournisseur,
            $numero_livraison,
            $date_livraison,
            $statut,
            $id_livraison
        );

        $statement_modification->execute();


        header("Location: lister.php");
        exit;
    }


    /* =====================================================
       AJOUT D'UN DETAIL DE LIVRAISON
       ===================================================== */

    if ($action == 'ajouter_detail') {

        $id_livraison = $_POST['id_livraison'] ?? '';
        $code_inventaire = trim(
            $_POST['code_inventaire'] ?? ''
        );
        $quantite = $_POST['quantite'] ?? 1;


        if (empty($id_livraison)) {
            die("Livraison invalide.");
        }


        if (!is_numeric($quantite) || $quantite < 1) {
            die("La quantité doit être supérieure ou égale à 1.");
        }


        /* Vérifier la livraison */

        $sql_livraison = "
            SELECT id_livraison, statut
            FROM livraisons
            WHERE id_livraison = ?
        ";

        $statement_livraison =
            $connexion->prepare($sql_livraison);

        $statement_livraison->bind_param(
            "i",
            $id_livraison
        );

        $statement_livraison->execute();

        $resultat_livraison =
            $statement_livraison->get_result();

        if ($resultat_livraison->num_rows == 0) {
            die("Cette livraison n'existe pas.");
        }


        $livraison = $resultat_livraison->fetch_assoc();


        if ($livraison['statut'] == "Livré") {
            die("Impossible d'ajouter un détail à une livraison déjà livrée.");
        }


        /*
         * Si aucun code n'est fourni,
         * le détail peut être créé avec id_materiel NULL.
         *
         * Cela permet de représenter un matériel
         * qui n'est pas encore reçu.
         */

        if (empty($code_inventaire)) {

            $id_materiel = null;
            $prix_unitaire = 0;

        } else {

            /*
             * Recherche UNIQUEMENT par code inventaire.
             */

            $sql_materiel = "
                SELECT id_materiel, prix_acquisition
                FROM materiels
                WHERE code_inventaire = ?
            ";

            $statement_materiel =
                $connexion->prepare($sql_materiel);

            $statement_materiel->bind_param(
                "s",
                $code_inventaire
            );

            $statement_materiel->execute();

            $resultat_materiel =
                $statement_materiel->get_result();

            if ($resultat_materiel->num_rows == 0) {
                die("Ce code inventaire ne correspond à aucun matériel.");
            }


            $materiel =
                $resultat_materiel->fetch_assoc();

            $id_materiel =
                $materiel['id_materiel'];

            /*
             * Le prix unitaire est AUTOMATIQUEMENT
             * celui du matériel.
             */

            $prix_unitaire =
                $materiel['prix_acquisition'];
        }


        /*
         * Insertion du détail.
         *
         * id_materiel peut être NULL.
         */

        $sql_detail = "
            INSERT INTO details_livraison
            (
                id_livraison,
                id_materiel,
                quantite,
                prix_unitaire
            )
            VALUES (?, ?, ?, ?)
        ";

        $statement_detail =
            $connexion->prepare($sql_detail);

        $statement_detail->bind_param(
            "iiid",
            $id_livraison,
            $id_materiel,
            $quantite,
            $prix_unitaire
        );

        $statement_detail->execute();


        header(
            "Location: lister.php?details=" .
            $id_livraison
        );

        exit;
    }


    /* =====================================================
       MODIFICATION D'UN DETAIL
       ===================================================== */

    if ($action == 'modifier_detail') {

        $id_detail_livraison =
            $_POST['id_detail_livraison'] ?? '';

        $code_inventaire =
            trim($_POST['code_inventaire'] ?? '');

        $quantite =
            $_POST['quantite'] ?? 1;


        if (empty($id_detail_livraison)) {
            die("Détail invalide.");
        }


        if (empty($code_inventaire)) {
            die("Le code inventaire est obligatoire pour modifier le matériel.");
        }


        if (!is_numeric($quantite) || $quantite < 1) {
            die("La quantité doit être supérieure ou égale à 1.");
        }


        /*
         * Identifier le matériel UNIQUEMENT
         * avec le code inventaire.
         */

        $sql_materiel = "
            SELECT id_materiel, prix_acquisition
            FROM materiels
            WHERE code_inventaire = ?
        ";

        $statement_materiel =
            $connexion->prepare($sql_materiel);

        $statement_materiel->bind_param(
            "s",
            $code_inventaire
        );

        $statement_materiel->execute();

        $resultat_materiel =
            $statement_materiel->get_result();

        if ($resultat_materiel->num_rows == 0) {
            die("Ce code inventaire ne correspond à aucun matériel.");
        }


        $materiel =
            $resultat_materiel->fetch_assoc();


        $id_materiel =
            $materiel['id_materiel'];

        $prix_unitaire =
            $materiel['prix_acquisition'];


        /*
         * Modification.
         */

        $sql_modification_detail = "
            UPDATE details_livraison
            SET id_materiel = ?,
                quantite = ?,
                prix_unitaire = ?
            WHERE id_detail_livraison = ?
        ";

        $statement_modification_detail =
            $connexion->prepare(
                $sql_modification_detail
            );

        $statement_modification_detail->bind_param(
            "iidi",
            $id_materiel,
            $quantite,
            $prix_unitaire,
            $id_detail_livraison
        );

        $statement_modification_detail->execute();


        header("Location: lister.php");
        exit;
    }


    /* =====================================================
       SUPPRESSION D'UN DETAIL
       ===================================================== */

    if ($action == 'supprimer_detail') {

        $id_detail_livraison =
            $_POST['id_detail_livraison'] ?? '';


        if (empty($id_detail_livraison)) {
            die("Détail invalide.");
        }


        $sql_suppression_detail = "
            DELETE FROM details_livraison
            WHERE id_detail_livraison = ?
        ";

        $statement_suppression_detail =
            $connexion->prepare(
                $sql_suppression_detail
            );

        $statement_suppression_detail->bind_param(
            "i",
            $id_detail_livraison
        );

        $statement_suppression_detail->execute();


        header("Location: lister.php");
        exit;
    }


    /* =====================================================
       SUPPRESSION D'UNE LIVRAISON
       ===================================================== */

    if ($action == 'supprimer') {

        $id_livraison =
            $_POST['id_livraison'] ?? '';


        if (empty($id_livraison)) {
            die("Livraison invalide.");
        }


        /*
         * Les détails sont supprimés automatiquement
         * grâce à ON DELETE CASCADE.
         */

        $sql_suppression = "
            DELETE FROM livraisons
            WHERE id_livraison = ?
        ";

        $statement_suppression =
            $connexion->prepare($sql_suppression);

        $statement_suppression->bind_param(
            "i",
            $id_livraison
        );

        $statement_suppression->execute();


        header("Location: lister.php");
        exit;
    }
}


/* =========================================================
   RÉCUPÉRATION DES LIVRAISONS
   ========================================================= */

$sql_liste_livraisons = "
    SELECT
        l.id_livraison,
        l.id_fournisseur,
        l.numero_livraison,
        l.date_livraison,
        l.statut,
        f.nom_fournisseur
    FROM livraisons AS l
    INNER JOIN fournisseurs AS f
        ON l.id_fournisseur = f.id_fournisseur
    ORDER BY l.date_livraison DESC
";

$resultat_liste_livraisons =
    $connexion->query($sql_liste_livraisons);


/* =========================================================
   RÉCUPÉRATION DES FOURNISSEURS
   ========================================================= */

$sql_fournisseurs = "
    SELECT
        id_fournisseur,
        nom_fournisseur
    FROM fournisseurs
    ORDER BY nom_fournisseur ASC
";

$resultat_fournisseurs =
    $connexion->query($sql_fournisseurs);


/* =========================================================
   LIVRAISON À CONSULTER
   ========================================================= */

$id_livraison_details =
    $_GET['details'] ?? null;

$resultat_details = null;

if (!empty($id_livraison_details)) {

    $sql_details = "
        SELECT
            d.id_detail_livraison,
            d.id_livraison,
            d.id_materiel,
            d.quantite,
            d.prix_unitaire,
            m.code_inventaire
        FROM details_livraison AS d
        LEFT JOIN materiels AS m
            ON d.id_materiel = m.id_materiel
        WHERE d.id_livraison = ?
        ORDER BY d.id_detail_livraison ASC
    ";

    $statement_details =
        $connexion->prepare($sql_details);

    $statement_details->bind_param(
        "i",
        $id_livraison_details
    );

    $statement_details->execute();

    $resultat_details =
        $statement_details->get_result();
}

?>

<!DOCTYPE html>
<html lang="fr">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Livraisons - Parc Informatique</title>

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

            <a
                href="../dashboard/dashboard.php"
                class="sidebar-item"
            >
                <span class="material-symbols-outlined">
                    dashboard
                </span>

                <span>
                    Dashboard
                </span>
            </a>


            <a
                href="../materiels/lister.php"
                class="sidebar-item"
            >
                <span class="material-symbols-outlined">
                    devices
                </span>

                <span>
                    Matériels
                </span>
            </a>


            <a
                href="../postes/lister.php"
                class="sidebar-item"
            >
                <span class="material-symbols-outlined">
                    computer
                </span>

                <span>
                    Postes
                </span>
            </a>


            <a
                href="../domaines/lister.php"
                class="sidebar-item"
            >
                <span class="material-symbols-outlined">
                    domain
                </span>

                <span>
                    Domaines
                </span>
            </a>


            <a
                href="../affectations/lister.php"
                class="sidebar-item"
            >
                <span class="material-symbols-outlined">
                    assignment_ind
                </span>

                <span>
                    Affectations
                </span>
            </a>


            <a
                href="lister.php"
                class="sidebar-item active"
            >
                <span class="material-symbols-outlined">
                    local_shipping
                </span>

                <span>
                    Livraisons
                </span>
            </a>


            <a
                href="../sorties/lister.php"
                class="sidebar-item"
            >
                <span class="material-symbols-outlined">
                    output
                </span>

                <span>
                    Sorties
                </span>
            </a>


            <a
                href="../interventions/lister.php"
                class="sidebar-item"
            >
                <span class="material-symbols-outlined">
                    build
                </span>

                <span>
                    Interventions
                </span>
            </a>


            <a
                href="../fournisseurs/lister.php"
                class="sidebar-item"
            >
                <span class="material-symbols-outlined">
                    business
                </span>

                <span>
                    Fournisseurs
                </span>
            </a>


            <a
                href="../entreprises/lister.php"
                class="sidebar-item"
            >
                <span class="material-symbols-outlined">
                    apartment
                </span>

                <span>
                    Entreprises
                </span>
            </a>

        </nav>


        <div class="sidebar-footer">

            <a
                href="../profil/lister.php"
                class="sidebar-item"
            >
                <span class="material-symbols-outlined">
                    person
                </span>

                <span>
                    Mon profil
                </span>
            </a>


            <a
                href="../deconnexion.php"
                class="sidebar-item"
            >
                <span class="material-symbols-outlined">
                    logout
                </span>

                <span>
                    Déconnexion
                </span>
            </a>


            <a
                href="../assistant/llama.php"
                class="sidebar-item"
            >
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


        <header class="topbar">

            <div class="topbar-title">

                <h1>
                    Livraisons
                </h1>

            </div>


            <div class="search">

                <span class="material-symbols-outlined">
                    search
                </span>

                <input
                    type="search"
                    id="rechercheLivraison"
                    placeholder="Rechercher..."
                >

                <button
                    type="button"
                    class="search-clear"
                    id="viderRecherche"
                >

                    <span class="material-symbols-outlined">
                        close
                    </span>

                </button>

            </div>

        </header>


        <section class="content">


            <!-- =================================================
                 EN-TÊTE
                 ================================================= -->

            <div class="page-header">

                <div>

                    <h2>
                        Suivi des livraisons
                    </h2>

                </div>


                <button
                    type="button"
                    class="btn btn-primary"
                    onclick="ouvrirModal('modalAjout')"
                >

                    <span class="material-symbols-outlined">
                        add
                    </span>

                    Ajouter une livraison

                </button>

            </div>


            <!-- =================================================
                 TABLEAU
                 ================================================= -->

            <div class="card">

                <div class="table-container">

                    <table id="tableLivraisons">

                        <thead>

                            <tr>

                                <th>
                                    Numéro de livraison
                                </th>

                                <th>
                                    Fournisseur
                                </th>

                                <th>
                                    Date de livraison
                                </th>

                                <th>
                                    Statut
                                </th>

                                <th>
                                    Actions
                                </th>

                            </tr>

                        </thead>


                        <tbody>

                        <?php while (
                            $l = $resultat_liste_livraisons->fetch_assoc()
                        ) { ?>

                            <tr
                                data-recherche="<?= htmlspecialchars(
                                    strtolower(
                                        $l['numero_livraison'] . ' ' .
                                        $l['nom_fournisseur'] . ' ' .
                                        $l['date_livraison'] . ' ' .
                                        $l['statut']
                                    )
                                ); ?>"
                            >

                                <td>

                                    <?= htmlspecialchars(
                                        $l["numero_livraison"]
                                    ); ?>

                                </td>


                                <td>

                                    <?= htmlspecialchars(
                                        $l["nom_fournisseur"]
                                    ); ?>

                                </td>


                                <td>

                                    <?= htmlspecialchars(
                                        $l["date_livraison"]
                                    ); ?>

                                </td>


                                <td>

                                    <span
                                        class="badge-<?php
                                            if (
                                                $l['statut'] == "Livré"
                                            ) {
                                                echo "success";
                                            } else {
                                                echo "warning";
                                            }
                                        ?>"
                                    >

                                        <?= htmlspecialchars(
                                            $l['statut']
                                        ); ?>

                                    </span>

                                </td>


                                <td>


                                    <a
                                        href="lister.php?details=<?= $l['id_livraison']; ?>"
                                        class="btn btn-secondary"
                                    >

                                        <span class="material-symbols-outlined">
                                            visibility
                                        </span>

                                        Détails

                                    </a>


                                    <button
                                        type="button"
                                        class="btn btn-secondary"
                                        onclick='modifierLivraison(
                                            <?= $l["id_livraison"]; ?>,
                                            <?= json_encode($l["id_fournisseur"]); ?>,
                                            <?= json_encode($l["numero_livraison"]); ?>,
                                            <?= json_encode($l["date_livraison"]); ?>,
                                            <?= json_encode($l["statut"]); ?>
                                        )'
                                    >

                                        <span class="material-symbols-outlined">
                                            edit
                                        </span>

                                        Modifier

                                    </button>


                                    <form
                                        method="post"
                                        action="lister.php"
                                        style="display:inline;"
                                        onsubmit="return confirm(
                                            'Voulez-vous vraiment supprimer cette livraison ?'
                                        );"
                                    >

                                        <input
                                            type="hidden"
                                            name="action"
                                            value="supprimer"
                                        >

                                        <input
                                            type="hidden"
                                            name="id_livraison"
                                            value="<?= $l['id_livraison']; ?>"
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


                                </td>

                            </tr>

                        <?php } ?>

                        </tbody>

                    </table>

                </div>

            </div>


            <!-- =================================================
                 DÉTAILS DE LA LIVRAISON
                 ================================================= -->

            <?php if (
                !empty($id_livraison_details)
                && $resultat_details
            ) { ?>

                <div class="card">

                    <div class="card-header">

                        <h2>
                            Détails de la livraison
                        </h2>

                        <a
                            href="lister.php"
                            class="btn btn-secondary"
                        >
                            Fermer
                        </a>

                    </div>


                    <div class="table-container">

                        <table>

                            <thead>

                                <tr>

                                    <th>
                                        Code inventaire
                                    </th>

                                    <th>
                                        Quantité
                                    </th>

                                    <th>
                                        Prix unitaire
                                    </th>

                                    <th>
                                        Actions
                                    </th>

                                </tr>

                            </thead>


                            <tbody>

                            <?php while (
                                $d = $resultat_details->fetch_assoc()
                            ) { ?>

                                <tr>

                                    <td>

                                        <?php if (
                                            !empty($d['code_inventaire'])
                                        ) { ?>

                                            <?= htmlspecialchars(
                                                $d['code_inventaire']
                                            ); ?>

                                        <?php } else { ?>

                                            Non reçu

                                        <?php } ?>

                                    </td>


                                    <td>

                                        <?= htmlspecialchars(
                                            $d['quantite']
                                        ); ?>

                                    </td>


                                    <td>

                                        <?= number_format(
                                            $d['prix_unitaire'],
                                            2,
                                            ',',
                                            ' '
                                        ); ?>

                                        FCFA

                                    </td>


                                    <td>

                                        <?php if (
                                            empty($d['id_materiel'])
                                        ) { ?>

                                            <button
                                                type="button"
                                                class="btn btn-secondary"
                                                onclick="modifierDetail(
                                                    <?= $d['id_detail_livraison']; ?>
                                                )"
                                            >

                                                <span class="material-symbols-outlined">
                                                    edit
                                                </span>

                                                Réceptionner

                                            </button>

                                        <?php } ?>


                                        <form
                                            method="post"
                                            action="lister.php"
                                            style="display:inline;"
                                            onsubmit="return confirm(
                                                'Voulez-vous supprimer ce détail ?'
                                            );"
                                        >

                                            <input
                                                type="hidden"
                                                name="action"
                                                value="supprimer_detail"
                                            >

                                            <input
                                                type="hidden"
                                                name="id_detail_livraison"
                                                value="<?= $d['id_detail_livraison']; ?>"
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

                                    </td>

                                </tr>

                            <?php } ?>

                            </tbody>

                        </table>

                    </div>


                    <?php
                    /*
                     * Une livraison En cours peut recevoir
                     * de nouveaux détails.
                     */

                    ?>

                    <div class="card-header">

                        <button
                            type="button"
                            class="btn btn-primary"
                            onclick="ouvrirModal('modalDetail')"
                        >

                            <span class="material-symbols-outlined">
                                add
                            </span>

                            Ajouter un matériel

                        </button>

                    </div>

                </div>

            <?php } ?>


        </section>

    </main>

</div>


<!-- =========================================================
     MODAL AJOUT LIVRAISON
     ========================================================= -->

<div
    class="modal-overlay"
    id="modalAjout"
    style="display:none;"
>

    <div class="modal">

        <form
            method="post"
            action="lister.php"
        >

            <input
                type="hidden"
                name="action"
                value="ajouter"
            >


            <div class="modal-header">

                <h2>
                    Ajouter une livraison
                </h2>


                <button
                    type="button"
                    class="modal-close"
                    onclick="fermerModal('modalAjout')"
                >
                    &times;
                </button>

            </div>


            <div class="modal-body">


                <div class="form-group">

                    <label for="id_fournisseur">
                        Fournisseur
                    </label>

                    <select
                        id="id_fournisseur"
                        name="id_fournisseur"
                        required
                    >

                        <option value="">
                            -- Sélectionner un fournisseur --
                        </option>


                        <?php while (
                            $f = $resultat_fournisseurs->fetch_assoc()
                        ) { ?>

                            <option
                                value="<?= $f['id_fournisseur']; ?>"
                            >

                                <?= htmlspecialchars(
                                    $f['nom_fournisseur']
                                ); ?>

                            </option>

                        <?php } ?>

                    </select>

                </div>


                <div class="form-group">

                    <label for="numero_livraison">
                        Numéro de livraison
                    </label>

                    <input
                        type="text"
                        id="numero_livraison"
                        name="numero_livraison"
                        required
                    >

                </div>


                <div class="form-group">

                    <label for="date_livraison">
                        Date de livraison
                    </label>

                    <input
                        type="date"
                        id="date_livraison"
                        name="date_livraison"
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

                        <option value="En cours">
                            En cours
                        </option>

                        <option value="Livré">
                            Livré
                        </option>

                    </select>

                </div>


            </div>


            <div class="modal-footer">

                <button
                    type="button"
                    class="btn btn-secondary"
                    onclick="fermerModal('modalAjout')"
                >
                    Annuler
                </button>


                <button
                    type="submit"
                    class="btn btn-primary"
                >
                    Ajouter
                </button>

            </div>

        </form>

    </div>

</div>


<!-- =========================================================
     MODAL MODIFICATION LIVRAISON
     ========================================================= -->

<div
    class="modal-overlay"
    id="modalModification"
    style="display:none;"
>

    <div class="modal">

        <form
            method="post"
            action="lister.php"
        >

            <input
                type="hidden"
                name="action"
                value="modifier"
            >

            <input
                type="hidden"
                name="id_livraison"
                id="modifier_id_livraison"
            >


            <div class="modal-header">

                <h2>
                    Modifier une livraison
                </h2>


                <button
                    type="button"
                    class="modal-close"
                    onclick="fermerModal('modalModification')"
                >
                    &times;
                </button>

            </div>


            <div class="modal-body">


                <div class="form-group">

                    <label for="modifier_id_fournisseur">
                        Fournisseur
                    </label>

                    <select
                        id="modifier_id_fournisseur"
                        name="id_fournisseur"
                        required
                    >

                        <?php
                        $resultat_fournisseurs_modification =
                            $connexion->query(
                                "
                                SELECT id_fournisseur, nom_fournisseur
                                FROM fournisseurs
                                ORDER BY nom_fournisseur ASC
                                "
                            );

                        while (
                            $f = $resultat_fournisseurs_modification->fetch_assoc()
                        ) {
                        ?>

                            <option
                                value="<?= $f['id_fournisseur']; ?>"
                            >

                                <?= htmlspecialchars(
                                    $f['nom_fournisseur']
                                ); ?>

                            </option>

                        <?php } ?>

                    </select>

                </div>


                <div class="form-group">

                    <label for="modifier_numero_livraison">
                        Numéro de livraison
                    </label>

                    <input
                        type="text"
                        id="modifier_numero_livraison"
                        name="numero_livraison"
                        required
                    >

                </div>


                <div class="form-group">

                    <label for="modifier_date_livraison">
                        Date de livraison
                    </label>

                    <input
                        type="date"
                        id="modifier_date_livraison"
                        name="date_livraison"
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

                        <option value="En cours">
                            En cours
                        </option>

                        <option value="Livré">
                            Livré
                        </option>

                    </select>

                </div>


            </div>


            <div class="modal-footer">

                <button
                    type="button"
                    class="btn btn-secondary"
                    onclick="fermerModal('modalModification')"
                >
                    Annuler
                </button>


                <button
                    type="submit"
                    class="btn btn-primary"
                >
                    Enregistrer
                </button>

            </div>

        </form>

    </div>

</div>


<!-- =========================================================
     MODAL AJOUT DETAIL
     ========================================================= -->

<?php if (!empty($id_livraison_details)) { ?>

<div
    class="modal-overlay"
    id="modalDetail"
    style="display:none;"
>

    <div class="modal">

        <form
            method="post"
            action="lister.php"
        >

            <input
                type="hidden"
                name="action"
                value="ajouter_detail"
            >

            <input
                type="hidden"
                name="id_livraison"
                value="<?= $id_livraison_details; ?>"
            >


            <div class="modal-header">

                <h2>
                    Ajouter un matériel
                </h2>


                <button
                    type="button"
                    class="modal-close"
                    onclick="fermerModal('modalDetail')"
                >
                    &times;
                </button>

            </div>


            <div class="modal-body">


                <div class="form-group">

                    <label for="code_inventaire_detail">
                        Code inventaire
                    </label>

                    <input
                        type="text"
                        id="code_inventaire_detail"
                        name="code_inventaire"
                        placeholder="Ex : APP-208"
                    >

                    <small>
                        Laissez vide si le matériel n'est pas encore reçu.
                    </small>

                </div>


                <div class="form-group">

                    <label for="quantite_detail">
                        Quantité
                    </label>

                    <input
                        type="number"
                        id="quantite_detail"
                        name="quantite"
                        value="1"
                        min="1"
                        required
                    >

                </div>


                <div class="form-group">

                    <label>
                        Prix unitaire
                    </label>

                    <input
                        type="text"
                        value="Automatique selon le prix d'acquisition"
                        readonly
                    >

                </div>


            </div>


            <div class="modal-footer">

                <button
                    type="button"
                    class="btn btn-secondary"
                    onclick="fermerModal('modalDetail')"
                >
                    Annuler
                </button>


                <button
                    type="submit"
                    class="btn btn-primary"
                >
                    Ajouter
                </button>

            </div>

        </form>

    </div>

</div>

<?php } ?>


<script>

/* =========================================================
   OUVRIR MODAL
   ========================================================= */

function ouvrirModal(id) {

    document.getElementById(id).style.display = 'flex';

}


/* =========================================================
   FERMER MODAL
   ========================================================= */

function fermerModal(id) {

    document.getElementById(id).style.display = 'none';

}


/* =========================================================
   MODIFIER UNE LIVRAISON
   ========================================================= */

function modifierLivraison(
    id,
    fournisseur,
    numero,
    date,
    statut
) {

    document.getElementById(
        'modifier_id_livraison'
    ).value = id;


    document.getElementById(
        'modifier_id_fournisseur'
    ).value = fournisseur;


    document.getElementById(
        'modifier_numero_livraison'
    ).value = numero;


    document.getElementById(
        'modifier_date_livraison'
    ).value = date;


    document.getElementById(
        'modifier_statut'
    ).value = statut;


    ouvrirModal('modalModification');

}


/* =========================================================
   RECHERCHE SIMPLE
   ========================================================= */

const rechercheLivraison =
    document.getElementById(
        'rechercheLivraison'
    );

const viderRecherche =
    document.getElementById(
        'viderRecherche'
    );

const lignesLivraisons =
    document.querySelectorAll(
        '#tableLivraisons tbody tr'
    );


rechercheLivraison.addEventListener(
    'input',
    function () {

        const recherche =
            this.value.toLowerCase().trim();


        lignesLivraisons.forEach(
            function (ligne) {

                const contenu =
                    ligne.dataset.recherche;


                if (
                    contenu.includes(recherche)
                ) {

                    ligne.style.display = '';

                } else {

                    ligne.style.display = 'none';

                }

            }
        );

    }
);


/* =========================================================
   VIDER LA RECHERCHE
   ========================================================= */

viderRecherche.addEventListener(
    'click',
    function () {

        rechercheLivraison.value = '';


        lignesLivraisons.forEach(
            function (ligne) {

                ligne.style.display = '';

            }
        );


        rechercheLivraison.focus();

    }
);


/* =========================================================
   FERMETURE DES MODALS EN CLIQUANT
   SUR L'ARRIÈRE-PLAN
   ========================================================= */

document.querySelectorAll(
    '.modal-overlay'
).forEach(
    function (overlay) {

        overlay.addEventListener(
            'click',
            function (event) {

                if (
                    event.target === overlay
                ) {

                    overlay.style.display = 'none';

                }

            }
        );

    }
);

</script>

</body>

</html>

