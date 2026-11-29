# Tasks: Notifications de la gestion sur le téléphone et la tablette

**Input**: [spec.md](spec.md), [plan.md](plan.md). Codage autorisé par Olivier le 29/11/2026 (« Oui, coder sur la branche »), fait le même jour ;
rien n'est publié. Restent T018 (à la publication) et T022 (après la publication).

## Phase 1 : Fondations

- [X] T001 Tables `push_abonnements` et `push_file`, réglages par défaut (`gestion/inc/base.php`)
- [X] T002 `gestion/inc/push.php` : création et lecture des clés VAPID (prime256v1, stockées en base)
- [X] T003 `push.php` : chiffrement aes128gcm (RFC 8291) ; essai contre les vecteurs de l'annexe A
- [X] T004 `push.php` : JWT VAPID ES256 (signature DER → R‖S) ; essai de vérification de la signature
- [X] T005 `push.php` : envoi cURL (5 s), traitement 201 / 404 / 410 / autres, journal
- [X] T006 `push.php` : `notifier()`, file, textes FR/KO par événement, étiquettes, adresses à ouvrir

## Phase 2 : Appareil (US3, US1)

- [X] T007 `gestion/sw.js` : `push`, `notificationclick`, pas de notification si la gestion est au premier plan
- [X] T008 `gestion.js` : enregistrement du service worker, abonnement, retrait, essai
- [X] T009 Page POST `?p=notif` (actions abonner, renommer, retirer, essai ; CSRF ; compte de Youngmi seulement, 403 sinon)
- [X] T010 Bloc Paramètres › Notifications : interrupteur général (administrateur), compte de Youngmi = contact@ (pas de choix),
      appareils, quatre cases, heure des rappels, aides (autorisation refusée, batterie Samsung)
- [X] T011 Retour à l'adresse demandée après connexion : existait déjà (index.php, `retour`), rien à changer

## Phase 3 : Événements (US1, US2)

- [X] T012 [P] `gestion/inc/enregistrer.php` (appelé par `ma-demande/envoyer.php`) : « Nouvelle demande » après l'enregistrement (canaux site et qr), sans jamais faire échouer la demande
- [X] T013 [P] `reponses.php` : « Réponse de client » dans `reponse_ranger()` (nouveau mail seulement)
- [X] T014 [P] `paiement.php` : « Paiement reçu » ou « Paiement à vérifier » quand le paiement est constaté
- [X] T015 `conservation.php` : rappels de 18 h, retentatives de la file, abandon à 24 h, purge à 7 jours

## Phase 4 : Textes et documents

- [X] T016 `coreen.php` : tous les nouveaux textes
- [X] T017 `manuel.php` : bloc Notifications FR/KO pas à pas (outil, page, endroit), « Quoi de neuf » 2026-11-notifications
- [ ] T018 Mémoire du projet : ligne « Outils digitaux » (FCM, gratuit, R-20) et registre des traitements 20/01, au moment de la publication

## Phase 5 : Essais (avant la demande de feu vert)

- [X] T019 Scripts PHP sur base fictive : chiffrement, JWT, file, retentatives, 410, rappels de 18 h, compte non autorisé
- [X] T020 Chromium (Playwright) : abonnement, notification d'essai reçue par le service worker, FR et KO, 320 px (le toucher sur la notification : à vérifier sur le S25, T022)
- [X] T021 Vérifier qu'aucun texte de notification ne contient nom, montant ou extrait (SC-003)
- [ ] T022 Après publication (interrupteur éteint) : Olivier abonne le S25 et la tablette, essai, puis allume ; sur chaque appareil, avec des
      données fictives : 10 demandes écran éteint et gestion fermée (moins de 60 s), toucher vers la bonne fiche, session expirée, FR et KO,
      son coupé et page de connexion au premier plan, réseau coupé puis revenu, retrait à distance ; mesurer que la page du formulaire
      n'attend pas l'envoi chez OVH (C12-06, C12-11). Retour arrière : décocher « Envoyer les notifications ».

## Phase 6 : Corrections de l'audit n° 12 (décision d'Olivier du 29/11/2026 : « Tout corriger avant publication »)

- [X] T023 C12-01 adresse d'envoi limitée à Google, vérifiée à l'envoi ; `auth` de 16 octets ; essais limités
- [X] T024 C12-02 interrupteur et cases revérifiés à l'envoi ; annulation de l'attente à l'extinction
- [X] T025 C12-03 sujet opaque (le registre et la ligne Outils digitaux restent dans T018)
- [X] T026 C12-04 compte désactivé : abonnements effacés, compte revérifié à l'envoi et sur chaque action
- [X] T027 C12-05 réservation des lignes avec bail ; C12-13 TTL restant, purge même éteint
- [X] T028 C12-07 état par appareil, alerte dans Aujourd'hui ; C12-08 rappels marqués avec la mise en file
- [X] T029 C12-09 clé créée au premier abonnement, en transaction ; clé perdue signalée
- [X] T030 C12-10 service worker : accusé de la page ; C12-15 lien limité à la gestion ; C12-12 erreurs à l'écran, role=status
- [X] T031 C12-14 textes : 18 h – 19 h, rappels de demain seulement, écran verrouillé, langue ; manuel FR/KO

## Résultats des essais (29/11/2026)

- `essais.php` (lancé par `lancer.sh`) : 50 sur 50 — tables et clés, éteint, essai, demande par le vrai formulaire (S25 en français,
  tablette en coréen, rien chez Olivier), en-têtes et signature VAPID vérifiée, commande saisie à la main sans notification, case
  décochée, réponses (rangée, à ranger, de Youngmi, relue), paiement reçu et à vérifier (une seule fois), rappels avant et à l'heure
  (une fois par jour), 500 retentée puis abandonnée à 24 h, 410 retiré, service muet coupé à 5 s, purge à 7 jours, textes sans nom ni
  montant, nouvelle clé. Chiffrement identique au vecteur de l'annexe A de la RFC 8291 ; JWT vérifié aussi par Python `cryptography`.
- `ecrans-notif.js` (Chromium, `CANAL=chromium`) : 30 sur 30 — abonnement (faux abonnement : Chromium sans écran ne peut pas s'abonner
  chez Google), essai déchiffré par WebCrypto, liste, renommer, retirer, service worker qui affiche, remplace et se tait pour un'
  demande quand la gestion est au premier plan, coréen, 320 px, manuel, Quoi de neuf, compte d'Olivier (réglages oui, abonnement 403).
- Essais du paiement (spécification 006) relancés : 127 sur 127.
- Pas essayé ici : le toucher sur une vraie notification et la réception par Google (T022, sur le S25 et la tablette).
- 29/11, remarque d'Olivier (« on attend de publier la nouvelle version des paiements avant de faire des notifs paiement ») : la case
  « Paiement » est désormais décochée par défaut ; à cocher dans Paramètres › Notifications une fois le paiement en ligne allumé.
  `essais.php` : 51 sur 51 (nouvel essai : paiement constaté, case décochée, aucune notification).
- 29/11, après les corrections de l'audit n° 12 : `essais.php` 70 sur 70 (19 nouveaux essais C12-…), `ecrans-notif.js` 31 sur 31,
  essais du paiement 127 sur 127.
