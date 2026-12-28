> Archive des étapes de migration. Pour la version actuelle, consulter le [guide des plugins](../plugins.md).

# Résultats de migration

Les tests utilisent des bases de test et une clé réservée aux tests. Les environnements utilisés par palier sont détaillés ci-dessous ; aucun équipement ni service de production n’est contacté.

Pour résoudre les dépendances des paliers historiques non maintenus, `composer update --no-blocking` est utilisé explicitement et uniquement pour ces commandes. Cette exception ne doit pas être utilisée pour la résolution finale de Laravel 12. Les anciens runtimes et verrous restent des étapes de migration locales.

| Palier | PHP | Résultat |
| --- | --- | --- |
| 5.7.29 | 7.4 | 5 tests, 23 assertions. Correction du test d’accueil : redirection vers login conforme au contrôleur. |
| 5.8.38 | 7.4 | 5 tests, 23 assertions ; découverte des plugins et liste des routes. Carbon 2 ; actualisation des dépendances et plugins amont. Suppression de la route SSTemp erronée qui masquait celle du plugin. |
| v6.20.45 | 7.4 | 5 tests, 25 assertions ; migrations, authentification, rôles et permissions, routes et plugins validés. |
| v7.30.7 | 7.4 | 5 tests, 25 assertions ; routes et découverte des plugins validées. Handler adapté à Throwable. |
| v8.83.29 | 7.4 | 5 tests, 25 assertions ; routes et plugins validés. FakerPHP, PHPUnit 9 et XML migré ; factories historiques conservées temporairement. |
| v9.52.22 | 8.2.33 CLI | 7 tests, 155 assertions ; migrations, rôles, modèles des 7 plugins et toutes les actions routées validés. SDK Spotify 6, Spatie Permissions 5, Sortable 4, Predis 2. Trois routes historiques sans méthode supprimées ; sources SSCompteur et SSTemp intégrées dans local-plugins avec provenance. |
| v10.50.3 | 8.2.33 CLI | 7 tests, 155 assertions ; routes et plugins validés. PHPUnit 10 et configuration migrée. |
| v11.57.0 | 8.2.33 CLI | 7 tests, 155 assertions ; routes et plugins validés. PHPUnit 11, Spatie Permissions 6 ; structure Kernel et providers conservée. |
| v12.70.1 | 8.5.12 | 14 tests, 185 assertions sur SQLite et MariaDB 10.11 ; aucun avertissement signalé par PHPUnit. Composer valide et plateforme compatible ; audit sans avis ni paquet abandonné. |

## Changements finaux

- PHP requis : `~8.5.12`, pour accepter les correctifs 8.5 suivants sans autoriser un runtime antérieur au correctif de sécurité.
- Client MQTT remplacé par `php-mqtt/client` 2.3.2 ; mêmes topics sur le réseau, QoS 0 et absence de rétention. Configuration dans `config/mqtt.php`, identifiants facultatifs via `MQTT_USERNAME` et `MQTT_PASSWORD`.
- Beautymail et son renderer incompatible PHP 8.5 supprimés. SSTemp utilise le mail Laravel natif et un modèle HTML simple ; SMTP configuré au format Laravel 12. `MAIL_MAILER` est prioritaire, avec repli sur l’ancien `MAIL_DRIVER` ; les transports SMTP, sendmail, log et array sont disponibles.
- SSTemp et LaraLight : attributs de date convertis en casts et calcul explicite du temps écoulé avec Carbon 3. Tests du délai de 30 minutes et de l’arrêt automatique.
- Spotify : SDK 6.3.1, paramètres de recherche adaptés et conservation du jeton de renouvellement si la réponse ne le renouvelle pas. Le renouvellement et la lecture sont testés avec doublures.
- Une migration additionnelle conserve la possibilité de stocker des jetons Spotify NULL ; le changement de comportement de `change()` aurait autrement rendu les jetons obligatoires lors d’une installation neuve. Les migrations historiques restent inchangées.
- Netatmo : suppression du défaut d’un paramètre placé avant des paramètres requis. L’ordre et les appels positionnels restent identiques.
- Correction du contrôle de clé API des messages capteurs : comparaison constante et refus si la configuration est absente, avec tests d’acceptation et de refus. Les variables EVENT_API_ID et EVENT_API_KEY sont lues dans la configuration.
- Les sources de SSCompteur, SSTemp, LaraLight et Netatmo adaptées se trouvent dans `local-plugins/`. Les URLs et révisions amont figurent dans `local-plugins/sources.json`. Composer installe ces sources locales sans modifier directement vendor. Les autres plugins sont conservés aux références du verrou et leur chargement est testé.

## Vérifications supplémentaires

- Base MariaDB synthétique créée avec Laravel 5.7.29 et PHP 7.4, puis migrée avec Laravel 12 et PHP 8.5 : utilisateur, mot de passe, rôle, capteur, scénario et jetons Spotify conservés.
- Publication et réception réelles sur Mosquitto isolé, sans accès aux équipements ; topic et contenu vérifiés.
- `composer dump-autoload` avec scripts, découverte des paquets, `config:cache`, `route:cache` et `view:cache` réussis. Caches de test effacés ensuite.
- Syntaxe PHP vérifiée sur application, migrations, tests et plugins, y compris Netatmo.

Les premiers paliers ont été testés sous PHP 7.4 en conteneur ; les paliers 9 à 11 utilisent PHP 8.2.33 CLI local pour les tests sans appel externe. La validation finale utilise PHP 8.5.12 en conteneur sans réseau, ou sur un réseau Docker interne pour MariaDB et Mosquitto. Aucun service ni donnée de production n’a été utilisé.

## Reproduire les tests finaux

Depuis la racine du dépôt, avec Docker et Composer disponibles :

```bash
docker build -f tools/migration/Dockerfile.php85 -t larahome-migration:php85 .
MIGRATION_NETWORK=bridge tools/migration/php85 /tmp/composer.phar install --no-interaction --no-plugins
tools/migration/php85 vendor/bin/phpunit --display-deprecations --display-warnings
tools/migration/php85 /tmp/composer.phar validate --strict --no-check-publish --no-plugins
tools/migration/php85 /tmp/composer.phar check-platform-reqs --lock --no-plugins
MIGRATION_NETWORK=bridge tools/migration/php85 /tmp/composer.phar audit --locked
```

Le lanceur ne publie aucun port et utilise SQLite en mémoire. `COMPOSER_BINARY` permet de préciser le chemin d’un exécutable Composer au format PHP. Conserver `composer.lock` et le dossier `local-plugins/` lors du déploiement. Après une modification des plugins locaux, utiliser `composer reinstall` pour en recopier les sources dans vendor.

## Validation de préproduction restante

Les parcours réels avec équipements, OAuth Spotify, compte Netatmo, SMTP externe et interface navigateur restent à vérifier avec un environnement de préproduction. Les assets frontend Vue 2 et Mix 4 sont conservés ; leur compilation et un audit npm ne font pas partie des vérifications effectuées ici. La base synthétique ne remplace pas une répétition sur copie anonymisée de la vraie base.

Le PHP système et le PHP du serveur de production n’ont pas été modifiés. Le déploiement doit utiliser PHP 8.5.12 ou un correctif 8.5 ultérieur et ses extensions, puis redémarrer les processus persistants. Aucun push ni déploiement n’a été effectué.
