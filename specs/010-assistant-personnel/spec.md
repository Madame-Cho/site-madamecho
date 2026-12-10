# Feature Specification: L'assistant personnel sur l'accueil de la gestion

**Feature Branch**: `010-assistant-personnel` (branche de travail `claude/project-thread-2qnxl9`)

**Created**: 2026-12-03

**Status**: Codée sur la branche, éteinte par défaut, non publiée. Analyse de cohérence faite le 2026-12-03 et ses
corrections appliquées. Audit n° 14 (ChatGPT d'Olivier, avec le menu à gauche) rendu le 2026-12-03 : 12 constats,
tous corrigés sur la branche à la demande d'Olivier, essais refaits. Choix d'Olivier (T012) faits le 2026-12-03 ;
publication éteinte accordée le même jour (« publie ensuite si on est bons »). Publiée éteinte le 2026-12-03 (0db32b5) ;
mise en service le 2026-12-10 (onglets, script de contact@, rulebook v0.56, allumage par Olivier, essai avec Youngmi).
Complément du 2026-12-10 (choix d'Olivier, FR-024 à FR-026) : sujets Administratif et Marketing, boutons de lien qui
disent où ils mènent, clôture par l'assistant ; codé sur la branche, essais faits, à publier avec son feu vert écrit.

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
  déjà installé dans contact@, les porte à la gestion et rapporte les réponses de Youngmi (depuis l'audit n° 14, dans
  un second onglet, celui des retours : voir plus bas).
  Aucune IA n'écrit dans la gestion, aucune clé côté IA. (Depuis les sessions de Claude, madamecho.com n'est pas joignable.)
- Q: Combien de passages par semaine pour la lecture des emails ? → A : trois (lundi, mercredi, vendredi), au lieu
  de deux (lundi et jeudi, 6 h 40). On pourra monter ensuite si la limite d'usage tient.
- Q: Que montrer ? → A : seulement ce qui concerne Madame Cho. Le texte pour Youngmi est écrit à part du compte
  rendu fait à Olivier ; les lignes techniques (veille des sources, registre, connecteurs) n'y figurent pas.
- Q: Youngmi le voit-elle bien dans l'accueil de la gestion ? → A : oui, en haut de « Aujourd'hui » (confirmé par Olivier).
- Q: Règle générale (R-11) ? → A : oui : « tout agent qui s'adresse à Youngmi passe par ce bloc », à écrire au
  rulebook à la mise en service.
- Q: Quoi d'autre que les emails ? → A : banque en lecture seule (ce que le rapprochement de la gestion ne montre
  pas déjà), factures d'achat manquantes, tâches ouvertes de Youngmi, mais après deux semaines d'essai avec la
  lecture des emails seule (choix d'Olivier du 03/12, voir plus bas). Les échéances des obligations sont déjà dans la
  gestion (écran Obligations, mail du lundi) : pas de doublon.

### Choix faits à la relecture (03/12, validés par Olivier avec les choix de T012)

- « Plus tard » : le message revient le lendemain (et non « au passage suivant », qui pouvait ne jamais venir).
- Notification « N nouveaux messages » : case décochée au départ (comme « Paiement »), cochée si Youngmi la veut.
- Au plus 8 messages sur l'accueil ; administrateurs seulement ; 12 mois de conservation.

### Audit n° 14 (03/12, ChatGPT d'Olivier)

- Q: Que faire des 12 constats ? → A : « Tout corriger avant publication » (carte de décision d'Olivier).
- Choix de correction annoncés avec la carte : le script n'écrit plus les retours dans les lignes des agents ; il les
  AJOUTE à la fin d'un second onglet, « Assistant personnel (retours) » (C14-01, C14-02) ; les deux onglets gardent
  12 mois, comme la gestion, et le script y vide les textes (sans supprimer de ligne) après 12 mois et pour un client
  effacé (C14-03) ; « trop de messages sans réponse » met en attente au lieu de refuser (C14-05).

### Session 2026-12-10 (Olivier, pendant la mise en service)

- Q: L'assistant ne parle-t-il que des commandes, ou aussi de l'administratif, du marketing, de tout ce qui peut aider
  Youngmi ? → A : de tout ce qui concerne Madame Cho (R-46, écrite le jour même). Carte « Oui, les sujets dès
  maintenant » : deux sujets de plus, Administratif et Marketing (FR-024).
- Q: Quand une action demande d'aller sur un écran de la gestion, dans les mails ou le Drive, les messages ont-ils des
  liens qui font gagner du temps ? Et si l'assistant voit qu'une tâche est faite, le comprend-il sans que Youngmi le
  dise ? → A : carte « Oui, tout dans la même publication » : bouton qui dit où il mène, écran de la gestion dans le
  même onglet, quelques sites officiels permis (FR-025) ; l'agent qui voit lui-même qu'un point est réglé le marque
  « Fait » (FR-026). Les agents ne voient pas les données de la gestion : ce qui s'y traite est suivi par la gestion
  elle-même (FR-019).

### Choix d'Olivier (T012, 03/12, cartes de décision)

- Contrôles en plus : la lecture des emails d'abord ; banque en lecture seule, factures d'achat manquantes et tâches
  ouvertes de Youngmi après deux semaines d'essai (recommandation acceptée par « ok »).
- Récapitulatif du lundi : dans le bloc, en deux ou trois messages courts ; plus de brouillon de mail à envoyer.
- Coréen dans l'onglet : oui, exception à R-22 (texte coréen et mot de Youngmi), à écrire au rulebook avant l'allumage.
- Notification « N nouveaux messages » : case décochée ; Youngmi choisit à l'essai réel.
- Demande d'accès d'un client : à la main, au cas par cas (les messages restent hors de l'export automatique).
- Onglets : 12 mois, textes vidés par le script (sans supprimer de ligne), comme dans la gestion.

## Parcours

1. Le matin d'un passage, Youngmi ouvre la gestion. En haut de « Aujourd'hui », le bloc « Assistant personnel »
   montre les éléments nouveaux, chacun en une ou deux phrases, dans la langue de son écran.
2. Sous chaque élément elle touche « Fait », « À discuter » ou « Plus tard », et peut écrire un mot.
3. « À discuter » ouvre l'assistant de la gestion avec l'élément déjà posé : elle complète et envoie elle-même.
4. Ses réponses repartent vers l'onglet des retours. Au passage suivant, l'agent ne répète pas ce qui est fait,
   répond à ses mots dans un nouvel élément, et Olivier voit le tout dans les deux onglets.

## Exigences

Un « élément » de l'onglet devient un « message » dans la gestion (écrans, table `messages_personnel`).

### L'onglet (côté agents)

- **FR-001** Deux onglets réservés dans le Journal des emails. « Assistant personnel », celui des agents : une ligne
  par élément, ajoutée en bas ; A identifiant, B date (AAAA-MM-JJ), C sujet (Emails, Banque, Administratif,
  Obligations, Achats, Marketing, Tâches, Divers ; FR-024), D texte en français, E texte en coréen, F lien utile éventuel. « Assistant personnel (retours) »,
  celui du script seul, qui y AJOUTE une ligne à la fin pour chaque retour (audit n° 14, C14-01) : A identifiant,
  B date, C retour (« Transmis », « Refusé : » et la raison, « Ligne en double ignorée », Fait, À discuter, Plus tard),
  D mot de Youngmi, E qui a répondu, F numéro de la réponse.
- **FR-002** Seuls les agents inscrits au rulebook écrivent, et seulement des lignes de l'onglet des agents (A à F) ;
  jamais dans l'onglet des retours. La fiche de chaque agent dit ce qu'il dépose (rubrique « Écrit ») et qu'il lit les
  retours. Personne ne trie, n'insère ni ne supprime de ligne à la main : les deux onglets sont protégés en mode
  « avertissement » à la mise en service.
- **FR-003** Un élément ne parle que de Madame Cho. Jamais de secret (mot de passe, code, clé), jamais de donnée de
  santé ni d'allergie d'un client nommé, jamais de ligne technique du système d'IA. Un nom de client n'y figure que s'il
  est utile à l'action, en lettres latines dans les deux langues.
- **FR-004** Un élément ne demande jamais d'envoyer un email à la place de Youngmi et n'en envoie aucun (R-01).
- **FR-020** Identifiant : 3 à 40 lettres, chiffres, points, tirets (forme conseillée `AG01-AAAAMMJJ-NN`), unique ;
  texte de 400 caractères au plus par langue (la gestion en garde 600 et coupe le reste avec « … ») ; un lien Gmail
  n'est qu'une recherche (de:, objet:), jamais l'identifiant d'un mail. Une ligne dite « Transmis » ou « Refusé » dans
  les retours ne repart jamais : pour corriger un message, l'agent en écrit un nouveau, avec un nouvel identifiant.

### Le script (pont)

- **FR-005** Le script de contact@ (toutes les 5 minutes) lit les lignes de l'onglet des agents qui n'ont encore ni
  « Transmis » ni « Refusé » dans les retours, et les envoie à la gestion avec la clé déjà en place ; la gestion ne prend
  chaque identifiant qu'une fois. Deux lignes avec le même identifiant : la première compte, le double est signalé une
  fois dans les retours. Gestion pleine (FR-021) : la gestion répond « en attente », le script ne note rien et renvoie
  la ligne au passage suivant (audit n° 14, C14-05).
- **FR-006** Le script demande à la gestion les réponses nouvelles, les AJOUTE à la fin de l'onglet des retours, puis
  les accuse avec leur numéro : une réponse changée entre-temps repart au passage suivant ; une réponse déjà écrite
  (même identifiant, même numéro) n'est pas recopiée. Aucun retour ne dépend d'un numéro de ligne : un tri ou une
  suppression faite à la main ne peut pas envoyer une réponse sur un autre message, et une réponse dont la ligne de
  l'agent a disparu n'est pas perdue (C14-01, C14-02). Le script n'ouvre que ce classeur (propriété CLASSEUR_PERSONNEL),
  n'y touche que ces deux onglets, écrit tout comme du texte (jamais une formule), avec son propre verrou ; ses
  identifiants sont rangés de façon qu'aucun nom (« constructor », « toString ») ne passe pour un doublon (C14-10).
- **FR-007** Le script ne passe plus : « Dernier passage complet » n'est noté qu'au bout du cycle (plus rien à écrire
  dans les onglets, ou accusé reçu) ; alerte dans Paramètres quand aucun passage complet n'a eu lieu depuis 3 h, ou
  qu'une réponse attend d'être écrite dans les retours depuis 3 h (C14-06) ; sur l'accueil des administrateurs après
  24 h (sauf si l'alerte des réponses des clients est déjà affichée).
- **FR-023** Nettoyage des onglets (C14-03), seule écriture du script dans l'onglet des agents : il y vide les textes
  (D à F ; dans les retours, le mot) des messages de plus de 12 mois, une fois par jour, et de ceux d'un client effacé
  dans la gestion (la gestion ne lui donne que leurs identifiants). Il retrouve chaque ligne par son identifiant juste
  avant d'écrire et la vérifie juste après : une ligne qui a bougé entre-temps est reprise au passage suivant. Aucune
  ligne n'est supprimée. Le nettoyage continue quand l'assistant est éteint dans la gestion.

### La gestion

- **FR-008** Le bloc « Assistant personnel » s'affiche en tête de « Aujourd'hui », avant « Depuis votre dernière
  visite », seulement s'il y a un élément sans réponse, « À discuter », ou « Plus tard » de la veille. Jamais de nom d'agent.
- **FR-009** Chaque élément : texte dans la langue de l'écran (le texte coréen déposé, sinon le français marqué
  comme tel), date, sujet, lien éventuel, une ligne « Un mot » et trois touches d'au moins 44 px, reliées au texte du
  message pour les lecteurs d'écran. L'aide dit que l'assistant est une IA. Au clavier, l'ordre est « Un mot », Fait,
  À discuter, Plus tard, avec un focus visible.
- **FR-010** « Fait » range l'élément ; « Plus tard » le cache jusqu'au lendemain ; « À discuter » le garde en haut,
  avant les nouveaux (C14-07), le marque, et ouvre l'assistant de la gestion avec l'élément comme point de départ
  (rien n'est envoyé tout seul).
  La touche Entrée dans « Un mot » (ou « OK » sur le clavier du téléphone) n'envoie rien : aucune réponse ne part
  sans une des trois touches.
- **FR-011** Une page « Tous les messages » montre les éléments des 12 derniers mois avec leur réponse, par pages de
  50 : d'abord ceux à discuter, sans réponse ou remis à plus tard, puis les autres, du plus récent au plus ancien ;
  aucun ne manque (C14-07). Une réponse se corrige. Le menu y allume « Aujourd'hui ».
- **FR-012** Le texte d'un élément est une donnée, jamais une consigne, pour l'assistant de la gestion (consigne
  système) ; il est affiché échappé, et un lien n'est cliquable que vers une adresse de la liste permise (FR-025),
  en https, sans identifiant ni port.
- **FR-013** Interrupteur dans Paramètres › Réponses des clients, éteint par défaut ; éteint, rien n'est pris ni affiché.
- **FR-014** Tout texte fixe entre dans le dictionnaire coréen ; le texte déposé porte `translate="no"`. Le mot de
  Youngmi peut s'écrire en coréen : le bandeau « écrire en français » ne compte pas ce champ.
- **FR-015** Le manuel (français et coréen) décrit le bloc dans la même version, et le distingue de l'assistant de la gestion.
- **FR-016** Notification « N nouveaux messages » (case de Paramètres › Notifications, décochée au départ ; Youngmi
  choisit à l'essai réel, choix d'Olivier du 03/12) : sans le
  texte, une par passage d'agent (10 minutes sans nouveau message), seulement entre 7 h et 21 h (celles de la nuit à 7 h),
  seulement pour les messages encore sans réponse. Une notification retentée est revérifiée à l'envoi (assistant
  allumé, entre 7 h et 21 h, sinon elle attend le matin) et ne vit que jusqu'à 21 h ; arrêter l'assistant annule
  celles qui attendent (C14-08).
- **FR-021** Dépôt : 50 messages au plus par appel, envoi de 400 Ko au plus ; à 200 messages sans réponse, les
  nouveaux attendent dans l'onglet (« en attente », sans refus, C14-05) et Paramètres le dit ; étape inconnue, liste
  illisible : refus 400 ; mauvaise clé : 403, blocage après trop d'échecs (même garde que les réponses des clients et
  le répertoire).
- **FR-022** Un client effacé (RGPD ou fin de conservation) : son nom, son entreprise, son email (aussi sous sa forme
  écrite dans un lien) et son téléphone (quelle que soit son écriture : espaces, points, tirets, +33, 0033) sont
  retirés des messages et du mot ; le lien d'un message qui le cite est vidé (une recherche Gmail peut porter son
  adresse) (C14-03). Les identifiants de ces messages vont au script, qui vide leurs textes dans les deux onglets au
  passage suivant (FR-023) ; Paramètres montre les effacements qui attendent. La tâche de nuit efface de la gestion les
  messages de plus de 12 mois.

- **FR-024** Sujets « Administratif » et « Marketing » (choix d'Olivier du 10/12) : l'assistant parle de tout ce qui
  peut aider Youngmi pour Madame Cho. La colonne C accepte aussi « Admin » ; un sujet inconnu reste « Divers ».
  Libellés coréens : 행정, 마케팅.
- **FR-025** Liens (choix d'Olivier du 10/12) : le bouton dit où il mène (« Ouvrir dans Gmail », « Ouvrir dans le
  Drive », « Ouvrir le document », « Ouvrir dans Qonto », « Ouvrir dans la gestion », « Ouvrir la page du site »,
  « Ouvrir sur impots.gouv.fr »…), en français et en coréen. Un écran de la gestion (madamecho.com/gestion/…) s'ouvre
  dans le même onglet, par son seul chemin (avec ou sans www, la session suit) ; le reste dans un nouvel onglet, sans
  référent. Adresses permises, exactes (jamais « tout sous-domaine ») : docs.google.com, drive.google.com,
  mail.google.com, app.qonto.com, madamecho.com et www.madamecho.com ; www.impots.gouv.fr, cfspro.impots.gouv.fr,
  www.urssaf.fr, www.net-entreprises.fr, entreprendre.service-public.fr, www.service-public.fr ; business.google.com,
  www.instagram.com, app.brevo.com, dashboard.stripe.com. Jamais checkout.stripe.com ni buy.stripe.com (payer un
  inconnu), www.google.com/url ni l.instagram.com (renvoi vers n'importe où). Pour Gmail, une recherche (de:, objet:).
- **FR-026** Clôture par l'assistant (choix d'Olivier du 10/12) : un agent qui voit lui-même qu'un point est réglé
  (un mail parti, une facture rangée, un paiement arrivé) ajoute une ligne d'identifiant « X.fait » (X : le message,
  35 caractères au plus), avec en D et E ce qu'il a vu. La gestion passe X à « Fait », par « Assistant personnel »,
  avec ce texte, montré dans « Tous les messages » (« L'assistant personnel a vu que c'est fait : … ») ; X quitte
  l'accueil ; sa réponse repart vers les retours comme les autres (qui : Assistant personnel), le mot de Youngmi
  gardé. Youngmi garde la main : une autre touche change la réponse. Jamais pour un message « À discuter » (refus :
  « Youngmi veut en discuter : elle le clôt elle-même ») ; un message déjà « Fait » ne change pas ; un message inconnu
  est refusé, sauf gestion pleine (la ligne attend avec lui). Rien d'autre ne change. Le script de contact@ n'a pas à
  changer : la ligne passe comme les autres. Un client effacé l'est aussi de ce texte, et la ligne « X.fait » est
  vidée dans l'onglet (FR-022, FR-023).

### Les agents

- **FR-017** La lecture des emails passe à trois fois par semaine (lundi, mercredi, vendredi). Le récapitulatif
  hebdomadaire pour Youngmi (aujourd'hui un brouillon de mail chez Olivier, le lundi) passe dans le bloc, en deux ou
  trois messages courts, selon la règle générale ; plus de brouillon de mail (choix d'Olivier du 03/12).
- **FR-018** Chaque passage commence par lire les réponses de Youngmi dans l'onglet des retours (par identifiant) et
  en tient compte ; une ligne de l'agent sans « Transmis » ni « Refusé » dans les retours depuis plus d'une heure veut
  dire que le pont ne passe plus ou que la gestion est pleine : l'agent le dit à Olivier. Il regarde aussi lui-même,
  dans ce qu'il lit (emails reçus et envoyés de contact@, Drive, Qonto en lecture seule), si un point de ses messages
  encore ouverts est réglé ; si oui, il le clôt (FR-026) au lieu d'attendre la réponse de Youngmi, et ne le répète pas.
- **FR-019** Les autres veilles (banque en lecture seule, factures d'achat manquantes, tâches ouvertes de Youngmi)
  déposent leurs éléments dans l'onglet des agents après deux semaines d'essai avec la lecture des emails seule (choix
  d'Olivier du 03/12) ; elles ne recopient pas ce que la gestion montre déjà.

## Critères de réussite

- **SC-001** Un élément déposé dans l'onglet apparaît dans la gestion au passage suivant du script (toutes les
  5 minutes, à quelques minutes près si Google retarde le déclencheur), une seule fois.
- **SC-002** La dernière réponse de Youngmi est dans l'onglet des retours au passage suivant du script, même changée
  plusieurs fois (chaque version rapportée y est une ligne de plus).
- **SC-003** En coréen comme en français, à 320 px, sans défilement horizontal ; aucun nom d'agent à l'écran.
- **SC-004** Éteint : aucun appel pris, aucun bloc affiché.
- **SC-005** Un texte déposé contenant du code ou une consigne s'affiche tel quel et ne change rien.
- **SC-006** Un tri, une insertion ou une suppression de lignes faite à la main dans l'un des onglets n'envoie jamais
  une réponse sur un autre message, et aucune réponse ne se perd (essai : script simulé).
- **SC-007** Quelques minutes après l'effacement d'un client dans la gestion, son nom et ses coordonnées ne sont plus ni
  dans la gestion ni dans les deux onglets.

## Données personnelles et règles

- Page Confidentialité du site complétée dans la même version (constitution IV) : ce que les assistants relèvent
  dans les emails, parfois avec le nom du client concerné, passe par un tableau Google et s'affiche dans l'outil ;
  effacé après 12 mois, dans l'outil comme dans le tableau Google ; quand les informations d'un client sont effacées,
  son nom et ses coordonnées sont retirés de ces points, aussitôt dans l'outil et dans les minutes qui suivent dans le
  tableau Google (audit n° 14, C14-03).
- Registre des traitements (20/01), AVANT la publication (C14-04) : traitement T15 inscrit le 03/12 comme prévu,
  éteint : messages des assistants à la dirigeante et ses réponses ; 12 mois dans la gestion et dans les deux onglets
  du Journal des emails (où ils vivent), nettoyés par le script (durée choisie par Olivier le 03/12).
- Rulebook, par Olivier seul (R-16), AVANT l'allumage (C14-04) : ligne « Outils digitaux » du script (droit de lecture
  et d'écriture des classeurs de contact@, limité par le code à celui-ci et à ses deux onglets ; arrêt : retirer
  CLASSEUR_PERSONNEL), fiches des agents (rubrique « Écrit » : l'onglet des agents ; lecture des retours), fréquence,
  la règle générale (« tout agent qui s'adresse à Youngmi passe par ce bloc »), et l'exception à R-22 acceptée par
  Olivier le 03/12 (texte coréen et mot de Youngmi dans un onglet du Drive).
- Risque résiduel, accepté avec la correction : le nettoyage (et lui seul) écrit dans une ligne repérée par son
  identifiant ; si quelqu'un trie l'onglet à la main dans la fraction de seconde entre la lecture et l'écriture, le
  texte d'un autre message peut être vidé dans l'onglet (la gestion garde le sien). L'écart est vu juste après
  l'écriture et le nettoyage voulu est repris ; la protection « avertissement » des onglets rend ce cas très improbable.
- Cloisonnement (R-41) : rien d'autre que Madame Cho. Boîte personnelle de Youngmi jamais touchée (R-05).
- Banque : lecture seule (R-24).

## Hors périmètre

- Réponse immédiate d'un agent planifié (il répond au passage suivant ; l'échange immédiat se fait avec
  l'assistant de la gestion).
- Envoi d'emails, modification de données de la gestion par un agent.
- Messages de l'assistant personnel dans l'export des données d'un client (demande d'accès) : comme les
  conversations de l'assistant de la gestion, ils n'y sont pas ; les chercher par le nom ramènerait aussi ceux
  d'homonymes (d'autres clients). Une demande est traitée à la main, au cas par cas, par une recherche encadrée dans
  la gestion et les onglets (choix d'Olivier du 03/12) ; les noms en sont effacés avec le client.
