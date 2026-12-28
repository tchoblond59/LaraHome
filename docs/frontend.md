# Frontend Vue et API des tableaux

[README](../readme.md) · [Guide utilisateur](tableaux.md) · [Plugins](plugins.md)

## De la route au composant

1. [routes/web.php](../routes/web.php) déclare les routes Laravel. Le middleware Inertia est dans le groupe web de [Kernel.php](../app/Http/Kernel.php).
2. [HomeController](../app/Http/Controllers/HomeController.php) sélectionne les tableaux du compte courant. [DashboardController](../app/Http/Controllers/DashboardController.php) charge un tableau après vérification par [DashboardPolicy](../app/Policies/DashboardPolicy.php).
3. [WidgetData](../app/Dashboards/WidgetData.php) transforme les équipements en valeurs simples. Le serveur ne sérialise pas les modèles de configuration complets.
4. La vue racine [app.blade.php](../resources/views/app.blade.php) charge [main.ts](../resources/js/main.ts). Vite résout les pages de `resources/js/Pages` avec `import.meta.glob`. Les pages qualifiées par paquet passent par le [registre Vue](../resources/js/plugins.ts).
5. [Dashboard.vue](../resources/js/Pages/Dashboard.vue) gère les filtres, les formulaires et les commandes. [WidgetGrid.vue](../resources/js/Components/WidgetGrid.vue) organise les cartes. [DeviceCard.vue](../resources/js/Components/DeviceCard.vue) fournit le contexte du [SDK](plugins.md#sdk-vue) et charge le composant du paquet dans le cadre partagé.

L’accueil et les tableaux utilisent Vue 3, Inertia 3 et TypeScript. Le CSS de [resources/css/app.css](../resources/css/app.css) charge Tailwind 4 et déclare les dossiers de composants à analyser. Vite compile l’ensemble de l’interface. Les formulaires utilisent le composant Form d’Inertia et les erreurs Laravel. Les recherches Spotify renvoient du JSON. Aucun fragment HTML distant n’est injecté.

## Pages et navigation

[Workspace.vue](../resources/js/Components/Workspace.vue) regroupe l’en-tête, les messages de session et les erreurs. [HandleInertiaRequests](../app/Http/Middleware/HandleInertiaRequests.php) fournit le compte, le mode aperçu et le jeton CSRF. Les contrôleurs restent responsables des droits.

| Page Vue | Fonctions |
| --- | --- |
| Auth | Connexion, récupération du mot de passe, inscription administrée |
| Management | Utilisateurs, rôles, permissions, capteurs, renommage des widgets |
| Automation | Commandes, scénarios, étapes ordonnées, raccourcis et cron |
| Messages | Historique paginé, filtres par capteur, commande, type et période |
| Plugins | Détection locale, activation et export |
| fournisseur/paquet::Settings | Réglages des sept familles de capteurs et historiques disponibles |
| Spotify | Autorisation, choix d’appareil, recherche et création de commandes |
| Error | Erreurs HTTP 403 et 404 |

Chaque paquet déclare ses routes et son contrôleur de réglages. Le dashboard reçoit une URL générée à partir de la route nommée du plugin et de l’identifiant du widget. Les anciennes URL de SSTemp et CompteurCycle acceptent encore respectivement un identifiant de capteur ou de configuration. Les permissions restent contrôlées côté serveur. Les formulaires de gestion peuvent modifier la base locale.

## Routes HTTP

Les routes suivantes utilisent une session Laravel et les écritures sont protégées par CSRF. Les actions JSON attendent aussi `Accept: application/json`. Les formulaires Inertia suivent les redirections Laravel.

| Méthode et chemin | Charge utile ou résultat |
| --- | --- |
| `GET /` | Page Home et totaux du compte |
| `POST /dashboard/create` | `name`, puis retour à l’accueil |
| `GET /dashboard/show/{id}` | Page Dashboard, cartes, scènes et choix des formulaires |
| `POST /dashboard/addwidget/{id}` | `sensor` et `name` |
| `POST /dashboard/deletewidget/{id}` | `widget` est l’ID de la carte |
| `POST /dashboard/addScenario/{id}` | `scenario` est l’ID du scénario |
| `POST /dashboard/deleteScenario/{id}` | `scenario` est l’ID de l’association dans scenario_widgets |
| `PUT /dashboard/{id}/layout` | Liste complète et ordonnée des cartes du tableau |
| `POST /dashboard/{id}/widget/{widget}/action` | Action JSON et paramètres autorisés |
| `POST /dashboard/{id}/scenario/{scene}/play` | `scene` est l’ID de l’association au tableau |

Le propriétaire et les administrateurs passent la politique actuelle. Une carte ou une association chargée par le contrôleur doit appartenir au tableau demandé. L’accès au tableau ne doit jamais être déduit du seul ID d’un widget transmis par le client.

## Persistance de la grille

Une disposition de deux cartes peut être envoyée sous cette forme.

```json
{
  "widgets": [
    { "id": 18, "width": 2, "height": 1, "icon": "sun", "color": "#e3a008" },
    { "id": 12, "width": 1, "height": 2, "icon": null, "color": null }
  ]
}
```

- `position` est calculée côté serveur à partir de l’index dans le tableau, à partir de zéro. Une carte sans position vient après celles déjà classées, par ordre d’ID.
- `width` accepte les entiers de 1 à 4 et `height` de 1 à 3. La grille place les cartes dans l’ordre du DOM et limite leur largeur au nombre de colonnes disponibles. Elle ne stocke pas de coordonnées en pixels.
- `icon` est une clé autorisée ou `null`. `color` est une chaîne hexadécimale à six chiffres précédée de `#` ou `null`.
- Le serveur refuse les doublons, les champs inconnus, les identifiants étrangers au tableau et les listes incomplètes. [WidgetLayout](../app/Dashboards/WidgetLayout.php) verrouille les lignes dans une transaction. Si la composition change entre le chargement et l’envoi, recharger le tableau. Pour deux modifications concurrentes sur une liste identique, la dernière sauvegarde prévaut.
- Pour ajouter une icône, mettre à jour `WidgetLayout::ICONS` et le dictionnaire `icons` de [dashboard.ts](../resources/js/dashboard.ts). Importer explicitement le composant Lucide et donner un nom accessible en français.

Les préférences sont ajoutées par la [migration de présentation](../database/migrations/2026_12_28_112851_add_layout_to_widgets_table.php). Son retour arrière supprime ces cinq colonnes et leurs valeurs. Une sauvegarde de la base doit précéder toute opération destructive.

## États et actions

Exemple de carte à la sortie du serveur, avant éventuelle simulation.

```json
{
  "id": 18, "name": "Bureau", "sensorId": 7, "kind": "light",
  "plugin": "tchoblond59/laralight", "component": "dimmer", "stateKey": "level",
  "state": { "level": 40, "mode": "manual" }, "value": 40, "settings": "/LaraLight/widget/18",
  "width": 2, "height": 1, "icon": "sun", "color": "#e3a008"
}
```

Les champs `description` et `settings` dépendent du type. Une valeur inconnue peut être nulle. Les commandes vont au [DashboardActionController](../app/Http/Controllers/DashboardActionController.php).

| Type | Valeurs acceptées dans `action` | Paramètres |
| --- | --- | --- |
| light | `level` | `value` de 0 à 100 |
| light | `mode` | `mode` parmi `manual`, `auto` et `time` |
| shutter | `open`, `close`, `stop` | Aucun |
| shutter | `position` | `value` de 0 à 100, en pourcentage de fermeture |
| relay | `on`, `off` | Aucun |

CompteurCycle expose ses commandes dans la page de réglages. Les commandes de l’aperçu renvoient `simulated` et les commandes connectées `sent`. Le client garde les valeurs simulées par ID de capteur pour actualiser plusieurs représentations du même appareil. La simulation ne survit pas à un rechargement complet. [Echo](temps-reel.md) reçoit les changements du tableau sur un canal privé. En mode connecté, il relit les widgets après une commande et propose une actualisation manuelle.

## Compilation et vérification

```bash
MIGRATION_NETWORK=bridge bash tools/migration/php85 /tmp/composer.phar install --no-interaction
npm ci
npm run build
node tools/check-plugin-build.mjs
npx playwright install chromium --only-shell
npm run test:browser
bash tools/migration/php85 vendor/bin/phpunit --do-not-record-test-run-history
```

`npm run build` exécute `vue-tsc --noEmit` avant Vite. `npm run dev` sert au développement avec Vite lorsque le navigateur peut joindre le serveur de développement. Pour l’aperçu Docker standard, utiliser les fichiers compilés et vérifier que `public/hot` ne pointe pas vers un serveur arrêté.

Le test Chromium de l’accueil et de l’éditeur de widgets utilise des réponses fictives. [WidgetLayoutTest](../tests/Feature/WidgetLayoutTest.php) couvre l’ordre, les dimensions, le style, les droits et la validation. [DeviceRegistryTest](../tests/Feature/DeviceRegistryTest.php) couvre la résolution, les actions simulées et la composition des tableaux.

Pour une vérification manuelle, choisir un tableau de test, déplacer la première carte, régler sa taille à 2 × 2, choisir Soleil et Indigo, appliquer puis enregistrer. Recharger et contrôler les cinq propriétés. Passer en largeur mobile, modifier l’ordre au clavier et annuler. Vérifier que la présentation enregistrée reste intacte.
