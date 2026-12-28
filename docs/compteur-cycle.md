# CompteurCycle

Le compteur suit les cycles, l’état de la porte et les erreurs. Il permet de régler les intervalles et de commander le cycle depuis les réglages du widget. Les commandes peuvent déclencher un mouvement physique. Vérifier que la zone est dégagée avant de les utiliser.

## Mise en service

1. Installer les dépendances depuis le verrou Composer de LaraHome et appliquer les migrations. Après une mise à jour sans scripts Composer, exécuter `php artisan package:discover` pour écarter l’ancien provider.
2. Exécuter `php artisan larahome:plugins:discover`, puis activer **CompteurCycle** dans **Plugins**. Redémarrer le récepteur MQTT.
3. Pour un équipement neuf, créer un capteur avec son nœud et son enfant puis ajouter un widget. Depuis la roue dentée, cliquer sur **Créer la configuration**. Cette opération locale n’envoie aucune trame et peut être répétée sans effacer les réglages. Les trames reçues avant la création de la configuration ne sont pas projetées dans le compteur.
4. Contrôler les durées, le nombre maximal d’erreurs et le commentaire avant de transmettre les réglages. Les durées sont envoyées telles quelles. Utiliser les unités prévues par le micrologiciel.

Une installation existante réutilise ses configurations, son historique d’erreurs et les identifiants d’état. Les anciennes URL `/widget/infos/{id}` et `/widget/commande/{id}` prennent un identifiant de configuration. La nouvelle URL `/widgets/cycles/{id}` prend un identifiant de widget. Dans les deux cas, l’accès exige les droits sur le tableau. En aperçu, les envois depuis les réglages sont bloqués. La simulation du dashboard ne modifie ni l’état de la porte ni le nombre de cycles.

## Intégration dans LaraHome

Le paquet Composer tiers `ugowarembourg/compteurcycle` conserve ses modèles et ses migrations. LaraHome exclut son provider de la découverte automatique. Le [provider de LaraHome](../app/Plugins/CompteurCycle/CycleServiceProvider.php) enregistre ces migrations, un listener et le plugin natif. Ne pas réactiver le provider d’origine, qui installerait des routes et un second listener. Aucune modification de `vendor` n’est nécessaire.

[CycleDevice](../app/Plugins/CompteurCycle/CycleDevice.php) expose le type `ugowarembourg/compteurcycle:counter`, le composant `cycles` et les valeurs `cycles` et `description`. Les configurations et les libellés des états sont chargés par lots. Les modèles historiques avec ou sans antislash initial restent reconnus.

| Direction | Types MySensors | Effet |
| --- | --- | --- |
| SET reçu | 24, 25, 27, 28 | Ouverture, fermeture, porte ouverte, porte fermée |
| SET reçu | 100 | Enregistrement d’une erreur et passage à l’état erreur |
| SET reçu | 203 | Nombre entier de cycles |
| Commande 2 envoyée | 208, 209, 210 | Actions `start`, `stop`, `restart` avec charge utile 1 |
| Commande 2 envoyée | 201, 199, 200 | Temps d’ouverture, intervalle, maximum d’erreurs |
| Commande 2 envoyée | 204 | Resynchronisation du total après remise à zéro |

Comme dans le protocole historique, si le nombre reçu est inférieur au total enregistré, le [listener](../app/Plugins/CompteurCycle/CycleListener.php) le traite comme un compteur matériel remis à zéro. Il additionne alors les deux valeurs et renvoie le total hors aperçu. Cette convention suppose des trames ordonnées. Un ancien relevé reçu en retard peut être interprété comme une remise à zéro.

Les [tests d’intégration](../tests/Feature/CounterPluginTest.php) utilisent SQLite et un client MQTT simulé. Exécuter `bash tools/migration/php85 vendor/bin/phpunit --filter=CounterPluginTest` dans l’environnement de test de LaraHome.
