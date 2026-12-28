# SSTemp

Le type `tchoblond59/sstemp:temperature` fournit le widget `thermometer`. [TemperatureSensor](src/TemperatureSensor.php) lit les deux dernières trames SET, type 0 pour les °C et type 1 pour l’humidité relative en %. Les mesures restent indépendantes. La date affichée est celle de la température.

La roue dentée ouvre les moyennes horaires de la semaine, le seuil et les destinataires. Configurer le transport de courriel de Laravel avant utilisation. Une température supérieure ou égale au seuil, y compris un seuil de 0 °C, déclenche l’alerte avec un intervalle minimal de 30 minutes. Une trame d’humidité seule ne déclenche aucun envoi. Le chemin historique `/widget/SSTemp/{sensorId}` reste disponible. La route native `/widgets/temperature/{id}` reçoit le numéro du widget.

## Installation et compatibilité

Utiliser LaraHome avec le registre natif, Laravel 13 et [larahome/contracts ^0.1](https://github.com/tchoblond59/LaraHome-Contracts/tree/v0.1.0). Une fois le paquet installé par Composer, appliquer les migrations puis lancer `php artisan larahome:plugins:discover`. Activer le plugin dans **Plugins** et ajouter le capteur au tableau. Le provider enregistre le type et l’alias historique. Ne pas recréer les capteurs existants. Redémarrer le service MQTT après la mise à jour.

Le widget lit `sensor_states` et ne propose aucune commande. Les statistiques utilisent `messages`. Les événements PHP restent internes. Les tableaux sont rafraîchis via les canaux privés de LaraHome.

## Tests

Depuis le dépôt du plugin, exécuter `bash tools/test` après installation des dépendances de LaraHome et construction de son image Docker PHP 8.5. Le script utilise SQLite en mémoire et recherche LaraHome dans le dossier voisin. La variable `LARAHOME_PATH` permet de préciser un autre emplacement.
