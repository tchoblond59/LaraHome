# Plugins et contrats de LaraHome

[README](../readme.md) · [Frontend et API](frontend.md) · [Messages et scénarios](domotique.md)

## Suivre un équipement du package à l’écran

Prenons un relais. Le package Composer `tchoblond59/ssrelay` expose un service provider Laravel. Celui-ci charge les actions, migrations et écouteurs du package. LaraHome affiche les réglages avec Vue. LaraHome lui associe le type local `relay` dans [config/plugins.php](../config/plugins.php). Ensemble, ces deux chaînes forment la clé stable `tchoblond59/ssrelay:relay`.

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
2. **Enregistrement LaraHome.** [AppServiceProvider](../app/Providers/AppServiceProvider.php) construit un [PluginManager](../app/Plugins/PluginManager.php) et un [DeviceRegistry](../app/Devices/DeviceRegistry.php) par cycle de requête. Le registre est alimenté par `plugins.legacy` et `plugins.providers`. La commande `php artisan larahome:plugins:list` affiche ces déclarations.
3. **Activation et accès.** L’ancienne table `plugins` contient notamment `composer_name`, `widget_class_name` et `enable`. L’écran d’ajout de capteurs lit les plugins activés. Le contrôleur d’action d’un widget refuse une entrée explicitement désactivée. L’absence de ligne ne désactive pas automatiquement un package. Le registre ne remplace ni cette table ni le contrôle des droits sur le tableau.

### Installer et activer un plugin

1. Installer le paquet avec Composer sur le serveur et vérifier ses migrations avant de les appliquer. Déclarer l’adaptateur dans `config/plugins.php`.
2. Avec un compte administrateur, ouvrir **Plugins** puis **Détecter les plugins installés**. Cette opération parcourt les paquets déclarés dans `plugins.legacy` et installés par Composer. Elle ajoute les entrées absentes en position désactivée. Les plugins natifs suivent le registre des contrats.
3. Utiliser le petit interrupteur du paquet choisi. La position à droite indique un plugin actif. Le même contrôle permet d’activer les commandes et les scénarios. Le contrôleur appelle son propre hook `onEnable()`. La désactivation utilise `onDisable()`. Les migrations et la publication d’assets ne font plus partie de cette opération.
4. Ajouter un capteur puis l’associer au tableau. Ouvrir la roue dentée de sa carte pour vérifier ses réglages.

Le catalogue HTTP distant et l’installation de paquets depuis le navigateur ont été retirés. Les six copies dans `local-plugins` conservent leurs traitements PHP. Les composants Vue appartiennent à LaraHome. La copie SSTemp garde sa vue d’e-mail. Le paquet externe CompteurCycle conserve ses sources d’origine dans Composer. LaraHome remplace ses écrans, protège ses actions et utilise [CycleCounter](../app/Devices/CycleCounter.php) pour publier les commandes sans lire le premier message de la base. Lors d’une synchronisation depuis les dépôts des plugins, préserver ces adaptations et le middleware `AuthorizeDeviceSettings`.

## Plugins disponibles

| Package | Type local | Données utilisées par le dashboard |
| --- | --- | --- |
| `tchoblond59/laralight` | `light` | État, intensité et mode de la configuration du relais |
| `tchoblond59/ssrollershutter` | `shutter` | Pourcentage de fermeture du volet |
| `tchoblond59/ssrelay` | `relay` | État SET de type 2 |
| `tchoblond59/sstemp` | `temperature` | Dernière mesure de température |
| `tchoblond59/ssmotionsensor` | `motion` | Dernier état de mouvement |
| `tchoblond59/sscompteur` | `meter` | Somme des kWh depuis le début du mois |
| `ugowarembourg/compteurcycle` | `counter` | Nombre de cycles et état de porte |

Netatmo est une dépendance d’intégration distincte. Le processus `mqtt:listen` émet `MSMessageEvent` localement. Les listeners tournent sans session HTTP dans un processus persistant. Éviter les états statiques et les traitements bloquants. Redémarrer `larahome-mqtt` après mise à jour des plugins.

### Compatibilité des anciens capteurs

Le champ `sensors.classname` peut contenir un nom de classe historique, avec ou sans antislash initial. Le registre normalise cet alias et le rattache à une classe déclarée dans la configuration. [SensorFactory](../app/SensorFactory.php) conserve les appels historiques. Une classe arbitraire reçue du navigateur ne doit jamais être instanciée.

`DeviceRegistry::resolve($sensor)` reconstruit le modèle de plugin à partir des attributs déjà chargés et l’enveloppe dans `LegacyDevice`. Les types natifs utilisent le conteneur Laravel avec un paramètre nommé `sensor`. L’identifiant du plugin et son type local doivent être uniques dans leur portée et ne peuvent pas contenir le séparateur `:`.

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

Le contrat fournit des métadonnées. Le dashboard ne charge pas automatiquement un composant JavaScript livré par un package. Pour afficher l’exemple en conditions réelles, il reste à effectuer les opérations suivantes.

1. Prévoir la création d’un capteur portant la clé stable. Le formulaire actuel de création de capteurs valide uniquement les modèles hérités. Ajouter un flux dédié ou étendre cette validation et le cycle de suppression pour les types natifs.
2. Dans [WidgetData](../app/Dashboards/WidgetData.php), associer la clé au type d’interface et exposer seulement les données nécessaires. Grouper les requêtes de configuration pour les cartes de même type.
3. Dans [dashboard.ts](../resources/js/dashboard.ts), déclarer le type. Prévoir son filtre dans [Dashboard.vue](../resources/js/Pages/Dashboard.vue) et son rendu dans [DeviceCard.vue](../resources/js/Components/DeviceCard.vue). Recompiler les assets.
4. Si l’équipement est pilotable, définir une liste fermée d’actions et valider les paramètres. Prévoir la simulation avant tout appel au matériel. Le contrôleur actuel accède au modèle des adaptateurs historiques. Une action native doit utiliser le dispositif résolu et ses contrats.
5. Tester une valeur inconnue, une valeur normale, des paramètres invalides, un utilisateur non autorisé et le mode aperçu. Voir [DeviceRegistryTest](../tests/Feature/DeviceRegistryTest.php).

## Référence des contrats

Le package [larahome/contracts](../local-plugins/contracts/README.md) ne dépend ni de Vue ni de Laravel. Les extensions sont facultatives.

| Interface | Utilisation |
| --- | --- |
| `PluginInterface` | `definition()` et dictionnaire `devices()` |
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

Le dépôt Composer de type `path` référence `local-plugins/*` avec `symlink: false`. Un changement dans le dépôt voisin ne se propage ni dans cette copie ni dans `vendor`. Les six dépôts de plugins sont synchronisés sur la branche `master`. Les champs `local_revision` et `local_branch` identifient les sources PHP embarquées. Les références d’origine restent dans [sources.json](../local-plugins/sources.json). La copie actuelle des contrats provient de `efd4e6ba5b0f50ff5967ba9e10e35d3d15cb52a9`.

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
