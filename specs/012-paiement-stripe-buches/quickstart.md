# Quickstart : prouver puis mettre en service le paiement des bûches par Stripe

Données fictives seulement pour les essais. Aucun secret dans le dépôt, un chat, un document ni une
capture : la clé et le secret de Stripe se collent seulement dans la gestion (Paramètres) et se
rangent dans Bitwarden.

## Essais (faux Stripe local)

Les scripts sont dans les fichiers du projet, hors dépôt : `madame-cho/clients/tests-gestion/paiement-stripe/`
(mode d'emploi dans son `LISEZMOI.md`).

1. `bash lancer.sh <clone du dépôt> <dossier de travail>` : copie le site, rend la bûche payable dans
   la copie (allergènes et conservation d'essai), régénère, démarre le faux Stripe (8774), la copie
   du site et de la gestion (8773) et passe les essais de la gestion (202 vérifications depuis les
   corrections de l'audit n° 16, le 2026-12-09).
2. `bash lancer-ecrans.sh <dossier de travail> <dossier des captures>` : le site de bout en bout
   (37 vérifications) et les écrans de la gestion en français et en coréen, avec la page « Payer »
   du client, son bouton touché avec la politique de sécurité du site en ligne et la page
   intermédiaire (60 vérifications).
3. `node coreen-verif.js <dossier>` avec les serveurs lancés : relevé des pages en coréen.
4. `bash lancer-duo.sh <dossier de travail> <dossier des captures>`, juste après `lancer.sh` : l'offre
   Duo de bûches dans le navigateur (75 vérifications depuis l'audit n° 17 : encart, Conditions,
   Questions, 320 à 1024 px, fin de l'offre, gestion en français et en coréen, aperçu du montant).
   `lancer.sh` passe 300 vérifications depuis l'audit n° 17, dont l'offre après sa fin.

| # | Scénario | Attendu |
| --- | --- | --- |
| 1 | Bûche seule, jour libre | seul « Réserver et payer 42 € » ; récapitulatif, plage, annulation remboursée |
| 2 | Bûche personnalisée, ou bûche et gâteau qui ne se paie pas en ligne | demande classique, phrase qui dit pourquoi et que la bûche se paie d'avance |
| 3 | Entremets seul (avenant) | « Réserver et payer » et « Envoyer ma demande, sans engagement » ; la demande part sans payer |
| 3 bis | Bûche et entremets (avenant) | seul « Réserver et payer », pour tout le panier ; une bûche comptée |
| 4 | Payer chez Stripe | retour « Commande confirmée et payée », reçu, commande « Confirmée · Payé · En ligne » |
| 5 | Retour sans payer, puis « Reprendre le paiement » | « Paiement non terminé », rien de débité, même page de Stripe |
| 6 | Nombre de bûches du jour atteint | « Il ne reste plus de bûches… », ni paiement ni demande |
| 7 | Paiement arrivé après la fin de la place, jour devenu complet | accepté, problème signalé sur la commande |
| 8 | Notification mal signée, vieille, ou « payée » sur une session encore ouverte | rien d'écrit |
| 9 | Montant ou devise différents, clé refusée, Stripe en panne | jamais « payé » ; la page le dit, sans promettre « rien de débité » ; erreur dans Paramètres |
| 10 | Clé secrète `sk_`, clé publiable, clé du mode test en ligne | refusées à l'enregistrement |
| 11 | Commande payée puis annulée | « À rembourser » en entier, puis « Remboursé dans Stripe » |
| 12 | Interrupteur éteint, ou pas de nombre de bûches par jour | rien sur le site, comme avant |
| 13 | Coréen, téléphone 320 et 390 px | textes traduits ; aucun défilement de côté |
| 14 | Bouton « Payer en ligne » du mail (avenant) | case cochée d'office ; page « Payer » (ni plaque ni personnalisation) ; une page de Stripe à l'envoi du formulaire « Payer », par une page intermédiaire, reprise ensuite ; payée : « Payé · En ligne », reçu simple |
| 15 | Lien du mail : prix changé, commande annulée, retirée, payée, jeton faux | prix du moment ; « Commande annulée » ; indisponible ; « Commande payée, merci » ; 404 |
| 16 | Lien du mail (audit n° 16) : ouvert par un robot (GET, HEAD, même `…/aller`), formulaire venu d'un autre site | rien de créé chez Stripe ; 403 |
| 17 | Lien du mail : ancienne page payée pendant son remplacement ; commande annulée pendant la création chez Stripe | paiement constaté, rien de neuf ; page neuve fermée aussitôt, « Commande annulée » |
| 18 | Lien du mail : « Changer le lien » ; 8e jour après le retrait | ancien lien 404, page de Stripe ouverte fermée, nouveau lien valable ; 404 |
| 19 | Lien du mail : payée puis annulée ; paiement fini mais pas encore « payé » ; Stripe muet à la relecture | remboursement à venir puis fait ; « Paiement en cours de vérification », sans bouton « Payer » |
| 20 | Bouton touché avec la politique de sécurité du site en ligne | la page de Stripe s'ouvre ; aucun référent vers Stripe ; retour arrière sur la page « Payer » |
| 21 | Offre Duo : deux bûches, parfums au choix ; trois bûches | 78, 88 ou 98 € ; ligne « Offre Duo de bûches » ; chez Stripe, lignes « (offre Duo) » ; trois bûches : un duo et une bûche à son prix |
| 22 | Offre Duo, commande modifiée dans la gestion : plaque, date, autre gâteau ; bûche retirée | le prix ne bouge pas ; la remise part, l'aperçu le dit avant d'enregistrer |
| 23 | Offre Duo : commande passée avant l'offre ; après le 21 décembre ; offre éteinte | pas de remise tant que ses bûches ne changent pas ; plus de remise pour une nouvelle commande, encart retiré ; une commande passée avec l'offre garde son prix |

## Mise en service, dans l'ordre

1. **Rulebook** : oui d'Olivier sur la v0.52 (Stripe aux Outils digitaux, R-24, R-01, P-20) ;
   registre des traitements T12 (Stripe, sous-traitant, transfert hors UE encadré).
2. **Audit** du code par le ChatGPT d'Olivier (P-26), corrections.
3. **Publication éteinte** sur feu vert d'Olivier (R-19) : fetch et rebase ; dates « mise à jour »
   des Conditions et de la Confidentialité et date de « Quoi de neuf » (`2026-12-paiement-buches`)
   remises au jour de la publication ; régénération ; production puis main ; Journal des publications.
4. **Compte Stripe** (fait le 2026-12-07, « Actif » le 2026-12-08) : créé par Olivier, Youngmi
   représentante légale et propriétaire ; inscription avec contact@madamecho.com, vérification en deux étapes, vérification de l'entreprise (SASU, SIREN,
   pièce d'identité, IBAN du compte du Crédit Mutuel (choix d'Olivier du 2026-12-07), libellé
   MADAME CHO, service client). Premier versement 7 à 14 jours après le premier paiement.
5. **Clé limitée** (faite le 2026-12-09) : Stripe › Clés API › « Créer une clé secrète » ›
   « Créez votre propre intégration » › « Autorisations personnalisées » › « Checkout Sessions » sur
   « Écrire », tout le reste sur « Aucune » › nom « Gestion Madame Cho » › « Créer une clé » ;
   vérification en deux étapes ; jamais « Accès complet » ni « Autoriser un agent d'IA » ; copiée
   dans Bitwarden, puis, après la publication, dans **GESTION** › Paramètres › Paiement en ligne ›
   « Vérifier et enregistrer ».
6. **Notifications** (faites le 2026-12-09 : Stripe › Workbench › Webhooks › « Ajouter une
   destination » › « Votre compte » › « Instantanée ») : évènements de votre
   compte `checkout.session.completed`, `checkout.session.expired`,
   `checkout.session.async_payment_succeeded`, `checkout.session.async_payment_failed` ; webhook vers
   `https://madamecho.com/gestion/?p=stripe-notification` ; clé secrète de signature (`whsec_…`)
   collée dans Paramètres › « Enregistrer ».
7. **Stripe, réglages** : e-mails clients, « Paiements réussis » désactivé (le mail de confirmation
   de la gestion vaut reçu) ; moyens de paiement : cartes, Apple Pay et Google Pay activés ; image de
   marque (logo carré, au moins 128 px) si on veut.
8. **Bûche** : allergènes et conservation donnés par Youngmi dans `donnees.py`,
   `PAIEMENT_EN_LIGNE = True`, régénération (la génération ne doit plus avertir), publication sur feu
   vert.
9. **Réglages** dans Paramètres : bûches au plus par jour de retrait (réponse de Youngmi), place
   retenue 30 minutes, minimum.
10. **Essai réel** : Olivier allume « Réserver et payer », réserve une vraie bûche sur un jour libre
    et la paie ; vérifie la page « Commande confirmée et payée », le reçu, la commande dans la
    gestion et le paiement dans Stripe ; garde la bûche, ou l'annule et Youngmi rembourse dans
    Stripe puis note « Remboursé ».
11. **Allumage** décidé par Olivier ; « Couper le paiement en ligne » l'éteint à tout moment.

## Après

- Offre Duo de bûches : après les fêtes, passer `DUO["actif"]` à `False` dans `.sources/donnees.py`,
  régénérer et publier sur feu vert. Dès le 22 décembre, le site ne montre déjà plus l'encart et
  n'applique plus la remise ; les commandes passées avec l'offre gardent leur règle et leur prix.
- Le premier versement de Stripe arrive sur le compte du Crédit Mutuel, que la gestion lit à travers
  Qonto (lien à renouveler tous les 6 mois dans Qonto) ; libellé « STRIPE » : vérifier qu'il
  est reconnu dans le rapprochement et les Statistiques (« Versé par Stripe »).
- Retirer de l'appli Qonto « Gestion Madame Cho » les portées `payment_link.*` et `webhook`, si
  elles y avaient été ajoutées.
- Le temps 1 (bouton du mail de confirmation) est repris par l'avenant du 2026-12-09 : publié
  éteint (211d61e), corrigé après l'audit n° 16 ; une fois les corrections publiées, et sur sa
  décision seulement, Olivier coche « Bouton « Payer en ligne » dans le mail de confirmation » dans
  Paramètres › Paiement en ligne, puis « Enregistrer ».
