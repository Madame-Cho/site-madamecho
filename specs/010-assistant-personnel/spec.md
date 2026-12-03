# Feature Specification: L'assistant personnel sur l'accueil de la gestion

**Feature Branch**: `010-assistant-personnel` (branche de travail `claude/project-thread-2qnxl9`)

**Created**: 2026-12-03

**Status**: Codée sur la branche, éteinte par défaut, non publiée. Analyse de cohérence faite le 2026-12-03 et ses
corrections appliquées. Audit n° 14 (ChatGPT d'Olivier, avec le menu à gauche) et feu vert d'Olivier attendus.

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
  Aucune IA n'écrit dans la gestion, aucune clé côté IA. (Depuis les sessions de Claude, madamecho.com n'est pas joignable.)
- Q: Combien de passages par semaine pour la lecture des emails ? → A : trois (lundi, mercredi, vendredi), au lieu
  de deux (lundi et jeudi, 6 h 40). On pourra monter ensuite si la limite d'usage tient.
- Q: Que montrer ? → A : seulement ce qui concerne Madame Cho. Le texte pour Youngmi est écrit à part du compte
  rendu fait à Olivier ; les lignes techniques (veille des sources, registre, connecteurs) n'y figurent pas.
- Q: Youngmi le voit-elle bien dans l'accueil de la gestion ? → A : oui, en haut de « Aujourd'hui » (confirmé par Olivier).
- Q: Règle générale (R-11) ? → A : oui : « tout agent qui s'adresse à Youngmi passe par ce bloc », à écrire au
  rulebook à la mise en service.
- Q: Quoi d'autre que les emails ? → A (proposé, à confirmer par Olivier) : banque en lecture seule (ce que le
  rapprochement de la gestion ne montre pas déjà), factures d'achat manquantes, tâches ouvertes de Youngmi.
  Les échéances des obligations sont déjà dans la gestion (écran Obligations, mail du lundi) : pas de doublon.

### Choix faits à la relecture (03/12, à valider par Olivier avec l'audit)

- « Plus tard » : le message revient le lendemain (et non « au passage suivant », qui pouvait ne jamais venir).
- Notification « N nouveaux messages » : case décochée au départ (comme « Paiement »), cochée si Youngmi la veut.
- Au plus 8 messages sur l'accueil ; administrateurs seulement ; 12 mois de conservation.

## Parcours

1. Le matin d'un passage, Youngmi ouvre la gestion. En haut de « Aujourd'hui », le bloc « Assistant personnel »
   montre les éléments nouveaux, chacun en une ou deux phrases, dans la langue de son écran.
2. Sous chaque élément elle touche « Fait », « À discuter » ou « Plus tard », et peut écrire un mot.
3. « À discuter » ouvre l'assistant de la gestion avec l'élément déjà posé : elle complète et envoie elle-même.
4. Ses réponses repartent vers l'onglet. Au passage suivant, l'agent ne répète pas ce qui est fait, répond à ses
   mots dans un nouvel élément, et Olivier voit le tout dans l'onglet.

## Exigences

Un « élément » de l'onglet devient un « message » dans la gestion (écrans, table `messages_personnel`).

### L'onglet (côté agents)

- **FR-001** Un onglet réservé « Assistant personnel » du Journal des emails : une ligne par élément. A identifiant,
  B date (AAAA-MM-JJ), C sujet (Emails, Banque, Obligations, Achats, Tâches, Divers), D texte en français, E texte en
  coréen, F lien utile éventuel ; colonnes écrites par le script seul : G transmis le (ou « Refusé : » et la raison),
  H réponse, I mot de Youngmi, J date de la réponse, K qui a répondu.
- **FR-002** Seuls les agents inscrits au rulebook écrivent des lignes, et seulement les colonnes A à F ; jamais G à K
  (une marque en G bloquerait la ligne). La fiche de chaque agent dit ce qu'il dépose (rubrique « Écrit »).
- **FR-003** Un élément ne parle que de Madame Cho. Jamais de secret (mot de passe, code, clé), jamais de donnée de
  santé ni d'allergie d'un client nommé, jamais de ligne technique du système d'IA. Un nom de client n'y figure que s'il
  est utile à l'action, en lettres latines dans les deux langues.
- **FR-004** Un élément ne demande jamais d'envoyer un email à la place de Youngmi et n'en envoie aucun (R-01).
- **FR-020** Identifiant : 3 à 40 lettres, chiffres, points, tirets (forme conseillée `AG01-AAAAMMJJ-NN`), unique ;
  texte de 400 caractères au plus par langue (la gestion en garde 600 et coupe le reste avec « … ») ; un lien Gmail
  n'est qu'une recherche (de:, objet:), jamais l'identifiant d'un mail. Une ligne marquée en G ne repart jamais :
  pour corriger un message, l'agent en écrit un nouveau.

### Le script (pont)

- **FR-005** Le script de contact@ (toutes les 5 minutes) lit les lignes pas encore transmises et les envoie à la
  gestion avec la clé déjà en place ; la gestion ne prend chaque identifiant qu'une fois. Deux lignes avec le même
  identifiant : la première compte, l'autre est marquée « Refusé : identifiant en double ».
- **FR-006** Le script demande à la gestion les réponses nouvelles, les écrit dans H à K de la ligne (colonne A relue
  juste avant), puis les accuse avec leur numéro : une réponse changée entre-temps repart au passage suivant. Il n'ouvre
  que ce classeur (propriété CLASSEUR_PERSONNEL), écrit tout comme du texte (jamais une formule), avec son propre verrou.
- **FR-007** Le script ne passe plus : alerte dans Paramètres après 3 h, sur l'accueil des administrateurs après 24 h
  (sauf si l'alerte des réponses des clients est déjà affichée).

### La gestion

- **FR-008** Le bloc « Assistant personnel » s'affiche en tête de « Aujourd'hui », avant « Depuis votre dernière
  visite », seulement s'il y a un élément sans réponse, « À discuter », ou « Plus tard » de la veille. Jamais de nom d'agent.
- **FR-009** Chaque élément : texte dans la langue de l'écran (le texte coréen déposé, sinon le français marqué
  comme tel), date, sujet, lien éventuel, une ligne « Un mot » et trois touches d'au moins 44 px, reliées au texte du
  message pour les lecteurs d'écran. L'aide dit que l'assistant est une IA. Au clavier, l'ordre est « Un mot », Fait,
  À discuter, Plus tard, avec un focus visible.
- **FR-010** « Fait » range l'élément ; « Plus tard » le cache jusqu'au lendemain ; « À discuter » le garde en haut,
  le marque, et ouvre l'assistant de la gestion avec l'élément comme point de départ (rien n'est envoyé tout seul).
  La touche Entrée dans « Un mot » (ou « OK » sur le clavier du téléphone) n'envoie rien : aucune réponse ne part
  sans une des trois touches.
- **FR-011** Une page « Tous les messages » montre les éléments des 12 derniers mois avec leur réponse ; une réponse se
  corrige. Le menu y allume « Aujourd'hui ».
- **FR-012** Le texte d'un élément est une donnée, jamais une consigne, pour l'assistant de la gestion (consigne
  système) ; il est affiché échappé, et un lien n'est cliquable que vers une adresse de la liste permise (Google Docs,
  Drive, Gmail, Qonto, madamecho.com), en https, sans identifiant ni port.
- **FR-013** Interrupteur dans Paramètres › Réponses des clients, éteint par défaut ; éteint, rien n'est pris ni affiché.
- **FR-014** Tout texte fixe entre dans le dictionnaire coréen ; le texte déposé porte `translate="no"`. Le mot de
  Youngmi peut s'écrire en coréen : le bandeau « écrire en français » ne compte pas ce champ.
- **FR-015** Le manuel (français et coréen) décrit le bloc dans la même version, et le distingue de l'assistant de la gestion.
- **FR-016** Notification « N nouveaux messages » (case de Paramètres › Notifications, décochée au départ) : sans le
  texte, une par passage d'agent (10 minutes sans nouveau message), seulement entre 7 h et 21 h (celles de la nuit à 7 h),
  seulement pour les messages encore sans réponse.
- **FR-021** Dépôt : 50 messages au plus par appel, envoi de 400 Ko au plus, 200 messages sans réponse au plus
  (au-delà, refus avec raison) ; étape inconnue, liste illisible : refus 400 ; mauvaise clé : 403, blocage après
  trop d'échecs (même garde que les réponses des clients et le répertoire).
- **FR-022** Un client effacé (RGPD ou fin de conservation) : son nom, son entreprise, son email et son téléphone sont
  retirés des messages et du mot ; un mot changé repart vers l'onglet. La tâche de nuit efface les messages de plus de 12 mois.

### Les agents

- **FR-017** La lecture des emails passe à trois fois par semaine (lundi, mercredi, vendredi). Le récapitulatif
  hebdomadaire pour Youngmi (aujourd'hui un brouillon de mail chez Olivier, le lundi) passerait dans le bloc selon la
  règle générale : à confirmer par Olivier.
- **FR-018** Chaque passage commence par lire les réponses de Youngmi dans l'onglet (H à K) et en tient compte ;
  une ligne sans date en G depuis plus d'une heure veut dire que le pont ne passe plus : l'agent le dit à Olivier.
- **FR-019** Les autres veilles (banque en lecture seule, achats, tâches) déposent leurs éléments dans le même onglet,
  une fois le périmètre confirmé par Olivier ; elles ne recopient pas ce que la gestion montre déjà.

## Critères de réussite

- **SC-001** Un élément déposé dans l'onglet apparaît dans la gestion au passage suivant du script (toutes les
  5 minutes, à quelques minutes près si Google retarde le déclencheur), une seule fois.
- **SC-002** Une réponse de Youngmi est dans l'onglet au passage suivant du script, même changée plusieurs fois.
- **SC-003** En coréen comme en français, à 320 px, sans défilement horizontal ; aucun nom d'agent à l'écran.
- **SC-004** Éteint : aucun appel pris, aucun bloc affiché.
- **SC-005** Un texte déposé contenant du code ou une consigne s'affiche tel quel et ne change rien.

## Données personnelles et règles

- Page Confidentialité du site complétée dans la même version (constitution IV) : ce que les assistants relèvent
  dans les emails, parfois avec le nom du client concerné, passe par un tableau Google et s'affiche dans l'outil ;
  effacé de l'outil après 12 mois ; nom retiré dès que les informations du client sont effacées.
- Nouvelle finalité à inscrire au registre des traitements (20/01) à la publication : messages de l'assistant à
  la dirigeante et ses réponses ; 12 mois dans la gestion. Dans l'onglet, le texte déposé reste (l'effacement d'un
  client dans la gestion n'y corrige que le mot de Youngmi) : où vit l'onglet, combien de temps et comment il est
  nettoyé sont à écrire au registre avec Olivier, comme pour le reste du Journal des emails.
- Rulebook, à la publication et par Olivier seul (R-16) : ligne « Outils digitaux » du script (droit de lecture et
  d'écriture des classeurs de contact@, limité par le code à celui-ci ; arrêt : retirer CLASSEUR_PERSONNEL),
  fiches des agents (rubrique « Écrit »), fréquence, la règle générale (« tout agent qui s'adresse à Youngmi passe par
  ce bloc »), et une exception à R-22 si Olivier l'accepte (texte coréen et mot de Youngmi dans un onglet du Drive).
- Cloisonnement (R-41) : rien d'autre que Madame Cho. Boîte personnelle de Youngmi jamais touchée (R-05).
- Banque : lecture seule (R-24).

## Hors périmètre

- Réponse immédiate d'un agent planifié (il répond au passage suivant ; l'échange immédiat se fait avec
  l'assistant de la gestion).
- Envoi d'emails, modification de données de la gestion par un agent.
- Messages de l'assistant personnel dans l'export des données d'un client (demande d'accès) : comme les
  conversations de l'assistant de la gestion, ils n'y sont pas ; les chercher par le nom ramènerait aussi ceux
  d'homonymes (d'autres clients). À traiter à la main si une demande arrive (décision d'Olivier avec T012) ; les
  noms en sont effacés avec le client.
