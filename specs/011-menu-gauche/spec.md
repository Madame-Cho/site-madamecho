# Feature Specification: Le menu de la gestion dans une colonne à gauche, rangé en sections

**Feature Branch**: `011-menu-gauche` (construit et publié depuis le fil « Alléger la barre du haut de la gestion »)

**Created**: 2026-12-03

**Status**: En ligne depuis le 2026-12-03 (39ff07b, 95faf54). Audité avec l'assistant personnel (audit n° 14 du
ChatGPT d'Olivier) ; ses corrections (C14-09, C14-11) sont sur la branche de l'assistant personnel, non publiées.

**Input**: Fil du 03/12/2026. Olivier : la barre du haut de la gestion a trop de liens (sur ordinateur surtout ; voir
aussi la tablette et le téléphone) et le contenu n'utilise que le milieu de l'écran : « au moins sur PC, menu à
gauche », « créer des sections », « que ce soit clair pour Youngmi ».

Spécification écrite après coup (audit n° 14, C14-12) : le menu a été construit, montré et publié dans la journée ;
cette page fixe ce qui a été décidé et ce qui est essayé, sans rien changer au menu. Ce dépôt est public : aucune
donnée privée ici.

## Clarifications

### Session 2026-12-03 (Olivier)

- Constat avant : à 1 024, 1 280, 1 366 et 1 536 px, la barre du haut débordait (Paramètres, langue, « Nouvelle
  commande » et compte sortaient de l'écran).
- Q: La maquette (colonne à gauche, sections) convient-elle ? → A : « Oui, finaliser comme montré » (carte de décision).
- Q: Publier ? → A : « Publier maintenant » (carte de décision).
- Consigne : pas d'audit à part ; le menu entre dans l'audit de l'assistant personnel (n° 14).
- Q: Que faire des constats de l'audit n° 14 ? → A : « Tout corriger avant publication » (avec l'assistant personnel).

## Exigences

- **FR-001** Dès 900 px de large (ordinateur, tablette couchée), le menu quitte la barre du haut pour une colonne fixe
  de 256 px à gauche : la marque, le bouton « Nouvelle commande », le menu en sections, puis la langue et le compte au
  pied. Le contenu prend toute la place à droite.
- **FR-002** Sections, dans cet ordre : « Au quotidien » (Aujourd'hui, Agenda, Commandes, Clients), « Atelier »
  (Fiche de production, Produits, Ingrédients, Hygiène quand elle est prête), « Entreprise » (Statistiques,
  Rapprochement Qonto, Obligations pour qui y a accès), « Aide » (Quoi de neuf, Manuel, Assistant), puis une dernière
  section sans titre, tout en bas : Paramètres, Corbeille. Une seule source, `menu_sections()` : toute nouvelle page du
  menu y entre, et la colonne comme la page Plus la suivent.
- **FR-003** Le lien de l'écran ouvert est allumé (`aria-current="page"`). Une fiche allume sa liste (`MENU_PARENTS` :
  une commande allume « Commandes », une fiche client « Clients », « Tous les messages » « Aujourd'hui »…).
- **FR-004** Les pastilles restent celles d'avant : chiffre rouge pour ce qui demande d'agir, point ambre pour ce qui a
  changé, point chocolat pour une nouveauté de l'outil. Aucun lien vers un écran auquel la personne n'a pas accès.
- **FR-005** Sous 900 px (téléphone, tablette debout) : la barre du haut (marque, langue, « Nouvelle commande »,
  compte) et les six onglets du bas restent comme avant (Aujourd'hui, Agenda, Commandes, Clients, Produits, Plus) ; la
  page Plus est rangée par les mêmes sections, dans le même ordre, avec une explication sous chaque lien, et
  « Se déconnecter » en bas ; le repère de « Plus » est le même qu'avant.
- **FR-006** Écran bas : la colonne défile seule, la page ne bouge pas ; un fondu en bas (et en haut, une fois défilée)
  montre qu'il reste des liens de ce côté ; le lien de l'écran ouvert est ramené en vue ; la position est gardée
  pendant la visite, dans le navigateur seulement (rien n'est envoyé).
- **FR-007** Au clavier (Tab, Maj+Tab), chaque lien atteint est entièrement visible et jamais pâli par le fondu : pas
  de fondu tant que le clavier est dans le menu, et le lien atteint est ramené hors du bord ; le focus reste visible.
  À la souris, rien ne bouge au clic : un lien à demi caché par le bas s'ouvre normalement (audit n° 14, C14-09).
- **FR-008** Au doigt (écran tactile de 900 px et plus), chaque lien a au moins 44 px de haut (constitution VI, audit
  n° 14, C14-11) ; à la souris, 38 px (34 px sur un écran bas), puisque ce ne sont pas des zones à toucher.
- **FR-009** Titres des sections et noms des liens en français et en coréen (dictionnaire `coreen.php`) ; en coréen,
  sans majuscules ni lettres espacées. Les titres coréens sont à relire par Youngmi.
- **FR-010** Le contenu utilise la place libérée : chaque écran porte la classe `ecran-<page du menu>` ; listes, agenda et
  tableaux jusqu'à 1 320 px, cartes des listes sur deux colonnes dès 1 280 px ; l'assistant reste à 800 px.
- **FR-011** Le manuel (français et coréen) a une partie « Le menu » ; « Quoi de neuf » annonce le changement. Dans les
  pas à pas : sur l'ordinateur, « Paramètres » est en bas de la colonne de gauche ; sur le téléphone, « Plus ›
  Paramètres ».

## Critères de réussite

- **SC-001** À 1 024, 1 280, 1 366 et 1 536 px, tout le menu, Paramètres, la langue, le compte et « Nouvelle
  commande » sont atteignables, sans défilement horizontal.
- **SC-002** À 320 et 390 px, onglets du bas et page Plus sans défilement horizontal, en français et en coréen.
- **SC-003** Sur un écran bas (900 × 600, 1 024 × 640, 1 280 × 720), en français et en coréen, au clavier : chaque lien
  atteint est entièrement visible et non pâli ; à la souris, le lien coupé par le bas s'ouvre au clic.
- **SC-004** Sur tablette, au doigt : 44 px au moins par lien du menu.

## Réalisation (après coup)

- `.sources/gestion/inc/vues.php` : `menu_sections()`, `MENU_PARENTS`, `menu_courant()`, colonne et onglets dans
  `mise_en_page` ; `inc/pages-autres.php` : `page_plus` par sections.
- `.sources/gestion/gestion.css` : colonne dès 900 px, écran bas, fondu, clavier, 44 px au doigt, largeurs par écran.
- `.sources/gestion/gestion.js` : défilement de la colonne, fondus, lien ouvert ramené en vue, focus clavier hors du fondu.
- `.sources/gestion/inc/coreen.php`, `inc/manuel.php`, `inc/pastilles.php` : coréen, manuel, « Quoi de neuf ».

## Données personnelles et règles

- Aucune donnée nouvelle. Le navigateur garde seulement la position de défilement de la colonne, pour la visite.
- Publication sur le feu vert d'Olivier (constitution II), journal des publications et Registre faits le 03/12.

## Essais (hors dépôt, dossier des essais du projet, données fictives)

- Colonne (1 076 vérifications), téléphone (1 216), tablette (160, avec les 44 px au doigt).
- Menu au clavier sur écran bas, français et coréen (42 vérifications ; 12 échecs sur la version en ligne 95faf54,
  aucun après la correction C14-09).

## Hors périmètre

- La barre du haut du site public.
- Un menu repliable ou personnalisable.
