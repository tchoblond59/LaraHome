# CompteurCycle

Le compteur suit les cycles, l’état de la porte et les erreurs. Il permet de régler les intervalles et de commander le cycle depuis les réglages du widget. Les commandes peuvent déclencher un mouvement physique. Vérifier que la zone est dégagée avant de les utiliser.

## Mise en service

1. Installer les dépendances depuis le verrou Composer de LaraHome et appliquer les migrations. Après une mise à jour sans scripts Composer, exécuter `php artisan package:discover` pour écarter l’ancien provider.
2. Exécuter `php artisan larahome:plugins:discover`, puis activer **CompteurCycle** dans **Plugins**. Redémarrer le récepteur MQTT.
3. Pour un équipement neuf, créer un capteur avec son nœud et son enfant puis ajouter un widget. Depuis la roue dentée, cliquer sur **Créer la configuration**. Cette opération locale n’envoie aucune trame et peut être répétée sans effacer les réglages. Les trames reçues avant la création de la configuration ne sont pas projetées dans le compteur.
4. Contrôler les durées, le nombre maximal d’erreurs et le commentaire avant de transmettre les réglages. Les durées sont envoyées telles quelles. Utiliser les unités prévues par le micrologiciel.

Une installation existante réutilise ses configurations, son historique d’erreurs et les identifiants d’état. Les anciennes URL `/widget/infos/{id}` et `/widget/commande/{id}` prennent un identifiant de configuration. La nouvelle URL `/widgets/cycles/{id}` prend un identifiant de widget. Dans les deux cas, l’accès exige les droits sur le tableau. En aperçu, les envois depuis les réglages sont bloqués. La simulation du dashboard ne modifie ni l’état de la porte ni le nombre de cycles.

## Intégration dans LaraHome

Le paquet `tchoblond59/compteurcycle` utilise `larahome/contracts ^0.2`. Le type `tchoblond59/compteurcycle:counter` fournit le composant `cycles`. La migration du cœur convertit les anciens identifiants. Le paquet conserve les tables existantes lors du retour arrière.

| Direction | Types MySensors | Effet |
| --- | --- | --- |
| SET reçu | 24, 25, 27, 28 | Ouverture, fermeture, porte ouverte, porte fermée |
| SET reçu | 100 | Enregistrement d’une erreur et passage à l’état erreur |
| SET reçu | 203 | Nombre entier de cycles |
| Commande 2 envoyée | 208, 209, 210 | Actions `start`, `stop`, `restart` avec charge utile 1 |
| Commande 2 envoyée | 201, 199, 200 | Temps d’ouverture, intervalle, maximum d’erreurs |
| Commande 2 envoyée | 204 | Resynchronisation du total après remise à zéro |

Comme dans le protocole historique, si le nombre reçu est inférieur au total enregistré, le [listener](https://github.com/tchoblond59/LaraHome-CompteurCycle/blob/master/src/CycleListener.php) le traite comme un compteur matériel remis à zéro. Il additionne alors les deux valeurs et renvoie le total hors aperçu. Cette convention suppose des trames ordonnées. Un ancien relevé reçu en retard peut être interprété comme une remise à zéro.
