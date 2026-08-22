<?php
// =========================================================================
// 1. PARTIE SERVEUR (API) : Traite la question en arrière-plan sans recharger
// =========================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Intercepter la requête asynchrone envoyée par JavaScript
    $input = json_decode(file_get_contents('php://input'), true);

    if (isset($input['question'])) {
        $question = trim($input['question']);

        if (empty($question)) {
            header('Content-Type: application/json');
            echo json_encode(['reponse' => 'Veuillez écrire un message valide.']);
            exit;
        }

        // -----------------------------------------------------------------
        // 1a. CALCULATRICE LOCALE : on cherche une expression mathématique
        //     n'importe où dans le message (même mêlée à du texte), et on
        //     la calcule nous-mêmes (fiable, instantané), sans passer par
        //     le modèle qui peut se tromper sur les calculs.
        // -----------------------------------------------------------------
        // On extrait le plus long fragment ressemblant à une expression :
        // chiffres, espaces, +, -, *, /, ( ), avec au moins un opérateur
        // (pour ne pas confondre "j'ai 2 chats" avec un calcul).
        preg_match_all('/[0-9]+(?:[.,][0-9]+)?(?:\s*[+\-*\/]\s*[0-9]+(?:[.,][0-9]+)?)+/', $question, $correspondances);

        $expressionTrouvee = null;
        if (!empty($correspondances[0])) {
            // On garde le fragment le plus long trouvé dans le message
            usort($correspondances[0], fn($a, $b) => strlen($b) - strlen($a));
            $expressionTrouvee = str_replace(',', '.', $correspondances[0][0]);
        }

        if ($expressionTrouvee !== null) {
            header('Content-Type: text/event-stream');
            header('Cache-Control: no-cache');
            header('Connection: keep-alive');
            header('X-Accel-Buffering: no'); // évite le buffering sur certains serveurs

            try {
                // eval() est sécurisé ici : $expressionTrouvee vient uniquement
                // du regex ci-dessus, qui n'autorise que chiffres/./+/-/*//
                $resultatCalcul = eval("return ($expressionTrouvee);");
                $texteReponse = "Résultat : " . $resultatCalcul;
            } catch (\Throwable $e) {
                $texteReponse = "Cette expression n'est pas calculable (division par zéro ou syntaxe invalide).";
            }

            // On simule le format des morceaux ("chunks") d'Ollama en streaming
            // pour que le JavaScript, identique dans les deux cas, les affiche pareil.
            echo "data: " . json_encode(['morceau' => $texteReponse]) . "\n\n";
            flush();
            echo "data: " . json_encode(['fin' => true]) . "\n\n";
            flush();
            exit;
        }

        // -----------------------------------------------------------------
        // 1b. APPEL À LLAMA (Ollama) EN STREAMING
        // -----------------------------------------------------------------
        header('Content-Type: text/event-stream');
        header('Cache-Control: no-cache');
        header('Connection: keep-alive');
        header('X-Accel-Buffering: no');

        // Cartographie de votre parc informatique pour guider l'IA
        $documentationSysteme = "Tu es l'assistant intégré du logiciel de gestion de Parc Informatique.
        Tu as deux rôles :
        1. Si la question porte sur l'application (où trouver un menu, une action, un module), oriente l'utilisateur vers le bon dossier ou fichier parmi la liste ci-dessous.
        2. Si la question porte sur autre chose (culture générale, actualité, une notion technique, etc.), réponds normalement comme un assistant généraliste, sans forcer de lien avec l'application.

        Voici la liste des dossiers réels de l'application, à utiliser uniquement pour le rôle 1 :
        - Tableau de bord : 'dashboard/dashboard.php' (Statistiques globales et graphiques)
        - Matériels : 'materiels/lister.php' (Inventaire des PC, écrans, composants, serveurs)
        - Affectations : 'affectations/lister.php' (Attribuer un matériel à un utilisateur ou voir les attributions)
        - Domaines : 'domaines/' (Gestion des domaines du réseau informatique)
        - Entreprises : 'entreprises/' (Gestion des sociétés ou des filiales rattachées)
        - Fournisseurs : 'fournisseurs/' (Contacts, contrats et fiches des fournisseurs)
        - Interventions : 'interventions/' (Suivi des pannes, réparations de ordinateurs, tickets de support)
        - Livraisons : 'livraisons/' (Commandes de matériel reçues ou en attente)
        - Postes : 'postes/' (Gestion des postes de travail physiques dans les bureaux)
        - Sorties : 'sorties/' (Historique du matériel informatique sorti du stock permanent)

        Reste concis, amical, et réponds impérativement en français.";

        // Formatage pour l'API locale d'Ollama, avec stream activé
        $donneesOllama = [
            "model" => "llama3.2:1b",
            "messages" => [
                ["role" => "system", "content" => $documentationSysteme],
                ["role" => "user", "content" => $question]
            ],
            "stream" => true // Ollama renvoie la réponse morceau par morceau
        ];

        // Appel cURL vers Ollama, en lisant le flux progressivement
        $ch = curl_init("http://localhost:11434/api/chat");
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($donneesOllama));
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);

        // CURLOPT_WRITEFUNCTION est appelée par cURL à chaque morceau reçu
        // d'Ollama, sans attendre la fin de la réponse complète.
        curl_setopt($ch, CURLOPT_WRITEFUNCTION, function ($curlHandle, $donneesRecues) {
            // Ollama envoie une ligne JSON par morceau ; on les sépare
            $lignes = explode("\n", trim($donneesRecues));
            foreach ($lignes as $ligne) {
                if (empty($ligne)) continue;
                $morceauJson = json_decode($ligne, true);
                if (isset($morceauJson['message']['content'])) {
                    echo "data: " . json_encode(['morceau' => $morceauJson['message']['content']]) . "\n\n";
                    flush();
                }
            }
            return strlen($donneesRecues);
        });

        $succes = curl_exec($ch);

        if (curl_errno($ch)) {
            echo "data: " . json_encode(['morceau' => "⚠️ Erreur : L'application Ollama n'est pas démarrée sur votre ordinateur. Veuillez l'activer."]) . "\n\n";
            flush();
        }

        curl_close($ch);
        echo "data: " . json_encode(['fin' => true]) . "\n\n";
        flush();
        exit;
    }
}
?>

<!-- =========================================================================
// 2. PARTIE CLIENT : Interface Web adaptative au design WhatsApp officiel
// ========================================================================= -->
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Assistant Parc Informatique</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        /* Interface de chat : disposition façon WhatsApp, couleurs de style.css */
        body.chat-body { margin: 0; padding: 0; display: flex; justify-content: center; align-items: center; height: 100vh; background-color: var(--fond); }
        .chat-wrapper { width: 100%; max-width: 480px; height: 100vh; background-color: var(--fond); display: flex; flex-direction: column; position: relative; box-shadow: 0 4px 25px rgba(0,0,0,0.1); }
        @media (min-width: 600px) { .chat-wrapper { height: 85vh; border-radius: var(--rayon); overflow: hidden; } }

        /* En-tête */
        .chat-topbar { background-color: var(--bleuPrincipal); color: var(--blanc); padding: 10px 16px; display: flex; align-items: center; gap: 12px; box-shadow: 0 1px 3px rgba(0,0,0,0.15); z-index: 5; }
        .chat-topbar .back-btn { text-decoration: none; color: var(--blanc); font-size: 22px; font-weight: bold; cursor: pointer; }
        .chat-topbar .bot-avatar { width: 40px; height: 40px; background: var(--blanc); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 20px; color: var(--bleuPrincipal); }
        .chat-topbar .bot-info { display: flex; flex-direction: column; }
        .chat-topbar .bot-name { font-weight: bold; font-size: 15px; }
        .chat-topbar .bot-status { font-size: 12px; color: var(--blanc); opacity: 0.85; font-weight: 500; }

        /* Conteneur de défilement des messages */
        .chat-feed { flex: 1; padding: 15px; overflow-y: auto; display: flex; flex-direction: column; gap: 12px; background-color: var(--fond); }

        /* Style des bulles */
        .msg-bubble { max-width: 75%; padding: 8px 14px; border-radius: var(--rayon); font-size: 14.5px; line-height: 1.4; position: relative; word-wrap: break-word; box-shadow: 0 1px 0.5px rgba(0,0,0,0.08); font-weight: 500; }
        .msg-bubble.incoming { background-color: var(--blanc); color: var(--textPrincipal); align-self: flex-start; border-top-left-radius: 0; border: 1px solid var(--bordure); }
        .msg-bubble.outgoing { background-color: var(--bleuPrincipal); color: var(--blanc); align-self: flex-end; border-top-right-radius: 0; }
        .msg-bubble .msg-timestamp { font-size: 10px; text-align: right; margin-top: 4px; display: block; font-weight: normal; opacity: 0.75; }

        /* Bulle d'attente "en train d'écrire..." */
        .writing-status { display: none; background-color: var(--blanc); align-self: flex-start; border-radius: var(--rayon); border-top-left-radius: 0; padding: 10px 14px; font-size: 13.5px; color: var(--textSecondaire); font-style: italic; border: 1px solid var(--bordure); }

        /* Bloc de saisie inférieur */
        .chat-footer { background-color: var(--blanc); border-top: 1px solid var(--bordure); padding: 10px; display: flex; align-items: center; gap: 8px; }
        .chat-footer input[type="text"] { flex: 1; border: 1px solid var(--bordure); padding: 11px 16px; border-radius: 24px; font-size: 15px; outline: none; background: var(--fond); font-family: inherit; }
        .chat-footer input[type="text"]:focus { border-color: var(--bleuPrincipal); }
        .chat-footer button { background-color: var(--bleuPrincipal); color: var(--blanc); border: none; width: 42px; height: 42px; border-radius: 50%; cursor: pointer; display: flex; align-items: center; justify-content: center; font-size: 18px; transition: background 0.2s ease; }
        .chat-footer button:hover { background-color: var(--bleuFonce); }
    </style>
</head>
<body class="chat-body">

<div class="chat-wrapper">
    <!-- En-tête -->
    <div class="chat-topbar">
        <a href="../dashboard/dashboard.php" class="back-btn" title="Quitter l'assistant">←</a>
        <div class="bot-avatar">
            <span class="material-symbols-outlined">smart_toy</span>
        </div>
        <div class="bot-info">
            <span class="bot-name">Support Parc Informatique</span>
            <span class="bot-status" id="indicator-text">En ligne</span>
        </div>
    </div>

    <!-- Zone de messages -->
    <div class="chat-feed" id="chat-messages-container">
        <div class="msg-bubble incoming">
            Bonjour ! Je connais toute l'architecture de ton application. Demande-moi où trouver un menu ou une action, et je t'indiquerai le bon dossier.
            <span class="msg-timestamp" id="init-time"></span>
        </div>
        <div class="writing-status" id="typing-bubble">L'assistant est en train d'écrire...</div>
    </div>

    <!-- Barre d'entrée -->
    <div class="chat-footer">
        <input type="text" id="message-payload" placeholder="Tapez votre message ici..." onkeypress="detecterEntree(event)">
        <button onclick="distribuerMessage()">➔</button>
    </div>
</div>

<script>
// Initialiser l'heure de la première bulle
document.getElementById('init-time').innerText = genererHorodatage();

function genererHorodatage() {
    const dateObj = new Date();
    const heures = dateObj.getHours().toString().padStart(2, '0');
    const minutes = dateObj.getMinutes().toString().padStart(2, '0');
    return `${heures}:${minutes}`;
}

function detecterEntree(event) {
    if (event.key === 'Enter') {
        distribuerMessage();
    }
}

function distribuerMessage() {
    const inputNode = document.getElementById('message-payload');
    const feedContainer = document.getElementById('chat-messages-container');
    const typingNode = document.getElementById('typing-bubble');
    const labelStatus = document.getElementById('indicator-text');

    const texteSaisi = inputNode.value.trim();
    if (!texteSaisi) return;

    // 1. Ajouter la bulle de l'utilisateur (Vert)
    const userBubble = document.createElement('div');
    userBubble.className = 'msg-bubble outgoing';
    userBubble.innerHTML = texteSaisi + `<span class="msg-timestamp">${genererHorodatage()}</span>`;

    // Insérer juste avant la bulle d'écriture "invisible"
    feedContainer.insertBefore(userBubble, typingNode);
    inputNode.value = ''; // Réinitialiser le champ de saisie
    feedContainer.scrollTop = feedContainer.scrollHeight;

    // 2. Déclencher l'animation d'écriture WhatsApp
    typingNode.style.display = 'block';
    labelStatus.innerText = 'Écrit...';
    feedContainer.scrollTop = feedContainer.scrollHeight;

    // 3. Envoyer la requête au backend PHP et lire la réponse EN STREAMING
    fetch('llama.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ question: texteSaisi })
    })
    .then(res => {
        // Prépare une bulle de réponse vide, qu'on va remplir au fur et à mesure
        typingNode.style.display = 'none';
        labelStatus.innerText = 'Écrit...';

        const botBubble = document.createElement('div');
        botBubble.className = 'msg-bubble incoming';
        const textSpan = document.createElement('span');
        botBubble.appendChild(textSpan);
        const timeSpan = document.createElement('span');
        timeSpan.className = 'msg-timestamp';
        timeSpan.innerText = genererHorodatage();
        botBubble.appendChild(timeSpan);
        feedContainer.insertBefore(botBubble, typingNode);

        // Lecteur de flux : on lit les morceaux ("chunks") au fur et à mesure
        // qu'ils arrivent du serveur, sans attendre la fin de la réponse.
        const reader = res.body.getReader();
        const decodeur = new TextDecoder();
        let texteAccumule = '';
        let resteBuffer = '';

        function lireLaSuite() {
            reader.read().then(({ done, value }) => {
                if (done) {
                    labelStatus.innerText = 'En ligne';
                    return;
                }

                // Chaque morceau reçu peut contenir une ou plusieurs lignes
                // au format "data: {...}\n\n" (Server-Sent Events)
                resteBuffer += decodeur.decode(value, { stream: true });
                const blocs = resteBuffer.split('\n\n');
                resteBuffer = blocs.pop(); // garde le morceau incomplet pour la suite

                for (const bloc of blocs) {
                    if (!bloc.startsWith('data: ')) continue;
                    const donneesJson = JSON.parse(bloc.slice(6));

                    if (donneesJson.morceau) {
                        texteAccumule += donneesJson.morceau;
                        textSpan.innerText = texteAccumule;
                        feedContainer.scrollTop = feedContainer.scrollHeight;
                    }
                    if (donneesJson.fin) {
                        labelStatus.innerText = 'En ligne';
                    }
                }

                lireLaSuite(); // continue à lire le flux
            });
        }

        lireLaSuite();
    })
    .catch(err => {
        typingNode.style.display = 'none';
        labelStatus.innerText = 'En ligne';

        const errorBubble = document.createElement('div');
        errorBubble.className = 'msg-bubble incoming';
        errorBubble.style.color = '#b71c1c';
        errorBubble.innerHTML = "Échec de la communication locale avec l'IA." + `<span class="msg-timestamp">${genererHorodatage()}</span>`;
        feedContainer.insertBefore(errorBubble, typingNode);
        feedContainer.scrollTop = feedContainer.scrollHeight;
        console.error(err);
    });
}
</script>

</body>
</html>