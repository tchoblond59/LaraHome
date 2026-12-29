# Synchroniser les tableaux et les messages avec Reverb et Echo

## Aperçu local

Sur un nouveau poste, suivre [l’installation](installation.md). Pour une installation existante, compléter les trois variables REVERB_APP manquantes dans `.env` selon ce guide. Générer chaque clé une seule fois. Reconstruire l’image PHP avec pcntl puis relancer les services après avoir installé les dépendances Composer et npm.

```bash
docker build -t larahome-migration:php85 -f tools/migration/Dockerfile.php85 .
npm run build
docker compose -f compose.preview.yaml up -d --wait
docker compose -f compose.preview.yaml exec web nginx -s reload
```

Compose active la synchronisation quand la clé est renseignée. Ouvrir le même tableau dans deux onglets et attendre **En direct**. Actionner un éclairage dans le premier. Le second doit suivre sans recharger la page. Les simulations sont éphémères et ne commandent aucun appareil. Chaque onglet réinitialise ses propres simulations. Une simulation manquée pendant une coupure ne sera pas rejouée.

## Flux et droits

Laravel Echo est le client JavaScript de Reverb. L’ancien serveur Node Laravel Echo Server et Socket.IO sont retirés. Echo utilise la même origine que la page. Laravel contrôle la session, le jeton CSRF et la permission `show` du tableau via `POST /broadcasting/auth`. Le serveur publie `dashboard.changed` sur `private-dashboard.{id}`. Seule la clé publique est envoyée au navigateur.

- La [page Messages](domotique.md#messages-en-direct) utilise le canal privé `private-messages`, accessible aux utilisateurs authentifiés. Le récepteur diffuse chaque nouvelle trame avec `message.received`, même si aucun widget ne référence ce capteur.
- En aperçu, une commande ou un scénario diffuse les effets simulés. L’onglet émetteur utilise la réponse HTTP.
- Les modifications du tableau et les commandes connectées déclenchent une relecture partielle Inertia. Après un message MySensors reçu par `mqtt:listen`, seuls les tableaux contenant le capteur sont avertis. Une commande envoyée ne garantit pas la réponse de l’appareil.
- Vue regroupe les notifications pendant 200 ms et reporte la relecture pendant l’édition. À la reconnexion, il relit les widgets et scénarios. Si Reverb est indisponible, utiliser l’actualisation manuelle.
- Un plugin qui modifie un état en dehors du récepteur MQTT peut appeler `app(\App\Dashboards\DashboardRealtime::class)->reading($node, $child)` après validation de la transaction.

## Serveur connecté

Activer `DASHBOARD_REALTIME=true` et définir les identifiants Reverb sur Laravel et le serveur WebSocket. Configurer `REVERB_HOST`, `REVERB_PORT` et `REVERB_SCHEME` pour la liaison interne depuis Laravel. Renseigner `REVERB_ALLOWED_ORIGINS` avec les noms d’hôtes autorisés séparés par des virgules sans espaces. Garder `BROADCAST_DRIVER="null"` pour les anciens événements publics des plugins.

Superviser `php artisan reverb:start` avec PHP CLI et pcntl. Terminer TLS sur le proxy et transmettre les connexions WebSocket de `/app/` à Reverb avec les en-têtes Upgrade et Connection. Garder `/apps/` sur le réseau interne. Voir [l’exemple Nginx local](../tools/preview/nginx.conf). Redémarrer Reverb après chaque changement de configuration. Les publications du tableau sont synchrones et ne nécessitent aucun worker.

## Reprise sur ordinateur et téléphone

Le dashboard conserve la connexion Echo tant que le navigateur le permet. Pendant que l’onglet est masqué, il suspend les relectures des widgets. Au retour au premier plan, à la restauration depuis le cache de navigation ou au retour du réseau, Inertia relit la session, les widgets et les scénarios. Le tableau conserve sa position et ses modifications de disposition en cours.

- **En direct** indique que le canal privé du tableau est abonné.
- **Temps réel · reconnexion…** concerne les mises à jour automatiques. Si la session est valide et que le serveur HTTP répond, les boutons restent utilisables.
- **Session à vérifier** indique que la synchronisation HTTP a échoué. Une nouvelle vérification est programmée après 1, 2, 5, 10 puis 30 secondes, avec un maximum de 30 secondes entre tentatives. Une commande attend une vérification réussie.
- **Hors ligne** indique que le navigateur signale une perte de réseau.

Un premier appui pendant la synchronisation attend sa fin, dans la limite de dix secondes. Si la session a expiré, Laravel peut demander une nouvelle connexion. Après un refus de session ou une perte de réponse, aucune commande n’est rejouée automatiquement. Après quinze secondes sans confirmation, vérifier l’état réel de l’équipement avant de réessayer.
