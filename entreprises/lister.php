<?php
require_once "../config/connexion.php";

/* =========================================================
   TRAITEMENT DES ACTIONS : AJOUT / MODIFICATION / SUPPRESSION
   ========================================================= */

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $action = $_POST["action"] ?? "";

    /* =========================
       AJOUTER UNE ENTREPRISE
       ========================= */
    if ($action === "ajouter") {

        $nom_entreprise = trim($_POST["nom_entreprise"] ?? "");
        $telephone = trim($_POST["telephone"] ?? "");
        $email = trim($_POST["email"] ?? "");
        $adresse = trim($_POST["adresse"] ?? "");
        $statut = trim($_POST["statut"] ?? "actif");

        if (empty($nom_entreprise)) {
            die("Le nom de l'entreprise est obligatoire.");
        }

        if (!in_array($statut, ["actif", "inactif"], true)) {
            die("Statut invalide.");
        }

        $sql = "INSERT INTO entreprises
                (nom_entreprise, telephone, email, adresse, statut)
                VALUES (?, ?, ?, ?, ?)";

        $stmt = $connexion->prepare($sql);
        $stmt->bind_param(
            "sssss",
            $nom_entreprise,
            $telephone,
            $email,
            $adresse,
            $statut
        );
        $stmt->execute();

        header("Location: lister.php");
        exit;
    }

    /* =========================
       MODIFIER UNE ENTREPRISE
       ========================= */
    if ($action === "modifier") {

        $id_entreprise = (int)($_POST["id_entreprise"] ?? 0);
        $nom_entreprise = trim($_POST["nom_entreprise"] ?? "");
        $telephone = trim($_POST["telephone"] ?? "");
        $email = trim($_POST["email"] ?? "");
        $adresse = trim($_POST["adresse"] ?? "");
        $statut = trim($_POST["statut"] ?? "");

        if ($id_entreprise <= 0) {
            die("Entreprise invalide.");
        }

        if (empty($nom_entreprise)) {
            die("Le nom de l'entreprise est obligatoire.");
        }

        if (!in_array($statut, ["actif", "inactif"], true)) {
            die("Statut invalide.");
        }

        $sql = "UPDATE entreprises
                SET nom_entreprise = ?,
                    telephone = ?,
                    email = ?,
                    adresse = ?,
                    statut = ?
                WHERE id_entreprise = ?";

        $stmt = $connexion->prepare($sql);
        $stmt->bind_param(
            "sssssi",
            $nom_entreprise,
            $telephone,
            $email,
            $adresse,
            $statut,
            $id_entreprise
        );
        $stmt->execute();

        header("Location: lister.php");
        exit;
    }

    /* =========================
       SUPPRIMER UNE ENTREPRISE
       ========================= */
    if ($action === "supprimer") {

        $id_entreprise = (int)($_POST["id_entreprise"] ?? 0);

        if ($id_entreprise <= 0) {
            die("Entreprise invalide.");
        }

        $sql = "DELETE FROM entreprises WHERE id_entreprise = ?";

        $stmt = $connexion->prepare($sql);
        $stmt->bind_param("i", $id_entreprise);
        $stmt->execute();

        header("Location: lister.php");
        exit;
    }
}


/* =========================================================
   RÉCUPÉRATION DES ENTREPRISES
   ========================================================= */

$sql_entreprises = "SELECT
                        id_entreprise,
                        nom_entreprise,
                        telephone,
                        email,
                        adresse,
                        statut,
                        date_creation
                    FROM entreprises
                    ORDER BY id_entreprise DESC";

$resultat_entreprises = $connexion->query($sql_entreprises);
?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Entreprises - Parc Informatique</title>
    <link rel="stylesheet" href="../css/style.css">
</head>

<body>

<div class="app">

    <!-- =====================================================
         SIDEBAR
         ===================================================== -->
    <aside class="sidebar">

        <div class="sidebar-logo">
            <span class="material-symbols-outlined">computer</span>
            <span>Parc Informatique</span>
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

            <a href="../entreprises/lister.php" class="sidebar-item active">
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
         ===================================================== -->
    <main class="main">

        <header class="topbar">

            <div class="topbar-title">
                <h1>Entreprises</h1>
            </div>

            <div class="search">
                <span class="material-symbols-outlined">search</span>

                <input
                    type="search"
                    id="rechercheEntreprise"
                    placeholder="Rechercher une entreprise..."
                >

                <button
                    class="search-clear"
                    id="effacerRecherche"
                    type="button"
                >
                    <span class="material-symbols-outlined">close</span>
                </button>
            </div>

        </header>


        <section class="content">

            <div class="page-header">

                <div>
                    <h2>Gestion des entreprises</h2>
                    <p>Gérez les entreprises du parc informatique.</p>
                </div>

                <button
                    type="button"
                    class="btn btn-primary"
                    onclick="ouvrirModal('modalAjouterEntreprise')"
                >
                    <span class="material-symbols-outlined">add</span>
                    Ajouter une entreprise
                </button>

            </div>


            <!-- =================================================
                 LISTE SOUS FORME DE BLOCS
                 ================================================= -->
            <div class="card">

                <div class="card-header">
                    <h2>Liste des entreprises</h2>
                </div>

                <div class="cards-grid" id="listeEntreprises">

                    <?php if ($resultat_entreprises->num_rows > 0): ?>

                        <?php while ($entreprise = $resultat_entreprises->fetch_assoc()): ?>

                            <article
                                class="card-item entreprise-card"
                                data-recherche="<?=
                                    htmlspecialchars(
                                        strtolower(
                                            $entreprise["nom_entreprise"] . " " .
                                            $entreprise["telephone"] . " " .
                                            $entreprise["email"] . " " .
                                            $entreprise["adresse"]
                                        ),
                                        ENT_QUOTES,
                                        "UTF-8"
                                    )
                                ?>"
                            >

                                <div class="card-item-header">

                                    <div class="card-item-title">

                                        <span class="material-symbols-outlined">
                                            apartment
                                        </span>

                                        <h3>
                                            <?= htmlspecialchars(
                                                $entreprise["nom_entreprise"],
                                                ENT_QUOTES,
                                                "UTF-8"
                                            ) ?>
                                        </h3>

                                    </div>

                                    <span class="badge
                                        <?= $entreprise["statut"] === "actif"
                                            ? "badge-success"
                                            : "badge-warning" ?>"
                                    >
                                        <?= htmlspecialchars(
                                            $entreprise["statut"],
                                            ENT_QUOTES,
                                            "UTF-8"
                                        ) ?>
                                    </span>

                                </div>


                                <div class="card-item-body">

                                    <?php if (!empty($entreprise["telephone"])): ?>
                                        <div class="card-info">
                                            <span class="material-symbols-outlined">
                                                phone
                                            </span>

                                            <span>
                                                <?= htmlspecialchars(
                                                    $entreprise["telephone"],
                                                    ENT_QUOTES,
                                                    "UTF-8"
                                                ) ?>
                                            </span>
                                        </div>
                                    <?php endif; ?>


                                    <?php if (!empty($entreprise["email"])): ?>
                                        <div class="card-info">
                                            <span class="material-symbols-outlined">
                                                mail
                                            </span>

                                            <span>
                                                <?= htmlspecialchars(
                                                    $entreprise["email"],
                                                    ENT_QUOTES,
                                                    "UTF-8"
                                                ) ?>
                                            </span>
                                        </div>
                                    <?php endif; ?>


                                    <?php if (!empty($entreprise["adresse"])): ?>
                                        <div class="card-info">
                                            <span class="material-symbols-outlined">
                                                location_on
                                            </span>

                                            <span>
                                                <?= htmlspecialchars(
                                                    $entreprise["adresse"],
                                                    ENT_QUOTES,
                                                    "UTF-8"
                                                ) ?>
                                            </span>
                                        </div>
                                    <?php endif; ?>

                                </div>


                                <div class="card-item-footer">

                                    <button
                                        type="button"
                                        class="btn btn-secondary"
                                        onclick='ouvrirModifierEntreprise(
                                            <?= json_encode($entreprise, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>
                                        )'
                                    >
                                        <span class="material-symbols-outlined">
                                            edit
                                        </span>
                                        Modifier
                                    </button>


                                    <form method="POST" onsubmit="return confirmerSuppressionEntreprise();">

                                        <input
                                            type="hidden"
                                            name="action"
                                            value="supprimer"
                                        >

                                        <input
                                            type="hidden"
                                            name="id_entreprise"
                                            value="<?= (int)$entreprise["id_entreprise"] ?>"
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

                        <p id="aucuneEntreprise">
                            Aucune entreprise enregistrée.
                        </p>

                    <?php endif; ?>

                </div>

            </div>

        </section>

    </main>

</div>


<!-- =========================================================
     MODAL AJOUT
     ========================================================= -->

<div class="modal-overlay" id="modalAjouterEntreprise" style="display: none;">

    <div class="modal">

        <div class="modal-header">

            <h2>Ajouter une entreprise</h2>

            <button
                type="button"
                class="modal-close"
                onclick="fermerModal('modalAjouterEntreprise')"
            >
                <span class="material-symbols-outlined">close</span>
            </button>

        </div>


        <form method="POST">

            <div class="modal-body">

                <div class="form-group">

                    <label for="nom_entreprise">
                        Nom de l'entreprise
                    </label>

                    <input
                        type="text"
                        id="nom_entreprise"
                        name="nom_entreprise"
                        required
                    >

                </div>


                <div class="form-group">

                    <label for="telephone">
                        Téléphone
                    </label>

                    <input
                        type="text"
                        id="telephone"
                        name="telephone"
                    >

                </div>


                <div class="form-group">

                    <label for="email">
                        Email
                    </label>

                    <input
                        type="email"
                        id="email"
                        name="email"
                    >

                </div>


                <div class="form-group">

                    <label for="adresse">
                        Adresse
                    </label>

                    <input
                        type="text"
                        id="adresse"
                        name="adresse"
                    >

                </div>


                <div class="form-group">

                    <label for="statut">
                        Statut
                    </label>

                    <select id="statut" name="statut">

                        <option value="actif">Actif</option>
                        <option value="inactif">Inactif</option>

                    </select>

                </div>

            </div>


            <div class="modal-footer">

                <button
                    type="button"
                    class="btn btn-secondary"
                    onclick="fermerModal('modalAjouterEntreprise')"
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

<div class="modal-overlay" id="modalModifierEntreprise" style="display: none;">

    <div class="modal">

        <div class="modal-header">

            <h2>Modifier une entreprise</h2>

            <button
                type="button"
                class="modal-close"
                onclick="fermerModal('modalModifierEntreprise')"
            >
                <span class="material-symbols-outlined">close</span>
            </button>

        </div>


        <form method="POST">

            <input
                type="hidden"
                id="modifier_id_entreprise"
                name="id_entreprise"
            >


            <div class="modal-body">

                <div class="form-group">

                    <label for="modifier_nom_entreprise">
                        Nom de l'entreprise
                    </label>

                    <input
                        type="text"
                        id="modifier_nom_entreprise"
                        name="nom_entreprise"
                        required
                    >

                </div>


                <div class="form-group">

                    <label for="modifier_telephone">
                        Téléphone
                    </label>

                    <input
                        type="text"
                        id="modifier_telephone"
                        name="telephone"
                    >

                </div>


                <div class="form-group">

                    <label for="modifier_email">
                        Email
                    </label>

                    <input
                        type="email"
                        id="modifier_email"
                        name="email"
                    >

                </div>


                <div class="form-group">

                    <label for="modifier_adresse">
                        Adresse
                    </label>

                    <input
                        type="text"
                        id="modifier_adresse"
                        name="adresse"
                    >

                </div>


                <div class="form-group">

                    <label for="modifier_statut">
                        Statut
                    </label>

                    <select
                        id="modifier_statut"
                        name="statut"
                    >
                        <option value="actif">Actif</option>
                        <option value="inactif">Inactif</option>
                    </select>

                </div>

            </div>


            <div class="modal-footer">

                <button
                    type="button"
                    class="btn btn-secondary"
                    onclick="fermerModal('modalModifierEntreprise')"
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

/* =========================================================
   OUVRIR UN MODAL
   ========================================================= */

function ouvrirModal(idModal) {

    document.getElementById(idModal).style.display = 'flex';
}


/* =========================================================
   FERMER UN MODAL
   ========================================================= */

function fermerModal(idModal) {

    document.getElementById(idModal).style.display = 'none';
}


/* =========================================================
   REMPLIR LE MODAL DE MODIFICATION
   ========================================================= */

function ouvrirModifierEntreprise(entreprise) {

    document.getElementById("modifier_id_entreprise").value =
        entreprise.id_entreprise;

    document.getElementById("modifier_nom_entreprise").value =
        entreprise.nom_entreprise;

    document.getElementById("modifier_telephone").value =
        entreprise.telephone ?? "";

    document.getElementById("modifier_email").value =
        entreprise.email ?? "";

    document.getElementById("modifier_adresse").value =
        entreprise.adresse ?? "";

    document.getElementById("modifier_statut").value =
        entreprise.statut;

    ouvrirModal("modalModifierEntreprise");
}


/* =========================================================
   FERMER AVEC ECHAP
   ========================================================= */

document.addEventListener("keydown", function (event) {

    if (event.key === "Escape") {

        fermerModal("modalAjouterEntreprise");
        fermerModal("modalModifierEntreprise");

    }

});


/* =========================================================
   RECHERCHE SIMPLE
   ========================================================= */

const rechercheEntreprise =
    document.getElementById("rechercheEntreprise");

const effacerRecherche =
    document.getElementById("effacerRecherche");

const entreprises =
    document.querySelectorAll(".entreprise-card");


rechercheEntreprise.addEventListener("input", function () {

    const recherche =
        this.value.trim().toLowerCase();

    entreprises.forEach(function (entreprise) {

        const texte =
            entreprise.dataset.recherche;

        if (texte.includes(recherche)) {
            entreprise.style.display = "";
        } else {
            entreprise.style.display = "none";
        }

    });

});


/* =========================================================
   EFFACER LA RECHERCHE
   ========================================================= */

effacerRecherche.addEventListener("click", function () {

    rechercheEntreprise.value = "";

    entreprises.forEach(function (entreprise) {
        entreprise.style.display = "";
    });

    rechercheEntreprise.focus();

});


/* =========================================================
   CONFIRMATION DE SUPPRESSION
   ========================================================= */

function confirmerSuppressionEntreprise() {

    return confirm(
        "Voulez-vous vraiment supprimer cette entreprise ?"
    );

}


/* =========================================================
   FERMER EN CLIQUANT SUR L'ARRIÈRE-PLAN
   ========================================================= */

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
