<?php
declare(strict_types=1);
namespace MadameCho\Gestion;
/*
 * L'assistant personnel sur l'accueil (demande d'Olivier du 03/12/2026, spécification 010).
 * Les assistants d'Olivier (IA) qui lisent les emails de l'entreprise, la banque en lecture seule, les échéances… écrivent pour
 * Youngmi de petits messages, un par sujet à regarder. Elle les voit en haut de « Aujourd'hui », répond d'un toucher
 * (« Fait », « À discuter », « Plus tard ») et peut écrire un mot. Jamais de nom d'agent à l'écran : « Assistant personnel ».
 * - Chemin (choix d'Olivier, carte du 03/12/2026) : les agents écrivent dans un onglet réservé d'un classeur Google ; le script
 *   Google « Réponses des clients » de contact@ (même clé, Paramètres › Réponses des clients) porte les lignes ici et AJOUTE les
 *   réponses dans un second onglet, « Assistant personnel (retours) » (audit n° 14). Aucune IA n'écrit dans la gestion, aucune IA
 *   n'a de clé ni de compte ici.
 * - Ce n'est qu'une boîte de messages : un message ne change aucune donnée de la gestion, n'envoie aucun email (R-01) et
 *   n'est jamais lu comme une consigne. Son texte est affiché tel quel, échappé ; un lien n'est gardé que vers une adresse permise.
 * - Chaque réponse porte un numéro (rev) qui augmente à chaque toucher ; le script l'écrit dans l'onglet puis l'accuse avec ce
 *   numéro : une réponse changée entre-temps repart au passage suivant, aucune ne se perd. « Dernier passage complet » n'est noté
 *   qu'au bout du cycle (plus rien à écrire, ou accusé reçu) : c'est lui que surveille l'alerte (audit n° 14, C14-06).
 * - « Plus tard » : le message revient le lendemain. « À discuter » reste en haut, avant les nouveaux, jusqu'à « Fait ».
 * - Un agent qui voit lui-même qu'un point est réglé (un mail parti, une facture rangée…) ajoute à l'onglet une ligne « X.fait » :
 *   le message X passe à « Fait », par « Assistant personnel », avec ce qu'il a vu ; il quitte l'accueil et Youngmi peut toujours
 *   changer la réponse (choix d'Olivier du 10/12/2026). Jamais pour un message « À discuter » : c'est elle qui le clôt.
 * - Le bouton du lien dit où il mène (Gmail, Drive, la gestion, Qonto…) ; un écran de la gestion s'ouvre dans le même onglet.
 * - Éteint par défaut (Paramètres › Réponses des clients › Assistant personnel). Éteint : rien n'est pris, rien n'est affiché.
 * - Vu par les administrateurs seulement (les messages parlent de la banque, des factures, des démarches).
 * - Gardé 12 mois, puis effacé par la tâche de nuit ; un client effacé (RGPD) l'est aussi de ces messages (nom, entreprise, email,
 *   téléphone sous ses différentes écritures, lien vidé), et le script vide leurs textes dans les deux onglets.
 */

const PERSONNEL_MAX_PAR_APPEL = 50;
const PERSONNEL_MAX_OCTETS = 400000;   // un envoi du script : 50 messages de 600 caractères tiennent largement
const PERSONNEL_MAX_TEXTE = 600;       // caractères par langue : un message court, pas un rapport (au-delà, coupé avec « … »)
const PERSONNEL_MAX_MOT = 500;         // le mot de Youngmi
const PERSONNEL_MAX_ATTENTE = 200;     // au-delà de 200 messages sans réponse, les dépôts attendent (onglet emballé ou erreur d'un agent) :
                                       // le script ne note rien et réessaie à chaque passage (audit n° 14, C14-05)
const PERSONNEL_GARDE_MOIS = 12;
const PERSONNEL_ACCUEIL = 8;           // au plus 8 messages sur l'accueil, le reste dans « Tous les messages »
const PERSONNEL_PAGE = 50;             // « Tous les messages » : 50 par page, les messages ouverts d'abord (audit n° 14, C14-07)
const PERSONNEL_NETTOYER_MAX = 2000;   // identifiants dont les textes sont à vider dans les onglets (clients effacés), en attente du script
const PERSONNEL_SILENCE_H = 3;         // le script passe toutes les 5 minutes : aucun passage complet depuis 3 h, alerte dans Paramètres
const PERSONNEL_SILENCE_ACCUEIL_H = 24;// et sur l'accueil des administrateurs après 24 h, comme pour les réponses des clients
const PERSONNEL_NOTIF_CALME = 600;     // une notification par passage d'agent : 10 minutes sans nouveau message avant de prévenir
const PERSONNEL_NOTIF_HEURES = [7, 21];// jamais de notification la nuit : celles de la nuit partent à 7 h
// Administratif et Marketing : choix d'Olivier du 10/12/2026 (l'assistant parle de tout ce qui peut aider Youngmi)
const PERSONNEL_SUJETS = ['emails' => 'Emails', 'banque' => 'Banque', 'administratif' => 'Administratif', 'obligations' => 'Obligations',
                          'achats' => 'Achats', 'marketing' => 'Marketing', 'taches' => 'À faire', 'autre' => 'Divers'];
// Les seules adresses vers lesquelles un message peut mener, avec le texte de leur bouton (le reste du lien est perdu, le texte
// reste). Adresse exacte, jamais « tout sous-domaine » : ni checkout.stripe.com (payer un inconnu), ni www.google.com/url (renvoi
// vers n'importe où), ni l.instagram.com. Sites officiels de l'administratif et du marketing : choix d'Olivier du 10/12/2026.
const PERSONNEL_LIENS = ['docs.google.com' => 'Ouvrir le document', 'drive.google.com' => 'Ouvrir dans le Drive', 'mail.google.com' => 'Ouvrir dans Gmail',
                         'app.qonto.com' => 'Ouvrir dans Qonto', 'madamecho.com' => 'Ouvrir la page du site', 'www.madamecho.com' => 'Ouvrir la page du site',
                         'www.impots.gouv.fr' => 'Ouvrir sur impots.gouv.fr', 'cfspro.impots.gouv.fr' => 'Ouvrir sur impots.gouv.fr',
                         'www.urssaf.fr' => 'Ouvrir sur urssaf.fr', 'www.net-entreprises.fr' => 'Ouvrir sur net-entreprises.fr',
                         'entreprendre.service-public.fr' => 'Ouvrir sur service-public.fr', 'www.service-public.fr' => 'Ouvrir sur service-public.fr',
                         'business.google.com' => 'Ouvrir la fiche Google', 'www.instagram.com' => 'Ouvrir dans Instagram',
                         'app.brevo.com' => 'Ouvrir dans Brevo', 'dashboard.stripe.com' => 'Ouvrir dans Stripe'];
const PERSONNEL_PAR_ASSISTANT = 'Assistant personnel';   // « qui a répondu » quand un agent a vu lui-même que c'est fait

function personnel_actif(): bool { return reponses_actif() && parametre('personnel_actif') === '1'; }
/** Qui voit et répond : les administrateurs. */
function personnel_acces(): bool { return personnel_actif() && est_admin(); }

/** Un texte déposé : une suite de lignes sans caractère de commande ; au-delà de la longueur permise, coupé avec « … » (jamais en silence). */
function personnel_propre(mixed $t, int $max): string {
    if (!is_string($t)) return '';
    $t = str_replace(["\r\n", "\r"], "\n", $t);
    $t = (string)preg_replace('/[^\P{C}\n]+/u', '', $t);          // caractères de commande et invisibles, sauf le saut de ligne
    $t = trim((string)preg_replace('/\n{3,}/', "\n\n", $t));
    return mb_strlen($t) > $max ? rtrim(mb_substr($t, 0, $max - 1)) . '…' : $t;
}
/** Le lien d'un message : https, vers une adresse permise, sans identifiant dans l'adresse ; sinon rien. */
function personnel_lien(mixed $l): string {
    if (!is_string($l)) return '';
    $l = trim($l);
    if ($l === '' || strlen($l) > 500 || preg_match('/[\s<>"\'\\\\]/', $l)) return '';
    $p = parse_url($l);
    if (!is_array($p) || ($p['scheme'] ?? '') !== 'https' || isset($p['user']) || isset($p['pass']) || isset($p['port'])) return '';
    return array_key_exists(strtolower((string)($p['host'] ?? '')), PERSONNEL_LIENS) ? $l : '';
}
/** Un lien (déjà gardé par personnel_lien) qui mène à un écran de la gestion : il s'ouvre dans le même onglet. */
function personnel_lien_gestion(string $l): bool {
    $p = parse_url($l);
    return is_array($p) && in_array(strtolower((string)($p['host'] ?? '')), ['madamecho.com', 'www.madamecho.com'], true)
        && preg_match('#^/gestion(/|$)#', (string)($p['path'] ?? '')) === 1;
}
/** L'adresse du bouton : un écran de la gestion par son seul chemin (même site, avec ou sans www : la session suit), le reste tel quel. */
function personnel_lien_href(string $l): string {
    if (!personnel_lien_gestion($l)) return $l;
    $p = parse_url($l);
    return (string)$p['path'] . (isset($p['query']) ? '?' . $p['query'] : '') . (isset($p['fragment']) ? '#' . $p['fragment'] : '');
}
/** Le texte du bouton d'un lien : où il mène (« Ouvrir dans Gmail », « Ouvrir dans la gestion »…). */
function personnel_lien_libelle(string $l): string {
    if (personnel_lien_gestion($l)) return 'Ouvrir dans la gestion';
    $p = parse_url($l);
    return PERSONNEL_LIENS[strtolower((string)(is_array($p) ? ($p['host'] ?? '') : ''))] ?? 'Ouvrir le lien';
}
/** Le sujet écrit dans l'onglet (« Emails », « Banque », « Tâches », « À faire »…), ramené à une clé connue ; sinon « Divers ». */
function personnel_sujet(mixed $s): string {
    $s = is_string($s) ? strtr(mb_strtolower(trim($s)), ['â' => 'a', 'à' => 'a', 'é' => 'e', 'è' => 'e', ' ' => '', '-' => '']) : '';
    return ['emails' => 'emails', 'email' => 'emails', 'mails' => 'emails', 'banque' => 'banque', 'administratif' => 'administratif',
            'admin' => 'administratif', 'obligations' => 'obligations', 'achats' => 'achats', 'marketing' => 'marketing',
            'taches' => 'taches', 'afaire' => 'taches', 'divers' => 'autre', 'autre' => 'autre'][$s] ?? 'autre';
}

/**
 * Range un message venu de l'onglet. Rend 'pris', 'deja' (identifiant déjà connu : rien ne change, même si le texte a changé
 * dans l'onglet), 'clos' (ligne « X.fait » : le message X est passé à « Fait », voir personnel_clore), 'attente' (trop de
 * messages sans réponse : le script le renverra), ou la raison du refus en quelques mots (écrite dans les retours par le
 * script ; la ligne ne repart plus).
 */
function personnel_ranger(mixed $m): string {
    if (!is_array($m)) return 'ligne illisible';
    $cle = is_string($m['cle'] ?? null) ? trim($m['cle']) : '';
    if (preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]{2,39}$/', $cle) !== 1) return 'identifiant refusé (3 à 40 lettres, chiffres, tirets)';
    if (preg_match('/^(.+)\.fait$/i', $cle, $x) === 1) return personnel_clore($x[1], $m);
    if (val("SELECT 1 FROM messages_personnel WHERE cle = ?", [$cle])) return 'deja';
    $fr = personnel_propre($m['fr'] ?? null, PERSONNEL_MAX_TEXTE);
    if ($fr === '') return 'texte français vide';
    $j = is_string($m['jour'] ?? null) ? $m['jour'] : '';
    $jour = preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $j, $x) && checkdate((int)$x[2], (int)$x[3], (int)$x[1]) ? $j : aujourdhui();
    if (personnel_plein()) return 'attente';
    q("INSERT OR IGNORE INTO messages_personnel (cle, recu_le, jour, sujet, texte_fr, texte_ko, lien) VALUES (?, ?, ?, ?, ?, ?, ?)",
      [$cle, maintenant(), $jour, personnel_sujet($m['sujet'] ?? null), $fr, personnel_propre($m['ko'] ?? null, PERSONNEL_MAX_TEXTE), personnel_lien($m['lien'] ?? null)]);
    return 'pris';
}

/**
 * Une ligne « X.fait » de l'onglet (choix d'Olivier du 10/12/2026) : l'agent a vu lui-même que le message X est réglé (un mail
 * parti, une facture rangée, un paiement arrivé…), sans que Youngmi ait à le dire. X passe à « Fait », par « Assistant
 * personnel », avec ce que l'agent a vu (textes D et E de la ligne, montrés dans « Tous les messages ») ; il quitte l'accueil
 * et sa réponse repart vers l'onglet des retours comme les autres. Youngmi garde la main : une autre touche change la réponse.
 * Jamais pour un message « À discuter » (c'est elle qui le clôt) ; un message déjà « Fait » ne change pas. Rien d'autre que
 * l'état de ce message ne change : aucune donnée de la gestion, aucun email.
 */
function personnel_clore(string $base, array $m): string {
    $x = ligne("SELECT id, etat FROM messages_personnel WHERE cle = ?", [$base]);
    if (!$x) return personnel_plein() ? 'attente' : 'message à clore inconnu';   // pleine : X attend peut-être lui aussi dans l'onglet
    if ($x['etat'] === 'discuter') return 'Youngmi veut en discuter : elle le clôt elle-même';
    if ($x['etat'] === 'fait') return 'clos';   // déjà fait : rien ne change
    $fr = personnel_propre($m['fr'] ?? null, PERSONNEL_MAX_TEXTE);
    if ($fr === '') return 'texte français vide';
    q("UPDATE messages_personnel SET etat = 'fait', repondu_le = ?, repondu_par = ?, clos_fr = ?, clos_ko = ?, rev = rev + 1 WHERE id = ? AND etat IN ('nouveau', 'plus_tard')",
      [maintenant(), PERSONNEL_PAR_ASSISTANT, $fr, personnel_propre($m['ko'] ?? null, PERSONNEL_MAX_TEXTE), (int)$x['id']]);
    return 'clos';
}

/** Trop de messages sans réponse : les nouveaux attendent dans l'onglet (C14-05). */
function personnel_plein(): bool { return (int)val("SELECT COUNT(*) FROM messages_personnel WHERE etat = 'nouveau'") >= PERSONNEL_MAX_ATTENTE; }

/** Les identifiants dont le script doit vider les textes dans les deux onglets (clients effacés). Rien d'autre que l'identifiant. */
function personnel_a_nettoyer(): array {
    $l = json_decode((string)parametre('personnel_a_nettoyer', '[]'), true);
    return is_array($l) ? array_values(array_filter($l, 'is_string')) : [];
}
function personnel_nettoyer_ajouter(array $cles): void {
    $l = array_values(array_unique(array_merge(personnel_a_nettoyer(), $cles)));
    parametre_ecrire('personnel_a_nettoyer', (string)json_encode(array_slice($l, -PERSONNEL_NETTOYER_MAX), JSON_UNESCAPED_UNICODE));
}
function personnel_nettoyes(array $cles): void {
    $l = array_values(array_diff(personnel_a_nettoyer(), array_filter($cles, 'is_string')));
    parametre_ecrire('personnel_a_nettoyer', (string)json_encode($l, JSON_UNESCAPED_UNICODE));
}

/** La réponse JSON au script, puis fin. */
function personnel_repondre(array $r, int $code = 200): void {
    http_response_code($code);
    echo json_encode($r, JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * Appelée par le script Google de contact@, en POST, avec la clé des réponses (même garde que le répertoire) :
 * - etape=depot&messages=[{cle, jour, sujet, fr, ko, lien}] : range les nouveaux (une ligne « X.fait » passe X à « Fait ») ;
 *   rend {actif, pris:[cle], refus:{cle: raison}, attente:[cle]} (attente : la gestion est pleine, le script les renverra) ;
 * - etape=reponses : les réponses pas encore écrites dans l'onglet {reponses:[{cle, etat, mot, le, par, rev}]}, et les identifiants
 *   dont les textes sont à vider dans les onglets {nettoyer:[cle]} (clients effacés) ;
 * - etape=rapporte&recu=[{cle, rev}]&nettoye=[cle] : le script dit ce qu'il a écrit dans l'onglet et ce qu'il a vidé ; une réponse
 *   changée depuis (rev plus grand) repartira.
 * Éteint : {actif:false}, rien n'est pris ni rendu ; seuls les nettoyages des onglets continuent (identifiants seulement).
 * « Dernier passage complet » (personnel_complet) : plus rien à écrire après « reponses », ou accusé reçu (C14-06).
 */
function page_personnel(): void {
    header('Cache-Control: no-store, private');
    header('X-Robots-Tag: noindex, nofollow');
    $empreinte = (string)parametre('reponses_empreinte', '');
    $cle = is_string($_POST['cle'] ?? null) ? $_POST['cle'] : '';
    $bloque = (int)val("SELECT COUNT(*) FROM connexions WHERE ok = 0 AND email = 'reponses' AND ip = ? AND le > ?", [ip_empreinte(), date('Y-m-d H:i:s', time() - 900)]) >= GESTION_ECHECS_MAX;
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || $empreinte === '' || $bloque) { http_response_code(404); exit; }
    if (!hash_equals($empreinte, hash('sha256', $cle))) { connexion_noter('reponses', false, 'personnel'); http_response_code(403); exit; }
    header('Content-Type: application/json; charset=utf-8');
    $etape = is_string($_POST['etape'] ?? null) ? $_POST['etape'] : '';
    if (!in_array($etape, ['depot', 'reponses', 'rapporte'], true)) personnel_repondre(['erreur' => 'étape inconnue'], 400);
    $actif = personnel_actif();
    if (!$actif && $etape === 'depot') personnel_repondre(['ok' => true, 'actif' => false]);
    if ($actif) {
        parametre_ecrire('personnel_dernier', maintenant());   // dernier contact (le passage complet est noté plus loin)
        personnel_notifier();   // les messages du passage précédent, s'il est fini (sans leur texte)
    }
    if ($etape === 'reponses') {
        $r = [];
        if ($actif) foreach (lignes("SELECT cle, etat, mot, repondu_le, repondu_par, rev FROM messages_personnel WHERE rev > rapporte_rev ORDER BY repondu_le, id LIMIT " . PERSONNEL_MAX_PAR_APPEL) as $x)
            $r[] = ['cle' => (string)$x['cle'], 'etat' => (string)$x['etat'], 'mot' => (string)$x['mot'], 'le' => (string)$x['repondu_le'], 'par' => (string)$x['repondu_par'], 'rev' => (int)$x['rev']];
        $n = array_slice(personnel_a_nettoyer(), 0, 200);
        if ($actif && !$r && !$n) parametre_ecrire('personnel_complet', maintenant());   // rien à écrire dans les onglets : passage complet
        personnel_repondre(['ok' => true, 'actif' => $actif, 'reponses' => $r, 'nettoyer' => $n]);
    }
    $brut = $_POST[$etape === 'depot' ? 'messages' : 'recu'] ?? null;
    if (is_string($brut) && strlen($brut) > PERSONNEL_MAX_OCTETS) personnel_repondre(['erreur' => 'envoi trop gros'], 400);
    $l = json_decode(is_string($brut) ? $brut : '', true);
    if (!is_array($l) || !array_is_list($l)) personnel_repondre(['erreur' => $etape === 'depot' ? 'messages illisibles' : 'accusé illisible'], 400);
    if ($etape === 'depot') {
        $pris = []; $refus = []; $attente = []; $nouveaux = 0;
        foreach (array_slice($l, 0, PERSONNEL_MAX_PAR_APPEL) as $m) {
            $r = personnel_ranger($m);
            $c = is_array($m) && is_string($m['cle'] ?? null) ? mb_substr(trim($m['cle']), 0, 40) : '';
            if ($r === 'pris') { $pris[] = $c; $nouveaux++; }
            elseif ($r === 'deja' || $r === 'clos') $pris[] = $c;   // déjà rangé, ou « X.fait » appliqué : les retours le disent transmis
            elseif ($r === 'attente') $attente[] = $c;
            elseif ($c !== '') $refus[$c] = $r;
        }
        if ($nouveaux) parametre_ecrire('personnel_dernier_depot', maintenant());
        personnel_repondre(['ok' => true, 'actif' => true, 'pris' => $pris, 'refus' => (object)$refus, 'attente' => $attente]);
    }
    $n = 0;
    foreach (array_slice($l, 0, PERSONNEL_MAX_PAR_APPEL) as $x) {
        if (!is_array($x) || !is_string($x['cle'] ?? null) || !is_int($x['rev'] ?? null) || $x['rev'] < 1) continue;
        $n += q("UPDATE messages_personnel SET rapporte_rev = ? WHERE cle = ? AND rapporte_rev < ? AND rev >= ?", [$x['rev'], $x['cle'], $x['rev'], $x['rev']])->rowCount();
    }
    $nt = json_decode(is_string($_POST['nettoye'] ?? null) ? $_POST['nettoye'] : '[]', true);
    if (is_array($nt) && array_is_list($nt) && $nt) personnel_nettoyes($nt);
    if ($actif) parametre_ecrire('personnel_complet', maintenant());
    personnel_repondre(['ok' => true, 'actif' => $actif, 'notes' => $n]);
}

/**
 * La notification « N nouveaux messages » (case de Paramètres › Notifications, décochée au départ) : une par passage d'agent,
 * quand plus rien n'est arrivé depuis 10 minutes, entre 7 h et 21 h ; seulement pour les messages encore sans réponse.
 * Le moment est noté même quand la case est décochée : la cocher plus tard ne réveille pas les anciens messages.
 */
function personnel_notifier(): void {
    $h = (int)date('G');
    if ($h < PERSONNEL_NOTIF_HEURES[0] || $h >= PERSONNEL_NOTIF_HEURES[1]) return;
    $depuis = (string)parametre('personnel_notif_le', '');
    $x = ligne("SELECT COUNT(*) AS n, MAX(recu_le) AS dernier FROM messages_personnel WHERE etat = 'nouveau' AND recu_le > ?", [$depuis]);
    if (!$x || !(int)$x['n'] || strtotime((string)$x['dernier']) > time() - PERSONNEL_NOTIF_CALME) return;
    parametre_ecrire('personnel_notif_le', maintenant());
    if (function_exists(__NAMESPACE__ . '\\notifier')) notifier('assistant', null, ['n' => (int)$x['n']]);
}

/** Les messages de l'accueil : « À discuter » d'abord (FR-010), puis sans réponse, puis « Plus tard » à partir du lendemain. */
function personnel_a_montrer(): array { return personnel_acces() ? personnel_liste_accueil() : []; }
function personnel_liste_accueil(): array {
    return lignes("SELECT * FROM messages_personnel WHERE etat IN ('nouveau', 'discuter') OR (etat = 'plus_tard' AND repondu_le < ?)
                   ORDER BY CASE etat WHEN 'discuter' THEN 0 WHEN 'nouveau' THEN 1 ELSE 2 END, recu_le DESC, id DESC", [aujourdhui() . ' 00:00:00']);
}

/**
 * Vrai si l'assistant personnel est allumé depuis plus de $heures et qu'aucun passage complet du script n'a eu lieu depuis autant,
 * ou qu'une réponse de Youngmi attend d'être écrite dans l'onglet depuis plus de $heures (P-20, audit n° 14, C14-06).
 */
function personnel_silence(int $heures): bool {
    if (!personnel_actif()) return false;
    $limite = date('Y-m-d H:i:s', time() - $heures * 3600);
    if ((string)parametre('personnel_complet', '') < $limite && (string)parametre('personnel_actif_le', '') < $limite) return true;
    $attend = (string)val("SELECT MIN(repondu_le) FROM messages_personnel WHERE rev > rapporte_rev");
    return $attend !== '' && $attend < $limite;
}

/** Le texte dans la langue de l'écran : le coréen déposé, sinon le français. [texte, langue] */
function personnel_texte(array $m): array {
    return coreen_actif() && trim((string)$m['texte_ko']) !== '' ? [(string)$m['texte_ko'], 'ko'] : [(string)$m['texte_fr'], 'fr'];
}
function personnel_etat_libelle(string $e): string {
    return ['nouveau' => 'Nouveau', 'fait' => 'Fait', 'discuter' => 'À discuter', 'plus_tard' => 'Plus tard'][$e] ?? $e;
}

/** Une carte de message : le texte, puis la ligne « Un mot » et les trois touches (qui disent à quel message elles répondent). */
function personnel_carte(array $m, string $retour, int $page = 1): string {
    [$t, $lg] = personnel_texte($m);
    $id = (int)$m['id'];
    $etat = (string)$m['etat'];
    $decrit = ' aria-describedby="mp-t-' . $id . '"';
    $s = '<li class="msg-perso etat-' . h($etat) . '" id="mp-' . $id . '">'
       . '<p class="mp-tete"><span class="chip">' . h(PERSONNEL_SUJETS[$m['sujet']] ?? 'Divers') . '</span>'
       . ($etat !== 'nouveau' ? '<span class="chip mp-etat">' . h(personnel_etat_libelle($etat)) . '</span>' : '')
       . '<span class="mp-date">' . h(date_fr((string)$m['jour'], 'courte')) . '</span></p>'
       . '<p class="mp-texte" id="mp-t-' . $id . '" translate="no" lang="' . $lg . '">' . nl2br(h($t)) . '</p>';
    if (coreen_actif() && $lg === 'fr') $s .= '<p class="aide mp-langue">Ce message n\'existe qu\'en français.</p>';
    $lien = (string)$m['lien'];
    // Le bouton dit où il mène ; un écran de la gestion s'ouvre dans le même onglet, le reste dans un nouvel onglet
    if ($lien !== '') $s .= '<p class="mp-lien"><a href="' . h(personnel_lien_href($lien)) . '"' . (personnel_lien_gestion($lien) ? '' : ' target="_blank" rel="noopener noreferrer"') . '><span>'
                           . h(personnel_lien_libelle($lien)) . '</span>' . icone('suivant') . '</a></p>';
    if ($etat !== 'nouveau' && (string)$m['mot'] !== '') $s .= '<p class="mp-mot"><span class="aide">Votre mot :</span> <span translate="no">' . nl2br(h($m['mot'])) . '</span></p>';
    // Clos par un agent qui a vu que c'est réglé (ligne « X.fait ») : ce qu'il a vu, dans la langue de l'écran si elle a été déposée
    if ($etat === 'fait' && (string)$m['repondu_par'] === PERSONNEL_PAR_ASSISTANT && (string)$m['clos_fr'] !== '') {
        [$vu, $lv] = coreen_actif() && trim((string)$m['clos_ko']) !== '' ? [(string)$m['clos_ko'], 'ko'] : [(string)$m['clos_fr'], 'fr'];
        $s .= '<p class="mp-clos"><span class="aide">L\'assistant personnel a vu que c\'est fait :</span> <span translate="no" lang="' . $lv . '">' . nl2br(h($vu)) . '</span></p>';
    }
    // Entrée dans « Un mot » n'envoie rien : le premier bouton du formulaire, caché et désactivé, bloque l'envoi implicite
    // (sinon le navigateur toucherait « Fait » à la place de Youngmi) ; gestion.js fait de même pour les autres navigateurs
    $champs = '<button type="submit" disabled hidden></button>'
            . '<input type="hidden" name="id" value="' . $id . '"><input type="hidden" name="retour" value="' . h($retour) . '">'
            . ($page > 1 ? '<input type="hidden" name="page" value="' . $page . '">' : '')
            . '<label class="mp-mot-champ"><span class="sr">Un mot</span><input type="text" name="mot" maxlength="' . PERSONNEL_MAX_MOT . '" placeholder="Un mot (facultatif)" value="' . h($etat === 'nouveau' ? '' : $m['mot']) . '"' . $decrit . ' translate="no" autocomplete="off" data-langue-libre></label>'
            . '<div class="mp-touches">'
            . '<button type="submit" class="btn principal" name="etat" value="fait"' . $decrit . '>' . icone('valider') . 'Fait</button>'
            . '<button type="submit" class="btn" name="etat" value="discuter"' . $decrit . '>' . icone('ia') . 'À discuter</button>'
            . '<button type="submit" class="btn discret" name="etat" value="plus_tard"' . $decrit . '>Plus tard</button></div>';
    return $s . formulaire('repondre', $champs, ['class' => 'mp-form'], u('messages')) . '</li>';
}

/** Le bloc en tête de « Aujourd'hui ». Vide s'il n'y a rien à montrer : l'accueil ne change pas. */
function bloc_personnel_accueil(): string {
    if (!personnel_acces()) return '';
    $l = personnel_a_montrer();
    // Le script ne passe plus pour ce bloc (alors que les réponses des clients arrivent : sinon leur alerte suffit)
    $alerte = personnel_silence(PERSONNEL_SILENCE_ACCUEIL_H) && !reponses_silence()
        ? '<p class="erreur">Le script de contact@ n\'apporte plus rien à l\'assistant personnel depuis plus de 24 h : de nouveaux messages ou vos réponses peuvent manquer. Prévenez Olivier.</p>' : '';
    if (personnel_plein()) $alerte .= '<p class="aide">D\'autres messages attendent : ils arriveront quand vous aurez répondu à ceux-ci.</p>';
    if (!$l && $alerte === '') return '';
    $s = '';
    foreach (array_slice($l, 0, PERSONNEL_ACCUEIL) as $m) $s .= personnel_carte($m, 'accueil');
    return '<section class="bloc assistant-perso" id="assistant-personnel" aria-labelledby="ap-titre"><h2 id="ap-titre"><span class="titre-ia">' . icone('ia') . '</span><span>Assistant personnel</span></h2>'
         . $alerte
         . ($l ? '<p class="aide">Votre assistant personnel (une IA) a relevé ces points pour vous. Touchez « Fait », « À discuter » ou « Plus tard » : votre réponse lui revient.</p>'
               . '<ul class="liste-perso">' . $s . '</ul>' : '')
         . '<p class="mp-bas"><a href="' . h(u('messages')) . '">' . (count($l) > PERSONNEL_ACCUEIL ? 'Tout voir (' . count($l) . ')' : 'Tous les messages') . '</a></p></section>';
}

/** Le début d'une question à l'assistant de la gestion, à partir d'un message « À discuter » : elle le complète puis l'envoie elle-même. */
function personnel_brouillon(array $m, string $mot): string {
    [$t] = personnel_texte($m);
    $t = (string)preg_replace('/\s+/u', ' ', $t);
    return coreen_actif()
        ? '개인 어시스턴트가 보낸 이 메시지에 대해 이야기하고 싶어요: « ' . $t . ' »' . ($mot !== '' ? "\n" . $mot : '')
        : 'Je voudrais parler de ce message de l\'assistant personnel : « ' . $t . ' »' . ($mot !== '' ? "\n" . $mot : '');
}

/** ?p=messages : tous les messages (les réponses se corrigent), et l'enregistrement d'une réponse. */
function page_messages(): void {
    if (!personnel_acces()) rediriger('accueil');
    $u = utilisateur_courant();
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        csrf_verifier();
        $retour = texte('retour', 20) === 'accueil' ? 'accueil' : 'messages';
        $etat = texte('etat', 20);
        $m = ligne("SELECT * FROM messages_personnel WHERE id = ?", [entier('id', 1)]);
        if (!$m || !in_array($etat, ['fait', 'discuter', 'plus_tard'], true)) { flash('erreur', 'Ce message n\'existe plus.'); rediriger($retour); }
        $mot = personnel_propre($_POST['mot'] ?? '', PERSONNEL_MAX_MOT);
        // rev + 1 : la réponse repart vers l'onglet, même si elle a déjà été rapportée
        q("UPDATE messages_personnel SET etat = ?, mot = ?, repondu_le = ?, repondu_par = ?, rev = rev + 1 WHERE id = ?", [$etat, $mot, maintenant(), (string)$u['nom'], (int)$m['id']]);
        if ($etat === 'discuter' && function_exists(__NAMESPACE__ . '\\assistant_relie') && assistant_relie()) {
            session_ouvrir();
            $_SESSION['assistant_brouillon'] = mb_substr(personnel_brouillon($m, $mot), 0, GESTION_ASSISTANT_MAX_CAR);
            flash('ok', 'C\'est noté : « À discuter ». Complétez votre question ci-dessous, puis envoyez-la.');
            rediriger('assistant', [], 'bas');
        }
        flash('ok', $etat === 'fait' ? 'C\'est noté : fait.' : ($etat === 'discuter' ? 'C\'est noté : à discuter. Votre réponse repart vers l\'assistant personnel.' : 'C\'est noté : ce message reviendra demain.'));
        $pg = $retour === 'messages' ? entier('page', 1, 100000, 1) : 1;
        rediriger($retour, $pg > 1 ? ['page' => $pg] : [], $retour === 'accueil' ? 'assistant-personnel' : '');
    }
    // Tous les messages des 12 mois, par pages : ceux à discuter, sans réponse ou remis à plus tard d'abord (aucun ne se perd, C14-07)
    $pages = max(1, (int)ceil((int)val("SELECT COUNT(*) FROM messages_personnel") / PERSONNEL_PAGE));
    $page = min(entier('page', 1, 100000, 1), $pages);
    $l = lignes("SELECT * FROM messages_personnel ORDER BY CASE etat WHEN 'discuter' THEN 0 WHEN 'nouveau' THEN 1 WHEN 'plus_tard' THEN 2 ELSE 3 END, recu_le DESC, id DESC
                 LIMIT " . PERSONNEL_PAGE . " OFFSET " . (($page - 1) * PERSONNEL_PAGE));
    $s = '';
    foreach ($l as $m) $s .= personnel_carte($m, 'messages', $page);
    $nav = $pages > 1 ? '<nav class="pages-perso" aria-label="Pages des messages">'
         . ($page > 1 ? '<a class="btn discret" href="' . h(u('messages', $page > 2 ? ['page' => $page - 1] : [])) . '" rel="prev">Page précédente</a>' : '')
         . '<span class="aide" aria-current="page">Page ' . $page . ' sur ' . $pages . '</span>'
         . ($page < $pages ? '<a class="btn discret" href="' . h(u('messages', ['page' => $page + 1])) . '" rel="next">Page suivante</a>' : '')
         . '</nav>' : '';
    $c = titre_page('<span class="titre-ia">' . icone('ia') . '</span>Assistant personnel', 'Tous les messages', '', u('accueil'))
       . '<p class="aide">Les messages que l\'assistant personnel a relevés pour vous, avec votre réponse : d\'abord ceux à discuter, sans réponse ou remis à plus tard, puis les autres, du plus récent au plus ancien. Une réponse se change : touchez une autre touche. Ils sont gardés ' . PERSONNEL_GARDE_MOIS . ' mois.</p>'
       . ($s !== '' ? '<section class="bloc assistant-perso"><ul class="liste-perso">' . $s . '</ul></section>' . $nav : '<p class="vide">Aucun message pour l\'instant.</p>');
    mise_en_page('Assistant personnel', $c, 'accueil');
}

/** Tâche de nuit : les messages de plus de 12 mois sont effacés. */
function personnel_purger(): int {
    return q("DELETE FROM messages_personnel WHERE recu_le < ?", [date('Y-m-d H:i:s', strtotime('-' . PERSONNEL_GARDE_MOIS . ' months'))])->rowCount();
}

/**
 * Les motifs qui retrouvent un client effacé dans un texte ou un lien (audit n° 14, C14-03) : ses mots (client_mots_effaces,
 * partagée avec l'assistant de la gestion), sans tenir compte des majuscules ni des accents en majuscule ; son email aussi tel
 * qu'il s'écrit dans un lien (%40) ; son téléphone quelle que soit son écriture (espaces, points, tirets, +33, 0033, (0)).
 */
function personnel_motifs_client(array $c): array {
    $motifs = [];
    foreach (client_mots_effaces($c) as $m) {
        $motifs[] = '/' . preg_quote($m, '/') . '/iu';
        if (str_contains($m, '@')) $motifs[] = '/' . preg_quote(rawurlencode($m), '/') . '/i';
    }
    $d = preg_replace('/\D+/', '', (string)$c['telephone']) ?? '';
    if (str_starts_with($d, '0033')) $d = '0' . substr($d, 4);
    elseif (strlen($d) === 11 && str_starts_with($d, '33')) $d = '0' . substr($d, 2);
    if (strlen($d) >= 6) {
        $sep = '[\s.\-]{0,3}';
        $suite = fn(string $x): string => implode($sep, str_split($x));
        $motifs[] = strlen($d) === 10 && $d[0] === '0'
            ? '/(?<!\d)(?:(?:\+|00)' . $sep . '33(?:' . $sep . '\(0\))?|0)' . $sep . $suite(substr($d, 1)) . '(?!\d)/u'
            : '/(?<!\d)' . $suite($d) . '(?!\d)/u';
    }
    return $motifs;
}

/**
 * Un client effacé (RGPD ou fin de conservation, client_effacer) : son nom, son entreprise, son email et son téléphone sont
 * retirés des messages gardés ici et du mot de Youngmi ; le lien d'un message qui le cite est vidé (une recherche Gmail peut
 * porter son adresse). Les identifiants de ces messages sont donnés au script (avec « X.fait » quand un agent a clos le
 * message X : ce qu'il a vu peut citer le client), qui vide leurs textes dans les deux onglets (le mot de Youngmi compris)
 * au passage suivant ; rien d'autre ne sort d'ici.
 */
function personnel_oublier_client(array $c): int {
    $motifs = personnel_motifs_client($c);
    if (!$motifs) return 0;
    $trouve = function (string $t) use ($motifs): bool {
        foreach ($motifs as $m) if (preg_match($m, $t) === 1) return true;
        return false;
    };
    $n = 0; $cles = [];
    foreach (lignes("SELECT id, cle, texte_fr, texte_ko, mot, lien, clos_fr, clos_ko FROM messages_personnel") as $m) {
        $lien = (string)$m['lien'];
        if (!$trouve($m['texte_fr'] . "\n" . $m['texte_ko'] . "\n" . $m['mot'] . "\n" . $m['clos_fr'] . "\n" . $m['clos_ko']) && !$trouve($lien) && !$trouve(rawurldecode($lien))) continue;
        $vider = fn(string $t): string => (string)preg_replace($motifs, '(effacé)', $t);
        q("UPDATE messages_personnel SET texte_fr = ?, texte_ko = ?, mot = ?, clos_fr = ?, clos_ko = ?, lien = '' WHERE id = ?",
          [$vider((string)$m['texte_fr']), $vider((string)$m['texte_ko']), $vider((string)$m['mot']), $vider((string)$m['clos_fr']), $vider((string)$m['clos_ko']), (int)$m['id']]);
        $cles[] = (string)$m['cle'];
        if ((string)$m['clos_fr'] !== '') $cles[] = $m['cle'] . '.fait';   // la ligne de l'agent qui l'a clos est vidée aussi dans l'onglet
        $n++;
    }
    if ($cles) personnel_nettoyer_ajouter($cles);
    return $n;
}

/** Pour Paramètres. */
function personnel_resume(): array {
    return ['total' => (int)val("SELECT COUNT(*) FROM messages_personnel"), 'attente' => (int)val("SELECT COUNT(*) FROM messages_personnel WHERE etat = 'nouveau'"),
            'a_rapporter' => (int)val("SELECT COUNT(*) FROM messages_personnel WHERE rev > rapporte_rev"), 'a_nettoyer' => count(personnel_a_nettoyer()),
            'complet' => parametre('personnel_complet'), 'dernier' => parametre('personnel_dernier'), 'depot' => parametre('personnel_dernier_depot')];
}
function personnel_bloc_reglages(bool $scriptActif): string {
    $r = personnel_resume(); $on = parametre('personnel_actif') === '1';
    $m = '<h3 class="sous-titre-graphique" id="personnel">Assistant personnel</h3><p class="aide">Les assistants d\'Olivier (IA) qui lisent les emails de l\'entreprise écrivent de petits messages dans un onglet Google réservé. Le même script les apporte ici, en haut de « Aujourd\'hui », et ajoute vos réponses (« Fait », « À discuter », « Plus tard », votre mot) dans un second onglet, celui des retours. Aucune IA n\'écrit dans la gestion ; un message ne change aucune donnée et n\'envoie aucun email. Vu par les administrateurs seulement.</p>'
       . '<p class="aide">Quand un assistant voit lui-même qu\'un point est réglé (un mail parti, une facture rangée), il marque le message « Fait » : il quitte l\'accueil, et « Tous les messages » dit ce qu\'il a vu.</p>'
       . definition(['État' => h(personnel_actif() ? 'actif' : 'arrêté'), 'Messages gardés' => (string)$r['total'], 'Sans réponse' => (string)$r['attente'],
                     'Réponses à rapporter' => (string)$r['a_rapporter'],
                     'Dernier passage complet' => h($r['complet'] ? date_fr($r['complet'], 'heure') : 'jamais'),
                     'Dernier contact du script' => h($r['dernier'] ? date_fr($r['dernier'], 'heure') : 'jamais'),
                     'Dernier message reçu' => h($r['depot'] ? date_fr($r['depot'], 'heure') : 'aucun')]
                    + ($r['a_nettoyer'] ? ['Effacements à reporter dans l\'onglet' => (string)$r['a_nettoyer']] : []));
    if (personnel_silence(PERSONNEL_SILENCE_H)) $m .= '<p class="erreur">Aucun passage complet depuis plus de ' . PERSONNEL_SILENCE_H . ' h, ou une réponse attend d\'être écrite dans l\'onglet : vérifiez le script dans contact@ (script.google.com › Exécutions).</p>';
    if ($r['attente'] >= PERSONNEL_MAX_ATTENTE) $m .= '<p class="erreur">' . PERSONNEL_MAX_ATTENTE . ' messages sans réponse : les nouveaux attendent dans l\'onglet et arriveront quand Youngmi aura répondu.</p>';
    if ($scriptActif) $m .= $on
        ? formulaire('personnel', '<input type="hidden" name="etat" value="off">' . bouton('Arrêter l\'assistant personnel', 'discret'), ['data-confirmer' => 'Arrêter l\'assistant personnel ? Le bloc disparaît de l\'accueil et plus aucun message n\'est pris. Les messages déjà reçus sont gardés.'])
        : formulaire('personnel', '<input type="hidden" name="etat" value="on">' . bouton('Afficher l\'assistant personnel sur l\'accueil', 'discret'));
    else $m .= '<p class="aide">Créez d\'abord la clé du script, plus bas.</p>';
    return $m;
}
