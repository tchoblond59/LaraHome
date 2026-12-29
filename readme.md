# LaraHome

LaraHome est une application domotique auto-hébergée. Elle regroupe les équipements d’une maison sur des tableaux de bord personnalisables. La première intégration utilise MySensors et MQTT. Les plugins PHP fournissent les modèles et les commandes des équipements.

Le projet utilise Laravel 13, PHP 8.5, MariaDB, Vue 3, Inertia 3, TypeScript, Vite et Tailwind CSS 4. Toutes les pages web utilisent Vue et Inertia. Blade fournit le document HTML initial et le modèle d’e-mail d’alerte. L’interface ne dépend plus de jQuery, Bootstrap, Moment ou Laravel Mix.

![Tableau de démonstration avec éclairages, volets et scénarios](docs/images/tableau.png)

## Par où commencer ?

| Objectif | Guide |
| --- | --- |
| Lancer le projet ou restaurer une sauvegarde | [Installation locale et données](docs/installation.md) |
| Préparer un serveur, déployer et revenir en arrière | [Ansible et Ansistrano](docs/deploiement.md) |
| Déplacer, agrandir et personnaliser les cartes | [Utiliser les tableaux](docs/tableaux.md) |
| Comprendre les plugins ou en ajouter un | [Architecture et exemple PHP](docs/plugins.md) |
| Développer un widget Vue et tester ses actions | [Frontend et API du dashboard](docs/frontend.md) |
| Synchroniser les widgets entre onglets | [Reverb et Echo](docs/temps-reel.md) |
| Comprendre le trajet des messages et les limites de l’aperçu | [MySensors, MQTT et scénarios](docs/domotique.md) |

## Relancer une installation locale existante

**Mise à jour d’une installation existante** — sauvegarder la base puis suivre le [guide des plugins](docs/plugins.md#migrer-une-base-existante) et les [étapes d’installation](docs/installation.md#4-mettre-à-jour-et-démarrer).

Depuis la racine du dépôt, avec le fichier `.env`, les dépendances et la base locale déjà en place, utiliser les commandes suivantes.

```bash
docker compose -f compose.preview.yaml up -d --wait
docker compose -f compose.preview.yaml exec -T app php artisan migrate:status
npm run build
```

Ouvrir [LaraHome sur localhost](http://127.0.0.1:8000). Si des migrations sont en attente, vérifier le nom de la base et la sauvegarde, puis suivre le [guide d’installation](docs/installation.md). Une base restaurée conserve ses comptes et les propriétaires des tableaux.

Pour arrêter l’aperçu tout en gardant les données, lancer `docker compose -f compose.preview.yaml stop`. Le volume MariaDB est persistant. **La commande `down -v` supprime ce volume.**

## Fonctionnalités

- **Tableaux par utilisateur.** Créer un tableau, associer plusieurs widgets à un même équipement, filtrer par type, ajouter des scénarios et les lancer.
- **Éditeur.** Réordonner par glisser-déposer, modifier largeur et hauteur, choisir une icône et une couleur. La disposition est enregistrée en base et s’adapte aux écrans étroits.
- **Éclairages et relais.** Piloter un interrupteur, régler la luminosité et choisir un mode manuel, automatique ou horaire selon le plugin.
- **Volets.** Ouvrir, fermer, arrêter ou définir un pourcentage de fermeture.
- **Mesures.** Consulter les températures, les informations de présence, la consommation mensuelle et les compteurs de cycles.
- **Administration.** Le menu Plus ouvre les commandes, les messages MySensors, Spotify et le profil. Les administrateurs gèrent aussi les comptes, les rôles, les permissions et les plugins.
- **Comptes utilisateurs.** Un interrupteur permet de suspendre et rétablir les accès. La suppression définitive demande de confirmer l’adresse et affiche les données concernées. Voir le [guide des comptes](docs/comptes.md).
- **Automatisation.** Associer des commandes à des scénarios. Le planificateur Laravel peut exécuter les commandes et scénarios disposant d’une expression cron.

### Ce que fait l’aperçu local

Le fichier [compose.preview.yaml](compose.preview.yaml) active la simulation des commandes du nouveau dashboard. Les gestes sur les équipements modifient l’affichage du navigateur. Les changements de présentation, l’ajout et le retrait de widgets sont de véritables écritures dans la base locale.

L’application et MariaDB sont sur un réseau Docker interne. Nginx publie uniquement le port local 8000. Reverb partage ce réseau interne. Aucun broker, worker ou planificateur ne démarre avec cet aperçu. Les données affichées viennent de la copie locale. Le bouton **Réinitialiser** relit ces valeurs.

**Hors aperçu, une action peut piloter un équipement physique.** La simulation du dashboard ne couvre pas toutes les anciennes routes. Garder les essais isolés et ne pas connecter la copie locale aux services de production.

## Architecture

```mermaid
flowchart LR
    UI[Vue et Inertia] -->|Lecture et édition| D[DashboardController]
    D --> W[WidgetData]
    W --> R[DeviceRegistry]
    R --> P[PluginManager]
    W --> DB[(MariaDB)]
    UI -->|Commande| A[DashboardActionController]
    A -->|Aperçu| S[Simulation locale]
    A -->|Mode connecté| L[Plugin PHP]
    L --> M[MQTT]
    M -->|mysensors-out| B[Artisan mqtt:listen]
    B --> H[messages]
    H -->|SET et batterie| T[sensor_states]
    W --> T
    B --> E[MSMessageEvent]
    E --> P
    B --> V[Reverb]
    V -->|Canal privé via Laravel Echo| UI
```

En mode connecté, un seul service `larahome-mqtt` reçoit les mesures. Il remplace M2L et son API HTTP. Reverb assure le temps réel avec le client Laravel Echo dans Vue. Voir le [guide MQTT](docs/domotique.md) et le [déploiement](docs/deploiement.md).

LaraLight propose une carte de commande et une carte de [diagnostic UltiLight V2 et V2.1](docs/domotique.md#diagnostic-ultilight) avec historique des erreurs I²C, suivi des incidents et comparaison des niveaux demandés et acquittés sur le firmware 2.1.

La page Messages affiche les [descriptions des trames MySensors](docs/domotique.md#interpréter-une-trame) dans l’historique et en direct. Les valeurs brutes et les interprétations concurrentes restent consultables.

Les sept plugins sont des paquets Composer indépendants en version 2.x qui embarquent leurs widgets Vue et leurs pages Inertia. Ils utilisent [larahome/contracts 0.4.0](https://github.com/tchoblond59/LaraHome-Contracts/tree/v0.4.0). Le [guide des plugins](docs/plugins.md) détaille les dépôts, les identifiants stables, la migration et les contrats. [SSRelay](https://github.com/tchoblond59/SSRelay) sert d’exemple pour les commandes et [CompteurCycle](docs/compteur-cycle.md) pour le suivi des cycles.

Les composants se déclarent dans chaque paquet via `extra.larahome.frontend`. Le [SDK Vue](docs/plugins.md#sdk-vue) expose les états, les actions et les mises en page. Installer les paquets avec Composer avant de lancer Vite.

Les [abonnements MQTT des plugins](docs/plugins.md#abonnements-mqtt) permettent de relier des sources externes. LaraLight 2.1 associe plusieurs détecteurs de mouvement et de présence à un même variateur.

## Vérifier une modification

```bash
npm run build
bash tools/migration/php85 vendor/bin/phpunit --do-not-record-test-run-history
npx playwright install chromium --only-shell
npm run test:browser
```

Le lanceur PHP utilise SQLite en mémoire. La compilation inclut la vérification TypeScript. Le test Chromium de l’accueil et de l’éditeur de widgets utilise des données fictives. Les procédures de vérification du dashboard et des plugins sont documentées dans les guides.

## Repères dans le dépôt

| Emplacement | Rôle |
| --- | --- |
| [app/Dashboards](app/Dashboards) | Projection des états et sauvegarde des dispositions |
| [app/Plugins](app/Plugins) et [app/Devices](app/Devices) | Registre et compatibilité des modèles existants |
| [config/plugins.php](config/plugins.php) | Providers supplémentaires et mode aperçu |
| [composer.json](composer.json) | Dépôts et versions des plugins |
| [resources/js/Pages](resources/js/Pages) | Pages Inertia |
| [resources/js/Components](resources/js/Components) | Grille, cartes et navigation |
| [routes/web.php](routes/web.php) | Routes web et commandes du dashboard |
| [tests/Feature](tests/Feature) | Tests Laravel des parcours et autorisations |
| [docs/migration](docs/migration) | Historique des migrations précédentes, notamment Laravel 12 |

## Licence

Le dépôt contient le texte de la [GPL v3](LICENSE). Le manifeste Composer historique indique MIT. Cette divergence reste à clarifier avant redistribution. Les packages embarqués ont leurs propres licences.
