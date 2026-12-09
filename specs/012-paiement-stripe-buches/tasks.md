---
description: "Tâches de la spécification 012, Stripe pour le paiement direct et bûches payées dès la réservation"
---

# Tasks : Stripe pour le paiement direct, bûches payées dès la réservation

**Input** : [spec.md](./spec.md), [plan.md](./plan.md), [contracts/stripe.md](./contracts/stripe.md),
[quickstart.md](./quickstart.md), et les documents de la 006 qui restent vrais.

Toutes les modifications se font dans `.sources/`, puis on régénère (principe VII). Code préparé à la
demande d'Olivier du 2026-12-07 (« Peux-tu préparer ? »), sur la branche, éteint par défaut.

## Phase 1 : moteur Stripe (bloque tout le reste)

- [x] T001 `stripe_http`, version d'API fixée, clé seulement dans l'en-tête ; `stripe_ecrire` n'accepte que `v1/checkout/sessions` et `…/{id}/expire` (`.sources/gestion/inc/paiement.php`)
- [x] T002 Clé : limitée seulement (`rk_live_`, `rk_test_` en essai), refus de `sk_` et `pk_` ; essai par lecture seule à l'enregistrement, avertissement si elle lit aussi solde, clients ou paiements ; secret `whsec_` ; dernière erreur 401 ou 403 montrée dans Paramètres
- [x] T003 `stripe_session_nouvelle` : `allowed_payment_method_types[]=card`, `expires_at`, retours `?paiement=fait|annule`, référence ; montant, devise et mode réel comparés, session fermée sinon
- [x] T004 [P] Qonto en lecture seule stricte : portées `payment_link.*` et `webhook` retirées, chemins d'écriture supprimés (`.sources/gestion/inc/qonto.php`)
- [x] T005 [P] Faux Stripe d'essai, hors dépôt : API, page de paiement, notifications signées, commandes d'essai

## Phase 2 : constater un paiement (US1, P1)

- [x] T006 Page `stripe-notification` sans session : signature (`t`, plusieurs `v1`, 5 minutes), format complet ou léger, session connue, réponse immédiate puis relecture (`.sources/gestion/index.php`, `paiement.php`)
- [x] T007 `lien_relire` et `paiement_constater` repris de la 006 : `pi_…` unique, montant et devise, mode réel, « Paiement à vérifier » sinon ; session inconnue après 25 h : fermée

## Phase 3 : les bûches (US1 et US2, P1)

- [x] T008 Catalogue : marque `payer` posée par `gen.py` seulement si `paiement_direct` et allergènes et conservation remplis ; avertissement à la génération sinon
- [x] T009 `panier_paiement_direct`, `paiement_site_refus` : bûches seules, sans personnalisation, minimum ; temps 2 seulement pour ces paniers
- [x] T010 Nombre de bûches au plus par jour (obligatoire pour allumer) : compté sous verrou avant Stripe (refus `complet`), paiement tardif accepté et signalé, avertissement à la confirmation à la main
- [x] T011 Place retenue de 30 à 60 minutes ; session fermée 5 minutes après ; fin sans paiement : demande ordinaire (reprise de la 006)
- [x] T012 Temps 1 suspendu : ni case, ni bouton, ni lien (repris par l'avenant du 2026-12-09 : T036)

## Phase 4 : le site (US1)

- [x] T013 `envoyer.php` : `verifier` renvoie `payer`, `minimum`, `complet` ; `payer=1` ; refus `complet`, `plage`, `prix` (code 409)
- [x] T014 `site.js` : bloc « Réserver et payer » à la place de l'envoi pour un panier de bûches seules ; phrase pour un panier mêlé ; même onglet ; retour `?paiement=` nettoyé ; suivi dans l'onglet sans nom ni coordonnées ; « Reprendre le paiement » ; retour arrière depuis Stripe
- [x] T015 `gen.py`, `donnees.py` : bloc, suivi, Conditions 1 et 5, Confidentialité (Stripe, transfert hors UE encadré), Pratique et Questions derrière `PAIEMENT_EN_LIGNE` ; `VERSION`
- [x] T016 Régénération ; seules les pages touchées changent (fiche du framboisier : `aria-pressed` remis à `false`, date du plan du site remise)

## Phase 5 : la gestion (US2 et US3)

- [x] T017 Paramètres › Paiement en ligne : étapes Stripe, clé, secret, interrupteur, bûches au plus par jour, place retenue, minimum, barème, « Couper le paiement en ligne », « Effacer les clés de Stripe »
- [x] T018 Cadre « Paiement en ligne » de la commande, bûches du jour dans le cadre Retrait, « Remboursé dans Stripe », Statistiques « Versé par Stripe », rapprochement des versements « STRIPE »
- [x] T019 [P] Mode d'emploi, « Quoi de neuf » (`2026-12-paiement-buches`, date à remettre à la publication ; remplacé par `2026-12-paiement-en-ligne` dans l'avenant), assistant (lecture seule), coréen

## Phase 6 : preuves

- [x] T020 Essais de la gestion contre le faux Stripe : 130 sur 130 (2026-12-07) ; 131 sur 131 après la fusion de la version en ligne (2026-12-09)
- [x] T021 Site de bout en bout dans le navigateur : 32 sur 32 (2026-12-07, repassé le 2026-12-09)
- [x] T022 Écrans de la gestion en français et en coréen, 320 et 390 px : 36 sur 36 (2026-12-07, repassé le 2026-12-09)
- [x] T023 Relevé des pages en coréen : 202 pages, aucun texte du paiement resté en français (les restes sont des données ou datent d'avant)
- [x] T024 Essais rangés dans les fichiers du projet (`madame-cho/clients/tests-gestion/paiement-stripe/`)

## Phase 7 : avant et après la publication (hors code, dans l'ordre du quickstart)

- [x] T025 Oui d'Olivier sur la v0.52 du rulebook ; registre des traitements T12 (oui du 2026-12-07, v0.52 écrite et T12 réécrit le même soir)
- [x] T026 Audit par le ChatGPT d'Olivier (P-26) et corrections (audit n° 15 du 2026-12-09 : 8 constats, tous justes, tous corrigés ; essais repassés)
- [x] T027 Feu vert d'Olivier sur la version exacte (R-19) ; dates « mise à jour » et « Quoi de neuf » remises au jour de la publication ; publication éteinte (6375a80, le 2026-12-09 ; corrections de l'audit publiées ensuite, sur le feu vert d'Olivier donné d'avance)
- [x] T028 Compte Stripe de Madame Cho ouvert et vérifié (créé par Olivier avec contact@, Youngmi représentante, envoyé à la vérification le 2026-12-07 à 22:13 ; « Actif », versements activés, aucune tâche, le 2026-12-08 à 23:42 ; versements chaque lundi sur le Crédit Mutuel ; Radar Lite ; Stripe Tax et Climate non activés ; Google Pay activé le 2026-12-08)
- [x] T029 Clé limitée et destination des notifications créées (fait le 2026-12-09 : clé rangée dans Bitwarden, destination « Instantanée » active), collées dans Paramètres après la publication (fait le 2026-12-09 par Olivier : clé vérifiée par la gestion, sans droit en trop ; clé secrète enregistrée) ; « Paiements réussis » désactivé dans les e-mails clients de Stripe (fait)
- [ ] T030 Allergènes et conservation des bûches dans `donnees.py` (fait : bûche exotique publiée par Youngmi le 2026-12-08, bûche chocolat-noisette et Framboisier publiés le 2026-12-09 dans e4ccfae ; les deux bûches portent `paiement_direct`), `PAIEMENT_EN_LIGNE = True` (1cf3297), régénération, publication avec l'avenant sur feu vert
- [x] T031 Nombre de bûches au plus par jour réglé (100 : réponse de Youngmi du 2026-12-08) ; allumage par Olivier (2026-12-09, 01:37) ; essai réel d'Olivier réussi (01:51, une bûche, 42 €), commande annulée, remboursement par Youngmi dans Stripe
- [ ] T032 Portées `payment_link.*` et `webhook` retirées de l'appli Qonto, si elles y ont été ajoutées

## Phase 8 : avenant du 2026-12-09 (« finalement on fait tout ce qu'on avait dit »)

- [x] T033 Catalogue : marque `payer` pour toute fiche avec allergènes et conservation, marque `buche` pour une fiche « paiement direct » ; `buches_nombre` et le nombre par jour ne comptent que les bûches
- [x] T034 Site : sans bûche, « Réserver et payer » et « Envoyer ma demande, sans engagement » ; avec une bûche, « Réserver et payer » seul ; phrases du panier mêlé ; chapô et aide ; `VERSION` de `gen.py`
- [x] T035 Textes du site : Conditions (articles 1 et 5), Pratique, Questions ; `envoyer.php` (commentaires)
- [x] T036 Temps 1 avec Stripe : case « Bouton « Payer en ligne » dans le mail de confirmation », lien fixe `madamecho.com/payer/<id>-<jeton>`, page « Payer » (récapitulatif, `…/aller`, `…/fait`, refus), session reprise ou neuve sous verrou, lien à copier dans le cadre « Paiement en ligne », réécriture du `.htaccess`
- [x] T037 Corrections de l'essai réel : prix payé devenu prix final ; ligne « Stripe » dans « Montant et paiement » ; référence du paiement en petit sous la ligne du reçu
- [x] T038 Mails : une commande avec une bûche dit qu'elle se paie d'avance (en ligne ou par virement) ; page « Payer » : commande annulée, retirée, client sans email
  (relecture du 09/12 : avec une bûche, plus de « payer au retrait » sous le bouton ni de « à régler au retrait » dans l'encadré du mail, ni sur la page « Payer »)
- [x] T039 Mode d'emploi (Paiement en ligne, Confirmée), « Quoi de neuf » (`2026-12-paiement-en-ligne`), Paramètres, coréen ; l'assistant lit cette spécification (demande d'Olivier) ; specs 001 et 002 à jour
- [x] T040 Essais repassés (gestion, site, écrans FR/KO) avec les nouveaux cas : gâteau de la carte payé, choix du client, bûche et autre gâteau, nombre de bûches, bouton du mail : 175 sur 175, 37 sur 37, 51 sur 51 (2026-12-09)
- [ ] T041 Feu vert d'Olivier sur la version exacte (R-19), publication, vérification en ligne ; puis case du bouton du mail allumée par Olivier dans Paramètres
