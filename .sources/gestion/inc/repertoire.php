<?php
declare(strict_types=1);
namespace MadameCho\Gestion;
/*
 * Les clients dans le répertoire du téléphone de Youngmi (demande d'Olivier du 29/11/2026) : quand un client appelle, son nom
 * s'affiche ; elle peut le chercher dans son répertoire ; tous les clients Madame Cho sont réunis sous un même libellé.
 * - Chemin : la gestion donne la liste au script Google « Réponses des clients » de contact@ (même clé, Paramètres › Réponses des
 *   clients) ; le script l'écrit chaque heure dans les Contacts Google de contact@, libellé « Clients Madame Cho ». Le téléphone
 *   les affiche si le compte contact@ y synchronise ses contacts. Aucune application à installer.
 * - Sens unique : la gestion fait foi. Le script ne touche que les contacts qu'il a créés (repérés par le numéro CL-…), jamais
 *   les autres contacts de contact@. Un client effacé, ou sans téléphone, disparaît du répertoire au passage suivant.
 * - Le moins possible (R-38) : nom (ou société) et téléphone. Ni email, ni adresse, ni commande, ni note.
 * - Éteint par défaut : Paramètres › Réponses des clients › Répertoire du téléphone. Éteint, la liste donnée est vide et le script
 *   retire ses contacts. Arrêter la clé du script ne les retire PAS (le script ne peut plus rien lire) : arrêter d'abord le répertoire.
 * - Un client qui s'y oppose : sur sa fiche, « Fiche et droits du client » › « Répertoire du téléphone » › « Ne pas le mettre ».
 * - Corrections de l'audit n° 13 du ChatGPT d'Olivier (29/11/2026) : C13-01 à C13-11, voir specs/009-repertoire-telephone/.
 */

const REPERTOIRE_LIBELLE = 'Clients Madame Cho';   // libellé (groupe) des Contacts Google, repris tel quel par le téléphone
const REPERTOIRE_MARQUEUR = 'MC ';                // devant le nom : l'appel affiche « MC Sophie Martin » (choix d'Olivier, 29/11/2026)
const REPERTOIRE_SILENCE_H = 3;                   // sans passage réussi depuis 3 h alors que le répertoire est allumé : alerte dans Paramètres

function repertoire_actif(): bool { return reponses_actif() && parametre('repertoire_actif') === '1'; }

/** Les clients qui ne veulent pas être dans le répertoire (opposition, audit n° 13 C13-06) : liste de leurs identifiants. */
function repertoire_exclus(): array {
    $l = json_decode((string)parametre('repertoire_exclus', '[]'), true);
    return is_array($l) ? array_values(array_unique(array_map('intval', $l))) : [];
}
function repertoire_exclu(int $clientId): bool { return in_array($clientId, repertoire_exclus(), true); }
function repertoire_exclure(int $clientId, bool $exclure): void {
    $l = array_values(array_diff(repertoire_exclus(), [$clientId]));
    if ($exclure) $l[] = $clientId;
    parametre_ecrire('repertoire_exclus', json_encode($l));
    evenement('modification', $exclure ? 'Client retiré du répertoire du téléphone (à sa demande)' : 'Client remis dans le répertoire du téléphone', ['client' => $clientId]);
}

/**
 * Le numéro au format international (+33…), que le téléphone reconnaît à l'appel quelle que soit l'écriture ; '' si illisible.
 * Prudent (audit n° 13, C13-09) : une lettre (« poste 12 », « ext. ») ou une écriture ambiguë rend le numéro illisible, à corriger.
 */
function repertoire_numero(string $t): string {
    $t = trim($t);
    if ($t === '' || preg_match('/^\+?[\d\s.\-\/()]+$/', $t) !== 1) return '';
    $c = (string)preg_replace('/\D+/', '', $t);
    $international = str_starts_with($t, '+') || str_starts_with($c, '00');
    if (str_starts_with($c, '00')) $c = substr($c, 2);
    if ($international) {
        if (str_starts_with($c, '330') && strlen($c) === 12) $c = '33' . substr($c, 3);   // +33 (0)6…
        if (str_starts_with($c, '33') && strlen($c) !== 11) return '';                    // un numéro français a 9 chiffres après +33
        return strlen($c) >= 8 && strlen($c) <= 15 ? '+' . $c : '';
    }
    if (strlen($c) === 10 && $c[0] === '0') return '+33' . substr($c, 1);   // 06 61 31 17 79
    if (str_starts_with($c, '33') && strlen($c) === 11) return '+' . $c;   // 33 6 61… sans le +
    return '';   // ni français, ni international : on ne devine pas
}
/** « mobile » pour un portable français ou coréen, « main » (numéro principal) sinon : un fixe n'est pas étiqueté portable. */
function repertoire_type(string $tel): string { return preg_match('/^\+33[67]|^\+8210/', $tel) ? 'mobile' : 'main'; }

/**
 * Le nom écrit dans le répertoire, en un seul champ, « MC » devant (choix d'Olivier du 29/11/2026) : « MC Sophie Martin ».
 * Un seul champ (audit n° 13, C13-09) : que le téléphone trie par prénom ou par nom, tous les clients restent sous la lettre M.
 * Professionnel : la société, puis la personne entre parenthèses.
 */
function repertoire_nom(array $c): string {
    $prenom = trim((string)$c['prenom']); $nom = trim((string)$c['nom']); $societe = trim((string)$c['societe']);
    $qui = trim($prenom . ' ' . $nom);
    if ($c['type'] === 'professionnel' && $societe !== '') {
        $qui = $qui !== '' ? $qui : trim((string)$c['contact']);
        return REPERTOIRE_MARQUEUR . $societe . ($qui !== '' ? ' (' . $qui . ')' : '');
    }
    return REPERTOIRE_MARQUEUR . ($qui !== '' ? $qui : ($societe !== '' ? $societe : (string)$c['numero']));
}

/** La liste donnée au script : [{cle, nom, tel, type}], clients non effacés, pas opposés, avec un téléphone lisible. Jamais tronquée. */
function repertoire_liste(): array {
    if (!repertoire_actif()) return [];
    $exclus = array_flip(repertoire_exclus());
    $r = [];
    foreach (lignes("SELECT id, numero, type, prenom, nom, societe, contact, telephone FROM clients
                     WHERE statut <> 'efface' AND telephone <> '' ORDER BY id") as $c) {
        if (isset($exclus[(int)$c['id']])) continue;
        $tel = repertoire_numero((string)$c['telephone']);
        if ($tel === '') continue;
        $r[] = ['cle' => (string)$c['numero'], 'nom' => repertoire_nom($c), 'tel' => $tel, 'type' => repertoire_type($tel)];
    }
    return $r;
}

/**
 * Appelée par le script Google de contact@, en POST, avec la clé des réponses (même garde que les photos) :
 * - etape=liste : {actif, purge, libelle, total, contacts: [...]} ; « purge » n'est vrai que si le répertoire est arrêté exprès :
 *   c'est le seul cas où le script peut retirer tous ses contacts d'un coup ;
 * - etape=bilan&bilan={crees, modifies, retires, total, erreurs, refus} : ce que le script a fait, affiché dans Paramètres.
 */
function page_repertoire(): void {
    header('Cache-Control: no-store, private');
    header('X-Robots-Tag: noindex, nofollow');
    $empreinte = (string)parametre('reponses_empreinte', '');
    $cle = is_string($_POST['cle'] ?? null) ? $_POST['cle'] : '';
    $bloque = (int)val("SELECT COUNT(*) FROM connexions WHERE ok = 0 AND email = 'reponses' AND ip = ? AND le > ?", [ip_empreinte(), date('Y-m-d H:i:s', time() - 900)]) >= GESTION_ECHECS_MAX;
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || $empreinte === '' || $bloque) { http_response_code(404); exit; }
    if (!hash_equals($empreinte, hash('sha256', $cle))) { connexion_noter('reponses', false, 'repertoire'); http_response_code(403); exit; }
    header('Content-Type: application/json; charset=utf-8');
    $etape = is_string($_POST['etape'] ?? null) ? $_POST['etape'] : '';
    if ($etape === 'liste') {
        parametre_ecrire('repertoire_lu', maintenant());
        $actif = repertoire_actif();
        $liste = repertoire_liste();
        echo json_encode(['ok' => true, 'actif' => $actif, 'purge' => !$actif, 'libelle' => REPERTOIRE_LIBELLE, 'total' => count($liste), 'contacts' => $liste], JSON_UNESCAPED_UNICODE);
        exit;
    }
    if ($etape !== 'bilan') { http_response_code(400); echo json_encode(['erreur' => 'étape inconnue']); exit; }
    $b = json_decode(is_string($_POST['bilan'] ?? null) ? substr($_POST['bilan'], 0, 2000) : '', true);
    if (!is_array($b)) { http_response_code(400); echo json_encode(['erreur' => 'bilan illisible']); exit; }
    $propre = [];
    foreach (['crees', 'modifies', 'retires', 'total', 'erreurs'] as $k) $propre[$k] = max(0, min(100000, (int)($b[$k] ?? 0)));
    $propre['refus'] = is_string($b['refus'] ?? null) ? mb_substr(preg_replace('/[^\p{L}\p{N} ,.:;()«»\'’-]/u', '', $b['refus']) ?? '', 0, 200) : '';
    parametre_ecrire('repertoire_bilan', json_encode($propre, JSON_UNESCAPED_UNICODE));
    parametre_ecrire('repertoire_bilan_le', maintenant());
    if ($propre['erreurs'] === 0 && $propre['refus'] === '') parametre_ecrire('repertoire_dernier', maintenant());   // dernier passage RÉUSSI
    echo json_encode(['ok' => true]);
    exit;
}

/** Pour Paramètres : clients qui partent, illisibles, opposés, dernière lecture, dernier passage réussi, dernier bilan, alerte. */
function repertoire_resume(): array {
    $avec = 0; $illisibles = [];
    $exclus = array_flip(repertoire_exclus());
    foreach (lignes("SELECT id, numero, telephone FROM clients WHERE statut <> 'efface' AND telephone <> '' ORDER BY id") as $c) {
        if (isset($exclus[(int)$c['id']])) continue;
        if (repertoire_numero((string)$c['telephone']) !== '') $avec++; else $illisibles[] = ['id' => (int)$c['id'], 'numero' => (string)$c['numero']];
    }
    $b = json_decode((string)parametre('repertoire_bilan', ''), true);
    $dernier = parametre('repertoire_dernier');
    $silence = repertoire_actif() && (!$dernier || strtotime((string)$dernier) < time() - REPERTOIRE_SILENCE_H * 3600)
               && (string)parametre('repertoire_actif_le', '') < date('Y-m-d H:i:s', time() - REPERTOIRE_SILENCE_H * 3600);
    return ['avec' => $avec, 'illisibles' => $illisibles, 'exclus' => count($exclus), 'lu' => parametre('repertoire_lu'), 'dernier' => $dernier,
            'bilan' => is_array($b) ? $b : null, 'bilan_le' => parametre('repertoire_bilan_le'), 'silence' => $silence];
}
