# Messages, commandes et scénarios

[README](../readme.md) · [Plugins](plugins.md) · [API du dashboard](frontend.md)

## Interpréter une trame

La colonne Description affiche la proposition prioritaire et la colonne Valeur brute conserve la trame d’origine. Déplier le nom du plugin pour voir les autres interprétations, leur priorité et les égalités. Une alerte reste visible même si elle provient d’une proposition secondaire. Le [guide des plugins](plugins.md#décrire-une-trame-mysensors) explique le classement.

## Diagnostic UltiLight

Avec LaraLight 2.3 ou ultérieur activé, Messages reconnaît les SET V_TEXT des enfants 50 et 51 du [firmware V2](https://github.com/tchoblond59/UltiLight). La trame `OK e=49` indique 49 échecs d’écriture cumulés et aucune erreur I²C récente. La trame `ERR c=2 e=49` signale une adresse I²C sans réponse. Les messages qui ne correspondent pas au format restent du texte brut.

Dans **Capteurs**, ajouter deux capteurs **LaraLight · Diagnostic UltiLight** sur le nœud du module (1 par défaut), avec les adresses enfant 50 (variateur 1, 0x3E) et 51 (variateur 2, 0x3F). Ajouter ensuite une carte par capteur au tableau de bord. Conserver les capteurs d’éclairage existants.

Chaque carte affiche le dernier rapport reçu, le compteur et la date du dernier ERR connu. Après trois minutes sans nouveau rapport, la carte signale le silence du module sur les versions antérieures à 2.3. Avec le firmware 2.3 et le plugin compatible, les enfants 50 et 51 envoient un signal V_VAR4 sans compteur toutes les cinq minutes, décalé entre les variateurs. Le seuil de silence passe à onze minutes dès réception de ce signal. Les compteurs détaillés sont transmis au démarrage et lors des changements de défaut. La roue dentée ouvre l’historique paginé des rapports d’erreur. Cette vue est en lecture seule.

### Synchronisation des réglages avec UltiLight 2.2

Avec [LaraLight 2.5](https://github.com/tchoblond59/LaraLight/tree/v2.5.0), appliquer les migrations, reconstruire le frontend, redémarrer le récepteur MQTT et vérifier que le planificateur Laravel tourne chaque minute. **Forcer la synchronisation** renvoie les quatre réglages enregistrés au variateur. **Récupérer depuis le module** remplace ces réglages dans LaraHome après réception d’une réponse complète. Cette lecture nécessite le [firmware 2.2](https://github.com/tchoblond59/UltiLight/tree/v2.2.0) et les trames V_TEXT sur la sortie concernée.

### Diagnostics complémentaires du firmware 2.1

[LaraLight 2.4](https://github.com/tchoblond59/LaraLight/tree/v2.4.0) accepte la V2
et la [V2.1](https://github.com/tchoblond59/UltiLight/tree/v2.1.0). La mise à jour
de LaraHome ne change pas le firmware de l’Arduino. Conserver les deux capteurs,
leurs widgets et les réglages existants. Aucune migration supplémentaire n’est requise.

Le firmware V2.1 publie les SET V_VAR1, V_VAR2 et V_VAR3 après le texte historique
sur chaque enfant. Si le courtier filtre les sujets MQTT, autoriser également les
types 24, 25 et 26 pour les enfants 50 et 51. Le canal du dashboard se met à jour
comme pour les autres mesures. Une trame complète enrichit automatiquement la
carte. Un retour à V2 rétablit le diagnostic classique au rapport suivant.

Les erreurs comptent les transactions en échec, y compris les sondes d’adresse.
Un incident regroupe les échecs consécutifs jusqu’au prochain acquittement.
Le nombre de récupérations concerne le bus partagé. La mention de défaut simultané
indique deux erreurs actives observées à dix secondes ou moins d’intervalle.
Elle ne permet pas de déterminer à elle seule la cause du défaut.

La page de détail indique la durée de fonctionnement, la cause du dernier démarrage
si connue, l’âge du dernier acquittement lors du rapport et les quatre consignes
comparées aux dernières écritures acquittées. Un tiret indique une valeur inconnue.
Après redémarrage, la première commande d’un canal est appliquée directement.
Le niveau acquitté ne mesure pas la luminosité physique.

Le décompte sur 24 h porte sur les minutes complètes avec au moins un rapport
positif reçu. Une interruption radio ou une installation récente réduit ce chiffre.
Le texte historique peut indiquer ERR jusqu’à une minute après la reprise alors
que le rapport étendu signale déjà un acquittement.

## Messages en direct

Avec `DASHBOARD_REALTIME=true` et Reverb configuré, la première page de `/message` affiche « En direct » après connexion au canal privé `messages`. Les utilisateurs authentifiés reçoivent les trames MySensors enregistrées via `message.received`. Les filtres de capteur, de commande, de type et de dates limitent l’affichage dans le navigateur. Les 50 messages les plus récents restent visibles, du plus récent au plus ancien.

À la reconnexion, la page recharge la liste pour récupérer les trames manquées. Les pages suivantes restent fixes pendant la consultation de l’historique. Si le direct est désactivé, la consultation classique reste disponible. Redémarrer le service `mqtt:listen` après mise à jour du code du récepteur.

## Réception MySensors

[mqtt:listen](../app/Console/Commands/MqttListen.php) reçoit directement les trames MySensors. Configurer le courtier dans `.env` et limiter le compte MQTT à la lecture des retours et à la publication des commandes. Le transport actuel est MQTT sans TLS, à réserver à un réseau protégé. En aperçu, la commande refuse de se connecter.

```dotenv
MQTT_INCOMING_TOPIC=mysensors-out
MQTT_TOPIC=mysensors-in
```

Donner des préfixes distincts sans joker ni barre finale. Par exemple, `mysensors-out/12/3/1/0/0` avec la valeur `23` indique une mesure du nœud 12, enfant 3. Le [récepteur](../app/Mqtt/MySensorsReceiver.php) vérifie les cinq champs, accepte une valeur UTF-8 de 255 caractères maximum et ignore les trames retenues reçues à l’abonnement. Les valeurs vides et `0` restent distinctes.

```bash
php artisan mqtt:listen --probe
# Uniquement si aucun autre récepteur ne traite déjà ces mesures
php artisan mqtt:listen
```

La sonde attend jusqu’à 120 secondes une trame valide en direct, sans écriture ni action. Le service normal enregistre chaque trame dans `messages`, émet [MSMessageEvent](../app/Events/MSMessageEvent.php) localement pour les plugins puis avertit les tableaux concernés et la page Messages via Reverb. L’ancienne route `POST /api/{api_id}` est supprimée. Arrêter M2L et tout autre consommateur qui alimenterait la même base. Un verrou dans le stockage partagé empêche deux récepteurs Laravel simultanés sur le même serveur.

L’abonnement utilise QoS 0 et une session propre. Une mesure émise pendant une interruption peut être perdue. Le service systemd se relance après cinq secondes en cas de déconnexion. Une erreur de traitement est journalisée sans la valeur du capteur et sans nouvelle tentative automatique pour éviter de répéter une action. Redémarrer le service après modification du code ou du fichier `.env`.

## Publication MQTT

[MqttSender](../app/Mqtt/MqttSender.php) utilise `php-mqtt/client`. Le message est construit par [MSMessage](../app/Mqtt/MSMessage.php). Le préfixe interne `topic://` est retiré avant publication. Le sujet envoyé est de la forme suivante.

```text
préfixe/nœud/enfant/commande/ack/type
```

La charge utile voyage séparément. Le client actuel publie en QoS 0 sans rétention. L’acceptation d’une commande par le serveur web ne garantit pas la réception d’un retour matériel.

| Variables | Usage |
| --- | --- |
| `MQTT_IP`, `MQTT_PORT` | Hôte et port du broker |
| `MQTT_USERNAME`, `MQTT_PASSWORD` | Authentification lue par [config/mqtt.php](../config/mqtt.php) |
| `MQTT_TOPIC` | Préfixe de publication |
| `MQTT_INCOMING_TOPIC` | Préfixe de réception MySensors |
| `BROADCAST_DRIVER` | Garder `"null"` pour les événements publics historiques. Reverb est sélectionné explicitement pour les tableaux privés. |
| `QUEUE_DRIVER` | Connexion de file d’attente configurée dans ce projet |
| `SPOTIFY_KEY`, `SPOTIFY_SECRET`, `SPOTIFY_REDIRECT_URI` | Intégration Spotify optionnelle |
| `LARAHOME_PREVIEW` | Simulation des nouvelles actions de tableau |

Modifier les variables d’un environnement isolé ne nécessite aucune modification du serveur de production. Vérifier le cache de configuration après une modification.

## Comment fonctionne un scénario ?

Un scénario regroupe des commandes via `scenario_command`. Une commande pointe vers un objet exécutable par la relation polymorphe `commandable`. Cet objet peut, par exemple, envoyer une commande MySensors, agir sur les éclairages ou déclencher un autre scénario. Le lien `scenario_widgets` rend le scénario accessible sur un tableau.

Les commandes et scénarios comportent un indicateur d’activation. Les entrées ayant une expression cron sont prises en compte par [le planificateur](../app/Console/Kernel.php). En environnement réellement connecté, le planificateur Laravel doit être lancé par le système. Les commandes Artisan `command:play`, `scenario:play` et `mscommand:send` peuvent avoir des effets physiques. Elles ne servent pas à tester la présentation.

## Limites de l’aperçu

La simulation concerne les nouvelles routes du dashboard Vue. Les commandes individuelles validées sont interceptées avant l’appel au plugin. Pour les scénarios, le serveur calcule des effets sur les volets visibles et les commandes directes LaraLight prises en charge. Le navigateur applique ces effets aux cartes. Les commandes sans correspondance, les scénarios imbriqués et Spotify ne sont pas exécutés. Le compteur `skipped` permet de signaler un résultat partiel.

L’isolation réseau de Compose est une protection distincte. Les anciennes pages, les URLs de raccourcis, le traitement des messages entrants et les commandes Artisan ne doivent pas être considérés comme simulés. Ne pas démarrer de tâches planifiées ni de services matériels sur une copie de production. Avant exposition à un réseau partagé, examiner les anciennes routes, le catalogue HTTP, les permissions et les canaux publics de diffusion.

## État courant et historique

Chaque trame acceptée reste dans `messages`. Deux déclencheurs SQL mettent à jour `sensor_states` dans la même transaction, avant l’émission de `MSMessageEvent`.

| Trame | Condition | Déclencheur |
| --- | --- | --- |
| Mesure SET | `command = 1` | `messages_after_insert_state` |
| Batterie du nœud | `command = 3`, `sensor_address = 255`, `type = 0` | `messages_after_insert_battery` |

La clé primaire associe `node_address`, `sensor_address`, `command` et `type`. La température et l’humidité restent distinctes, tout comme une mesure de type 0 et la batterie. La colonne `value` garde la valeur brute, `received_at` reprend `messages.created_at` et `message_id` identifie la mesure source. La date la plus récente l’emporte, puis le plus grand identifiant en cas d’égalité. Une mesure non datée passe après une mesure datée.

Les widgets température, relais et mouvement chargent leurs états en une seule requête. Les plugins lisent aussi les états courants pour les alertes, la batterie et les mesures annexes des volets. La dernière détection positive est historique car le capteur peut avoir signalé la fin du mouvement depuis. Les totaux et états calculés par les plugins conservent leurs tables métier.

La [migration initiale](../database/migrations/2026_12_28_133355_create_sensor_states_table.php) et la [migration des batteries](../database/migrations/2026_12_28_134248_add_command_to_sensor_states_table.php) installent les déclencheurs avant de reprendre les valeurs sans rejouer les événements. Une correction par `UPDATE`, une suppression ou une purge manuelle des messages ne recalcule pas les états. Pour restaurer une sauvegarde, conserver ensemble les deux tables et les deux déclencheurs. Annuler la migration des batteries conserve les états SET et tout l’historique.

## Présence et éclairage multiprotocole

LaraLight 2.1 combine des impulsions MySensors et des événements émis par d’autres plugins. Dans les réglages Vue du variateur, sélectionner les détecteurs et éventuellement la source de luminosité. Le délai en minutes part du dernier mouvement ou du départ du dernier détecteur de présence actif. Le mode manuel reste prioritaire. La commande physique du variateur utilise toujours MySensors.

Voir les [abonnements MQTT](plugins.md#abonnements-mqtt) et les [réglages LaraLight](https://github.com/tchoblond59/LaraLight/tree/v2.1.0). Avant toute utilisation, migrer la base et redémarrer le récepteur. Les topics et les valeurs d’un nouvel appareil doivent être confirmés sur son firmware avant création du décodeur. Une indication qualitative de luminosité ne constitue pas une mesure en lux.
