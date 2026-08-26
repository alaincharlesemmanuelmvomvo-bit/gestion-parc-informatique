<?php

require_once "../config/connexion.php";
//AJOUT, MODIFICATION , SUPPRESSION D'UNE INTERVENTIONS

//AJOUT D'UNE INTERVENTIONS
if($_SERVER['REQUEST_METHOD'] == 'POST'){

    $action = $_POST['action'];

    if($action == 'ajouter'){

        $materiel = $_POST['materiel'];
        $type_intervention = $_POST['type_intervention'];
        $date_signalement = $_POST['date_signalement'];
        $date_debut = $_POST['date_debut'];
        $date_fin = $_POST['date_fin'];
        $cout = $_POST['cout'];
        $statut = $_POST['statut'];

        if(empty($materiel) || empty($type_intervention) || empty($date_signalement) || empty($date_debut) || empty($statut)){
            die("Veuillez remplir les champs obligatoires");
        }

        $sql_identification_materiel = "SELECT id_materiel, statut FROM materiels WHERE code_inventaire = ? OR numero_serie = ?";
        $statement_identification_materiel = $connexion->prepare($sql_identification_materiel);
        $statement_identification_materiel->bind_param("ss", $materiel, $materiel);
        $statement_identification_materiel->execute();
        $resultat_identification_materiel = $statement_identification_materiel->get_result();

        if($resultat_identification_materiel->num_rows == 0){
            die("Ce matériel n'existe pas.");
        } 

        $materiel_trouve = $resultat_identification_materiel->fetch_assoc();
        $id_materiel = $materiel_trouve["id_materiel"];
        $statut_trouve = $materiel_trouve['statut'];

        if($statut_trouve == "En service" || $statut_trouve == "Hors service"){
            die("Impossible de faire une intervention sur ce matériel.");
        }

        if($statut == 'Terminé' && empty($date_fin)){
            die("Il est essentiel de donner une date de fin à un matériel dont l'intervention est terminé.");
        }

        if(!empty($date_fin)){
            if($date_fin < $date_debut){
                die("La date de fin ne peut être avant la date de début.");
            }
        }

        $sql_insertion_intervention = "INSERT INTO interventions(id_materiel, type_intervention, date_signalement, date_debut, date_fin, cout, statut) VALUES(?, ?, ?, ?, ?, ?, ?)";
        $statement_insertion_intervention = $connexion->prepare($sql_insertion_intervention);
        $statement_insertion_intervention->bind_param("issssds", 
            $id_materiel,
            $type_intervention,
            $date_signalement,
            $date_debut,
            $date_fin, 
            $cout, 
            $statut
        );
        $statement_insertion_intervention->execute();

        header("Location: lister.php");
        exit;
    }
    
    if($action == "modifier"){

        $id_intervention = $_POST["id_intervention"];
        $type_intervention = $_POST['type_intervention'];
        $date_signalement = $_POST['date_signalement'];
        $date_debut = $_POST['date_debut'];
        $date_fin = $_POST['date_fin'];
        $cout = $_POST['cout'];
        $statut = $_POST['statut'];

        if(empty($id_intervention) || empty($type_intervention) || empty($date_signalement) || empty($date_debut) || empty($statut)){
            die("Veuillez remplir les champs obligatoires.");
        }

        if($statut == "Terminé" && empty($date_fin)){
            die("Une date de fin est obligatoire pour terminer une intervention.");
        }

        if(!empty($date_fin) && $date_fin < $date_debut){
            die("La date de fin ne peut pas être avant la date de début.");
        }

        $sql_intervention = "SELECT id_materiel FROM interventions WHERE id_intervention = ?";
        $statement_intervention = $connexion->prepare($sql_intervention);
        $statement_intervention->bind_param("i", $id_intervention);
        $statement_intervention->execute();
        $resultat_intervention = $statement_intervention->get_result();

        if($resultat_intervention->num_rows == 0){
            die("Cette intervention n'existe pas.");
        }

        $intervention_trouvee = $resultat_intervention->fetch_assoc();
        $id_materiel = $intervention_trouvee["id_materiel"];

        $sql_modification = "UPDATE interventions
                             SET type_intervention = ?,
                                 date_signalement = ?,
                                 date_debut = ?,
                                 date_fin = ?,
                                 cout = ?,
                                 statut = ?
                             WHERE id_intervention = ?";
        $statement_modification = $connexion->prepare($sql_modification);
        $statement_modification->bind_param(
            "ssssdsi",
            $type_intervention,
            $date_signalement,
            $date_debut,
            $date_fin,
            $cout,
            $statut,
            $id_intervention
        );
        $statement_modification->execute();

        $nouveau_statut_materiel = ($statut == "Terminé") ? "En service" : "En panne";
        $sql_maj_materiel_modif = "UPDATE materiels SET statut = ? WHERE id_materiel = ?";
        $statement_maj_materiel_modif = $connexion->prepare($sql_maj_materiel_modif);
        $statement_maj_materiel_modif->bind_param("si", $nouveau_statut_materiel, $id_materiel);
        $statement_maj_materiel_modif->execute();
    }

    if($action == "supprimer"){

        $id_intervention = $_POST["id_intervention"];

        if(empty($id_intervention)){
            die("Intervention invalide.");
        }

        $sql_suppression = "DELETE FROM interventions WHERE id_intervention = ?";
        $statement_suppression = $connexion->prepare($sql_suppression);
        $statement_suppression->bind_param("i", $id_intervention);
        $statement_suppression->execute();
    }
}
// RÉCUPÉRATION DES INTERVENTIONS

$sql_interventions = "SELECT
    i.id_intervention,
    i.id_materiel,
    i.type_intervention,
    i.date_signalement,
    i.date_debut,
    i.date_fin,
    i.cout,
    i.statut,
    m.code_inventaire,
    m.numero_serie
FROM interventions AS i
INNER JOIN materiels AS m
ON i.id_materiel = m.id_materiel
";

$resultat_interventions = $connexion->query($sql_interventions);


// RÉCUPÉRATION DES MATÉRIELS

$sql_materiels = "SELECT
    id_materiel,
    code_inventaire,
    numero_serie,
    statut
FROM materiels";

$resultat_materiels = $connexion->query($sql_materiels);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Intervention-parc_informatqiue</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <div class="app">
        <aside class="sidebar">
            
<div class="sidebar-logo">
                <span class="material-symbols-outlined">computer</span>
                <span>Parc Informatique</span>
            </div>

            <nav class="sidebar-nav">

                <a href="../dashboard/dashboard.php" class="sidebar-item ">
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
                <a class="sidebar-item" href="../sorties/lister.php">
                    <span class="material-symbols-outlined">output</span>
                    <span>Sorties</span>
                </a>
                <a href="../interventions/lister.php" class="sidebar-item active">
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

        </aside>
        <main class="main">
            <header class="topbar">
                <div class="topbar-title">
                    <h1>Interventions</h1>
                </div>
                <div class="search">
                    <span class="material-symbols-outlined">search</span>

                    <input type="search" placeholder="Rechercher..." id="rechercheIntervention">

                </div>
            </header>
            <section class="content">
                <div class="page-header">
                    <div>
                        <h2>Gestion des interventions</h2>
                        <p>
                            Gérez les interventions effectuées sur les matériels.
                        </p>
                    </div>
                    <button
                    type="button"
                    class="btn btn-primary"
                    onclick="ouvrirModal('modalIntervention')"
                    >
                    <span class="material-symbols-outlined">add</span>
                    Ajouter une intervention
                </button>
                </div>
                <!--tableau-->
                <div class="card">
                    <div class="card-header">
                        <h2>Liste des interventionss</h2>
                    </div>
                    <div class="table-container">
                        <table  id="tableInterventions">
                            <thead>
                                <tr>
                                    <th>Materiel</th>
                                    <th>Type d'intervention</th>
                                    <th>Date de signalement</th>
                                    <th>Date de début</th>
                                    <th>Date de fin</th>
                                    <th>Coût(en FCFA)</th>
                                    <th>Statut</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($i = $resultat_interventions->fetch_assoc()){?>
                                <tr>
                                    <td>
                                        <?= htmlspecialchars($i["code_inventaire"]) ?>
                                    </td>

                                    <td>
                                        <?=  htmlspecialchars($i["type_intervention"]); ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($i["date_signalement"]); ?>
                                    </td>

                                    <td>
                                        <?= $i["date_debut"] ? htmlspecialchars($i["date_debut"]) : "-" ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($i["date_fin"]); ?>
                                    </td>
                                    <td>
                                        <?= htmlspecialchars($i["cout"]); ?>
                                    </td>

                                    <td>
                                        <span class="badge-<?php 
                                        if($i["statut"] == 'Terminé'){
                                            echo "success";
                                        } else {
                                            echo "warning";
                                        }
                                         ?>">
                                         <?= htmlspecialchars($i['statut']); ?></span>
                                    </td>
                                    <td>
                                        <button type="button" onclick="ouvrirModal('modalModifier'), modifierIntervention(this)" class="btn btn-secondary"
                                        data-id = "<?= $i["id_intervention"] ?>"
                                        data-materiel="<?= $i["code_inventaire"] ?>"
                                        data-type = "<?= $i["type_intervention"] ?>"
                                        data-signalement="<?= $i["date_signalement"] ?>"
                                        data-debut = "<?= $i["date_debut"] ?>"
                                        data-fin="<?= $i["date_fin"] ?>"
                                        data-cout="<?= $i["cout"] ?>"
                                        data-statut = "<?= $i["statut"] ?>">Modifier</button>
                                        <form method="post" action="lister.php" onsubmit="return confirm('Voulez-vous vraiment supprimer cette intervention ?');">
                                            <input type="hidden" name="id_intervention" value="<?= $i["id_intervention"] ?>">
                                            <button type="submit" class="btn btn-danger" name="action" value="supprimer">Supprimer</button>
                                        </form>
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

<div class="modal-overlay" id="modalIntervention" style="display: none;">

<div class="modal">

<div class="modal-header">

<h2>Ajouter une Intervention</h2>
<button
type="button"
class="modal-close"
onclick="fermerModal('modalIntervention')">
&times;</button>
</div>
<form method="post" action="lister.php">
    <DIV class="modal-body">
        <div class="form-group">
            <label for="materiel">Matériel</label>
            <input
    type="text"
    name="materiel"
    id="materiel"
    placeholder="Code inventaire ou numéro de série"
    required
    style="text-transform: uppercase;"
>
        </div>
        <div class="form-group">
            <label for="type_intervention">Type d'intervention</label>
            <textarea
            type="text"
            id="type_intervention"
            name="type_intervention"
            placeholder="Entrer une description du problème ou un problème sur un endroit précis"
            required
            ></textarea>
        </div>
        <div class="form-group">
            <label for="date_signalement">Date de signalement</label>
            <input 
            type="date"
            id="date_signalement"
            name="date_signalement"
            required>
        </div>
        <div class="form-group">
            <label for="date_debut">Date de début</label>
            <input type="date" id="date_debut" name="date_debut" required>
        </div>
        <div class="form-group">
            <label for="date_fin">Date de fin</label>
            <input
            type="date"
            id="date_fin"
            name="date_fin"
            >
        </div>
        <div class="form-group">
            <label for="cout">Coût</label>
            <input 
            type="number"
            id="cout"
            name="cout"
            step="0.01"
            >
        </div>
        <div class="form-group">
            <label for="statut">Statut</label>
            <select id="statut" name="statut" required>
                <option>--Sélectionner une avancée de l'intervention--</option>
                <option value="En cours">En cours</option>
                <option value="Terminé">Terminé</option>
            </select>
        </div>
    </DIV>
    <div class="modal-footer">
        <button
        type="button"
        class="btn btn-secondary"
        onclick="fermerModal('modalIntervention')">
        Annuler
    </button>
    <button
    type="submit"
    class="btn btn-primary"
    name="action"
    value="ajouter">Ajouter</button>

    </div>
</form>
</div>
</div>
<div class="modal-overlay" id="modalModifier" style="display: none;">
    <div class="modal">
        <div class="modal-header">
            <h2>Modifier une Intervention</h2>
            <button
            type="button"
            class="modal-close"
            onclick="fermerModal('modalModifier')">&times;</button>
        </div>
        <form method="post" action="lister.php">
            <div class="modal-body">
                <div class="form-group">
                    <input type="hidden" name="id_intervention" value="" id="id_intervention">
                </div>
                <div class="form-group">
                    <label for="materiel">Matériel</label>
                    <input type="text" name="materiel" id="materiel_modifier" pattern="[A-Za-z]{3}-[0-9]+" style="text-transform: uppercase;">
                </div>
                <div class="form-group">
                    <label for="type_intervention_modifier">Type d'intervention</label>
                    <textarea
                    id="type_intervention_modifier"
                    name="type_intervention"
                    readonly
                    ></textarea>
                </div>
                <div class="form-group">
                    <label for="date_signalement_modifier">Date de signalement</label>
                    <input type="date" id="date_signalement_modifier" name="date_signalement" readonly>
                </div>
                <div class="form-group">
                    <label for="date_debut_modifier">Date de début</label>
                    <input type="date" id="date_debut_modifier" name="date_debut" readonly>
                </div>
                <div class="form-group">
                    <label for="date_fin_modifier">Date de fin</label>
                    <input type="date" id="date_fin_modifier" name="date_fin" required>
                </div>
                <div class="form-group">
                    <label for="cout_modifier">Coût</label>
                    <input type="number" step="0.01" id="cout_modifier" name="cout" require>
                </div>
                <div class="form-group">
                    <label for="statut_modifier">Statut</label>
                    <select id="statut_modifier" name="statut" require>
                        <option>--Séléctionner une avancée de l'intervention</option>
                        <option value="En cours">En cours</option>
                        <option value="Terminé">Terminé</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="fermerModal('modalModifier')">Annuler</button>
                <button type="submit" class="btn btn-primary" name="action" value="modifier">Ajouter</button>
            </div>
        </form>
    </div>
</div>
<form method="POST" action="lister.php" onsubmit="return confirm('Voulez-vous vraiment supprimer cette intervention ?');" id="modalSupprimer">
    <input type="hidden" name="id_intervention" value="<?= $i['id_intervention'] ?>">
    <button type="submit" class="btn btn-danger" name="action" value="supprimer">Supprimer</button>
</form>
    <script>
        function ouvrirModal(id){
            document.getElementById(id).style.display = 'flex';
        }
        function fermerModal(id){
            document.getElementById(id).style.display = 'none';
        }
        function modifierIntervention(bouton){
            document.getElementById("id_intervention").value = bouton.dataset.id;
            document.getElementById("materiel_modifier").value = bouton.dataset.materiel;
            document.getElementById("type_intervention_modifier").value = bouton.dataset.type;
            document.getElementById("date_signalement_modifier").value = bouton.dataset.signalement;
            document.getElementById("date_debut_modifier").value = bouton.dataset.debut;
            document.getElementById("date_fin_modifier").value = bouton.dataset.fin;
            document.getElementById("cout_modifier").value = bouton.dataset.cout;
            document.getElementById("statut_modifier").value = bouton.dataset.statut;
            ouvrirModal('modalModifier');

        }
    </script>
</body>
</html>