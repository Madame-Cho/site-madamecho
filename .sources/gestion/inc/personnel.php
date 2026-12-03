<?php
declare(strict_types=1);
namespace MadameCho\Gestion;
/*
 * L'assistant personnel sur l'accueil (demande d'Olivier du 03/12/2026, spécification 010).
 * Les assistants d'Olivier (IA) qui lisent les emails de l'entreprise, la banque en lecture seule, les échéances… écrivent pour
 * Youngmi de petits messages, un par sujet à regarder. Elle les voit en haut de « Aujourd'hui », répond d'un toucher
 * (« Fait », « À discuter », « Plus tard ») et peut écrire un mot. Jamais de nom d'agent à l'écran : « Assistant personnel ».
 * - Chemin (choix d'Olivier, carte du 03/12/2026) : les agents écrivent dans un onglet réservé d'un classeur Google ; le script
 *   Google « Réponses des clients » de contact@ (même clé, Paramètres › Réponses des clients) porte les lignes ici et rapporte
 *   les réponses dans l'onglet. Aucune IA n'écrit dans la gestion, aucune IA n'a de clé ni de compte ici.
 * - Ce n'est qu'une boîte de messages : un message ne change aucune donnée de la gestion, n'envoie aucun email (R-01) et
 *   n'est jamais lu comme une consigne. Son texte est affiché tel quel, échappé ; un lien n'est gardé que vers une adresse permise.
 * - Chaque réponse porte un numéro (rev) qui augmente à chaque toucher ; le script l'écrit dans l'onglet puis l'accuse avec ce
 *   numéro : une réponse changée entre-temps repart au passage suivant, aucune ne se perd.
 * - « Plus tard » : le message revient le lendemain. « À discuter » reste en haut jusqu'à « Fait ».
 * - Éteint par défaut (Paramètres › Réponses des clients › Assistant personnel). Éteint : rien n'est pris, rien n'est affiché.
 * - Vu par les administrateurs seulement (les messages parlent de la banque, des factures, des démarches).
 * - Gardé 12 mois, puis effacé par la tâche de nuit ; un client effacé (RGPD) l'est aussi de ces messages.
 */

const PERSONNEL_MAX_PAR_APPEL = 50;
const PERSONNEL_MAX_OCTETS = 400000;   // un envoi du script : 50 messages de 600 caractères tiennent largement
const PERSONNEL_MAX_TEXTE = 600;       // caractères par langue : un message court, pas un rapport (au-delà, coupé avec « … »)
const PERSONNEL_MAX_MOT = 500;         // le mot de Youngmi
const PERSONNEL_MAX_ATTENTE = 200;     // au-delà de 200 messages sans réponse, les dépôts sont refusés (onglet emballé ou erreur d'un agent)
const PERSONNEL_GARDE_MOIS = 12;
const PERSONNEL_ACCUEIL = 8;           // au plus 8 messages sur l'accueil, le reste dans « Tous les messages »
const PERSONNEL_SILENCE_H = 3;         // le script passe toutes les 5 minutes : rien depuis 3 h, alerte dans Paramètres
const PERSONNEL_SILENCE_ACCUEIL_H = 24;// et sur l'accueil des administrateurs après 24 h, comme pour les réponses des clients
const PERSONNEL_NOTIF_CALME = 600;     // une notification par passage d'agent : 10 minutes sans nouveau message avant de prévenir
const PERSONNEL_NOTIF_HEURES = [7, 21];// jamais de notification la nuit : celles de la nuit partent à 7 h
const PERSONNEL_SUJETS = ['emails' => 'Emails', 'banque' => 'Banque', 'obligations' => 'Obligations', 'achats' => 'Achats', 'taches' => 'À faire', 'autre' => 'Divers'];
// Les seules adresses vers lesquelles un message peut mener (le reste du lien est perdu, le texte reste)
const PERSONNEL_LIENS = ['docs.google.com', 'drive.google.com', 'mail.google.com', 'app.qonto.com', 'madamecho.com', 'www.madamecho.com'];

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
    return in_array(strtolower((string)($p['host'] ?? '')), PERSONNEL_LIENS, true) ? $l : '';
}
/** Le sujet écrit dans l'onglet (« Emails », « Banque », « Tâches », « À faire »…), ramené à une clé connue ; sinon « Divers ». */
function personnel_sujet(mixed $s): string {
    $s = is_string($s) ? strtr(mb_strtolower(trim($s)), ['â' => 'a', 'à' => 'a', 'é' => 'e', 'è' => 'e', ' ' => '', '-' => '']) : '';
    return ['emails' => 'emails', 'email' => 'emails', 'mails' => 'emails', 'banque' => 'banque', 'obligations' => 'obligations', 'achats' => 'achats',
            'taches' => 'taches', 'afaire' => 'taches', 'divers' => 'autre', 'autre' => 'autre'][$s] ?? 'autre';
}

/**
 * Range un message venu de l'onglet. Rend 'pris', 'deja' (identifiant déjà connu : rien ne change, même si le texte a changé
 * dans l'onglet), ou la raison du refus en quelques mots (écrite dans l'onglet par le script).
 */
function personnel_ranger(mixed $m): string {
    if (!is_array($m)) return 'ligne illisible';
    $cle = is_string($m['cle'] ?? null) ? trim($m['cle']) : '';
    if (preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]{2,39}$/', $cle) !== 1) return 'identifiant refusé (3 à 40 lettres, chiffres, tirets)';
    if (val("SELECT 1 FROM messages_personnel WHERE cle = ?", [$cle])) return 'deja';
    $fr = personnel_propre($m['fr'] ?? null, PERSONNEL_MAX_TEXTE);
    if ($fr === '') return 'texte français vide';
    $j = is_string($m['jour'] ?? null) ? $m['jour'] : '';
    $jour = preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $j, $x) && checkdate((int)$x[2], (int)$x[3], (int)$x[1]) ? $j : aujourdhui();
    if ((int)val("SELECT COUNT(*) FROM messages_personnel WHERE etat = 'nouveau'") >= PERSONNEL_MAX_ATTENTE) return 'trop de messages sans réponse';
    q("INSERT OR IGNORE INTO messages_personnel (cle, recu_le, jour, sujet, texte_fr, texte_ko, lien) VALUES (?, ?, ?, ?, ?, ?, ?)",
      [$cle, maintenant(), $jour, personnel_sujet($m['sujet'] ?? null), $fr, personnel_propre($m['ko'] ?? null, PERSONNEL_MAX_TEXTE), personnel_lien($m['lien'] ?? null)]);
    return 'pris';
}

/** La réponse JSON au script, puis fin. */
function personnel_repondre(array $r, int $code = 200): void {
    http_response_code($code);
    echo json_encode($r, JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * Appelée par le script Google de contact@, en POST, avec la clé des réponses (même garde que le répertoire) :
 * - etape=depot&messages=[{cle, jour, sujet, fr, ko, lien}] : range les nouveaux ; rend {actif, pris:[cle], refus:{cle: raison}} ;
 * - etape=reponses : les réponses pas encore écrites dans l'onglet : {reponses:[{cle, etat, mot, le, par, rev}]} ;
 * - etape=rapporte&recu=[{cle, rev}] : le script dit ce qu'il a écrit dans l'onglet ; une réponse changée depuis (rev plus grand) repartira.
 * Éteint : {actif:false}, rien n'est pris ni rendu.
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
    if (!personnel_actif()) personnel_repondre(['ok' => true, 'actif' => false]);
    parametre_ecrire('personnel_dernier', maintenant());
    personnel_notifier();   // les messages du passage précédent, s'il est fini (sans leur texte)
    if ($etape === 'reponses') {
        $r = [];
        foreach (lignes("SELECT cle, etat, mot, repondu_le, repondu_par, rev FROM messages_personnel WHERE rev > rapporte_rev ORDER BY repondu_le, id LIMIT " . PERSONNEL_MAX_PAR_APPEL) as $x)
            $r[] = ['cle' => (string)$x['cle'], 'etat' => (string)$x['etat'], 'mot' => (string)$x['mot'], 'le' => (string)$x['repondu_le'], 'par' => (string)$x['repondu_par'], 'rev' => (int)$x['rev']];
        personnel_repondre(['ok' => true, 'actif' => true, 'reponses' => $r]);
    }
    $brut = $_POST[$etape === 'depot' ? 'messages' : 'recu'] ?? null;
    if (is_string($brut) && strlen($brut) > PERSONNEL_MAX_OCTETS) personnel_repondre(['erreur' => 'envoi trop gros'], 400);
    $l = json_decode(is_string($brut) ? $brut : '', true);
    if (!is_array($l) || !array_is_list($l)) personnel_repondre(['erreur' => $etape === 'depot' ? 'messages illisibles' : 'accusé illisible'], 400);
    if ($etape === 'depot') {
        $pris = []; $refus = []; $nouveaux = 0;
        foreach (array_slice($l, 0, PERSONNEL_MAX_PAR_APPEL) as $m) {
            $r = personnel_ranger($m);
            $c = is_array($m) && is_string($m['cle'] ?? null) ? mb_substr(trim($m['cle']), 0, 40) : '';
            if ($r === 'pris') { $pris[] = $c; $nouveaux++; }
            elseif ($r === 'deja') $pris[] = $c;   // déjà rangé : l'onglet peut le marquer transmis
            elseif ($c !== '') $refus[$c] = $r;
        }
        if ($nouveaux) parametre_ecrire('personnel_dernier_depot', maintenant());
        personnel_repondre(['ok' => true, 'actif' => true, 'pris' => $pris, 'refus' => (object)$refus]);
    }
    $n = 0;
    foreach (array_slice($l, 0, PERSONNEL_MAX_PAR_APPEL) as $x) {
        if (!is_array($x) || !is_string($x['cle'] ?? null) || !is_int($x['rev'] ?? null) || $x['rev'] < 1) continue;
        $n += q("UPDATE messages_personnel SET rapporte_rev = ? WHERE cle = ? AND rapporte_rev < ? AND rev >= ?", [$x['rev'], $x['cle'], $x['rev'], $x['rev']])->rowCount();
    }
    personnel_repondre(['ok' => true, 'actif' => true, 'notes' => $n]);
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

/** Les messages de l'accueil : sans réponse, « À discuter », et « Plus tard » à partir du lendemain. */
function personnel_a_montrer(): array { return personnel_acces() ? personnel_liste_accueil() : []; }
function personnel_liste_accueil(): array {
    return lignes("SELECT * FROM messages_personnel WHERE etat IN ('nouveau', 'discuter') OR (etat = 'plus_tard' AND repondu_le < ?)
                   ORDER BY CASE etat WHEN 'nouveau' THEN 0 WHEN 'plus_tard' THEN 1 ELSE 2 END, recu_le DESC, id DESC", [aujourdhui() . ' 00:00:00']);
}

/** Vrai si l'assistant personnel est allumé depuis plus de $heures et que le script ne l'a pas appelé depuis autant (P-20). */
function personnel_silence(int $heures): bool {
    if (!personnel_actif()) return false;
    $limite = date('Y-m-d H:i:s', time() - $heures * 3600);
    return (string)parametre('personnel_dernier', '') < $limite && (string)parametre('personnel_actif_le', '') < $limite;
}

/** Le texte dans la langue de l'écran : le coréen déposé, sinon le français. [texte, langue] */
function personnel_texte(array $m): array {
    return coreen_actif() && trim((string)$m['texte_ko']) !== '' ? [(string)$m['texte_ko'], 'ko'] : [(string)$m['texte_fr'], 'fr'];
}
function personnel_etat_libelle(string $e): string {
    return ['nouveau' => 'Nouveau', 'fait' => 'Fait', 'discuter' => 'À discuter', 'plus_tard' => 'Plus tard'][$e] ?? $e;
}

/** Une carte de message : le texte, puis la ligne « Un mot » et les trois touches (qui disent à quel message elles répondent). */
function personnel_carte(array $m, string $retour): string {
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
    if ((string)$m['lien'] !== '') $s .= '<p class="mp-lien"><a href="' . h($m['lien']) . '" target="_blank" rel="noopener noreferrer"><span>Ouvrir le document</span>' . icone('suivant') . '</a></p>';
    if ($etat !== 'nouveau' && (string)$m['mot'] !== '') $s .= '<p class="mp-mot"><span class="aide">Votre mot :</span> <span translate="no">' . nl2br(h($m['mot'])) . '</span></p>';
    // Entrée dans « Un mot » n'envoie rien : le premier bouton du formulaire, caché et désactivé, bloque l'envoi implicite
    // (sinon le navigateur toucherait « Fait » à la place de Youngmi) ; gestion.js fait de même pour les autres navigateurs
    $champs = '<button type="submit" disabled hidden></button>'
            . '<input type="hidden" name="id" value="' . $id . '"><input type="hidden" name="retour" value="' . h($retour) . '">'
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
        ? '<p class="erreur">Le script de contact@ n\'apporte plus rien à l\'assistant personnel depuis plus de 24 h : de nouveaux messages peuvent manquer. Prévenez Olivier.</p>' : '';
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
        rediriger($retour, [], $retour === 'accueil' ? 'assistant-personnel' : '');
    }
    $l = lignes("SELECT * FROM messages_personnel ORDER BY recu_le DESC, id DESC LIMIT 200");
    $s = '';
    foreach ($l as $m) $s .= personnel_carte($m, 'messages');
    $c = titre_page('<span class="titre-ia">' . icone('ia') . '</span>Assistant personnel', 'Tous les messages', '', u('accueil'))
       . '<p class="aide">Les messages que l\'assistant personnel a relevés pour vous, du plus récent au plus ancien, avec votre réponse. Une réponse se change : touchez une autre touche. Ils sont gardés ' . PERSONNEL_GARDE_MOIS . ' mois.</p>'
       . ($s !== '' ? '<section class="bloc assistant-perso"><ul class="liste-perso">' . $s . '</ul></section>' : '<p class="vide">Aucun message pour l\'instant.</p>');
    mise_en_page('Assistant personnel', $c, 'accueil');
}

/** Tâche de nuit : les messages de plus de 12 mois sont effacés. */
function personnel_purger(): int {
    return q("DELETE FROM messages_personnel WHERE recu_le < ?", [date('Y-m-d H:i:s', strtotime('-' . PERSONNEL_GARDE_MOIS . ' months'))])->rowCount();
}

/**
 * Un client effacé (RGPD ou fin de conservation, client_effacer) : son nom, son entreprise, son email et son téléphone sont
 * retirés des messages gardés ici et du mot de Youngmi. Un mot changé repart vers l'onglet (rev + 1) : la copie y est corrigée.
 * Le texte des agents dans l'onglet suit les règles d'effacement du Journal des emails (spécification 010).
 */
function personnel_oublier_client(array $c): int {
    $mots = client_mots_effaces($c);
    if (!$mots) return 0;
    $ou = implode(' OR ', array_fill(0, count($mots), '(texte_fr LIKE ? OR texte_ko LIKE ? OR mot LIKE ?)'));
    $p = [];
    foreach ($mots as $x) array_push($p, '%' . $x . '%', '%' . $x . '%', '%' . $x . '%');
    $n = 0;
    foreach (lignes("SELECT id, texte_fr, texte_ko, mot FROM messages_personnel WHERE $ou", $p) as $m) {
        $mot = str_ireplace($mots, '(effacé)', (string)$m['mot']);
        q("UPDATE messages_personnel SET texte_fr = ?, texte_ko = ?, mot = ?, rev = rev + ? WHERE id = ?",
          [str_ireplace($mots, '(effacé)', (string)$m['texte_fr']), str_ireplace($mots, '(effacé)', (string)$m['texte_ko']), $mot, $mot !== (string)$m['mot'] ? 1 : 0, (int)$m['id']]);
        $n++;
    }
    return $n;
}

/** Pour Paramètres. */
function personnel_resume(): array {
    return ['total' => (int)val("SELECT COUNT(*) FROM messages_personnel"), 'attente' => (int)val("SELECT COUNT(*) FROM messages_personnel WHERE etat = 'nouveau'"),
            'a_rapporter' => (int)val("SELECT COUNT(*) FROM messages_personnel WHERE rev > rapporte_rev"),
            'dernier' => parametre('personnel_dernier'), 'depot' => parametre('personnel_dernier_depot')];
}
function personnel_bloc_reglages(bool $scriptActif): string {
    $r = personnel_resume(); $on = parametre('personnel_actif') === '1';
    $m = '<h3 class="sous-titre-graphique" id="personnel">Assistant personnel</h3><p class="aide">Les assistants d\'Olivier (IA) qui lisent les emails de l\'entreprise écrivent de petits messages dans un onglet Google réservé. Le même script les apporte ici, en haut de « Aujourd\'hui », et rapporte vos réponses (« Fait », « À discuter », « Plus tard », votre mot) dans l\'onglet. Aucune IA n\'écrit dans la gestion ; un message ne change aucune donnée et n\'envoie aucun email. Vu par les administrateurs seulement.</p>'
       . definition(['État' => h(personnel_actif() ? 'actif' : 'arrêté'), 'Messages gardés' => (string)$r['total'], 'Sans réponse' => (string)$r['attente'],
                     'Réponses à rapporter' => (string)$r['a_rapporter'],
                     'Dernier passage du script' => h($r['dernier'] ? date_fr($r['dernier'], 'heure') : 'jamais'),
                     'Dernier message reçu' => h($r['depot'] ? date_fr($r['depot'], 'heure') : 'aucun')]);
    if (personnel_silence(PERSONNEL_SILENCE_H)) $m .= '<p class="erreur">Aucun passage réussi depuis plus de ' . PERSONNEL_SILENCE_H . ' h : vérifiez le script dans contact@ (script.google.com › Exécutions).</p>';
    if ($scriptActif) $m .= $on
        ? formulaire('personnel', '<input type="hidden" name="etat" value="off">' . bouton('Arrêter l\'assistant personnel', 'discret'), ['data-confirmer' => 'Arrêter l\'assistant personnel ? Le bloc disparaît de l\'accueil et plus aucun message n\'est pris. Les messages déjà reçus sont gardés.'])
        : formulaire('personnel', '<input type="hidden" name="etat" value="on">' . bouton('Afficher l\'assistant personnel sur l\'accueil', 'discret'));
    else $m .= '<p class="aide">Créez d\'abord la clé du script, plus bas.</p>';
    return $m;
}
