# Feature Specification: La note et les avis Google de Madame Cho sur le site

**Feature Branch**: `013-notes-google` (branche de travail `claude/project-thread-dir71c`)

**Created**: 2026-12-15

**Status**: Proposition C codée sur la branche le 2026-12-15, non publiée (publication : feu vert d'Olivier, R-07,
R-19). Youngmi a répondu le 2026-12-15 (09:45) : le lien seul (voir Clarifications) ; Olivier a demandé le code le
même jour (carte de décision « Coder le lien, me montrer avant », 13:30). Les propositions A et B sont mises de côté.

**Input**: Demande d'Olivier du 2026-12-15, 08:19 : « Peux-tu préparer une spec et des propositions pour afficher les
notes Google sur le site, puis un brouillon pour Youngmi afin qu'elle valide les hypothèses. »

Ce dépôt est public : aucun nom d'auteur d'avis, aucun texte d'avis, aucune donnée privée ici (constitution I). Les
exemples sont fictifs.

## Clarifications

### Session 2026-12-15 (Youngmi, réponse au mail des sept questions)

- Q: Quelle proposition ? → A : le lien vers les avis Google seulement, sans demander d'accord aux clients, pour que
  les avis les plus récents se voient d'eux-mêmes sur Google. Donc la proposition C.
- Conséquences : H1 non (pas de note ni de nombre sur le site), H3 et H4 sans objet (aucun avis recopié), H7 sans
  objet (rien à relever). Seuls FR-004, FR-005, FR-008, FR-010, FR-011 et le lien de FR-002 restent à réaliser ; les
  User Stories 2 et 3 et FR-001, FR-003, FR-006, FR-007, FR-009, FR-012 sont mis de côté.
- Sans réponse : H2 (emplacement du lien ; proposé : dans « La maison », sous le bouton Instagram, et dans le pied de
  page), H5 (lien « Laisser un avis ») et H6 (qui a écrit les avis ; la question reste utile pour la fiche Google
  elle-même, même si le site n'affiche pas la note).

## Contexte

- La fiche Google de Madame Cho est en ligne depuis le 2026-11-04. Au 2026-12-15, quatre avis ont été annoncés par
  Google à l'adresse de contact, tous à 5 étoiles (4 novembre, 5 novembre, 21 novembre, 15 décembre). Le total et la
  note affichés sur la fiche sont à relever sur la fiche elle-même avant toute publication (H6).
- Décision d'Olivier du 2026-11-07 : pas de section d'avis automatique, pas de widget Google, pas d'API Places ; on
  attend d'avoir plus d'avis. Cette spécification reprend la proposition gardée en réserve ce jour-là.
- Le site ne parle aujourd'hui de Google que dans ses données structurées (lien vers la fiche, invisible).

## Ce que disent les règles (relevé du 2026-12-15, à faire relire en cas de doute)

- **Code de la consommation, L. 111-7-2 et D. 111-17** : qui diffuse des avis de consommateurs en ligne dit, près des
  avis, s'ils sont contrôlés ou non, la date de chaque avis, et comment ils sont classés ou choisis ; et, dans une
  rubrique facile d'accès, s'il y a une contrepartie, et les raisons pour lesquelles un avis peut ne pas être repris.
- **Pratiques commerciales trompeuses** : ne jamais présenter un avis comme « vérifié » ou venant d'un client certain
  quand rien ne le prouve ; un avis Google n'a aucune preuve d'achat. Ne jamais déformer un avis.
- **Règles de Google pour les fiches** : pas d'avis de la maison sur elle-même, de ses proches ni de ses salariés ;
  pas de contrepartie ; on demande un avis à tous les clients, pas seulement aux clients contents.
- **Conditions de l'API Places de Google** (lues le 2026-12-15) : interdiction de recopier et de garder les avis ;
  la note et le nombre d'avis relèvent du palier payant le plus haut ; logo Google et lien obligatoires ; avis choisis
  par Google. Un relevé automatique chaque nuit, gardé sur le serveur, ne respecterait pas ces conditions : écarté.
- **Données structurées** : Google n'affiche pas d'étoiles dans ses résultats pour une note qu'un commerce publie sur
  lui-même ; l'y écrire peut valoir une pénalité. Aucune note dans les données structurées du site.
- **Droit d'auteur et données personnelles** : le texte d'un avis appartient à son auteur, et son nom est une donnée
  personnelle : on ne recopie un avis sur le site qu'avec l'accord de son auteur, sous la forme « Prénom N. ».
- **Constitution du dépôt** : V (aucun script ni service tiers, politique de sécurité inchangée), IV (pas de traceur),
  VI (téléphone d'abord, 44 px, contraste 4,5:1), VII (sources, régénération, essais).

## Propositions

Maquettes sur la vraie page d'accueil, téléphone et ordinateur : dossier du projet `madame-cho/avis-google/`.

| | Proposition | Ce que voit le visiteur | Entretien | Avis |
|---|---|---|---|---|
| **A** | La note sous l'accueil | Une ligne sous la phrase d'accueil : cinq étoiles, « 5,0 sur 5 sur Google », le nombre d'avis, « Lire les avis sur Google », la date du relevé | Relever note et nombre à chaque publication, au moins une fois par mois | **Recommandée maintenant** |
| **B** | Les avis choisis | Avant « Commander », un bloc « Ce qu'en disent les clients » : la note, trois avis recopiés avec l'accord de leur auteur, « Lire tous les avis », « Laisser un avis », les mentions légales | Comme A, plus l'accord de chaque auteur et le renouvellement des avis | **Recommandée à partir de 10 avis** |
| **C** | Le lien seul | Dans « La maison », sous le bouton Instagram : « Lire les avis des clients sur Google » | Aucun | Solution de repli si H1 est refusée |
| D | Widget ou relevé automatique | Bloc fourni par Google ou par un service tiers | Aucun | **Écartée** (décision du 2026-11-07, conditions de Google, constitution IV et V) |

Chemin recommandé : A dès la réponse de Youngmi, puis B ajoutée quand la fiche compte au moins 10 avis.

## Hypothèses à valider par Youngmi

- **H1** Montrer la note dès maintenant, même avec peu d'avis (sinon : C en attendant 10 avis).
- **H2** Emplacement : sous la phrase d'accueil (A) ; plus tard, le bloc B juste avant « Commander ».
- **H3** À partir de 10 avis, reprendre trois avis, choisis par Youngmi, du plus récent au plus ancien.
- **H4** Demander son accord à chaque auteur avant de recopier son avis ; signer « Prénom N. ».
- **H5** Ajouter un lien « Laisser un avis » (Youngmi fournit le lien de sa fiche : Lire les avis › Obtenir plus d'avis).
- **H6** Avant la première publication, Youngmi confirme la note et le nombre d'avis lus sur sa fiche, et que chaque
  avis vient d'une personne qui a vraiment commandé ou goûté, hors proches et hors comptes de la maison ; un avis qui
  n'entre pas dans ce cadre est retiré de la fiche par son auteur avant que le site affiche la note.
- **H7** Les chiffres sont relevés à la main (par le Claude d'Olivier à chaque publication, ou par Youngmi), avec la
  date du relevé affichée ; pas de mise à jour automatique.

## User Scenarios & Testing

### User Story 1 - Le visiteur voit la note Google et peut la vérifier (Priority: P1)

Un visiteur qui découvre Madame Cho voit, dès le haut de la page d'accueil, la note Google, le nombre d'avis et la
date du relevé, et ouvre la fiche Google d'un geste pour lire les avis eux-mêmes.

**Independent Test**: ouvrir l'accueil sur un téléphone de 320 px ; la ligne tient sans défilement horizontal, le lien
ouvre la fiche Google dans un nouvel onglet.

**Acceptance Scenarios**:

1. **Given** un relevé de moins de 45 jours, **When** l'accueil s'affiche, **Then** la ligne montre la note à une
   décimale (« 5,0 sur 5 sur Google »), le nombre d'avis, le lien et « Note relevée sur Google le <date> ».
2. **Given** un relevé de plus de 45 jours, **When** l'accueil s'affiche, **Then** la note et le nombre disparaissent
   et il ne reste que le lien « Lire les avis des clients sur Google » (proposition C).
3. **Given** un lecteur d'écran, **When** il lit la ligne, **Then** il entend « Note de 5,0 sur 5 sur Google, 4 avis »
   et non cinq caractères étoile.

### User Story 2 - Youngmi garde la note à jour sans effort (Priority: P1)

À chaque publication, la note et le nombre d'avis sont relevés sur la fiche et écrits à un seul endroit des sources ;
le site entier suit.

**Independent Test**: changer les trois valeurs (note, nombre, date) dans `.sources/donnees.py`, régénérer ; l'accueil
change, rien d'autre.

**Acceptance Scenarios**:

1. **Given** une note absente ou un nombre d'avis à zéro, **When** on génère le site, **Then** seule la proposition C
   est produite.
2. **Given** une note hors de 1,0 à 5,0 ou une date dans le futur, **When** on génère, **Then** la génération
   s'arrête avec un message clair.

### User Story 3 - Le visiteur lit trois avis choisis, en sachant d'où ils viennent (Priority: P2, à partir de 10 avis)

Avant « Commander », le visiteur lit trois avis recopiés de Google, datés, signés « Prénom N. », avec les mentions
qui disent qu'ils ne sont pas contrôlés, comment ils ont été choisis et qu'il n'y a aucune contrepartie.

**Independent Test**: lire le bloc ; chaque avis a sa date et son origine, les mentions sont dans le bloc, le lien
« Lire tous les avis » ouvre la fiche.

**Acceptance Scenarios**:

1. **Given** moins de 10 avis sur la fiche ou moins de trois avis accordés, **When** on génère, **Then** le bloc B
   n'est pas produit.
2. **Given** un auteur qui retire son accord ou son avis, **When** on le retire des sources et on régénère, **Then**
   il disparaît du site à la publication suivante, demandée sans attendre.

### Edge Cases

- La note baisse (par exemple 4,6) : elle est affichée telle quelle, étoiles pleines arrondies au demi le plus proche ;
  on ne cache jamais une note parce qu'elle baisse (sinon l'affichage devient trompeur). Seul un relevé trop ancien
  la retire.
- Un seul avis : « 1 avis », au singulier.
- Un avis négatif : il compte dans la note ; Youngmi y répond sur Google ; le site ne le commente pas.
- Avis rédigé dans une autre langue : recopié dans sa langue, sans traduction faite par la maison.
- Navigateur sans JavaScript : le retrait après 45 jours est aussi fait à la génération (date comparée au jour de la
  génération), le script ne sert qu'entre deux publications.

## Requirements

### Functional Requirements

- **FR-001** Les valeurs vivent à un seul endroit, `.sources/donnees.py` : note (une décimale), nombre d'avis, date du
  relevé, lien public de la fiche, lien « Laisser un avis » (facultatif), et la liste des avis accordés (texte exact,
  « Prénom N. », date de l'avis, date de l'accord). Aucune saisie dans la gestion dans cette version.
- **FR-002** L'accueil affiche la proposition A sous la phrase d'accueil : étoiles décoratives (`aria-hidden`), texte
  « <note> sur 5 sur Google », nombre d'avis accordé en nombre, lien « Lire les avis sur Google » (nouvel onglet,
  `rel="noopener"`), et « Note relevée sur Google le <date> ».
- **FR-003** Passé 45 jours après le relevé, la note et le nombre ne sont plus montrés ; le lien seul reste (C). La
  règle est appliquée à la génération et par `site.js` entre deux publications (attribut de date, comme l'offre Duo).
- **FR-004** Aucune note ni aucun avis dans les données structurées (JSON-LD), dans `llms.txt` ni dans les balises de
  partage.
- **FR-005** Aucun script, image, police ni appel vers Google ou un tiers ; pas de logo Google (le mot « Google » en
  texte) ; politique de sécurité (CSP) inchangée ; aucun cookie.
- **FR-006** Le bloc B n'existe que si la fiche a au moins 10 avis et si trois avis au moins ont l'accord écrit de
  leur auteur. Chaque avis montre sa note, son texte exact (coupé seulement à la fin d'une phrase, coupe signalée par
  « […] »), « Prénom N. », « avis du <date>, sur Google ». Ordre : du plus récent au plus ancien.
- **FR-007** Le bloc B porte, dans le bloc même, les mentions : avis déposés sur Google par leurs auteurs ; Madame Cho
  ne les contrôle pas ; aucune contrepartie ; trois avis choisis par Madame Cho, classés du plus récent au plus
  ancien ; tous les avis, y compris ceux qui ne sont pas repris, se lisent sur Google ; date du relevé.
- **FR-008** Le lien « Laisser un avis » n'apparaît que si son adresse est renseignée. Aucune phrase ne demande une
  bonne note ni ne promet quoi que ce soit.
- **FR-009** La page Confidentialité gagne une phrase (avis repris avec l'accord de leur auteur, retrait sur simple
  demande à l'adresse de contact) et le registre des traitements est mis à jour dans la même version (constitution
  IV). Seulement avec le bloc B.
- **FR-010** Les mots « vérifié », « certifié », « clients vérifiés » ne sont jamais employés.
- **FR-011** Téléphone d'abord : aucun défilement horizontal à 320 px, liens d'au moins 44 px de haut au doigt,
  contraste d'au moins 4,5:1, parcours au clavier, focus visible.
- **FR-012** Procédure (à proposer pour le rulebook, R-11) : avant chaque publication, et au moins une fois par mois,
  relever la note et le nombre d'avis sur la fiche ; la demande d'accord à un auteur est un message de Youngmi
  (jamais envoyé par une IA, R-01).

### Key Entities

- **Relevé** : note, nombre d'avis, date du relevé.
- **Avis repris** : texte exact, note, « Prénom N. », date de l'avis, date de l'accord de l'auteur.

## Success Criteria

- **SC-001** Depuis l'accueil, un visiteur atteint la fiche Google en un geste, sur téléphone comme sur ordinateur.
- **SC-002** La note affichée n'a jamais plus de 45 jours ; au-delà, elle n'est plus affichée.
- **SC-003** L'accueil ne charge aucune ressource d'un autre domaine que madamecho.com à cause de cette nouveauté, et
  son poids augmente de moins de 2 Ko.
- **SC-004** Chaque avis repris a un accord daté de son auteur ; un retrait demandé est en ligne sous 48 heures.
- **SC-005** À 320, 390 et 1 280 px : aucun défilement horizontal, mentions lisibles.

## Assumptions

- Les valeurs sont tenues dans les sources par le Claude d'Olivier ; une saisie par Youngmi dans la gestion
  (Paramètres) pourra venir plus tard si le relevé manuel pèse.
- Le site reste en français (R-22) ; un avis en coréen est repris en coréen.
- Les autres pages (carte, fiches des gâteaux) ne montrent pas la note dans cette version.

## Hors périmètre

- Demander des avis aux clients par mail depuis la gestion (à étudier à part, avec les règles de Google).
- Avis d'autres plateformes (PagesJaunes, Yelp, Apple Plans).
- Répondre aux avis sur Google : c'est Youngmi, sur sa fiche.

## Réalisation (proposition C, 2026-12-15)

- `.sources/gen.py` : `lien_avis()`, appelé dans « La maison » sous le bouton Instagram et dans le pied de toutes les
  pages ; adresse = `FICHE_GOOGLE` de `donnees.py` ; `VERSION` changée (site.css change).
- `.sources/site.css` : `.avis-google` (lien souligné, étoile décorative, 44 px de haut, focus visible).
- Essais : 320, 390 et 1 280 px sans défilement horizontal ; lien de 44 px de haut ; aucune ressource tierce ;
  données structurées inchangées.
