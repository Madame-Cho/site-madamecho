<?php
/*
 * Madame Cho : les notifications de la gestion sur le téléphone et la tablette de Youngmi (spécification 008, décisions d'Olivier du 29/11/2026).
 * Norme Web Push : chaque appareil abonné donne une adresse d'envoi (chez Google pour Chrome) et ses clés ; la gestion y envoie un message
 * chiffré de bout en bout (RFC 8291, aes128gcm) et signé par sa propre clé (VAPID, RFC 8292). Google transporte un message qu'il ne peut pas lire.
 * Écrit avec OpenSSL et cURL, déjà présents chez OVH : aucune bibliothèque ajoutée. Les clés naissent dans la base, jamais dans ce dépôt public.
 * Le texte reste discret (écran verrouillé) : le genre d'événement et la référence MC-…, jamais un nom, un montant ou un extrait de mail.
 * Une notification qui ne part pas n'arrête jamais l'action qui l'a demandée : elle est retentée par la tâche horaire pendant 24 heures.
 */
declare(strict_types=1);
namespace MadameCho\Gestion;

require_once __DIR__ . '/base.php';

// Valeur par défaut de chaque case. « paiement » reste éteinte tant que le paiement en ligne n'est pas allumé (remarque d'Olivier, 29/11) ; Youngmi ou Olivier la cochent ensuite dans Paramètres.
// « assistant » (nouveaux messages de l'assistant personnel, spécification 010) aussi : cochée à l'allumage du bloc si Youngmi la veut.
const PUSH_EVENEMENTS = ['demande' => 1, 'reponse' => 1, 'paiement' => 0, 'rappels' => 1, 'assistant' => 0];
const PUSH_DELAI = 5;              // secondes par envoi
const PUSH_ABANDON = 86400;        // une notification qui n'a pas pu partir en 24 heures est abandonnée
const PUSH_GARDE_JOURS = 7;        // la file est vidée de ses lignes de plus de 7 jours
const PUSH_HEURE_RAPPELS = 18;     // les rappels de retrait : une notification par jour, entre 18 h et 19 h (décision du 29/11/2026)
const PUSH_MAX_APPAREILS = 6;
const PUSH_BAIL = 120;            // une ligne réservée par un envoi coupé en route est reprise au bout de 2 minutes
const PUSH_ESSAIS_MAX = 5;         // au plus 5 essais par appareil en 10 minutes
// Les services d'envoi acceptés : Chrome sur Android passe par celui de Google, et seulement lui (audit n° 12, C12-01)
const PUSH_SERVICES = ['fcm.googleapis.com'];

/* ---------- Réglages ---------- */
function push_actif(): bool { return parametre('notif_actif', '0') === '1'; }
function push_evenement_actif(string $ev): bool { return isset(PUSH_EVENEMENTS[$ev]) && parametre('notif_' . $ev, (string)PUSH_EVENEMENTS[$ev]) === '1'; }
function push_heure_rappels(): int { $h = (int)parametre('notif_heure_rappels', (string)PUSH_HEURE_RAPPELS); return $h >= 7 && $h <= 22 ? $h : PUSH_HEURE_RAPPELS; }
/** Youngmi seule (décision du 29/11/2026) : le compte de contact@madamecho.com. */
function push_compte_autorise(?array $u): bool { return $u !== null && (int)($u['actif'] ?? 1) === 1 && mb_strtolower((string)$u['email']) === GESTION_COMPTE_INITIAL; }
function push_appareils(): array {
    return lignes("SELECT a.* FROM push_abonnements a JOIN utilisateurs u ON u.id = a.utilisateur_id WHERE u.actif = 1 AND lower(u.email) = ? ORDER BY a.id", [GESTION_COMPTE_INITIAL]);
}

/* ---------- Base64 « URL » et clés ---------- */
function b64u(string $s): string { return rtrim(strtr(base64_encode($s), '+/', '-_'), '='); }
function b64u_dec(string $s): string { $r = base64_decode(strtr($s, '-_', '+/') . str_repeat('=', (4 - strlen($s) % 4) % 4), true); return $r === false ? '' : $r; }

/** La clé publique brute (65 octets, 04‖X‖Y) d'une clé EC P-256 d'OpenSSL. */
function push_point(\OpenSSLAsymmetricKey $k): string {
    $d = openssl_pkey_get_details($k);
    return "\x04" . str_pad($d['ec']['x'], 32, "\0", STR_PAD_LEFT) . str_pad($d['ec']['y'], 32, "\0", STR_PAD_LEFT);
}
/** Une clé publique P-256 à partir de son point brut (pour l'échange ECDH avec l'appareil). */
function push_cle_publique(string $point): ?\OpenSSLAsymmetricKey {
    if (strlen($point) !== 65 || $point[0] !== "\x04") return null;
    $der = hex2bin('3059301306072a8648ce3d020106082a8648ce3d030107034200') . $point;
    $k = openssl_pkey_get_public("-----BEGIN PUBLIC KEY-----\n" . chunk_split(base64_encode($der), 64, "\n") . "-----END PUBLIC KEY-----\n");
    return $k ?: null;
}
/** Une clé privée P-256 à partir de son nombre brut (32 octets) et de son point : sert seulement aux essais (vecteurs de la RFC 8291). */
function push_cle_privee_brute(string $d, string $point): ?\OpenSSLAsymmetricKey {
    $der = hex2bin('30770201010420') . $d . hex2bin('a00a06082a8648ce3d030107a144034200') . $point;
    $k = openssl_pkey_get_private("-----BEGIN EC PRIVATE KEY-----\n" . chunk_split(base64_encode($der), 64, "\n") . "-----END EC PRIVATE KEY-----\n");
    return $k ?: null;
}
function push_nouvelle_cle(): \OpenSSLAsymmetricKey {
    $k = openssl_pkey_new(['private_key_type' => OPENSSL_KEYTYPE_EC, 'curve_name' => 'prime256v1']);
    if (!$k) throw new \RuntimeException('clé EC impossible à créer (OpenSSL)');
    return $k;
}
/** La paire VAPID déjà enregistrée, sans rien créer : [clé privée, clé publique en base64url], ou null. */
function push_vapid_lire(): ?array {
    $pem = (string)parametre('vapid_prive', '');
    $k = $pem !== '' ? openssl_pkey_get_private($pem) : false;
    return $k ? [$k, b64u(push_point($k))] : null;
}
/**
 * La paire VAPID de la gestion, créée au premier abonnement (pas à l'affichage de Paramètres), dans une transaction : deux premiers
 * accès en même temps ne créent qu'une clé. Une clé enregistrée mais illisible est remplacée, et c'est écrit au journal : les appareils
 * abonnés avec l'ancienne ne recevraient plus rien, ils sont retirés et à réabonner (audit n° 12, C12-09).
 */
function push_vapid(): array {
    $v = push_vapid_lire();
    if ($v) return $v;
    $pdo = db();
    $tr = !$pdo->inTransaction();
    if ($tr) $pdo->exec('BEGIN IMMEDIATE');
    try {
        $v = push_vapid_lire();
        if (!$v) {
            $perdue = (string)parametre('vapid_prive', '') !== '';
            $k = push_nouvelle_cle();
            if (!openssl_pkey_export($k, $pem) || !openssl_pkey_get_private($pem)) throw new \RuntimeException('clé VAPID impossible à enregistrer (OpenSSL)');
            $v = [$k, b64u(push_point($k))];
            $nb = (int)val("SELECT COUNT(*) FROM push_abonnements");
            parametre_ecrire('vapid_prive', $pem);
            parametre_ecrire('vapid_public', $v[1]);
            q("DELETE FROM push_abonnements");   // une nouvelle clé rend les anciens abonnements inutilisables
            if ($perdue || $nb) evenement('notifications', 'Clé des notifications illisible : nouvelle clé créée, ' . $nb . ' appareil(s) à réabonner depuis Paramètres › Notifications', [], '', '', 'système');
        }
        if ($tr) $pdo->exec('COMMIT');
        return $v;
    } catch (\Throwable $e) {
        if ($tr && $pdo->inTransaction()) $pdo->exec('ROLLBACK');
        throw $e;
    }
}

/* ---------- Chiffrement (RFC 8291) ---------- */
/**
 * Le corps chiffré d'un message pour un appareil : en-tête (sel, taille d'enregistrement, clé éphémère) puis le texte chiffré en AES-128-GCM.
 * $ephemere et $sel ne servent qu'aux essais (vecteurs de l'annexe A de la RFC 8291) ; sinon ils sont tirés au hasard à chaque envoi.
 */
function push_chiffrer(string $message, string $p256dh, string $auth, ?\OpenSSLAsymmetricKey $ephemere = null, ?string $sel = null): string {
    $uaPub = b64u_dec($p256dh);
    $secret = b64u_dec($auth);
    $ua = push_cle_publique($uaPub);
    if (!$ua || strlen($secret) < 16) throw new \InvalidArgumentException('clés de l\'appareil illisibles');
    $as = $ephemere ?? push_nouvelle_cle();
    $asPub = push_point($as);
    $ecdh = openssl_pkey_derive($ua, $as, 32);
    if ($ecdh === false || strlen($ecdh) !== 32) throw new \RuntimeException('échange de clés impossible (OpenSSL)');
    $sel ??= random_bytes(16);
    $ikm = hash_hkdf('sha256', $ecdh, 32, "WebPush: info\0" . $uaPub . $asPub, $secret);
    $cek = hash_hkdf('sha256', $ikm, 16, "Content-Encoding: aes128gcm\0", $sel);
    $nonce = hash_hkdf('sha256', $ikm, 12, "Content-Encoding: nonce\0", $sel);
    $tag = '';
    $chiffre = openssl_encrypt($message . "\x02", 'aes-128-gcm', $cek, OPENSSL_RAW_DATA, $nonce, $tag, '', 16);
    if ($chiffre === false) throw new \RuntimeException('chiffrement impossible (OpenSSL)');
    return $sel . pack('N', 4096) . chr(65) . $asPub . $chiffre . $tag;
}

/* ---------- Signature VAPID (RFC 8292) ---------- */
/** Une signature ECDSA DER d'OpenSSL en R‖S (64 octets), comme le veut le JWT ES256. */
function push_der_vers_brut(string $der): string {
    $p = 2 + (ord($der[1]) & 0x80 ? (ord($der[1]) & 0x7f) : 0);
    $lire = function () use ($der, &$p): string {
        if (ord($der[$p]) !== 0x02) throw new \RuntimeException('signature illisible');
        $n = ord($der[$p + 1]); $v = substr($der, $p + 2, $n); $p += 2 + $n;
        return str_pad(ltrim($v, "\0"), 32, "\0", STR_PAD_LEFT);
    };
    return $lire() . $lire();
}
function push_jwt(string $endpoint, \OpenSSLAsymmetricKey $k, ?int $maintenant = null): string {
    $o = parse_url($endpoint);
    $aud = ($o['scheme'] ?? 'https') . '://' . ($o['host'] ?? '') . (isset($o['port']) ? ':' . $o['port'] : '');
    $t = b64u('{"typ":"JWT","alg":"ES256"}') . '.' . b64u(json_encode(['aud' => $aud, 'exp' => ($maintenant ?? time()) + 12 * 3600, 'sub' => 'mailto:' . GESTION_COMPTE_INITIAL], JSON_UNESCAPED_SLASHES));
    if (!openssl_sign($t, $der, $k, OPENSSL_ALGO_SHA256)) throw new \RuntimeException('signature impossible (OpenSSL)');
    return $t . '.' . b64u(push_der_vers_brut($der));
}
/**
 * Adresse d'envoi acceptée : HTTPS, port normal, chez le service d'envoi de Google seulement (PUSH_SERVICES), sans identifiant, requête
 * ni fragment ; http://127.0.0.1 en essai seulement. Vérifiée à l'abonnement et de nouveau à chaque envoi (audit n° 12, C12-01).
 */
function push_endpoint_valable(string $e): bool {
    if ($e === '' || strlen($e) > 600 || !filter_var($e, FILTER_VALIDATE_URL) || preg_match('/[\s@\\\\]/', $e)) return false;
    $o = parse_url($e);
    if (!is_array($o) || isset($o['user']) || isset($o['pass']) || isset($o['query']) || isset($o['fragment'])) return false;
    $hote = strtolower((string)($o['host'] ?? ''));
    if (GESTION_ESSAI && ($o['scheme'] ?? '') === 'http' && $hote === '127.0.0.1') return true;
    return ($o['scheme'] ?? '') === 'https' && in_array($hote, PUSH_SERVICES, true) && (!isset($o['port']) || (int)$o['port'] === 443)
        && str_starts_with((string)($o['path'] ?? ''), '/') && strlen((string)$o['path']) > 1;
}
/** Le sujet (en-tête Topic) vu par Google : opaque, stable pour un appareil et une étiquette, sans numéro de commande (audit n° 12, C12-03). */
function push_sujet(int $abo, string $tag): string {
    $secret = hash('sha256', 'madamecho-sujet|' . (string)parametre('vapid_prive', ''), true);
    return substr(b64u(hash_hmac('sha256', $abo . '|' . $tag, $secret, true)), 0, 32);
}

/* ---------- Les textes (FR/KO, discrets) ---------- */
/** Le message d'un événement, dans la langue de l'appareil : titre, texte, page à ouvrir, étiquette (une seconde notification sur la même commande remplace la première). */
function push_message(string $ev, ?int $commande, array $p, string $langue): array {
    $ko = $langue === 'ko';
    $ref = (string)($p['ref'] ?? '');
    $ouvrir = $commande ? u('commande', ['id' => $commande]) : u('accueil');
    switch ($ev) {
        case 'demande':
            $cmd = !empty($p['commande']);
            $t = $cmd ? ($ko ? '새 주문이 들어왔어요 🎉' : 'Nouvelle commande 🎉') : ($ko ? '새 문의가 들어왔어요 🎉' : 'Nouvelle demande 🎉');
            $x = $ref . ($ko ? ' · 눌러서 열어 보세요' : ' · touchez pour l\'ouvrir');
            break;
        case 'reponse':
            $t = $ko ? '고객 답장' : 'Réponse d\'un client';
            $x = $ref !== '' ? $ref . ($ko ? ' · 주고받은 메일에 정리했어요' : ' · rangée dans les Échanges') : ($ko ? '정리할 메일이 있어요' : 'Un mail à ranger');
            if (!$commande) $ouvrir = u('accueil');
            break;
        case 'paiement':
            $verifier = !empty($p['verifier']);
            $depasse = !$verifier && !empty($p['depasse']);   // payée et confirmée, mais au-delà du nombre du jour (audit n° 15, C15-02)
            $t = $verifier ? ($ko ? '결제 확인 필요' : 'Paiement à vérifier') : ($depasse ? ($ko ? '결제 완료, 확인 필요' : 'Payée, à regarder') : ($ko ? '결제 완료 💶' : 'Paiement reçu 💶'));
            $x = $ref . ($verifier ? ($ko ? ' · 준비 전에 확인하세요' : ' · à regarder avant de préparer') : ($depasse ? ($ko ? ' · 정해진 수를 넘었어요' : ' · au-delà du nombre prévu ce jour-là') : ($ko ? ' · 온라인 결제' : ' · payé en ligne')));
            break;
        case 'rappels':
            $n = (int)($p['n'] ?? 0);
            $t = $ko ? '픽업 알림' : 'Rappels de retrait';
            $x = $ko ? '보낼 픽업 알림 ' . $n . '건' : ($n > 1 ? $n . ' rappels de retrait à envoyer' : '1 rappel de retrait à envoyer');
            break;
        case 'assistant':
            $n = (int)($p['n'] ?? 0);
            $t = $ko ? '개인 어시스턴트' : 'Assistant personnel';
            $x = $ko ? '새 메시지 ' . $n . '건' : ($n > 1 ? $n . ' nouveaux messages' : '1 nouveau message');
            $ouvrir = u('accueil') . '#assistant-personnel';
            break;
        default:   // 'essai'
            $t = $ko ? '알림 테스트' : 'Essai de notification';
            $x = $ko ? '이 기기에서 알림이 잘 와요.' : 'Les notifications arrivent bien sur cet appareil.';
            $ouvrir = u('reglages') . '#notifications';
    }
    return ['titre' => $t, 'texte' => $x, 'url' => $ouvrir, 'tag' => $commande ? 'commande-' . $commande : $ev, 'ev' => $ev];
}

/* ---------- La file et l'envoi ---------- */
/**
 * Une notification pour chaque appareil de Youngmi. Ne fait rien si l'interrupteur général ou la case de l'événement est éteint.
 * L'envoi a lieu à la fin de la requête (après la réponse au visiteur quand le serveur le permet) ; jamais d'exception vers l'appelant.
 * $p : ref (MC-…), commande (bool, pour « demande »), verifier et depasse (bool, pour « paiement »), n (pour « rappels »).
 */
function notifier(string $ev, ?int $commande = null, array $p = []): int {
    try {
        if (!gestion_base_existante() || !push_actif() || ($ev !== 'essai' && !push_evenement_actif($ev))) return 0;
        $n = 0;
        foreach (push_appareils() as $a) {
            $m = push_message($ev, $commande, $p, (string)$a['langue']);
            q("INSERT INTO push_file (abonnement_id, evenement, commande_id, message, cree_le, maj_le) VALUES (?, ?, ?, ?, ?, ?)",
              [(int)$a['id'], $ev, $commande, json_encode($m, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), maintenant(), maintenant()]);
            $n++;
        }
        if ($n) push_envoyer_a_la_fin();
        return $n;
    } catch (\Throwable $e) {
        error_log('madamecho gestion notifications : ' . $e->getMessage());
        return 0;
    }
}
function push_envoyer_a_la_fin(): void {
    static $prevu = false;
    if ($prevu) return;
    $prevu = true;
    register_shutdown_function(function (): void {
        if (function_exists('fastcgi_finish_request') && PHP_SAPI !== 'cli') @fastcgi_finish_request();   // la page est déjà partie : rien n'attend l'envoi
        try { push_traiter(); } catch (\Throwable $e) { error_log('madamecho gestion notifications : ' . $e->getMessage()); }
    });
}

/**
 * Envoie les notifications en attente (en parallèle, 5 s chacune). Renvoie [envoyées, en échec, abandonnées].
 * À chaque envoi, tout est revérifié (audit n° 12, C12-02, C12-04, C12-05) : l'interrupteur et la case de l'événement (sauf l'essai),
 * le compte de Youngmi encore actif, l'adresse d'envoi ; une ligne n'est envoyée qu'après l'avoir réservée (deux traitements en même
 * temps n'envoient pas deux fois la même) ; sa durée de vie chez Google est ce qui reste des 24 heures (le soir même pour les rappels).
 * L'assistant personnel (audit n° 14, C14-08) : encore allumé (sinon annulée), jamais la nuit, même retentée (elle attend 7 h),
 * et sa durée de vie chez Google s'arrête à 21 h.
 */
function push_traiter(?int $seulement = null): array {
    $now = maintenant();
    $ab = q("UPDATE push_file SET etat = 'abandon', maj_le = ? WHERE etat IN ('attente', 'envoi') AND cree_le < ?", [$now, date('Y-m-d H:i:s', time() - PUSH_ABANDON)])->rowCount();
    q("UPDATE push_file SET etat = 'attente' WHERE etat = 'envoi' AND maj_le < ?", [date('Y-m-d H:i:s', time() - PUSH_BAIL)]);
    $rows = lignes("SELECT f.id, f.evenement, f.message, f.cree_le, a.id AS abo, a.endpoint, a.p256dh, a.auth, u.email, u.actif
                    FROM push_file f JOIN push_abonnements a ON a.id = f.abonnement_id JOIN utilisateurs u ON u.id = a.utilisateur_id
                    WHERE f.etat = 'attente'" . ($seulement ? ' AND f.id = ' . (int)$seulement : '') . " ORDER BY f.id LIMIT 30");
    if (!$rows) return [0, 0, $ab];
    $v = push_vapid_lire();
    if (!$v) {   // clé perdue : les abonnements ne marchent plus ; nouvelle clé, appareils retirés, écrit au journal
        if ((string)parametre('vapid_prive', '') !== '') push_vapid();
        return [0, 0, $ab];
    }
    [$k, $pub] = $v;
    $multi = curl_multi_init();
    $hs = [];
    foreach ($rows as $r) {
        $fid = (int)$r['id'];
        $ev = (string)$r['evenement'];
        if (!push_compte_autorise(['email' => $r['email'], 'actif' => $r['actif']]) || ($ev !== 'essai' && (!push_actif() || !push_evenement_actif($ev)))) {
            q("UPDATE push_file SET etat = 'annule', maj_le = ? WHERE id = ? AND etat = 'attente'", [$now, $fid]);
            continue;
        }
        if ($ev === 'assistant') {
            if (!function_exists(__NAMESPACE__ . '\\personnel_actif')) continue;   // module pas chargé ici : elle attend un autre passage
            if (!personnel_actif()) { q("UPDATE push_file SET etat = 'annule', maj_le = ? WHERE id = ? AND etat = 'attente'", [$now, $fid]); continue; }
            $h = (int)date('G');
            if ($h < PERSONNEL_NOTIF_HEURES[0] || $h >= PERSONNEL_NOTIF_HEURES[1]) continue;   // la nuit : elle attend le matin (24 h au plus)
        }
        if (!push_endpoint_valable((string)$r['endpoint'])) {
            q("DELETE FROM push_abonnements WHERE id = ?", [(int)$r['abo']]);
            evenement('notifications', 'Appareil retiré des notifications : adresse d\'envoi refusée', [], '', '', 'système');
            continue;
        }
        $m = json_decode((string)$r['message'], true) ?: [];
        $ttl = PUSH_ABANDON - (time() - (int)strtotime((string)$r['cree_le']));
        if ($ev === 'rappels') $ttl = min($ttl, (int)strtotime('tomorrow') - time());   // un rappel du soir ne sert plus le lendemain
        if ($ev === 'assistant') $ttl = min($ttl, (int)strtotime('today ' . PERSONNEL_NOTIF_HEURES[1] . ':00') - time());   // jamais remise après 21 h
        if ($ttl < 60) { q("UPDATE push_file SET etat = 'abandon', maj_le = ? WHERE id = ? AND etat = 'attente'", [$now, $fid]); $ab++; continue; }
        if (q("UPDATE push_file SET etat = 'envoi', maj_le = ? WHERE id = ? AND etat = 'attente'", [$now, $fid])->rowCount() !== 1) continue;   // un autre traitement l'a prise
        try {
            $corps = push_chiffrer((string)$r['message'], (string)$r['p256dh'], (string)$r['auth']);
            $ch = curl_init((string)$r['endpoint']);
            curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => $corps, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => PUSH_DELAI,
                CURLOPT_CONNECTTIMEOUT => PUSH_DELAI, CURLOPT_FOLLOWLOCATION => false, CURLOPT_MAXREDIRS => 0,
                CURLOPT_PROTOCOLS => CURLPROTO_HTTPS | (GESTION_ESSAI ? CURLPROTO_HTTP : 0),
                CURLOPT_HTTPHEADER => ['Content-Type: application/octet-stream', 'Content-Encoding: aes128gcm', 'TTL: ' . $ttl, 'Urgency: high',
                                       'Topic: ' . push_sujet((int)$r['abo'], (string)($m['tag'] ?? 'mc')),
                                       'Authorization: vapid t=' . push_jwt((string)$r['endpoint'], $k) . ', k=' . $pub]]);
            curl_multi_add_handle($multi, $ch);
            $hs[] = [$ch, $r];
        } catch (\Throwable $e) {
            q("UPDATE push_file SET etat = 'attente', essais = essais + 1, reponse = ?, maj_le = ? WHERE id = ?", [mb_substr($e->getMessage(), 0, 200), maintenant(), $fid]);
        }
    }
    do { $s = curl_multi_exec($multi, $actifs); if ($actifs) curl_multi_select($multi, 1.0); } while ($actifs && $s === CURLM_OK);
    $ok = 0; $ko = 0;
    foreach ($hs as [$ch, $r]) {
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $now = maintenant();
        if ($code >= 200 && $code < 300) {
            q("UPDATE push_file SET etat = 'envoye', essais = essais + 1, reponse = ?, maj_le = ? WHERE id = ?", [(string)$code, $now, (int)$r['id']]);
            q("UPDATE push_abonnements SET dernier_ok = ? WHERE id = ?", [$now, (int)$r['abo']]);
            $ok++;
        } elseif ($code === 404 || $code === 410) {
            // L'appareil n'existe plus pour le service d'envoi (Chrome désinstallé, autorisation retirée) : il est retiré, ses notifications avec lui
            q("DELETE FROM push_abonnements WHERE id = ?", [(int)$r['abo']]);
            evenement('notifications', 'Appareil retiré des notifications : le service d\'envoi ne le connaît plus (' . $code . ')', [], '', '', 'système');
            $ko++;
        } else {
            $err = $code ? (string)$code : mb_substr(curl_error($ch), 0, 150);
            q("UPDATE push_file SET etat = 'attente', essais = essais + 1, reponse = ?, maj_le = ? WHERE id = ?", [$err, $now, (int)$r['id']]);
            q("UPDATE push_abonnements SET dernier_echec = ? WHERE id = ?", [$now, (int)$r['abo']]);
            error_log('madamecho gestion notifications : envoi refusé (' . $err . ')');
            $ko++;
        }
        curl_multi_remove_handle($multi, $ch);
        curl_close($ch);
    }
    curl_multi_close($multi);
    return [$ok, $ko, $ab];
}
/** Les notifications pas encore parties d'un événement sont annulées (l'assistant personnel arrêté, audit n° 14, C14-08). */
function push_annuler_evenement(string $ev): int {
    try { return q("UPDATE push_file SET etat = 'annule', maj_le = ? WHERE etat = 'attente' AND evenement = ?", [maintenant(), $ev])->rowCount(); }
    catch (\Throwable $e) { error_log('madamecho gestion notifications : ' . $e->getMessage()); return 0; }
}
/** À l'extinction (ou une case décochée) : les notifications pas encore parties sont annulées, rien ne repart au rallumage (C12-02). */
function push_annuler_attente(): int {
    $n = 0;
    foreach (array_keys(PUSH_EVENEMENTS) as $ev)
        if (!push_actif() || !push_evenement_actif($ev)) $n += q("UPDATE push_file SET etat = 'annule', maj_le = ? WHERE etat = 'attente' AND evenement = ?", [maintenant(), $ev])->rowCount();
    return $n;
}

/**
 * La tâche horaire : les rappels de retrait du soir (une fois par jour), les notifications à retenter, la file vidée après 7 jours
 * (même éteint : C12-13). Le jour n'est marqué « fait » qu'avec la notification réellement mise en file, et un seul passage peut le
 * marquer (C12-08). S'il n'y a encore aucun retrait demain à 18 h, la tâche regarde de nouveau à chaque heure jusqu'à minuit.
 */
function push_tache(): array {
    $cr = [];
    if (push_actif() && push_evenement_actif('rappels') && (int)date('G') >= push_heure_rappels() && parametre('notif_rappels_le') !== aujourdhui() && push_appareils()) {
        $demain = date('Y-m-d', strtotime('+1 day'));
        $n = count(array_filter(rappels_a_envoyer(), fn($k) => ($k['retrait_date'] ?? '') === $demain));
        if ($n > 0) {
            $avant = (string)parametre('notif_rappels_le', '');
            q("INSERT OR IGNORE INTO parametres (cle, valeur) VALUES ('notif_rappels_le', '')");
            if (q("UPDATE parametres SET valeur = ? WHERE cle = 'notif_rappels_le' AND valeur <> ?", [aujourdhui(), aujourdhui()])->rowCount() === 1) {
                $cr['rappels'] = notifier('rappels', null, ['n' => $n]);
                if ($cr['rappels'] === 0) parametre_ecrire('notif_rappels_le', $avant);   // rien n'est parti en file : on réessaiera à l'heure suivante
            }
        }
    }
    $cr['envoi'] = push_traiter();
    q("DELETE FROM push_file WHERE cree_le < ?", [date('Y-m-d H:i:s', time() - PUSH_GARDE_JOURS * 86400)]);
    return $cr;
}

/* ---------- Abonnement depuis Paramètres (pages POST, jeton anti-CSRF) ---------- */
/** ?p=notif : abonner, renommer, retirer un appareil, envoyer un essai. Réponse JSON pour gestion.js. */
function page_notif(): void {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, private');
    $fin = function (int $code, array $r): never { http_response_code($code); echo json_encode($r, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); exit; };
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') $fin(405, ['ok' => false]);
    csrf_verifier();
    $u = utilisateur_courant();
    if (!push_compte_autorise($u)) $fin(403, ['ok' => false, 'message' => fr_ko('Seul le compte de Youngmi reçoit les notifications.', '알림은 영미 계정만 받아요.')]);
    $a = texte('_action', 20);
    $now = maintenant();
    if ($a === 'abonner') {
        $e = is_string($_POST['endpoint'] ?? null) ? trim($_POST['endpoint']) : '';
        $p256 = is_string($_POST['p256dh'] ?? null) ? trim($_POST['p256dh']) : '';
        $auth = is_string($_POST['auth'] ?? null) ? trim($_POST['auth']) : '';
        if (!push_endpoint_valable($e) || strlen(b64u_dec($p256)) !== 65 || strlen($p256) > 100 || strlen($auth) > 30 || strlen(b64u_dec($auth)) !== 16 || !push_cle_publique(b64u_dec($p256)))
            $fin(400, ['ok' => false, 'message' => fr_ko('Cet appareil n\'a pas donné d\'adresse valable.', '이 기기에서 올바른 주소를 받지 못했어요.')]);
        push_vapid();   // la clé est créée au premier abonnement, pas avant
        $nom = une_ligne(mb_substr(texte('nom', 40), 0, 40)) ?: fr_ko('Appareil', '기기');
        $ex = ligne("SELECT id FROM push_abonnements WHERE endpoint = ?", [$e]);
        if ($ex) q("UPDATE push_abonnements SET utilisateur_id = ?, p256dh = ?, auth = ?, langue = ? WHERE id = ?", [(int)$u['id'], $p256, $auth, langue(), (int)$ex['id']]);
        else {
            if ((int)val("SELECT COUNT(*) FROM push_abonnements") >= PUSH_MAX_APPAREILS) $fin(400, ['ok' => false, 'message' => fr_ko('Déjà 6 appareils : retirez-en un d\'abord.', '이미 기기가 6대예요. 먼저 하나를 빼 주세요.')]);
            q("INSERT INTO push_abonnements (utilisateur_id, nom, langue, endpoint, p256dh, auth, cree_le) VALUES (?, ?, ?, ?, ?, ?, ?)", [(int)$u['id'], $nom, langue(), $e, $p256, $auth, $now]);
            $nouveau = (int)db()->lastInsertId();   // avant l'événement, qui a son propre numéro
            evenement('notifications', 'Appareil abonné aux notifications : « ' . $nom . ' »');
        }
        $id = (int)($ex['id'] ?? $nouveau);
        $fin(200, ['ok' => true, 'id' => $id, 'nouveau' => !$ex, 'essai' => $ex ? '' : push_essai($id)]);   // revenu sur Paramètres : clés et langue remises à jour, sans essai
    }
    if ($a === 'cle') {   // la clé publique, créée si besoin, juste avant le premier abonnement de l'appareil
        try { [, $pub] = push_vapid(); } catch (\Throwable $e) { error_log('madamecho gestion notifications : ' . $e->getMessage()); $fin(500, ['ok' => false, 'message' => fr_ko('La clé des notifications n\'a pas pu être créée. Prévenez Olivier.', '알림 키를 만들 수 없었어요. 올리비에에게 알려 주세요.')]); }
        $fin(200, ['ok' => true, 'cle' => $pub]);
    }
    $id = (int)texte('id', 12);
    $abo = $id ? ligne("SELECT * FROM push_abonnements WHERE id = ? AND utilisateur_id = ?", [$id, (int)$u['id']]) : null;
    if (!$abo) $fin(404, ['ok' => false, 'message' => fr_ko('Cet appareil n\'est plus dans la liste.', '이 기기는 이제 목록에 없어요.')]);
    switch ($a) {
        case 'renommer':
            $nom = une_ligne(mb_substr(texte('nom', 40), 0, 40));
            if ($nom !== '') q("UPDATE push_abonnements SET nom = ? WHERE id = ?", [$nom, $id]);
            $fin(200, ['ok' => true]);
        case 'retirer':
            q("DELETE FROM push_abonnements WHERE id = ?", [$id]);
            evenement('notifications', 'Appareil retiré des notifications : « ' . $abo['nom'] . ' »');
            $fin(200, ['ok' => true]);
        case 'essai':
            $fin(200, ['ok' => true, 'essai' => push_essai($id)]);
    }
    $fin(400, ['ok' => false]);
}
/** Une notification d'essai, tout de suite, à un seul appareil (même interrupteur éteint : c'est le moyen de vérifier avant d'allumer). 'ok' ou la raison. */
function push_essai(int $abo): string {
    $a = ligne("SELECT * FROM push_abonnements WHERE id = ?", [$abo]);
    if (!$a) return 'absent';
    if ((int)val("SELECT COUNT(*) FROM push_file WHERE abonnement_id = ? AND evenement = 'essai' AND cree_le >= ?", [$abo, date('Y-m-d H:i:s', time() - 600)]) >= PUSH_ESSAIS_MAX) return 'trop';
    $m = push_message('essai', null, [], (string)$a['langue']);
    q("INSERT INTO push_file (abonnement_id, evenement, commande_id, message, cree_le, maj_le) VALUES (?, 'essai', NULL, ?, ?, ?)",
      [$abo, json_encode($m, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), maintenant(), maintenant()]);
    $fid = (int)db()->lastInsertId();
    try { push_traiter($fid); } catch (\Throwable $e) { error_log('madamecho gestion notifications : essai : ' . $e->getMessage()); }
    $f = ligne("SELECT etat, reponse FROM push_file WHERE id = ?", [$fid]);
    if (!$f) return 'retire';
    if ($f['etat'] === 'envoye') return 'ok';
    q("UPDATE push_file SET etat = 'abandon' WHERE id = ?", [$fid]);   // un essai raté n'est pas retenté plus tard
    return 'echec:' . $f['reponse'];
}

/** L'état simple d'un appareil (C12-07) : à essayer, à vérifier (dernier envoi en échec) ou actif. [libellé, classe]. */
function push_etat_appareil(array $a): array {
    $ok = (string)($a['dernier_ok'] ?? ''); $ko = (string)($a['dernier_echec'] ?? '');
    if ($ko !== '' && $ko >= $ok) return [fr_ko('À vérifier', '확인 필요'), 'etiq-alerte'];
    if ($ok === '') return [fr_ko('À essayer', '테스트 필요'), 'etiq-attente'];
    return [fr_ko('Actif', '사용 중'), 'etiq-ok'];
}
/** Pour l'écran Aujourd'hui : notifications allumées mais aucun appareil qui marche (aucun, ou tous à vérifier). Vide sinon. */
function push_alerte_accueil(): string {
    try {
        if (!gestion_base_existante() || !push_actif() || (!push_compte_autorise(utilisateur_courant()) && !est_admin())) return '';
        foreach (push_appareils() as $a) if (push_etat_appareil($a)[1] !== 'etiq-alerte') return '';
        return bloc(icone('alerte') . ' ' . fr_ko('Notifications', '알림'), '<p class="erreur">' . fr_ko('Les notifications sont allumées, mais aucun appareil ne les reçoit sûrement. Voir ', '알림이 켜져 있지만 확실히 받는 기기가 없어요. 확인: ')
            . '<a href="' . h(u('reglages')) . '#notifications">' . fr_ko('Paramètres › Notifications', '설정 › 알림') . '</a>.</p>', 'alerte');
    } catch (\Throwable $e) {
        return '';
    }
}
/** Le bloc de Paramètres › Notifications (à côté du son). Le compte de Youngmi seulement ; l'interrupteur et les cases pour un compte administrateur. */
function push_bloc_reglages(): string {
    $u = utilisateur_courant();
    $admin = est_admin();
    if (!push_compte_autorise($u) && !$admin) return '';
    try { $v = push_vapid_lire(); } catch (\Throwable $e) { $v = null; error_log('madamecho gestion notifications : ' . $e->getMessage()); }
    $pub = $v[1] ?? '';   // vide avant le premier abonnement : gestion.js la demande alors (?p=notif, action « cle »)
    $actif = push_actif();
    $c = '<p class="aide">' . fr_ko('Une vraie notification du téléphone ou de la tablette, même gestion fermée et écran éteint : nouvelle demande, réponse d\'un client, paiement reçu, rappels de retrait. Le texte reste discret : jamais de nom, de montant ni d\'extrait de mail.',
                                    '관리 화면이 닫혀 있고 화면이 꺼져 있어도 휴대폰이나 태블릿에 진짜 알림이 와요: 새 문의, 고객 답장, 결제 완료, 픽업 알림. 알림 내용은 짧게: 이름, 금액, 메일 내용은 절대 나오지 않아요.') . '</p>';
    $c .= '<p><span class="' . ($actif ? 'ok' : 'dormant') . '">' . ($actif ? fr_ko('Allumées', '켜짐') : fr_ko('Éteintes', '꺼짐')) . '</span> '
        . ($actif ? '' : fr_ko('Abonnez d\'abord les appareils et envoyez un essai, puis allumez.', '먼저 기기를 등록하고 테스트를 보낸 뒤 켜세요.')) . '</p>';
    if (push_compte_autorise($u)) {
        $c .= '<div class="notif-appareil" data-notif data-notif-cle="' . h($pub) . '" data-notif-jeton="' . h(csrf()) . '" data-notif-adresse="' . h(u('notif')) . '">'
            . '<p class="aide" data-notif-etat role="status" aria-live="polite"></p>'
            . '<div class="actions"><button type="button" class="btn principal" data-notif-abonner hidden>' . icone('son') . fr_ko('Recevoir les notifications sur cet appareil', '이 기기에서 알림 받기') . '</button></div>'
            . '</div>';
        $apps = push_appareils();
        if ($apps) {
            $c .= '<ul class="liste notif-liste">';
            foreach ($apps as $a) {
                [$etiq, $classe] = push_etat_appareil($a);
                $abandons = (int)val("SELECT COUNT(*) FROM push_file WHERE abonnement_id = ? AND etat = 'abandon' AND evenement <> 'essai'", [(int)$a['id']]);
                $c .= '<li data-notif-id="' . (int)$a['id'] . '" data-notif-endpoint="' . h(hash('sha256', (string)$a['endpoint'])) . '"><b translate="no">' . h((string)$a['nom']) . '</b> '
                    . '<span class="etiq ' . $classe . '">' . h($etiq) . '</span> '
                    . '<span class="aide">' . fr_ko('abonné le ', '등록: ') . h(date('d/m/Y', strtotime((string)$a['cree_le'])))
                    . ($a['dernier_ok'] ? ' · ' . fr_ko('dernier envoi accepté par Google le ', 'Google이 마지막으로 받은 날: ') . h(date('d/m/Y H:i', strtotime((string)$a['dernier_ok']))) : '')
                    . ($a['dernier_echec'] ? ' · ' . fr_ko('dernier échec le ', '마지막 실패: ') . h(date('d/m/Y H:i', strtotime((string)$a['dernier_echec']))) : '')
                    . ($abandons ? ' · ' . fr_ko($abandons . ' notification(s) jamais parties (7 derniers jours)', '7일 동안 못 보낸 알림 ' . $abandons . '개') : '') . '</span>'
                    . '<span class="actions"><button type="button" class="btn secondaire" data-notif-essai>' . fr_ko('Envoyer un essai', '테스트 보내기') . '</button>'
                    . '<button type="button" class="btn secondaire" data-notif-renommer>' . fr_ko('Renommer', '이름 바꾸기') . '</button>'
                    . '<button type="button" class="btn secondaire" data-notif-retirer>' . fr_ko('Retirer', '빼기') . '</button></span></li>';
            }
            $c .= '</ul>';
        }
        $c .= '<p class="aide">' . fr_ko('« Accepté par Google » veut dire que le message est parti, pas qu\'il est arrivé : après un essai, regardez si la notification s\'affiche. La langue des notifications est celle choisie la dernière fois que la gestion a été ouverte sur cet appareil. Sur l\'écran verrouillé, le titre et la référence MC-… se voient ; pour les cacher : Paramètres du téléphone › Notifications › Notifications de l\'écran verrouillé › « Masquer le contenu ».',
                                        '« Google이 받음 »은 메시지가 나갔다는 뜻이지 도착했다는 뜻은 아니에요. 테스트 뒤에 알림이 보이는지 확인하세요. 알림 언어는 이 기기에서 관리 화면을 마지막으로 열었을 때의 언어예요. 잠금 화면에는 제목과 MC-… 번호가 보여요. 숨기려면: 휴대폰 설정 › 알림 › 잠금 화면 알림 › « 내용 숨기기 ».') . '</p>';
        $c .= '<p class="aide">' . fr_ko('Rien n\'arrive ? Sur le téléphone : Paramètres › Applications › Chrome › Batterie › « Non restreinte ». Dans Chrome : menu ⋮ › Paramètres › Paramètres des sites › Notifications › madamecho.com › Autoriser.',
                                        '알림이 안 오나요? 휴대폰 설정 › 애플리케이션 › Chrome › 배터리 › « 제한 없음 ». Chrome에서: 메뉴 ⋮ › 설정 › 사이트 설정 › 알림 › madamecho.com › 허용.') . '</p>';
    }
    if ($admin) {
        $cases = '';
        foreach (['demande' => fr_ko('Nouvelle demande ou commande du site', '사이트 새 문의·주문'), 'reponse' => fr_ko('Réponse d\'un client par mail', '고객 메일 답장'),
                  'paiement' => fr_ko('Paiement en ligne reçu ou à vérifier', '온라인 결제 완료·확인 필요'), 'rappels' => fr_ko('Rappels de retrait à envoyer (une fois par jour)', '보낼 픽업 알림 (하루 한 번)'),
                  'assistant' => fr_ko('Nouveaux messages de l\'assistant personnel', '개인 어시스턴트의 새 메시지')] as $ev => $lib)
            $cases .= '<label class="case"><input type="checkbox" name="ev_' . $ev . '" value="1"' . (push_evenement_actif($ev) ? ' checked' : '') . '><span>' . $lib . '</span></label>';
        $heures = '';
        for ($h = 7; $h <= 22; $h++) $heures .= '<option value="' . $h . '"' . ($h === push_heure_rappels() ? ' selected' : '') . '>' . sprintf('%02d:00', $h) . '</option>';
        $c .= '<h3 class="notif-sous-titre">' . fr_ko('Pour tous les appareils', '모든 기기 공통') . '</h3>'
            . '<form method="post" action="' . h(u('reglages')) . '#notifications">' . csrf_champ() . '<input type="hidden" name="_action" value="notifications">'
            . '<label class="case"><input type="checkbox" name="actif" value="1"' . ($actif ? ' checked' : '') . '><span><b>' . fr_ko('Envoyer les notifications', '알림 보내기') . '</b></span></label>'
            . $cases
            . '<label>' . fr_ko('Heure des rappels de retrait', '픽업 알림 시간') . ' <select name="heure">' . $heures . '</select></label>'
            . '<p class="aide">' . fr_ko('Les rappels de retrait partent une fois par jour, entre l\'heure choisie et l\'heure suivante (le passage de la tâche horaire), pour les retraits de demain ; ceux d\'aujourd\'hui restent dans l\'écran Aujourd\'hui. Éteindre ou décocher annule les notifications pas encore parties ; celles déjà arrivées sur l\'appareil y restent.',
                                     '픽업 알림은 하루 한 번, 고른 시간과 그다음 시간 사이에(매시간 작업이 돌 때) 내일 픽업에 대해 가요. 오늘 픽업은 오늘 화면에 남아 있어요. 끄거나 체크를 풀면 아직 안 간 알림은 취소돼요. 이미 기기에 온 알림은 그대로 남아요.') . '</p>'
            . '<div class="actions"><button class="btn principal">' . fr_ko('Enregistrer', '저장') . '</button></div></form>';
    }
    return bloc(fr_ko('Notifications', '알림'), $c, '', 'notifications');
}
/** Le formulaire du bloc (case « notifications » de page_reglages). */
function push_reglages_enregistrer(): string {
    if (!est_admin()) return fr_ko('Réservé à un compte administrateur.', '관리자 계정만 할 수 있어요.');
    $avant = push_actif();
    parametre_ecrire('notif_actif', !empty($_POST['actif']) ? '1' : '0');
    foreach (array_keys(PUSH_EVENEMENTS) as $ev) parametre_ecrire('notif_' . $ev, !empty($_POST['ev_' . $ev]) ? '1' : '0');
    $h = (int)texte('heure', 2);
    if ($h >= 7 && $h <= 22) parametre_ecrire('notif_heure_rappels', (string)$h);
    $annulees = push_annuler_attente();
    if ($avant !== push_actif()) evenement('notifications', (push_actif() ? 'Notifications allumées' : 'Notifications éteintes') . ($annulees ? ' (' . $annulees . ' en attente annulée(s))' : ''));
    return '';
}
