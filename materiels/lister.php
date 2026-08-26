<?php 
require_once "../config/connexion.php";

// Traitement de l'ajout
$message = "";
$type_message = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'ajouter') {
    $code_inventaire   = $_POST['code_inventaire'];
    $id_type_materiel  = $_POST['id_type_materiel'];
    $marque            = $_POST['marque'];
    $modele            = $_POST['modele'];
    $numero_serie      = $_POST['numero_serie'];
    $date_acquisition  = $_POST['date_acquisition'];
    $prix_acquisition  = $_POST['prix_acquisition'];
    $statut            = $_POST['statut'];
    $sql_insert = "INSERT INTO materiels 
        (code_inventaire, id_type_materiel, marque, modele, numero_serie, date_acquisition, prix_acquisition, statut) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)";

    $stmt = $connexion->prepare($sql_insert);
    $stmt->bind_param("sissssss", 
        $code_inventaire, $id_type_materiel, $marque, $modele, 
        $numero_serie, $date_acquisition, $prix_acquisition, $statut
    );
    try {
        $stmt->execute();
        $stmt->close();
        header("Location: lister.php");
        exit();
    } catch (mysqli_sql_exception $e) {
        if ($e->getCode() == 1062) { // code MySQL pour duplicate entry
            $message = "Ce numéro de série ou code d'inventaire existe déjà.";
            $type_message = "error";
        } else {
            throw $e; // autre erreur, on la laisse remonter
        }
    }
}

// Traitement de la modification
if (
    $_SERVER['REQUEST_METHOD'] === 'POST'
    && isset($_POST['action'])
    && $_POST['action'] === 'modifier'
) {
    $id_materiel      = $_POST['id_materiel'];
    $code_inventaire  = $_POST['code_inventaire'];
    $id_type_materiel = $_POST['id_type_materiel'];
    $marque           = $_POST['marque'];
    $modele           = $_POST['modele'];
    $numero_serie     = $_POST['numero_serie'];
    $date_acquisition = $_POST['date_acquisition'];
    $prix_acquisition = $_POST['prix_acquisition'];
    $statut           = $_POST['statut'];

    $sql_update = "UPDATE materiels
                   SET code_inventaire = ?,
                       id_type_materiel = ?,
                       marque = ?,
                       modele = ?,
                       numero_serie = ?,
                       date_acquisition = ?,
                       prix_acquisition = ?,
                       statut = ?
                   WHERE id_materiel = ?";

    $stmt = $connexion->prepare($sql_update);

    $stmt->bind_param(
        "sissssdsi",
        $code_inventaire,
        $id_type_materiel,
        $marque,
        $modele,
        $numero_serie,
        $date_acquisition,
        $prix_acquisition,
        $statut,
        $id_materiel
    );

    try {
        $stmt->execute();
        $stmt->close();

        header("Location: lister.php");
        exit();

    } catch (mysqli_sql_exception $e) {

        if ($e->getCode() == 1062) {
            $message = "Ce numéro de série ou code d'inventaire existe déjà.";
            $type_message = "error";
        } else {
            throw $e;
        }
    }
}

// Traitement de la suppression
if (
    $_SERVER['REQUEST_METHOD'] === 'POST'
    && isset($_POST['action'])
    && $_POST['action'] === 'supprimer'
) {
    $id_materiel = $_POST['id_materiel'];

    $sql_delete = "DELETE FROM materiels WHERE id_materiel = ?";

    $stmt = $connexion->prepare($sql_delete);
    $stmt->bind_param("i", $id_materiel);

    $stmt->execute();
    $stmt->close();

    header("Location: lister.php");
    exit();
}
// recupérer les types de matériels
// ... reste inchangé
//recupérer les types de matériels
$sql_types_materiels = "SELECT id_type_materiel, nom_type FROM types_materiels";
$resultat_types_materiels = $connexion->query($sql_types_materiels);
$types_materiels = [];
while($r = $resultat_types_materiels->fetch_assoc()){
    $types_materiels[] = $r;
} 
//recuperer le matériel dans materiels
$sql_materiels = "SELECT m.code_inventaire, m.marque, m.modele,
m.numero_serie, m.date_acquisition, m.prix_acquisition, m.statut,
m.id_materiel, t.nom_type, m.id_type_materiel FROM materiels AS m INNER JOIN types_materiels AS t 
ON m.id_type_materiel = t.id_type_materiel
 ";
 $resultat_materiels = $connexion->query($sql_materiels);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Materiel_parc_informatique</title>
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

        <a href="../dashboard/dashboard.php" class="sidebar-item">
            <span class="material-symbols-outlined">dashboard</span>
            <span>Dashboard</span>
        </a>

        <a href="lister.php" class="sidebar-item active">
            <span class="material-symbols-outlined">devices</span>
            <span>Matériels</span>
        </a>
        <a href="../postes/lister.php" class="sidebar-item">
            <span class="material-symbols-outlined">computer</span>
            <span>Postes</span>
        </a>
        <a href="../postes/lister.php" class="sidebar-item">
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
        <main class="main">
            <header class="topbar">
    <div class="topbar-title">
        <h1>Matériels</h1>
    </div>
    <div class="search">
        <span class="material-symbols-outlined">search</span>
        <input type="search" id="rechercheMateriel" placeholder="Rechercher...">
        <button class="search-clear" type="button">
            <span class="material-symbols-outlined">close</span>
        </button>
    </div>
</header>
            <section class="content">
                <div class="card">
                    <button type="button" class="btn btn-primary" onclick="ouvrirModal('modalAjout')">Ajouter un matériel</button>
                    <?php if ($message) { ?>
    <div class="message message-<?= $type_message ?>"><?= htmlspecialchars($message) ?></div>
<?php } ?>
    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>Code inventaire</th>
                    <th>Type</th>
                    <th>Marque</th>
                    <th>Modèle</th>
                    <th>N° série</th>
                    <th>Date d'acquisition</th>
                    <th>Prix</th>
                    <th>Statut</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($m = $resultat_materiels->fetch_assoc()) { ?>
                <tr>
                    <td><?= htmlspecialchars($m["code_inventaire"]); ?></td>
                    <td><?= htmlspecialchars($m["nom_type"]); ?></td>
                    <td><?= htmlspecialchars($m["marque"]) ?></td>
                    <td><?= htmlspecialchars($m["modele"]) ?></td>
                    <td><?= htmlspecialchars($m["numero_serie"]); ?></td>
                    <td><?= htmlspecialchars($m["date_acquisition"]); ?></td>
                    <td><?= htmlspecialchars($m["prix_acquisition"]); ?></td>
                    <td><span class="badge-<?php if($m["statut"] == "En service"){echo 'success';} elseif($m["statut"] == "En panne"){echo 'warning';}else{echo 'danger';} ?>  badge"><?= htmlspecialchars($m["statut"]); ?></span></td>
                    <td>
    <button
        type="button"
        class="btn btn-secondary"
        onclick="modifierMateriel(
            <?= $m['id_materiel'] ?>,
            <?= htmlspecialchars(json_encode($m['code_inventaire'])) ?>,
            <?= $m['id_type_materiel'] ?>,
            <?= htmlspecialchars(json_encode($m['marque'])) ?>,
            <?= htmlspecialchars(json_encode($m['modele'])) ?>,
            <?= htmlspecialchars(json_encode($m['numero_serie'])) ?>,
            <?= htmlspecialchars(json_encode($m['date_acquisition'])) ?>,
            <?= htmlspecialchars(json_encode($m['prix_acquisition'])) ?>,
            <?= htmlspecialchars(json_encode($m['statut'])) ?>
        )"
    >
        Modifier
    </button>
    <td>
    <form method="post" action="lister.php"
          onsubmit="return confirm('Voulez-vous vraiment supprimer ce matériel ?');">

        <input type="hidden" name="action" value="supprimer">
        <input type="hidden" name="id_materiel" value="<?= $m['id_materiel'] ?>">

        <button type="submit" class="btn btn-danger">
            Supprimer
        </button>

    </form>
</td>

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
    <div class="modal-overlay" id="modalAjout" style="display:none;">
    <div class="modal">
        <form method="post" action="lister.php">
            <input type="hidden" name="action" value="ajouter">
            <div class="modal-header">
                <h2>Ajouter un matériel</h2>
                <button type="button" class="modal-close" onclick="fermerModal('modalAjout')">&times;</button>
            </div>
            <div class="modal-body">

                <div class="form-group">
                    <label for="code_inventaire">Code d'inventaire</label>
                    <input type="text" id="code_inventaire" name="code_inventaire" pattern= "[A-Za-z]{3}-[0-9]+" style="text-transform: uppercase;" required>
                </div>

                <div class="form-group">
                    <label for="id_type_materiel">Type de matériel</label>
                    <select id="id_type_materiel" name="id_type_materiel" required>
                        <option value="">-- Choisir --</option>
                        <?php foreach ($types_materiels as $t) { ?>
                            <option value="<?= $t['id_type_materiel'] ?>"><?= htmlspecialchars($t['nom_type']) ?></option>
                        <?php } ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="marque">Marque</label>
                    <input type="text" id="marque" name="marque">
                </div>

                <div class="form-group">
                    <label for="modele">Modèle</label>
                    <input type="text" id="modele" name="modele">
                </div>

                <div class="form-group">
                    <label for="numero_serie">Numéro de série</label>
                    <input type="text" id="numero_serie" name="numero_serie">
                </div>

                <div class="form-group">
                    <label for="date_acquisition">Date d'acquisition</label>
                    <input type="date" id="date_acquisition" name="date_acquisition" required>
                </div>

                <div class="form-group">
                    <label for="prix_acquisition">Prix d'acquisition</label>
                    <input type="number" step="0.01" id="prix_acquisition" name="prix_acquisition">
                </div>

                <div class="form-group">
                    <label for="statut">Statut</label>
                    <select id="statut" name="statut" required>
                        <option value="En service">En service</option>
                        <option value="En panne">En panne</option>
                        <option value="HS">HS</option>
                    </select>
                </div>

            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="fermerModal('modalAjout')">Annuler</button>
                <button type="submit" class="btn btn-primary">Enregistrer</button>
            </div>
        </form>
    </div>
</div>
<div class="modal-overlay" id="modalModification" style="display:none;">
    <div class="modal">
        <form method="post" action="lister.php">

            <input type="hidden" name="action" value="modifier">
            <input type="hidden" name="id_materiel" id="modifier_id_materiel">

            <div class="modal-header">
                <h2>Modifier un matériel</h2>
                <button type="button" class="modal-close"
                        onclick="fermerModal('modalModification')">&times;</button>
            </div>

            <div class="modal-body">

                <div class="form-group">
                    <label for="modifier_code_inventaire">Code d'inventaire</label>
                    <input type="text"
                           id="modifier_code_inventaire"
                           name="code_inventaire"
                           required>
                </div>

                <div class="form-group">
                    <label for="modifier_id_type_materiel">Type de matériel</label>
                    <select id="modifier_id_type_materiel"
                            name="id_type_materiel"
                            required>
                        <option value="">-- Choisir --</option>

                        <?php foreach ($types_materiels as $t) { ?>
                            <option value="<?= $t['id_type_materiel'] ?>">
                                <?= htmlspecialchars($t['nom_type']) ?>
                            </option>
                        <?php } ?>

                    </select>
                </div>

                <div class="form-group">
                    <label for="modifier_marque">Marque</label>
                    <input type="text"
                           id="modifier_marque"
                           name="marque">
                </div>

                <div class="form-group">
                    <label for="modifier_modele">Modèle</label>
                    <input type="text"
                           id="modifier_modele"
                           name="modele">
                </div>

                <div class="form-group">
                    <label for="modifier_numero_serie">Numéro de série</label>
                    <input type="text"
                           id="modifier_numero_serie"
                           name="numero_serie">
                </div>

                <div class="form-group">
                    <label for="modifier_date_acquisition">Date d'acquisition</label>
                    <input type="date"
                           id="modifier_date_acquisition"
                           name="date_acquisition">
                </div>

                <div class="form-group">
                    <label for="modifier_prix_acquisition">Prix d'acquisition</label>
                    <input type="number"
                           step="0.01"
                           id="modifier_prix_acquisition"
                           name="prix_acquisition">
                </div>

                <div class="form-group">
                    <label for="modifier_statut">Statut</label>
                    <select id="modifier_statut"
                            name="statut"
                            required>
                        <option value="En service">En service</option>
                        <option value="En panne">En panne</option>
                        <option value="HS">HS</option>
                    </select>
                </div>

            </div>

            <div class="modal-footer">
                <button type="button"
                        class="btn btn-secondary"
                        onclick="fermerModal('modalModification')">
                    Annuler
                </button>

                <button type="submit"
                        class="btn btn-primary">
                    Enregistrer les modifications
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
function ouvrirModal(id) {
    document.getElementById(id).style.display = 'flex';
}

function fermerModal(id) {
    document.getElementById(id).style.display = 'none';
}

function modifierMateriel(
    id,
    codeInventaire,
    idTypeMateriel,
    marque,
    modele,
    numeroSerie,
    dateAcquisition,
    prixAcquisition,
    statut
) {
    document.getElementById('modifier_id_materiel').value = id;
    document.getElementById('modifier_code_inventaire').value = codeInventaire;
    document.getElementById('modifier_id_type_materiel').value = idTypeMateriel;
    document.getElementById('modifier_marque').value = marque;
    document.getElementById('modifier_modele').value = modele;
    document.getElementById('modifier_numero_serie').value = numeroSerie;
    document.getElementById('modifier_date_acquisition').value = dateAcquisition;
    document.getElementById('modifier_prix_acquisition').value = prixAcquisition;
    document.getElementById('modifier_statut').value = statut;

    ouvrirModal('modalModification');
}
const recherche = document.getElementById("rechercheMateriel");
const lignes = document.querySelectorAll("tbody tr");

recherche.addEventListener("input", function () {
    const texte = this.value.toLowerCase().trim();

    lignes.forEach(function (ligne) {
        const contenu = ligne.textContent.toLowerCase();

        if (contenu.includes(texte)) {
            ligne.style.display = "";
        } else {
            ligne.style.display = "none";
        }
    });
});
</script>
</body>
</html>