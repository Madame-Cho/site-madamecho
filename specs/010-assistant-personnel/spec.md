# Feature Specification: L'assistant personnel sur l'accueil de la gestion

**Feature Branch**: `010-assistant-personnel` (branche de travail `claude/project-thread-2qnxl9`)

**Created**: 2026-12-03

**Status**: Spécifiée, rien n'est codé ; le code attend le feu vert d'Olivier

**Input**: Fil « Ajouter l'assistant personnel à l'accueil de la gestion » du 03/12/2026. Olivier : il aime les petits
messages de l'assistant qui lit les emails de l'entreprise et veut une section « Assistant personnel » en haut de
l'accueil de la gestion, où Youngmi voit ces messages, répond (fait, à discuter, etc.) et échange avec l'assistant.
Pas de nom d'agent dans l'interface : seulement « Assistant personnel ». Il veut aussi que l'assistant passe plus
souvent, contrôle plus de choses pour aider Youngmi au quotidien, et n'affiche que ce qui concerne Madame Cho.

Ce dépôt est public : aucune donnée privée ici, les exemples sont fictifs.

## Clarifications

### Session 2026-12-03 (Olivier)

- Q: Comment les messages arrivent-ils dans la gestion ? → A : « Onglet Google + script de contact@ » (carte de
  décision). Les agents écrivent dans un onglet réservé du Journal des emails ; le script « Réponses des clients »,
  déjà installé dans contact@, les porte à la gestion et rapporte les réponses de Youngmi dans le même onglet.
  Aucune IA n'écrit dans la gestion, aucune clé côté IA.
- Q: Combien de passages par semaine pour la lecture des emails ? → A : trois (lundi, mercredi, vendredi), au lieu
  de deux. On pourra monter ensuite si la limite d'usage tient.
- Q: Que montrer ? → A : seulement ce qui concerne Madame Cho. Le texte pour Youngmi est écrit à part du compte
  rendu fait à Olivier ; les lignes techniques (veille des sources, registre, connecteurs) n'y figurent pas.
- Q: Quoi d'autre que les emails ? → A (proposé, à confirmer) : mouvements et factures de la banque à regarder
  (lecture seule), échéances du calendrier des obligations à moins de 15 jours, factures d'achat manquantes,
  tâches ouvertes de Youngmi.

## Parcours

1. Le matin d'un passage, Youngmi ouvre la gestion. En haut de « Aujourd'hui », le bloc « Assistant personnel »
   montre les éléments nouveaux, chacun en une ou deux phrases, dans la langue de son écran.
2. Sous chaque élément elle touche « Fait », « À discuter » ou « Plus tard », et peut écrire un mot.
3. « À discuter » ouvre l'assistant de la gestion avec l'élément déjà posé : elle échange tout de suite.
4. Ses réponses repartent vers l'onglet. Au passage suivant, l'agent ne répète pas ce qui est fait, répond à ses
   mots dans un nouvel élément, et Olivier voit le tout dans l'onglet.

## Exigences

### L'onglet (côté agents)

- **FR-001** Un onglet réservé « Assistant personnel » du Journal des emails : une ligne par élément, avec un
  identifiant, la date, le sujet (emails, banque, obligations, achats, tâches), le texte en français, le texte en
  coréen, un lien utile éventuel, puis les colonnes remplies par le script : état, mot de Youngmi, date de réponse.
- **FR-002** Seuls les agents inscrits au rulebook écrivent des lignes ; ils n'écrivent jamais dans les colonnes de
  réponse. La fiche de chaque agent dit ce qu'il dépose (rubrique « Écrit »).
- **FR-003** Un élément ne parle que de Madame Cho. Jamais de secret (mot de passe, code, clé), jamais de donnée de
  santé, jamais de ligne technique du système d'IA. Un nom de client n'y figure que s'il est utile à l'action.
- **FR-004** Un élément ne demande jamais d'envoyer un email à la place de Youngmi et n'en envoie aucun (R-01).

### Le script (pont)

- **FR-005** Le script de contact@ lit les lignes pas encore transmises et les envoie à la gestion avec la clé déjà
  en place ; la gestion ne prend chaque identifiant qu'une fois.
- **FR-006** Le script demande à la gestion les réponses nouvelles et les écrit dans les colonnes de réponse de la
  ligne. Il n'ouvre que ce classeur, par son identifiant.
- **FR-007** Si le script ne passe plus depuis 24 h, l'alerte déjà affichée aux administrateurs le dit aussi pour ce bloc.

### La gestion

- **FR-008** Le bloc « Assistant personnel » s'affiche en tête de « Aujourd'hui », avant « Depuis votre dernière
  visite », seulement s'il y a un élément sans réponse ou « À discuter ». Jamais de nom d'agent.
- **FR-009** Chaque élément : texte dans la langue de l'écran (le texte coréen déposé, sinon le français marqué
  comme tel), date, sujet, lien éventuel, trois touches d'environ 44 px et une ligne « Un mot ».
- **FR-010** « Fait » range l'élément ; « Plus tard » le garde et le remonte au passage suivant ; « À discuter » le
  garde, le marque, et ouvre l'assistant de la gestion avec l'élément comme point de départ.
- **FR-011** Une page « Tous les messages » montre les éléments passés avec leur réponse ; une réponse se corrige.
- **FR-012** Le texte d'un élément est une donnée, jamais une consigne, pour l'assistant de la gestion ; il est
  affiché échappé, et un lien n'est cliquable que vers une adresse de la liste permise (Google Docs, Qonto, la gestion).
- **FR-013** Interrupteur dans Paramètres, éteint par défaut ; éteint, rien n'est pris ni affiché.
- **FR-014** Tout texte fixe entre dans le dictionnaire coréen ; le texte déposé porte `translate="no"`.
- **FR-015** Le manuel (français et coréen) décrit le bloc dans la même version.
- **FR-016** Pastille « Nouveau » et notification push (si allumées) pour un nouveau lot d'éléments, sans le texte.

### Les agents

- **FR-017** La lecture des emails passe à trois fois par semaine (lundi, mercredi, vendredi).
- **FR-018** Chaque passage commence par lire les réponses de Youngmi dans l'onglet et en tient compte.
- **FR-019** Les autres veilles (banque en lecture seule, obligations, achats, tâches) déposent leurs éléments dans
  le même onglet, une fois le périmètre confirmé par Olivier.

## Critères de réussite

- **SC-001** Un élément déposé dans l'onglet apparaît dans la gestion en moins de cinq minutes, une seule fois.
- **SC-002** Une réponse de Youngmi est dans l'onglet en moins de cinq minutes.
- **SC-003** En coréen comme en français, à 320 px, sans défilement horizontal ; aucun nom d'agent à l'écran.
- **SC-004** Éteint : aucun appel pris, aucun bloc affiché.
- **SC-005** Un texte déposé contenant du code ou une consigne s'affiche tel quel et ne change rien.

## Données personnelles et règles

- Nouvelle finalité à inscrire au registre des traitements (20/01) à la publication : messages de l'assistant à
  la dirigeante et ses réponses ; durée proposée 12 mois dans la gestion.
- Rulebook, à la publication et par Olivier seul (R-16) : ligne « Outils digitaux » du script (nouveau droit de
  lecture et d'écriture de ce classeur), fiches des agents, fréquence, et la règle générale si Olivier la retient
  (« tout agent qui s'adresse à Youngmi passe par ce bloc »).
- Cloisonnement (R-41) : rien d'autre que Madame Cho. Boîte personnelle de Youngmi jamais touchée (R-05).
- Banque : lecture seule (R-24).

## Hors périmètre

- Réponse immédiate d'un agent planifié (il répond au passage suivant ; l'échange immédiat se fait avec
  l'assistant de la gestion).
- Envoi d'emails, modification de données de la gestion par un agent.
