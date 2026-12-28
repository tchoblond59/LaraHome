# Installation et maintenance locales

[Retour au README](../readme.md) · [Guide des tableaux](tableaux.md)

## 1. Choisir le bon parcours

- **L’aperçu existait déjà.** Conserver son `.env` et son volume. Reprendre à la section 4 pour une mise à jour. Ne pas réimporter la sauvegarde à chaque démarrage.
- **Nouveau poste.** Préparer le projet puis choisir une base vierge ou une restauration. Les deux parcours sont exclusifs.
- **Serveur connecté.** Le fichier Compose de ce dépôt est réservé au développement. Il utilise Artisan Serve et un réseau isolé. Ne pas l’exposer à Internet.

Les exemples utilisent Bash sous Linux, Docker avec Compose v2 ou ultérieur, Node 24, npm, OpenSSL, gzip et Composer 2 au format PHAR dans le PATH. Le lanceur PHP monte le fichier retourné par `command -v composer`. Si le binaire est un script système, définir `COMPOSER_BINARY` vers un PHAR autonome. L’hôte peut garder sa version de PHP. Le conteneur utilise PHP 8.5.12 avec les extensions du [Dockerfile](../tools/migration/Dockerfile.php85).

## 2. Préparer un nouveau poste

Toutes les commandes partent de la racine du dépôt. Le projet utilise le fichier `compose.preview.yaml`. Pour éviter les répétitions dans ce guide, définir cette fonction dans le terminal courant.

```bash
lh_preview() { docker compose -f compose.preview.yaml "$@"; }
docker build -t larahome-migration:php85 -f tools/migration/Dockerfile.php85 .
```

Créer le fichier suivant uniquement s’il n’existe pas. Le script génère des secrets locaux distincts. Les variables déjà exportées dans le terminal peuvent prendre le dessus dans Compose. Éviter les sessions contenant des variables de production.

```bash
if [ ! -e .env ]; then
  (
    umask 077
    cat > .env <<EOF
APP_NAME=LaraHome
APP_ENV=local
APP_DEBUG=false
APP_KEY=base64:$(openssl rand -base64 32)
REVERB_APP_ID=larahome
REVERB_APP_KEY=$(openssl rand -hex 16)
REVERB_APP_SECRET=$(openssl rand -hex 32)
APP_URL=http://127.0.0.1:8000
LOCAL_UID=$(id -u)
LOCAL_GID=$(id -g)
DB_CONNECTION=mysql
DB_HOST=db
DB_PORT=3306
DB_DATABASE=larahome_preview
DB_USERNAME=larahome
DB_PASSWORD=$(openssl rand -hex 24)
LARAHOME_PREVIEW=true
CACHE_DRIVER=file
SESSION_DRIVER=file
BROADCAST_DRIVER="null"
QUEUE_DRIVER=sync
MAIL_MAILER=log
MQTT_IP=127.0.0.1
MQTT_PORT=1
EOF
  )
fi
```

Conserver la clé une fois l’environnement créé. Une clé locale neuve ne déchiffre pas les champs chiffrés avec une autre clé. Les empreintes de mots de passe Laravel restent utilisables. Ne jamais commiter le fichier, les sauvegardes ou les jetons.

```bash
MIGRATION_NETWORK=bridge bash tools/migration/php85 /tmp/composer.phar install --no-interaction
npm ci
npm run build
lh_preview up -d --wait db
```

Le réseau temporaire `bridge` sert au téléchargement des dépendances du conteneur de construction. Le serveur Laravel exécuté par Compose reste isolé.

## 3. Préparer les données

### Option A — base vierge

```bash
lh_preview run --rm app php artisan migrate
lh_preview run --rm app php artisan larahome:install
```

La commande historique [larahome:install](../app/Console/Commands/LarahomeCommand.php) crée un administrateur uniquement en l’absence d’utilisateurs. Elle affiche un mot de passe prédéfini. Réserver cette procédure au poste isolé et remplacer ce mot de passe avant tout partage. La commande ne peuple pas les équipements, le catalogue des plugins ou les tableaux. Pour retrouver une installation existante, choisir l’option B.

### Option B — restauration d’une copie SQL

Utiliser une archive fiable, conservée hors du dépôt. Le fichier doit contenir les tables de l’application sans instruction `USE` ou `CREATE DATABASE` redirigeant l’import. Contrôler son empreinte si elle est fournie. Le volume cible doit être **vide**. MariaDB ne réapplique pas les identifiants de création sur un volume déjà initialisé.

```bash
export LH_DUMP="/chemin/vers/sauvegarde.sql.gz"
(
  set -euo pipefail
  gzip -t "$LH_DUMP"
  lh_sql() {
    docker compose -f compose.preview.yaml exec -T db sh -c \
      'test "$MARIADB_DATABASE" = larahome_preview && MYSQL_PWD="$MARIADB_PASSWORD" exec mariadb --binary-mode -N -u"$MARIADB_USER" "$MARIADB_DATABASE"'
  }
  tables=$(printf 'SHOW TABLES;\n' | lh_sql)
  if [ -n "$tables" ]; then
    echo "Base déjà utilisée, import interrompu." >&2
    exit 1
  fi
  gzip -dc "$LH_DUMP" | lh_sql
  printf 'SELECT COUNT(*) FROM dashboards; SELECT COUNT(*) FROM widgets; SELECT COUNT(*) FROM sensors;\n' | lh_sql
)
```

Après une erreur d’import, diagnostiquer la cause et repartir sur un volume neuf. Ne pas relancer l’import par-dessus des tables partielles. Les dumps contenant des procédures avec des droits spécifiques peuvent nécessiter une adaptation par l’administrateur.

Après migration ou restauration, vérifier le privilège `TRIGGER` et la présence de `messages_after_insert_state` et `messages_after_insert_battery` avec `SHOW TRIGGERS LIKE "messages";`. Contrôler aussi les droits du compte défini par `DEFINER`.

## 4. Mettre à jour et démarrer

Les plugins sont installés avec le verrou Composer. Vérifier la sauvegarde et lire la [procédure de migration et de retour arrière](plugins.md#migrer-une-base-existante) avant de changer de version.

```bash
MIGRATION_NETWORK=bridge bash tools/migration/php85 /tmp/composer.phar install --no-interaction
bash tools/migration/php85 artisan view:clear
npm ci
npm run build
```

Déployer dans un répertoire propre pour éviter de conserver les anciens bundles Mix et les ressources des plugins publiées sous `public/js` et `public/css`. Conserver les fichiers utilisateur. La migration des pages ne nécessite aucune réinitialisation de la base.

Après une modification des dépendances, refaire `composer install` avec le lanceur ci-dessus puis `npm ci` et `npm run build` pour inclure les composants des plugins. Après une modification Vue ou CSS, relancer `npm run build`. Pour une base existante, vérifier la sauvegarde et les migrations avant application.

```bash
lh_preview up -d --wait db
lh_preview run --rm app php artisan migrate:status
lh_preview run --rm app php artisan migrate
lh_preview run --rm app php artisan larahome:plugins:discover
lh_preview up -d --wait
lh_preview exec -T app php artisan larahome:plugins:list
lh_preview ps
```

Ouvrir [http://127.0.0.1:8000](http://127.0.0.1:8000). Les quatre services sont `reverb` ([WebSocket](temps-reel.md)), `web` (Nginx), `app` (PHP Artisan Serve) et `db` (MariaDB 10.11). Le seul port publié est celui de Nginx en boucle locale. Le service `app` impose `LARAHOME_PREVIEW=true`. La disposition des tableaux est stockée dans les lignes de `widgets`. La migration de décembre 2026 garde l’ordre historique par identifiant tant que l’utilisateur n’a pas enregistré une disposition.

## Diagnostic

| Symptôme | Vérification |
| --- | --- |
| Page inaccessible | `lh_preview ps` puis `lh_preview logs --tail=40 web app`. Vérifier la disponibilité du port 8000. |
| Manifeste Vite absent | Lancer `npm ci` puis `npm run build`. Un ancien `public/hot` peut aussi pointer vers un serveur arrêté. |
| Erreur SQL sur position, width, height, icon ou color | Contrôler `php artisan migrate:status` dans le service app, puis appliquer les migrations locales. |
| Impossible de joindre db | Le nom db est interne à Compose. Utiliser `lh_preview exec -T app php artisan …` plutôt que le PHP système. |
| Un seul tableau visible | Vérifier le propriétaire dans `dashboards.user_id`. L’accueil liste les tableaux du compte courant. |
| Widget indisponible | Comparer `sensors.device_type` au registre et vérifier le manifeste Vite avec `node tools/check-plugin-build.mjs`. |
| Droits sur storage ou bootstrap/cache | Vérifier les UID et GID de Compose et les droits des dossiers de travail. Ne pas donner les droits d’écriture à tout le monde. |
| Lecture lente de l’historique | Vérifier les migrations et les index de `messages` sur `(created_at, id)` et `(node_address, sensor_address, created_at)`. La page affiche 50 messages sans compter tout l’historique. Prévoir du temps et de l’espace disque pour la création initiale des index. |

Arrêter avec `lh_preview stop`. Redémarrer avec `lh_preview up -d --wait`. L’arrêt conserve le volume. Ne jamais exécuter `migrate:fresh` sur une base à conserver.
