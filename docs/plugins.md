# Plugins et contrats de LaraHome

[README](../readme.md) · [Frontend et API](frontend.md) · [Messages et scénarios](domotique.md)

## Suivre un équipement du package à l’écran

Prenons un relais. Le package Composer `tchoblond59/ssrelay` expose un service provider Laravel. Celui-ci charge les actions, migrations et écouteurs du package. LaraHome affiche les réglages avec Vue. [SSRelayPlugin](../local-plugins/ssrelay/src/SSRelayPlugin.php) déclare le type local `relay`. Ensemble, ces deux chaînes forment la clé stable `tchoblond59/ssrelay:relay`.

| Objet | Exemple | Responsabilité |
| --- | --- | --- |
| Package Composer | `tchoblond59/ssrelay` | Installer les classes, déclarer un provider Laravel |
| Plugin | `LegacyPlugin` ou `PluginInterface` | Déclarer les types disponibles |
| Équipement | Ligne `sensors` | Identifier une instance avec son propre ID et ses adresses matérielles |
| Capacité | `Switchable` | Décrire ce qu’un équipement sait faire |
| Widget | Ligne `widgets` | Associer un capteur à un tableau, garder son libellé et sa présentation |
| Action | `on`, `off` | Valider une demande puis commander le relais ou simuler la demande |

Un équipement peut figurer sur plusieurs tableaux. Chaque représentation garde sa taille, sa couleur et son icône. Changer la présentation ne modifie ni le capteur ni son adresse réseau.

### Trois mécanismes distincts

1. **Chargement Laravel.** Composer installe le package et Laravel découvre le service provider indiqué dans `extra.laravel.providers`. Les vues, les migrations et les écouteurs hérités peuvent dépendre de cette étape.
2. **Enregistrement LaraHome.** [AppServiceProvider](../app/Providers/AppServiceProvider.php) construit un [PluginManager](../app/Plugins/PluginManager.php) et un [DeviceRegistry](../app/Devices/DeviceRegistry.php) par cycle de requête. Le registre est alimenté par les services portant le tag `PluginInterface::class`, les classes de `plugins.providers` et les adaptateurs de `plugins.legacy`. La commande `php artisan larahome:plugins:list` affiche ces déclarations.
3. **Activation et accès.** L’ancienne table `plugins` contient notamment `composer_name`, `widget_class_name` et `enable`. L’écran d’ajout de capteurs lit les plugins activés. Le contrôleur d’action d’un widget refuse une entrée explicitement désactivée. L’absence de ligne ne désactive pas automatiquement un package. Le registre ne remplace ni cette table ni le contrôle des droits sur le tableau.

### Installer et activer un plugin

1. Installer le paquet avec Composer sur le serveur et vérifier ses migrations avant de les appliquer. Pour un plugin natif, vérifier que son provider enregistre le tag une seule fois.
2. Avec un compte administrateur, ouvrir **Plugins** puis **Détecter les plugins installés**. La commande `php artisan larahome:plugins:discover` effectue la même détection des paquets Composer du registre. Elle ajoute les entrées absentes en position désactivée. Une nouvelle détection conserve les choix existants. L’ancienne commande `package_event:install` délègue à cette détection et ne lance plus de migration forcée.
3. Utiliser le petit interrupteur du paquet choisi. La position à droite indique un plugin actif. Le même contrôle permet d’activer les commandes et les scénarios. Les hooks `onEnable()` et `onDisable()` appartiennent au modèle historique ou au plugin natif qui implémente `HasLifecycle`. Les migrations et la publication d’assets ne font plus partie de cette opération.
4. Ajouter un capteur puis l’associer au tableau. Ouvrir la roue dentée de sa carte pour vérifier ses réglages.

Le catalogue HTTP distant et l’installation de paquets depuis le navigateur ont été retirés. Les six copies dans `local-plugins` conservent leurs traitements PHP. Les composants Vue appartiennent à LaraHome. La copie SSTemp garde sa vue d’e-mail. Le paquet externe CompteurCycle conserve ses sources d’origine dans Composer. LaraHome remplace ses écrans, protège ses actions et utilise [CycleCounter](../app/Devices/CycleCounter.php) pour publier les commandes sans lire le premier message de la base. Lors d’une synchronisation depuis les dépôts des plugins, préserver ces adaptations et le middleware `AuthorizeDeviceSettings`.

## Plugins disponibles

| Package | Type local | Données utilisées par le dashboard |
| --- | --- | --- |
| `tchoblond59/laralight` | `light` | État, intensité et mode de la configuration du relais |
| `tchoblond59/ssrollershutter` | `shutter` | Pourcentage de fermeture du volet |
| `tchoblond59/ssrelay` | `relay` | État SET de type 2 |
| `tchoblond59/sstemp` | `temperature` | Température et humidité, SET de types 0 et 1 |
| `tchoblond59/ssmotionsensor` | `motion` | Présence, SET de type 16 |
| `tchoblond59/sscompteur` | `meter` | Somme des kWh depuis le début du mois |
| `ugowarembourg/compteurcycle` | `counter` | Nombre de cycles et état de porte |

Netatmo est une dépendance d’intégration distincte. Le processus `mqtt:listen` émet `MSMessageEvent` localement. Les listeners tournent sans session HTTP dans un processus persistant. Éviter les états statiques et les traitements bloquants. Redémarrer `larahome-mqtt` après mise à jour des plugins.

### Compteurs

Les sept types intégrés déclarent leurs équipements et leurs widgets via les contrats. La liste `plugins.legacy` reste disponible pour des extensions historiques et est vide par défaut.

- [SSCompteur](../local-plugins/sscompteur/README.md) fournit le composant `energy`. Il regroupe les kWh du mois par capteur. Vérifier le type des trames SET, l’adresse enfant et la transmission par incréments avant la bascule. Le prix unitaire est configurable sans recalcul des relevés passés.
- [CompteurCycle](compteur-cycle.md) fournit le composant `cycles` et les actions `start`, `stop` et `restart`. Son intégration se trouve dans [app/Plugins/CompteurCycle](../app/Plugins/CompteurCycle). Le paquet Composer tiers reste installé pour ses modèles et ses migrations. Son provider est exclu de la découverte Laravel pour éviter les doubles traitements.

### Widgets de mesure et de présence

[SSTemp](../local-plugins/sstemp/README.md) et [SSMotionSensor](../local-plugins/ssmotionsensor/README.md) fournissent des équipements `HasState` sans action. Leurs providers déclarent leurs routes de réglages et leurs widgets. [SensorWidget](../resources/js/Components/SensorWidget.vue) affiche les composants `thermometer` et `presence`.

| Composant | Clés de DeviceState | Valeur inconnue |
| --- | --- | --- |
| `thermometer` | `temperature` en °C, `humidity` en % | Température inconnue, humidité masquée si absente |
| `presence` | `detected` booléen | Aucune mesure, distincte de `false` |

Le dashboard groupe les derniers états de SSRelay, SSTemp et SSMotionSensor en une requête. Dans un plugin, appeler `SensorState::reading($sensor, $type, $readings)`. Seule l’absence de collection déclenche une requête individuelle. Les dates affichées correspondent à la température ou au mouvement. Les deux widgets refusent les commandes. Les réglages restent soumis aux droits du tableau et à l’activation du plugin.

### Éclairages et volets

[LaraLight](../local-plugins/laralight/README.md) et [SSRollerShutter](../local-plugins/ssrollershutter/README.md) déclarent leurs widgets, actions et routes de réglage dans leurs providers et leurs classes de plugin. Les réglages restent accessibles depuis la roue dentée. Les URL historiques et les noms de modèles en base restent acceptés.

| Composant | État | Actions et paramètres |
| --- | --- | --- |
| `dimmer` | `level` et `mode` | `level` avec `value` entier de 0 à 100, `mode` avec `mode` égal à `manual`, `auto` ou `time` |
| `shutter` | `position` en pourcentage de fermeture | `open`, `stop` et `close` sans paramètre, `position` avec `value` entier de 0 à 100 |

Pour un équipement dont l’état provient d’une table dédiée, implémenter [LoadsDashboardReadings](../app/Devices/LoadsDashboardReadings.php). Le registre groupe les capteurs par classe et transmet au constructeur une collection indexée par identifiant. Une collection vide signifie que la lecture a déjà été faite. Les requêtes sont groupées par type, quel que soit le nombre de cartes. CompteurCycle charge aussi les libellés des états en une requête groupée.

[DashboardAction](../app/Devices/DashboardAction.php) est un utilitaire de l’hôte qui implémente `ActionInterface`. Il sépare la simulation de l’exécution et accepte une liste de valeurs autorisées pour les paramètres textuels. Ces deux extensions Laravel sont fournies par LaraHome. Le paquet de contrats reste en version 0.1.0.

Exemple de corps JSON pour `POST /dashboard/{id}/widget/{widget}/action`, après authentification et avec le jeton CSRF de la session.

```json
{"action":"position","value":35}
```

En aperçu, la réponse `simulated` contient les changements à appliquer localement. Un arrêt simulé conserve la position. En utilisation normale, `sent` indique que la commande a été envoyée et `confirmed` que le mode a été enregistré localement. La validation refuse les actions inconnues et les paramètres supplémentaires. L’interface désactive les commandes que le serveur ne déclare pas.

### Compatibilité des anciens capteurs

Le champ `sensors.classname` peut contenir un nom de classe historique, avec ou sans antislash initial. Le registre normalise cet alias et le rattache au type déclaré par le plugin ou par la configuration. [SensorFactory](../app/SensorFactory.php) conserve les appels historiques. Une classe arbitraire reçue du navigateur ne doit jamais être instanciée.

Pour les adaptateurs historiques, `DeviceRegistry::resolve($sensor)` reconstruit le modèle de plugin à partir des attributs déjà chargés et l’enveloppe dans `LegacyDevice`. Les types natifs utilisent le conteneur Laravel avec un paramètre nommé `sensor`. L’identifiant du plugin et son type local doivent être uniques dans leur portée et ne peuvent pas contenir le séparateur `:`.

## Ajouter un plugin natif

Exemple minimal dans le dépôt hôte, pour tester la résolution sans publier de package. Les fichiers ci-dessous sont des exemples à créer. Le namespace `App` est déjà configuré dans Composer.

**Fichier `app/Plugins/ExamplePlugin.php`**

```php
<?php

namespace App\Plugins;

use App\Devices\ExampleDevice;
use LaraHome\Contracts\Data\PluginDefinition;
use LaraHome\Contracts\Data\WidgetDefinition;
use LaraHome\Contracts\Widgets\ProvidesWidgets;

final class ExamplePlugin implements ProvidesWidgets
{
    public function definition(): PluginDefinition
    {
        return new PluginDefinition('example/room', 'Pièce');
    }

    public function devices(): array
    {
        return ['room' => ExampleDevice::class];
    }

    public function widgets(): array
    {
        return [new WidgetDefinition('summary', 'État de la pièce', 'example.room')];
    }
}
```

**Fichier `app/Devices/ExampleDevice.php`**

```php
<?php

namespace App\Devices;

use App\Sensor;
use LaraHome\Contracts\Data\DeviceState;
use LaraHome\Contracts\Devices\HasState;

final readonly class ExampleDevice implements HasState
{
    public function __construct(private Sensor $sensor) {}

    public function id(): string
    {
        return (string) $this->sensor->getKey();
    }

    public function state(): DeviceState
    {
        return new DeviceState($this->id(), ['temperature' => null]);
    }
}
```

Ajouter `\App\Plugins\ExamplePlugin::class` dans le tableau `providers` de `config/plugins.php`. Préserver les autres déclarations. Si la configuration est en cache, la rafraîchir. Le nom `providers` désigne ici les implémentations de `PluginInterface`. Les service providers Laravel utilisent un mécanisme distinct.

```bash
php artisan config:clear
php artisan larahome:plugins:list
php artisan tinker
```

Dans Tinker, essayer la résolution en mémoire sans créer de ligne.

```php
$sensor = new \App\Sensor(['id' => 42, 'classname' => 'example/room:room']);
$device = app(\App\Devices\DeviceRegistry::class)->resolve($sensor);
$device->id();
$device->state()->jsonSerialize();
```

Le résultat attendu est l’identifiant `42` et une température inconnue. Pour un package indépendant, déplacer ces classes dans son propre namespace PSR-4, installer le package avec Composer et enregistrer son plugin de la même façon.

### Raccorder le plugin au dashboard

Le [guide SSRelay](../local-plugins/ssrelay/README.md) décrit le parcours de référence. Pour réutiliser son interrupteur dans un nouveau plugin, procéder ainsi.

1. Déclarer le type dans `devices()` et fournir un `WidgetDefinition` portant le même identifiant local via `ProvidesWidgets`. Utiliser le composant `switch` et la capacité `switchable`. La détection utilise actuellement le premier type pour la ligne du catalogue.
2. Enregistrer le plugin dans le provider avec `$this->app->tag(MonPlugin::class, PluginInterface::class)`. Fournir une fabrique qui accepte `sensor` et la collection facultative `readings`. Une collection vide signifie que la lecture groupée a déjà eu lieu.
3. Implémenter `HasState`, `Switchable` et `ProvidesActions`. [WidgetData](../app/Dashboards/WidgetData.php) transforme la clé booléenne nullable `on` en valeur du [SwitchWidget](../resources/js/Components/SwitchWidget.vue). Les actions `on` et `off` sont sélectionnées dans la liste déclarée. [DeviceActions](../app/Devices/DeviceActions.php) valide les paramètres avant simulation ou exécution. Le serveur refuse une commande inconnue même si le navigateur envoie directement la requête.
4. Pour les réglages, nommer la route GET `settings.<package>:<type>` avec un paramètre `id` représentant le widget. Vérifier les droits sur le tableau dans le plugin. Pour une migration, déclarer les anciens modèles via `HasDeviceAliases`. Le formulaire enregistre la clé stable des nouveaux capteurs. La suppression utilise encore le modèle associé pour `onDelete()`.
5. Tester les deux formes du nom, l’état inconnu, la désactivation, l’accès depuis un autre compte et la simulation. Voir [DeviceRegistryTest](../tests/Feature/DeviceRegistryTest.php). Un autre composant nécessite son rendu Vue, la projection de ses valeurs et sa simulation côté Laravel. Aucun JavaScript externe n’est chargé dynamiquement.

## Référence des contrats

Le package [larahome/contracts](../local-plugins/contracts/README.md) ne dépend ni de Vue ni de Laravel. Les extensions sont facultatives.

| Interface | Utilisation |
| --- | --- |
| `PluginInterface` | `definition()` et dictionnaire `devices()` |
| `HasDeviceAliases` | Associer les noms de classes existants aux types locaux |
| `StateReader` et `CommandPublisher` | Isoler la lecture des états et le transport des commandes |
| `HasLifecycle` | Prévoir des activations répétables et préserver les données à la désactivation |
| `DeviceInterface` | Identifiant stable de l’instance via `id()` |
| `HasState` | Retourner un `DeviceState` avec valeurs scalaires ou nulles, disponibilité et date éventuelles |
| `Switchable` | `turnOn()`, `turnOff()` et dernier état connu `isOn()` |
| `ProvidesWidgets` et `WidgetInterface` | Décrire les composants possibles sans envoyer de classe PHP au navigateur |
| `ProvidesActions` et `ActionInterface` | Déclarer des actions liées à l’équipement et retourner un `CommandResult` |

Un contrat d’action s’utilise après autorisation de la requête et sélection d’une action déclarée.

```php
$definition = new \LaraHome\Contracts\Data\ActionDefinition(
    'level',
    'Intensité',
    ['value' => new \LaraHome\Contracts\Data\ActionParameter(
        \LaraHome\Contracts\Enums\ParameterType::Integer,
        min: 0,
        max: 100,
    )],
);
$definition->validate(['value' => 70]);
```

La validation est stricte. La chaîne `"70"` ne vaut pas l’entier `70`. Une entrée non déclarée ou invalide provoque une exception `InvalidArgumentException`. L’hôte doit la traduire en réponse de validation. Les états `Pending`, `Sent`, `Confirmed`, `Failed` et `Timeout` décrivent le suivi possible d’une commande. Le dashboard historique adapté à Vue ne met pas encore en œuvre tout ce suivi.

## Mettre à jour les sources embarquées

Le dépôt Composer de type `path` référence `local-plugins/*` avec `symlink: false`. Un changement dans le dépôt voisin ne se propage ni dans cette copie ni dans `vendor`. Les dépôts des plugins utilisent la branche `master`. Les champs `local_revision` et `local_branch` identifient les sources PHP embarquées. Les références d’origine restent dans [sources.json](../local-plugins/sources.json). La copie actuelle des contrats correspond à [v0.1.0](https://github.com/tchoblond59/LaraHome-Contracts/tree/v0.1.0) (`9c7ef8f`). À chaque version, ajuster aussi `options.versions` du dépôt Composer local et la contrainte du paquet.

Après les tests et le commit dans le dépôt des contrats, exécuter depuis LaraHome avec le PHP du projet.

```bash
git -C ../LaraHome-Contracts archive HEAD composer.json src README.md | tar -x -C local-plugins/contracts
diff -qr ../LaraHome-Contracts/src local-plugins/contracts/src
composer update larahome/contracts
composer reinstall larahome/contracts
php artisan larahome:plugins:list
```

L’extraction ne supprime pas les fichiers devenus obsolètes. Examiner le diff et corriger les écarts avant de valider la copie. Reporter la révision dans ce guide. Pour les plugins historiques, contrôler aussi le manifeste, les migrations et les assets publiés. Ne jamais corriger directement une classe dans `vendor`.

## Lire la dernière mesure

Utiliser [SensorState](../app/SensorState.php) pour la valeur courante d’un capteur déjà autorisé. Le quatrième argument vaut 1 (SET) par défaut. La batterie est une trame interne de commande 3.

```php
use App\SensorState;

$temperature = SensorState::currentValue($sensor->node_address, $sensor->sensor_address, 0);
$battery = SensorState::currentValue($sensor->node_address, 255, 0, 3);
```

Traiter `null` comme une mesure absente et conserver la chaîne `"0"`. SSMotionSensor conserve son retour historique `-1` pour un état inconnu. Pour récupérer aussi la date, filtrer sur les quatre colonnes de la clé et lire `received_at`. Pour plusieurs widgets, regrouper les lectures comme dans [WidgetData](../app/Dashboards/WidgetData.php).

Réserver `App\Message` aux historiques, statistiques et recherches d’événements passés. Construire les commandes sortantes avec `new MSMessage()` puis `set()` ou `fromScratch()`. Le constructeur avec identifiant reste disponible pour relire un message historique précis. Voir les [règles de mise à jour](domotique.md#état-courant-et-historique).
