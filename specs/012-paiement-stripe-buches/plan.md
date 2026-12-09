# Implementation Plan : Stripe pour le paiement direct, bûches payées dès la réservation

**Branch** : `012-paiement-stripe-buches` (branche de travail `claude/project-thread-na63tp`) | **Date** : 2026-12-07 | **Spec** : [spec.md](./spec.md)

**Input** : décision d'Olivier du 2026-12-07, 19:27 (« on part sur stripe alors uniquement pour le
paiement direct […] Peux-tu préparer ? », puis « en opus max »). Avenant à la spécification 006
(publiée éteinte le 2026-11-28, liens de Qonto jamais ouverts). Code préparé sur la branche, éteint
par défaut ; audit par le ChatGPT d'Olivier (P-26) ; publication sur son feu vert (R-19).

## Summary

Stripe Checkout remplace les liens de paiement de Qonto dans le code de la 006. La gestion crée une
session Stripe pour une commande, la relit et la ferme, avec une clé limitée au seul droit
« Checkout Sessions : écriture » ; un paiement n'est noté qu'après relecture de la session. Sur le
site, un panier fait seulement de bûches (fiches « paiement direct » dont les allergènes et la
conservation sont remplis), sans personnalisation, se réserve en payant : « Réserver et payer »
remplace l'envoi de la demande, le client part vers Stripe dans le même onglet et revient sur
« Ma demande », la commande est confirmée sans Youngmi et le reçu part tout seul. Un nombre de
bûches au plus par jour de retrait est obligatoire pour allumer. Bûche et autre gâteau : demande
classique ; autres gâteaux : rien ne change. Le temps 1 (bouton du mail de confirmation) est
suspendu. Qonto redevient strictement en lecture seule.

**Avenant du 2026-12-09** (Olivier, après l'essai réel : « finalement on fait tout ce qu'on avait
dit ») : la marque `payer` vaut pour toute fiche de la carte dont les allergènes et la conservation
sont remplis, et « paiement direct » devient la marque `buche`. Sans bûche, le site propose
« Réserver et payer » à côté d'« Envoyer ma demande, sans engagement » ; avec une bûche, seulement
« Réserver et payer » ; le nombre par jour ne compte que les bûches. Le temps 1 revient : le bouton
du mail mène à une page publique de la gestion (`madamecho.com/payer/<id>-<jeton>`, jeton HMAC),
qui crée la session Stripe au toucher de « Payer », la reprend si elle est encore ouverte, et
relit au retour (`…/fait`) ; une case à part l'allume dans Paramètres. Audit n° 16 (même jour) :
« Payer » devient un formulaire (POST) et la page de Stripe s'ouvre par une page intermédiaire
(la politique du site n'envoie un formulaire que vers le site, Chrome l'applique aussi aux
redirections) ; commande relue sous verrou avant et après la création ; page réduite au
nécessaire, sans email envoyé à Stripe ; « Changer le lien » (table `payer_versions`) et lien
valable jusqu'à 7 jours après le retrait ; états annulée, payée, en cours de vérification ;
`Referrer-Policy: no-referrer` ; textes avec une bûche. Corrections de l'essai
réel : prix payé devenu prix final, ligne « Stripe » dans « Montant et paiement », référence du
paiement discrète dans le reçu. Mode d'emploi, nouveautés et spécifications à jour ; l'assistant
lit cette spécification.

Offre Duo de bûches (demande de Youngmi du 2026-12-09, FR-023) : remise par paire de bûches, écrite
une fois dans `.sources/donnees.py` (`DUO`) et portée par le catalogue (`duo`, `duoFin`, marque
`duo` des produits) ; encart sur l'accueil et les deux fiches, panier du site, `envoyer.php`,
gestion et lignes « (offre Duo) » chez Stripe. Audit n° 17 (même jour) : la règle appliquée est
gardée avec la commande (colonne `commandes.duo`), l'offre s'arrête seule après le dernier jour de
commande des bûches (`duoFin`), le montant se voit avant d'enregistrer (page `commande-montant`),
un seul calcul dans la gestion (`remise_duo_par_ligne`) pour le total, Stripe, les statistiques et
le hors taxe (FR-023a à FR-023d).

## Technical Context

**Language/Version** : PHP 8 (OVH mutualisé), JavaScript sans bibliothèque, Python 3 pour la génération.

**Primary Dependencies** : aucune bibliothèque. Stripe par HTTP (cURL), version d'API fixée
`2026-11-18.endive` ; `allowed_payment_method_types[]=card` (Apple Pay et Google Pay viennent avec la
carte sur la page hébergée, sans enregistrement de domaine).

**Storage** : SQLite, mêmes tables que la 006 (`liens_paiement`, `retenues`), nouvelles clés dans
`parametres` (`stripe_cle`, `stripe_webhook_secret`, `stripe_erreur`, `paiement_direct_max_jour`) ;
aucune migration des tables de la 006 ; une table ajoutée par l'audit n° 16, `payer_versions` (numéro
du lien « Payer en ligne » de chaque commande, créée au premier accès, repère `schema_paiement` 2) ;
une colonne ajoutée par l'audit n° 17, `commandes.duo` (la règle de l'offre Duo gardée avec la
commande, texte JSON « produit|taille » → remise par bûche en centimes, vide sans offre ; ajoutée
au premier accès par `duo_schema`, repère `schema_duo`, les commandes d'avant restent sans règle)
([contracts/stripe.md](./contracts/stripe.md)).

**Testing** : faux Stripe local (API, page de paiement, notifications signées) ; 131 vérifications
de la gestion en PHP ; parcours Playwright du site de bout en bout et des écrans de la gestion en
français et en coréen ; relevé des pages en coréen ([quickstart.md](./quickstart.md)).

**Target Platform** : téléphone des clients (320 à 390 px) ; téléphone et ordinateur de Youngmi.

**Project Type** : site statique généré + formulaire PHP + gestion PHP.

**Performance Goals** : réponse à la notification de Stripe immédiate (Stripe attend jusqu'à 10 s
avant de rediriger le client) ; suivi côté client toutes les 5 s ; relecture de Stripe au plus toutes
les 15 s par session.

**Constraints** : aucun secret dans le dépôt ni dans un chat ; seulement créer, relire et fermer une
session chez Stripe (liste fermée dans `stripe_ecrire`) ; CSP inchangée (Stripe n'est jamais chargé
dans le site, le client y part et en revient) ; tâche planifiée horaire existante.

**Scale/Scope** : quelques dizaines de bûches sur trois semaines ; une personne qui règle.

## Constitution Check

| Principe | Vérification | État |
| --- | --- | --- |
| I. Dépôt public | Clé et secret gardés en base hors du dossier servi, jamais réaffichés ; essais sur données fictives et faux Stripe | OK |
| II. Rien d'irréversible | Le code crée, relit et ferme des sessions, ne rembourse ni ne vire jamais ; confirmation et reçu automatiques = exceptions R-24 et R-01, inscrites au rulebook v0.52 (2026-12-07) | OK |
| III. Produits | Prix recalculés depuis la carte ; montant annoncé par Stripe comparé avant d'envoyer le client ; fiche payable seulement avec allergènes et conservation ; prix de l'offre Duo donnés par Youngmi (mail du 2026-12-09), texte de l'encart à relire par elle (T059) | OK |
| IV. Données personnelles | Envoyé à Stripe : référence, gâteaux, montant, email (site) ; référence et montant seulement (bouton du mail, audit n° 16) ; ni nom ni téléphone ; rien de la carte chez Madame Cho ; page « Payer » sans plaque ni personnalisation, lien personnel révocable ; Confidentialité à jour ; registre des traitements T12 mis à jour (2026-12-07 et 2026-12-09), relu par Olivier avant l'allumage | OK |
| V. Simple et sobre | Stripe sans abonnement (1,5 % + 0,25 € par carte européenne) ; ligne « Outils digitaux » ajoutée (v0.52) | OK |
| VI. Youngmi, téléphone, coréen | Textes dans `coreen.php`, mode d'emploi et « Quoi de neuf » FR/KO ; écrans vérifiés à 320 et 390 px, offre Duo aussi à 768 et 1024 px (audit n° 17, C17-06) | OK |
| VII. Sources, régénération, preuves | Modifications dans `.sources/`, régénération, essais avant le feu vert | OK |
| VIII. Écritures de l'IA | L'assistant lit l'état d'un paiement, ne crée ni ne ferme de session ; aucune IA n'a d'accès à Stripe ; la fiche de l'assistant montre le montant avant et après un changement de gâteaux, et une date changée ne recalcule aucun prix (règle de l'offre Duo gardée avec la commande, audit n° 17) | OK |

## Project Structure

```text
specs/012-paiement-stripe-buches/
├── spec.md, plan.md, tasks.md, quickstart.md
├── contracts/stripe.md          # appels à Stripe, notification, échanges du site
└── checklists/requirements.md

.sources/
├── donnees.py      # bûche marquée paiement_direct ; Pratique et Questions (si PAIEMENT_EN_LIGNE)
├── gen.py          # bloc « Réserver et payer », suivi, Conditions 1 et 5, Confidentialité (Stripe) ; marque payer du catalogue
├── site.js         # panier de bûches seules, départ vers Stripe, retour ?paiement=, suivi dans l'onglet, refus 409
├── envoyer.php     # verifier : payer, minimum, complet ; payer=1 ; refus complet, plage, prix
└── gestion/
    ├── index.php   # page stripe-notification sans session
    └── inc/
        ├── paiement.php       # réécrit : Stripe (créer, relire, fermer), notification signée, nombre de bûches, réglages
        ├── qonto.php          # retour à la lecture seule stricte (portées payment_link et webhook retirées)
        ├── base.php, enregistrer.php, modele.php, email.php, conservation.php
        ├── pages-commandes.php, pages-autres.php, vues.php   # bûches du jour, Stripe dans les textes
        ├── rapprochement.php  # versements « STRIPE »
        ├── assistant-donnees.php, manuel.php, pastilles.php, coreen.php
```

**Structure Decision** : on garde le fichier et les tables de la 006 (aucune migration, noms de
colonnes gardés, dette notée en FR-022) ; seul le prestataire change. L'audit n° 16 ajoute seulement
la petite table `payer_versions`. L'audit n° 17 ajoute seulement la colonne `commandes.duo`.

## Phases (faites sur la branche)

1. Moteur Stripe : appels, liste fermée, vérification de la clé par lecture seule, session créée
   puis comparée (montant, devise, mode réel), relecture, fermeture.
2. Notification signée (`Stripe-Signature`, 5 minutes de tolérance, format complet ou léger) puis
   relecture ; constat en une transaction (reprise de la 006).
3. Bûches : marque `payer` du catalogue, panier de bûches seules, nombre au plus par jour vérifié
   sous verrou avant Stripe, paiement tardif accepté et signalé, avertissement à la confirmation.
4. Site : même onglet, retour `?paiement=fait|annule`, suivi dans le stockage de l'onglet, textes.
5. Gestion : Paramètres, cadre de la commande, Statistiques, mode d'emploi, Quoi de neuf, coréen.
6. Essais complets ; puis audit, rulebook, publication, mise en service ([quickstart.md](./quickstart.md)).
7. Avenant du 2026-12-09 : marques `payer` et `buche`, choix du client sur le site, temps 1 par la
   page « Payer » ; corrections de l'essai réel ; textes, mode d'emploi, nouveautés, coréen ;
   essais repassés.
8. Audit n° 16 (2026-12-09, « Tout corriger, bouton éteint ») : les 7 constats corrigés dans une
   version (C16-01 à C16-07), essais repassés avec les nouveaux cas, bouton du mail éteint jusqu'à
   la décision d'Olivier.
9. Offre Duo de bûches (2026-12-09) puis audit n° 17 (« Tout corriger avant de publier ») : cinq
   constats corrigés (C17-01 à C17-05), le sixième non reproduit et mesuré (C17-06), essais
   repassés avec les nouveaux cas ([tasks.md](./tasks.md), phases 10 et 11).

## Ce qu'il faut hors du code

- **Youngmi** : ouvrir le compte Stripe de Madame Cho (représentante légale, IBAN du compte du
  Crédit Mutuel, choix d'Olivier du 2026-12-07, libellé MADAME CHO) ; donner les allergènes et la
  conservation de la bûche et le nombre de bûches au plus par jour ; plus tard, créer la clé limitée
  et la destination des notifications.
- **Olivier** : oui sur la v0.52 du rulebook (Stripe aux Outils digitaux, R-24, R-01, P-20) ;
  registre des traitements T12 ; audit P-26 ; feu vert de publication ; essai réel ; retirer de
  l'appli Qonto les portées `payment_link.*` et `webhook` si elles y ont été ajoutées.

## Complexity Tracking

| Écart | Pourquoi | Alternative plus simple écartée |
| --- | --- | --- |
| Commande confirmée et reçu envoyé sans Youngmi | Décision d'Olivier du 2026-12-07 (« pas besoin d'échange de confirmation ») | Liens Stripe collés à la main dans la confirmation (plus d'échanges en pleine saison) |
| Nombre de bûches par jour obligatoire | Seule garde contre trop de bûches un même jour sans Youngmi dans la boucle | Compter seulement les plages (ne dit rien de la production) |
| Colonnes `qonto_*` qui gardent des identifiants Stripe | Aucune migration à quelques jours de Noël | Renommer les colonnes (migration et risque) |
| Table `payer_versions` (audit n° 16) | Révoquer le lien « Payer en ligne » d'une seule commande | Changer le sel de toute la gestion (tous les liens et jetons tombent ; écarté par l'audit) |
| Colonne `commandes.duo` (audit n° 17) | Une commande garde l'offre du jour où elle a été passée, même quand l'offre change ou s'arrête | Recalculer avec le catalogue du jour (le montant d'une commande déjà payée bougeait ; écarté par l'audit) |
| Page intermédiaire avant Stripe (audit n° 16) | Le formulaire « Payer » ne peut pas être redirigé vers Stripe sous `form-action 'self'` dans Chrome | Élargir la politique de sécurité du site à Stripe (écarté par l'audit, sans besoin) |
