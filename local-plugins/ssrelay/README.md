# SSRelay

SSRelay pilote un relais MySensors simple ou temporisé. Il sert de référence pour les plugins natifs de LaraHome sous Laravel 13, Vue 3 et Inertia. Il nécessite un hôte avec le registre natif et [larahome/contracts ^0.1](https://github.com/tchoblond59/LaraHome-Contracts/tree/v0.1.0).

## Installation dans LaraHome

LaraHome embarque le paquet dans `local-plugins/ssrelay`. Après synchronisation des sources, exécuter dans LaraHome avec PHP 8.5 et les dépendances installées.

```bash
composer update larahome/contracts tchoblond59/ssrelay
composer reinstall tchoblond59/ssrelay
php artisan migrate
php artisan larahome:plugins:list
php artisan larahome:plugins:discover
```

Activer SSRelay dans **Plugins**, créer un capteur avec ses adresses de nœud et d’enfant, puis l’ajouter au tableau. La roue dentée ouvre les réglages et les dix derniers messages SET de type 2. Les capteurs existants conservent leurs identifiants, leurs widgets et leur configuration. Ne pas les recréer.

## Parcours d’une commande

1. [SSRelayServiceProvider](src/SSRelayServiceProvider.php) enregistre le plugin sous le tag Laravel `PluginInterface::class` et construit le relais avec son adaptateur. Aucune entrée dans `plugins.legacy` n’est nécessaire.
2. [SSRelayPlugin](src/SSRelayPlugin.php) associe le type `tchoblond59/ssrelay:relay` à [Relay](src/Relay.php). L’ancien nom de classe reste un alias. Le modèle historique sert encore au nettoyage de la configuration à la suppression.
3. Le widget `switch` lit `state.on`. Une valeur absente reste inconnue. [RelayAction](src/RelayAction.php) déclare `on` et `off` sans paramètre. Le dashboard vérifie les droits sur le tableau, l’activation et les paramètres. En aperçu, il simule le changement sans appeler MQTT.
4. [MySensorsRelay](src/MySensorsRelay.php) lit les états groupés du dashboard ou interroge `sensor_states` pour un accès individuel. Il publie un SET V_STATUS avec demande d’acquittement. Le statut `sent` indique l’envoi. Seule une trame reçue met à jour la projection. L’historique reste dans `messages`.
5. En mode temporisé, les deux actions déclenchent l’impulsion historique, marche puis arrêt après le délai en millisecondes. L’attente bloque la requête pendant ce délai. Sur l’ancienne route POST `/SSRelay/action/toggle`, la présence du champ `state` signifie marche, son absence signifie arrêt.

## Tests

Installer LaraHome avec ses dépendances dans le dossier voisin et construire son image Docker PHP 8.5. Depuis le dépôt SSRelay, lancer `bash tools/test`. Utiliser `LARAHOME_PATH` pour un autre emplacement. La suite charge les sources du dépôt, utilise SQLite en mémoire et remplace le client MQTT. Elle couvre notamment l’état observé, les deux routes de commande, la temporisation et la suppression ciblée.
