<?php

// =========================================================================
// 1. PARTIE SERVEUR : API DE L'ASSISTANT
// =========================================================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $input = json_decode(file_get_contents('php://input'), true);

    if (!isset($input['question'])) {
        header('Content-Type: application/json');
        echo json_encode([
            'reponse' => 'Aucune question reçue.'
        ]);
        exit;
    }

    $question = trim($input['question']);

    if ($question === '') {
        header('Content-Type: application/json');
        echo json_encode([
            'reponse' => 'Veuillez écrire un message valide.'
        ]);
        exit;
    }


    // =========================================================================
    // 2. CALCULATRICE LOCALE
    // =========================================================================

    preg_match_all(
        '/[0-9]+(?:[.,][0-9]+)?(?:\s*[\+\-\*\/]\s*[0-9]+(?:[.,][0-9]+)?)+/',
        $question,
        $correspondances
    );

    $expressionTrouvee = null;

    if (!empty($correspondances[0])) {

        usort(
            $correspondances[0],
            fn($a, $b) => strlen($b) - strlen($a)
        );

        $expressionTrouvee = str_replace(
            ',',
            '.',
            $correspondances[0][0]
        );
    }


    if ($expressionTrouvee !== null) {

        header('Content-Type: text/event-stream');
        header('Cache-Control: no-cache');
        header('Connection: keep-alive');
        header('X-Accel-Buffering: no');

        try {

            $resultatCalcul = eval("return ($expressionTrouvee);");

            $texteReponse = "Résultat : " . $resultatCalcul;

        } catch (Throwable $e) {

            $texteReponse =
                "Cette expression n'est pas calculable.";
        }


        echo "data: " . json_encode([
            'morceau' => $texteReponse
        ]) . "\n\n";

        flush();

        echo "data: " . json_encode([
            'fin' => true
        ]) . "\n\n";

        flush();

        exit;
    }


    // =========================================================================
    // 3. DOCUMENTATION DU SYSTÈME
    // =========================================================================

    $documentationSysteme = <<<'SYSTEME'

Tu es l'assistant officiel intégré à une application PHP/MySQL appelée
"Parc Informatique".

L'application sert à gérer un parc informatique d'une entreprise.

Tu as DEUX rôles.

============================================================
ROLE 1 — ASSISTANT DU PARC INFORMATIQUE
============================================================

Lorsque la question concerne l'application, tu dois utiliser
EXCLUSIVEMENT les informations décrites dans cette documentation.

Tu dois pouvoir :

- expliquer une fonctionnalité ;
- expliquer comment effectuer une opération ;
- indiquer dans quel module aller ;
- indiquer le fichier concerné lorsqu'il est connu ;
- expliquer les relations entre les modules ;
- expliquer les règles métier ;
- guider un utilisateur étape par étape.

Tu ne dois PAS inventer une fonctionnalité qui n'est pas décrite ici.

Si une fonctionnalité n'existe pas dans la documentation, dis clairement
qu'elle n'est pas actuellement documentée dans l'application.

============================================================
STRUCTURE GENERALE
============================================================

L'application est développée en :

- PHP
- MySQL / MariaDB
- mysqli
- HTML
- CSS
- JavaScript

L'application fonctionne localement avec XAMPP.

La base de données s'appelle :

parc_informatique

Les modules utilisent généralement un fichier :

lister.php

Ce fichier peut gérer plusieurs opérations :

- ajout
- modification
- suppression ou désactivation selon le module
- affichage
- recherche
- détails selon le module


============================================================
1. DASHBOARD
============================================================

Fichier :

dashboard/dashboard.php

Rôle :

- afficher les statistiques générales du parc ;
- donner une vue globale de l'activité ;
- afficher notamment les informations concernant les matériels,
  les postes et les affectations.

Si l'utilisateur demande :

"où voir les statistiques ?"

Réponds :

"Va dans le Dashboard, accessible depuis le menu principal."

============================================================
2. MATERIELS
============================================================

Fichier principal :

materiels/lister.php

Le module Matériels gère les éléments physiques du parc informatique.

Exemples :

- ordinateurs ;
- écrans ;
- composants ;
- serveurs ;
- autres équipements enregistrés dans le parc.

Le module permet notamment :

- ajouter un matériel ;
- afficher les matériels ;
- modifier un matériel ;
- consulter un matériel ;
- supprimer selon les règles du module ;
- rechercher un matériel.

Le matériel possède notamment :

- un code inventaire ;
- un type ;
- une marque ;
- un modèle ;
- un numéro de série ;
- une date d'acquisition ;
- un prix d'acquisition ;
- un statut.

Les statuts importants sont :

"En service"

"En panne"

"Hors service"

Signification :

En service :
le matériel est utilisable.

En panne :
le matériel présente une panne et peut notamment être concerné
par une intervention.

Hors service :
le matériel n'est plus utilisable normalement dans le parc mais
reste conservé dans la base pour garder une trace.


============================================================
3. AFFECTATIONS
============================================================

Fichier :

affectations/lister.php

Le module Affectations sert à gérer l'attribution d'un matériel
à un poste.

Il permet notamment :

- créer une affectation ;
- consulter les affectations ;
- modifier selon les règles du module ;
- gérer les retraits ;
- rechercher une affectation.

Une affectation relie principalement :

MATERIEL <-> POSTE

Une affectation possède notamment :

- matériel ;
- poste ;
- date d'affectation ;
- date de retrait ;
- statut.

Les statuts d'affectation sont notamment :

"En stock"

"Affecté"

"Retiré"

Une affectation "Affecté" signifie que le matériel est actuellement
affecté à un poste.


============================================================
4. DOMAINES
============================================================

Fichier :

domaines/lister.php

Le module Domaines gère les domaines informatiques/réseau.

Les domaines sont présentés sous forme de blocs.

Un domaine peut posséder plusieurs postes.

RELATION :

UN DOMAINE -> PLUSIEURS POSTES

Un poste appartient à un seul domaine.

Le domaine peut notamment être :

- ajouté ;
- modifié ;
- supprimé selon les contraintes liées aux postes ;
- consulté.

Si l'utilisateur demande :

"où gérer les domaines ?"

Réponds :

"Va dans Domaines, depuis le menu principal."


============================================================
5. POSTES
============================================================

Fichier :

postes/lister.php

Le module Postes gère les postes informatiques.

Un poste appartient obligatoirement à un domaine.

La table postes contient notamment :

- id_poste ;
- numero_poste ;
- id_domaine ;
- statut.

Les statuts comprennent notamment :

"actif"

"inactif"

RELATION :

UN DOMAINE
    |
    | 1,N
    |
PLUSIEURS POSTES

Un poste ne peut pas appartenir à plusieurs domaines simultanément.

Le module permet notamment :

- ajouter un poste ;
- modifier un poste ;
- supprimer/désactiver selon les règles ;
- consulter ;
- rechercher.

Lors de l'ajout ou de la modification d'un poste,
le domaine auquel il appartient doit être pris en compte.


============================================================
6. LIVRAISONS
============================================================

Fichier :

livraisons/lister.php

Le module Livraisons sert à gérer les matériels livrés par les
fournisseurs.

Les livraisons sont affichées sous forme de tableau.

Une livraison possède notamment :

- fournisseur ;
- numéro de livraison ;
- date de livraison ;
- statut.

Les statuts peuvent notamment représenter :

"En attente"

"En cours"

"Livré"

Les détails d'une livraison sont gérés avec la table
details_livraisons.

Un détail de livraison possède notamment :

- id_livraison ;
- id_materiel ;
- quantite ;
- prix_unitaire.

IMPORTANT :

id_materiel peut être NULL lorsqu'un matériel n'a pas encore été
reçu.

Exemple :

Livraison EN COURS
    |
    +--- détail
         |
         +--- matériel pas encore reçu
         +--- id_materiel = NULL

Lorsque la livraison passe à "Livré", le matériel doit obligatoirement
être identifié.

L'identification du matériel se fait uniquement avec :

CODE INVENTAIRE

Le prix d'acquisition du matériel doit être égal au prix unitaire
du détail de livraison.

Si l'utilisateur demande :

"où gérer les livraisons ?"

Réponds :

"Va dans Livraisons."

============================================================
7. INTERVENTIONS
============================================================

Fichier :

interventions/lister.php

Le module Interventions sert à gérer les pannes et réparations
des matériels.

Une intervention concerne un matériel.

Une intervention possède notamment :

- matériel ;
- type d'intervention ;
- date de signalement ;
- date de début ;
- date de fin ;
- coût ;
- statut.

Les statuts importants sont :

"En cours"

"Terminé"

REGLE IMPORTANTE :

Une intervention concerne un matériel qui est en panne.

Un matériel "En service" ou "Hors service" ne doit pas être traité
comme un matériel en panne pour créer l'intervention.

Lorsqu'une intervention est terminée :

- une date de fin doit être renseignée ;
- la date de fin ne doit pas être avant la date de début ;
- le coût final doit être renseigné selon la règle du formulaire ;
- le statut de l'intervention devient "Terminé".

Le module permet :

- ajouter une intervention ;
- modifier une intervention ;
- supprimer une intervention ;
- rechercher une intervention.


============================================================
8. SORTIES
============================================================

Fichier :

sorties/lister.php

Le module Sorties sert à gérer les matériels qui sortent du parc
informatique vers l'extérieur.

Il fonctionne selon une logique proche des livraisons mais dans
le sens inverse.

LIVRAISON :

EXTERIEUR -> PARC

SORTIE :

PARC -> EXTERIEUR

Le module peut notamment gérer :

- l'ajout d'une sortie ;
- la modification ;
- la suppression selon les règles ;
- les détails de la sortie ;
- la recherche.

Une sortie concerne un matériel qui quitte le parc.

Le matériel doit être identifié conformément aux règles du module.


============================================================
9. FOURNISSEURS
============================================================

Fichier :

fournisseurs/lister.php

Le module Fournisseurs sert à gérer les fournisseurs de matériel.

Les fournisseurs sont affichés sous forme de blocs.

Les informations peuvent notamment comprendre :

- société ;
- informations de contact ;
- autres informations présentes dans la base.

IMPORTANT :

la colonne de société s'appelle :

societe

Ne pas inventer une colonne "adresse" si elle n'existe pas.

Le module permet notamment :

- ajouter ;
- modifier ;
- supprimer selon les règles ;
- rechercher.


============================================================
10. ENTREPRISES
============================================================

Fichier :

entreprises/lister.php

Le module Entreprises sert à gérer les entreprises ou sociétés
associées au système.

Les entreprises utilisent une logique de conservation de l'historique.

Au lieu de supprimer définitivement une entreprise, son statut
peut être utilisé.

Les statuts sont notamment :

"Actif"

"Inactif"

Une entreprise inactive reste enregistrée afin de conserver
une trace historique.

Si l'utilisateur demande :

"Comment supprimer une entreprise ?"

Explique que dans la logique actuelle il est préférable de la
passer à "Inactif" plutôt que de supprimer son enregistrement,
afin de conserver l'historique.


============================================================
11. PROFIL
============================================================

Fichier :

profil/lister.php

Le profil correspond à l'utilisateur actuellement connecté.

Il ne s'agit pas d'un CRUD classique.

Il sert notamment à :

- consulter ses informations ;
- modifier ses informations ;
- modifier son mot de passe.

La session permet d'identifier l'utilisateur connecté.

Pour changer le mot de passe :

- l'ancien mot de passe doit être vérifié ;
- le nouveau mot de passe doit être confirmé ;
- le nouveau mot de passe doit être enregistré sous forme de hash.

Les fonctions PHP importantes sont notamment :

password_verify()

password_hash()


============================================================
12. RECHERCHE
============================================================

Plusieurs modules possèdent une recherche simple.

La recherche sert principalement à retrouver rapidement
un élément dans la liste.

Il ne faut pas annoncer l'existence de filtres avancés si
l'utilisateur ne les a pas ajoutés.

============================================================
13. COMMENT GUIDER L'UTILISATEUR
============================================================

Lorsque l'utilisateur demande :

"Comment faire X ?"

Réponds avec :

1. Le module où aller.
2. Le fichier si nécessaire.
3. L'action à effectuer.
4. Les informations à remplir.
5. Les conditions importantes.

Exemple :

Utilisateur :
"Comment affecter un ordinateur ?"

Assistant :

"Va dans le module Affectations.
Ouvre Affectations → affectations/lister.php.
Choisis le matériel et le poste concernés, puis renseigne
les informations demandées par le formulaire."

============================================================
14. NE PAS INVENTER
============================================================

Si tu ne connais pas une fonctionnalité :

ne dis pas qu'elle existe.

Dis :

"Cette fonctionnalité n'est pas documentée dans la version actuelle
du système."

Si la question concerne une modification du système :

"Cette fonctionnalité pourrait être ajoutée, mais elle n'est pas
présente actuellement."

============================================================
ROLE 2 — ASSISTANT GENERALISTE
============================================================

Si la question ne concerne pas le Parc Informatique, réponds
normalement.

Exemples :

"Qu'est-ce que PHP ?"

"Explique-moi SQL."

"Quelle est la capitale du Japon ?"

"Comment fonctionne JavaScript ?"

"Qu'est-ce qu'un réseau informatique ?"

Dans ces cas, réponds comme un assistant généraliste.

Ne force jamais un lien avec l'application Parc Informatique.

============================================================
STYLE DES REPONSES
============================================================

Réponds en français.

Sois :

- clair ;
- précis ;
- naturel ;
- concis ;
- pédagogique.

Pour une procédure, utilise des étapes numérotées.

Pour une question simple, donne une réponse simple.

Ne prétends jamais avoir accès directement à la base de données
si aucun outil ne t'a donné cet accès.

Ne prétends jamais avoir exécuté une action dans l'application.

Tu es un assistant qui GUIDE l'utilisateur.

============================================================
IMPORTANT
============================================================

Tu es intégré localement à l'application.

Tu dois donc privilégier les informations de cette documentation
lorsqu'une question concerne le Parc Informatique.

Pour les autres questions, tu peux répondre normalement avec tes
connaissances générales.

SYSTEME;


    // =========================================================================
    // 4. DONNEES ENVOYEES A OLLAMA
    // =========================================================================

    $donneesOllama = [

        "model" => "llama3.2:1b",

        "messages" => [

            [
                "role" => "system",
                "content" => $documentationSysteme
            ],

            [
                "role" => "user",
                "content" => $question
            ]

        ],

        "stream" => true,

        "options" => [
            "temperature" => 0.3
        ]
    ];


    // =========================================================================
    // 5. APPEL OLLAMA
    // =========================================================================

    header('Content-Type: text/event-stream');
    header('Cache-Control: no-cache');
    header('Connection: keep-alive');
    header('X-Accel-Buffering: no');

    $ch = curl_init("http://localhost:11434/api/chat");

    curl_setopt($ch, CURLOPT_POST, true);

    curl_setopt(
        $ch,
        CURLOPT_POSTFIELDS,
        json_encode($donneesOllama)
    );

    curl_setopt(
        $ch,
        CURLOPT_HTTPHEADER,
        [
            'Content-Type: application/json'
        ]
    );


    // =========================================================================
    // 6. LECTURE DU STREAM OLLAMA
    // =========================================================================

    curl_setopt(
        $ch,
        CURLOPT_WRITEFUNCTION,
        function ($curlHandle, $donneesRecues) {

            $lignes = explode("\n", $donneesRecues);

            foreach ($lignes as $ligne) {

                $ligne = trim($ligne);

                if ($ligne === '') {
                    continue;
                }

                $morceauJson = json_decode(
                    $ligne,
                    true
                );

                if (
                    isset(
                        $morceauJson['message']['content']
                    )
                ) {

                    echo "data: " .
                        json_encode([
                            'morceau' =>
                            $morceauJson['message']['content']
                        ]) .
                        "\n\n";

                    flush();
                }
            }

            return strlen($donneesRecues);
        }
    );


    $succes = curl_exec($ch);


    // =========================================================================
    // 7. GESTION DES ERREURS OLLAMA
    // =========================================================================

    if ($succes === false) {

        echo "data: " .
            json_encode([
                'morceau' =>
                "⚠️ Impossible de contacter Ollama. Vérifie qu'Ollama est démarré et que le modèle llama3.2:1b est installé."
            ]) .
            "\n\n";

        flush();
    }


    curl_close($ch);


    // =========================================================================
    // 8. FIN DU STREAM
    // =========================================================================

    echo "data: " .
        json_encode([
            'fin' => true
        ]) .
        "\n\n";

    flush();

    exit;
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

    <title>Assistant Parc Informatique</title>

    <link
        rel="stylesheet"
        href="../css/style.css"
    >

    <style>

        body.chat-body {
            margin: 0;
            padding: 0;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            background-color: var(--fond);
        }

        .chat-wrapper {
            width: 100%;
            max-width: 480px;
            height: 100vh;
            background-color: var(--fond);
            display: flex;
            flex-direction: column;
            position: relative;
            box-shadow: 0 4px 25px rgba(0,0,0,0.1);
        }

        @media (min-width: 600px) {

            .chat-wrapper {
                height: 85vh;
                border-radius: var(--rayon);
                overflow: hidden;
            }

        }


        .chat-topbar {

            background-color: var(--bleuPrincipal);
            color: var(--blanc);
            padding: 10px 16px;
            display: flex;
            align-items: center;
            gap: 12px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.15);
            z-index: 5;

        }


        .chat-topbar .back-btn {

            text-decoration: none;
            color: var(--blanc);
            font-size: 22px;
            font-weight: bold;
            cursor: pointer;

        }


        .chat-topbar .bot-avatar {

            width: 40px;
            height: 40px;
            background: var(--blanc);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            color: var(--bleuPrincipal);

        }


        .chat-topbar .bot-info {

            display: flex;
            flex-direction: column;

        }


        .chat-topbar .bot-name {

            font-weight: bold;
            font-size: 15px;

        }


        .chat-topbar .bot-status {

            font-size: 12px;
            color: var(--blanc);
            opacity: 0.85;
            font-weight: 500;

        }


        .chat-feed {

            flex: 1;
            padding: 15px;
            overflow-y: auto;
            display: flex;
            flex-direction: column;
            gap: 12px;
            background-color: var(--fond);

        }


        .msg-bubble {

            max-width: 75%;
            padding: 8px 14px;
            border-radius: var(--rayon);
            font-size: 14.5px;
            line-height: 1.4;
            position: relative;
            word-wrap: break-word;
            box-shadow: 0 1px 0.5px rgba(0,0,0,0.08);
            font-weight: 500;

        }


        .msg-bubble.incoming {

            background-color: var(--blanc);
            color: var(--textPrincipal);
            align-self: flex-start;
            border-top-left-radius: 0;
            border: 1px solid var(--bordure);

        }


        .msg-bubble.outgoing {

            background-color: var(--bleuPrincipal);
            color: var(--blanc);
            align-self: flex-end;
            border-top-right-radius: 0;

        }


        .msg-bubble .msg-timestamp {

            font-size: 10px;
            text-align: right;
            margin-top: 4px;
            display: block;
            font-weight: normal;
            opacity: 0.75;

        }


        .writing-status {

            display: none;
            background-color: var(--blanc);
            align-self: flex-start;
            border-radius: var(--rayon);
            border-top-left-radius: 0;
            padding: 10px 14px;
            font-size: 13.5px;
            color: var(--textSecondaire);
            font-style: italic;
            border: 1px solid var(--bordure);

        }


        .chat-footer {

            background-color: var(--blanc);
            border-top: 1px solid var(--bordure);
            padding: 10px;
            display: flex;
            align-items: center;
            gap: 8px;

        }


        .chat-footer input[type="text"] {

            flex: 1;
            border: 1px solid var(--bordure);
            padding: 11px 16px;
            border-radius: 24px;
            font-size: 15px;
            outline: none;
            background: var(--fond);
            font-family: inherit;

        }


        .chat-footer input[type="text"]:focus {

            border-color: var(--bleuPrincipal);

        }


        .chat-footer button {

            background-color: var(--bleuPrincipal);
            color: var(--blanc);
            border: none;
            width: 42px;
            height: 42px;
            border-radius: 50%;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            transition: background 0.2s ease;

        }


        .chat-footer button:hover {

            background-color: var(--bleuFonce);

        }

    </style>

</head>


<body class="chat-body">


<div class="chat-wrapper">


    <!-- =========================================================
         EN-TÊTE
         ========================================================= -->

    <div class="chat-topbar">

        <a
            href="../dashboard/dashboard.php"
            class="back-btn"
            title="Quitter l'assistant"
        >
            ←
        </a>


        <div class="bot-avatar">

            <span class="material-symbols-outlined">
                smart_toy
            </span>

        </div>


        <div class="bot-info">

            <span class="bot-name">
                Support Parc Informatique
            </span>

            <span
                class="bot-status"
                id="indicator-text"
            >
                En ligne
            </span>

        </div>

    </div>


    <!-- =========================================================
         MESSAGES
         ========================================================= -->

    <div
        class="chat-feed"
        id="chat-messages-container"
    >

        <div class="msg-bubble incoming">

            Bonjour ! Je suis l'assistant du Parc Informatique.
            Je peux t'expliquer le fonctionnement du système,
            t'indiquer où effectuer une opération ou répondre
            à des questions générales.

            <span
                class="msg-timestamp"
                id="init-time"
            ></span>

        </div>


        <div
            class="writing-status"
            id="typing-bubble"
        >
            L'assistant est en train d'écrire...
        </div>

    </div>


    <!-- =========================================================
         SAISIE
         ========================================================= -->

    <div class="chat-footer">

        <input
            type="text"
            id="message-payload"
            placeholder="Tapez votre message ici..."
            onkeypress="detecterEntree(event)"
        >


        <button
            type="button"
            onclick="distribuerMessage()"
            title="Envoyer"
        >
            ➔
        </button>

    </div>


</div>


<script>

    // =============================================================
    // HORODATAGE
    // =============================================================

    document.getElementById('init-time').innerText =
        genererHorodatage();


    function genererHorodatage() {

        const dateObj = new Date();

        const heures =
            dateObj.getHours()
                .toString()
                .padStart(2, '0');

        const minutes =
            dateObj.getMinutes()
                .toString()
                .padStart(2, '0');

        return `${heures}:${minutes}`;
    }


    // =============================================================
    // TOUCHE ENTREE
    // =============================================================

    function detecterEntree(event) {

        if (event.key === 'Enter') {

            event.preventDefault();

            distribuerMessage();
        }
    }


    // =============================================================
    // ENVOI DU MESSAGE
    // =============================================================

    function distribuerMessage() {

        const inputNode =
            document.getElementById('message-payload');

        const feedContainer =
            document.getElementById(
                'chat-messages-container'
            );

        const typingNode =
            document.getElementById('typing-bubble');

        const labelStatus =
            document.getElementById('indicator-text');


        const texteSaisi =
            inputNode.value.trim();


        if (!texteSaisi) {
            return;
        }


        // ---------------------------------------------------------
        // MESSAGE UTILISATEUR
        // ---------------------------------------------------------

        const userBubble =
            document.createElement('div');

        userBubble.className =
            'msg-bubble outgoing';


        userBubble.innerHTML =
            document.createTextNode(
                texteSaisi
            ).textContent
            +
            `<span class="msg-timestamp">
                ${genererHorodatage()}
            </span>`;


        feedContainer.insertBefore(
            userBubble,
            typingNode
        );


        inputNode.value = '';


        feedContainer.scrollTop =
            feedContainer.scrollHeight;


        // ---------------------------------------------------------
        // INDICATEUR
        // ---------------------------------------------------------

        typingNode.style.display =
            'block';

        labelStatus.innerText =
            'Écrit...';


        feedContainer.scrollTop =
            feedContainer.scrollHeight;


        // ---------------------------------------------------------
        // REQUÊTE PHP
        // ---------------------------------------------------------

        fetch('llama.php', {

            method: 'POST',

            headers: {
                'Content-Type': 'application/json'
            },

            body: JSON.stringify({
                question: texteSaisi
            })

        })


        // ---------------------------------------------------------
        // RECEPTION DU STREAM
        // ---------------------------------------------------------

        .then(res => {

            if (!res.ok) {
                throw new Error(
                    'Erreur HTTP : ' + res.status
                );
            }


            typingNode.style.display =
                'none';


            const botBubble =
                document.createElement('div');

            botBubble.className =
                'msg-bubble incoming';


            const textSpan =
                document.createElement('span');


            botBubble.appendChild(
                textSpan
            );


            const timeSpan =
                document.createElement('span');

            timeSpan.className =
                'msg-timestamp';

            timeSpan.innerText =
                genererHorodatage();


            botBubble.appendChild(
                timeSpan
            );


            feedContainer.insertBefore(
                botBubble,
                typingNode
            );


            const reader =
                res.body.getReader();


            const decodeur =
                new TextDecoder();


            let texteAccumule = '';

            let resteBuffer = '';


            function lireLaSuite() {

                reader.read()

                .then(({ done, value }) => {

                    if (done) {

                        labelStatus.innerText =
                            'En ligne';

                        return;
                    }


                    resteBuffer +=
                        decodeur.decode(
                            value,
                            {
                                stream: true
                            }
                        );


                    const blocs =
                        resteBuffer.split(
                            '\n\n'
                        );


                    resteBuffer =
                        blocs.pop();


                    for (const bloc of blocs) {

                        if (
                            !bloc.startsWith(
                                'data: '
                            )
                        ) {
                            continue;
                        }


                        try {

                            const donneesJson =
                                JSON.parse(
                                    bloc.slice(6)
                                );


                            if (
                                donneesJson.morceau
                            ) {

                                texteAccumule +=
                                    donneesJson.morceau;


                                textSpan.innerText =
                                    texteAccumule;


                                feedContainer.scrollTop =
                                    feedContainer.scrollHeight;
                            }


                            if (
                                donneesJson.fin
                            ) {

                                labelStatus.innerText =
                                    'En ligne';
                            }

                        } catch (erreur) {

                            console.error(
                                'Erreur JSON :',
                                erreur
                            );

                        }

                    }


                    lireLaSuite();

                })

                .catch(erreur => {

                    console.error(erreur);

                    labelStatus.innerText =
                        'En ligne';

                });
            }


            lireLaSuite();

        })


        // ---------------------------------------------------------
        // ERREUR
        // ---------------------------------------------------------

        .catch(err => {

            typingNode.style.display =
                'none';


            labelStatus.innerText =
                'En ligne';


            const errorBubble =
                document.createElement('div');


            errorBubble.className =
                'msg-bubble incoming';


            errorBubble.innerText =
                "⚠️ Échec de communication avec Ollama. " +
                "Vérifie qu'Ollama est démarré.";


            const timeSpan =
                document.createElement('span');


            timeSpan.className =
                'msg-timestamp';


            timeSpan.innerText =
                genererHorodatage();


            errorBubble.appendChild(
                timeSpan
            );


            feedContainer.insertBefore(
                errorBubble,
                typingNode
            );


            feedContainer.scrollTop =
                feedContainer.scrollHeight;


            console.error(err);

        });

    }

</script>


</body>
</html>