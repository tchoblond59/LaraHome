> Archive des étapes de migration. Pour la version actuelle, consulter le [guide des plugins](../plugins.md).

# Migration de SSTemp et SSMotionSensor

Les deux dépôts sont récupérés dans le dossier parent de LaraHome, sur leur branche `migration/laravel-12`. Ils déclarent Laravel `^12.0` et PHP `~8.5.12` et disposent chacun d’une suite de tests et d’un fichier `MIGRATION.md`.

| Dépôt | Source initiale | Commit de migration | SQLite et MariaDB 10.11 |
| --- | --- | --- | --- |
| SSTemp | e9bc40a | cbae55c | 6 tests, 25 assertions |
| SSMotionSensor | c3678b7 | c1b5c6d | 5 tests, 19 assertions |

Les tests utilisent Laravel 12.70.1 et PHP 8.5.12. Ils chargent les sources du dépôt testé avant les copies de vendor, dans l’application LaraHome migrée. SQLite fonctionne sans réseau ; MariaDB utilise un serveur temporaire sur un réseau Docker interne, sans port publié. Aucun équipement ni service externe de production n’est sollicité.

## Changements SSTemp

Les corrections Carbon 3 et le remplacement de Beautymail par le mail natif Laravel sont reportés depuis LaraHome dans le dépôt du plugin. Les tests vérifient le contenu et le destinataire du mail ainsi que le délai de 30 minutes entre deux alertes.

La première ouverture ou modification crée les paramètres absents. Un seuil peut être enregistré sans renseigner d’adresse mail. La dernière température et les agrégations horaires excluent les mesures d’humidité ; les événements d’humidité sont toujours diffusés, sans déclencher l’alerte de température. Les agrégations sont compatibles SQLite et MariaDB et les mesures reçues à la même seconde sont ordonnées par identifiant.

## Changements SSMotionSensor

L’accès aux statistiques exige une authentification. L’affichage sans historique indique un état inconnu et l’absence de détection. Le premier événement de libération ne tente plus de lire une date inexistante.

La lecture des états ignore les messages de présentation et respecte le capteur enfant. La batterie reste lue au niveau du nœud. Les statistiques journalières sont ordonnées par la date groupée, pour respecter le mode SQL strict ; un widget absent renvoie 404. Le listener reconnaît les noms de classe avec ou sans antislash initial.

## Intégration et contrôles

Les copies de `local-plugins/sstemp` et `local-plugins/ssmotionsensor` sont synchronisées dans LaraHome. Les révisions figurent dans `local-plugins/sources.json` et le verrou Composer est actualisé. Ces copies doivent être resynchronisées après une future modification des dépôts voisins.

Après intégration, les **14 tests et 185 assertions de LaraHome réussissent**. Le cache des routes se construit, le manifeste Composer est valide et l’audit Composer ne signale aucun avis de sécurité ni paquet abandonné. La syntaxe PHP des deux plugins et de leurs tests est vérifiée. Composer signale l’absence de licence déclarée dans leurs manifestes initiaux ; aucune licence n’a été supposée.

Les migrations historiques restent inchangées. Les anciens paliers du framework ont été parcourus dans LaraHome ; les nouvelles suites propres à ces bibliothèques ciblent Laravel 12/PHP 8.5.

## Reproduire les tests

Avec LaraHome migré dans le dossier voisin et le conteneur `larahome-migration:php85` construit :

```bash
cd ../SSTemp
bash tools/test --display-deprecations --display-warnings
cd ../SSMotionSensor
bash tools/test --display-deprecations --display-warnings
```

Les instructions de construction de l’image et de tests SQL figurent dans chaque `MIGRATION.md`. Les parcours visuels, équipements et SMTP réels restent à vérifier en préproduction. Les permissions au-delà de l’authentification ne font pas l’objet d’un audit complet.

Aucun push, tag ni déploiement n’a été effectué. Le PHP du système et celui de la production n’ont pas été modifiés.
