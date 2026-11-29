# Feature Specification: Notifications de la gestion sur le téléphone et la tablette

**Feature Branch**: `008-notifications-push` (branche de travail `claude/project-thread-mhg531`)

**Created**: 2026-11-29

**Status**: Codée et essayée sur la branche (2026-11-29) ; non publiée

**Input**: Fil « Notifier la gestion sur téléphone et tablette » du 29/11/2026. Olivier : « Nouveau fil
notification appli téléphone et tablette », puis ses réponses aux quatre questions : « 1 tout 2 oui s25
chrome et la tablette est android 3 youngmi seule 4 oui même fermée ».

Ce dépôt est public : cette spécification ne contient aucune donnée privée (ni client, ni montant
réel, ni clé). Les abonnements des appareils et les clés vivent dans la base de la gestion seulement.

## Point de départ (version en ligne 46ea98e)

- La gestion est installable sur l'écran d'accueil (`gestion/gestion.webmanifest`, icônes 192 et 512),
  mais elle n'a pas de service worker : elle ne peut rien recevoir quand elle est fermée.
- Le carillon (version 3274bb8, 12/11) sonne seulement quand la gestion est ouverte : `gestion.js`
  demande `?p=nouvelles` toutes les 30 s, pour les commandes des canaux `site` et `qr`. Écran éteint ou
  appli fermée, Youngmi ne l'apprend qu'à la réouverture.

## Clarifications

### Session 2026-11-29 (Olivier)

- Q: Quels événements ? → A : tous : nouvelle demande ou commande du site (et du QR code), réponse d'un
  client par mail, paiement en ligne reçu, rappels de retrait à envoyer.
- Q: Quels appareils ? → A : le Galaxy S25 de Youngmi avec Chrome, et une tablette Android (Chrome).
  Pas d'iPhone ni d'iPad.
- Q: Qui reçoit ? → A : Youngmi seule.
- Q: Même quand la gestion est fermée ? → A : oui : une vraie notification du téléphone.
- Q: Le service d'envoi de Google (gratuit, message chiffré) comme nouveau destinataire technique ?
  → A : oui (« 1 ok »), avec sa ligne dans « Outils digitaux » (R-20) et au registre des traitements.
- Q: Rappels de retrait : une notification par jour à 18 h ? → A : oui (« 2 ok »).
- Q: Texte discret sur l'écran verrouillé (type d'événement et référence, sans nom ni montant) ?
  → A : oui (« 3 ok »).

## User Scenarios & Testing *(mandatory)*

### User Story 1 - Youngmi est prévenue d'une nouvelle demande, gestion fermée (Priority: P1)

Un client envoie une demande depuis « Ma demande » (ou le QR code). Moins d'une minute après, le
téléphone et la tablette de Youngmi affichent une notification « Nouvelle demande » avec le son
habituel des notifications Android, même si la gestion est fermée et l'écran éteint. En la touchant,
la gestion s'ouvre sur cette commande.

**Why this priority**: c'est la demande d'origine : chaque commande est une bonne nouvelle, et une
demande vue tard est une vente qui peut partir ailleurs.

**Independent Test**: abonner un appareil d'essai, fermer la gestion, envoyer une demande fictive
depuis le formulaire : la notification arrive, et la toucher ouvre la bonne commande.

**Acceptance Scenarios**:

1. **Given** le téléphone est abonné et la gestion fermée, **When** une demande arrive par le site,
   **Then** une notification « Nouvelle demande » s'affiche en moins d'une minute.
2. **Given** une notification reçue, **When** Youngmi la touche, **Then** la gestion s'ouvre sur la
   commande (ou sur l'écran de connexion, puis sur la commande, si la session a expiré).
3. **Given** deux appareils abonnés, **When** une demande arrive, **Then** les deux la reçoivent ; quand
   Youngmi ouvre la commande sur l'un, la notification reste sur l'autre jusqu'à ce qu'elle l'efface
   (pas de synchronisation, choix de simplicité).
4. **Given** une commande saisie à la main dans la gestion, **When** elle est enregistrée, **Then** aucune
   notification ne part (comme le carillon).

---

### User Story 2 - Les autres événements (Priority: P1)

Mêmes notifications pour : une réponse d'un client par mail rangée dans les Échanges ; un paiement en
ligne reçu (commande payée, ou paiement « à vérifier ») ; les rappels de retrait à envoyer.

**Acceptance Scenarios**:

1. **Given** le script « Réponses des clients » range un mail de client, **Then** une notification
   « Réponse de client » ouvre les Échanges de la commande (ou « Réponses à ranger » si le mail n'a pas
   pu être rattaché).
2. **Given** Qonto signale un paiement payé, **Then** une notification « Paiement reçu » ouvre la commande ;
   si le paiement est « à vérifier », le texte le dit (« Paiement à vérifier »).
3. **Given** il y a des rappels de retrait à envoyer pour demain, **Then** une seule notification par jour,
   entre l'heure choisie et l'heure suivante (18 h – 19 h par défaut), dit « 3 rappels de retrait à envoyer » et ouvre
   Aujourd'hui. Elle compte les retraits de demain ; ceux d'aujourd'hui restent dans l'écran Aujourd'hui (audit n° 12, C12-14).
   Rien ne part s'il n'y en a aucun.

---

### User Story 3 - Youngmi abonne ses appareils et choisit ce qui sonne (Priority: P1)

Dans la gestion, page **Paramètres**, bloc **Notifications** (à côté du bloc « Son »), Youngmi touche
« Recevoir les notifications sur cet appareil ». Chrome demande l'autorisation ; elle touche
« Autoriser ». Le bloc liste ses appareils abonnés (nom proposé : « Galaxy S25 », « Tablette »,
modifiable), avec « Envoyer une notification d'essai » et « Retirer cet appareil ». Quatre cases
choisissent les événements (toutes cochées par défaut), et une heure pour les rappels de retrait.

**Acceptance Scenarios**:

1. **Given** Youngmi est connectée sur son téléphone, **When** elle s'abonne, **Then** l'appareil apparaît
   dans la liste et une notification d'essai arrive.
2. **Given** Chrome a refusé l'autorisation, **Then** le bloc explique où la redonner, outil et endroit
   exacts : Chrome › menu ⋮ › Paramètres › Paramètres des sites › Notifications › madamecho.com.
3. **Given** un autre compte (celui d'Olivier) est connecté, **Then** le bloc Notifications n'est pas
   proposé (Youngmi seule, décision du 29/11).
4. **Given** un appareil n'est plus joignable (Chrome désinstallé, autorisation retirée), **Then** la
   gestion le retire d'elle-même au premier échec définitif (réponse 404 ou 410 du service d'envoi).

---

### User Story 4 - Rien de privé ne passe par Google en clair (Priority: P1)

Le contenu de chaque notification est chiffré de bout en bout (norme Web Push, RFC 8291) : le service
d'envoi de Chrome (Google) transporte un message illisible pour lui. Le texte affiché reste court :
le type d'événement et la référence de la commande, sans nom de client, sans montant, sans contenu de
mail (l'écran verrouillé peut être vu par d'autres).

## Requirements *(mandatory)*

### Functional Requirements

- **FR-001** : La gestion a un service worker (`gestion/sw.js`, portée `/gestion/`) qui reçoit les
  notifications et ouvre la bonne page au toucher. Il ne met rien en cache (la gestion reste en ligne
  seulement, comme aujourd'hui).
- **FR-002** : Envoi par Web Push avec clés VAPID. La gestion crée sa paire de clés elle-même au premier
  abonnement et la garde dans sa base (jamais dans le dépôt). Le contenu est chiffré (aes128gcm, RFC
  8291) avec les fonctions PHP déjà présentes (OpenSSL, cURL) : aucune bibliothèque ajoutée. Seule l'adresse
  d'envoi de Google (`fcm.googleapis.com`, HTTPS, port normal) est acceptée, à l'abonnement et à chaque envoi ;
  le sujet vu par Google est opaque (sans numéro de commande) (audit n° 12, C12-01, C12-03, C12-09).
- **FR-003** : Événements et déclencheurs :
  - nouvelle demande ou commande des canaux `site` et `qr` : à l'enregistrement par `ma-demande/envoyer.php` ;
  - réponse de client : quand `reponse_ranger()` range un nouveau mail ;
  - paiement reçu ou à vérifier : quand la notification de Qonto ou la tâche horaire constate le paiement ;
  - rappels de retrait : une fois par jour, par la tâche horaire, à la première exécution après l'heure
    choisie, s'il y a au moins un rappel à envoyer.
- **FR-004** : L'envoi ne bloque ni ne fait échouer l'action qui le déclenche : délai court (5 s), erreur
  notée au journal. Une notification qui n'a pas pu partir est retentée par la tâche horaire, puis
  abandonnée au bout de 24 heures ; sa durée de vie chez Google est ce qui reste de ces 24 heures (le soir même
  pour les rappels). Chaque ligne est réservée avant l'envoi : deux traitements ne l'envoient pas deux fois. La file
  est vidée après 7 jours, même éteint (audit n° 12, C12-05, C12-13).
- **FR-005** : Les notifications d'un même événement sont regroupées (étiquette par commande) : une
  seconde notification sur la même commande remplace la première au lieu de s'empiler.
- **FR-006** : Texte de la notification dans la langue du compte de Youngmi (français ou coréen) ; tout
  nouveau texte entre dans `coreen.php`.
- **FR-007** : Seul le compte de Youngmi (contact@madamecho.com) peut abonner un appareil ; chaque abonnement est rattaché à son
  compte et supprimé si le compte est désactivé ; à l'envoi, le compte est revérifié (audit n° 12, C12-04).
- **FR-008** : Le carillon reste tel quel quand la gestion est ouverte ; la notification ne double pas le
  son quand la gestion est déjà au premier plan sur cet appareil et confirme qu'elle signale la nouvelle demande
  (bandeau et son allumés) ; sinon (page de connexion, son coupé) la notification s'affiche (audit n° 12, C12-10).
- **FR-009** : Le manuel (FR/KO, Paramètres) et « Quoi de neuf » décrivent le bloc Notifications, pas à
  pas, outil, page et endroit exacts ; il dit aussi que l'iPhone et l'iPad ne sont pas prévus.
- **FR-010** : Un interrupteur général dans Paramètres, éteint à la publication, comme pour le paiement
  en ligne : rien ne part tant qu'Olivier ou Youngmi ne l'allume. L'interrupteur et les cases sont revérifiés à
  chaque envoi ; éteindre ou décocher annule ce qui attend (seul l'essai part éteint). La case « Paiement » est
  décochée par défaut jusqu'à l'allumage du paiement en ligne (remarque d'Olivier, 29/11) (audit n° 12, C12-02).

### Key Entities

- **Abonnement d'appareil** : compte, nom de l'appareil, adresse d'envoi (endpoint), clés publiques de
  l'appareil, date de création, dernier envoi réussi, dernier échec.
- **Notification à envoyer** : événement, commande (facultative), texte, date de création, essais, état.
- **Réglages** : interrupteur général, cases par événement, heure des rappels, clés VAPID.

## Données personnelles et services

- **Nouveau destinataire technique** : le service d'envoi de Chrome (Firebase Cloud Messaging, Google),
  gratuit. Il ne reçoit qu'un message chiffré et l'adresse de l'appareil. Décision d'Olivier du
  29/11/2026 : accepté. Selon la constitution (V et IV), la ligne dans « Outils digitaux » (R-20) et la
  ligne au registre des traitements (20/01) s'écrivent dans la même version que le code. La page Confidentialité du site ne change pas : aucune donnée
  de client n'est transmise en clair.
- **Durées** : abonnement supprimé au retrait de l'appareil ou au premier échec définitif ; notifications
  à envoyer effacées après 7 jours.

## Success Criteria *(mandatory)*

- **SC-001** : sur le Galaxy S25 et la tablette, gestion fermée et écran éteint, une demande d'essai
  produit une notification en moins d'une minute, dans 10 essais sur 10.
- **SC-002** : toucher la notification ouvre la bonne page dans 100 % des essais.
- **SC-003** : aucune notification ne contient de nom, montant ou extrait de mail (vérifié sur les
  quatre événements, en français et en coréen).
- **SC-004** : une panne du service d'envoi n'empêche jamais une demande d'être enregistrée.

## Assumptions

- Chrome sur Android reçoit les notifications Web Push gestion fermée, si l'autorisation est donnée et
  que l'économiseur de batterie de Samsung n'endort pas Chrome. Le manuel dit où le vérifier :
  Paramètres du téléphone › Applications › Chrome › Batterie › « Non restreinte ».
- L'hébergement OVH autorise les appels sortants en HTTPS (déjà le cas pour Qonto et Matomo).
- Les messages Instagram et Facebook (spécification 005, non codée) ne font pas partie de cette version ;
  ils pourront s'ajouter comme cinquième événement.

## Hors champ

- iPhone, iPad, ordinateur (possibles plus tard, non demandés).
- Notifications au compte d'Olivier.
- Fonctionnement hors ligne de la gestion.
