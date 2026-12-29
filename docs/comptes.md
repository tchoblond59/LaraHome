# Gérer les comptes utilisateurs

Dans **Plus → Utilisateurs**, un administrateur peut suspendre un accès ou supprimer un compte. Pour une absence temporaire, utilise l’interrupteur **Actif**.

| Effet | Désactiver | Supprimer définitivement |
| --- | --- | --- |
| Connexion web et API | Bloquée | Compte supprimé |
| Sessions, connexion mémorisée, jeton API et liens de réinitialisation en cours | Révoqués | Révoqués |
| Profil, rôles attribués et permissions directes | Conservés | Supprimés |
| Tableaux de bord, disposition, widgets de capteurs et de scénarios | Conservés | Supprimés |
| Destinataires SSTemp correspondant à l’adresse actuelle | Continuent à recevoir les alertes | Retirés de toutes les sondes |
| Retour en arrière | Réactiver puis se reconnecter | Restauration depuis une sauvegarde uniquement |

La désactivation réserve l’adresse du compte. Réactiver le compte restaure les accès avec le mot de passe existant. Les anciennes sessions et les jetons révoqués restent inutilisables. Il faut renouveler le jeton des clients API.

## Confirmer une suppression

1. Vérifie le nom et l’adresse du compte, puis sélectionne **Supprimer définitivement**.
2. Relis le nombre de tableaux, de widgets et de destinataires SSTemp. SSTemp identifie les destinataires par adresse, même si celle-ci a été ajoutée manuellement. Les anciennes adresses du compte restent indépendantes.
3. Recopie l’adresse actuelle puis confirme. **Annuler** ou la touche Échap ferme la fenêtre avant l’envoi.

Si l’adresse ou les quantités ont changé, LaraHome annule la transaction. Vérifie le nouveau bilan avant de confirmer à nouveau. Recréer un compte avec la même adresse ne restaure aucune donnée supprimée.

La suppression préserve les autres comptes, les définitions de rôles et de permissions, les équipements, les configurations des sondes, les scénarios, les automatisations, les états et les messages historiques. Elle ne modifie pas les sauvegardes existantes.

## Protections et mise à niveau

Les actions sont réservées aux administrateurs. Impossible de désactiver ou de supprimer son propre compte. Pour retirer le rôle du dernier administrateur actif, attribue d’abord ce rôle à un autre compte actif. Le rôle système `admin` ne peut être ni renommé ni supprimé.

Exécute `php artisan migrate` lors de la mise à niveau et actualise le cache de configuration si utilisé. Les comptes existants démarrent actifs. La colonne `session_version` invalide les anciennes sessions dès la prochaine requête, même avec des sessions sur fichiers et une réactivation entre-temps. Les fichiers expirés suivent le nettoyage habituel de Laravel.

Si le temps réel est activé, redémarre Reverb lors de cette première mise à niveau pour renouveler les anciens abonnements sans identifiant de compte. Après validation de la transaction, LaraHome demande à Reverb de fermer les connexions du compte concerné. En cas d’avertissement, les accès HTTP restent révoqués mais un abonnement déjà ouvert peut encore recevoir des événements. Vérifie la liaison avec Reverb et redémarre le service si nécessaire.
