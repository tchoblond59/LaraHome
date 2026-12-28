# Messages, commandes et scénarios

[README](../readme.md) · [Plugins](plugins.md) · [API du dashboard](frontend.md)

## Réception MySensors

Les équipements sont identifiés par leur adresse de nœud et celle du capteur enfant. Une passerelle externe telle que M2L relaie les messages vers `POST /api/{api_id}`. La route est déclarée dans [routes/web.php](../routes/web.php). Le fichier Compose de prévisualisation ne démarre pas de passerelle.

Le contrôleur compare `api_id` à `EVENT_API_ID` et le champ `api_key` à `EVENT_API_KEY`. Les deux secrets doivent être configurés et non vides. Les champs du message sont `node_id`, `child_sensor_id`, `command`, `ack`, `type` et `payload`. La route est exemptée de CSRF pour permettre la communication entre services. Garder les secrets hors du dépôt et protéger le transport et les journaux côté serveur.

Après authentification, [HomeController::api](../app/Http/Controllers/HomeController.php) enregistre une ligne dans `messages` et déclenche [MSMessageEvent](../app/Events/MSMessageEvent.php). Les listeners des plugins peuvent ensuite actualiser leurs tables ou déclencher une action. Le dashboard lit les données sauvegardées. Il n’ouvre pas de connexion directe au broker.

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
| `EVENT_API_ID`, `EVENT_API_KEY` | Identification de la passerelle entrante |
| `BROADCAST_DRIVER` | Diffusion des événements Laravel historiques |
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
