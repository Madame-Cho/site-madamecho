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
 *   retire ses contacts.
 */

const REPERTOIRE_LIBELLE = 'Clients Madame Cho';   // libellé (groupe) des Contacts Google, repris tel quel par le téléphone
const REPERTOIRE_MARQUEUR = 'MC ';                // devant le nom : l'appel affiche « MC Sophie Martin » (choix d'Olivier, 29/11/2026)
const REPERTOIRE_MAX = 2000;                       // contacts donnés au script, au plus

function repertoire_actif(): bool { return reponses_actif() && parametre('repertoire_actif') === '1'; }

/** Le numéro au format international (+33…), que le téléphone reconnaît à l'appel quelle que soit l'écriture ; '' si illisible. */
function repertoire_numero(string $t): string {
    $t = trim($t);
    $c = (string)preg_replace('/\D+/', '', $t);
    if ($c === '') return '';
    $international = str_starts_with($t, '+') || str_starts_with($c, '00');
    if (str_starts_with($c, '00')) $c = substr($c, 2);
    if ($international) {
        if (str_starts_with($c, '330') && strlen($c) === 12) $c = '33' . substr($c, 3);   // +33 (0)6…
        return strlen($c) >= 8 && strlen($c) <= 15 ? '+' . $c : '';
    }
    if (strlen($c) === 10 && $c[0] === '0') return '+33' . substr($c, 1);   // 06 61 31 17 79
    if (str_starts_with($c, '33') && strlen($c) === 11) return '+' . $c;   // 33 6 61… sans le +
    return '';   // ni français, ni international : on ne devine pas
}

/**
 * [prénom, nom] tels qu'écrits dans le répertoire, « MC » devant (choix d'Olivier du 29/11/2026) : l'appel affiche « MC Sophie Martin »
 * et tous les clients se suivent sous la lettre M. Professionnel : la société, puis la personne entre parenthèses.
 */
function repertoire_nom(array $c): array {
    $prenom = trim((string)$c['prenom']); $nom = trim((string)$c['nom']); $societe = trim((string)$c['societe']);
    if ($c['type'] === 'professionnel' && $societe !== '') {
        $qui = trim($prenom . ' ' . $nom) ?: trim((string)$c['contact']);
        return [REPERTOIRE_MARQUEUR . $societe . ($qui !== '' ? ' (' . $qui . ')' : ''), ''];
    }
    if ($prenom === '' && $nom === '') return [REPERTOIRE_MARQUEUR . ($societe !== '' ? $societe : (string)$c['numero']), ''];
    if ($prenom === '') return [REPERTOIRE_MARQUEUR . $nom, ''];
    return [REPERTOIRE_MARQUEUR . $prenom, $nom];
}

/** La liste donnée au script : [{cle, prenom, nom, tel}], clients non effacés avec un téléphone lisible, un contact par client. */
function repertoire_liste(): array {
    if (!repertoire_actif()) return [];
    $r = [];
    foreach (lignes("SELECT id, numero, type, prenom, nom, societe, contact, telephone FROM clients
                     WHERE statut <> 'efface' AND telephone <> '' ORDER BY id") as $c) {
        $tel = repertoire_numero((string)$c['telephone']);
        if ($tel === '') continue;
        [$p, $n] = repertoire_nom($c);
        $r[] = ['cle' => (string)$c['numero'], 'prenom' => $p, 'nom' => $n, 'tel' => $tel];
        if (count($r) >= REPERTOIRE_MAX) break;
    }
    return $r;
}

/**
 * Appelée par le script Google de contact@, en POST, avec la clé des réponses (même garde que les photos) :
 * - etape=liste : {actif, libelle, contacts: [...]} ;
 * - etape=bilan&bilan={crees, modifies, retires, total} : ce que le script a fait, affiché dans Paramètres.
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
        parametre_ecrire('repertoire_dernier', maintenant());
        echo json_encode(['ok' => true, 'actif' => repertoire_actif(), 'libelle' => REPERTOIRE_LIBELLE, 'contacts' => repertoire_liste()], JSON_UNESCAPED_UNICODE);
        exit;
    }
    if ($etape !== 'bilan') { http_response_code(400); echo json_encode(['erreur' => 'étape inconnue']); exit; }
    $b = json_decode(is_string($_POST['bilan'] ?? null) ? substr($_POST['bilan'], 0, 2000) : '', true);
    if (!is_array($b)) { http_response_code(400); echo json_encode(['erreur' => 'bilan illisible']); exit; }
    $propre = [];
    foreach (['crees', 'modifies', 'retires', 'total'] as $k) $propre[$k] = max(0, min(100000, (int)($b[$k] ?? 0)));
    parametre_ecrire('repertoire_bilan', json_encode($propre));
    parametre_ecrire('repertoire_dernier', maintenant());
    echo json_encode(['ok' => true]);
    exit;
}

/** Pour Paramètres : clients qui partent au répertoire, clients avec un téléphone illisible, dernier passage et bilan du script. */
function repertoire_resume(): array {
    $avec = 0; $illisibles = 0;
    foreach (lignes("SELECT telephone FROM clients WHERE statut <> 'efface' AND telephone <> ''") as $c) {
        if (repertoire_numero((string)$c['telephone']) !== '') $avec++; else $illisibles++;
    }
    $b = json_decode((string)parametre('repertoire_bilan', ''), true);
    return ['avec' => $avec, 'illisibles' => $illisibles, 'dernier' => parametre('repertoire_dernier'), 'bilan' => is_array($b) ? $b : null];
}
