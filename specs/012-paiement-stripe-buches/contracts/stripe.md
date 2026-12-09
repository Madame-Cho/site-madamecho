# Contrat : Stripe, la notification et le site

Version d'API fixée par chaque appel : `Stripe-Version: 2026-11-18.endive` (vérifiée dans la
documentation de Stripe le 2026-12-07). Clé : `Authorization: Bearer rk_live_…`, jamais au journal ;
le message d'erreur de Stripe n'est jamais repris (il peut citer la fin de la clé).

## Appels de la gestion à Stripe (liste fermée)

| Appel | Quand | Droit |
| --- | --- | --- |
| `GET v1/checkout/sessions?limit=1` | essai d'une clé avant de l'enregistrer | lecture |
| `GET v1/balance`, `GET v1/customers?limit=1`, `GET v1/charges?limit=1` | même essai : si l'un répond 200, la clé a trop de droits (avertissement) | lecture |
| `POST v1/checkout/sessions` | « Réserver et payer » | écriture |
| `GET v1/checkout/sessions/{cs_…}` | relecture (notification, suivi, fin de place, tâche horaire) | lecture |
| `POST v1/checkout/sessions/{cs_…}/expire` | fin de place, commande changée ou annulée, session différente de l'attendu | écriture |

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
- Session inconnue de la gestion : 200, sans effet. Sinon 200 tout de suite, puis relecture.
- Mauvaise signature ou trop vieille : 400, rien d'écrit.

## Site : `ma-demande/envoyer.php`

| Demande | Réponse |
| --- | --- |
| `verifier=1&date=…` | en plus de la 006 : `payer` (vrai si le site peut proposer « Réserver et payer »), `minimum` (centimes), `complet` (bûches du jour atteintes) |
| envoi avec `payer=1`, `total_vu` | `{ok, ref, paiement: {url, suivi, jusqua}}` ; le client part sur `url` dans le même onglet |
| refus (409) | `message` et l'un de : `complet` (plus de bûches ce jour-là), `plage` (plage prise entre-temps), `prix` (le total a changé) |
| `suivi=<jeton>` | `etat` : `attente`, `paye`, `verifier`, `non_abouti`, `inconnu` (avec un message pour le client) |
| `sans_payer=<jeton>` | la commande devient une demande ordinaire, si elle n'est pas payée |

Le jeton de suivi (32 caractères hexadécimaux) et le récapitulatif sans nom ni coordonnées restent
dans le stockage de l'onglet (`sessionStorage`, clé `mc-suivi`), jamais dans une adresse.
