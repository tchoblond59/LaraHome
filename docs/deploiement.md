# Déployer LaraHome avec Ansible et Ansistrano

[README](../readme.md) · [Aperçu local](installation.md) · [Reverb](temps-reel.md)

Le lanceur [bin/deploy](../bin/deploy) construit une archive depuis un commit Git. Un push seul ne déclenche aucun déploiement. Ce playbook met à niveau une installation existante avec une version active, un vhost Nginx et un fichier d’environnement. Pour démarrer une nouvelle instance, consulter le [guide d’installation](installation.md).

## Avant la première bascule

Adapter le préfixe PHP dans [ansible/vars.yml](../ansible/vars.yml) à l’installation du serveur. Le playbook exige les binaires CLI et FPM de la même version, au moins 8.5.12 et strictement inférieure à 8.6. Il ne compile pas PHP et ne remplace ni le PHP par défaut ni les pools des autres sites.

Si PHP est compilé depuis les sources, prévoir une procédure de mise à jour des correctifs. Pour changer de version, installer le nouveau préfixe séparément, adapter `php_prefix` dans [vars.yml](../ansible/vars.yml) et relancer `bin/deploy check`. Le playbook gère le service dédié `larahome-fpm`.

- Adapter `php_prefix` à l’installation dédiée. Vérifier PDO MySQL, mbstring, curl, XML, DOM, intl, OpenSSL, fileinfo, bcmath, zip et pcntl en CLI. Le serveur doit aussi fournir Nginx avec TLS valide, systemd, cron, Python 3, runuser, curl, gzip, tar et mysqldump. Le compte SQL doit pouvoir sauvegarder la base, les routines, les événements et les déclencheurs, puis appliquer les migrations. La reprise de [sensor_states](domotique.md#état-courant-et-historique) demande le droit SQL `TRIGGER` sur `messages`. Vérifier les restrictions liées au journal binaire MySQL et prévoir le temps de lecture de l’historique lors de la création des états et de la reprise des batteries. Appliquer les migrations avant de redémarrer les plugins. Contrôler les deux déclencheurs de `messages` après restauration.
- Conserver le compte système `larahome`, le groupe Nginx `www-data`, le lien `current` vers une version dans `releases`, et les répertoires `shared/storage` et `shared/public/uploads`. Vérifier l’espace disponible pour une nouvelle version, une sauvegarde et les anciennes versions.
- Contrôler le fichier **current/.env** de la version active. Le fichier partagé peut différer du fichier actif. Les paramètres de base, la clé Laravel, les identifiants MQTT et les deux préfixes de sujets doivent être valides. Garder une copie protégée des données, des uploads et de la configuration hors du serveur, puis tester la restauration. Le déploiement ne sauvegarde pas les fichiers partagés.
- Vérifier le pont MySensors/MQTT, les processus PM2 et les autres producteurs de messages avant la fenêtre de maintenance. Le playbook gère le site, son cron, PHP-FPM, Reverb et le récepteur MQTT. Mosquitto reste indépendant. Les exemples utilisent `QUEUE_DRIVER=sync`. Prévoir un worker séparé si ce choix change.

## Préparer le poste de déploiement

L’inventaire réel reste sur le poste de déploiement. Si vous utilisiez une version qui suivait ce fichier dans Git, sauvegardez-le hors du dépôt avant la mise à jour. Reportez ensuite vos paramètres dans le nouvel inventaire local. Le groupe `production` doit viser le serveur choisi. Le nom SSH `ansible_host` peut différer du domaine HTTPS `site_domain`. Ce dernier détermine aussi le répertoire du site et le nom du vhost.

Utiliser Node 24, npm, Git, Docker, Composer 2 au format PHAR, SSH avec empreinte connue et Ansible. Vérifier la compatibilité entre Ansible et la version de Python de la cible. La connexion SSH de l’exemple utilise root pour gérer les services. Les commandes Laravel et la lecture des secrets applicatifs sont exécutées avec le compte du site.

```bash
cp -n ansible/inventory.example.ini ansible/inventory.ini
# Renseigner ansible_host, ansible_user et site_domain dans le fichier local ignoré par Git.
# Vérifier les chemins, le compte du site et les ports dans ansible/vars.yml.
docker build -t larahome-migration:php85 -f tools/migration/Dockerfile.php85 .
ansible-galaxy role install -r ansible/requirements.yml -p ansible/.roles
python3 ansible/test_environment.py
bin/deploy check
bin/deploy build master
```

Sans argument, le lanceur effectue uniquement le contrôle préalable. La commande `build` teste une archive temporaire autonome à partir de la révision indiquée. Elle exécute npm ci, le contrôle TypeScript et Vite, puis Composer sans dépendances de développement dans le conteneur PHP 8.5. Elle affiche la somme SHA-256 et supprime le répertoire temporaire. Aucun fichier .env local ni répertoire de stockage local n’est envoyé. Les dépendances sont construites sur le poste, sans accès GitHub nécessaire depuis le serveur.

## Mise en production

Choisir un commit testé et planifier une courte interruption. Le dépôt de travail doit contenir la version des playbooks correspondant au code livré. Vérifier les migrations et leur compatibilité avec l’ancienne application. La commande suivante modifie la production et peut réactiver les commandes physiques planifiées.

```bash
bin/deploy deploy master
```

1. Le lanceur contrôle le serveur, construit l’archive et passe le SHA à Ansistrano 4.4.0. Un verrou exclut les déploiements simultanés. La nouvelle version reçoit les liens de stockage et d’uploads.
2. Le fichier privé `.env` de la version est dérivé sur le serveur du fichier actif, avec des droits 0600. Il conserve APP_KEY, reprend MQTT_USER comme MQTT_USERNAME si nécessaire et crée les clés Reverb manquantes. La production désactive l’aperçu et le débogage.
3. Avant les migrations, le playbook sauvegarde la cible de current, le fichier d’environnement, les configurations et un dump MySQL compressé sous `/var/backups/larahome/<version>/`. Ces données sont sensibles et non chiffrées. Le flux gzip doit être valide et contenir des tables. Le dump précède la suspension du cron et le passage en maintenance HTTP 503. Des écritures peuvent donc le suivre.
4. Laravel applique les migrations, puis Ansistrano bascule current. Les services `larahome-fpm` et `larahome-reverb` sont dédiés au site. Le vhost existant conserve ses directives Certbot. Le proxy WebSocket passe de `/socket.io` à `/app/` sur 127.0.0.1:8087. Le bloc Nginx historique sur le port 6001 est retiré.
5. Le contrôle HTTPS local vérifie la page de connexion et la négociation WebSocket avec le certificat du domaine. Le cron `/etc/cron.d/larahome` reprend avec le chemin explicite de PHP 8.5. Contrôler ensuite les tableaux et la réception des mesures sans envoyer de commande physique.

## Réception MQTT et sortie de PM2

Avant la maintenance, la nouvelle version lance `mqtt:listen --probe`. Un site silencieux pendant deux minutes bloque le déploiement. Vérifier le trafic et les permissions du courtier. La sonde ne déclenche aucun plugin. Le service `larahome-mqtt` redémarre avec la version active. Le déploiement attend la première trame traitée par cette instance. Une interruption en QoS 0 peut entraîner une perte de mesures.

Lors de la première transition depuis la version sans `MqttListen.php`, le compte PM2 de LaraHome doit contenir exactement `M2L` et `echo` en ligne. Ansible conserve leur définition active dans `legacy.json` sous la sauvegarde protégée. Il arrête M2L avant de démarrer le récepteur. Après validation de la réception et de Reverb, il supprime les deux entrées PM2, vide les deux fichiers de reprise du compte dédié et désactive `pm2-larahome`. Les anciens clients Socket.IO doivent migrer vers les canaux privés Reverb. Les exécutables et l’ancienne release restent disponibles pour le rollback. Une restauration de cette transition relance les deux processus après arrêt du nouveau récepteur.

```bash
systemctl is-active larahome-mqtt larahome-reverb
journalctl -u larahome-mqtt -n 30 --no-pager
ss -ltn 'sport = :6001'
```

La ligne `First live frame processed` confirme la première mesure traitée. Le port 6001 doit être libre. En cas d’erreur répétée, vérifier le courtier, les préfixes, MySQL et les listeners des plugins. Ne pas lancer un deuxième récepteur en parallèle.

## Première conversion des capteurs

Lors du passage aux plugins 1.1, le playbook suspend le récepteur Laravel avant la conversion des types. Prévoir une interruption des messages MQTT pendant cette opération. La bascule redémarre le récepteur avec les nouveaux paquets.

Le retour à une version qui utilise encore `SensorFactory` est bloqué si le schéma a changé. En cas d’échec, conserver le site en maintenance, identifier la release qui contient la migration dans le dossier `releases` et suivre la [procédure de restauration du schéma](plugins.md#migrer-une-base-existante). Ne relancer la restauration de la release précédente qu’après contrôle du schéma. Si la bascule du lien n’a pas eu lieu, utiliser la sauvegarde du déploiement en échec, et non celle de la version encore active.

## Incident et retour arrière

```bash
bin/deploy rollback
```

Le retour arrière utilise le dossier associé à la version active. Il restaure le lien de release, le vhost, les services dédiés et la planification. Après un échec pendant la bascule, Ansible tente cette restauration automatiquement tant que la connexion est disponible. La base et les données partagées restent en place. **Aucune migration inverse ni réimport SQL automatique.** En cas de schéma incompatible, suspendre les écritures et décider d’une restauration après examen des données reçues depuis le dump.

En cas de coupure SSH, inspecter `current`, la configuration Nginx, le cron, les journaux systemd et le dossier de sauvegarde avant toute reprise. Ne retirer le verrou `/run/lock/larahome-deploy` qu’après avoir vérifié qu’aucun déploiement n’est encore actif. Les anciennes versions et les sauvegardes ne sont pas purgées automatiquement. Surveiller le disque et conserver les couples version/sauvegarde nécessaires.

## Frontends des plugins 2.0

Le script `bin/deploy` installe d’abord les dépendances Composer verrouillées dans l’export Git vierge. Ensuite, il installe les dépendances npm et compile les composants Vue de ces mêmes paquets. Le contrôle `tools/check-plugin-build.mjs` bloque la création de l’archive si les modules attendus manquent. Avant la maintenance, Ansible vérifie les imports, les fichiers et les dépendances du manifeste Vite dans la release extraite.

Publier les paquets PHP et les assets ensemble. Un ancien navigateur peut nécessiter un rechargement complet après la bascule. Depuis les plugins 1.1, cette évolution ne modifie pas le schéma SQL. Le retour à la release précédente doit aussi restaurer son répertoire `public/build`. Node et npm ne sont nécessaires que sur le poste de construction.
