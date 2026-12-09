<?php
/*
 * Madame Cho : espace de gestion. Le paiement en ligne (spécification 006 du 28/11/2026, avenant 012 du 07/12/2026), par Stripe
 * Checkout depuis la décision d'Olivier du 07/12/2026 : « on part sur stripe alors uniquement pour le paiement direct, on garde Qonto sur
 * le reste (facturation, tap to pay). Pour les bûches on part sur un paiement direct dès la réservation, pas besoin d'échange de
 * confirmation (juste pour les bûches) ». Qonto ne sert plus au paiement en ligne : il reste en lecture seule (qonto.php).
 *
 * Ce qui s'allume (Paramètres › Paiement en ligne, éteint par défaut ; avenant du 09/12/2026, Olivier : « finalement on fait tout ce qu'on
 * avait dit », c'est-à-dire les décisions des 21 et 27/11/2026) :
 * - temps 2, « Réserver et payer » sur le site, pour un panier de gâteaux de la carte (marque « payer » du catalogue, posée par gen.py
 *   quand allergènes et conservation sont remplis), sans personnalisation. La place est retenue 30 minutes, le client paie sur la page de
 *   Stripe (même onglet) et revient sur le site ; la commande arrive confirmée et payée sans Youngmi (décision du 27/11/2026). Sans bûche,
 *   le client peut aussi envoyer sa demande sans payer ; avec une bûche (marque « buche »), il réserve seulement en payant, dans la limite
 *   d'un nombre de bûches par jour de retrait ;
 * - temps 1, le bouton « Payer en ligne » du mail de confirmation, pour une commande que Youngmi confirme : le lien du mail ne périme pas
 *   (madamecho.com/payer/<id>-<jeton>, signé avec le sel de la gestion) et ouvre une page de paiement de Stripe neuve quand le client
 *   touche « Payer » (une session vit 24 heures au plus), tant que la commande est confirmée, pas payée, et vaut au moins le minimum.
 * Le paiement n'est noté que sur la foi de Stripe : une notification signée (?p=stripe-notification) déclenche une relecture de la session
 * chez Stripe ; en secours, la page de suivi du site, l'ouverture de la commande et la tâche planifiée relisent aussi les sessions ouvertes.
 *
 * Droits chez Stripe : une clé limitée avec le seul droit « Checkout Sessions : écriture ». Le code crée une session et la ferme, rien
 * d'autre (liste fermée dans stripe_ecrire) ; il ne déplace jamais d'argent : un remboursement se fait par Youngmi dans Stripe. Le reçu
 * part tout seul (exception à R-01 décidée le 27/11/2026), par le même chemin que l'accusé de réception.
 * Aucun secret dans ce dépôt public : la clé et le secret des notifications sont dans la base (hors du site), jamais montrés, jamais
 * exportés, jamais lus par l'assistant. Les noms de colonnes de la 006 restent (dette notée dans la spécification 012) :
 * liens_paiement.qonto_id garde la session (cs_…), paiement_qonto_id et commandes.qonto_ref le paiement (pi_…).
 */
declare(strict_types=1);
namespace MadameCho\Gestion;

require_once __DIR__ . '/base.php';
require_once __DIR__ . '/modele.php';
require_once __DIR__ . '/vues.php';
require_once __DIR__ . '/email.php';
require_once __DIR__ . '/accuse.php';
require_once __DIR__ . '/push.php';   // « Paiement reçu » ou « Paiement à vérifier » au téléphone de Youngmi (spécification 008)

// En essai local (MC_ESSAI=1), MC_STRIPE=http://127.0.0.1:8774/ pointe vers un faux Stripe ; jamais en ligne.
define('GESTION_STRIPE_API', GESTION_ESSAI && getenv('MC_STRIPE') ? rtrim((string)getenv('MC_STRIPE'), '/') . '/' : 'https://api.stripe.com/');
/** La version de l'API de Stripe, fixée dans chaque appel (documentation lue le 07/12/2026). */
const STRIPE_VERSION = '2026-11-18.endive';

const PAIEMENT_ETATS = ['open' => 'Ouvert, pas encore payé', 'processing' => 'Paiement en cours', 'paid' => 'Payé', 'expired' => 'Expiré', 'canceled' => 'Annulé'];
/** Le moyen d'un paiement constaté : une carte (Apple Pay et Google Pay passent par une carte ; aucun autre moyen n'est permis). */
const PAIEMENT_MOYENS = ['card' => 'carte bancaire'];
/** Qui note un paiement constaté par la gestion, sur la foi de Stripe. */
const PAIEMENT_PAR = 'Stripe (paiement en ligne)';
/** Les étapes du remboursement, dans le tableau de bord de Stripe (aucun remboursement par la gestion). */
const PAIEMENT_ETAPES_STRIPE = 'Ouvrez Stripe (dashboard.stripe.com) avec le compte de Madame Cho › Paiements › cherchez la référence de la commande › touchez le paiement › « Rembourser » › montant entier › confirmez. Puis revenez ici et touchez « J\'ai remboursé dans Stripe ».';

/* ---------- Réglages ---------- */
function paiement_minimum(): int { $n = (int)parametre('paiement_minimum', '500'); return $n >= 100 && $n <= 100000 ? $n : 500; }
/** La place retenue pendant le paiement : de 30 à 60 minutes, car une session Stripe vit au moins 30 minutes. */
function paiement_retenue_minutes(): int { $n = (int)parametre('paiement_retenue_minutes', '30'); return $n >= 30 && $n <= 60 ? $n : 30; }
/** Le barème des frais, pour une estimation : [centièmes de pour cent, centimes fixes] (1,5 % + 0,25 € par défaut : carte européenne chez Stripe). */
function paiement_bareme(): array {
    $b = explode(',', (string)parametre('paiement_bareme', '150,25'));
    $pc = (int)($b[0] ?? 150); $fixe = (int)($b[1] ?? 25);
    return [$pc >= 0 && $pc <= 1000 ? $pc : 150, $fixe >= 0 && $fixe <= 500 ? $fixe : 25];
}
function paiement_frais_estimes(int $montant): int { [$pc, $fixe] = paiement_bareme(); return (int)round($montant * $pc / 10000) + $fixe; }
/** Le nombre de fiches payables en ligne (les bûches) au plus par jour de retrait ; 0 : pas encore donné, l'interrupteur reste éteint. */
function paiement_direct_max_jour(): int { $n = (int)parametre('paiement_direct_max_jour', '0'); return $n >= 1 && $n <= 500 ? $n : 0; }
function stripe_cle(): string { return (string)parametre('stripe_cle', ''); }
function stripe_secret(): string { return (string)parametre('stripe_webhook_secret', ''); }
/** Pourquoi une clé n'est pas acceptée ('' : elle l'est) : une clé limitée seulement, du mode réel en ligne et du mode test en essai. */
function stripe_cle_refus(string $cle): string {
    if (str_starts_with($cle, 'sk_')) return 'c\'est une clé secrète, qui peut tout faire dans Stripe : créez une clé limitée (elle commence par rk_live_), avec le seul droit « Checkout Sessions : écriture »';
    if (str_starts_with($cle, 'pk_')) return 'c\'est la clé publiable : il faut une clé limitée (elle commence par rk_live_)';
    if (!preg_match('/^rk_(live|test)_[A-Za-z0-9]{16,250}$/', $cle, $m)) return 'ce n\'est pas une clé limitée de Stripe (elle commence par rk_live_, sans espace)';
    if ($m[1] !== (GESTION_ESSAI ? 'test' : 'live')) return GESTION_ESSAI ? 'en essai, seulement une clé de test (rk_test_)' : 'c\'est une clé du mode test : il faut celle du mode réel (rk_live_)';
    return '';
}
function stripe_secret_refus(string $s): string {
    return preg_match('/^whsec_[A-Za-z0-9+\/=]{16,250}$/', $s) ? '' : 'collez la clé secrète de signature telle que Stripe l\'affiche : elle commence par whsec_, sans espace';
}
/** Tout est prêt chez Stripe : une clé limitée acceptée et le secret des notifications. */
function paiement_pret(): bool { return stripe_cle_refus(stripe_cle()) === '' && stripe_secret_refus(stripe_secret()) === ''; }
/** Un temps est-il allumé (et prêt) ? 1 : bouton « Payer en ligne » du mail de confirmation (son lien ouvre une session neuve à chaque
 *  fois : une session de Stripe vit 24 heures au plus) ; 2 : « Réserver et payer » sur le site, qui attend aussi le nombre de bûches par jour. */
function paiement_temps(int $n): bool {
    if (!paiement_pret()) return false;
    return match ($n) {
        1 => parametre('paiement_temps1', '0') === '1',
        2 => parametre('paiement_temps2', '0') === '1' && paiement_direct_max_jour() > 0,
        default => false,
    };
}
/** Le site peut-il proposer « Réserver et payer » ? Il faut aussi que les demandes du site s'enregistrent dans la gestion. */
function paiement_site_actif(): bool { return gestion_base_existante() && parametre('demandes_site') === '1' && paiement_temps(2); }

/* ---------- Stripe : les appels ---------- */
/** Un appel à Stripe, version de l'API fixée, champs en formulaire. Renvoie [code HTTP, réponse décodée]. La clé ne passe que dans
 *  l'en-tête, jamais au journal. $cle : une clé à essayer avant de l'enregistrer (sinon celle des Paramètres). */
function stripe_http(string $methode, string $chemin, array $champs = [], int $delai = 20, ?string $cle = null): array {
    if (!function_exists('curl_init')) throw new \RuntimeException('cURL manque sur ce serveur');
    $cle ??= stripe_cle();
    if ($cle === '') throw new \RuntimeException('clé de Stripe absente');
    $corps = http_build_query($champs, '', '&', PHP_QUERY_RFC1738);
    $ch = curl_init(GESTION_STRIPE_API . $chemin . ($methode === 'GET' && $corps !== '' ? '?' . $corps : ''));
    $o = [CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => min(10, $delai), CURLOPT_TIMEOUT => $delai,
          CURLOPT_HTTPHEADER => ['accept: application/json', 'user-agent: Gestion Madame Cho', 'authorization: Bearer ' . $cle, 'stripe-version: ' . STRIPE_VERSION]];
    if ($methode === 'POST') { $o[CURLOPT_POST] = true; $o[CURLOPT_POSTFIELDS] = $corps; }
    curl_setopt_array($ch, $o);
    $r = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    if (!is_string($r)) {
        error_log('madamecho gestion stripe : ' . curl_error($ch));
        throw new \RuntimeException('impossible de joindre Stripe');
    }
    return [$code, json_decode($r, true)];
}
/** Une erreur de Stripe, en clair. Le message de Stripe n'est jamais repris : il peut citer la fin de la clé. */
function stripe_erreur(int $code, mixed $j): string {
    $e = is_array($j) && is_array($j['error'] ?? null) ? $j['error'] : [];
    $c = preg_replace('/[^a-z_]/', '', (string)($e['code'] ?? '')) ?? '';
    $param = preg_replace('/[^A-Za-z0-9_\[\]]/', '', (string)($e['param'] ?? '')) ?? '';
    return match (true) {
        $code === 401 => 'clé refusée par Stripe (supprimée, expirée ou mal copiée)',
        $code === 403 => 'la clé n\'a pas le droit « Checkout Sessions : écriture » chez Stripe',
        $code === 404 => 'inconnu chez Stripe (autre compte, ou mode test)',
        $code === 429 => 'trop de demandes à Stripe, réessayez dans une minute',
        $code >= 500 => 'Stripe a un souci de son côté, réessayez plus tard',
        default => 'réponse inattendue de Stripe (code ' . $code . ($c !== '' ? ', ' . $c : '') . ($param !== '' ? ', ' . $param : '') . ')',
    };
}
/** La dernière erreur de clé ou de droit, montrée dans Paramètres (FR-016) ; effacée quand une clé est enregistrée. */
function stripe_noter_erreur(int $code, mixed $j): void {
    if (in_array($code, [401, 403], true)) parametre_ecrire('stripe_erreur', maintenant() . '|' . stripe_erreur($code, $j));
}
/** Les seules écritures chez Stripe : créer une session de paiement, fermer une session. Tout autre chemin est refusé ici, avant de partir. */
function stripe_ecrire(string $chemin, array $champs = [], int $delai = 20): array {
    if ($chemin !== 'v1/checkout/sessions' && !preg_match('#^v1/checkout/sessions/cs_[A-Za-z0-9_]{8,250}/expire$#', $chemin))
        throw new \LogicException('écriture chez Stripe refusée par la gestion : POST ' . $chemin);
    [$code, $j] = stripe_http('POST', $chemin, $champs, $delai);
    if ($code < 200 || $code >= 300) { stripe_noter_erreur($code, $j); throw new \RuntimeException(stripe_erreur($code, $j), $code); }
    return is_array($j) ? $j : [];
}
/** Relit une session chez Stripe (lecture seule). Une erreur porte le code HTTP (404 : inconnue de ce compte). */
function stripe_session(string $id): array {
    if (!preg_match('/^cs_[A-Za-z0-9_]{8,250}$/', $id)) throw new \RuntimeException('identifiant de session illisible');
    [$code, $j] = stripe_http('GET', 'v1/checkout/sessions/' . $id, [], 15);
    if ($code !== 200 || !is_array($j)) { stripe_noter_erreur($code, $j); throw new \RuntimeException(stripe_erreur($code, $j), $code); }
    return $j;
}
/** Essaie une clé avant de l'enregistrer, par des lectures seules : elle doit lire les sessions ('' si oui, sinon pourquoi). $trop devient
 *  true si elle lit aussi le solde, les clients ou les paiements : elle a plus de droits que nécessaire, et elle est refusée (audit n° 15,
 *  C15-04). Ces trois lectures repèrent les excès les plus courants, sans tout prouver : la grille des droits se vérifie dans Stripe. */
function stripe_essayer_cle(string $cle, ?bool &$trop = null): string {
    $trop = false;
    [$code, $j] = stripe_http('GET', 'v1/checkout/sessions', ['limit' => 1], 15, $cle);
    if ($code !== 200) return stripe_erreur($code, $j);
    foreach (['v1/balance' => [], 'v1/customers' => ['limit' => 1], 'v1/charges' => ['limit' => 1]] as $chemin => $q) {
        try { if (stripe_http('GET', $chemin, $q, 10, $cle)[0] === 200) { $trop = true; break; } } catch (\Throwable) {}
    }
    return '';
}
/** L'adresse du site où Stripe renvoie le client, dans le même onglet : ?paiement=fait ou ?paiement=annule, jamais de jeton. */
function paiement_retour(string $quoi): string {
    $hote = (string)($_SERVER['HTTP_HOST'] ?? '');
    $base = GESTION_ESSAI && preg_match('/^[a-z0-9.\-]+(:\d+)?$/i', $hote) ? (gestion_https() ? 'https' : 'http') . '://' . $hote : 'https://' . GESTION_DOMAINE;
    return $base . '/ma-demande/?paiement=' . $quoi;
}
/**
 * Crée la page de paiement chez Stripe (une session Checkout) et vérifie ce que Stripe annonce : montant, devise, mode réel en ligne ;
 * sinon la session est fermée aussitôt. $lignes : [nom, q, unitaire (centimes TTC)] ; $minutes : durée de vie de la page (35 à 65).
 * Envoyé à Stripe : la référence, les gâteaux et leurs prix, et l'email du client donné sur le site (pour la page de paiement), rien d'autre ;
 * la page du bouton du mail n'envoie pas d'email ($email vide) : la page de Stripe le demande au payeur (audit n° 16, C16-03).
 * $retours : [adresse après paiement, adresse si le client renonce] ; par défaut, la page « Ma demande » du site (temps 2).
 * Renvoie [identifiant cs_…, adresse de la page, échéance] ; rien n'est écrit dans la base ici.
 */
function stripe_session_nouvelle(array $lignes, int $montant, string $ref, string $email, int $minutes, array $retours = []): array {
    $champs = ['mode' => 'payment', 'locale' => 'fr', 'submit_type' => 'pay', 'allowed_payment_method_types' => ['card'],
               'success_url' => $retours[0] ?? paiement_retour('fait'), 'cancel_url' => $retours[1] ?? paiement_retour('annule'),
               'client_reference_id' => $ref, 'metadata' => ['commande' => $ref],
               'payment_intent_data' => ['description' => 'Commande ' . $ref . ' · Madame Cho', 'metadata' => ['commande' => $ref]],
               'expires_at' => time() + max(31, $minutes) * 60, 'line_items' => []];
    if (email_valide($email)) $champs['customer_email'] = $email;
    foreach ($lignes as $x)
        $champs['line_items'][] = ['price_data' => ['currency' => 'eur', 'unit_amount' => (int)$x['unitaire'], 'product_data' => ['name' => mb_substr((string)$x['nom'], 0, 250)]], 'quantity' => (int)$x['q']];
    $s = stripe_ecrire('v1/checkout/sessions', $champs, 15);
    $id = (string)($s['id'] ?? '');
    $url = (string)($s['url'] ?? '');
    if (!preg_match('/^cs_[A-Za-z0-9_]{8,250}$/', $id) || !preg_match(GESTION_ESSAI ? '#^https?://#' : '#^https://[a-z0-9.\-]+\.stripe\.com/#', $url))
        throw new \RuntimeException('réponse inattendue de Stripe (page de paiement)');
    $annonce = is_int($s['amount_total'] ?? null) ? $s['amount_total'] : null;
    if ($annonce !== $montant || strtolower((string)($s['currency'] ?? '')) !== 'eur' || (!GESTION_ESSAI && ($s['livemode'] ?? null) !== true)) {
        try { stripe_ecrire('v1/checkout/sessions/' . $id . '/expire', [], 10); } catch (\Throwable $e) { error_log('madamecho gestion paiement : session ' . $id . ' non fermée'); }
        error_log('madamecho gestion paiement : session différente (' . ($annonce ?? -1) . ' au lieu de ' . $montant . ')');
        throw new \RuntimeException('Stripe annonce un autre montant que celui de la commande (' . ($annonce === null ? '?' : euros($annonce)) . ' au lieu de ' . euros($montant) . ') : page de paiement fermée');
    }
    return [$id, $url, is_int($s['expires_at'] ?? null) ? date('Y-m-d H:i:s', $s['expires_at']) : ''];
}

/* ---------- Les liens (sessions de paiement) ---------- */
function lien(int $id): ?array { return ligne("SELECT * FROM liens_paiement WHERE id = ?", [$id]); }
function liens_de(int $commande): array { return lignes("SELECT * FROM liens_paiement WHERE commande_id = ? ORDER BY id DESC", [$commande]); }
/** Le lien ouvert d'une commande (au plus un), ou null. */
function lien_ouvert(int $commande): ?array { return ligne("SELECT * FROM liens_paiement WHERE commande_id = ? AND etat IN ('open', 'processing') ORDER BY id DESC LIMIT 1", [$commande]); }
function lien_paye(int $commande): ?array { return ligne("SELECT * FROM liens_paiement WHERE commande_id = ? AND paiement_qonto_id IS NOT NULL ORDER BY id DESC LIMIT 1", [$commande]); }
/** Ce que le client doit encore : le prix final, moins un ancien acompte déjà reçu. */
function montant_du(array $k): int { return max(0, montant_commande($k) - (($k['paiement'] ?? '') === 'acompte_recu' ? (int)$k['acompte'] : 0)); }
/** Pourquoi une commande ne peut pas être payée par le bouton du mail (temps 1) ('' : elle peut ; l'interrupteur compte aussi, voir paiement_temps). */
function lien_refus(array $k): string {
    if (!empty($k['efface_le'])) return 'commande effacée';
    if (($k['client_type'] ?? '') === 'professionnel' || ($k['type'] ?? '') === 'pro') return 'les professionnels paient sur facture';
    if (in_array($k['paiement'] ?? '', ['paye', 'rembourse'], true)) return 'déjà payée';
    // un paiement en ligne déjà arrivé (même « à vérifier ») : pas de second bouton, pour ne pas faire payer deux fois
    if (!empty($k['id']) && gestion_base_existante() && lien_paye((int)$k['id'])) return 'un paiement en ligne est déjà arrivé';
    if (($k['statut'] ?? '') === 'remise') return 'commande déjà retirée';
    if (!in_array($k['statut'] ?? '', ['confirmee'], true)) return 'la commande n\'est pas confirmée';
    if ($k['prix_final'] === null) return 'pas encore de prix final';
    if (montant_du($k) < paiement_minimum()) return 'montant sous le minimum du paiement en ligne (' . euros(paiement_minimum()) . ')';
    return '';
}
/** Le bouton « Payer en ligne » peut-il partir avec la confirmation de cette commande ? (non tant que son interrupteur est éteint) */
function paiement_propose(array $k): bool { return paiement_temps(1) && lien_refus($k) === ''; }
/** Garde une session créée chez Stripe ; renvoie sa ligne. */
function lien_garder(int $commande, string $qid, string $url, int $montant, string $origine, string $expire, ?string $retenue = null, ?string $suivi = null, ?string $par = null): array {
    $now = maintenant();
    q("INSERT INTO liens_paiement (commande_id, qonto_id, url, montant, origine, etat, cree_le, cree_par, expire_le, retenue_jusqua, suivi, maj_le) VALUES (?, ?, ?, ?, ?, 'open', ?, ?, ?, ?, ?, ?)",
      [$commande, $qid, $url, $montant, $origine, $now, $par ?? (auteur() ?: 'système'), $expire, $retenue, $suivi, $now]);
    return lien((int)db()->lastInsertId());
}
/** Le lien du temps 1 (bouton du mail de confirmation) : l'adresse fixe de la page « Payer en ligne » de la commande ; rien n'est créé
 *  chez Stripe à l'envoi du mail, la page de paiement s'ouvre quand le client touche « Payer » (page_payer). */
function lien_pour_commande(array $k): array {
    if (!paiement_temps(1)) throw new \DomainException('le bouton « Payer en ligne » est éteint dans les Paramètres');
    $r = lien_refus($k);
    if ($r !== '') throw new \DomainException($r);
    return ['url' => lien_payer_client($k)];
}
/** Le numéro du lien « Payer en ligne » d'une commande : 0 au départ ; « Changer le lien » (cadre « Paiement en ligne ») l'augmente, et
 *  l'ancien lien ne marche plus. La révocation d'un seul lien, sans toucher au sel de toute la gestion (audit n° 16, C16-03). */
function payer_version(int $id): int { return gestion_base_existante() ? (int)(val("SELECT version FROM payer_versions WHERE commande_id = ?", [$id]) ?? 0) : 0; }
/** Le jeton du lien « Payer en ligne » d'une commande : signé avec le sel de la gestion et le numéro du lien ; la page revérifie tout. */
function payer_jeton(array $k): string { return substr(hash_hmac('sha256', 'payer|' . (int)$k['id'] . '|' . $k['reference'] . '|' . payer_version((int)$k['id']), sel()), 0, 24); }
/** Le lien ne marche plus 7 jours après le jour du retrait (60 jours après la commande, sans jour de retrait) : une validité à la mesure de
 *  son usage, payer avant le retrait (audit n° 16, C16-03). */
function payer_perime(array $k): bool {
    $d = (string)($k['retrait_date'] ?? '');
    $fin = preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) ? strtotime($d . ' +8 days') : strtotime(substr((string)($k['recue_le'] ?? ''), 0, 10) . ' +61 days');
    return $fin !== false && time() >= $fin;
}
/** L'adresse du lien : madamecho.com/payer/<id>-<jeton> (réécrite vers ?p=payer par le .htaccess de la racine) ; $suite : 'aller' (où le
 *  formulaire « Payer … en ligne » envoie, POST seulement : audit n° 16, C16-02) ou 'fait' (retour de Stripe). */
function lien_payer_client(array $k, string $suite = ''): string {
    $c = (int)$k['id'] . '-' . payer_jeton($k);
    $suite = in_array($suite, ['aller', 'fait'], true) ? $suite : '';
    if (GESTION_ESSAI) return gestion_adresse() . u('payer', ['c' => $c] + ($suite !== '' ? ['suite' => $suite] : []));
    return 'https://' . GESTION_DOMAINE . '/payer/' . $c . ($suite !== '' ? '/' . $suite : '');
}
/** Ferme une session ouverte chez Stripe (le client ne peut plus payer avec) et la note annulée. Lève une erreur si Stripe ne répond pas :
 *  la session reste ouverte dans la gestion, et Youngmi peut réessayer depuis la commande. */
function lien_desactiver(array $l, string $raison, ?string $auteur = null): void {
    if (!in_array($l['etat'], ['open', 'processing'], true)) return;
    try {
        stripe_ecrire('v1/checkout/sessions/' . $l['qonto_id'] . '/expire', [], 10);
    } catch (\RuntimeException $e) {
        // Déjà payée ou déjà expirée chez Stripe : la relecture dit ce qu'il en est
        $r = lien_relire($l, true);
        if ($r && !in_array($r['etat'], ['open', 'processing'], true)) return;
        throw $e;
    }
    q("UPDATE liens_paiement SET etat = 'canceled', maj_le = ? WHERE id = ? AND etat IN ('open', 'processing') AND paiement_qonto_id IS NULL", [maintenant(), (int)$l['id']]);
    $k = commande((int)$l['commande_id']);
    evenement('paiement_lien', 'Page de paiement en ligne fermée (' . $raison . ')', ['commande' => (int)$l['commande_id'], 'client' => $k ? (int)$k['client_id'] : null], 'open', 'canceled', $auteur);
}
/** Après un changement de la commande : une session ouverte qui ne correspond plus (payée autrement, annulée, remise, prix changé) est
 *  fermée (FR-005, FR-006 de la 006). Appelé par commande_statut, commande_paiement et commande_modifier ; jamais bloquant. */
function paiement_commande_changee(int $id): void {
    if (!gestion_base_existante()) return;
    $ouverts = lignes("SELECT * FROM liens_paiement WHERE commande_id = ? AND etat IN ('open', 'processing') AND paiement_qonto_id IS NULL", [$id]);
    $k = $ouverts ? commande($id) : null;
    if (!$k) return;
    foreach ($ouverts as $o) {
        // Le prix compte aussi pour une session du site (audit n° 11, C11-01) : une session d'un autre montant ne doit plus pouvoir être payée
        $raison = match (true) {
            in_array($k['paiement'], ['paye', 'rembourse'], true) => 'commande payée autrement',
            in_array($k['statut'], ['annulee', 'remise', 'sans_suite'], true) => 'commande ' . mb_strtolower(STATUTS[$k['statut']]),
            montant_du($k) !== (int)$o['montant'] => 'prix changé',
            default => '',
        };
        if ($raison === '') continue;
        try { lien_desactiver($o, $raison); }
        catch (\Throwable $e) {
            error_log('madamecho gestion paiement : session ' . $o['id'] . ' non fermée : ' . $e->getMessage());
            evenement('paiement_lien', 'Page de paiement en ligne à fermer (' . $raison . ') : Stripe n\'a pas répondu, réessayez depuis la commande', ['commande' => $id, 'client' => (int)$k['client_id']], '', '', 'système');
        }
    }
}

/* ---------- Relire et constater ---------- */
/** Signale un problème sur la commande sans effacer la note d'un problème déjà ouvert : la nouvelle note s'ajoute à la suite. */
function probleme_ajouter(array $k, string $note): void {
    $avant = $k['probleme'] ? trim((string)$k['probleme_note']) : '';
    q("UPDATE commandes SET probleme = 1, probleme_note = ?, maj_le = ? WHERE id = ?", [$avant !== '' ? $avant . "\n" . $note : $note, maintenant(), (int)$k['id']]);
}
/** Relit une session chez Stripe (au plus toutes les $intervalle secondes, sauf $forcer) et en tire les conséquences : paiement constaté,
 *  ou, pour le site, paiement non abouti. Renvoie la ligne à jour. Seule la relecture compte, jamais une notification seule (FR-005). */
function lien_relire(array $l, bool $forcer = false, int $intervalle = 15): ?array {
    if ($l['paiement_qonto_id'] !== null) return $l;   // un paiement constaté ne change plus
    if (!$forcer && strtotime((string)$l['maj_le']) > time() - $intervalle) return $l;
    if (stripe_cle() === '') return $l;
    q("UPDATE liens_paiement SET maj_le = ? WHERE id = ?", [maintenant(), (int)$l['id']]);   // même si Stripe ne répond pas : pas d'appel en rafale
    try { $s = stripe_session((string)$l['qonto_id']); }
    catch (\RuntimeException $e) {
        // Inconnue de ce compte (clé d'un autre compte, mode test) : une session ne vit jamais plus de 24 heures, elle ne peut plus être payée
        if ($e->getCode() === 404 && strtotime((string)$l['cree_le']) < time() - 25 * 3600 && in_array($l['etat'], ['open', 'processing'], true)) {
            q("UPDATE liens_paiement SET etat = 'expired' WHERE id = ? AND paiement_qonto_id IS NULL", [(int)$l['id']]);
            return lien((int)$l['id']);
        }
        throw $e;
    }
    if ((string)($s['id'] ?? '') !== (string)$l['qonto_id']) throw new \RuntimeException('réponse inattendue de Stripe (session)');
    $statut = (string)($s['status'] ?? '');
    // Payée seulement quand Stripe dit « paid » (FR-005 ; audit n° 15, C15-07) : tout autre état (moyen différé, aucun paiement demandé,
    // champ absent) attend, sans rien noter
    $ps = $s['payment_status'] ?? null;
    if ($statut === 'complete' && $ps === 'paid') { paiement_constater($l, $s); return lien((int)$l['id']); }
    if ($statut === 'complete' && $ps !== 'unpaid') error_log('madamecho gestion paiement : session ' . $l['id'] . ' complète, état de paiement inattendu (' . (is_string($ps) ? preg_replace('/[^a-z_]/', '', $ps) : 'absent') . ')');
    $etat = match ($statut) {
        'open' => 'open',
        'complete' => 'processing',   // pas encore « paid » : moyen différé (jamais avec la carte seule) ou état inattendu, à relire
        'expired' => 'expired',
        default => throw new \RuntimeException('réponse inattendue de Stripe (état de la session)'),
    };
    $expire = is_int($s['expires_at'] ?? null) ? date('Y-m-d H:i:s', $s['expires_at']) : '';
    // Une session fermée par la gestion reste « annulée » (Stripe la dit « expirée »)
    q("UPDATE liens_paiement SET etat = CASE WHEN etat = 'canceled' AND ? = 'expired' THEN 'canceled' ELSE ? END, expire_le = CASE WHEN ? <> '' THEN ? ELSE expire_le END
       WHERE id = ? AND paiement_qonto_id IS NULL", [$etat, $etat, $expire, $expire, (int)$l['id']]);
    $l = lien((int)$l['id']);
    if ($l && $etat === 'expired' && $l['origine'] === 'site') paiement_non_abouti($l, 'page de paiement expirée chez Stripe', false);
    return $l;
}
/**
 * Un paiement réussi, lu chez Stripe (session « complete » et « paid ») : tout est noté en une transaction (lien payé, commande payée
 * « En ligne », retenue effacée, événement, reçu réservé), une seule fois grâce à l'identifiant unique du paiement (FR-009 de la 006) ;
 * puis le reçu part (exception à R-01). Pour le site, la commande devient confirmée. Un montant, une devise ou un mode (test) différents
 * ne sont jamais notés payés : la commande est signalée « à vérifier ». Renvoie true si ce paiement vient d'être constaté.
 */
function paiement_constater(array $l, array $s): bool {
    $pi = $s['payment_intent'] ?? null;
    $pid = is_array($pi) ? (string)($pi['id'] ?? '') : (string)($pi ?? '');
    if (!preg_match('/^pi_[A-Za-z0-9_]{8,250}$/', $pid)) $pid = (string)$s['id'];   // sans paiement nommé (montant nul) : la session elle-même
    $montant = is_int($s['amount_total'] ?? null) ? $s['amount_total'] : null;
    // Autre devise, ou session du mode test lue en ligne : jamais « payé » (FR-005)
    $etrange = strtolower((string)($s['currency'] ?? '')) !== 'eur' || (!GESTION_ESSAI && ($s['livemode'] ?? null) !== true);
    $paye_le = maintenant();   // une session ne dit pas l'heure du paiement : celle du constat (quelques secondes après, par la notification)
    $moyen = 'card';
    // L'adresse du payeur n'est pas gardée : la commande a déjà l'email du client (audit n° 11, C11-13, minimisation)
    $now = maintenant();
    $suite = '';   // après la transaction : 'payee' (commande du site confirmée), 'verifier' (à regarder avant de préparer), '' (rien de plus)
    $alertes = [];   // payée et confirmée, mais au-delà de la plage ou du nombre de bûches du jour : dit dans le mail et la notification (C15-02)
    $pdo = db();
    $pdo->beginTransaction();
    try {
        // Bon montant : celui de la session ET celui que la commande vaut encore (prix changé après la création : audit n° 11, C11-01)
        $k0 = commande((int)$l['commande_id']);
        $ferme = $k0 && ($k0['paiement'] === 'paye' || $k0['statut'] === 'annulee' || !empty($k0['efface_le']));
        $attendu = $k0 ? ($l['origine'] === 'site' ? montant_commande($k0) : montant_du($k0)) : null;
        $bon = !$etrange && $montant === (int)$l['montant'] && ($ferme || $attendu === null || $montant === $attendu);
        $n = q("UPDATE liens_paiement SET etat = 'paid', paiement_qonto_id = ?, paye_le = ?, moyen_detail = ?, payeur_email = '', paye_montant = ?, frais_estimes = ?,
                recu_envoye_le = ?, recu_etat = ?, maj_le = ? WHERE id = ? AND paiement_qonto_id IS NULL",
               [$pid, $paye_le, $moyen, $montant, $montant !== null ? paiement_frais_estimes($montant) : null, $bon ? $now : null, $bon ? 'reserve' : 'a_verifier', $now, (int)$l['id']])->rowCount();
        if ($n === 0) { $pdo->commit(); return false; }   // déjà constaté par un autre chemin
        q("DELETE FROM retenues WHERE commande_id = ?", [(int)$l['commande_id']]);
        $k = commande((int)$l['commande_id']);
        if (!$k) { $pdo->commit(); return false; }
        $liens = ['commande' => (int)$k['id'], 'client' => (int)$k['client_id']];
        $detail = euros((int)$montant) . ' par ' . PAIEMENT_MOYENS[$moyen] . ', le ' . date_fr($paye_le, 'heure');
        if (!$bon) {
            $pourquoi = match (true) {
                $etrange => 'Paiement en ligne à vérifier : Stripe annonce un paiement dans une autre devise ou du mode test.',
                $montant === (int)$l['montant'] => 'Paiement en ligne à vérifier : ' . euros((int)$montant) . ' reçus avec une page de paiement créée avant un changement de prix ; la commande vaut maintenant ' . euros((int)$attendu) . '.',
                default => 'Paiement en ligne à vérifier : Stripe annonce ' . ($montant === null ? 'un montant illisible' : euros($montant)) . ' au lieu de ' . euros((int)$l['montant']) . '.',
            };
            probleme_ajouter($k, $pourquoi . ' Rien n\'a été noté payé ni confirmé : regardez le paiement dans Stripe, appelez le client si besoin, puis notez le paiement à la main.');
            evenement('probleme', 'Paiement en ligne à vérifier : montant différent de celui de la commande', $liens, '', '1', 'système');
            $pdo->commit();
            notifier('paiement', (int)$k['id'], ['ref' => (string)$k['reference'], 'verifier' => true]);
            try { mail_interne_paiement((int)$k['id'], 'verifier', $pourquoi); } catch (\Throwable $e) { error_log('madamecho gestion paiement : mail interne non envoyé'); }
            return true;
        }
        if ($ferme) {
            // Payée deux fois (en ligne et au retrait), ou payée après l'annulation : rien n'est écrasé, la commande est signalée
            $note = $k['statut'] === 'annulee' ? 'Payée en ligne après son annulation (' . $detail . ') : à rembourser en entier dans Stripe.'
                                              : 'Payée deux fois : en ligne (' . $detail . ') et ' . mb_strtolower(MOYENS[$k['moyen']] ?? 'autrement') . ' : ' . euros((int)$montant) . ' à rembourser au client dans Stripe.';
            probleme_ajouter($k, $note);
            evenement('probleme', $note, $liens, '', '1', 'système');
            $suite = 'verifier';
            $pourquoi = $note;
        } else {
            q("UPDATE commandes SET paiement = 'paye', moyen = 'en_ligne', paiement_par = ?, paiement_le = ?, qonto_ref = ?, qonto_le = ?, qonto_par = ?, maj_le = ? WHERE id = ?",
              [PAIEMENT_PAR, $paye_le, $pid, $now, PAIEMENT_PAR, $now, (int)$k['id']]);
            evenement('paiement', 'Payé en ligne : ' . $detail, $liens, $k['paiement'], 'paye', 'système');
            if ($l['origine'] === 'site' && in_array($k['statut'], ['demande', 'proposition'], true)) {
                // Réservée et payée sur le site : confirmée sans Youngmi (décision du 27/11/2026), avec sa plage
                // Le prix payé (celui de la carte, sans personnalisation) devient le prix final : la commande ne le montre plus « indicatif »
                // (remarque d'Olivier sur l'essai réel du 09/12/2026)
                q("UPDATE commandes SET statut = 'confirmee', prix_final = COALESCE(prix_final, ?), dernier_echange = ?, maj_le = ? WHERE id = ?", [(int)$montant, $now, $now, (int)$k['id']]);
                evenement('statut', 'Confirmée : payée en ligne sur le site', $liens, $k['statut'], 'confirmee', 'site');
                $suite = 'payee';
                $kc = commande((int)$k['id']) ?? $k;
                $av = plage_avertissement($kc);
                if ($av !== '') {   // payée après la fin de la retenue, sur une plage devenue complète : acceptée, signalée
                    probleme_ajouter($kc, 'Payée en ligne sur une plage devenue complète entre-temps. ' . $av . ' Appelez le client si besoin.');
                    evenement('probleme', 'Plage dépassée par une commande payée en ligne', $liens, '', '1', 'système');
                    $alertes[] = 'la plage était complète entre-temps (' . rtrim($av, '.') . ')';
                }
                $ab = buches_avertissement(commande((int)$k['id']) ?? $kc);
                if ($ab !== '') {   // payée après la fin de la retenue, au-delà du nombre de bûches du jour (FR-013) : acceptée, signalée
                    probleme_ajouter(commande((int)$k['id']) ?? $kc, 'Payée en ligne au-delà du nombre de bûches du jour. ' . $ab . ' Appelez le client si besoin.');
                    evenement('probleme', 'Bûches du jour dépassées par une commande payée en ligne', $liens, '', '1', 'système');
                    $alertes[] = 'elle dépasse le nombre de bûches du jour (' . rtrim($ab, '.') . ')';
                }
            }
        }
        evenement('paiement_en_ligne', 'Paiement en ligne reçu : ' . $detail, $liens, $pid, (string)$montant, 'système');
        q("UPDATE clients SET dernier_echange = ? WHERE id = ?", [$now, (int)$k['client_id']]);
        $pdo->commit();
    } catch (\Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
    // Après la transaction : le reçu (une seule fois, réservé ci-dessus) ; à Madame Cho, « Commande payée en ligne » seulement pour une
    // commande du site vraiment confirmée par ce paiement, sinon « à vérifier, ne pas préparer » (audit n° 11, C11-03)
    $kp = commande((int)$l['commande_id']);
    if ($kp) notifier('paiement', (int)$kp['id'], ['ref' => (string)$kp['reference'], 'verifier' => $suite === 'verifier', 'depasse' => $alertes !== []]);
    try { recu_envoyer((int)$l['id'], 'système'); } catch (\Throwable $e) { error_log('madamecho gestion paiement : reçu non envoyé : ' . $e->getMessage()); }
    if ($suite !== '') {
        try { mail_interne_paiement((int)$l['commande_id'], $suite, $pourquoi ?? '', $alertes); } catch (\Throwable $e) { error_log('madamecho gestion paiement : mail interne non envoyé'); }
    }
    return true;
}

/* ---------- Le reçu (exception à R-01 décidée le 27/11/2026) ---------- */
/** Les détails du paiement pour le reçu. */
function recu_details(array $l): array {
    return ['montant' => (int)($l['paye_montant'] ?? $l['montant']), 'le' => (string)($l['paye_le'] ?? ''), 'moyen' => PAIEMENT_MOYENS[$l['moyen_detail']] ?? 'paiement en ligne',
            'ref' => (string)$l['paiement_qonto_id'], 'confirme' => $l['origine'] === 'site'];
}
/** Envoie le reçu d'un paiement constaté (tout seul, ou au toucher de Youngmi sur « Renvoyer le reçu ») : signé DKIM, copie à contact@,
 *  dans la même conversation que les autres mails de la commande, rangé dans les Échanges. Pour le site, il vaut confirmation.
 *  Renvoie 'envoye', 'sans_email', 'echec', 'doublon' (déjà en cours d'envoi) ou 'sans'. */
function recu_envoyer(int $lienId, string $auteur): string {
    $l = lien($lienId);
    if (!$l || $l['paiement_qonto_id'] === null || $l['recu_etat'] === 'a_verifier') return 'sans';
    $k = commande((int)$l['commande_id']);
    if (!$k) return 'sans';
    // Le reçu est « pris » avant l'envoi : l'envoi automatique et « Renvoyer le reçu » ne partent jamais ensemble (audit n° 11, C11-07) ;
    // un reçu resté « pris » plus de 15 minutes est signalé par la tâche planifiée
    $avant = $auteur === 'système' ? ['reserve'] : ['reserve', 'envoye', 'echec', 'sans_email'];
    if (q("UPDATE liens_paiement SET recu_etat = 'envoi', maj_le = ? WHERE id = ? AND recu_etat IN (" . implode(', ', array_fill(0, count($avant), '?')) . ")",
          array_merge([maintenant(), $lienId], $avant))->rowCount() === 0) return 'doublon';
    if (!email_valide((string)$k['client_email'])) { q("UPDATE liens_paiement SET recu_etat = 'sans_email' WHERE id = ?", [$lienId]); return 'sans_email'; }
    $d = recu_details($l);
    // « Confirmée » seulement si c'est ce paiement qui a confirmé la commande du site ; sinon (annulée, payée deux fois, à vérifier) un simple reçu
    $d['confirme'] = $d['confirme'] && $k['statut'] === 'confirmee' && $k['paiement'] === 'paye' && $k['moyen'] === 'en_ligne' && (string)$k['qonto_ref'] === (string)$l['paiement_qonto_id'];
    $m = mail_commande($k, 'paiement', ['paiement' => $d]);
    $mid = envoyer_email_client((string)$k['client_email'], $m['sujet'], $m['corps'], $m['html'], mail_refs((int)$k['id']), true);
    $liens = ['commande' => (int)$k['id'], 'client' => (int)$k['client_id']];
    if ($mid === '') {
        q("UPDATE liens_paiement SET recu_etat = 'echec' WHERE id = ?", [$lienId]);
        evenement('paiement_en_ligne', 'Reçu du paiement en ligne pas parti : à renvoyer depuis la commande', $liens, '', '', 'système');
        return 'echec';
    }
    $now = maintenant();
    q("UPDATE liens_paiement SET recu_etat = 'envoye', recu_envoye_le = ? WHERE id = ?", [$now, $lienId]);
    $type = $d['confirme'] ? 'confirmation' : 'paiement';   // pour le site, le reçu est aussi la confirmation (l'étape « confirmation envoyée » en tient compte)
    evenement('email_client', ($auteur === 'système' ? 'Reçu du paiement en ligne envoyé automatiquement à ' : 'Reçu du paiement en ligne renvoyé à ') . $k['client_email'] . ' : « ' . $m['sujet'] . ' »', $liens,
              'type:' . $type . ' mid:' . $mid . ($type === 'confirmation' ? ' rdv:' . rdv_cle($k) : ''), $m['corps'], $auteur);
    q("UPDATE commandes SET dernier_echange = ? WHERE id = ?", [$now, (int)$k['id']]);
    return 'envoye';
}

/* ---------- Les gâteaux payables en ligne, et les bûches : nombre par jour (spécification 012) ---------- */
/** Combien de bûches (marque « buche » du catalogue) dans ces lignes : celles du site (p) ou celles d'une commande (v = « produit|code »). */
function buches_nombre(array $lignes): int {
    $cat = catalogue()['produits'] ?? [];
    $n = 0;
    foreach ($lignes as $x) {
        if (!is_array($x)) continue;
        $p = (string)($x['p'] ?? explode('|', (string)($x['v'] ?? ''))[0]);
        if (!empty($cat[$p]['buche'])) $n += max(0, (int)($x['q'] ?? 0));
    }
    return $n;
}
/** Le panier est-il fait seulement de fiches payables en ligne (marque « payer » : les gâteaux de la carte) ? */
function panier_paiement_direct(array $lignes): bool {
    if (!$lignes) return false;
    $cat = catalogue()['produits'] ?? [];
    foreach ($lignes as $x) if (!is_array($x) || empty($cat[(string)($x['p'] ?? '')]['payer'])) return false;
    return true;
}
/** Les bûches d'un jour de retrait : commandes confirmées ou remises, et commandes dont la place est retenue pendant un paiement.
 *  $sauf : une commande à ne pas compter. */
function buches_du_jour(string $jour, int $sauf = 0): int {
    $n = 0;
    foreach (lignes("SELECT lignes FROM commandes WHERE retrait_date = ? AND efface_le IS NULL AND id <> ?
                     AND (statut IN ('confirmee', 'remise') OR id IN (SELECT commande_id FROM retenues WHERE jusqua > ?))", [$jour, $sauf, maintenant()]) as $k)
        $n += buches_nombre(json_decode((string)$k['lignes'], true) ?: []);
    return $n;
}
/** Le jour est-il complet pour les bûches (le site ne propose plus de payer) ? */
function buches_complet(string $jour): bool { $max = paiement_direct_max_jour(); return $max > 0 && buches_du_jour($jour) >= $max; }
/** Avertissement (sans blocage) quand cette commande ferait dépasser le nombre de bûches de son jour ; '' sinon. */
function buches_avertissement(array $k): string {
    $max = paiement_direct_max_jour();
    if ($max === 0 || empty($k['retrait_date']) || !empty($k['efface_le']) || !gestion_base_existante()) return '';
    $ici = buches_nombre($k['lignes_tab'] ?? (json_decode((string)($k['lignes'] ?? '[]'), true) ?: []));
    if ($ici === 0) return '';
    $total = buches_du_jour((string)$k['retrait_date'], (int)($k['id'] ?? 0)) + $ici;
    return $total > $max ? 'Bûches du ' . date_fr((string)$k['retrait_date'], 'jour') . ' : ' . $total . ' avec cette commande, pour ' . $max . ' au plus par jour.' : '';
}

/* ---------- Temps 2 : réserver et payer sur le site ---------- */
/** Les places retenues d'un jour par des paiements en cours, par plage (le site seulement, jamais l'Agenda de la gestion). */
function retenues_du_jour(string $jour, int $sauf = 0): array {
    $r = [];
    foreach (lignes("SELECT plage, COUNT(*) AS n FROM retenues WHERE jour = ? AND jusqua > ? AND commande_id <> ? GROUP BY plage", [$jour, maintenant(), $sauf]) as $x) $r[(string)$x['plage']] = (int)$x['n'];
    return $r;
}
/** Pourquoi le site ne propose pas de payer ce panier ('' : il peut). $d : pro, perso, besoin, lignes (avec p), total. */
function paiement_site_refus(array $d): string {
    if (!paiement_site_actif()) return 'Le paiement en ligne n\'est pas proposé pour le moment : envoyez votre demande, Madame Cho vous répond sous 24 heures.';
    if (!empty($d['pro']) || trim((string)($d['perso'] ?? '')) !== '' || trim((string)($d['besoin'] ?? '')) !== '' || !panier_paiement_direct($d['lignes'] ?? []))
        return 'Le paiement en ligne est proposé pour les gâteaux de la carte, sans personnalisation : pour votre demande, Madame Cho vous répond sous 24 heures.';
    // Avec une bûche, jamais « vous paierez au retrait » : elle se paie d'avance (audit n° 16, C16-06 ; seulement si le minimum dépasse son prix)
    if ((int)($d['total'] ?? 0) < paiement_minimum()) return 'Le paiement en ligne commence à ' . euros(paiement_minimum()) . (buches_nombre($d['lignes'] ?? []) > 0
        ? ' : appelez Madame Cho au 06 61 31 17 79 pour réserver ; la bûche se paie d\'avance, par virement.' : ' : envoyez votre demande, vous paierez au retrait.');
    return '';
}
/**
 * « Réserver et payer » (appelé par ma-demande/envoyer.php, après tous ses contrôles et sa limite d'envois). Sous un verrou : la plage et le
 * nombre de bûches du jour sont revérifiés (places retenues comprises), la page de paiement est créée chez Stripe, puis la commande est
 * enregistrée comme une demande avec sa retenue. Aucun mail à ce moment.
 * Renvoie ['ok' => true, 'url', 'suivi', 'jusqua', 'commande'] ou ['ok' => false, 'message'] (+ 'complet' si les bûches du jour manquent,
 * 'plage' si la plage n'est plus libre).
 * $d : les champs de enregistrer_demande(), plus total (centimes) ; chaque ligne : nom, libelle, q, prix (total de la ligne), p, c.
 */
function commander_et_payer(array $d): array {
    $refus = paiement_site_refus($d);
    if ($refus !== '') return ['ok' => false, 'message' => $refus];
    paiement_retenues_echues();
    $verrou = fopen(gestion_dossier() . '/retenues.verrou', 'c');
    if ($verrou === false) return ['ok' => false, 'message' => 'Le paiement en ligne n\'est pas possible pour le moment : envoyez votre demande sans payer.'];
    $sid = '';
    try {
        flock($verrou, LOCK_EX);
        $plage = plage_refusee((string)$d['date'], (string)$d['plage']);
        if ($plage !== '') return ['ok' => false, 'plage' => true, 'message' => $plage];
        // Le nombre de bûches du jour (FR-013), places retenues comprises, sous le même verrou que les plages ; jamais de chiffre au client
        $max = paiement_direct_max_jour();
        $ici = buches_nombre($d['lignes']);   // un panier sans bûche ne dépend pas du nombre de bûches du jour
        if ($max > 0 && $ici > 0 && buches_du_jour((string)$d['date']) + $ici > $max)
            return ['ok' => false, 'complet' => true, 'message' => 'Il ne reste plus assez de bûches pour un retrait le ' . date_fr((string)$d['date'], 'jour') . ' : choisissez un autre jour, ou appelez Madame Cho au 06 61 31 17 79.'];
        // Offre Duo de bûches : les bûches d'une paire partent chez Stripe à leur prix remisé (Stripe n'accepte pas de ligne négative) ;
        // en nombre impair, une bûche de la plus petite remise reste au plein tarif, sur sa propre ligne. La règle est celle que le
        // formulaire a appliquée au total montré au client (« duo »), sinon celle du jour ; la même est gardée avec la commande
        // (audit n° 17, C17-01). La remise de chaque ligne vient du seul calcul de la gestion (remise_duo_par_ligne).
        $regle = is_array($d['duo'] ?? null) ? duo_regle_lue($d['duo']) : duo_regle_du_jour();
        $moinsParLigne = remise_duo_par_ligne($d['lignes'], $regle);
        $lignes = []; $somme = 0;
        foreach (array_values($d['lignes']) as $i => $x) {
            $q = (int)$x['q']; $prix = (int)$x['prix'];
            if ($q < 1 || $prix < 1 || $prix % $q !== 0) return ['ok' => false, 'message' => 'Le paiement en ligne n\'est pas possible pour ce panier : envoyez votre demande sans payer.'];
            $unitaire = intdiv($prix, $q);
            $moins = (int)($regle[duo_cle($x)] ?? 0);                       // la remise d'une bûche de cette ligne dans une paire
            $enDuo = $moins > 0 ? intdiv((int)($moinsParLigne[$i] ?? 0), $moins) : 0;   // combien de ses bûches sont en duo
            if ($enDuo > 0 && $moins < $unitaire) {
                if ($q - $enDuo > 0) $lignes[] = ['nom' => $x['nom'] . ', ' . $x['libelle'], 'q' => $q - $enDuo, 'unitaire' => $unitaire];
                $lignes[] = ['nom' => $x['nom'] . ', ' . $x['libelle'] . ' (offre Duo)', 'q' => $enDuo, 'unitaire' => $unitaire - $moins];
                $somme += $prix - $enDuo * $moins;
            } else {
                $lignes[] = ['nom' => $x['nom'] . ', ' . $x['libelle'], 'q' => $q, 'unitaire' => $unitaire];
                $somme += $prix;
            }
        }
        if ($somme !== (int)$d['total']) return ['ok' => false, 'message' => 'Le paiement en ligne n\'est pas possible pour ce panier : envoyez votre demande sans payer.'];
        if (val("SELECT 1 FROM commandes WHERE reference = ?", [(string)$d['ref']])) return ['ok' => false, 'message' => 'Le paiement en ligne n\'a pas pu commencer : réessayez dans un instant.'];   // C11-02
        $minutes = paiement_retenue_minutes();
        try { [$sid, $url, $expire] = stripe_session_nouvelle($lignes, $somme, (string)$d['ref'], (string)$d['email'], $minutes + 5); }
        catch (\Throwable $e) {
            error_log('madamecho formulaire : page de paiement non créée (' . $e->getMessage() . ')');
            return ['ok' => false, 'message' => 'Le paiement en ligne ne répond pas pour le moment, et rien n\'a été débité : envoyez votre demande sans payer, Madame Cho vous répond sous 24 heures.'];
        }
        try {
            $id = enregistrer_demande(['duo' => $regle, 'paiement' => true] + $d);   // la règle Duo du total payé, gardée avec la commande
            if ($id <= 0) throw new \RuntimeException('commande non enregistrée');
        } catch (\Throwable $e) {   // la page créée ne doit pas rester payable sans commande (audit n° 11, C11-02)
            try { stripe_ecrire('v1/checkout/sessions/' . $sid . '/expire', [], 10); } catch (\Throwable) {}
            throw $e;
        }
        $jusqua = date('Y-m-d H:i:s', time() + $minutes * 60);
        $suivi = bin2hex(random_bytes(16));
        $pdo = db();
        $pdo->beginTransaction();
        try {
            q("INSERT OR REPLACE INTO retenues (commande_id, jour, plage, jusqua) VALUES (?, ?, ?, ?)", [$id, (string)$d['date'], (string)$d['plage'], $jusqua]);
            lien_garder($id, $sid, $url, $somme, 'site', $expire, $jusqua, $suivi, 'site');
            // Ce que le client a accepté, gardé avec la commande (audit n° 11, C11-12) : la case des conditions de commande, cochée, et le total
            evenement('paiement_lien', 'Le client a accepté les conditions de commande et paie en ligne sur le site (' . euros($somme) . ') : place retenue jusqu\'à ' . substr($jusqua, 11, 5), ['commande' => $id, 'client' => (int)val("SELECT client_id FROM commandes WHERE id = ?", [$id])], '', 'open', 'site');
            $pdo->commit();
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            // La commande est arrivée, mais sans paiement possible : elle devient une demande ordinaire (mail à Madame Cho, accusé au client)
            try { stripe_ecrire('v1/checkout/sessions/' . $sid . '/expire', [], 10); } catch (\Throwable) {}
            demande_sans_paiement($id, 'erreur technique au moment du paiement');
            error_log('madamecho formulaire : retenue non enregistrée (' . get_class($e) . ')');
            return ['ok' => false, 'envoyee' => true, 'ref' => (string)$d['ref'], 'message' => 'Le paiement en ligne n\'a pas pu commencer, et rien n\'a été débité. Votre demande est bien arrivée chez Madame Cho : elle vous répond sous 24 heures.'];
        }
        return ['ok' => true, 'commande' => $id, 'url' => $url, 'suivi' => $suivi, 'jusqua' => date('c', (int)strtotime($jusqua))];
    } finally {
        flock($verrou, LOCK_UN);
        fclose($verrou);
    }
}
/** Une commande du site qui ne sera pas payée en ligne devient une demande ordinaire (FR-032 de la 006) : Madame Cho reçoit le mail habituel
 *  d'une demande, et le client l'accusé de réception (exception à R-01 du 11/11/2026). */
function demande_sans_paiement(int $id, string $pourquoi): void {
    try { mail_interne_paiement($id, 'non_abouti', $pourquoi); } catch (\Throwable $e) { error_log('madamecho gestion paiement : mail interne non envoyé'); }
    try { accuser_reception_commande($id); } catch (\Throwable $e) { error_log('madamecho gestion paiement : accusé non envoyé'); }
}
/** Le paiement d'une commande du site n'a pas abouti (retenue échue, page expirée, client qui préfère payer au retrait) : page fermée,
 *  place libérée, commande marquée « paiement non abouti » ; une seule fois (la retenue effacée sert de garde). */
function paiement_non_abouti(array $l, string $pourquoi, bool $desactiver = true): bool {
    if ($desactiver && in_array($l['etat'], ['open', 'processing'], true)) {
        try { lien_desactiver($l, $pourquoi, 'système'); }
        catch (\Throwable $e) { error_log('madamecho gestion paiement : session ' . $l['id'] . ' non fermée (' . $e->getMessage() . ')'); return false; }
        $l = lien((int)$l['id']) ?? $l;
        if ($l['paiement_qonto_id'] !== null) return false;   // payé entre-temps : constaté par la relecture
    }
    if (q("DELETE FROM retenues WHERE commande_id = ?", [(int)$l['commande_id']])->rowCount() === 0) return false;
    $k = commande((int)$l['commande_id']);
    if (!$k) return false;
    evenement('paiement_non_abouti', 'Paiement en ligne non abouti (' . $pourquoi . ') : demande à traiter comme les autres', ['commande' => (int)$k['id'], 'client' => (int)$k['client_id']], 'open', $l['etat'], 'système');
    if ($k['statut'] === 'demande') demande_sans_paiement((int)$k['id'], $pourquoi);
    return true;
}
/** Stripe ne répond pas, ou le paiement est en cours : la place reste retenue 10 minutes de plus, au plus trois heures après la commande
 *  (audit n° 11, C11-04) ; ensuite, un paiement qui arrive quand même est accepté et signalé (« Plage dépassée »). */
function retenue_prolonger(array $l): void {
    if (strtotime((string)$l['cree_le']) < time() - 3 * 3600) return;
    q("UPDATE retenues SET jusqua = ? WHERE commande_id = ?", [date('Y-m-d H:i:s', time() + 600), (int)$l['commande_id']]);
}
/** Les retenues échues : chaque session est relue (un paiement arrivé est constaté), sinon fermée et la commande devient une demande. */
function paiement_retenues_echues(): void {
    foreach (lignes("SELECT l.* FROM retenues r JOIN liens_paiement l ON l.commande_id = r.commande_id AND l.origine = 'site' AND l.paiement_qonto_id IS NULL
                     WHERE r.jusqua <= ? ORDER BY r.jusqua LIMIT 20", [maintenant()]) as $l) {
        try {
            $l = lien_relire($l, true) ?? $l;
            if ($l['paiement_qonto_id'] !== null) continue;   // payé : constaté par la relecture
            if ($l['etat'] === 'processing') { retenue_prolonger($l); continue; }   // paiement en cours : on attend, la place reste prise
            if (!paiement_non_abouti($l, 'délai de paiement dépassé')) retenue_prolonger($l);
        } catch (\Throwable $e) {
            retenue_prolonger($l);
            error_log('madamecho gestion paiement : retenue ' . $l['commande_id'] . ' : ' . $e->getMessage());
        }
    }
    // Une retenue sans session ouverte (session jamais gardée) ne retient rien longtemps
    q("DELETE FROM retenues WHERE jusqua <= ? AND commande_id NOT IN (SELECT commande_id FROM liens_paiement WHERE paiement_qonto_id IS NULL AND etat IN ('open', 'processing'))", [date('Y-m-d H:i:s', time() - 3600)]);
}
/** La page de suivi du formulaire (suivi=<jeton>) : où en est le paiement, sans aucune donnée personnelle (FR-021 de la 006). */
function paiement_suivi(string $jeton, bool $sansPayer = false): array {
    if (!preg_match('/^[0-9a-f]{32}$/', $jeton) || !gestion_base_existante()) return ['etat' => 'inconnu'];
    $l = ligne("SELECT * FROM liens_paiement WHERE suivi = ?", [$jeton]);
    if (!$l || strtotime((string)$l['cree_le']) < time() - 86400) return ['etat' => 'inconnu'];
    try {
        paiement_retenues_echues();
        $l = lien((int)$l['id']) ?? $l;
        if (in_array($l['etat'], ['open', 'processing'], true)) $l = lien_relire($l, $sansPayer) ?? $l;
        if ($sansPayer && $l['etat'] === 'open' && $l['paiement_qonto_id'] === null) {
            paiement_non_abouti($l, 'le client a choisi d\'envoyer sa demande sans payer');
            $l = lien((int)$l['id']) ?? $l;
        }
    } catch (\Throwable $e) { error_log('madamecho formulaire : suivi du paiement : ' . $e->getMessage()); }
    if ($l['paiement_qonto_id'] !== null) {
        $k = commande((int)$l['commande_id']);
        if ($l['recu_etat'] !== 'a_verifier' && $k && $k['statut'] === 'confirmee' && $k['paiement'] === 'paye' && $k['moyen'] === 'en_ligne')
            return ['etat' => 'paye', 'message' => 'Paiement reçu : votre commande est confirmée. Un mail de confirmation, qui vaut reçu, vous a été envoyé.'];
        // Payé, mais pas confirmé (montant à vérifier, commande annulée entre-temps) : jamais « confirmée », jamais « rien n'a été débité »
        return ['etat' => 'verifier', 'message' => 'Votre paiement est bien arrivé. Madame Cho doit le vérifier avant de confirmer votre commande : elle vous écrit très vite. Ne payez pas une deuxième fois.'];
    }
    if (in_array($l['etat'], ['open', 'processing'], true))
        return ['etat' => 'attente'] + ($sansPayer ? ['message' => 'Votre paiement est en cours : attendez quelques instants avant de changer d\'avis.'] : []);
    return ['etat' => 'non_abouti', 'message' => $sansPayer ? 'Votre demande est envoyée, sans paiement : Madame Cho vous répond sous 24 heures. Vous paierez au retrait.'
                                                            : 'Le paiement n\'a pas abouti, et rien n\'a été débité : votre commande n\'est pas réservée. Votre demande est quand même arrivée chez Madame Cho : elle vous répond sous 24 heures.'];
}

/* ---------- Mails internes à contact@ ---------- */
/** Le mail à Madame Cho quand une commande du site est payée en ligne, ou quand son paiement n'a pas abouti (elle redevient une demande). */
function mail_interne_paiement(int $id, string $quoi, string $pourquoi = '', array $alertes = []): bool {
    $k = commande($id);
    if (!$k) return false;
    $nom = commande_client_nom($k);
    $quand = $k['retrait_date'] ? ucfirst(date_fr((string)$k['retrait_date'], 'jour')) . retrait_heure_phrase($k) : 'jour à convenir';
    if ($quoi === 'payee' && $alertes) {
        // Payée en retard, au-delà de la plage ou du nombre de bûches du jour : acceptée, mais Youngmi doit le voir tout de suite (C15-02)
        $sujet = 'À regarder : commande payée en ligne ' . $k['reference'] . ' au-delà du nombre prévu, retrait le ' . date('d/m', (int)strtotime((string)$k['retrait_date']));
        $tete = 'Nouvelle commande réservée et payée en ligne sur le site madamecho.com, déjà confirmée, et le client a reçu tout seul la confirmation qui vaut reçu. ATTENTION : payée après la fin de sa place retenue, ' . implode(' ; ', $alertes) . '. Regardez si vous pouvez la préparer ; sinon, appelez le client et remboursez-le en entier dans Stripe.';
    } elseif ($quoi === 'payee') {
        $sujet = 'Commande payée en ligne ' . $k['reference'] . ' : ' . $nom . ', retrait le ' . date('d/m', (int)strtotime((string)$k['retrait_date']));
        $tete = 'Nouvelle commande réservée et payée en ligne sur le site madamecho.com : elle est déjà confirmée, sa place est prise dans la plage, et le client a reçu tout seul la confirmation qui vaut reçu. Rien à répondre : préparez-la.';
    } elseif ($quoi === 'verifier') {
        $sujet = 'Paiement en ligne à vérifier ' . $k['reference'] . ' : ' . $nom;
        $tete = 'Un paiement en ligne est arrivé pour cette commande, mais il est à vérifier avant tout : ' . $pourquoi . ' Ne préparez pas la commande avant d\'avoir regardé le cadre « Paiement en ligne » de la commande.';
    } else {
        $sujet = 'Demande ' . $k['reference'] . ' : ' . $nom . ', retrait le ' . ($k['retrait_date'] ? date('d/m', (int)strtotime((string)$k['retrait_date'])) : '?') . ' (paiement en ligne non abouti)';
        $tete = 'Nouvelle demande reçue par le site madamecho.com. Le client avait choisi de payer en ligne, mais le paiement n\'a pas abouti (' . $pourquoi . ') : rien n\'a été débité, et rien n\'est réservé. C\'est une demande ordinaire, à traiter comme les autres (proposition, puis confirmation).';
    }
    $t = [$tete, '', 'Référence : ' . $k['reference'], '', 'RETRAIT', $quand, '', 'GÂTEAUX', lignes_email($k), 'Total : ' . euros(montant_commande($k)) . ' TTC' . ($quoi === 'payee' ? ', payé en ligne' : ''), '',
          'CLIENT', $nom, 'Email : ' . $k['client_email']];
    if ((string)$k['client_tel'] !== '') $t[] = 'Téléphone : ' . $k['client_tel'];
    $t[] = '';
    $t[] = 'Dans la gestion : https://' . GESTION_DOMAINE . '/gestion/?p=commande&ref=' . $k['reference'];
    $t[] = match (true) {
        $quoi === 'payee' && $alertes !== [] => '확인이 필요해요. 이미 확정되고 결제된 주문이지만, 그날 정해진 수(시간대 또는 뷔슈)를 넘었어요. 준비할 수 있는지 확인하고, 안 되면 고객에게 전화한 뒤 Stripe에서 전액 환불해 주세요.',
        $quoi === 'payee' => '관리 화면에서 확인해 주세요. 이미 확정되고 결제된 주문이에요.',
        $quoi === 'verifier' => '온라인 결제가 들어왔지만 확인이 필요해요. 관리 화면의 « 온라인 결제 »를 먼저 확인하고, 그 전에는 준비하지 마세요.',
        default => '관리 화면에서 다른 문의처럼 처리해 주세요. 온라인 결제는 되지 않았고, 예약된 것도 없어요.',
    };
    return envoyer_email(GESTION_COMPTE_INITIAL, $sujet, implode("\n", $t));
}

/* ---------- La notification signée de Stripe (?p=stripe-notification, sans session) ---------- */
/** L'en-tête Stripe-Signature (« t=…,v1=… », un ou plusieurs v1, les autres entrées ignorées) : HMAC-SHA256 de « t.corps brut » avec le
 *  secret de la destination (whsec_…, en entier), horodatage à moins de 5 minutes de $maintenant (0 : pas de contrôle de l'heure, pour l'essai). */
function stripe_signature_valide(string $entete, string $corps, string $secret, int $maintenant): bool {
    if ($secret === '' || strlen($entete) > 2000) return false;
    $t = ''; $v1 = [];
    foreach (explode(',', $entete) as $part) {
        [$c, $v] = array_pad(explode('=', trim($part), 2), 2, '');
        if ($c === 't' && $t === '') $t = $v;
        elseif ($c === 'v1' && preg_match('/^[0-9a-f]{64}$/', $v)) $v1[] = $v;
    }
    if (!ctype_digit($t) || !$v1) return false;
    if ($maintenant > 0 && abs($maintenant - (int)$t) > 300) return false;
    $attendu = hash_hmac('sha256', $t . '.' . $corps, $secret);
    foreach ($v1 as $v) if (hash_equals($attendu, $v)) return true;
    return false;
}
/** La session nommée par une notification (format « instantané » : data.object.id ; « léger » : related_object.id), si la gestion la connaît. */
function notification_session(array $j): ?array {
    $id = $j['data']['object']['id'] ?? ($j['related_object']['id'] ?? '');
    if (!is_string($id) || !preg_match('/^cs_[A-Za-z0-9_]{8,250}$/', $id)) return null;
    return ligne("SELECT * FROM liens_paiement WHERE qonto_id = ?", [$id]);
}
function page_stripe_notification(): never {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    header('X-Robots-Tag: noindex, nofollow');
    $fin = function (int $code, string $journal): never {
        http_response_code($code);
        echo $code === 200 ? '{"ok":true}' : '{}';
        error_log('madamecho gestion : notification Stripe ' . $journal);
        exit;
    };
    $brut = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' ? file_get_contents('php://input', false, null, 0, 262145) : false;
    if ($brut === false || $brut === '' || strlen($brut) > 262144) $fin(400, 'refusée (méthode ou taille)');
    if (!gestion_base_existante()) $fin(503, 'refusée (gestion pas ouverte)');
    if (!stripe_signature_valide((string)($_SERVER['HTTP_STRIPE_SIGNATURE'] ?? ''), $brut, stripe_secret(), time())) $fin(400, 'refusée (signature ou heure)');
    $j = json_decode($brut, true);
    $l = is_array($j) ? notification_session($j) : null;
    if (!$l) $fin(200, 'sans effet (session inconnue)');
    // La relecture chez Stripe d'abord (seule elle compte), puis la réponse (audit n° 15, C15-03) : si Stripe ne répond pas, ou si le constat
    // échoue, la gestion répond 503 et Stripe renvoie la notification plus tard, plusieurs fois pendant trois jours ; un paiement déjà
    // constaté ne l'est jamais deux fois (un événement, un reçu). Checkout attend cette réponse jusqu'à 10 secondes avant de renvoyer le
    // client sur le site : la relecture prend environ une seconde, et le client trouve sa commande déjà confirmée.
    ignore_user_abort(true);
    $avant = $l['etat'];
    try { $l = lien_relire($l, true) ?? $l; }
    catch (\Throwable $e) { $fin(503, 'à renvoyer par Stripe : relecture ou constat impossible (lien ' . $l['id'] . ') : ' . $e->getMessage()); }
    http_response_code(200);
    $r = '{"ok":true}';
    header('Content-Length: ' . strlen($r));
    header('Connection: close');
    echo $r;
    if (function_exists('fastcgi_finish_request')) fastcgi_finish_request();
    else { while (ob_get_level() > 0) ob_end_flush(); flush(); }
    error_log('madamecho gestion : notification Stripe acceptée (lien ' . $l['id'] . ', ' . $avant . ' → ' . $l['etat'] . ')');
    // Après la réponse : les places retenues échues (rangement, sans effet sur ce paiement)
    try { if ($l['origine'] === 'site' && $l['paiement_qonto_id'] === null) paiement_retenues_echues(); }
    catch (\Throwable $e) { error_log('madamecho gestion : places retenues échues non traitées : ' . $e->getMessage()); }
    exit;
}
/** L'adresse à donner à Stripe pour les notifications. */
function paiement_adresse_notification(): string { return GESTION_ESSAI ? gestion_adresse() . '?p=stripe-notification' : 'https://' . GESTION_DOMAINE . '/gestion/?p=stripe-notification'; }

/* ---------- Paramètres › Paiement en ligne ---------- */
/** Le bloc des réglages, administratrice seulement : les étapes dans l'ordre, puis l'interrupteur (éteint au départ). */
function bloc_reglages_paiement(): string {
    $cleOk = stripe_cle() !== '' && stripe_cle_refus(stripe_cle()) === '';
    $secretOk = stripe_secret_refus(stripe_secret()) === '';
    $etape = fn(bool $fait, string $texte) => '<li' . ($fait ? ' class="fait"' : '') . '>' . ($fait ? icone('valider') . ' ' : '') . $texte . '</li>';
    $chp = ['autocomplete' => 'off', 'spellcheck' => 'false', 'autocapitalize' => 'off', 'required' => true, 'maxlength' => '300'];
    $t = '<p>' . h('Les clients paient en ligne, par carte bancaire, Apple Pay ou Google Pay, grâce à Stripe : sur le site, en réservant les gâteaux de la carte (une commande avec une bûche se réserve seulement ainsi), ou par le bouton « Payer en ligne » du mail de confirmation. La gestion peut seulement ouvrir une page de paiement et la fermer : ni remboursement, ni virement. Rien n\'est proposé aux clients tant que les interrupteurs sont éteints.') . '</p>';
    $err = explode('|', (string)parametre('stripe_erreur', ''), 2);
    if (count($err) === 2 && $err[1] !== '') $t .= '<p class="erreur">' . icone('alerte') . ' ' . h('Dernière erreur de Stripe, le ' . date_fr($err[0], 'heure') . ' : ' . $err[1] . '.') . '</p>';
    $adresse = paiement_adresse_notification();
    $t .= '<ol class="aide marche">'
        . $etape($cleOk, fr_ko('Compte Stripe de Madame Cho : Youngmi en est la représentante, la connexion se fait avec contact@madamecho.com. Clé limitée : ouvrez <a href="https://dashboard.stripe.com/apikeys" target="_blank" rel="noopener">dashboard.stripe.com/apikeys</a> › « Créer une clé secrète » › « Créez votre propre intégration » › « Continuer » › « Autorisations personnalisées » › « Continuer » › « Checkout Sessions » sur « Écrire », tout le reste sur « Aucune » › « Continuer » › nom « Gestion Madame Cho » › « Créer une clé ». Copiez-la (elle commence par rk_live_), rangez-la dans Bitwarden et collez-la ici. Jamais « Accès complet » ni « Autoriser un agent d\'IA ».',
                               'Madame Cho의 Stripe 계정이에요. 대표는 Youngmi이고, 로그인은 contact@madamecho.com으로 해요. 제한 키: <a href="https://dashboard.stripe.com/apikeys" target="_blank" rel="noopener">dashboard.stripe.com/apikeys</a>를 열고 › « 비밀 키 만들기 » › « 직접 통합 만들기 » › « 계속 » › « 사용자 지정 권한 » › « 계속 » › « Checkout Sessions »는 « 쓰기 », 나머지는 모두 « 없음 » › « 계속 » › 이름 « Gestion Madame Cho » › « 키 만들기 ». 키를 복사해서(rk_live_로 시작해요) Bitwarden에 보관하고 여기에 붙여 넣으세요. « 전체 액세스 »나 « AI 에이전트 허용 »은 절대 고르지 마세요.')
            . formulaire('stripe_cle', champ('stripe_cle', $cleOk ? 'Remplacer la clé limitée' : 'Clé limitée de Stripe', '', $chp, 'Gardée hors du site, jamais réaffichée.') . bouton('Vérifier et enregistrer', 'secondaire')))
        . $etape($secretOk, fr_ko('Notifications : ouvrez <a href="https://dashboard.stripe.com/webhooks" target="_blank" rel="noopener">dashboard.stripe.com/webhooks</a> (Workbench › Webhooks) › « Ajouter une destination » › « Votre compte » › « Instantanée » › cochez checkout.session.completed, checkout.session.expired, checkout.session.async_payment_succeeded et checkout.session.async_payment_failed › « Continuer » › « Endpoint de webhook » › « Continuer » › adresse : <code translate="no">' . h($adresse) . '</code> › « Créer une destination ». Puis, sur la destination, l\'icône en forme d\'œil montre la clé secrète de signature (whsec_…) : copiez-la et collez-la ici. Ne touchez pas à la flèche ronde : elle change la clé.',
                                  '알림: <a href="https://dashboard.stripe.com/webhooks" target="_blank" rel="noopener">dashboard.stripe.com/webhooks</a>(Workbench › Webhooks)를 열고 › « 대상 추가 » › « 내 계정 » › « 스냅샷 » › checkout.session.completed, checkout.session.expired, checkout.session.async_payment_succeeded, checkout.session.async_payment_failed를 체크 › « 계속 » › « 웹훅 엔드포인트 » › « 계속 » › 주소: <code translate="no">' . h($adresse) . '</code> › « 대상 만들기 ». 그다음 대상 화면에서 눈 모양 아이콘을 누르면 서명 비밀 키(whsec_…)가 보여요. 복사해서 여기에 붙여 넣으세요. 둥근 화살표는 키를 바꾸니까 누르지 마세요.')
            . formulaire('stripe_secret', champ('stripe_secret', $secretOk ? 'Remplacer la clé secrète de signature' : 'Clé secrète de signature', '', $chp, 'Gardée hors du site, jamais réaffichée.') . bouton('Enregistrer', 'secondaire')))
        . '</ol>';
    $pret = paiement_pret();
    $t1 = parametre('paiement_temps1', '0') === '1';
    $t2 = parametre('paiement_temps2', '0') === '1';
    $max = paiement_direct_max_jour();
    [$pc, $fixe] = paiement_bareme();
    $t .= '<h3>' . h('Interrupteur et réglages') . '</h3>'
        . (!$pret ? '<p class="aide">' . h('Les interrupteurs s\'allument une fois la clé et la clé secrète de signature enregistrées ; « Réserver et payer » attend aussi le nombre de bûches par jour.') . '</p>' : '')
        . formulaire('paiement_reglages',
            case_a_cocher('temps2', h('« Réserver et payer » sur le site, pour les gâteaux de la carte'), $t2 && $pret && $max > 0)
            . case_a_cocher('temps1', h('Bouton « Payer en ligne » dans le mail de confirmation'), $t1 && $pret)
            . (parametre('demandes_site') !== '1' ? '<p class="aide">' . h('« Réserver et payer » attend aussi que les demandes du site s\'enregistrent dans la gestion.') . '</p>' : '')
            . '<div class="ligne-champs">'
            . champ('max_jour', 'Bûches au plus par jour de retrait', $max > 0 ? (string)$max : '', ['type' => 'number', 'min' => '1', 'max' => '500', 'step' => '1', 'inputmode' => 'numeric'])
            . champ('retenue', 'Place retenue pendant le paiement (minutes)', (string)paiement_retenue_minutes(), ['type' => 'number', 'min' => '30', 'max' => '60', 'step' => '1', 'inputmode' => 'numeric', 'required' => true])
            . '</div><div class="ligne-champs">'
            . champ('minimum', 'Montant minimum (€)', number_format(paiement_minimum() / 100, 2, ',', ''), ['inputmode' => 'decimal', 'required' => true])
            . champ('bareme_pc', 'Frais estimés : pourcentage', number_format($pc / 100, 2, ',', ''), ['inputmode' => 'decimal', 'required' => true])
            . champ('bareme_fixe', 'Frais estimés : fixe par paiement (€)', number_format($fixe / 100, 2, ',', ''), ['inputmode' => 'decimal', 'required' => true])
            . '</div><p class="aide">' . h('Le nombre de bûches compte celles des retraits confirmés et des paiements en cours ; au-delà, le site ne propose plus de réserver de bûche pour ce jour-là (les autres gâteaux ne sont pas comptés). Le barème sert seulement à estimer les frais de chaque paiement ; les frais réels sont dans le tableau de bord de Stripe.') . '</p>'
            . bouton('Enregistrer', 'secondaire'));
    if ($t1 || $t2) $t .= formulaire('paiement_desactiver', bouton('Couper le paiement en ligne', 'discret'), ['data-confirmer' => 'Couper le paiement en ligne ? Ni le site ni le bouton des mails ne proposent plus de payer ; les pages de paiement déjà ouvertes restent suivies jusqu\'à leur fin.']);
    if (stripe_cle() !== '' || stripe_secret() !== '')
        $t .= formulaire('stripe_oublier', bouton('Effacer les clés de Stripe', 'discret'), ['data-confirmer' => 'Effacer la clé et la clé secrète de Stripe de la gestion ? Le paiement en ligne s\'éteint.']);
    return bloc('Paiement en ligne', $t, '', 'paiement-en-ligne');
}
/** Les actions du bloc ; administratrice seulement (vérifié par l'appelant). Renvoie l'ancre. */
function reglages_paiement_action(string $a): string {
    switch ($a) {
        case 'stripe_cle':
            $cle = preg_replace('/\s+/', '', texte('stripe_cle', 300)) ?? '';
            if (($r = stripe_cle_refus($cle)) !== '') { flash('erreur', 'Clé non enregistrée : ' . $r . '.'); break; }
            $trop = false;
            try { $pb = stripe_essayer_cle($cle, $trop); } catch (\Throwable $e) { $pb = $e->getMessage(); }
            if ($pb !== '') { flash('erreur', 'Clé non enregistrée : ' . $pb . '.'); break; }
            if ($trop) { flash('erreur', 'Clé non enregistrée : elle a plus de droits que nécessaire. Dans Stripe, créez une clé limitée avec seulement « Checkout Sessions » sur « Écrire », tout le reste sur « Aucune », puis collez-la ici ; supprimez l\'autre clé dans Stripe.'); break; }
            parametre_ecrire('stripe_cle', $cle);
            parametre_ecrire('stripe_erreur', '');
            evenement('reglage', 'Paiement en ligne : clé limitée de Stripe enregistrée');
            flash('ok', 'Clé de Stripe vérifiée et enregistrée.');
            break;
        case 'stripe_secret':
            $s = preg_replace('/\s+/', '', texte('stripe_secret', 300)) ?? '';
            if (($r = stripe_secret_refus($s)) !== '') { flash('erreur', 'Clé secrète non enregistrée : ' . $r . '.'); break; }
            parametre_ecrire('stripe_webhook_secret', $s);
            evenement('reglage', 'Paiement en ligne : clé secrète des notifications de Stripe enregistrée');
            flash('ok', 'Clé secrète de signature enregistrée : Stripe peut prévenir la gestion à chaque paiement.');
            break;
        case 'stripe_oublier':
            // Une page de paiement encore ouverte doit pouvoir être relue jusqu'à sa fin : un paiement ne doit jamais passer inaperçu
            $ouverts = (int)val("SELECT COUNT(*) FROM liens_paiement WHERE etat IN ('open', 'processing') AND paiement_qonto_id IS NULL");
            if ($ouverts > 0) { flash('erreur', 'Des pages de paiement sont encore ouvertes : touchez d\'abord « Couper le paiement en ligne », puis revenez dans une heure. Rien n\'a été effacé.'); break; }
            foreach (['stripe_cle', 'stripe_webhook_secret', 'stripe_erreur', 'paiement_temps1', 'paiement_temps2'] as $c) parametre_ecrire($c, str_starts_with($c, 'paiement_') ? '0' : '');
            evenement('reglage', 'Paiement en ligne : clés de Stripe effacées, interrupteur éteint');
            flash('ok', 'Clés de Stripe effacées. Supprimez aussi la clé dans Stripe (dashboard.stripe.com/apikeys).');
            break;
        case 'paiement_desactiver':
            parametre_ecrire('paiement_temps1', '0');
            parametre_ecrire('paiement_temps2', '0');
            evenement('reglage', 'Paiement en ligne coupé (interrupteur éteint)');
            flash('ok', 'Paiement en ligne coupé. Les pages de paiement déjà ouvertes restent suivies jusqu\'à leur fin, et leurs reçus partent.');
            break;
        case 'paiement_reglages':
            $min = centimes(texte('minimum', 12));
            $ret = entier('retenue', 0, 999, 0);
            $maxTexte = trim(texte('max_jour', 6));
            $max = $maxTexte === '' ? 0 : (ctype_digit($maxTexte) ? (int)$maxTexte : -1);
            $pc = centimes(texte('bareme_pc', 12));
            $fixe = centimes(texte('bareme_fixe', 12));
            if ($min === null || $min < 100 || $min > 100000 || $ret < 30 || $ret > 60 || $max < 0 || $max > 500 || $pc === null || $pc < 0 || $pc > 1000 || $fixe === null || $fixe < 0 || $fixe > 500) {
                flash('erreur', 'Rien n\'a été changé : bûches par jour entre 1 et 500, place retenue entre 30 et 60 minutes, minimum entre 1 et 1 000 €, pourcentage entre 0 et 10, fixe entre 0 et 5 €.');
                break;
            }
            $avant = parametre('paiement_temps2', '0');
            $avant1 = parametre('paiement_temps1', '0');
            $maxAvant = paiement_direct_max_jour();
            $veut = !empty($_POST['temps2']);
            $veut1 = !empty($_POST['temps1']);
            // Pas d'interrupteur allumé d'avance : il n'agirait d'un coup qu'une fois tout prêt (audit n° 11, C11-08)
            $pret = paiement_pret();
            $apres = $veut && $pret && $max > 0 ? '1' : '0';
            $apres1 = $veut1 && $pret ? '1' : '0';
            parametre_ecrire('paiement_temps1', $apres1);   // bouton « Payer en ligne » du mail de confirmation (avenant du 09/12/2026)
            parametre_ecrire('paiement_temps2', $apres);
            parametre_ecrire('paiement_direct_max_jour', (string)$max);
            parametre_ecrire('paiement_minimum', (string)$min);
            parametre_ecrire('paiement_retenue_minutes', (string)$ret);
            parametre_ecrire('paiement_bareme', $pc . ',' . $fixe);
            if ($avant !== $apres) evenement('reglage', 'Paiement en ligne : « Réserver et payer » ' . ($apres === '1' ? 'allumé' : 'éteint'));
            if ($avant1 !== $apres1) evenement('reglage', 'Paiement en ligne : bouton « Payer en ligne » du mail de confirmation ' . ($apres1 === '1' ? 'allumé' : 'éteint'));
            if ($maxAvant !== $max) evenement('reglage', 'Paiement en ligne : bûches au plus par jour : ' . ($max > 0 ? (string)$max : 'pas de nombre'));
            flash('ok', 'Enregistré.' . (($veut && $apres === '0') || ($veut1 && $apres1 === '0') ? ($pret ? ' L\'interrupteur reste éteint : donnez d\'abord le nombre de bûches au plus par jour.' : ' L\'interrupteur reste éteint tant que la clé et la clé secrète de Stripe ne sont pas enregistrées.') : ''));
            break;
    }
    return 'paiement-en-ligne';
}

/* ---------- Tâche planifiée ---------- */
/** Relit les sessions ouvertes (paiement constaté même sans notification), traite les retenues échues ; chaque heure si la tâche planifiée
 *  d'OVH tourne toutes les heures. Sans effet tant que la clé n'est pas enregistrée. */
function paiement_tache(): array {
    if (!gestion_base_existante() || stripe_cle() === '') return [];
    $cr = ['relus' => 0, 'erreurs' => 0];
    paiement_retenues_echues();
    foreach (lignes("SELECT * FROM liens_paiement WHERE etat IN ('open', 'processing') AND paiement_qonto_id IS NULL AND maj_le < ? ORDER BY maj_le LIMIT 50", [date('Y-m-d H:i:s', time() - 600)]) as $l) {
        try { lien_relire($l, true); $cr['relus']++; } catch (\Throwable $e) { $cr['erreurs']++; error_log('madamecho gestion paiement : session ' . $l['id'] . ' non relue : ' . $e->getMessage()); }
    }
    // Un reçu resté « pris » plus de 15 minutes (arrêt en plein envoi) : signalé sur la commande, à vérifier puis renvoyer (C11-07)
    foreach (lignes("SELECT * FROM liens_paiement WHERE paiement_qonto_id IS NOT NULL AND recu_etat IN ('reserve', 'envoi') AND maj_le < ?", [date('Y-m-d H:i:s', time() - 900)]) as $l) {
        if (q("UPDATE liens_paiement SET recu_etat = 'echec' WHERE id = ? AND recu_etat IN ('reserve', 'envoi')", [(int)$l['id']])->rowCount() === 0) continue;
        if ($k = commande((int)$l['commande_id'])) {
            probleme_ajouter($k, 'Reçu du paiement en ligne pas confirmé : regardez dans les Échanges s\'il est parti, sinon touchez « Envoyer le reçu » dans « Paiement en ligne ».');
            evenement('paiement_en_ligne', 'Reçu du paiement en ligne pas parti : à renvoyer depuis la commande', ['commande' => (int)$k['id'], 'client' => (int)$k['client_id']], '', '', 'système');
        }
    }
    // Les sessions non payées des commandes disparues (corbeille vidée) : 40 jours après, plus rien ne les garde ; une session payée reste toujours
    q("DELETE FROM liens_paiement WHERE commande_id NOT IN (SELECT id FROM commandes) AND paiement_qonto_id IS NULL AND cree_le < ?", [date('Y-m-d H:i:s', time() - 40 * 86400)]);
    return $cr;
}

/* ---------- Rembourser ---------- */
/** Les paiements en ligne d'une commande à rendre en entier au client, chacun (FR-016 à FR-018 de la 006 ; audit n° 11, C11-05) : tous si
 *  elle est annulée ou payée autrement ; si elle est payée en ligne, tous sauf celui qui l'a réglée. Un paiement « à vérifier » n'y est pas :
 *  il se regarde d'abord dans Stripe (problème signalé sur la commande). */
function liens_a_rembourser(array $k): array {
    if (!gestion_base_existante() || ($k['paiement'] ?? '') === 'rembourse') return [];
    $payes = lignes("SELECT * FROM liens_paiement WHERE commande_id = ? AND paiement_qonto_id IS NOT NULL AND rembourse_le IS NULL AND recu_etat <> 'a_verifier' ORDER BY id", [(int)$k['id']]);
    if (!$payes) return [];
    if (($k['statut'] ?? '') === 'annulee' || (($k['paiement'] ?? '') === 'paye' && ($k['moyen'] ?? '') !== 'en_ligne')) return $payes;
    if (($k['paiement'] ?? '') === 'paye' && ($k['moyen'] ?? '') === 'en_ligne')
        return array_values(array_filter($payes, fn($l) => (string)$l['paiement_qonto_id'] !== (string)($k['qonto_ref'] ?? '')));
    return [];
}
/** La commande est-elle payée par un paiement en ligne constaté (pas noté à la main) ? Son paiement ne se change plus à la main. */
function paye_en_ligne(array $k): bool {
    return ($k['paiement'] ?? '') === 'paye' && ($k['moyen'] ?? '') === 'en_ligne' && (string)($k['qonto_ref'] ?? '') !== '' && gestion_base_existante()
        && (bool)val("SELECT 1 FROM liens_paiement WHERE commande_id = ? AND paiement_qonto_id = ?", [(int)$k['id'], (string)$k['qonto_ref']]);
}
function a_rembourser(array $k): int {
    return array_sum(array_map(fn($l) => (int)($l['paye_montant'] ?? $l['montant']), liens_a_rembourser($k)));
}
function rembourse_noter(int $id): string {
    $k = commande($id);
    $ls = $k ? liens_a_rembourser($k) : [];
    if (!$k || !$ls) return 'Rien à rembourser sur cette commande : rechargez la page.';
    $now = maintenant();
    foreach ($ls as $l) q("UPDATE liens_paiement SET rembourse_le = ?, rembourse_par = ? WHERE id = ? AND rembourse_le IS NULL", [$now, auteur(), (int)$l['id']]);
    $total = array_sum(array_map(fn($l) => (int)($l['paye_montant'] ?? $l['montant']), $ls));
    if ($k['statut'] === 'annulee') commande_paiement($id, 'rembourse', 'en_ligne', null, (string)$k['facture']);
    evenement('paiement_en_ligne', 'Paiement en ligne remboursé dans Stripe : ' . euros($total), ['commande' => $id, 'client' => (int)$k['client_id']], '', 'rembourse');
    return '';
}

/* ---------- Écrans de la commande ---------- */
/** Le bloc « Paiement en ligne » de la commande (FR-004 de la 006) : état des sessions, fermer, reçu, « À rembourser ». */
function bloc_paiement_en_ligne(array $k): string {
    $liens = gestion_base_existante() ? liens_de((int)$k['id']) : [];
    $temps1 = paiement_temps(1);
    if (!$liens && !$temps1) return '';
    $id = (int)$k['id'];
    $t = '';
    $retenue = ligne("SELECT * FROM retenues WHERE commande_id = ? AND jusqua > ?", [$id, maintenant()]);
    if ($retenue) $t .= '<p class="erreur">' . icone('alerte') . ' ' . h('Le client est en train de payer en ligne sur le site (place retenue jusqu\'à ' . substr((string)$retenue['jusqua'], 11, 5) . ') : attendez avant de lui répondre.') . '</p>';
    if (($r = a_rembourser($k)) > 0) {
        $t .= '<div class="a-rembourser"><p><b>' . h('À rembourser : ' . euros($r)) . '</b> ' . h($k['statut'] === 'annulee' ? '(payée en ligne puis annulée : Madame Cho ne garde rien).' : '(payée deux fois).') . '</p>'
            . (count(liens_a_rembourser($k)) > 1 ? '<p class="aide">' . h('Plusieurs paiements en ligne : remboursez chacun d\'eux dans Stripe.') . '</p>' : '')
            . '<p class="aide">' . h(PAIEMENT_ETAPES_STRIPE) . '</p>'
            . formulaire('rembourse_noter', bouton('J\'ai remboursé dans Stripe', 'principal'), ['data-confirmer' => 'Le remboursement de ' . euros($r) . ' est bien fait dans Stripe ?']) . '</div>';
    }
    $rows = '';
    foreach (array_slice($liens, 0, 5) as $l) {
        $etat = PAIEMENT_ETATS[$l['etat']] ?? $l['etat'];
        $quoi = '<b>' . h(euros((int)$l['montant'])) . '</b> · ' . h($etat) . ' · ' . h(match ($l['origine']) { 'site' => 'commandé sur le site', 'mail' => 'ouvert depuis le mail', default => 'lien créé' } . ' le ' . date_fr((string)$l['cree_le'], 'heure'));
        $suite = '';
        if ($l['paiement_qonto_id'] !== null) {
            $quoi = '<b>' . h(euros((int)($l['paye_montant'] ?? $l['montant']))) . '</b> · ' . h($l['recu_etat'] === 'a_verifier' ? 'Paiement à vérifier' : 'Payé le ' . date_fr((string)$l['paye_le'], 'heure'))
                  . ((string)$l['moyen_detail'] !== '' && isset(PAIEMENT_MOYENS[$l['moyen_detail']]) ? ' · ' . h(PAIEMENT_MOYENS[$l['moyen_detail']]) : '');
            if ($l['frais_estimes'] !== null) $suite .= '<p class="petit">' . h('Frais estimés : ' . euros((int)$l['frais_estimes']) . ' (barème des Paramètres ; les frais réels sont retenus sur les versements de Stripe)') . '</p>';
            if ($l['rembourse_le'] !== null) $suite .= '<p class="petit">' . h('Remboursé dans Stripe, noté le ' . date_fr((string)$l['rembourse_le'], 'heure') . ' par ' . $l['rembourse_par']) . '</p>';
            $recu = match ((string)$l['recu_etat']) {
                'envoye' => 'Reçu envoyé le ' . date_fr((string)$l['recu_envoye_le'], 'heure') . '.',
                'echec' => 'Le reçu n\'est pas parti (souci d\'envoi).',
                'sans_email' => 'Pas d\'email pour ce client : pas de reçu automatique.',
                'a_verifier' => 'Pas de reçu tant que le paiement n\'est pas vérifié.',
                default => 'Reçu en cours d\'envoi.',
            };
            if ($recu !== '') $suite .= '<p class="petit">' . h($recu) . '</p>';
            if (in_array($l['recu_etat'], ['envoye', 'echec', 'reserve', 'sans_email'], true) && email_valide((string)$k['client_email']))
                $suite .= formulaire('recu_renvoyer', '<input type="hidden" name="lien" value="' . (int)$l['id'] . '">' . bouton(in_array($l['recu_etat'], ['echec', 'sans_email'], true) ? 'Envoyer le reçu' : 'Renvoyer le reçu', 'secondaire'),
                                     ['data-confirmer' => 'Envoyer le reçu à ' . $k['client_email'] . ' ?']);
        } elseif ($l['etat'] === 'open') {
            $suite .= '<div class="actions">' . formulaire('lien_annuler', '<input type="hidden" name="lien" value="' . (int)$l['id'] . '">' . bouton('Fermer la page de paiement', 'discret'),
                                                                ['data-confirmer' => 'Fermer cette page de paiement ? Le client ne pourra plus payer avec.']) . '</div>';
        }
        $rows .= '<li><p>' . $quoi . '</p>' . $suite . '</li>';
    }
    if ($rows !== '') $t .= '<ul class="liste-simple liens-paiement">' . $rows . '</ul>';
    // Le lien « Payer en ligne » du client, à copier pour un SMS ou WhatsApp (client sans email, ou qui l'a perdu)
    // « Changer le lien » : l'ancien ne marche plus, par exemple si le client l'a transféré par erreur (audit n° 16, C16-03)
    if ($temps1 && lien_refus($k) === '')
        $t .= '<p class="aide">' . h('Lien « Payer en ligne » du client (' . euros(montant_du($k)) . '), à copier pour un SMS ou WhatsApp :') . '</p><p><code translate="no">' . h(lien_payer_client($k)) . '</code></p>'
            . '<div class="actions">' . formulaire('payer_lien_changer', bouton('Changer le lien', 'discret'), ['data-confirmer' => 'Changer le lien « Payer en ligne » ? L\'ancien lien ne marchera plus : renvoyez ensuite la confirmation, ou copiez le nouveau lien.']) . '</div>';
    return $t === '' ? '' : '<div class="paiement-en-ligne" id="paiement-en-ligne"><h3>' . h('Paiement en ligne') . '</h3>' . $t . '</div>';
}
/** Les actions du bloc ; renvoie le message du bandeau. Youngmi seulement (l'assistant ne touche jamais au paiement, FR-025 de la 006). */
function paiement_action(string $a, array $k): array {
    $id = (int)$k['id'];
    $lien = fn() => ($l = lien(entier('lien', 1))) && (int)$l['commande_id'] === $id ? $l : null;
    try {
        switch ($a) {
            case 'lien_annuler':
                $l = $lien();
                if (!$l || $l['etat'] !== 'open') return ['erreur', 'Cette page de paiement n\'est plus ouverte : rechargez la page.'];
                lien_desactiver($l, 'fermée par ' . auteur());
                $l = lien((int)$l['id']);
                return $l && $l['paiement_qonto_id'] !== null ? ['erreur', 'Trop tard : le client venait de payer. Le paiement est noté.'] : ['ok', 'Page de paiement fermée : le client ne peut plus payer avec.'];
            case 'recu_renvoyer':
                $l = $lien();
                if (!$l || $l['paiement_qonto_id'] === null) return ['erreur', 'Pas de paiement en ligne à reprendre : rechargez la page.'];
                $r = recu_envoyer((int)$l['id'], auteur());
                return match ($r) {
                    'envoye' => ['ok', 'Reçu envoyé au client. Une copie arrive dans contact@madamecho.com.'],
                    'doublon' => ['ok', 'Le reçu est déjà en cours d\'envoi.'],
                    default => ['erreur', 'Le reçu n\'est pas parti : réessayez dans un moment.'],
                };
            case 'rembourse_noter':
                $e = rembourse_noter($id);
                return $e === '' ? ['ok', 'Remboursement noté.'] : ['erreur', $e];
            case 'payer_lien_changer':
                // L'ancien lien « Payer en ligne » ne marche plus (audit n° 16, C16-03) ; une page de Stripe ouverte depuis lui est fermée
                $now = maintenant();
                q("INSERT OR IGNORE INTO payer_versions (commande_id, version, maj_le, maj_par) VALUES (?, 0, ?, ?)", [$id, $now, auteur()]);
                q("UPDATE payer_versions SET version = version + 1, maj_le = ?, maj_par = ? WHERE commande_id = ?", [$now, auteur(), $id]);
                evenement('paiement_lien', 'Lien « Payer en ligne » du client changé : l\'ancien ne marche plus', ['commande' => $id, 'client' => (int)$k['client_id']], '', '', auteur());
                $ferme = true;
                foreach (lignes("SELECT * FROM liens_paiement WHERE commande_id = ? AND origine = 'mail' AND etat IN ('open', 'processing') AND paiement_qonto_id IS NULL", [$id]) as $o) {
                    try { lien_desactiver($o, 'lien du mail changé par ' . auteur()); }
                    catch (\Throwable $e) { error_log('madamecho gestion paiement : session ' . $o['id'] . ' non fermée : ' . $e->getMessage()); $ferme = false; }
                }
                if (lien_paye($id)) return ['erreur', 'Lien changé, mais le client venait de payer : le paiement est noté.'];
                return $ferme ? ['ok', 'Lien changé : l\'ancien ne marche plus. Renvoyez la confirmation au client, ou copiez le nouveau lien.']
                              : ['erreur', 'Lien changé : l\'ancien ne marche plus. La page de paiement déjà ouverte n\'a pas pu être fermée (Stripe ne répond pas) : fermez-la ci-dessous dans un moment.'];
        }
    } catch (\DomainException $e) {
        return ['erreur', 'Pas de nouveau lien : ' . $e->getMessage() . '.'];
    } catch (\Throwable $e) {
        error_log('madamecho gestion paiement : ' . $a . ' : ' . $e->getMessage());
        return ['erreur', 'Stripe n\'a pas répondu (' . $e->getMessage() . ') : rien n\'a changé, réessayez dans un moment.'];
    }
    return ['erreur', ''];
}
/** À l'ouverture de la commande : une session ouverte est relue au plus une fois par minute (T011 de la 006). */
function paiement_relire_commande(int $id): void {
    if (!gestion_base_existante()) return;
    $l = lien_ouvert($id);
    if (!$l) return;
    try { lien_relire($l, false, 60); } catch (\Throwable $e) { error_log('madamecho gestion paiement : relecture à l\'ouverture : ' . $e->getMessage()); }
}
/** Statistiques : les paiements en ligne par mois (nombre, montant, frais estimés) et les versements de Stripe lus dans Qonto (T020 de la 006).
 *  Les frais réels sont la différence entre ce qui a été payé et ce que Stripe a versé, avec quelques jours de décalage. */
function paiement_statistiques(): string {
    if (!gestion_base_existante()) return '';
    $mois = [];
    foreach (lignes("SELECT substr(paye_le, 1, 7) AS m, COUNT(*) AS n, SUM(COALESCE(paye_montant, montant)) AS total, SUM(COALESCE(frais_estimes, 0)) AS frais,
                            SUM(CASE WHEN rembourse_le IS NOT NULL THEN COALESCE(paye_montant, montant) ELSE 0 END) AS rembourse
                     FROM liens_paiement WHERE paiement_qonto_id IS NOT NULL AND recu_etat <> 'a_verifier' GROUP BY m") as $x)
        $mois[(string)$x['m']] = ['n' => (int)$x['n'], 'total' => (int)$x['total'], 'frais' => (int)$x['frais'], 'rembourse' => (int)$x['rembourse'], 'verse' => 0];
    foreach (function_exists(__NAMESPACE__ . '\\rapprochement_ops_gardees') ? rapprochement_ops_gardees() : [] as $o) {
        if (($o['genre'] ?? '') !== 'en_ligne') continue;
        $m = substr((string)$o['jour'], 0, 7);
        $mois[$m] = ($mois[$m] ?? ['n' => 0, 'total' => 0, 'frais' => 0, 'rembourse' => 0, 'verse' => 0]);
        $mois[$m]['verse'] += (int)$o['centimes'];
    }
    if (!$mois) return '';
    krsort($mois);
    $rows = '';
    foreach (array_slice($mois, 0, 12, true) as $m => $x) {
        $rows .= '<tr><td>' . h(ucfirst(MOIS[(int)substr($m, 5, 2)]) . ' ' . substr($m, 0, 4)) . '</td><td class="nombre">' . $x['n'] . '</td>'
               . '<td class="nombre">' . h(euros($x['total'])) . '</td><td class="nombre">' . h(euros($x['frais'])) . '</td>'
               . '<td class="nombre">' . h($x['rembourse'] ? euros($x['rembourse']) : '—') . '</td><td class="nombre">' . h($x['verse'] ? euros($x['verse']) : '—') . '</td></tr>';
    }
    return bloc('Paiements en ligne', '<div class="defile"><table class="tableau"><thead><tr><th>Mois</th><th class="nombre">Paiements</th><th class="nombre">Payé TTC</th>'
        . '<th class="nombre">Frais estimés</th><th class="nombre">Remboursé</th><th class="nombre">Versé par Stripe</th></tr></thead><tbody>' . $rows . '</tbody></table></div>'
        . '<p class="aide">' . h('Stripe verse les paiements quelques jours plus tard, frais déduits. L\'écart entre « Payé » et « Versé » n\'est pas exactement les frais : il compte aussi les remboursements, les versements à cheval sur deux mois et le délai du premier versement. Les frais réels sont dans le tableau de bord de Stripe. Les versements viennent de la dernière lecture de Qonto.') . '</p>', '', 'paiements-en-ligne');
}
/** Pour l'assistant (FR-025 de la 006) : où en est le paiement en ligne, en clair, sans adresse de page ni donnée du payeur. */
function paiement_en_ligne_texte(array $k): string {
    if (!gestion_base_existante()) return '';
    $l = lien_paye((int)$k['id']) ?? (liens_de((int)$k['id'])[0] ?? null);
    if (!$l) return '';
    if ($l['paiement_qonto_id'] !== null && $l['recu_etat'] === 'a_verifier')
        return 'paiement en ligne reçu à vérifier (' . euros((int)($l['paye_montant'] ?? $l['montant'])) . ', montant différent de la commande) : rien n\'est noté payé ni confirmé, Youngmi le vérifie dans Stripe';
    if ($l['paiement_qonto_id'] !== null) return 'payée en ligne le ' . date_fr((string)$l['paye_le'], 'heure') . ' (' . euros((int)($l['paye_montant'] ?? $l['montant'])) . ')' . (($r = a_rembourser($k)) ? ', à rembourser ' . euros($r) . ' dans Stripe' : '') . ($l['rembourse_le'] !== null ? ', remboursée' : '');
    return 'page de paiement en ligne ' . mb_strtolower(PAIEMENT_ETATS[$l['etat']] ?? $l['etat']) . ' (' . euros((int)$l['montant']) . ')';
}

/* ---------- Temps 1 : la page du bouton « Payer en ligne » (?p=payer&c=<id>-<jeton>[&suite=aller|fait], publique) ---------- */
/**
 * Le client arrive du bouton de son mail de confirmation (ou d'un lien copié par Youngmi dans un SMS). Ni session ni cookie : le jeton
 * signé suffit, et tout est revérifié à chaque visite (commande confirmée, pas payée, au moins le minimum, bouton allumé, lien ni changé ni
 * périmé). Audit n° 16 : la page ne montre que le nécessaire (référence, gâteaux de la carte, retrait, montant ; ni plaque, ni
 * personnalisation, ni demande : C16-03), dit une annulation avant un paiement, et attend tant qu'un paiement reste incertain (C16-04).
 * - sans suite : le récapitulatif et le bouton « Payer … en ligne », un formulaire (POST) vers …/aller ;
 * - aller, en POST seulement (une simple visite, d'un robot de messagerie par exemple, montre le récapitulatif : C16-02) : payer_aller ;
 * - fait : le retour de Stripe ; la page de paiement est relue aussitôt, et la page dit « payée » ou « vérification en cours ».
 * Le reçu part tout seul, comme pour le site (exception à R-01) ; la commande passe « Payé · En ligne » sur la foi de Stripe seulement.
 */
function payer_page(int $code, string $titre, string $corps, string $tete = ''): never {
    entetes_securite();
    http_response_code($code);
    // Jamais l'adresse du lien (et son jeton) vers une autre page, même du site : l'en-tête, et la même consigne dans la page au cas où un
    // réglage du serveur écraserait l'en-tête (audit n° 16, C16-05 ; le .htaccess de la gestion pose aussi no-referrer)
    header('Referrer-Policy: no-referrer');
    $base = gestion_chemin();
    echo '<!doctype html><html lang="fr" translate="no"><head><meta charset="utf-8"><meta name="google" content="notranslate">'
       . '<meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex, nofollow"><meta name="referrer" content="no-referrer">' . $tete
       . '<title>' . h($titre) . ' · Madame Cho</title><link rel="stylesheet" href="' . h($base . fichier_versionne('gestion.css')) . '"></head>'
       . '<body class="deconnecte"><main class="page etroite payer-en-ligne">'
       . '<p><img src="' . h($base . '../assets/logo-chocolat.svg') . '" alt="Madame Cho" width="112" height="33"></p>'
       . '<h1>' . h($titre) . '</h1>' . $corps
       . '<p class="aide">' . h('Une question ? 06 61 31 17 79 (appel, SMS ou WhatsApp) ou contact@madamecho.com.') . '</p>'
       . '</main></body></html>';
    exit;
}
function page_payer(): never {
    $c = is_string($_GET['c'] ?? null) ? $_GET['c'] : '';
    $suite = is_string($_GET['suite'] ?? null) ? $_GET['suite'] : '';
    $poste = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
    if ($suite === 'aller' && !$poste) $suite = '';   // GET ou HEAD de …/aller : le récapitulatif, rien de créé ni de fermé (C16-02)
    $k = preg_match('/^(\d{1,9})-([0-9a-f]{24})$/', $c, $m) && gestion_base_existante() ? commande((int)$m[1]) : null;
    // Lien faux, changé, périmé, ou commande effacée : rien de la commande, et aucune façon de payer promise (C16-06)
    if (!$k || !hash_equals(payer_jeton($k), $m[2]) || !empty($k['efface_le']) || payer_perime($k))
        payer_page(404, 'Ce lien de paiement n\'est plus valable', '<p>' . h('Le lien a peut-être été changé, ou la commande a changé. Pour savoir comment la payer, contactez Madame Cho.') . '</p>');
    // Le formulaire vient de cette page : un envoi depuis un autre site est refusé, quand le navigateur le dit
    if ($suite === 'aller' && ($_SERVER['HTTP_SEC_FETCH_SITE'] ?? '') === 'cross-site')
        payer_page(403, 'Paiement en ligne indisponible', '<p>' . h('Pour payer, ouvrez le lien « Payer en ligne » de votre mail de confirmation.') . '</p>');
    $id = (int)$k['id'];
    $ref = (string)$k['reference'];
    $email = email_valide((string)$k['client_email']);
    // Une page de Stripe ouverte depuis ce lien est relue d'abord : un paiement fait est noté avant toute réponse. Si Stripe ne répond pas,
    // le paiement reste incertain : la page attend au lieu de proposer de payer (C16-04)
    $incertain = false;
    $ouvert = lien_ouvert($id);
    if ($ouvert && $ouvert['origine'] === 'mail') {
        try { $ouvert = lien_relire($ouvert, $suite === 'fait', 5); }
        catch (\Throwable $e) { $incertain = true; error_log('madamecho gestion paiement : relecture depuis la page « Payer » : ' . $e->getMessage()); }
        $k = commande($id) ?? $k;
    }
    // L'annulation d'abord : une commande payée en ligne puis annulée le dit, avec son remboursement (C16-04)
    if (in_array($k['statut'], ['annulee', 'sans_suite'], true)) {
        $enLigne = lignes("SELECT rembourse_le FROM liens_paiement WHERE commande_id = ? AND paiement_qonto_id IS NOT NULL", [$id]);
        payer_page(200, 'Commande annulée', '<p>' . h(match (true) {
            !$enLigne => 'La commande ' . $ref . ' est annulée : il n\'y a rien à payer.',
            in_array(null, array_column($enLigne, 'rembourse_le'), true) => 'La commande ' . $ref . ' est annulée. Votre paiement en ligne vous sera remboursé en entier : Madame Cho s\'en occupe, vous n\'avez rien à faire.',
            default => 'La commande ' . $ref . ' est annulée. Votre paiement en ligne vous a été remboursé en entier ; le remboursement peut mettre quelques jours à apparaître sur votre compte.',
        }) . '</p>');
    }
    $paye = lien_paye($id);
    if ($k['paiement'] === 'paye' || $paye) {
        $verifier = $paye && $paye['recu_etat'] === 'a_verifier' && $k['paiement'] !== 'paye';
        payer_page(200, $verifier ? 'Paiement bien arrivé' : 'Commande payée, merci', '<p>' . h($verifier
            ? 'Votre paiement est bien arrivé. Madame Cho le vérifie et revient vers vous ; ne payez pas une deuxième fois.'
            : 'La commande ' . $ref . ' est payée.' . ($paye && $email ? ' Votre reçu part par mail.' : '') . ' À très bientôt chez Madame Cho !') . '</p>');
    }
    // Paiement incertain (retour de Stripe pas encore confirmé, paiement fini mais pas encore « payé », Stripe muet) : la page attend, quel
    // que soit le chemin, sans bouton « Payer » ; « Recharger » relit encore (C16-04)
    if ($ouvert && $ouvert['origine'] === 'mail' && in_array($ouvert['etat'], ['open', 'processing'], true) && ($suite === 'fait' || $ouvert['etat'] === 'processing' || $incertain))
        payer_page(200, 'Paiement en cours de vérification', '<p>' . h('Nous vérifions le paiement de la commande ' . $ref . ' auprès de Stripe. Si vous venez de payer, ne payez pas une deuxième fois'
            . ($email ? ' : votre reçu partira par mail' : '') . '. Rechargez cette page dans un instant.') . '</p>'
            . '<p><a class="btn secondaire" href="' . h(lien_payer_client($k, $suite === 'fait' || $ouvert['etat'] === 'processing' ? 'fait' : '')) . '">' . h('Recharger') . '</a></p>');
    $refus = paiement_temps(1) ? lien_refus($k) : 'le paiement en ligne n\'est pas proposé pour le moment';
    if ($refus !== '')
        payer_page(200, 'Paiement en ligne indisponible', '<p>' . h('Le paiement en ligne n\'est pas possible pour la commande ' . $ref . ' (' . $refus . ').'
            . ($k['statut'] === 'remise' ? '' : (buche_davance($k, false) ?: ' Vous pouvez payer au retrait, par carte bancaire, en espèces ou par virement.'))) . '</p>');
    if ($suite === 'aller') payer_aller($k);
    // Le récapitulatif, le nécessaire seulement (C16-03) : les gâteaux de la carte par leur nom ; une ligne hors carte reste « Gâteau sur mesure »
    $du = montant_du($k);
    $V = variantes_toutes();
    $lignes = '';
    foreach ($k['lignes_tab'] as $x) {
        $v = $V[(string)($x['v'] ?? '')] ?? null;
        $lignes .= '<li>' . h((int)$x['q'] . ' × ' . ($v ? $v['nom'] . ((string)($v['libelle'] ?? '') !== '' ? ', ' . $v['libelle'] : '') : 'Gâteau sur mesure')) . '</li>';
    }
    if ($lignes === '' && (string)$k['perso'] !== '') $lignes = '<li>' . h('Gâteau sur mesure') . '</li>';
    payer_page(200, 'Payer votre commande en ligne',
        '<p>' . h('Commande ' . $ref . ', confirmée par Madame Cho.') . '</p>'
        . ($lignes !== '' ? '<ul>' . $lignes . '</ul>' : '')
        . '<p>' . h(retrait_email($k)) . '</p>'
        . '<p><b>' . h('À payer : ' . euros($du) . ' TTC') . '</b></p>'
        . '<form method="post" action="' . h(lien_payer_client($k, 'aller')) . '"><p><button type="submit" class="btn principal">' . h('Payer ' . euros($du) . ' en ligne') . '</button></p></form>'
        . '<p class="aide">' . h('Paiement sécurisé par Stripe, par carte bancaire, Apple Pay ou Google Pay : la page de paiement s\'ouvre, puis vous revenez ici. ' . payer_autrement($k) . ' Une commande payée en ligne puis annulée est remboursée en entier.') . '</p>'
        . '<p class="aide">' . h('Ce lien est personnel : ne le transférez pas.') . '</p>'
        . '<p class="aide"><a href="https://madamecho.com/conditions-de-commande/">' . h('Conditions de commande') . '</a></p>');
}
/**
 * « Payer … en ligne » (POST). Sous le verrou partagé avec les réservations du site, la commande est relue et revérifiée (bouton allumé,
 * confirmée, pas payée, aucun paiement en ligne arrivé, montant). Une page de Stripe ouverte depuis le mail, du bon montant et encore valable
 * 10 minutes, est reprise ; sinon l'ancienne est fermée d'abord, et si un paiement y est arrivé (Stripe refuse de fermer une page payée, la
 * relecture le constate) ou reste incertain, rien de neuf n'est créé (audit n° 16, C16-01). Après la création, la commande est relue encore :
 * changée pendant l'appel à Stripe (payée à la main, annulée, prix changé), la page neuve est fermée aussitôt ; un changement plus tardif la
 * trouve gardée, et paiement_commande_changee la ferme. Rien du client n'est envoyé à Stripe : sa page demande l'email au payeur (C16-03).
 * La page de Stripe s'ouvre ensuite par une page intermédiaire (rafraîchissement immédiat, et un bouton), jamais par une redirection du
 * formulaire vers Stripe : la politique du site n'envoie un formulaire que vers le site, et Chrome l'applique aussi aux redirections (C16-02).
 */
function payer_aller(array $k): never {
    $id = (int)$k['id'];
    $erreur = 'Le paiement en ligne ne répond pas pour le moment. Réessayez dans quelques minutes, ou payez ' . (buches_a_payer($k) > 0 ? 'par virement avant le retrait' : 'au retrait')
            . '. Si vous venez de payer, ne payez pas une deuxième fois.';
    $verrou = fopen(gestion_dossier() . '/retenues.verrou', 'c');
    if ($verrou === false) payer_page(503, 'Paiement en ligne indisponible', '<p>' . h($erreur) . '</p>');
    $url = ''; $vers = ''; $panne = false;   // sans page de Stripe à ouvrir, la page « Payer » redit l'état ($vers : '' ou 'fait')
    try {
        flock($verrou, LOCK_EX);
        $k = commande($id) ?? $k;
        $du = montant_du($k);
        $o = lien_ouvert($id);
        if (!paiement_temps(1) || lien_refus($k) !== '') $vers = '';   // payée, annulée ou changée pendant l'attente : la page le dit
        elseif ($o && $o['origine'] === 'mail' && $o['etat'] === 'open' && (int)$o['montant'] === $du && strtotime((string)$o['expire_le']) > time() + 600) $url = (string)$o['url'];
        elseif ($o && $o['etat'] === 'processing') $vers = 'fait';   // finie chez Stripe, pas encore payée : on attend, rien de neuf
        else {
            if ($o) {
                lien_desactiver($o, 'remplacée par une nouvelle page de paiement', 'système');   // lève une erreur si Stripe ne répond pas
                $k = commande($id) ?? $k;   // la fermeture a pu constater un paiement
            }
            if (!lien_ouvert($id) && lien_refus($k) === '') {
                $du = montant_du($k);
                [$sid, $url, $expire] = stripe_session_nouvelle([['nom' => 'Commande ' . $k['reference'] . ' · Madame Cho', 'q' => 1, 'unitaire' => $du]], $du, (string)$k['reference'], '', 60,
                                                                [lien_payer_client($k, 'fait'), lien_payer_client($k)]);
                $l = lien_garder($id, $sid, $url, $du, 'mail', $expire, null, null, 'client');
                evenement('paiement_lien', 'Le client ouvre une page de paiement en ligne depuis le mail de confirmation (' . euros($du) . ')', ['commande' => $id, 'client' => (int)$k['client_id']], '', 'open', 'client');
                $k2 = commande($id);
                if (!$k2 || !paiement_temps(1) || lien_refus($k2) !== '' || montant_du($k2) !== $du) {
                    $url = '';
                    lien_desactiver($l, 'la commande a changé pendant l\'ouverture', 'système');
                }
            }
        }
    } catch (\Throwable $e) {
        error_log('madamecho gestion paiement : page « Payer » : ' . $e->getMessage());
        $panne = true;
    } finally {
        flock($verrou, LOCK_UN);
        fclose($verrou);
    }
    if ($panne) payer_page(503, 'Paiement en ligne indisponible', '<p>' . h($erreur) . '</p>');
    if ($url === '') {
        header('Cache-Control: no-store, private');
        header('Referrer-Policy: no-referrer');
        header('Location: ' . lien_payer_client($k, $vers), true, 303);
        exit;
    }
    payer_page(200, 'Ouverture du paiement sécurisé', '<p>' . h('La page de paiement de Stripe s\'ouvre. Si rien ne se passe, touchez le bouton.') . '</p>'
        . '<p><a class="btn principal" href="' . h($url) . '">' . h('Ouvrir la page de paiement') . '</a></p>', '<meta http-equiv="refresh" content="0; url=' . h($url) . '">');
}
