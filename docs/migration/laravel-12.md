# Préparation de la migration de LaraHome vers Laravel 12

État au 22 octobre 2026. Dépôt récupéré dans `/home/julien/Dev/LaraHome`, référence initiale `3c7a849` (`fix scenario widget ui`). Cet audit initial est conservé comme référence. La migration est désormais réalisée ; consulter `progress.md` pour les versions, changements et résultats effectifs. Cible proposée : dernière révision Laravel 12 compatible avec PHP 8.5.12 ou une révision corrective ultérieure, après résolution et tests de toutes les dépendances.

## Correctif PHP prioritaire

L’avis PHP du 21 octobre 2026 concerne CVE-2026-109618 et CVE-2026-109619, deux failles pouvant permettre une exécution de code distante sans authentification. Les versions corrigées sont PHP 8.2.35, 8.3.36, 8.4.27 et 8.5.12. Un paquet de distribution avec correctif rétroporté peut également convenir après vérification auprès du fournisseur. Le PHP CLI local est 8.4.25 : il précède ce correctif. La version réellement utilisée par le serveur web de production reste à relever séparément.

La migration Laravel ne remplace pas la correction du moteur PHP. Identifier immédiatement le paquet PHP du serveur, ses correctifs fournisseur et les services à redémarrer (FPM, Apache, workers et tâches persistantes). Pour PHP 8.1 ou antérieur, vérifier une solution corrigée auprès du fournisseur pendant la migration ; les branches amont ne sont plus maintenues. Ne pas faire fonctionner Laravel 5.7 sur PHP 8.5 en ignorant les contraintes Composer.

Sources : [avis officiel PHP](https://www.php.net/archive/2026.php#2026-10-21-5), [compatibilité Laravel 12 et PHP 8.2 à 8.5](https://laravel.com/framework/docs/12.x/releases). Laravel 12 reçoit les correctifs de sécurité jusqu’au 24 février 2027 ; cette cible respecte la demande, mais il faudra prévoir sa suite.

## État du projet et contrôles effectués

- `composer.json` demande Laravel `5.7.*` et PHP `^7.1.3` ; `composer.lock` verrouille Laravel `v5.7.29`, Carbon `1.39.1`, Symfony `4.4` et PHPUnit `7`.
- `composer validate --no-check-publish --no-plugins --no-scripts` réussit avec des avertissements sur Spotify fixé à `2.12.0` et MQTT demandé en `*@dev`.
- `composer check-platform-reqs --lock --no-plugins` échoue sous PHP 8.4.25 ; Spotify 2.12.0 exige PHP 5.6 ou 7. Le framework verrouillé exige lui aussi PHP 7.
- `composer audit --locked --no-plugins --no-scripts --format=json` retourne 60 avis sur 16 paquets et signale 4 paquets abandonnés. Résultat complet dans `larahome-composer-audit.json`. Ce total inclut les dépendances de développement ; il ne représente pas 60 vulnérabilités nécessairement exploitables dans cette application.
- Deux tests d’exemple seulement sont présents : statut HTTP de `/` et assertion vraie. Ils ne couvrent pas le fonctionnement domotique.
- Aucun répertoire `vendor` installé lors de l’audit. Tests applicatifs non exécutés : le verrou actuel est incompatible avec PHP local.
- Frontend : Vue 2, Laravel Mix 4, Axios 0.18, Bootstrap 4 et Laravel Echo Server. Prévoir un audit npm distinct après sélection d’un environnement Node compatible.

## Dépendances qui conditionnent la migration

Les contraintes ci-dessous proviennent des versions verrouillées. Elles ne préjugent pas de la compatibilité des versions récentes ; sélectionner et vérifier une version pour chaque palier avant de modifier le verrou.

| Dépendance | Blocage constaté | Travail à prévoir |
| --- | --- | --- |
| `jwilsson/spotify-web-api-php` 2.12.0 | PHP `^5.6 || ^7.0` | Monter le client et tester OAuth, renouvellement du jeton, recherche et lecture sur un appareil factice ou de test. |
| `spatie/laravel-permission` 2.38.0 | Illuminate jusqu’à 5.8 | Choisir une version compatible à chaque palier, suivre ses migrations et tester les rôles et permissions existants. |
| `spatie/eloquent-sortable` 3.4.4 | Laravel 5.5 à 5.8 | Monter la dépendance et vérifier tri et réordonnancement des widgets. |
| `snowfire/beautymail` verrouillé | Illuminate jusqu’à 8 ; Emogrifier 3 limité à PHP 7 | Vérifier les versions disponibles ou remplacer les vues et l’intégration mail avant Laravel 9 et PHP 8. |
| `fideloper/proxy` 4.4.0 | Illuminate jusqu’à 8 | Vérifier son utilisation puis supprimer ou remplacer par le middleware du framework lors du passage à 9. |
| `laravel/tinker` 1.0.10 | Illuminate jusqu’à 6 | Passer à une version compatible dès le palier 7. |
| `fzaninotto/faker`, PHPUnit 7, outils Debugbar et IDE | Outillage ancien | Remplacer Faker par FakerPHP et adapter PHPUnit et son XML à chaque génération. |
| `predis/predis` 1.1.6 | Client Redis ancien | Vérifier cache, sessions, files et broadcasting avec une version compatible de Predis. |
| `luzhuqun/laravel-mqtt-publish`, `xzaero/netatmo-api` | Branches de développement anciennes | Auditer le code et les APIs PHP, fixer une révision puis tester avec services isolés. |
| `tchoblond59/laralight`, `sscompteur`, `ssmotionsensor`, `ssrelay`, `ssrollershutter`, `sstemp`, `ugowarembourg/compteurcycle` | Aucune contrainte `require` dans les entrées verrouillées | Récupérer leurs sources à la référence du verrou, examiner providers, migrations, modèles et APIs, puis établir une matrice PHP/Laravel. L’absence de contrainte ne prouve aucune compatibilité. |

## Parcours par version

Prendre la dernière révision résoluble de chaque version, conserver `composer.lock` dans chaque étape validée et ne passer au palier suivant qu’après validation. Les PHP historiques proposés servent uniquement à reproduire les anciens paliers dans un environnement isolé, sans exposition réseau entrante ni accès aux équipements réels. Ils ne constituent pas une cible de production sécurisée. Les versions exactes de paquets seront déterminées par Composer et les guides propres à chacun.

| Passage | PHP de travail proposé | Adaptations et contrôles prioritaires |
| --- | --- | --- |
| 5.7 → 5.8 | 7.4 isolé | TTL du cache désormais en secondes, parsing `.env`, Carbon et canaux de notifications. Vérifier dépendances et comportement existant. [Guide 5.8](https://laravel.com/framework/docs/5.8/upgrade) |
| 5.8 → 6 | 7.4 isolé | Remplacer les `str_random` par `Str::random` dans les contrôleurs Command, Config, Scenario et la factory. Préserver `Auth::routes()` via une version compatible de `laravel/ui`. Monter les deux paquets Spatie. [Guide 6](https://laravel.com/framework/docs/6.x/upgrade) |
| 6 → 7 | 7.4 isolé | Adapter les signatures de `app/Exceptions/Handler.php` à `Throwable`, Symfony 5, sérialisation des dates, Tinker 2 et PHPUnit 8.5. [Guide 7](https://laravel.com/framework/docs/7.x/upgrade) |
| 7 → 8 | 7.4 isolé puis PHP 8 si toutes les dépendances le permettent | Migrer factories et seeders ou utiliser temporairement les factories historiques ; adapter autoload. Conserver le namespace explicite du `RouteServiceProvider` pour les routes texte. Remplacer Faker. [Guide 8](https://laravel.com/framework/docs/8.x/upgrade) |
| 8 → 9 | 8.2.35 ou correctif ultérieur compatible | Résoudre les blocages PHP 8 de Spotify et Beautymail. Examiner Symfony Mailer, Flysystem 3, signatures PHP et proxies. [Guide 9](https://laravel.com/framework/docs/9.x/upgrade) |
| 9 → 10 | 8.2.35 ou correctif ultérieur compatible | Monolog 3, signatures, dépendances de développement et PHPUnit 10 avec XML adapté. [Guide 10](https://laravel.com/framework/docs/10.x/upgrade) |
| 10 → 11 | 8.2.35 ou correctif ultérieur compatible | Contrôler les modifications de colonnes, contrats d’authentification et dépendances. Conserver la structure existante avec Kernel et providers : la nouvelle structure Laravel 11 n’est pas obligatoire. [Guide 11](https://laravel.com/framework/docs/11.x/upgrade) |
| 11 → 12 | PHP 8.2 corrigé puis 8.5.12 minimum | Carbon 3 obligatoire, PHPUnit 11, calcul des dates, changements de résolution du conteneur et disque local. Terminer par la résolution complète et tous les tests sous PHP 8.5 corrigé. [Guide 12](https://laravel.com/framework/docs/12.x/upgrade) |

## Validation avant le premier palier

1. Relever l’environnement de production : PHP web et CLI, extensions, moteur et version SQL, Redis, MQTT, workers, ordonnanceur, serveur Echo, gestion des certificats et du proxy. Ne pas copier de secrets dans le dépôt.
2. Préparer une sauvegarde SQL et de `storage`, conserver `APP_KEY` dans un coffre adapté et vérifier une restauration dans un environnement de test.
3. Créer une base de test anonymisée et des services MQTT/Redis isolés ; neutraliser les actions sur relais et volets ainsi que les appels Spotify et Netatmo réels.
4. Capturer la liste des routes, le schéma SQL et les parcours métier du fonctionnement initial. Tester connexion, récupération du mot de passe, rôles et refus d’accès, tableaux de bord, widgets, scénarios, envoi MQTT, réception des capteurs et tâches planifiées.
5. Ajouter des tests de caractérisation pour ces parcours. Le test HTTP existant doit être confronté au comportement réel de `/` avant d’en faire une référence.
6. Auditer les plugins avant d’exécuter leur installation : `package_event:install` lance `migrate --force`, publie des ressources et appelle `onEnable()` du capteur.

## Procédure pour chaque palier

Sur une branche de migration locale, avec le PHP du palier et les services de test :

1. Adapter code et contraintes suivant le guide du palier et les guides de chaque paquet ; vérifier les contraintes de PHP et des dépendances transitives.
2. Commencer par `composer update --with-all-dependencies --no-plugins --no-scripts --dry-run` pour examiner la résolution. Corriger les blocages plutôt que d’utiliser `--ignore-platform-reqs` ou de désactiver le contrôle des avis de sécurité.
3. Résoudre réellement les dépendances dans l’environnement isolé après revue des paquets et plugins Composer. Activer uniquement les plugins explicitement nécessaires et approuvés dans `allow-plugins`.
4. Exécuter les scripts Composer nécessaires, la découverte des paquets, `composer validate`, `composer check-platform-reqs`, `composer audit`, `php artisan route:list` et `vendor/bin/phpunit`.
5. Vérifier les migrations sur une copie restaurée de base existante et sur une base vide, compiler les assets avec l’environnement Node retenu, puis exécuter les parcours métier. Ne pas lancer de migration sur la production pendant ces contrôles.
6. Enregistrer code, contraintes, verrou, version PHP et résultats de tests dans un commit identifié par palier. Les étapes intermédiaires restent locales et isolées.

Les anciens paliers peuvent rester signalés vulnérables ou impossibles à résoudre avec les index actuels. Documenter ce constat et choisir un environnement d’archivage maîtrisé pour leur reproduction, sans contourner silencieusement les protections Composer.

## Conditions de mise en production

La migration sera prête lorsque tous les paliers auront été validés, que les plugins fonctionneront sous PHP 8.5 corrigé, que les avis de sécurité applicables auront été traités et que les tests métier et la restauration auront réussi. Vérifier également les correctifs du PHP réellement servi par FPM ou Apache, puis redémarrer workers et services persistants.

Préparer un déploiement avec sauvegarde et fenêtre de maintenance, contrôle des sessions et permissions, migrations compatibles et vérification immédiate des journaux. Le retour arrière doit restaurer ensemble code, verrou, runtime et base si le schéma ou les données ont changé ; un simple retour Git ne suffit pas.
