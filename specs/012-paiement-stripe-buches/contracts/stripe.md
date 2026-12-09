# Contrat : Stripe, la notification et le site

Version d'API fixée par chaque appel : `Stripe-Version: 2026-11-18.endive` (vérifiée dans la
documentation de Stripe le 2026-12-07). Clé : `Authorization: Bearer rk_live_…`, jamais au journal ;
le message d'erreur de Stripe n'est jamais repris (il peut citer la fin de la clé).

## Appels de la gestion à Stripe (liste fermée)

| Appel | Quand | Droit |
| --- | --- | --- |
| `GET v1/checkout/sessions?limit=1` | essai d'une clé avant de l'enregistrer | lecture |
| `GET v1/balance`, `GET v1/customers?limit=1`, `GET v1/charges?limit=1` | même essai : si l'un répond 200, la clé a trop de droits et elle est refusée, rien n'est enregistré (audit n° 15) | lecture |
| `POST v1/checkout/sessions` | « Réserver et payer » ; « Payer X € en ligne » de la page « Payer » (temps 1) | écriture |
| `GET v1/checkout/sessions/{cs_…}` | relecture (notification, suivi, fin de place, tâche horaire) | lecture |
| `POST v1/checkout/sessions/{cs_…}/expire` | fin de place, commande changée ou annulée, session différente de l'attendu, session du temps 1 remplacée (autre montant, bientôt expirée), commande changée pendant la création, « Changer le lien » | écriture |

Tout autre `POST` est refusé par `stripe_ecrire` avant de partir. Jamais de remboursement, de
virement, de client, de facture ni de lien de paiement.

### Session créée

`mode=payment`, `locale=fr`, `submit_type=pay`, `allowed_payment_method_types[]=card`,
`success_url=https://madamecho.com/ma-demande/?paiement=fait`,
`cancel_url=https://madamecho.com/ma-demande/?paiement=annule`, `client_reference_id=<référence>`,
`metadata[commande]=<référence>`, `payment_intent_data[description]=Commande <référence> · Madame Cho`,
`payment_intent_data[metadata][commande]=<référence>`, `expires_at` = fin de la place retenue + 5 min
(au moins 31 min), `customer_email` si l'email est valide, `line_items[]` en `price_data` (nom du
gâteau et taille, prix unitaire TTC en centimes, quantité).

Offre Duo de bûches (FR-023 à FR-023d) : les bûches d'un duo partent en lignes « <nom>, <taille>
(offre Duo) » au prix remisé, les autres au prix de la carte ; la remise de chaque ligne vient du
seul calcul de la gestion (`remise_duo_par_ligne`) avec la règle gardée dans la commande, et la
somme des lignes est le total de la commande. Stripe ne reçoit ni code de réduction ni coupon.

Depuis le bouton du mail (temps 1) : une seule ligne « Commande <référence> · Madame Cho » du montant
dû, `expires_at` à 60 minutes, `success_url` = `…/payer/<c>/fait`, `cancel_url` = `…/payer/<c>`,
et jamais `customer_email` : la page de Stripe demande l'email au payeur (audit n° 16, C16-03).

Réponse acceptée seulement si : `id` en `cs_…`, `url` en `https://….stripe.com/`, `amount_total`
égal au montant calculé par la gestion, `currency=eur`, `livemode=true` (en ligne). Sinon la session
est fermée aussitôt et rien n'est proposé au client.

### Paiement constaté

Seulement après relecture de la session : `status=complete` et `payment_status=paid` (FR-005 ; tout
autre état, `no_payment_required` ou champ absent compris, attend sans rien noter : audit n° 15, C15-07).
Noté « payé » seulement si la devise est `eur`, le mode réel (en ligne) et le montant égal à celui
de la session et à ce que la commande vaut encore ; sinon « Paiement à vérifier », sans reçu. Gardé :
`pi_…` (unique), heure du constat, montant, moyen (carte) ; l'email du payeur n'est pas gardé. Une
notification seule ne fait jamais foi, même bien signée. La gestion relit la session avant de répondre à
la notification : si Stripe ne répond pas, elle renvoie 503 et Stripe renvoie la notification plus tard
(audit n° 15, C15-03).

## Notification : `https://madamecho.com/gestion/?p=stripe-notification`

- `POST`, sans session ni jeton CSRF ; corps de 256 Ko au plus (sinon 400) ; gestion pas encore ouverte : 503.
- En-tête `Stripe-Signature: t=<horodatage>,v1=<signature>[,v1=…]` : HMAC-SHA256 de
  `<t>.<corps brut>` avec le secret `whsec_…` ; une des `v1` doit correspondre ; `t` à 5 minutes au
  plus ; entrées inconnues ignorées.
- Évènements utiles : `checkout.session.completed`, `checkout.session.expired`,
  `checkout.session.async_payment_succeeded`, `checkout.session.async_payment_failed`. Format complet
  (`data.object.id`) ou léger (`related_object.id`).
- Session inconnue de la gestion : 200, sans effet. Sinon la relecture d'abord : 200 une fois la
  session relue (et le paiement noté s'il est fait) ; 503 si Stripe ne répond pas ou si le constat
  échoue, et Stripe renvoie la notification plus tard (audit n° 15, C15-03).
- Mauvaise signature ou trop vieille : 400, rien d'écrit.

## Site : `ma-demande/envoyer.php`

| Demande | Réponse |
| --- | --- |
| `verifier=1&date=…` | en plus de la 006 : `payer` (vrai si le site peut proposer « Réserver et payer »), `minimum` (centimes), `complet` (bûches du jour atteintes) |
| envoi avec `payer=1`, `total_vu` | `{ok, ref, paiement: {url, suivi, jusqua}}` ; le client part sur `url` dans le même onglet |
| refus (409) | `message` et l'un de : `complet` (plus de bûches ce jour-là), `plage` (plage prise entre-temps), `prix` (le total a changé) |
| `suivi=<jeton>` | `etat` : `attente`, `paye`, `verifier`, `non_abouti`, `inconnu` (avec un message pour le client) |
| `sans_payer=<jeton>` | la commande devient une demande ordinaire, si elle n'est pas payée |

Offre Duo de bûches : le site recalcule le total côté serveur avec la règle du catalogue
(`duo`, jusqu'à `duoFin` inclus, heure de Paris) et refuse (`prix`) si `total_vu` diffère ; il
passe à la gestion la règle qu'il a appliquée (`duo` : « produit|taille » → remise par bûche en
centimes, vide hors de l'offre), que la gestion enregistre avec la commande (audit n° 17, C17-01).

## Gestion : `?p=commande-montant` (audit n° 17, C17-02)

Formulaire de la commande envoyé en POST (session ouverte, jeton du formulaire), avec `id` pour une
commande modifiée. Réponse : le fragment « Montant » (montant avant le changement, gâteaux au prix à
l'unité, offre Duo, total, montant de la commande, attention si le prix final ne suit pas). Rien
n'est écrit et Stripe n'est pas appelé ; autre méthode que POST : 404.

Le jeton de suivi (32 caractères hexadécimaux) et le récapitulatif sans nom ni coordonnées restent
dans le stockage de l'onglet (`sessionStorage`, clé `mc-suivi`), jamais dans une adresse.

## Temps 1 : `https://madamecho.com/payer/<id>-<jeton>` (avenant du 2026-12-09, corrigé par l'audit n° 16)

Réécrit par le `.htaccess` de la racine vers `gestion/index.php?p=payer&c=<id>-<jeton>[&suite=aller|fait]`
(page publique, sans session ni cookie). `<jeton>` : 24 caractères hexadécimaux, début du
HMAC-SHA256 de `payer|<id>|<référence>|<numéro du lien>` avec le sel de la gestion ; comparé à temps
constant. Le numéro du lien (table `payer_versions`, 0 sans ligne) augmente quand Youngmi touche
« Changer le lien » dans le cadre « Paiement en ligne » : l'ancien lien ne marche plus, et une page de
Stripe ouverte depuis lui est fermée, sans toucher au sel de la gestion. Le lien ne marche plus 7 jours
après le jour du retrait (60 jours après la commande, sans jour de retrait). Tout est revérifié à
chaque visite. Chaque page porte `Referrer-Policy: no-referrer` et la balise
`<meta name="referrer" content="no-referrer">`, et le `.htaccess` de la gestion pose aussi l'en-tête :
l'adresse et son jeton ne partent jamais vers une autre page (C16-05).

Dans l'ordre :

| Cas | Réponse |
| --- | --- |
| jeton faux, lien changé ou périmé, commande inconnue ou effacée | 404 « Ce lien de paiement n'est plus valable », sans rien de la commande ni façon de payer promise |
| `POST …/aller` venu d'un autre site (`Sec-Fetch-Site: cross-site`) | 403, rien de créé |
| (chaque visite) | une page de Stripe ouverte depuis ce lien (origine `mail`) est relue d'abord ; si Stripe ne répond pas, le paiement reste incertain |
| commande annulée ou sans suite | « Commande annulée » : rien à payer ; payée en ligne : remboursement à venir (« Madame Cho s'en occupe »), puis fait (« peut mettre quelques jours ») |
| commande payée (ou paiement en ligne arrivé) | « Commande payée, merci » (ou « Paiement bien arrivé » s'il est à vérifier) |
| page de Stripe du lien encore ouverte, avec retour `…/fait`, paiement fini mais pas encore « payé », ou Stripe muet | « Paiement en cours de vérification », « ne payez pas une deuxième fois », « Recharger » ; pas de bouton « Payer » |
| interrupteur éteint, retirée, pas confirmée, pro, sans prix final, sous le minimum | « Paiement en ligne indisponible » et la raison |
| `/payer/<c>` (et GET ou HEAD de `…/aller`) | récapitulatif : référence, gâteaux de la carte par leur nom (une ligne hors carte : « Gâteau sur mesure »), retrait, « À payer : X € TTC » ; ni plaque, ni personnalisation, ni demande écrite ; formulaire (POST) « Payer X € en ligne » vers `…/aller` ; rien de créé chez Stripe |
| `POST …/aller` | sous le verrou `retenues.verrou`, commande relue et revérifiée : session ouverte depuis ce lien, du montant dû et valable encore 10 min, reprise ; session finie mais pas encore payée : rien de neuf, la page attend ; sinon l'ancienne est fermée (Stripe refuse de fermer une page payée : la relecture constate le paiement, et rien de neuf n'est créé) et une neuve est créée (voir « Session créée ») ; commande relue après la création : changée (payée, annulée, prix changé, interrupteur éteint), la page neuve est fermée aussitôt (« la commande a changé pendant l'ouverture ») ; sans page à ouvrir : 303 vers la page « Payer », qui redit l'état ; sinon 200, page intermédiaire « Ouverture du paiement sécurisé » (rafraîchissement immédiat vers Stripe et bouton « Ouvrir la page de paiement ») ; Stripe en panne : 503, « Si vous venez de payer, ne payez pas une deuxième fois », jamais « rien de débité » |
| `/payer/<c>/fait` | relecture forcée de la session ; payée : « Commande payée, merci » ; sinon « Paiement en cours de vérification » et « Recharger » |

Un formulaire (POST) : ouvrir le lien, ou le faire lire par un robot de messagerie, ne crée rien chez
Stripe (C16-02). Pas de redirection du formulaire vers Stripe : la politique de sécurité du site
(`form-action 'self'`) la bloquerait dans Chrome, qui l'applique aussi aux redirections ; la page
intermédiaire (rafraîchissement de durée nulle, qui la remplace dans l'historique) l'évite sans
élargir la politique. Avec `no-referrer`, le navigateur envoie le formulaire avec `Origin: null` : la
page ne s'appuie que sur le jeton et `Sec-Fetch-Site`. Constat comme au temps 2 (montant de la session
et montant dû du moment) ; reçu simple, sans « confirmée ».
