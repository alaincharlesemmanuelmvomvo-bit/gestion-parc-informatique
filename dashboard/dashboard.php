<?php 
require_once "../config/connexion.php";
// Récupération des statistiques des matériels
$sql_statistiques = "SELECT 
    COUNT(id_materiel) AS nombre_materiels,
    COALESCE(SUM(CASE WHEN statut = 'En panne' THEN 1 ELSE 0 END), 0) AS materiels_en_panne,
    COALESCE(SUM(CASE WHEN statut = 'En service' THEN 1 ELSE 0 END),0) AS materiels_en_service
    FROM materiels";

$resultat_statistiques = $connexion->query($sql_statistiques);
$statistiques = $resultat_statistiques->fetch_assoc();


// Récupération du nombre de postes
$sql_postes = "SELECT COUNT(id_poste) AS nombre_postes FROM postes";

$resultat_postes = $connexion->query($sql_postes);
$nombre_postes = $resultat_postes->fetch_assoc(); 
//affichage des dernières affectations
$sql_information_affectation = "SELECT a.id_affectation,a.date_affectation, a.date_retrait, a.statut, m.code_inventaire, p.numero_poste FROM affectations AS a INNER JOIN postes AS p ON a.id_poste = p.id_poste INNER JOIN materiels AS m ON a.id_materiel = m.id_materiel ORDER BY    a.date_affectation DESC LIMIT 5 ";
$information_affectation = $connexion->query($sql_information_affectation);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Parc-Informatique</title>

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

                <a href="../dashboard/dashboard.php" class="sidebar-item active">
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
                    <h1>Dashboard</h1>
                </div>
                <div class="search">
                    <span class="material-symbols-outlined">search</span>

                    <input type="search" placeholder="Rechercher...">

                    <button class="search-clear" type="button">
                        <span class="material-symbols-outlined">close</span>
                    </button>
                </div>
            </header>

            <section class="content">
                <div class="stats-grid">

                    <div class="card stat-card">
                        <span class="material-symbols-outlined">devices</span>
                        <div class="stat-info">
                            <span class="stat-value"><?= $statistiques["nombre_materiels"] ?></span>
                            <span class="stat-label">Matériels</span>
                        </div>
                    </div>

    <div class="card stat-card">
        <span class="material-symbols-outlined">computer</span>
        <div class="stat-info">
            <span class="stat-value"><?= $nombre_postes["nombre_postes"] ?></span>
            <span class="stat-label">Postes</span>
        </div>
    </div>

    <div class="card stat-card">
        <span class="material-symbols-outlined">build</span>
        <div class="stat-info">
            <span class="stat-value"><?= $statistiques["materiels_en_panne"] ?></span>
            <span class="stat-label">Matériels en dépannage</span>
        </div>
    </div>

    <div class="card stat-card">
        <span class="material-symbols-outlined">assignment_ind</span>
        <div class="stat-info">
            <span class="stat-value"><?= $statistiques["materiels_en_service"] ?></span>
            <span class="stat-label">Matériels affectés</span>
        </div>
    </div>

</div>
<div class="card">
    <div class="card-header">
        <h2>Dernières affectations</h2>
    </div>

    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>Matériel</th>
                    <th>Poste</th>
                    <th>Date d'affectation</th>
                    <th>Date de retrait</th>
                    <th>Statut</th>
                </tr>
            </thead>

            <tbody>
                <?php while($ligne_information_affectation = $information_affectation->fetch_assoc()){?>
                <tr>
                    <td><?=  htmlspecialchars($ligne_information_affectation["code_inventaire"]); ?></td>
                    <td><?=  htmlspecialchars($ligne_information_affectation["numero_poste"]); ?></td>
                    <td><?=  htmlspecialchars($ligne_information_affectation["date_affectation"]); ?></td>
                    <td><?=  htmlspecialchars($ligne_information_affectation["date_retrait"]) ?></td>
                    <td><?=  htmlspecialchars($ligne_information_affectation["statut"]) ?></td>
                </tr>
                <?php } ?>
            </tbody>
        </table>
    </div>
</div>
            </section>

        </main>

    </div>

</body>
</html>