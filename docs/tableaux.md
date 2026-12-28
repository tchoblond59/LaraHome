# Utiliser un tableau de bord

[Accueil du projet](../readme.md) · [Détails techniques](frontend.md)

## Créer et remplir le tableau

1. Dans **Mes tableaux de bord**, choisir **Nouveau tableau**, saisir un nom puis valider avec **Créer**.
2. Ouvrir le tableau et cliquer sur **Modifier**.
3. Déplier **Ajouter un widget ou un scénario**. Choisir un équipement déjà présent dans LaraHome. Son nom est proposé comme libellé et peut être adapté.
4. Cliquer sur **Ajouter le widget**. Il apparaît après les cartes déjà classées. Un scénario peut également être associé depuis cette section.

Chaque compte voit ses propres tableaux sur l’accueil. Un administrateur peut aussi consulter un tableau autorisé par la politique Laravel. Si un équipement manque dans la liste, vérifier son enregistrement dans Capteurs et le [registre des plugins](plugins.md).

## Organiser les cartes

En mode édition, tous les types sont visibles et les commandes des appareils sont désactivées.

| Geste | Résultat |
| --- | --- |
| Tirer la poignée en haut à gauche sur une autre carte | Insérer la carte à la position indiquée par le contour |
| Cliquer sur les flèches du bandeau | Reculer ou avancer d’une place |
| Tirer le coin inférieur droit | Modifier la taille par pas de grille |
| Ouvrir la palette à côté de la taille | Choisir les dimensions, l’icône et la couleur |
| Appuyer sur Échap pendant un glissement | Abandonner ce geste |
| Utiliser les flèches du clavier sur une poignée | Réordonner, ou changer largeur et hauteur sur la poignée de taille |

![Palette de personnalisation du widget Salon sur un tableau fictif](images/editeur-widgets.png)

La grille répartit les cartes dans l’ordre choisi. La largeur va de 1 à 4 colonnes, la hauteur de 1 à 3 lignes. Sur téléphone, la largeur visible est limitée à une colonne. La largeur choisie pour le bureau est conservée. Utiliser la palette pour la régler sur petit écran.

Dans la palette, choisir une des 24 icônes ou conserver le visuel du type d’équipement. Cliquer une seconde fois sur le même choix pour le retirer. Choisir une couleur prédéfinie ou utiliser le sélecteur libre. **Style par défaut** efface l’icône et la teinte sans changer les dimensions. **Appliquer** affiche le résultat dans le brouillon.

Cliquer ensuite sur **Enregistrer** pour conserver l’ensemble de la disposition en base. **Annuler** abandonne les changements de position, taille et style. Quitter ou recharger la page avant enregistrement perd aussi le brouillon. Une fois la disposition enregistrée, tous les navigateurs qui ouvrent ce tableau utilisent ces préférences.

**Les ajouts et retraits sont immédiats.** En édition, la corbeille retire la carte ou l’association du scénario après confirmation. L’équipement, ses mesures et le scénario restent dans LaraHome. Annuler la disposition ne restaure pas ces associations.

## Piloter et simuler

En consultation, les filtres affichent les équipements d’un type donné. Le nom du widget et ses réglages de présentation sont indépendants des autres cartes du même capteur.

- Pour une lumière, utiliser l’interrupteur, le curseur ou le sélecteur de mode.
- Pour un volet, utiliser les flèches, le bouton d’arrêt ou le curseur. Le pourcentage indique la **fermeture**. Zéro correspond à un volet ouvert.
- Pour une porte, la carte indique les cycles et le dernier état disponible.
- Pour lancer un scénario activé, cliquer sur son nom. Une simulation partielle indique le nombre d’actions ignorées.

Le bandeau **Aperçu local** indique que les nouvelles commandes sont simulées. **Réinitialiser** recharge les états sauvegardés et conserve la disposition. En mode connecté, **Actualiser** relit la base. L’envoi d’une commande ne garantit pas sa réalisation physique.

La roue dentée ouvre les réglages Vue du plugin. On peut y renommer le widget et consulter les messages du capteur. En aperçu, les formulaires modifient la copie locale. Les actions qui envoient une configuration au matériel restent désactivées.
