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
- [x] T030 Allergènes et conservation des bûches dans `donnees.py` (fait : bûche exotique publiée par Youngmi le 2026-12-08, bûche chocolat-noisette et Framboisier publiés le 2026-12-09 dans e4ccfae ; les deux bûches portent `paiement_direct`), `PAIEMENT_EN_LIGNE = True` (1cf3297), régénération, publication avec l'avenant sur feu vert (211d61e, le 2026-12-09 à 02:26)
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
- [x] T040 Essais repassés (gestion, site, écrans FR/KO) avec les nouveaux cas : gâteau de la carte payé, choix du client, bûche et autre gâteau, nombre de bûches, bouton du mail : 175 sur 175, puis 178 sur 178 après la relecture finale, 37 sur 37, 51 sur 51 (2026-12-09)
- [x] T041 Feu vert d'Olivier sur la version exacte (R-19), publication, vérification en ligne (211d61e, le 2026-12-09 à 02:26) ; le bouton du mail reste éteint : audit n° 16 d'abord (phase 9)

## Phase 9 : audit n° 16 du 2026-12-09 (« Tout corriger, bouton éteint », décision d'Olivier de 03:01)

- [x] T042 C16-01 : page de Stripe du bouton du mail créée sous le verrou des réservations du site ; commande relue et revérifiée avant, et relue après la création (changée : page neuve fermée aussitôt) ; ancienne page payée pendant son remplacement : paiement constaté, rien de neuf (`.sources/gestion/inc/paiement.php`)
- [x] T043 C16-02 : « Payer X € en ligne » en formulaire (POST) ; GET et HEAD de `…/aller` sans effet ; envoi depuis un autre site refusé (403) ; page intermédiaire (rafraîchissement immédiat et bouton) au lieu d'une redirection vers Stripe
- [x] T044 C16-03 : page réduite au nécessaire (ni plaque, ni personnalisation, ni demande) ; aucun email envoyé à Stripe depuis le mail ; « Changer le lien » (table `payer_versions`, repère `schema_paiement` 2, cadre « Paiement en ligne », coréen) ; lien périmé 7 jours après le retrait ; Confidentialité ; mode d'emploi
- [x] T045 C16-04 et C16-05 : annulée avant payée (remboursement à venir ou fait) ; paiement incertain (fini mais pas encore « payé », ou Stripe muet) : la page attend, sans bouton ; panne : texte neutre ; `Referrer-Policy: no-referrer` (en-tête, balise, `.htaccess` de la gestion par `gen.py`)
- [x] T046 C16-06 et C16-07 : textes avec une bûche (rappel, confirmation sans bouton, ancien acompte, refus du site sous le minimum, page d'erreur) ; Questions fréquentes (les deux parcours) ; spécification, plan, contrat, quickstart et tâches à jour
- [x] T047 Essais repassés avec les nouveaux cas (concurrence, robots, lien changé ou périmé, états, en-têtes, textes ; bouton touché avec la politique de sécurité du site, sans référent) : 202 sur 202, 37 sur 37, 60 sur 60 (2026-12-09, 374936d)
- [x] T048 Feu vert d'Olivier sur la version exacte (R-19), publication, vérification en ligne (b5ba5c5, le 2026-12-09 à 03:48) ; reste à lire en ligne : l'en-tête `Referrer-Policy` de la page « Payer »
- [x] T049 Case « Bouton « Payer en ligne » dans le mail de confirmation » cochée par Olivier dans Paramètres › Paiement en ligne (le 2026-12-09 à 03:51)

## Phase 10 : offre Duo de bûches du 2026-12-09 (demande de Youngmi, « oui aux 4 » d'Olivier)

- [x] T050 `DUO` dans `.sources/donnees.py` ; encart sur l'accueil et les deux fiches ; remise dans le catalogue, le panier (`site.js`), `envoyer.php` et la gestion ; lignes « (offre Duo) » chez Stripe ; mails ; FR-023
- [x] T051 Essais de l'offre : 231 sur 231, 37 sur 37, 60 sur 60, 32 sur 32 (ee9b9ee) ; audit n° 17 commandé (P-26)

## Phase 11 : audit n° 17 du 2026-12-09 (« je te fais confiance sur la prise en compte des constats »)

- [x] T052 C17-01 : chaque commande garde sa règle (colonne `commandes.duo`, `duo_schema` ; `duo_regle_apres`, `remise_duo_par_ligne` dans `modele.php` ; règle envoyée par `envoyer.php` ; `duoFin` dans le catalogue) : FR-023a, FR-023b
- [x] T053 C17-02 : montant avant d'enregistrer (`commande_montants_apres`, page `commande-montant`, `gestion.js`, carte de l'assistant) ; manuel, « Quoi de neuf », coréen : FR-023c
- [x] T054 C17-03 et C17-05 : ligne de l'offre sur une commande avec une ligne HT ; `lignes_nettes` pour les statistiques, les ventes d'un gâteau, les volumes et le HT : FR-023d
- [x] T055 C17-04 : encart (prix comparé sur sa propre ligne, paire, téléphone, date), Conditions de commande, Questions, `llms.txt`, encart retiré après `duoFin` : FR-023b, FR-023d
- [x] T056 C17-06 : non reproduit ; mesures à 320, 390, 768 et 1024 px sur le site, à 320, 390, 768 et 1024 px dans la gestion (aucun défilement de côté)
- [x] T057 Essais repassés avec les cas demandés par l'audit (plaque, date, bûche ajoutée ou retirée, prix final, commande d'avant l'offre, après le 21 décembre, offre éteinte, lignes HT et TTC, panier périmé, migration de la base) : 300 sur 300, 37 sur 37, 60 sur 60, 75 sur 75
- [ ] T058 Feu vert d'Olivier sur la version exacte (R-19), publication, vérification en ligne, Journal des publications et Registre
- [ ] T059 Relecture par Youngmi des textes coréens de l'offre et de l'aperçu du montant ; essai réel contre le vrai Stripe par une personne, jamais une IA
- [ ] T060 Après les fêtes : `DUO["actif"] = False`, régénérer, publier sur feu vert (les commandes passées avec l'offre gardent leur règle)
