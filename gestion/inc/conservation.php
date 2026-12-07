<?php
/*
 * Madame Cho : tâche de nuit de l'espace de gestion, lancée par ma-demande/menage.php (tâche planifiée OVH, chaque nuit vers 4 h).
 * Applique les durées de conservation de la politique de confidentialité ; ne crée jamais la base si l'espace n'est pas encore ouvert.
 * Paiement en ligne (spécifications 006 et 012) : la même tâche, lancée toutes les heures, relit les pages de paiement ouvertes chez Stripe (tache_horaire) ;
 * la partie de nuit ne tourne qu'une fois par jour, à partir de 3 h.
 */
declare(strict_types=1);
namespace MadameCho\Gestion;

require_once __DIR__ . '/base.php';
require_once __DIR__ . '/modele.php';
require_once __DIR__ . '/reponses.php';
require_once __DIR__ . '/photos.php';     // photos_purger() : photos des fiches disparues ou dont l'adresse a changé   // reponses_purger() : sans lui, la tâche de nuit s'arrêtait en chemin (trouvé le 08/11/2026)
require_once __DIR__ . '/email.php';        // le mail interne du lundi (écran Obligations)
require_once __DIR__ . '/obligations.php';  // démarches des échéances, conservation 10 ans, mail du lundi (spécification 004)
require_once __DIR__ . '/qonto.php';        // le rapprochement automatique avec Qonto (13/11/2026) : une lecture fraîche chaque nuit
require_once __DIR__ . '/rapprochement.php';
require_once __DIR__ . '/paiement.php';     // les pages de paiement ouvertes relues, les retenues échues (spécifications 006 et 012)
require_once __DIR__ . '/push.php';         // notifications : rappels de 18 h, envois à retenter (spécification 008)
require_once __DIR__ . '/personnel.php';    // assistant personnel : effacement après 12 mois, et d'un client effacé (spécification 010)

/** Chaque appel de la tâche planifiée : le paiement en ligne ; puis la nuit, une seule fois par jour (même si la tâche tourne toutes les heures). */
function tache_horaire(): array {
    if (!gestion_base_existante()) return [];
    $cr = [];
    try { $cr['paiement'] = paiement_tache(); }
    catch (\Throwable $e) { error_log('madamecho gestion : paiement en ligne : ' . $e->getMessage()); $cr['paiement'] = ['erreur' => $e->getMessage()]; }
    try { $cr['notifications'] = push_tache(); }
    catch (\Throwable $e) { error_log('madamecho gestion : notifications : ' . $e->getMessage()); $cr['notifications'] = ['erreur' => $e->getMessage()]; }
    if ((int)date('G') >= 3 && parametre('nuit_tentee') !== aujourdhui()) {
        parametre_ecrire('nuit_tentee', aujourdhui());   // avant : une nuit qui s'arrête en chemin ne repart pas l'heure suivante
        $cr += tache_de_nuit();
    }
    return $cr;
}

function tache_de_nuit(): array {
    if (!gestion_base_existante()) return [];
    $cr = conservation_executer('tâche de nuit');
    // Accusés de réception (09/11/2026) : l'empreinte d'une adresse ne sert que 24 heures (politique de confidentialité)
    q("DELETE FROM parametres WHERE cle LIKE 'accuse:%' AND CAST(valeur AS INTEGER) < ?", [time() - 86400]);
    // Messages de l'assistant personnel : 12 mois (spécification 010) ; une erreur ici n'arrête pas la suite
    try { $cr['assistant_personnel'] = personnel_purger(); }
    catch (\Throwable $e) { error_log('madamecho gestion : assistant personnel : ' . $e->getMessage()); }
    noms_majuscules_reprise();   // une seule fois : majuscules oubliées dans les noms déjà enregistrés (demande d'Olivier du 08/11/2026)
    // Écran Obligations : une erreur ici ne doit pas arrêter la tâche de nuit (leçon du 08/11/2026)
    try { $cr['obligations'] = obligations_nuit(); }
    catch (\Throwable $e) { error_log('madamecho gestion : obligations : ' . $e->getMessage()); $cr['obligations'] = ['erreur' => $e->getMessage()]; }
    // Rapprochement Qonto : une erreur de Qonto n'arrête pas la tâche de nuit ; Aujourd'hui prévient après 3 jours sans lecture
    try { $cr['rapprochement'] = rapprochement_nuit(); }
    catch (\Throwable $e) { error_log('madamecho gestion : rapprochement : ' . $e->getMessage()); $cr['rapprochement'] = ['erreur' => $e->getMessage()]; }
    parametre_ecrire('derniere_nuit', maintenant());
    return $cr;
}
