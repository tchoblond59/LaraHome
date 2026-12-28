> Archive des étapes de migration. Pour la version actuelle, consulter le [guide des plugins](../plugins.md).

# Migration des dépôts de plugins LaraHome

Les trois dépôts sont récupérés dans le dossier parent de LaraHome et migrés vers Laravel 12 et PHP 8.5.12. Chaque dépôt dispose de la branche `migration/laravel-12`, de tests d’intégration et d’un fichier `MIGRATION.md` expliquant les changements et les commandes de test.

| Dépôt | Référence initiale | Commit de migration | Résultat SQLite et MariaDB 10.11 |
| --- | --- | --- | --- |
| LaraLight | edfa016 | fa04a9e | 4 tests, 22 assertions |
| SSRelay | 20520ab | 9b20120 | 5 tests, 24 assertions |
| SSRollerShutter | ab90f15 | 68af8da | 6 tests, 29 assertions |

Les tests utilisent Laravel 12.70.1 et PHP 8.5.12. Les connexions aux équipements sont remplacées par des doublures MQTT ; les tests SQL utilisent un serveur MariaDB temporaire sans port publié. La syntaxe PHP des sources et tests est vérifiée. Les manifestes Composer sont valides ; celui de SSRollerShutter conserve l’absence de licence déclarée de la source initiale, signalée par Composer.

## Modifications

LaraLight reprend les corrections Carbon 3 du dépôt hôte : cast de date, calcul du temps écoulé et gestion d’une date d’allumage absente. Les tests vérifient aussi les messages MQTT, la mise à jour d’état et le refus d’un niveau numérique hors de la plage 0 à 100.

SSRelay crée une configuration par défaut au premier contrôle, conserve la séquence marche puis arrêt du mode temporisé et convertit explicitement le délai transmis à usleep. Les délais négatifs sont refusés. Le formulaire d’enregistrement utilise désormais l’identifiant du capteur, même lorsqu’il diffère de celui de sa configuration. La suppression de configuration est vérifiée sans affecter les autres relais.

SSRollerShutter exige une authentification sur ses routes. L’initialisation des états peut être répétée sans créer de nouveaux doublons et n’écrase pas les états existants. La configuration initiale recherche le type d’état inconnu sans supposer son identifiant. Le traitement des positions reçues sélectionne le nœud et le capteur enfant, et accepte les noms de classe avec ou sans antislash initial. Les tests couvrent les six commandes matérielles, les états et l’initialisation.

Les routes des trois plugins utilisent des références de classes explicites. Les migrations historiques restent inchangées. Ces changements ne constituent pas un audit complet des permissions.

## Intégration dans LaraHome

Les sources corrigées sont synchronisées dans `local-plugins/laralight`, `local-plugins/ssrelay` et `local-plugins/ssrollershutter`. `composer.lock` installe ces sources locales et `local-plugins/sources.json` consigne les révisions des dépôts. Il s’agit de copies synchronisées, pas de liens automatiques vers les dossiers voisins : une modification future dans un dépôt de plugin doit être reportée dans la copie hôte, puis réinstallée par Composer.

Après intégration : **14 tests et 185 assertions réussis dans LaraHome**, cache des routes construit, manifeste Composer valide, aucun avis de sécurité ni paquet abandonné dans l’audit Composer.

Les plugins ne portaient pas leur propre installation Laravel. Le passage par les anciennes versions du framework a été réalisé précédemment dans LaraHome ; les nouvelles suites propres aux dépôts ciblent Laravel 12/PHP 8.5 et ne revendiquent pas une matrice autonome des anciennes versions.

## Reproduire les tests

Avec le LaraHome migré et ses dépendances installées dans le dossier voisin :

```bash
cd ../LaraLight
bash tools/test --display-deprecations --display-warnings
cd ../SSRelay
bash tools/test --display-deprecations --display-warnings
cd ../SSRollerShutter
bash tools/test --display-deprecations --display-warnings
```

Le conteneur `larahome-migration:php85` est construit à partir du Dockerfile conservé dans LaraHome. Le lanceur de chaque plugin charge les sources de son propre dépôt en priorité sur vendor et utilise SQLite en mémoire sans réseau par défaut. Les paramètres pour une base SQL de test figurent dans chaque `MIGRATION.md`.

## Avant publication

Les essais sur équipements réels et les parcours visuels restent à effectuer en préproduction. Aucun push, tag ni déploiement n’a été effectué. Aucun paquet PHP du système ni du serveur de production n’a été modifié.
