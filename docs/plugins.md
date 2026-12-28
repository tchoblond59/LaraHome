# Créer et exploiter un plugin LaraHome

LaraHome installe les paquets PHP depuis les dépôts GitHub déclarés dans `composer.json`. Le verrou fixe chaque révision. Les sept plugins utilisent [larahome/contracts 0.2](https://github.com/tchoblond59/LaraHome-Contracts/tree/v0.2.0) et Laravel 13. Le code Vue des composants disponibles reste dans LaraHome.

## Installation et mise à jour

Sur une installation existante, sauvegarder la base, suspendre les écritures MQTT et les tâches planifiées puis préparer une nouvelle release. Dans son répertoire, avec PHP 8.5 et la configuration de la base cible, exécuter les commandes suivantes.

```bash
composer install --prefer-dist
php artisan migrate:status
php artisan migrate
php artisan larahome:plugins:list
php artisan larahome:plugins:discover
```

La liste montre les paquets chargés. La découverte ajoute les paquets absents en position désactivée et conserve les choix existants. Activer les plugins voulus dans **Plugins**, vérifier les cartes en aperçu, puis redémarrer les processus de longue durée. Désactiver un plugin masque ses types à la création et bloque ses actions de dashboard. Ses données restent en base.

| Dépôt | Type stable dans sensors.device_type | Fonction |
| --- | --- | --- |
| [SSRelay](https://github.com/tchoblond59/SSRelay) | `tchoblond59/ssrelay:relay` | Relais simple ou temporisé |
| [SSTemp](https://github.com/tchoblond59/SSTemp) | `tchoblond59/sstemp:temperature` | Température, humidité et alertes |
| [SSMotionSensor](https://github.com/tchoblond59/SSMotionSensor) | `tchoblond59/ssmotionsensor:motion` | Mouvement |
| [LaraLight](https://github.com/tchoblond59/LaraLight) | `tchoblond59/laralight:light` | Éclairage et extinction automatique |
| [SSRollerShutter](https://github.com/tchoblond59/SSRollerShutter) | `tchoblond59/ssrollershutter:shutter` | Volets et calibration |
| [SSCompteur](https://github.com/tchoblond59/SSCompteur) | `tchoblond59/sscompteur:meter` | Énergie et coût |
| [CompteurCycle](https://github.com/tchoblond59/LaraHome-CompteurCycle) | `tchoblond59/compteurcycle:counter` | [Cycles, porte et erreurs](compteur-cycle.md) |

## Migrer une base existante

La [migration](../database/migrations/2026_12_28_150000_native_plugin_identifiers.php) convertit les anciens noms de classes, avec ou sans antislash, et renomme le paquet du compteur de cycles. Les identifiants des capteurs et des widgets restent identiques. Les tables de configuration, les historiques et les associations sont conservés. Une classe inconnue ou un nom de paquet en double interrompt la conversion avant toute modification du schéma par cette migration. Identifier le type du plugin concerné et corriger le mapping sur une copie de la base avant de recommencer.

La table `plugins` conserve le nom Composer unique, l’activation et les paramètres JSON. Le registre fournit les descriptions, les classes et les routes. Garder `plugin_migration_backup` pour restaurer les anciennes valeurs. Elle contient les métadonnées d’origine des plugins et les types des capteurs.

Pour revenir à l’ancienne release, arrêter les écritures et sauvegarder l’état courant. Avec le **nouveau code**, consulter `php artisan migrate:status`. Si la conversion est la dernière migration appliquée, lancer `php artisan migrate:rollback --step=1` puis vérifier les types avant de remettre l’ancienne release. Si des paramètres JSON ont été renseignés, le retour arrière est bloqué pour éviter leur perte. Les exporter avant de les effacer ou restaurer la sauvegarde complète. Si d’autres migrations sont intervenues, préparer un retour coordonné du code et de la base. Un changement de lien symbolique seul ne restaure pas le schéma.

## Développer un paquet

Prendre [SSRelay](https://github.com/tchoblond59/SSRelay/tree/v1.1.0/src) comme exemple. Déclarer le nom Composer, un autoload PSR-4, les dépendances et le service provider dans `extra.laravel.providers`. Dans le provider, enregistrer le plugin avec le tag partagé.

```php
public function register(): void
{
    $this->app->tag(MyPlugin::class, \LaraHome\Contracts\Plugins\PluginInterface::class);
}
```

1. Implémenter `definition()` avec le nom Composer comme identifiant, puis `devices()` avec une classe `DeviceInterface` par clé locale. Le registre qualifie la clé avec le nom du paquet. Le conteneur reçoit le capteur et les lectures groupées dans `sensor` et `readings`. Ajouter un binding si le constructeur attend des adaptateurs.
2. Implémenter `ProvidesWidgets` avec une définition par clé. Choisir un composant Vue existant ou ajouter son rendu dans LaraHome. Fournir l’état avec `HasState`. Le dashboard charge les derniers relevés depuis `sensor_states`. Pour un calcul spécifique, implémenter `BatchStateProvider::readings` et indexer le résultat par identifiant de capteur. Réserver `messages` aux historiques.
3. Déclarer les actions avec `ProvidesActions`. Valider leurs paramètres et renvoyer un `CommandResult`. Pour autoriser l’aperçu, implémenter `SupportsPreview` avec une projection sans publication MQTT. Le dashboard refuse la simulation si ce contrat manque.
4. Déclarer les routes nommées via `ProvidesSettings`, les listeners via `ProvidesMessageHandlers` et les commandes cron via `ProvidesScheduledTasks`. Charger les routes et migrations dans le provider. Protéger les réglages par authentification et contrôle du tableau ou du capteur. Éviter les doubles abonnements aux événements.
5. Utiliser `HasLifecycle` pour l’activation et `HasDeviceLifecycle` pour la création et la suppression de capteurs. Ces deux derniers hooks s’exécutent dans la transaction du capteur.
6. Tester avec une base isolée et un client MQTT simulé. Publier un tag, déclarer le dépôt VCS dans le projet racine puis lancer `composer require fournisseur/paquet:^1.0`. Versionner le manifeste et le verrou ensemble. Pour actualiser un plugin déjà déclaré, utiliser `composer update fournisseur/paquet` et contrôler le diff du verrou.

Chaque dépôt de plugin contient une suite PHPUnit. Depuis ce dépôt, définir `LARAHOME_PATH` vers une installation de développement de LaraHome puis exécuter `php "$LARAHOME_PATH/vendor/bin/phpunit" -c phpunit.xml`. La CI teste les sources du dépôt avec l’hôte installé.
