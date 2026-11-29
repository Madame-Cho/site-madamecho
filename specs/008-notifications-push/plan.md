# Implementation Plan: Notifications de la gestion sur le téléphone et la tablette

**Branch**: `claude/project-thread-mhg531` | **Date**: 2026-11-29 | **Spec**: [spec.md](spec.md)

## Summary

Ajouter de vraies notifications Android (Web Push) à la gestion : un service worker, un abonnement par
appareil réservé au compte de Youngmi, un envoi chiffré (RFC 8291, VAPID RFC 8292) écrit en PHP sans
bibliothèque, déclenché par quatre événements, avec une file retentée par la tâche horaire.

## Technical Context

- **Language/Version** : PHP 8 (OVH), JavaScript sans bibliothèque, SQLite.
- **Primary Dependencies** : extensions PHP déjà utilisées : OpenSSL (`openssl_pkey_new` courbe
  prime256v1, `openssl_pkey_derive`, `openssl_sign`, `openssl_encrypt` aes-128-gcm), `hash_hkdf`, cURL.
- **Storage** : deux nouvelles tables dans la base de la gestion, réglages dans `parametres`.
- **Testing** : scripts d'essai PHP sur base fictive (chiffrement vérifié contre les vecteurs de test
  de la RFC 8291, annexe A), Chromium de Playwright pour l'abonnement et l'affichage, essai réel sur
  le Galaxy S25 et la tablette par Olivier.
- **Target Platform** : Chrome sur Android (Galaxy S25, tablette Android).
- **Constraints** : CSP inchangée (le service worker est servi par `'self'`), aucun service payant,
  aucune donnée de client dans le texte des notifications, l'envoi ne bloque jamais une demande.

## Constitution Check

| Principe | Respect |
|---|---|
| I. Dépôt public | clés VAPID créées par la gestion et gardées dans sa base, jamais dans le dépôt |
| II. Rien d'irréversible | interrupteur général éteint à la publication ; publication sur consigne écrite d'Olivier |
| IV. Données personnelles | texte sans nom ni montant ; contenu chiffré ; abonnements effacés au retrait ou à l'échec ; registre des traitements mis à jour dans la même version |
| V. Sobre, sans service payant | FCM gratuit, accepté par Olivier le 29/11 ; ligne « Outils digitaux » ; aucune bibliothèque |
| VI. Téléphone, FR/KO | bloc Paramètres pensé téléphone, textes dans `coreen.php`, manuel et « Quoi de neuf » |
| VII. Prouver | essais listés avant la demande de feu vert |

## Project Structure

```text
Fait le 29/11/2026 : page unique `?p=notif` (au lieu de quatre), `push_schema()` dans `base.php`, envoi en parallèle (cURL multi)
après la réponse (`fastcgi_finish_request`), une ligne de file par appareil.

gestion/
├── sw.js                    # nouveau : service worker (push, notificationclick), aucune mise en cache
├── gestion.js               # enregistrement du service worker, bloc Paramètres › Notifications
├── index.php                # page unique ?p=notif (POST + jeton CSRF ; actions cle, abonner, renommer, retirer, essai)
└── inc/
    ├── push.php             # nouveau : clés VAPID, chiffrement aes128gcm, envoi cURL, file, purge
    ├── base.php             # tables push_abonnements, push_file
    ├── son.php              # bloc Paramètres voisin (Son) ; bloc Notifications à côté
    ├── conservation.php     # tache_horaire() : retenter la file, rappels de 18 h, purge 7 jours
    ├── reponses.php         # reponse_ranger() : événement « Réponse de client »
    ├── paiement.php         # paiement constaté : événement « Paiement reçu » ou « à vérifier »
    ├── coreen.php           # textes coréens
    └── manuel.php           # manuel FR/KO, Quoi de neuf 2026-11-notifications
ma-demande/envoyer.php       # après l'enregistrement : événement « Nouvelle demande »
```

## Design

### Données

```sql
CREATE TABLE IF NOT EXISTS push_abonnements (id INTEGER PRIMARY KEY, utilisateur_id INTEGER NOT NULL
  REFERENCES utilisateurs(id) ON DELETE CASCADE, nom TEXT NOT NULL DEFAULT '', endpoint TEXT NOT NULL UNIQUE,
  p256dh TEXT NOT NULL, auth TEXT NOT NULL, cree_le TEXT NOT NULL, dernier_ok TEXT, dernier_echec TEXT);
CREATE TABLE IF NOT EXISTS push_file (id INTEGER PRIMARY KEY, evenement TEXT NOT NULL, commande_id INTEGER,
  cle TEXT NOT NULL, cree_le TEXT NOT NULL, essais INTEGER NOT NULL DEFAULT 0, etat TEXT NOT NULL DEFAULT 'attente');
```

Réglages (`parametres`) : `notif_actif` (0 à la publication), `notif_demande`, `notif_reponse`,
`notif_paiement`, `notif_rappels` (1 par défaut), `notif_heure_rappels` (18), `notif_rappels_le`
(dernier jour envoyé), `vapid_public`, `vapid_prive` (PEM).

### Envoi

1. `notifier(string $evenement, ?int $commande)` : si `notif_actif` et la case de l'événement sont
   allumés, ajoute une ligne à `push_file` puis tente l'envoi tout de suite (délai cURL 5 s par
   appareil, toute exception attrapée et notée au journal).
2. Le message (JSON chiffré) contient : le titre, le texte court et l'adresse à ouvrir
   (`?p=commande&id=…`, `?p=accueil`, `?p=reponses`), l'étiquette `commande-<id>` ou `rappels`.
   Titre et texte dans la langue du compte (`fr_ko`).
3. Requête : `POST endpoint`, en-têtes `TTL: 86400`, `Urgency: high`, `Content-Encoding: aes128gcm`,
   `Authorization: vapid t=<JWT ES256>, k=<clé publique>` ; JWT `aud` = origine de l'endpoint, `exp`
   12 h, `sub` = `mailto:contact@madamecho.com`. Signature `openssl_sign` (DER) convertie en R‖S.
4. Réponse 201 : `dernier_ok` ; 404 ou 410 : abonnement supprimé ; autre : `essais + 1`, retenté par la
   tâche horaire jusqu'à 24 h, puis `etat = 'abandon'`.

### Service worker (`gestion/sw.js`)

- `push` : déchiffré par Chrome, `showNotification(titre, {body, tag, renotify: true, icon, badge,
  data: {url}})`. Si une fenêtre de la gestion est au premier plan, il lui envoie un message
  (carillon déjà joué) et n'affiche pas la notification (FR-008).
- `notificationclick` : met au premier plan une fenêtre existante de la gestion et la navigue vers
  l'adresse, sinon `clients.openWindow`.
- Enregistré par `gestion.js` avec `navigator.serviceWorker.register('sw.js', {scope: './'})`.

### Abonnement (Paramètres › Notifications)

Visible seulement pour le compte de Youngmi (contact@madamecho.com, `GESTION_COMPTE_INITIAL`) ; l'interrupteur et les cases pour un compte administrateur. Bouton « Recevoir les notifications sur cet
appareil » → `Notification.requestPermission()` → `pushManager.subscribe({userVisibleOnly: true,
applicationServerKey})` → `POST ?p=notif-abonner` (jeton CSRF). Liste des appareils avec « Renommer »,
« Envoyer une notification d'essai » et « Retirer ». Explications si l'autorisation est refusée et pour
l'économiseur de batterie de Samsung.

### Rappels de 18 h

`tache_horaire()` : si l'heure de Paris est ≥ `notif_heure_rappels`, que `notif_rappels_le` n'est pas
aujourd'hui et que `rappels_a_envoyer()` en compte au moins un, met « N rappels de retrait à envoyer »
en file et note le jour. La tâche passe toutes les heures : l'envoi arrive entre 18 h et 19 h.

## Risques

- Chrome endormi par l'économiseur de batterie de Samsung : expliqué dans le manuel, vérifié à l'essai.
- Session expirée au toucher : la page de connexion ramène à l'adresse demandée (déjà le cas ?
  à vérifier, sinon ajouter le retour après connexion).
- OVH : appels sortants HTTPS vers `fcm.googleapis.com` à vérifier au premier essai en ligne.

## Corrections de l'audit n° 12 (29/11/2026, « Tout corriger avant publication »)

- Adresse d'envoi limitée à `fcm.googleapis.com` (HTTPS, port 443, sans identifiant ni requête), vérifiée à l'abonnement et à l'envoi ;
  secret `auth` de 16 octets exactement ; au plus 5 essais en 10 minutes par appareil (C12-01).
- `push_traiter()` revérifie l'interrupteur, la case, le compte actif et l'adresse ; réserve chaque ligne (`etat = 'envoi'`, bail de
  2 minutes) ; TTL restant ; en-tête Topic opaque (HMAC d'un secret dérivé de la clé privée) ; `push_annuler_attente()` à l'extinction
  (C12-02 à C12-05, C12-13). Compte désactivé : ses abonnements sont effacés (`pages-autres.php`).
- Rappels : le jour n'est marqué qu'avec la notification en file, par un seul passage ; sinon nouvel essai à l'heure suivante (C12-08).
- Clé VAPID créée au premier abonnement (action `cle` ou `abonner`), dans une transaction ; clé illisible remplacée et écrite au journal (C12-09).
- Service worker : se tait seulement si la page de la gestion répond qu'elle signale la demande (MessageChannel, 1,5 s) ; lien limité à la
  gestion (C12-10, C12-15). `gestion.js` : délai de 10 s, erreurs réseau affichées, boutons réactivés, `role=status` (C12-12).
- Paramètres : état par appareil (À essayer, Actif, À vérifier), échecs et abandons ; alerte dans Aujourd'hui si allumé sans appareil
  qui marche (C12-07). Textes : 18 h – 19 h, écran verrouillé, langue de l'appareil (C12-14, C12-15).
- Non réglé par le code : C12-06 (libération réelle de la page chez OVH, à mesurer) et C12-11 (recette réelle) sont dans T022 ;
  C12-03 registre et ligne « Outils digitaux » dans T018.
