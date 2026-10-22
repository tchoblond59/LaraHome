# Résultats de migration

Les tests tournent dans des conteneurs sans réseau, avec une base SQLite en mémoire et une clé réservée aux tests. Aucun équipement ni service de production n’est contacté.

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
