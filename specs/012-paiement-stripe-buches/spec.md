# Feature Specification: Stripe pour le paiement direct, bûches payées dès la réservation

*Avenant du 2026-12-09 : tous les gâteaux de la carte se réservent en payant sur le site, et le bouton « Payer en ligne »
du mail de confirmation revient (voir la session de clarification du 2026-12-09, FR-008 à FR-013, FR-017 et l'User Story 4).
Audit n° 16 du 2026-12-09 : la page « Payer » du bouton du mail est corrigée (FR-017, FR-022, User Story 4, cas limites).*

**Feature Branch**: `012-paiement-stripe-buches` (branche de travail `claude/project-thread-na63tp`)

**Created**: 2026-12-07 · **Updated**: 2026-12-09

**Status**: Publié éteint le 2026-12-09 (6375a80 à 01:10, puis 9a46ebc à 01:27 avec les corrections
de l'audit n° 15) ; clé limitée et secret des notifications collés dans la gestion par Olivier
(01:15 et 01:17) ; « Réserver et payer » allumé par Olivier à 01:37 (100 bûches par jour) ; essai
réel d'Olivier réussi à 01:51 (une bûche, 42 €, un seul mail, commande ensuite annulée et à
rembourser par Youngmi dans Stripe). Avenant du 2026-12-09 (gâteaux de la carte, bouton du mail,
corrections de l'essai réel) publié le 2026-12-09 à 02:26 (211d61e), bouton du mail éteint jusqu'à
l'audit n° 16. Audit n° 16 rendu le 2026-12-09 (7 constats, tous justes) ; décision d'Olivier (03:01) :
« Tout corriger, bouton éteint » ; corrigé sur la branche (374936d), essais repassés (gestion
202/202, site 37/37, écrans FR/KO 60/60), à publier sur le feu vert d'Olivier (R-19) ; le bouton du
mail reste éteint jusqu'à sa décision.

**Input**: Décision d'Olivier du 2026-12-07, 19:27 (fil « Payer les bûches en ligne avec Stripe ») :
« on part sur stripe alors uniquement pour le paiement direct, on garde Qonto sur le reste
(facturation, tap to pay). Pour les bûches on part sur un paiement direct dès la réservation, pas
besoin d'échange de confirmation (juste pour les bûches). Peux-tu préparer ? » Contexte : les liens
de paiement de Qonto ne sont toujours pas ouverts le 2026-12-07 (spécification 006, publiée éteinte
le 2026-11-28) ; objectif d'allumage le mercredi 9 ou le jeudi 10 décembre 2026.

Cette spécification est un **avenant à la spécification 006** : tout ce que la 006 décrit reste vrai
(places retenues, suivi, reçu, « à vérifier », remboursement, statistiques), sauf ce qui est écrit
ici. Les décisions du 2026-11-27 (plus d'acompte, commande payée sur le site confirmée sans Youngmi,
rien gardé à l'annulation, reçu automatique) restent.

## Clarifications

### Session 2026-12-07 (Olivier, lecture annoncée à 19:40 et pas contredite)

- Q: Qonto garde-t-il un rôle dans le paiement en ligne ? → A : non. Stripe remplace les liens de
  paiement de Qonto dans le code de la 006 ; Qonto redevient strictement en lecture seule
  (facturation, Tap to Pay, rapprochement), sans aucune portée d'écriture.
- Q: Qu'est-ce qui se paie dès la réservation ? → A : la bûche seulement (*élargi le 2026-12-09 aux
  gâteaux de la carte : voir plus bas*). Un panier fait seulement
  de bûches, quand l'interrupteur est allumé, se réserve en payant en ligne (carte, Apple Pay,
  Google Pay) ; la commande est confirmée sans Youngmi et le reçu part tout seul.
- Q: Un panier qui mêle une bûche et un autre gâteau ? → A : une demande classique (proposition,
  puis confirmation par Youngmi). *Remplacé le 2026-12-09 : voir plus bas.*
- Q: Les autres gâteaux ? → A : rien ne change pour eux. « Commander et payer » (temps 2 de la 006)
  ne leur est plus proposé. *Remplacé le 2026-12-09 : voir plus bas.*
- Q: Le bouton « Payer en ligne » du mail de confirmation (temps 1 de la 006) ? → A : éteint jusqu'à
  après Noël ; une spécification suivante le reprendra avec Stripe. *Remplacé le 2026-12-09 : voir
  plus bas.*

### Session 2026-12-08 et 2026-12-09 (Youngmi par mail, Olivier dans le fil)

- Q: Combien de bûches au plus par jour de retrait ? → A : 100 (Youngmi, 2026-12-08 : « même 100 »),
  les deux bûches ensemble.
- Q: Une bûche commandée par téléphone ? → A : oui, payée par virement avant le retrait ; les bûches
  se paient toujours d'avance (Youngmi, 2026-12-08). Une bûche dans une demande avec un autre gâteau
  suit la même règle : virement avant le retrait (lecture de Claude, soumise à Olivier). La gestion ne
  l'impose pas : Conditions (article 5), Questions et mode d'emploi le disent.
- Q: Quelles bûches ? → A : la bûche exotique et la bûche chocolat-noisette (publiée le 2026-12-09),
  toutes deux marquées `paiement_direct`.
- Q: Comment parler de Stripe ? → A : « paiements en ligne », pas seulement les bûches (Olivier,
  2026-12-09 00:09).

### Session 2026-12-09, après l'essai réel (Olivier, 01:39 à 01:57)

- Q: Les autres gâteaux et le bouton du mail ? → A : « finalement on fait tout ce qu'on avait dit »,
  « maintenant » (01:42) : les décisions des 2026-11-21 et 2026-11-27 (spécification 006) reviennent,
  avec Stripe.
- Q: Quels gâteaux se réservent en payant sur le site ? → A : tous ceux de la carte dont la fiche
  donne les allergènes et la conservation, sans personnalisation, pour un particulier, à partir du
  minimum. Sans bûche, le client choisit : « Réserver et payer », ou « Envoyer ma demande, sans
  engagement » (réponse de Madame Cho sous 24 heures). Avec une bûche, il réserve seulement en
  payant. Le nombre au plus par jour ne compte que les bûches.
- Q: Une bûche dans un panier qui ne peut pas se payer en ligne (personnalisation, gâteau sans
  allergènes) ? → A : une demande, comme avant ; la page dit que la bûche se paie d'avance, avant le
  retrait, et le mail de confirmation le redit (en ligne par le bouton, ou par virement).
- Q: Le bouton « Payer en ligne » du mail de confirmation ? → A : il revient (temps 1), avec Stripe :
  un lien fixe, qui ouvre une page de paiement neuve quand le client le touche, au prix du moment ;
  une case dans Paramètres l'allume, à part de « Réserver et payer ».
- Q: Après l'essai réel ? → A : la référence du paiement en petit et en gris sous la ligne du reçu ;
  le prix payé devient le prix final de la commande (plus « pas encore fixé ») ; la ligne de la
  référence s'appelle « Stripe », pas « Qonto » ; mode d'emploi de la gestion et spécifications à
  jour, et l'assistant lit cette spécification (demandes d'Olivier, 01:52 à 01:57).

### Session 2026-12-09, audit n° 16 (Olivier, 03:01)

- Q: Que faire des 7 constats de l'audit n° 16 (bouton « Payer en ligne » du mail, version 211d61e) ?
  → A : « Tout corriger, bouton éteint » : les 7 dans une seule version, textes du site compris, tous
  les essais repassés, puis le feu vert d'Olivier pour publier ; le bouton du mail reste éteint
  jusqu'à sa décision. Consignes de l'audit gardées : jamais changer le sel de toute la gestion pour
  révoquer un lien, jamais imposer un compte client, ne pas élargir la politique de sécurité du site
  sans besoin.

### Session 2026-12-09, offre Duo de bûches (Youngmi par mail à 09:35, Olivier dans le fil à 09:39)

- Demande de Youngmi : « Offre Duo de bûches » affichée sur le site. 2 bûches de 5–6 personnes :
  78 € au lieu de 84 € ; 1 bûche de 5–6 + 1 bûche de 7–8 personnes : 88 € au lieu de 96 € ; 2 bûches
  de 7–8 personnes : 98 € au lieu de 108 €. Une seule règle donne les trois tarifs : 3 € de moins
  par bûche de 18 cm et 5 € de moins par bûche de 24 cm, dès qu'elles vont par deux.
- Quatre points tranchés par Olivier (« oui aux 4 ») : 1) les parfums se mélangent ; 2) la remise va
  par paire (4 bûches : 2 duos ; 3 bûches : 1 duo, et la bûche seule au plein tarif est celle dont
  la remise serait la plus petite) ; 3) l'offre vaut jusqu'à la dernière commande de bûches, le
  21 décembre ; 4) même remise pour une commande par téléphone payée par virement, notée par
  Youngmi dans la gestion.
- Audit par le ChatGPT d'Olivier demandé à la fin (P-26), avant toute publication (R-19).

### Session 2026-12-09, audit n° 17 de l'offre Duo (Olivier : « je te fais confiance sur la prise en compte des constats »)

- Six constats du ChatGPT d'Olivier, vérifiés un par un dans le code : cinq justes, corrigés avant
  toute publication ; le sixième (débordement des fiches à 320 et 390 px) ne se reproduit pas
  (mesures à 320, 390, 768 et 1024 px : aucun défilement de côté, l'encart tient dans l'écran).
- C17-01 (une modification sans rapport recalculait la remise avec l'offre du moment) : chaque
  commande garde sa propre règle (FR-023a). Choix fait pour Olivier : une commande sans règle
  (passée avant l'offre) ne la prend que si ses bûches sont commandées ou changées pendant l'offre ;
  une commande passée pendant l'offre garde sa règle après le 21 décembre, même avec une seule bûche
  (une deuxième bûche ajoutée plus tard forme un duo). Youngmi garde la main par le prix final.
- C17-02 (rien ne montrait l'effet de l'offre avant d'enregistrer) : aperçu du montant dans la
  gestion et sur la carte de l'assistant (FR-023c).
- C17-03 (ligne de l'offre cachée par une ligne HT) et C17-05 (chiffres par gâteau au plein tarif) :
  FR-023d.
- C17-04 (prix comparé à dire en clair, cas impair, date, téléphone) : l'encart, les Conditions de
  commande et les Questions le disent (FR-023b et FR-023d). Le prix comparé est celui des mêmes
  bûches achetées à l'unité, en vigueur, pas un ancien prix : l'audit ne retient pas la règle des
  30 jours des annonces de réduction de prix.

### Choix faits pour Olivier (à valider avec le code, P-26 puis R-19)

- Une bûche réservée sans paiement abouti (client qui abandonne, carte refusée) n'est pas réservée :
  à la fin de la place retenue, la page Stripe est fermée et la commande devient une demande
  ordinaire, comme dans la 006 (mail à Madame Cho, accusé de réception au client). Rien ne se perd,
  Youngmi peut rappeler le client.
- Si Stripe ne répond pas au moment de payer, rien n'est débité ni créé : la page le dit et la même
  demande peut partir sans payer, comme demande classique.
- Un nombre de bûches au plus par jour de retrait est obligatoire avant d'allumer (Youngmi le donne ;
  question posée le 2026-12-07) : sans Youngmi dans la boucle, c'est la seule garde contre trop de
  bûches un même jour.
- La bûche ne devient payable en ligne que si sa fiche donne ses allergènes et sa conservation :
  quand la commande se conclut en ligne, l'information obligatoire doit être lisible avant l'achat
  (règlement INCO 1169/2011, article 14, vente à distance).

## User Scenarios & Testing *(mandatory)*

### User Story 1 - Réserver et payer une bûche sur le site (Priority: P1)

Une cliente choisit une bûche de 24 cm, un jour et une plage libres. La page lui montre le
récapitulatif (bûche, prix TTC, jour et plage, annulation), la case des conditions et un seul
bouton, « Réserver et payer 54 € ». Elle paie sur la page de Stripe (carte ou Apple Pay), revient
sur madamecho.com : « Commande confirmée et payée ». Le mail de confirmation, qui vaut reçu, arrive.
Youngmi reçoit « Commande payée en ligne » et n'a rien à répondre.

**Why this priority**: c'est la demande d'Olivier, pour les bûches de Noël.

**Independent Test**: faux Stripe d'essai : panier d'une bûche, paiement, retour, commande
« Confirmée · Payé · En ligne », reçu au client, mail interne.

**Acceptance Scenarios**:

1. **Given** l'interrupteur allumé et une bûche seule au panier, **When** la cliente coche les
   conditions et touche « Réserver et payer », **Then** la place est retenue, la page de Stripe
   s'ouvre dans le même onglet, et aucun mail ne part encore.
2. **Given** le paiement réussi chez Stripe, **When** Stripe notifie la gestion ou que la cliente
   revient sur le site, **Then** la commande est « Confirmée · Payé · En ligne », la place est
   prise, le reçu part une seule fois et Youngmi reçoit le mail interne.
3. **Given** une bûche et un gâteau personnalisé au panier, **When** la cliente regarde la page,
   **Then** le bouton est « Envoyer ma demande » et une phrase dit que le paiement en ligne n'est pas
   proposé pour ce panier et que la bûche se paie d'avance, avant le retrait (avenant du 2026-12-09).
4. **Given** la cliente revient de Stripe sans payer, **When** la page s'affiche, **Then** elle dit
   que rien n'est payé, propose « Reprendre le paiement » et l'heure de fin de la place retenue.
5. **Given** un panier de gâteaux de la carte sans bûche, **When** la cliente regarde la page,
   **Then** elle a le choix : « Réserver et payer X € » (confirmée tout de suite) ou « Envoyer ma
   demande, sans engagement » (avenant du 2026-12-09).
6. **Given** une bûche et un autre gâteau de la carte, sans personnalisation, **When** la cliente
   regarde la page, **Then** seul « Réserver et payer » est proposé, pour tout le panier.

---

### User Story 2 - Youngmi met Stripe en place et règle les bûches (Priority: P1)

Youngmi ouvre le compte Stripe de Madame Cho, crée une clé limitée (un seul droit : Checkout
Sessions en écriture) et une destination de notifications vers la gestion, colle la clé et le
secret dans Paramètres › Paiement en ligne, donne le nombre de bûches au plus par jour, puis allume
« Réserver et payer les bûches ».

**Why this priority**: sans cela, rien ne s'allume.

**Independent Test**: clé de test refusée en ligne, clé secrète (sk_) refusée, clé vérifiée chez
Stripe à l'enregistrement, interrupteur qui ne s'allume pas sans clé, secret ou nombre par jour.

**Acceptance Scenarios**:

1. **Given** une clé « sk_live_… » collée, **When** Youngmi enregistre, **Then** elle est refusée :
   « une clé limitée (rk_live_…) seulement ».
2. **Given** la clé limitée et le secret enregistrés et le nombre par jour donné, **When** Youngmi
   allume l'interrupteur, **Then** le site propose « Réserver et payer » pour un panier de bûches.
3. **Given** « Couper le paiement en ligne », **When** elle touche, **Then** l'interrupteur
   s'éteint ; les pages Stripe déjà ouvertes restent suivies jusqu'à leur fin.

---

### User Story 3 - Annuler et rembourser (Priority: P2)

Une commande de bûche payée en ligne est annulée : la commande montre « À rembourser », avec les
étapes dans Stripe ; Youngmi rembourse dans le tableau de bord de Stripe, puis touche « J'ai
remboursé dans Stripe ».

**Acceptance Scenarios**:

1. **Given** une commande payée en ligne, **When** elle est annulée, **Then** « À rembourser » montre
   le montant entier et les étapes dans Stripe ; la gestion ne rembourse jamais elle-même.

### User Story 4 - Payer par le bouton du mail de confirmation (Priority: P2, avenant du 2026-12-09)

Youngmi confirme une commande (demande, commande sur mesure, téléphone) et envoie la confirmation :
la case « Avec le bouton « Payer en ligne » (X €) » est cochée d'office. Le client touche le bouton
du mail, voit sa commande et « À payer : X € TTC », touche « Payer X € en ligne », paie sur la page
de Stripe et revient : « Commande payée, merci ». La commande passe toute seule à « Payé · En
ligne » et le client reçoit un reçu.

**Independent Test**: faux Stripe d'essai : confirmation avec bouton, page « Payer », session créée
au toucher, reprise de la même session, paiement, retour, reçu, commande payée ; refus quand la
commande est payée, annulée, retirée, sous le minimum, ou l'interrupteur éteint.

**Acceptance Scenarios**:

1. **Given** l'interrupteur du bouton allumé et une commande confirmée d'un particulier, avec prix
   final, pas payée, **When** Youngmi ouvre « Envoyer la confirmation au client », **Then** la case
   du bouton est cochée d'office et l'aperçu montre « Payer en ligne · X € ».
2. **Given** le mail envoyé, **When** le client touche le bouton (ou un robot de messagerie ouvre le
   lien), **Then** rien n'est encore créé chez Stripe : la page montre la référence, les gâteaux de
   la carte, le retrait et le montant dû du moment, sans la plaque ni la personnalisation.
3. **Given** la page « Payer », **When** le client touche « Payer X € en ligne » (un formulaire),
   **Then** une page de paiement de Stripe neuve s'ouvre, par une page intermédiaire (ou la même, si
   elle est encore ouverte depuis ce lien, du bon montant, pour au moins 10 minutes).
4. **Given** le paiement réussi, **When** le client revient, **Then** la commande est « Payé · En
   ligne », un reçu part une seule fois, et la page dit « Commande payée, merci ».
5. **Given** une commande payée, annulée ou retirée, **When** le client rouvre le lien, **Then** la
   page le dit et ne propose pas de payer ; payée en ligne puis annulée : elle dit le remboursement.
6. **Given** un paiement fini chez Stripe mais pas encore confirmé, ou Stripe qui ne répond pas,
   **When** le client rouvre le lien, **Then** la page dit « Paiement en cours de vérification » et ne
   propose pas de payer une deuxième fois.
7. **Given** un lien transféré ou à remplacer, **When** Youngmi touche « Changer le lien » dans le
   cadre « Paiement en ligne », **Then** l'ancien lien ne marche plus (404), la page de Stripe ouverte
   depuis lui est fermée, et le nouveau lien marche.

### Edge Cases

- La cliente paie puis ferme l'onglet avant le retour : la notification de Stripe suffit ; sinon la
  relecture à la fin de la place retenue, sinon la tâche de chaque heure.
- Retour dans un autre navigateur (navigateur intégré d'Instagram, application de la banque) : la
  page n'a pas le jeton de suivi ; elle dit seulement que le mail de confirmation arrive si le
  paiement est passé, jamais « confirmée ».
- Paiement arrivé après la fin de la place retenue (la page de Stripe vit encore 5 minutes au plus
  si rien ne l'a fermée à la fin de la place) :
  accepté ; plage ou nombre de bûches dépassés : la commande est signalée à Youngmi.
- Nombre de bûches du jour atteint : le paiement est refusé avant d'ouvrir Stripe, avec une phrase
  sans chiffre ; la cliente choisit un autre jour.
- Notification rejouée (Stripe relance pendant 3 jours) : constat unique (identifiant du paiement).
- Notification d'un autre compte ou du mode test : session inconnue de la gestion ou illisible avec
  la clé : sans effet.
- Clé révoquée ou droit manquant : la création échoue, rien n'est débité ; la page propose
  d'envoyer la demande sans payer ; l'erreur est montrée dans Paramètres.
- Montant, devise ou mode (test) différents de l'attendu : jamais « payé » ; « Paiement à
  vérifier » (comme la 006).
- Double toucher ou deux onglets : même référence, même page de paiement (garde de la 006).
- Bouton du mail, prix changé après l'envoi : la page de Stripe déjà ouverte est fermée ; le lien
  demande toujours le montant dû du moment ; Youngmi renvoie la confirmation pour que le mail montre
  le bon montant.
- Bouton du mail, double toucher : un verrou ; une seule page de Stripe ouverte par commande.
- Bouton du mail, client sans email : Youngmi copie le lien depuis le cadre « Paiement en ligne »
  (SMS, WhatsApp) ; pas de reçu automatique, la commande le dit.
- Lien du mail modifié ou inventé : jeton signé faux, « Ce lien de paiement n'est plus valable »
  (404), sans rien dire de la commande. Même réponse pour un lien changé par « Changer le lien », et
  7 jours après le jour du retrait (audit n° 16, C16-03).
- Bouton du mail, robot de messagerie ou antivirus qui ouvre le lien (GET, HEAD, même `…/aller`) :
  rien n'est créé ni fermé chez Stripe ; seul l'envoi du formulaire « Payer » crée une page de
  paiement ; un envoi depuis un autre site est refusé (C16-02).
- Bouton du mail, l'ancienne page de Stripe payée juste avant d'être remplacée : Stripe refuse de la
  fermer, la relecture constate le paiement, et rien de neuf n'est créé ; commande changée (payée à
  la main, annulée, prix changé) pendant que Stripe crée la page neuve : elle est fermée aussitôt
  (C16-01).
- Bouton du mail, Stripe en panne au toucher : la page le dit sans promettre « rien de débité »
  (« Si vous venez de payer, ne payez pas une deuxième fois ») (C16-04).
- Bouton du mail : l'adresse du lien, qui porte le jeton, n'est jamais envoyée à une autre page
  (`Referrer-Policy: no-referrer`) (C16-05).

## Requirements *(mandatory)*

### Prestataire et sécurité

- **FR-001**: Stripe Checkout (une « session » par commande) remplace les liens de paiement de Qonto
  partout où la gestion encaisse en ligne. La gestion ne demande plus aucune portée d'écriture à
  Qonto (ni `payment_link.*`, ni `webhook`) et ne contient plus aucun appel d'écriture vers Qonto.
- **FR-002**: Les seules écritures chez Stripe sont : créer une session, fermer (expirer) une
  session ; liste fermée vérifiée avant chaque appel. La clé est une clé limitée avec le seul droit
  « Checkout Sessions : écriture » : `rk_live_…` en ligne, `rk_test_…` seulement en mode d'essai ;
  une clé secrète (`sk_…`) est refusée. La gestion ne rembourse jamais, ne lit ni clients ni
  versements.
- **FR-003**: La clé et le secret des notifications sont gardés dans la base (hors du site), jamais
  réaffichés, jamais exportés, jamais lus par l'assistant ; une erreur de Stripe n'en recopie jamais.
- **FR-004**: Chaque appel fixe la version de l'API (`Stripe-Version: 2026-11-18.endive`) ; moyens
  permis : `allowed_payment_method_types[]=card` (cartes, Apple Pay, Google Pay) ; jamais
  `payment_method_types`, retiré de l'API le 2026-09-30.
- **FR-005**: Un paiement n'est noté que sur la foi d'une relecture de la session chez Stripe :
  `status` complete, `payment_status` paid, devise `eur`, mode réel en ligne (`livemode`), montant
  `amount_total` égal à celui de la session gardée et de la commande ; sinon « Paiement à vérifier »
  ou rien. Jamais sur une notification seule.
- **FR-006**: La notification signée arrive sur `?p=stripe-notification` (sans session) : en-tête
  `Stripe-Signature` (`t`, un ou plusieurs `v1`), HMAC-SHA256 de « t.corps » avec le secret `whsec_`,
  écart d'heure de 5 minutes au plus, comparaison à temps constant ; format « instantané »
  (`data.object.id`) ou « léger » (`related_object.id`) ; relecture de la session d'abord, puis
  200 (paiement noté s'il est fait), ou 503 si Stripe ne répond pas, pour que Stripe renvoie la
  notification plus tard (audit n° 15, C15-03) ; session inconnue : 200 sans effet.
- **FR-007**: Les secours de la 006 restent : la page de suivi du site, l'ouverture de la commande et
  la tâche de chaque heure relisent les sessions ouvertes.

### Les bûches

- **FR-008**: Une fiche de la carte est payable en ligne (marque `payer`) quand ses allergènes et sa
  conservation sont remplis (avenant du 2026-12-09 ; avant : seulement les fiches « paiement
  direct »). « Paiement direct » marque désormais une bûche (marque `buche`) : elle se réserve
  seulement en payant et compte dans le nombre par jour. Une fiche « paiement direct » sans allergènes
  ou sans conservation est écrite en avertissement par le générateur.
- **FR-009**: Interrupteur allumé, Stripe prêt et demandes du site enregistrées : un panier fait
  seulement de fiches payables en ligne, d'un particulier, sans personnalisation ni besoin écrit, au
  moins du montant minimum, sur une plage libre, peut se réserver en payant : « Réserver et payer
  X € », après la case des conditions. Sans bûche, « Envoyer ma demande, sans engagement » reste
  proposé à côté ; avec une bûche, seul « Réserver et payer » l'est.
- **FR-010**: Un panier qui compte une fiche non payable en ligne, une personnalisation ou un besoin
  écrit, ou un client professionnel, reste une demande classique ; la page dit pourquoi le paiement
  en ligne n'est pas proposé et, s'il compte une bûche, qu'elle se paie d'avance, avant le retrait.
  Le mail de confirmation d'une commande avec une bûche le redit (en ligne ou par virement).
- **FR-011**: Le temps 2 de la 006 revient ainsi pour tous les gâteaux de la carte, sous le nom
  « Réserver et payer » (avenant du 2026-12-09 ; avant : bûches seules). Le prix payé devient le prix
  final de la commande.
- **FR-012**: Paiement constaté : commande « Confirmée · Payé · En ligne » sans Youngmi, place prise,
  reçu automatique qui vaut confirmation (exception à R-01 du 2026-11-27), mail interne,
  notification au téléphone (comme la 006).
- **FR-013**: Nombre de bûches au plus par jour de retrait : réglage obligatoire pour allumer. On
  compte les bûches des retraits confirmés ou remis et des places retenues en cours ; les autres
  gâteaux ne sont pas comptés (avenant du 2026-12-09). Un panier
  qui dépasserait est refusé avant Stripe ; un paiement arrivé en retard au-delà est accepté et
  signalé sur la commande ; une confirmation à la main au-delà est signalée à Youngmi.
- **FR-014**: Place retenue : réglage de la 006, désormais de 30 à 60 minutes (30 par défaut), car
  une session Stripe vit au moins 30 minutes. La session expire 5 minutes après la fin de la place.
  À la fin de la place sans paiement : session fermée chez Stripe, place libérée, commande devenue
  demande ordinaire (mail à Madame Cho, accusé au client).
- **FR-015**: Le client part vers Stripe dans le même onglet et revient sur
  `madamecho.com/ma-demande/?paiement=fait` ou `?paiement=annule`. Le jeton de suivi et le
  récapitulatif sans nom ni coordonnées restent dans l'onglet (stockage de session), jamais dans une
  adresse ; « Reprendre le paiement » ramène à la même page de Stripe tant qu'elle est ouverte.
- **FR-016**: Stripe injoignable ou qui refuse : rien n'est créé ni débité, la page le dit et la même
  demande peut partir sans payer ; la dernière erreur de Stripe est montrée dans Paramètres.
- **FR-023** (offre Duo de bûches, 2026-12-09 ; revue après l'audit n° 17): `DUO` de
  `.sources/donnees.py` porte l'offre (allumée ou éteinte, remise par bûche d'une paire selon la
  taille, textes de Youngmi). Le catalogue généré donne la remise par taille (`duo`), les bûches
  concernées et le dernier jour de l'offre (`duoFin` : le dernier jour de commande des bûches).
  Les bûches, tous parfums confondus, vont par deux ; en nombre impair, la bûche laissée au plein
  tarif est celle dont la remise est la plus petite. Les lignes gardent le prix de la carte ; la
  remise est une ligne « Offre Duo de bûches » et le total est le total remisé : sur l'accueil et
  les fiches des bûches (les trois tarifs, calculés depuis les prix de la carte), dans le panier,
  dans le récapitulatif avant de payer, dans le total vu et accepté (FR de l'audit n° 11), dans le
  mail à Madame Cho, dans la commande de la gestion (total des gâteaux), dans les mails de
  proposition, de confirmation et le reçu tant que le prix final est ce total. Chez Stripe, qui
  n'accepte pas de ligne négative, les bûches d'une paire partent à leur prix remisé, sur une ligne
  « (offre Duo) », et le total annoncé par Stripe doit être le total remisé. Une ligne de la gamme
  pro (HT) ne compte jamais pour l'offre. Éteindre l'offre (`actif=False`) puis régénérer la retire
  du site et des nouvelles commandes.
- **FR-023a** (la règle est gardée avec la commande, C17-01): chaque commande garde la règle de
  l'offre qui vaut pour elle (`commandes.duo` : « produit|taille » et remise par bûche d'une paire ;
  vide : pas d'offre). Le site envoie à la gestion la règle qu'il a appliquée au total montré au
  client ; une commande saisie dans la gestion prend la règle du jour ; une reprise de données n'en
  a pas. Une commande qui a sa règle la garde quoi qu'on change et quoi que devienne le catalogue
  (offre finie ou éteinte) : son total suit ses propres bûches (une bûche retirée d'une paire
  enlève la remise, la remettre la rend). Une commande sans règle ne la prend que si ses bûches
  sont commandées ou changées pendant l'offre : une plaque, une date ou un autre gâteau modifiés
  ne donnent ni ne retirent jamais de remise. Un prix final fixé à la main ne suit jamais le
  total des gâteaux. Un seul calcul dans la gestion (`remise_duo_par_ligne`) donne le total, les
  lignes envoyées à Stripe et les montants par gâteau.
- **FR-023b** (fin de l'offre, C17-04): après `duoFin`, heure de Paris, plus de remise pour une
  nouvelle demande (panier, `envoyer.php`, règle du jour de la gestion) et l'encart n'est plus
  montré. Un panier ouvert avant et envoyé après est refusé avec le nouveau total, comme tout
  prix changé entre l'affichage et l'envoi.
- **FR-023c** (le montant avant d'enregistrer, C17-02): « Nouvelle commande » et « Modifier la
  commande » montrent, avant d'enregistrer, les gâteaux au prix à l'unité, l'offre, le total des
  gâteaux, le prix final fixé et le montant de la commande, avec le montant d'avant pour une
  commande qui existe. Le calcul est celui de l'enregistrement (`commande_montants_apres`), refait
  par la gestion à chaque changement d'un gâteau, d'une quantité ou du prix final ; le bouton
  d'enregistrement attend qu'il soit à jour, et une phrase le dit quand la gestion ne répond pas.
  Phrases d'attention : l'offre ne s'applique plus, le prix final ne suit pas le total, commande
  passée avant l'offre, commande déjà payée. La carte d'une commande créée ou modifiée par
  l'assistant porte les mêmes lignes de montant. Manuel et « Quoi de neuf » à jour, en français
  et en coréen.
- **FR-023d** (affichage et chiffres, C17-03, C17-04, C17-05): la ligne « Offre Duo de bûches » se
  voit aussi sur une commande qui a une ligne HT. L'encart dit le prix comparé (les mêmes bûches
  achetées à l'unité, avec le détail du calcul), la règle des paires, le téléphone et la date ; les
  Conditions de commande (« 3. Les prix ») et les Questions fréquentes portent l'offre. Les
  statistiques par gâteau, les ventes d'un gâteau, les volumes et le HT d'une commande sont nets
  de la remise, laissée sur les bûches (jamais répartie sur un autre gâteau ni un autre taux de TVA).

### Temps 1, rembourser, compter

- **FR-017**: Le temps 1 revient avec Stripe (avenant du 2026-12-09 ; avant : suspendu), derrière
  sa propre case « Bouton « Payer en ligne » dans le mail de confirmation ». À l'envoi de la
  confirmation d'une commande confirmée, avec prix final, pas payée, d'un particulier, au moins du
  minimum, la case « Avec le bouton « Payer en ligne » (X €) » est cochée d'office. Le bouton mène à
  `madamecho.com/payer/<id>-<jeton>` (jeton signé avec le sel de la gestion et le numéro du lien de
  la commande) : une page publique de la gestion, sans session ni cookie, qui revérifie tout à chaque
  visite. Le lien est personnel : il ne marche plus 7 jours après le jour du retrait, et « Changer le
  lien » (cadre « Paiement en ligne ») le remplace, sans toucher au sel de toute la gestion. La page
  montre le nécessaire seulement : la référence, les gâteaux de la carte, le retrait et le montant dû
  du moment (ni plaque, ni personnalisation, ni demande écrite). « Payer X € en ligne » est un
  formulaire (POST vers `…/aller`) : ouvrir le lien, même `…/aller`, ne crée rien ; un envoi depuis
  un autre site est refusé. Sous le verrou des réservations du site, la commande est relue et
  revérifiée ; la page de Stripe déjà ouverte depuis ce lien est reprise si elle a le bon montant et
  vit encore 10 minutes ; sinon l'ancienne est fermée (un paiement arrivé dessus est constaté, et rien
  de neuf n'est créé), puis une neuve est créée (60 minutes, montant dû du moment, sans l'email du
  client : la page de Stripe le demande au payeur), et la commande est relue encore : changée
  pendant la création, la page neuve est fermée aussitôt. La page de Stripe s'ouvre par une page
  intermédiaire (rafraîchissement immédiat et bouton), jamais par une redirection du formulaire
  (la politique du site n'envoie un formulaire que vers le site, et Chrome l'applique aussi aux
  redirections). Le retour (`…/fait`) relit la session. Dans l'ordre, la page dit : commande annulée
  (avec le remboursement d'un paiement en ligne, à venir ou fait), payée, paiement en cours de
  vérification (paiement fini mais pas encore « payé », ou Stripe muet : jamais de second bouton),
  indisponible (et pourquoi), sinon le récapitulatif. Stripe en panne : la page le dit, sans
  promettre que rien n'a été débité. L'adresse du lien n'est jamais envoyée à une autre page
  (`Referrer-Policy: no-referrer`). Rien n'est créé chez Stripe à l'envoi du mail. Le paiement
  constaté passe la commande à « Payé · En ligne » et envoie un simple reçu. Le même lien se copie
  depuis le cadre « Paiement en ligne » pour un SMS (audit n° 16, C16-01 à C16-05).
- **FR-018**: Remboursement par Youngmi dans le tableau de bord de Stripe, jamais par la gestion ;
  puis « J'ai remboursé dans Stripe » (comme la 006).
- **FR-019**: Les versements de Stripe sur le compte du Crédit Mutuel, lu à travers Qonto (libellé
  contenant « STRIPE »), sont reconnus comme versements des paiements en ligne, jamais rapprochés
  d'une commande ; les Statistiques disent « Versé par Stripe ». Barème des frais estimés par défaut :
  1,5 % + 0,25 €.

### Textes, réglages, données

- **FR-020**: Textes du site (bloc de paiement, suivi, conditions de commande, confidentialité,
  pratique et questions une fois allumé), de la page « Payer » du bouton du mail, et de la gestion
  (Paramètres, cadre « Paiement en ligne », mode d'emploi, nouveautés, assistant), en français et en
  coréen : Stripe au lieu de Qonto et Mollie. L'assistant de la gestion lit cette spécification
  (demande d'Olivier du 2026-12-09).
- **FR-021**: Paramètres › Paiement en ligne : étapes (clé limitée vérifiée chez Stripe à
  l'enregistrement par une lecture seule, secret des notifications avec l'adresse à donner à
  Stripe), cases « « Réserver et payer » sur le site, pour les gâteaux de la carte » et « Bouton
  « Payer en ligne » dans le mail de confirmation », bûches au plus par jour, minimum, place retenue,
  barème ; « Couper le paiement en ligne » ; « Effacer les clés de Stripe ».
- **FR-022**: Mêmes tables que la 006 : `liens_paiement.qonto_id` garde l'identifiant de la session
  (`cs_…`), `paiement_qonto_id` et `commandes.qonto_ref` celui du paiement (`pi_…`) ; noms de
  colonnes gardés (dette notée). Une table de plus depuis l'audit n° 16 : `payer_versions` (numéro du
  lien « Payer en ligne » de chaque commande, 0 sans ligne ; repère `schema_paiement` 2). Envoyé à
  Stripe depuis le site : référence, gâteaux, montants, email du client (pour la page de paiement) ;
  depuis le bouton du mail : une ligne « Commande <référence> · Madame Cho » et le montant
  seulement. Gardé de Stripe : date, montant, moyen, identifiant du paiement ; l'email du payeur
  n'est pas gardé.

### Key Entities

- **Session de paiement** (table `liens_paiement`, origine `site` pour le temps 2, `mail` pour le
  bouton du mail) : identifiant `cs_…`,
  adresse de la page Stripe, montant, état (open, processing, paid, expired, canceled), place
  retenue, jeton de suivi, paiement constaté (`pi_…`, date, montant, moyen), reçu, remboursement.
- **Fiche payable en ligne** (catalogue) : marque `payer`, posée par le générateur quand allergènes
  et conservation sont remplis ; marque `buche` en plus pour une fiche « paiement direct ».
- **Réglages** (`parametres`) : `stripe_cle`, `stripe_webhook_secret`, `stripe_erreur`,
  `paiement_temps2`, `paiement_temps1`, `paiement_direct_max_jour`, et ceux de la 006 (`paiement_minimum`,
  `paiement_retenue_minutes`, `paiement_bareme`).

## Success Criteria *(mandatory)*

- **SC-001**: Une bûche réservée et payée sur le site est confirmée, et son reçu envoyé, en moins
  d'une minute, sans geste de Youngmi.
- **SC-002**: Le site ne réserve jamais plus de bûches que le nombre du jour (sauf paiement en
  retard, alors signalé).
- **SC-003**: Plus aucun appel d'écriture vers Qonto dans le code ; chez Stripe, seulement créer et
  fermer une session.
- **SC-004**: Les essais passent : gestion (faux Stripe), écrans en français et en coréen, site de
  bout en bout.
- **SC-005**: Un panier sans bûche peut toujours partir en demande, sans payer ; Qonto reste en
  lecture seule (avant l'avenant : « rien ne change pour les autres gâteaux »).
- **SC-006**: Le bouton du mail ne fait jamais payer une commande payée, annulée ou retirée, ni un
  autre montant que le montant dû du moment ; aucune page de paiement n'est créée sans que le client
  envoie le formulaire « Payer » ; un paiement incertain n'offre jamais un second bouton.

## Assumptions

- Youngmi ouvre le compte Stripe de Madame Cho (représentante légale, IBAN du compte du Crédit
  Mutuel, choix d'Olivier du 2026-12-07, libellé « MADAME CHO ») ; frais 1,5 % + 0,25 € par carte
  européenne standard, sans abonnement ; premier versement retenu 7 à 14 jours (sources lues le
  2026-12-07).
- Olivier ajoute Stripe aux Outils digitaux du rulebook (R-20), retire l'exception R-24 de Qonto,
  inscrit celle de Stripe (créer et fermer une session) et garde celle de R-01 pour le reçu
  (proposition v0.52 du 2026-12-07) ; registre des traitements T12 et page Confidentialité à jour
  dans la même publication.
- Les allergènes et la conservation de la bûche sont donnés par Youngmi avant l'allumage.
- Les libellés du tableau de bord de Stripe cités aux étapes viennent de la documentation du
  2026-12-07 et se vérifient à l'écran.
