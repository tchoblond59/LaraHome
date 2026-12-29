# Créer et exploiter un plugin LaraHome

LaraHome installe les paquets PHP depuis les dépôts GitHub déclarés dans `composer.json`. Le verrou fixe chaque révision. Les sept plugins utilisent [larahome/contracts 0.4.0](https://github.com/tchoblond59/LaraHome-Contracts/tree/v0.4.0) et Laravel 13. Chaque paquet fournit ses composants Vue et ses pages Inertia. Le cœur fournit le SDK, le cadre des cartes et les services partagés.

## Installation et mise à jour

Sur une installation existante, sauvegarder la base, suspendre les écritures MQTT et les tâches planifiées puis préparer une nouvelle release. Dans son répertoire, avec PHP 8.5 et la configuration de la base cible, exécuter les commandes suivantes.

```bash
composer install --prefer-dist
npm ci
npm run build
node tools/check-plugin-build.mjs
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
| [LaraLight](https://github.com/tchoblond59/LaraLight) | `tchoblond59/laralight:light`, `tchoblond59/laralight:ultilight` | Éclairage, extinction automatique et [diagnostic UltiLight](domotique.md#diagnostic-ultilight) |
| [SSRollerShutter](https://github.com/tchoblond59/SSRollerShutter) | `tchoblond59/ssrollershutter:shutter` | Volets et calibration |
| [SSCompteur](https://github.com/tchoblond59/SSCompteur) | `tchoblond59/sscompteur:meter` | Énergie et coût |
| [CompteurCycle](https://github.com/tchoblond59/LaraHome-CompteurCycle) | `tchoblond59/compteurcycle:counter` | [Cycles, porte et erreurs](compteur-cycle.md) |

## Migrer une base existante

La [migration](../database/migrations/2026_12_28_150000_native_plugin_identifiers.php) convertit les anciens noms de classes, avec ou sans antislash, et renomme le paquet du compteur de cycles. Les identifiants des capteurs et des widgets restent identiques. Les tables de configuration, les historiques et les associations sont conservés. Une classe inconnue ou un nom de paquet en double interrompt la conversion avant toute modification du schéma par cette migration. Identifier le type du plugin concerné et corriger le mapping sur une copie de la base avant de recommencer.

La table `plugins` conserve le nom Composer unique, l’activation et les paramètres JSON. Le registre fournit les descriptions, les classes et les routes. Garder `plugin_migration_backup` pour restaurer les anciennes valeurs. Elle contient les métadonnées d’origine des plugins et les types des capteurs.

Pour revenir à l’ancienne release, arrêter les écritures et sauvegarder l’état courant. Avec le **nouveau code**, consulter `php artisan migrate:status`. Si la conversion est la dernière migration appliquée, lancer `php artisan migrate:rollback --step=1` puis vérifier les types avant de remettre l’ancienne release. Si des paramètres JSON ont été renseignés, le retour arrière est bloqué pour éviter leur perte. Les exporter avant de les effacer ou restaurer la sauvegarde complète. Si d’autres migrations sont intervenues, préparer un retour coordonné du code et de la base. Un changement de lien symbolique seul ne restaure pas le schéma.

## Développer un paquet

Prendre [SSRelay](https://github.com/tchoblond59/SSRelay/tree/v2.1.0/src) comme exemple. Déclarer le nom Composer, un autoload PSR-4, les dépendances et le service provider dans `extra.laravel.providers`. Dans le provider, enregistrer le plugin avec le tag partagé.

```php
public function register(): void
{
    $this->app->tag(MyPlugin::class, \LaraHome\Contracts\Plugins\PluginInterface::class);
}
```

1. Implémenter `definition()` avec le nom Composer comme identifiant, puis `devices()` avec une classe `DeviceInterface` par clé locale. Le registre qualifie la clé avec le nom du paquet. Le conteneur reçoit le capteur et les lectures groupées dans `sensor` et `readings`. Ajouter un binding si le constructeur attend des adaptateurs.
2. Implémenter `ProvidesWidgets` avec une définition par clé. Associer la clé du composant Vue local et le champ principal de l’état avec `stateKey`. Fournir l’état avec `HasState`. Le dashboard charge les derniers relevés depuis `sensor_states`. Pour un calcul spécifique, implémenter `BatchStateProvider::readings` et indexer le résultat par identifiant de capteur. Réserver `messages` aux historiques.
3. Déclarer les actions avec `ProvidesActions`. Valider leurs paramètres et renvoyer un `CommandResult`. Pour autoriser l’aperçu, implémenter `SupportsPreview` avec une projection sans publication MQTT. Le dashboard refuse la simulation si ce contrat manque.
4. Déclarer les routes nommées via `ProvidesSettings`, les listeners via `ProvidesMessageHandlers` et les commandes cron via `ProvidesScheduledTasks`. Charger les routes et migrations dans le provider. Protéger les réglages par authentification et contrôle du tableau ou du capteur. Éviter les doubles abonnements aux événements.
5. Utiliser `HasLifecycle` pour l’activation et `HasDeviceLifecycle` pour la création et la suppression de capteurs. Ces deux derniers hooks s’exécutent dans la transaction du capteur.
6. Tester avec une base isolée et un client MQTT simulé. Publier un tag, déclarer le dépôt VCS dans le projet racine puis lancer `composer require fournisseur/paquet:^1.0`. Versionner le manifeste et le verrou ensemble. Pour actualiser un plugin déjà déclaré, utiliser `composer update fournisseur/paquet` et contrôler le diff du verrou.

Chaque dépôt de plugin contient une suite PHPUnit. Depuis ce dépôt, définir `LARAHOME_PATH` vers une installation de développement de LaraHome puis exécuter `php "$LARAHOME_PATH/vendor/bin/phpunit" -c phpunit.xml`. La CI teste les sources du dépôt avec l’hôte installé.

## SDK Vue

Depuis les plugins 2.0, le paquet Composer contient aussi le frontend. Le SDK `@larahome/sdk` est un alias Vite et TypeScript fourni par LaraHome. Il utilise les instances de Vue et Inertia de l’hôte. Il n’y a aucun paquet npm supplémentaire à publier. Installer uniquement des plugins de confiance, leur code PHP et JavaScript s’exécute avec les droits de l’application et de la session.

### Déclarer le frontend

Ajouter la clé suivante à `extra` dans le manifeste Composer du plugin, en conservant la déclaration du service provider Laravel.

```json
{
  "larahome": {
    "frontend": "resources/js/index.ts"
  }
}
```

Dans `resources/js/index.ts`, reprendre exactement le nom Composer du paquet et la clé `component` de la définition PHP. Les composants et pages sont importés à la demande. Deux plugins peuvent employer les mêmes clés locales.

```ts
import { definePlugin } from '@larahome/sdk'

export default definePlugin({
  id: 'example/relay',
  widgets: { switch: () => import('./Widgets/Relay.vue') },
  pages: { Settings: () => import('./Pages/Settings.vue') },
})
```

Côté PHP, retourner `new WidgetDefinition('relay', 'Relais', 'switch', stateKey: 'on')` dans `widgets()`. La valeur principale est normalisée en nombre ou en valeur nulle pour les cartes. Le champ `state` conserve les valeurs observées. Ne jamais y placer de secret. Le nom de la page Inertia est qualifié avec le séparateur `::`, par exemple `Inertia::render('example/relay::Settings', $props)`. Le type persistant en base reste `example/relay:relay`.

### Écrire un widget

```vue
<script setup lang="ts">
import { useDevice, useDeviceAction } from '@larahome/sdk'

const item = useDevice()
const { can, execute } = useDeviceAction()
</script>

<template>
  <button :disabled="!can('on')" @click="execute('on')">
    Allumer {{ item.name }}
  </button>
</template>
```

| API | Utilisation |
| --- | --- |
| `useDevice()` | Carte réactive avec nom, valeur, actions, réglages et identifiant du capteur |
| `useDeviceState<T>()` | État réactif typé, par exemple `{ humidity: number \| null }` |
| `useDeviceAction()` | `busy`, `can(id)` et `execute(id, paramètres)` pour passer par le dashboard |
| `usePreview()` | Indicateur réactif de simulation dans un widget |
| `WidgetFrame` | Enveloppe fournie automatiquement autour du composant, avec icône, personnalisation et réglages |
| `SettingsLayout` | Enveloppe de page avec retour au tableau, messages, renommage et indication du mode aperçu |
| `ActivationSwitch` | Interrupteur Inertia pour les formulaires d’activation avec `label`, `active`, `url` et `payload` |

Les fonctions de contexte s’utilisent dans le `setup` d’un widget. Les pages de configuration reçoivent leurs propres props. Une page peut utiliser `<SettingsLayout :widget="widget" :preview="preview">` pour afficher son formulaire. Le contrôleur doit transmettre `widget.id`, `name`, `dashboard_id`, `sensor_id` et `preview`. Pour un exemple complet, voir [le widget SSRelay](https://github.com/tchoblond59/SSRelay/blob/v2.0.0/resources/js/Widgets/SSRelay.vue) et [ses réglages](https://github.com/tchoblond59/SSRelay/blob/v2.0.0/resources/js/Pages/Settings.vue).

L’hôte assure le transport HTTP, la protection CSRF et la connexion Echo. Après un événement Reverb, le dashboard recharge les données et le widget réagit à leur mise à jour. Une action en aperçu applique uniquement les changements simulés. Le serveur vérifie les permissions et les paramètres, même si le bouton est désactivé côté client. Ne pas ouvrir une connexion Echo par widget.

### Compilation et développement

`npm run dev` et `npm run build` lancent la génération du registre à partir de `vendor/composer/installed.json` et des manifestes des paquets. Les fichiers `plugins.generated.ts` et `plugins.generated.css` sont ignorés par Git. Tailwind analyse les sources du plugin. Les styles propres au widget peuvent rester dans un bloc `<style scoped>`. Importer une feuille de style supplémentaire depuis le point d’entrée si nécessaire.

Pour tester un dépôt voisin sans publier de tag, travailler dans une copie de développement de LaraHome. Après `composer install`, copier les répertoires `src`, `resources` et le manifeste de ce dépôt dans son répertoire sous `vendor`, comme dans sa CI. Relancer `composer dump-autoload` et `npm run build`. Conserver les changements dans le dépôt du plugin. Une réinstallation Composer rétablit les fichiers de la version verrouillée.

Après ajout, retrait ou mise à jour de paquet, redémarrer Vite ou reconstruire les assets. L’activation d’un plugin déjà compilé ne nécessite aucune compilation. Une carte sans composant connu indique « Widget indisponible ». Vérifier le nom Composer, la clé PHP, le registre et les fichiers avec `node tools/check-plugin-build.mjs`, puis tester les actions et les réglages avec `npm run test:browser`.

## Abonnements MQTT

À partir de `larahome/contracts 0.3.1`, un plugin peut déclarer des abonnements au courtier de LaraHome avec `LaraHome\Contracts\Plugins\ProvidesMqttSubscriptions`. Le récepteur partagé résout chaque classe via le conteneur Laravel. Il accepte aussi les plugins MQTT sans widget. Exemple fictif pour un capteur qui envoie uniquement les textes `occupied` et `empty` sur un topic fixe.

```php
public function mqttSubscriptions(): array
{
    return ['example/office/occupancy' => OfficePresence::class];
}
```

```php
use LaraHome\Contracts\Events\PresenceChanged;
use LaraHome\Contracts\Mqtt\MessageHandler;

final class OfficePresence implements MessageHandler
{
    public function handle(string $topic, string $payload): void
    {
        $id = (int) config('example.office_sensor_id');
        if ($id < 1 || !in_array($payload, ['occupied', 'empty'], true)) {
            return;
        }

        event(new PresenceChanged($id, $payload === 'occupied'));
    }
}
```

L’identifiant vient du mapping local du plugin. Ne jamais le déduire d’un champ non vérifié du message. Adapter le filtre, l’authentification du producteur et le décodage au matériel observé. Cet exemple ne décrit aucun fabricant.

### Cycle de vie

1. Installer et activer le plugin, limiter les ACL du courtier aux topics nécessaires et redémarrer `php artisan mqtt:listen` via le gestionnaire de services.
2. Chaque filtre exact partagé est enregistré une seule fois en QoS 0. Le premier niveau doit être explicite. Les jokers `+` par niveau et `#` terminal sont acceptés hors des préfixes réservés MySensors. Éviter les filtres qui se recouvrent.
3. Les paquets retenus à l’abonnement et les charges utiles de plus de 65 536 octets sont ignorés. Une erreur de décodage dans un plugin laisse les autres consommateurs fonctionner. Un handler doit rester rapide car la boucle est synchrone.
4. Le récepteur vérifie l’activation lors de l’abonnement et avant chaque livraison. Après ajout, activation ou modification des filtres, redémarrer le service. La désactivation bloque la livraison dès le message suivant. L’aperçu interdit toute connexion et `--probe` ne teste que MySensors.
5. Les messages externes ne créent pas de fausses trames dans `messages` ou `sensor_states`. Le plugin peut émettre `MotionDetected`, `PresenceChanged` ou `IlluminanceChanged` avec un identifiant de capteur enregistré. Il reste responsable de sa propre persistance et de sa resynchronisation après coupure.

Pour tester une intégration, utiliser un courtier isolé, un client de commande simulé et des données fictives. Les messages conservés ne remplacent pas une interrogation de l’état courant. Une absence perdue peut maintenir un éclairage allumé. Vérifier en particulier le comportement après reconnexion.

## Décrire une trame MySensors

Depuis `larahome/contracts 0.4`, le plugin peut implémenter
`LaraHome\Contracts\Plugins\ProvidesMessageDescriptions`. LaraHome appelle les plugins actifs
pour la page d’historique demandée et pour les nouvelles trames du canal privé `messages`.
La méthode est indépendante de `ProvidesMessageHandlers`. Elle ne doit ni envoyer de commande,
ni écrire en base, ni interroger un service. Retourner `null` pour une trame non reconnue.

Exemple de méthode pour un relais, avec `MessageFrame`, `MessageDescription` et
`MessageMatch` importés depuis `LaraHome\Contracts\Messages` et `self::TYPE` égal à l’identifiant
complet du périphérique.

```php
public function describeMessage(MessageFrame $frame): ?MessageDescription
{
    if ($frame->command !== 1 || $frame->type !== 2 || $frame->deviceType !== self::TYPE) {
        return null;
    }

    return match ($frame->value) {
        '1' => new MessageDescription('Relais activé', MessageMatch::AssociatedSensor, 'power'),
        '0' => new MessageDescription('Relais désactivé', MessageMatch::AssociatedSensor, 'power'),
        default => null,
    };
}
```

Le contexte contient `node`, `child`, `command`, `type`, `ack`, la chaîne brute `value`,
et, quand le capteur est connu, `sensorName` et `deviceType`. Les associations et plugins actifs
sont chargés par lot. Les descriptions sont recalculées à la lecture avec la configuration actuelle.

| MessageMatch | Priorité | Usage |
| --- | ---: | --- |
| AssociatedSensor | 400 | Capteur du plugin, vérifié par le cœur |
| Signature | 300 | Format distinctif documenté par le fabricant |
| DeviceType | 200 | Périphérique compatible |
| Generic | 100 | Type de donnée standard |
| Native | 0 | Interprétation intégrée à LaraHome, réservée au cœur |

Le résolveur privilégie la priorité la plus élevée, puis le plugin affecté au capteur.
Si l’égalité persiste, il trie par identifiant Composer et signale l’ambiguïté. Toutes les réponses
valides sont conservées. Une exception est journalisée sans interrompre les autres décodeurs.
La sévérité maximale (`Severity::Info`, `Warning`, `Error`) reste visible indépendamment du classement.
Le titre est du texte brut, limité à 512 octets. L’interface reconnaît les icônes `activity`, `blinds`,
`info`, `lightbulb`, `power`, `repeat`, `thermometer` et `zap`. Les autres utilisent `info`.

Les sept plugins reconnaissent les trames SET. LaraLight et SSRollerShutter distinguent le niveau
lumineux de la position du volet grâce au capteur associé. SSRelay décode les états binaires,
SSMotionSensor les transitions de mouvement, SSCompteur l’énergie selon `SSCOMPTEUR_TYPE`,
CompteurCycle les états de porte, les erreurs et les cycles. SSTemp propose aussi une interprétation
générique des températures et de l’humidité.

## Plusieurs widgets dans un plugin

Un même paquet peut fournir plusieurs types de capteurs. Déclarer une entrée dans
`devices()` par type et une `WidgetDefinition` de même identifiant dans `widgets()`.
Le formulaire des capteurs utilise le nom de la définition comme libellé et conserve
la clé technique en base. Chaque type peut déclarer sa propre route dans `settingsRoutes()`.

Dans [LaraLight](https://github.com/tchoblond59/LaraLight), `light` sélectionne le composant
`dimmer` et la page `Settings`. Le type `ultilight` sélectionne le composant `ultilight`
et la page `Diagnostic`. L’entrée Vue du plugin enregistre les deux composants et les deux
pages dans `definePlugin`. Les actions ne sont exposées que par le variateur.
[UltiLightTelemetry](https://github.com/tchoblond59/LaraLight/blob/v2.4.0/src/UltiLightTelemetry.php)
illustre la lecture de plusieurs types de trames pour une seule carte. Le décodeur
est aussi utilisé par les descriptions des messages. Les lectures groupées de
`sensor_states` fournissent les derniers rapports et `messages` conserve l’historique.
