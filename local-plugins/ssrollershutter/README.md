# SSRollerShutter

[Shutter](src/Shutter.php) expose le type `tchoblond59/ssrollershutter:shutter` et le widget `shutter`. La roue dentée ouvre `/SSRollerShutter/config/{id}`. L’activation initialise les états de référence manquants sans effacer les réglages existants.

- `open`, `close` et `stop` publient V_UP, V_DOWN et V_STOP. Ces actions ne prennent aucun paramètre.
- `position` publie V_PERCENTAGE. Passer un entier `value` de 0 (ouvert) à 100 (fermé). Le curseur représente le pourcentage de fermeture. La consigne envoyée ne remplace pas le dernier pourcentage reçu dans `roller_shutter_configs`.
- Les réglages lisent la puissance et la température dans `sensor_states`. Le calibrage et la fin de course restent des commandes matérielles séparées. Vérifier la zone de mouvement avant toute intervention. Ces commandes sont bloquées en aperçu.

Tester les quatre actions et la réception de position avec les doubles MQTT de la suite.

## Installation et mise à jour

Utiliser LaraHome avec les actions natives du dashboard, Laravel 13 et [larahome/contracts ^0.1](https://github.com/tchoblond59/LaraHome-Contracts/tree/v0.1.0). Après installation du paquet par Composer, appliquer les migrations puis lancer `php artisan larahome:plugins:discover`. Activer le plugin dans **Plugins**. Le provider déclare aussi l’alias des anciens capteurs. Conserver les lignes existantes et redémarrer le récepteur MQTT après la mise à jour.

Les cartes partagent une lecture groupée des configurations. Les événements PHP sont internes. Les rafraîchissements passent par les canaux privés du dashboard. L’aperçu simule les commandes du widget sans envoi matériel.

## Tests

Depuis le dépôt du plugin, exécuter `bash tools/test`. Le script utilise SQLite en mémoire et l’image Docker PHP 8.5 de LaraHome. Installer les dépendances de LaraHome dans le dossier voisin ou indiquer son chemin dans `LARAHOME_PATH`.
