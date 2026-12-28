# SSMotionSensor

Le type `tchoblond59/ssmotionsensor:motion` fournit le widget `presence`. [MotionSensor](src/MotionSensor.php) lit V_TRIPPED, commande SET de type 16. La valeur 1 signifie une présence détectée et 0 une absence de mouvement. Une mesure absente ou invalide reste inconnue.

La roue dentée ouvre `/widget/ssmotion/infos/{id}` avec le numéro du widget. Cette page compte par jour les trames de détection de la dernière semaine. Plusieurs trames à 1 peuvent correspondre au même passage. La batterie se lit séparément au niveau du nœud, enfant 255, commande 3 et type 0.

## Installation et compatibilité

Utiliser LaraHome avec le registre natif, Laravel 13 et [larahome/contracts ^0.1](https://github.com/tchoblond59/LaraHome-Contracts/tree/v0.1.0). Une fois le paquet installé par Composer, appliquer les migrations puis lancer `php artisan larahome:plugins:discover`. Activer le plugin dans **Plugins** et ajouter le capteur au tableau. Le provider enregistre le type et l’alias historique. Ne pas recréer les capteurs existants. Redémarrer le service MQTT après la mise à jour.

Le widget lit `sensor_states` et ne propose aucune commande. Les statistiques utilisent `messages`. Les événements PHP restent internes. Les tableaux sont rafraîchis via les canaux privés de LaraHome.

## Tests

Depuis le dépôt du plugin, exécuter `bash tools/test` après installation des dépendances de LaraHome et construction de son image Docker PHP 8.5. Le script utilise SQLite en mémoire et recherche LaraHome dans le dossier voisin. La variable `LARAHOME_PATH` permet de préciser un autre emplacement.
