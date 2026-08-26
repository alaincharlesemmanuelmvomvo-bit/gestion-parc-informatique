<?php
require_once "../config/connexion.php";
//affecter un matériel
if($_SERVER['REQUEST_METHOD'] == 'POST'){
    $materiel = $_POST['materiel'];
    $id_domaine = $_POST['id_domaine'];
    $id_poste = $_POST['id_poste'];
    $date_affectation = $_POST['date_affectation'];
    $date_retrait = $_POST['date_retrait'];
    $statut = $_POST['action'];
    if(empty($materiel) || empty($id_domaine) || empty($id_poste) || empty($date_affectation) || empty($date_retrait)){
        die("Veuillez remplir les champs manquants");
    }
    if($statut != "Affecté"){
        die("Vous pouvez juste affecter un matériel");
    }
    $sql_identification_materiel = "SELECT id_materiel, statut FROM materiels WHERE code_inventaire = ? OR numero_serie = ?";
    $statement_identification_materiel = $connexion->prepare($sql_identification_materiel);
    $statement_identification_materiel->bind_param('ss', $materiel, $materiel);
    $statement_identification_materiel->execute();
    $resultat_identification_materiel = $statement_identification_materiel->get_result();
    $final_identification_materiel = $resultat_identification_materiel->fetch_assoc();
    if($resultat_identification_materiel->num_rows == 0){
        die("Ce code inventaire ou numéro de série n'existe pas.");
    }
    if($final_identification_materiel['statut'] == "HS"){
        die("Impossible d'affecter ce matériel car il est hors service.");
    }
        // Vérifier que le poste appartient bien au domaine sélectionné

    $sql_verification_poste = "SELECT id_poste FROM postes WHERE id_poste = ? AND id_domaine = ?";

    $statement_verification_poste = $connexion->prepare($sql_verification_poste);

    $statement_verification_poste->bind_param('ii', $id_poste, $id_domaine);

    $statement_verification_poste->execute();

    $resultat_verification_poste = $statement_verification_poste->get_result();

    if($resultat_verification_poste->num_rows == 0){

        die("Le poste sélectionné n'appartient pas au domaine choisi.");

    }
// TRAITEMENT DES ACTIONS

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $action = $_POST['action'];


    // =========================
    // MODIFIER UNE AFFECTATION
    // =========================

    if ($action == "modifier") {

        $id_affectation = $_POST['id_affectation'];
        $id_domaine = $_POST['id_domaine'];
        $id_poste = $_POST['id_poste'];
        $date_affectation = $_POST['date_affectation'];
        $date_retrait = $_POST['date_retrait'];
        $statut = $_POST['statut'];


        // Vérifier les champs obligatoires

        if (
            empty($id_affectation) ||
            empty($id_domaine) ||
            empty($id_poste) ||
            empty($date_affectation) ||
            empty($statut)
        ) {

            die("Veuillez remplir les champs obligatoires.");

        }


        // Vérifier que le poste appartient au domaine

        $sql_verification_poste = "
            SELECT id_poste
            FROM postes
            WHERE id_poste = ?
            AND id_domaine = ?
        ";

        $statement_verification_poste = $connexion->prepare($sql_verification_poste);

        $statement_verification_poste->bind_param(
            "ii",
            $id_poste,
            $id_domaine
        );

        $statement_verification_poste->execute();

        $resultat_verification_poste =
            $statement_verification_poste->get_result();


        if ($resultat_verification_poste->num_rows == 0) {

            die("Le poste sélectionné n'appartient pas au domaine choisi.");

        }


        // Vérifier les dates

        if (
            !empty($date_retrait) &&
            $date_retrait < $date_affectation
        ) {

            die("La date de retrait ne peut pas être antérieure à la date d'affectation.");

        }


        // Si le statut est Retiré,
        // la date de retrait doit être renseignée

        if ($statut == "Retiré" && empty($date_retrait)) {

            die("Une date de retrait est obligatoire pour une affectation retirée.");

        }


        // Si le statut est Affecté,
        // on ne doit pas avoir une date de retrait

        if ($statut == "Affecté" && !empty($date_retrait)) {

            die("Une affectation active ne peut pas avoir de date de retrait.");

        }


        // Modifier l'affectation

        $sql_modifier = "
            UPDATE affectations
            SET
                id_poste = ?,
                date_affectation = ?,
                date_retrait = ?,
                statut = ?
            WHERE id_affectation = ?
        ";

        $statement_modifier = $connexion->prepare($sql_modifier);

        $statement_modifier->bind_param(
            "isssi",
            $id_poste,
            $date_affectation,
            $date_retrait,
            $statut,
            $id_affectation
        );


        if ($statement_modifier->execute()) {

            header("Location: lister.php");
            exit;

        } else {

            die("Erreur lors de la modification de l'affectation.");

        }

    }


    // =========================
    // RETIRER UNE AFFECTATION
    // =========================

    if ($action == "retirer") {

        $id_affectation = $_POST['id_affectation'];
        $date_retrait = $_POST['date_retrait'];


        // Vérifier les champs

        if (empty($id_affectation) || empty($date_retrait)) {

            die("Veuillez renseigner la date de retrait.");

        }


        // Récupérer la date d'affectation
        // et le statut actuel

        $sql_verification_affectation = "
            SELECT date_affectation, statut
            FROM affectations
            WHERE id_affectation = ?
        ";

        $statement_verification_affectation =
            $connexion->prepare($sql_verification_affectation);

        $statement_verification_affectation->bind_param(
            "i",
            $id_affectation
        );

        $statement_verification_affectation->execute();

        $resultat_verification_affectation =
            $statement_verification_affectation->get_result();

        $affectation =
            $resultat_verification_affectation->fetch_assoc();


        // Vérifier que l'affectation existe

        if (!$affectation) {

            die("Cette affectation n'existe pas.");

        }


        // Vérifier qu'elle est encore active

        if ($affectation['statut'] != "Affecté") {

            die("Cette affectation est déjà retirée.");

        }


        // Vérifier la date

        if ($date_retrait < $affectation['date_affectation']) {

            die("La date de retrait ne peut pas être antérieure à la date d'affectation.");

        }


        // Retirer l'affectation

        $sql_retirer = "
            UPDATE affectations
            SET
                date_retrait = ?,
                statut = 'Retiré'
            WHERE id_affectation = ?
        ";

        $statement_retirer = $connexion->prepare($sql_retirer);

        $statement_retirer->bind_param(
            "si",
            $date_retrait,
            $id_affectation
        );


        if ($statement_retirer->execute()) {

            header("Location: lister.php");
            exit;

        } else {

            die("Erreur lors du retrait de l'affectation.");

        }

    }

}

    // Vérifier si le matériel est déjà affecté

    $id_materiel = $final_identification_materiel['id_materiel'];

    $sql_verification_affectation = "SELECT id_affectation FROM affectations WHERE id_materiel = ? AND statut = 'Affecté'";

    $statement_verification_affectation = $connexion->prepare($sql_verification_affectation);

    $statement_verification_affectation->bind_param('i', $id_materiel);

    $statement_verification_affectation->execute();

    $resultat_verification_affectation = $statement_verification_affectation->get_result();

    if($resultat_verification_affectation->num_rows > 0){

        die("Ce matériel est déjà affecté.");

    }


    // Vérifier les dates

    if(!empty($date_retrait) && $date_retrait < $date_affectation){

        die("La date de retrait ne peut pas être antérieure à la date d'affectation.");

    }


    // Enregistrer l'affectation

    $sql_affectation = "INSERT INTO affectations 
        (id_materiel, id_poste, date_affectation, date_retrait, statut)
        VALUES (?, ?, ?, ?, ?)";

    $statement_affectation = $connexion->prepare($sql_affectation);

    $statement_affectation->bind_param(
        'iisss',
        $id_materiel,
        $id_poste,
        $date_affectation,
        $date_retrait,
        $statut
    );

    if($statement_affectation->execute()){

        echo "Matériel affecté avec succès.";

    }else{

        echo "Erreur lors de l'affectation.";

    }
}
//recupération des affectations
$sql_affectations = "SELECT 
    a.id_affectation,
    a.date_affectation,
    a.date_retrait,
    a.statut,
    m.code_inventaire,
    m.numero_serie,
    p.numero_poste,
    p.id_domaine, 
    d.nom_domaine,
    d.id_domaine
    FROM affectations AS a
    INNER JOIN materiels AS m
    ON a.id_materiel = m.id_materiel
    INNER JOIN postes AS p
    ON a.id_poste = p.id_poste
    INNER JOIN domaines AS d
    ON p.id_domaine = d.id_domaine
";
$resultat_affectations = $connexion->query($sql_affectations);
//LISTER LES POSTES
$sql_postes = "SELECT * FROM postes ";
$resultat_postes = $connexion->query($sql_postes);
//LISTER LES DOMAINES
$sql_domaines = "SELECT  id_domaine,nom_domaine FROM domaines";
$resultat_domaines = $connexion->query($sql_domaines);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Affectations - Parc Informatique</title>

    <link rel="stylesheet" href="../css/style.css">
</head>

<body>

<div class="app">

    <!-- SIDEBAR -->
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
            <a href="lister.php" class="sidebar-item active">
                <span class="material-symbols-outlined">assignment_ind</span>
                <span>Affectations</span>
            </a>

            <a href="../livraisons/lister.php" class="sidebar-item">
                    <span class="material-symbols-outlined">local_shipping</span>
                    <span>Livraisons</span>
                </a>


            <a href="../interventions/lister.php" class="sidebar-item">
                <span class="material-symbols-outlined">build</span>
                <span>Interventions</span>
            </a>
            <a href="../sorties/lister.php" class="sidebar-item">
                <span class="material-symbols-outlined">output</span>
                <span>Sorties</span>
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


    <!-- MAIN -->
    <main class="main">

       
        <!-- CONTENT -->
        <section class="content">

            <div class="page-header">

                <div>
                    <h2>Gestion des affectations</h2>
                    <p>Gérez les affectations des matériels aux différents postes.</p>
                </div>

                <button
                    type="button"
                    class="btn btn-primary"
                    onclick="ouvrirModal('modalAffectation')"
                >
                    <span class="material-symbols-outlined">add</span>
                    Affecter un matériel
                </button>

            </div>


            <!-- TABLEAU -->
            <div class="card">

                <div class="card-header">
                    <h2>Liste des affectations</h2>
                </div>

                <div class="table-container">

                    <table>

                        <thead>
                            <tr>
                                <th>Matériel</th>
                                <th>Poste</th>
                                <th>Domaines</th>
                                <th>Date d'affectation</th>
                                <th>Date de retrait</th>
                                <th>Statut</th>
                                <th>Actions</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php while ($a = $resultat_affectations->fetch_assoc()){ ?>
                            <tr>
                                <td><?= htmlspecialchars($a["code_inventaire"]); ?></td>
                                <td><?= htmlspecialchars($a["numero_poste"]); ?></td>
                                <td><?= htmlspecialchars($a["nom_domaine"]); ?></td>
                                <td><?=  htmlspecialchars($a["date_affectation"]); ?></td>
                                <td><?= $a["date_retrait"] ? htmlspecialchars($a["date_retrait"]) : "-"; ?></td>
                                <td><span class="badge-<?php if($a["statut"] == "Affecté"){echo "success";}else{echo "danger";} ?>"><?= htmlspecialchars($a["statut"]) ?></span></td>
                                <td>
    <button
        type="button"
        class="btn btn-secondary"
        onclick="ouvrirModalModifier(
            '<?= $a["id_affectation"] ?>',
            '<?= htmlspecialchars($a["code_inventaire"], ENT_QUOTES) ?>',
            '<?= $a["id_domaine"] ?>',
            '<?= $a["id_poste"] ?>',
            '<?= $a["date_affectation"] ?>',
            '<?= $a["date_retrait"] ?>',
            '<?= htmlspecialchars($a["statut"], ENT_QUOTES) ?>'
        )"
    >
        Modifier
    </button>

    <?php if ($a["statut"] == "Affecté") { ?>
        <button
            type="button"
            class="btn btn-danger"
            onclick="ouvrirModalRetrait('<?= $a["id_affectation"] ?>')"
        >
            Retirer
        </button>
    <?php } ?>
</td>
                            </tr>
                            <?php } ?>
                        </tbody>

                    </table>

                </div>

            </div>

        </section>

    </main>

</div>
<!-- MODAL AFFECTER -->
<div class="modal-overlay" id="modalAffectation" style="display: none;">

    <div class="modal">

        <div class="modal-header">
            <h2>Affecter un matériel</h2>

            <button
                type="button"
                class="modal-close"
                onclick="fermerModal('modalAffectation')"
            >
                <span class="material-symbols-outlined">close</span>
            </button>
        </div>

        <form method="POST">

            <div class="modal-body">

                <div class="form-group">
                    <label for="materiel">
                        Matériel
                    </label>

                    <input
                        type="text"
                        id="materiel"
                        name="materiel"
                        placeholder="Code inventaire ou numéro de série"
                        required
                        pattern="[A-Za-z]{3}-[0-9]+"
                    >
                </div>


                <div class="form-group">
                    <label for="id_domaine">
                        Domaines
                    </label>

                    <select
                    id="id_domaine"
                    name="id_domaine"
                    required>
                    <option value="">
                        Séléctionner un domaine
                    </option>
                    <?php while ($domaines = $resultat_domaines->fetch_assoc()){ ?>
                    <option value="<?= htmlspecialchars($domaines["id_domaine"]) ?>"><?= htmlspecialchars($domaines["nom_domaine"]) ?></option>
                    <?php } ?>
                </select>
                    <label for="id_poste">
                        Poste
                    </label>

                    <select
                        id="id_poste"
                        name="id_poste"
                        required
                    >
                        <option value="">
                            Sélectionner un poste
                        </option>
                        <?php while ($postes = $resultat_postes->fetch_assoc()){ ?>
                        <option value="<?= htmlspecialchars($postes["id_poste"]);?>" data-domaine="<?= htmlspecialchars($postes["id_domaine"]) ;?>"><?= htmlspecialchars($postes["numero_poste"]) ?></option>
                        <?php } ?>

                    </select>

                </div>


                <div class="form-group">

                    <label for="date_affectation">
                        Date d'affectation
                    </label>

                    <input
                        type="date"
                        id="date_affectation"
                        name="date_affectation"
                        required
                    >

                </div>

                <div class="form-group">

    <label for="date_retrait">
        Date de retrait
    </label>

    <input
        type="date"
        id="date_retrait"
        name="date_retrait"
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
                        <option value="Affecté">
                            Affecté
                        </option>
                    </select>

                </div>

            </div>


            <div class="modal-footer">

                <button
                    type="button"
                    class="btn btn-secondary"
                    onclick="fermerModal('modalAffectation')"
                >
                    Annuler
                </button>

                <button
                    type="submit"
                    class="btn btn-primary"
                    name="action"
                    value="Affecté"
                >
                    Affecter
                </button>

            </div>

        </form>

    </div>

</div>
<!-- MODAL MODIFIER -->
<div class="modal-overlay" id="modalModifier" style="display: none;">

    <div class="modal">

        <div class="modal-header">

            <h2>Modifier une affectation</h2>

            <button
                type="button"
                class="modal-close"
                onclick="fermerModal('modalModifier')"
            >
                <span class="material-symbols-outlined">close</span>
            </button>

        </div>

        <form method="POST">

            <div class="modal-body">

                <input
                    type="hidden"
                    name="id_affectation"
                    id="modifier_id_affectation"
                >

                <div class="form-group">

                    <label for="modifier_materiel">
                        Matériel
                    </label>

                    <input
                        type="text"
                        id="modifier_materiel"
                        name="materiel"
                        readonly
                    >

                </div>


                <div class="form-group">

                    <label for="modifier_domaine">
                        Domaine
                    </label>

                    <select
                        id="modifier_domaine"
                        name="id_domaine"
                        required
                    >

                        <option value="">
                            Sélectionner un domaine
                        </option>

                        <?php

                        $resultat_domaines->data_seek(0);

                        while ($domaines = $resultat_domaines->fetch_assoc()) {

                        ?>

                            <option value="<?= $domaines["id_domaine"] ?>">
                                <?= htmlspecialchars($domaines["nom_domaine"]) ?>
                            </option>

                        <?php } ?>

                    </select>

                </div>


                <div class="form-group">

                    <label for="modifier_poste">
                        Poste
                    </label>

                    <select
                        id="modifier_poste"
                        name="id_poste"
                        required
                    >

                        <option value="">
                            Sélectionner un poste
                        </option>

                        <?php

                        $resultat_postes->data_seek(0);

                        while ($postes = $resultat_postes->fetch_assoc()) {

                        ?>

                            <option
                                value="<?= $postes["id_poste"] ?>"
                                data-domaine="<?= $postes["id_domaine"] ?>"
                            >
                                <?= htmlspecialchars($postes["numero_poste"]) ?>
                            </option>

                        <?php } ?>

                    </select>

                </div>


                <div class="form-group">

                    <label for="modifier_date_affectation">
                        Date d'affectation
                    </label>

                    <input
                        type="date"
                        id="modifier_date_affectation"
                        name="date_affectation"
                        required
                    >

                </div>


                <div class="form-group">

                    <label for="modifier_date_retrait">
                        Date de retrait
                    </label>

                    <input
                        type="date"
                        id="modifier_date_retrait"
                        name="date_retrait"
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

                        <option value="Affecté">
                            Affecté
                        </option>

                        <option value="Retiré">
                            Retiré
                        </option>

                    </select>

                </div>

            </div>


            <div class="modal-footer">

                <button
                    type="button"
                    class="btn btn-secondary"
                    onclick="fermerModal('modalModifier')"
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
<!-- MODAL RETIRER -->
<div class="modal-overlay" id="modalRetrait" style="display: none;">

    <div class="modal">

        <div class="modal-header">

            <h2>Retirer une affectation</h2>

            <button
                type="button"
                class="modal-close"
                onclick="fermerModal('modalRetrait')"
            >
                <span class="material-symbols-outlined">close</span>
            </button>

        </div>

        <form method="POST">

            <div class="modal-body">

                <input
                    type="hidden"
                    name="id_affectation"
                    id="retrait_id_affectation"
                >

                <div class="form-group">

                    <label for="date_retrait_action">
                        Date de retrait
                    </label>

                    <input
                        type="date"
                        id="date_retrait_action"
                        name="date_retrait"
                        required
                    >

                </div>

                <p>
                    Voulez-vous vraiment retirer cette affectation ?
                </p>

            </div>


            <div class="modal-footer">

                <button
                    type="button"
                    class="btn btn-secondary"
                    onclick="fermerModal('modalRetrait')"
                >
                    Annuler
                </button>

                <button
                    type="submit"
                    class="btn btn-danger"
                    name="action"
                    value="retirer"
                >
                    Retirer
                </button>

            </div>

        </form>

    </div>

</div>
<script>

function ouvrirModal(id) {
    document.getElementById(id).style.display = 'flex';
}

function fermerModal(id) {
    document.getElementById(id).style.display = 'none';
}

const selectDomaine = document.getElementById("id_domaine");
const selectPoste = document.getElementById("id_poste");

selectDomaine.addEventListener("change", function () {

    const domaineSelectionne = this.value;

    // On parcourt tous les postes
    Array.from(selectPoste.options).forEach(function (option) {

        // L'option par défaut reste toujours visible
        if (option.value === "") {
            option.style.display = "block";
            return;
        }

        // On affiche uniquement les postes du domaine sélectionné
        if (option.dataset.domaine === domaineSelectionne) {
            option.style.display = "block";
        } else {
            option.style.display = "none";
        }
    });

    // On remet le select poste sur "Sélectionner un poste"
    selectPoste.value = "";
});
function ouvrirModalModifier(
    id_affectation,
    materiel,
    id_domaine,
    id_poste,
    date_affectation,
    date_retrait,
    statut
) {

    document.getElementById("modifier_id_affectation").value = id_affectation;

    document.getElementById("modifier_materiel").value = materiel;

    document.getElementById("modifier_domaine").value = id_domaine;

    document.getElementById("modifier_date_affectation").value = date_affectation;

    document.getElementById("modifier_date_retrait").value = date_retrait;

    document.getElementById("modifier_statut").value = statut;


    let selectPoste = document.getElementById("modifier_poste");

    selectPoste.value = "";

    let options = selectPoste.querySelectorAll("option");

    options.forEach(function(option) {

        if (option.value === "") {
            option.style.display = "block";
        }
        else if (option.dataset.domaine === id_domaine) {
            option.style.display = "block";
        }
        else {
            option.style.display = "none";
        }

    });

    selectPoste.value = id_poste;

    document.getElementById("modalModifier").style.display = "flex";
}


function ouvrirModalRetrait(id_affectation) {

    document.getElementById("retrait_id_affectation").value = id_affectation;

    document.getElementById("date_retrait_action").value = "";

    document.getElementById("modalRetrait").style.display = "flex";
}

</script>

</body>
</html>