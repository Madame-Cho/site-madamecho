# Tasks: Notifications de la gestion sur le téléphone et la tablette

**Input**: [spec.md](spec.md), [plan.md](plan.md) — aucune tâche n'est commencée (2026-11-29).
`/speckit-implement` seulement avec le feu vert d'Olivier.

## Phase 1 : Fondations

- [ ] T001 Tables `push_abonnements` et `push_file`, réglages par défaut (`gestion/inc/base.php`)
- [ ] T002 `gestion/inc/push.php` : création et lecture des clés VAPID (prime256v1, stockées en base)
- [ ] T003 `push.php` : chiffrement aes128gcm (RFC 8291) ; essai contre les vecteurs de l'annexe A
- [ ] T004 `push.php` : JWT VAPID ES256 (signature DER → R‖S) ; essai de vérification de la signature
- [ ] T005 `push.php` : envoi cURL (5 s), traitement 201 / 404 / 410 / autres, journal
- [ ] T006 `push.php` : `notifier()`, file, textes FR/KO par événement, étiquettes, adresses à ouvrir

## Phase 2 : Appareil (US3, US1)

- [ ] T007 `gestion/sw.js` : `push`, `notificationclick`, pas de notification si la gestion est au premier plan
- [ ] T008 `gestion.js` : enregistrement du service worker, abonnement, retrait, essai
- [ ] T009 Pages POST `notif-abonner`, `notif-retirer`, `notif-renommer`, `notif-essai` (CSRF, compte `notif_compte` seulement)
- [ ] T010 Bloc Paramètres › Notifications : interrupteur général, choix du compte (administrateur),
      appareils, quatre cases, heure des rappels, aides (autorisation refusée, batterie Samsung)
- [ ] T011 Retour à l'adresse demandée après connexion (si absent)

## Phase 3 : Événements (US1, US2)

- [ ] T012 [P] `ma-demande/envoyer.php` : « Nouvelle demande » après l'enregistrement (canaux site et qr), sans jamais faire échouer la demande
- [ ] T013 [P] `reponses.php` : « Réponse de client » dans `reponse_ranger()` (nouveau mail seulement)
- [ ] T014 [P] `paiement.php` : « Paiement reçu » ou « Paiement à vérifier » quand le paiement est constaté
- [ ] T015 `conservation.php` : rappels de 18 h, retentatives de la file, abandon à 24 h, purge à 7 jours

## Phase 4 : Textes et documents

- [ ] T016 `coreen.php` : tous les nouveaux textes
- [ ] T017 `manuel.php` : bloc Notifications FR/KO pas à pas (outil, page, endroit), « Quoi de neuf » 2026-11-notifications
- [ ] T018 Mémoire du projet : ligne « Outils digitaux » (FCM, gratuit, R-20) et registre des traitements 20/01, au moment de la publication

## Phase 5 : Essais (avant la demande de feu vert)

- [ ] T019 Scripts PHP sur base fictive : chiffrement, JWT, file, retentatives, 410, rappels de 18 h, compte non autorisé
- [ ] T020 Chromium (Playwright) : abonnement, notification d'essai reçue par le service worker, toucher → bonne page, FR et KO, 320 px
- [ ] T021 Vérifier qu'aucun texte de notification ne contient nom, montant ou extrait (SC-003)
- [ ] T022 Après publication (interrupteur éteint) : Olivier allume, abonne le S25 et la tablette, demande fictive gestion fermée (SC-001, SC-002)
