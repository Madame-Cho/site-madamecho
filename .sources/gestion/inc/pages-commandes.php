<?php
/*
 * Madame Cho : espace de gestion. Aujourd'hui (tableau de bord), commandes, une commande, nouvelle commande,
 * agenda (.ics) et fiche de production.
 */
declare(strict_types=1);
namespace MadameCho\Gestion;

/* ---------- Aujourd'hui ---------- */
function page_accueil(): void {
    $t = tableau_de_bord();
    $auj = aujourdhui();
    $moisNom = MOIS[(int)date('n')];
    $tx = taxe();   // montants HT ou TTC, comme dans Statistiques (demande d'Olivier, 07/11/2026)
    $kpi = '<div class="tuiles">'
         . tuile('À répondre', (string)count($t['a_repondre']), count(array_filter($t['a_repondre'], fn($k) => commande_en_retard($k))) ? count(array_filter($t['a_repondre'], fn($k) => commande_en_retard($k))) . ' en retard' : 'réponse promise sous 24 h', '#demandes')
         . tuile('Retraits à venir', (string)count($t['retraits']), $t['rappels'] ? count($t['rappels']) . ' rappel' . (count($t['rappels']) > 1 ? 's' : '') . ' à envoyer' : '7 prochains jours', $t['rappels'] ? '#rappels' : '#retraits')
         . tuile('Remises en ' . $moisNom, (string)$t['mois']['n'], euros($t['mois']['ca'][$tx]) . ' ' . TAXES[$tx], u('statistiques'))
         . tuile('Panier moyen, particuliers', $t['mois']['n_part'] ? euros($t['mois']['panier'][$tx]) : '—', $moisNom . ' · ' . TAXES[$tx], u('statistiques'))
         . '</div>';
    $c = titre_page('Aujourd\'hui', h(ucfirst(date_fr($auj, 'jour'))), lien_bouton(u('production'), icone('imprimer') . 'Fiche de production', 'discret'));
    if (function_exists(__NAMESPACE__ . '\\bloc_personnel_accueil')) $c .= bloc_personnel_accueil();   // l'assistant personnel, tout en haut (spécification 010)
    $c .= bloc_depuis_visite();   // « Depuis votre dernière visite » (FR-041)
    // Hygiène (spécification 004, lot 2) : les relevés de froid du jour, en un toucher
    if (function_exists(__NAMESPACE__ . '\\hygiene_resume_jour') && obligations_acces() && ($hy = hygiene_resume_jour()) && ($hy['sans_production'] || $hy['attendus'] > 0)) {
        $txt = $hy['sans_production'] ? 'Pas de production aujourd\'hui' : ($hy['notes'] >= $hy['attendus'] ? 'Relevés de froid du jour : faits' : 'Relevés de froid du jour : ' . $hy['notes'] . ' sur ' . $hy['attendus']);
        $c .= '<p class="rappel-hygiene' . ($hy['hors'] ? ' hors' : ($hy['notes'] >= $hy['attendus'] || $hy['sans_production'] ? ' fait' : '')) . '"><a href="' . h(u('hygiene')) . '">' . icone('hygiene') . '<span>' . h($txt) . '</span>'
            . ($hy['hors'] ? '<span class="etiq etiq-alerte">' . h($hy['hors'] . ' hors plage') . '</span>' : '') . '</a></p>';
    }
    // Sur téléphone, « Les 7 derniers jours » passe sous les listes à faire (ordre donné par la feuille de style, 14/11/2026)
    $c .= '<div class="accueil-corps">' . $kpi;
    // L'activité des 7 derniers jours : visites du site (Matomo) et commandes, chaque chiffre mène au détail (demande d'Olivier, 07/11/2026)
    $act = activite_commandes();
    $vis = matomo_activite();
    $visites = $vis === null ? tuile('Visites du site', '—', 'Matomo à relier', est_admin() ? u('reglages') . '#matomo' : '')
             : (isset($vis['erreur']) ? tuile('Visites du site', '—', 'Matomo ne répond pas', u('statistiques', ['vue' => 'site']))
                                      : tuile('Visites du site', (string)$vis['j7'], $vis['auj'] . ' aujourd\'hui', u('statistiques', ['vue' => 'site'])));
    $c .= bloc('Les 7 derniers jours', '<div class="tuiles petites">' . $visites
        . tuile('Demandes reçues', (string)$act['recues']['j7'], $act['recues']['auj'] . ' aujourd\'hui', u('commandes', ['j7' => 'recues']))
        . tuile('Confirmées', (string)$act['confirmees']['j7'], $act['confirmees']['auj'] . ' aujourd\'hui', u('commandes', ['j7' => 'confirmees']))
        . tuile('Remises', (string)$act['remises']['j7'], $act['remises']['auj'] . ' aujourd\'hui', u('commandes', ['j7' => 'remises'])) . '</div>', 'activite');
    if ($t['depasses']) $c .= bloc('Retraits passés à clôturer', '<p class="aide">Date passée : marquez-les remises ou annulées.</p>' . liste_commandes($t['depasses'], ''), 'alerte');
    if ($t['problemes']) $c .= bloc(icone('alerte') . ' Problèmes ouverts', liste_commandes($t['problemes'], ''), 'alerte');
    // Les réponses des clients pas encore lues (script de contact@) ; une alerte aux admins si le script ne passe plus
    $nl = reponses_non_lues();
    if ($nl) {
        $l = '';
        foreach ($nl as $e) $l .= '<a class="carte-cmd" href="' . h(u('commande', ['id' => $e['commande_id']])) . '#echanges"><span class="l1"><b translate="no">' . h($e['auteur']) . '</b><span class="chip chip-nouveau">Nouvelle réponse</span></span>'
            . '<span class="l2">' . h($e['reference']) . ' · ' . h(date_fr($e['le'], 'relative')) . '</span></a>';
        $c .= bloc(icone('email') . ' Nouvelles réponses des clients', '<div class="liste">' . $l . '</div>', '', 'reponses');
    }
    if (est_admin() && reponses_silence()) $c .= bloc(icone('alerte') . ' Réponses des clients', '<p class="erreur">Le script de contact@ n\'a rien transmis depuis plus de 24 h : les réponses des clients restent dans Gmail. Voir <a href="' . h(u('reglages')) . '#reponses">Paramètres</a>.</p>', 'alerte');
    $c .= push_alerte_accueil();   // notifications allumées sans appareil qui marche (audit n° 12, C12-07)
    // Rappels de retrait (FR-040, demande d'Olivier du 08/11/2026) : au toucher de Youngmi d'abord, automatique plus tard sur décision d'Olivier
    if ($t['rappels']) {
        $l = '';
        foreach ($t['rappels'] as $k) $l .= '<a class="carte-cmd" href="' . h(u('commande', ['id' => $k['id']])) . '#mail-rappel"><span class="l1"><b translate="no">' . h(commande_client_nom($k)) . '</b>'
            . (!empty($k['rappel_modifie']) ? '<span class="chip chip-nouveau">Retrait modifié depuis le rappel</span>' : '')
            . '<span class="chip">' . h(email_valide((string)$k['client_email']) ? 'Mail' : 'SMS ou WhatsApp') . '</span></span>'
            . '<span class="l2">' . h($k['reference']) . ' · ' . h(retrait_texte($k, true)) . '</span></a>';
        $c .= bloc(icone('email') . ' Rappels à envoyer', '<p class="aide">Retraits de demain (et ceux d\'aujourd\'hui sans rappel) : touchez une commande, vérifiez l\'aperçu, puis « Envoyer ». Rien ne part tout seul.</p><div class="liste">' . $l . '</div>', '', 'rappels');
    }
    // Les paiements que la gestion n'a pas su retrouver tout seuls dans Qonto, seulement s'il y en a (demande d'Olivier du 13/11/2026)
    $c .= bloc_rapprochement_accueil();
    $c .= bloc('Demandes à répondre', liste_commandes($t['a_repondre'], 'Aucune demande en attente.'), '', 'demandes');
    // Retraits groupés par jour
    $jours = [];
    foreach ($t['retraits'] as $k) $jours[$k['retrait_date']][] = $k;
    $r = '';
    foreach ($jours as $d => $ks) {
        $l = $d === $auj ? 'Aujourd\'hui' : ($d === date('Y-m-d', strtotime('+1 day')) ? 'Demain' : ucfirst(date_fr($d, 'jour')));
        $r .= '<h3 class="jour">' . h($l) . ' <span class="compte">' . count($ks) . '</span></h3>' . liste_commandes($ks, '');
    }
    $c .= bloc('Retraits des 7 prochains jours', $r !== '' ? $r : '<p class="vide">Aucun retrait confirmé cette semaine.</p>', '', 'retraits');
    if ($t['propositions']) $c .= bloc('Propositions sans réponse', liste_commandes($t['propositions'], ''));
    if ($t['acomptes']) $c .= bloc('Acomptes attendus', liste_commandes($t['acomptes'], ''));
    // Restaurants : les mois passés à facturer dans Qonto
    $af = releves_a_facturer();
    if ($af) {
        $l = '';
        foreach ($af as $r) $l .= '<a class="carte-cmd" href="' . h(u('releve', ['id' => $r['client_id'], 'mois' => $r['mois']])) . '"><span class="l1"><b translate="no">' . h(client_nom($r)) . '</b>'
            . '<span class="statut s-demande">À facturer</span></span><span class="l2">' . h(ucfirst(mois_texte($r['mois']))) . ' · ' . h($r['n'] . ' livraison(s)') . '</span></a>';
        $c .= bloc('Relevés à facturer', '<p class="aide">Faites la facture dans Qonto à partir du relevé, puis notez son numéro.</p><div class="liste">' . $l . '</div>');
    }
    $c .= '</div>';
    mise_en_page('Aujourd\'hui', $c, 'accueil');
}

/* ---------- Commandes ---------- */
function page_commandes(): void {
    $vues = ['en_cours' => 'En cours', 'a_venir' => 'À venir', 'terminees' => 'Terminées', 'problemes' => 'Problèmes', 'toutes' => 'Toutes'];
    $f = commandes_filtres($_GET);   // venus d'un lien des Statistiques
    $vue = choix('vue', $vues, $f ? 'toutes' : 'en_cours');
    $r = une_ligne(texte('r', 80, $_GET));
    $ks = commandes_lister($vue, $r, $f['statut'] ?? null, 300, $f);
    $comptes = ['en_cours' => (int)val("SELECT COUNT(*) FROM commandes WHERE statut IN ('demande','proposition','confirmee')"),
                'problemes' => (int)val("SELECT COUNT(*) FROM commandes WHERE probleme = 1")];
    $tabs = '';
    foreach ($vues as $k => $l) {
        $n = isset($comptes[$k]) && $comptes[$k] ? ' <span class="compte">' . $comptes[$k] . '</span>' : '';
        $tabs .= '<a href="' . h(u('commandes', ['vue' => $k] + $f + ($r !== '' ? ['r' => $r] : []))) . '"' . ($k === $vue ? ' aria-current="page"' : '') . '>' . h($l) . $n . '</a>';
    }
    $c = titre_page('Commandes', '', lien_bouton(u('commande-edition'), icone('ajouter') . 'Nouvelle', 'principal'));
    $caches = '';
    foreach ($f as $k => $v) $caches .= '<input type="hidden" name="' . h($k) . '" value="' . h($v) . '">';
    $c .= '<form class="recherche" method="get" action="">' . '<input type="hidden" name="p" value="commandes"><input type="hidden" name="vue" value="' . h($vue) . '">' . $caches
        . '<label class="champ-recherche">' . icone('chercher') . '<span class="sr">Chercher</span><input type="search" name="r" value="' . h($r) . '" placeholder="Nom, référence, facture…"></label></form>';
    $c .= '<nav class="sous-onglets" aria-label="Filtrer les commandes">' . $tabs . '</nav>';
    if ($f) {
        $chips = '';
        if (isset($f['statut'])) $chips .= chip_statut($f['statut'], false);
        if (isset($f['groupe'])) $chips .= '<span class="chip">' . h($f['groupe'] === 'pros' ? 'Professionnels' : 'Particuliers') . '</span>';
        if (isset($f['canal'])) $chips .= '<span class="chip">' . h(CANAUX[$f['canal']]) . '</span>';
        if (isset($f['connu'])) $chips .= '<span class="chip">' . h('Vous a connue par : ' . CONNU_PAR[$f['connu']]) . '</span>';
        if (isset($f['mois'])) $chips .= '<span class="chip">' . h('Remises en ' . MOIS[(int)substr($f['mois'], 5, 2)] . ' ' . substr($f['mois'], 0, 4)) . '</span>';
        if (isset($f['j7'])) $chips .= '<span class="chip">' . h(['recues' => 'Reçues', 'confirmees' => 'Confirmées', 'remises' => 'Remises'][$f['j7']] . ' ces 7 derniers jours') . '</span>';
        $c .= '<p class="filtre-actif"><span>Filtre</span>' . $chips . '<a href="' . h(u('commandes', ['vue' => $vue] + ($r !== '' ? ['r' => $r] : []))) . '">Retirer le filtre</a></p>';
    }
    $vide = $r !== '' ? 'Aucune commande ne correspond à « ' . $r . ' ».' : ($f ? 'Aucune commande avec ce filtre.' : match ($vue) {
        'en_cours' => 'Aucune commande en cours.', 'a_venir' => 'Aucun retrait confirmé à venir.', 'problemes' => 'Aucun problème ouvert.', default => 'Aucune commande.' });
    $c .= liste_commandes($ks, $vide);
    mise_en_page('Commandes', $c, 'commandes');
}

function commande_depuis_requete(): ?array {
    if (!empty($_GET['ref']) && is_string($_GET['ref'])) return commande_par_reference(strtoupper(trim($_GET['ref'])));
    $id = entier('id', 1);
    return $id ? commande($id) : null;
}

function page_commande(): void {
    $k = commande_depuis_requete();
    if (!$k) {
        $ref = is_string($_GET['ref'] ?? null) ? $_GET['ref'] : '';
        mise_en_page('Introuvable', titre_page('Commande introuvable', '', '', u('commandes'))
            . '<p>' . ($ref !== '' ? 'La référence « ' . h($ref) . ' » n\'est pas dans la gestion. ' . (parametre('demandes_site') === '1' ? 'Si elle vient d\'un email du site, l\'enregistrement a pu échouer : créez la commande à partir de l\'email.' : 'Les demandes du site ne s\'enregistrent pas encore toutes seules : créez la commande à partir de l\'email.') : 'Cette commande n\'existe pas.') . '</p>'
            . '<p>' . lien_bouton(u('commande-edition', $ref !== '' ? ['ref' => $ref] : []), 'Créer la commande', 'principal') . '</p>', 'commandes');
    }
    $id = (int)$k['id'];
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        csrf_verifier();
        $a = texte('_action', 40);
        // Un mail ou une note au client ne part jamais en coréen (FR-035) : la page bloque déjà, le serveur aussi
        foreach (['accueil', 'mot', 'texte_mail', 'texte'] as $champ) {
            if (preg_match('/[\x{3131}-\x{318E}\x{AC00}-\x{D7A3}]/u', (string)($_POST[$champ] ?? ''))) {
                flash('erreur', 'Le texte contient du coréen. Les mails et les notes sont en français : touchez « Corriger mon français » pour le traduire.');
                rediriger('commande', ['id' => $id]);
            }
        }
        switch ($a) {
            case 'proposition':
                $prix = centimes(texte('prix_final', 12));
                $acompte = avec_acompte($k) ? centimes(texte('acompte', 12)) : null;   // plus d'acompte sur une nouvelle commande (27/11, audit n° 10, C10-07)
                commande_statut($id, 'proposition', $prix !== null ? ['prix_final' => $prix] : []);
                if ($acompte) commande_paiement($id, 'acompte_demande', '', $acompte, (string)$k['facture']);
                flash('ok', 'Proposition notée. Quand le client accepte par écrit, confirmez la commande.');
                break;
            case 'confirmer':
                $d = date_valide(texte('retrait_date', 10));
                $h = heure_valide(texte('retrait_heure', 5));
                $pl = isset($_POST['retrait_moment']) ? choix('retrait_moment', ['' => ''] + MOMENTS_TOUS, (string)$k['retrait_moment']) : (string)$k['retrait_moment'];
                $pl = plage_alignee($pl, $h);   // une heure précise choisit sa plage (audit n° 10, C10-02)
                $prix = centimes(texte('prix_final', 12));
                $kc = ['retrait_date' => $d, 'retrait_heure' => $h, 'retrait_moment' => $pl] + $k;
                $garder = ['id' => $id, 'c_date' => (string)$d, 'c_plage' => $pl, 'c_heure' => $h, 'c_prix' => texte('prix_final', 12)];
                // Un retrait se confirme avec son jour et sa plage, ou une heure convenue (C10-02) ; une livraison de la gamme pro n'en a pas besoin
                if (($k['mode'] ?? 'retrait') === 'retrait' && (!$d || plage_de_commande($kc) === null)) {
                    flash('erreur', 'Pas encore confirmée : choisissez le jour et la plage horaire du retrait.');
                    rediriger('commande', $garder, 'etape');
                }
                // Plage complète ou fermée, dimanche, indispo : Youngmi choisit avant que rien ne soit écrit (C10-01, C10-11)
                $alerte = retrait_alerte($kc);
                if ($alerte !== '' && empty($_POST['quand_meme'])) {
                    flash('erreur', 'Pas encore confirmée. ' . $alerte . ' Changez la plage, ou cochez « Confirmer quand même » si c\'est convenu avec le client.');
                    rediriger('commande', $garder, 'etape');
                }
                commande_statut($id, 'confirmee', ['retrait_date' => $d, 'retrait_heure' => $h, 'retrait_moment' => $pl] + ($prix !== null ? ['prix_final' => $prix] : []));
                if (!empty($_POST['acompte_recu']) && (int)$k['acompte'] && in_array($k['paiement'], ['aucun', 'acompte_demande'], true)) commande_paiement($id, 'acompte_recu', choix('moyen', MOYENS_SAISIE, ''), (int)$k['acompte'] ?: null, (string)$k['facture']);
                if ($alerte !== '') {
                    evenement('agenda', 'Retrait confirmé en exception convenue avec le client : ' . $alerte, ['commande' => $id, 'client' => (int)$k['client_id']]);
                    flash('ok', 'Commande confirmée, en exception convenue avec le client : envoyez-lui la confirmation et ajoutez le retrait à votre agenda.');
                } else flash('ok', 'Commande confirmée : envoyez la confirmation au client et ajoutez le retrait à votre agenda.');
                break;
            // Les mails au client partent de la gestion au toucher de Youngmi sur « Envoyer » (R-01) ; Gmail reste le secours
            case 'envoyer_proposition':
                if (!apercu_a_jour($k, 'proposition')) break;
                if (!in_array($k['statut'], ['demande', 'proposition'], true) || !email_valide((string)$k['client_email'])) { flash('erreur', 'Pas d\'email pour ce client, ou la demande n\'en est plus là.'); break; }
                $prix = centimes(texte('prix_final', 12));
                $acompte = avec_acompte($k) ? centimes(texte('acompte', 12)) : null;   // C10-07
                $kp = $k; if ($prix !== null) $kp['prix_final'] = $prix; $kp['acompte'] = $acompte ?? 0;
                if (!envoyer_mail_commande($kp, 'proposition', ['accueil' => texte('accueil', 1500), 'mot' => texte('mot', 1000)])) { flash('erreur', 'L\'email n\'est pas parti. Regardez d\'abord dans les Échanges ou dans Gmail (Envoyés) s\'il est arrivé, puis réessayez, ou utilisez « Autre façon » plus bas.'); break; }
                commande_statut($id, 'proposition', $prix !== null ? ['prix_final' => $prix] : []);
                if ($acompte) commande_paiement($id, 'acompte_demande', '', $acompte, (string)$k['facture']);
                flash_envoi('Proposition envoyée au client. Une copie arrive dans contact@madamecho.com ; sa réponse arrivera dans les Échanges.');
                break;
            case 'envoyer_confirmation':
                if (!apercu_a_jour($k, 'confirmation')) break;
                if ($k['statut'] !== 'confirmee' || !email_valide((string)$k['client_email'])) { flash('erreur', 'Pas d\'email pour ce client, ou la commande n\'est pas confirmée.'); break; }
                // Le bouton « Payer en ligne » (temps 1, avenant du 09/12/2026) : son lien est l'adresse fixe de la page « Payer » de la commande,
                // rien n'est créé chez Stripe à l'envoi ; s'il ne peut pas être ajouté, la confirmation part sans bouton, et le message le dit
                $payerUrl = ''; $sansBouton = '';
                if (!empty($_POST['payer']) && paiement_propose($k)) {
                    try { $payerUrl = (string)lien_pour_commande($k)['url']; }
                    catch (\DomainException $e) { $sansBouton = ' Elle est partie sans le bouton « Payer en ligne » : ' . $e->getMessage() . '.'; }
                    catch (\Throwable $e) { error_log('madamecho gestion paiement : lien pour la confirmation : ' . $e->getMessage()); $sansBouton = ' Elle est partie sans le bouton « Payer en ligne », qui n\'a pas pu être ajouté.'; }
                }
                if (envoyer_mail_commande($k, 'confirmation', ['accueil' => texte('accueil', 1500), 'mot' => texte('mot', 1000), 'paiement_url' => $payerUrl])) {
                    flash_envoi('Confirmation envoyée au client' . ($payerUrl !== '' ? ', avec le bouton « Payer en ligne »' : '') . '. Une copie arrive dans contact@madamecho.com.' . $sansBouton);
                }
                else flash('erreur', 'L\'email n\'est pas parti. Regardez d\'abord dans les Échanges ou dans Gmail (Envoyés) s\'il est arrivé, puis réessayez, ou utilisez « Autre façon » plus bas.');
                break;
            case 'ecrire_client':   // « Écrire au client » : un autre mail sur la même commande
                $texteLibre = texte('texte_mail', 4000);
                if (!email_valide((string)$k['client_email']) || trim($texteLibre) === '' || trim($texteLibre) === trim(salutation($k))) { flash('erreur', 'Écrivez le message (et vérifiez l\'email du client).'); break; }
                if (envoyer_mail_commande($k, 'message', ['accueil' => $texteLibre, 'sujet' => texte('sujet', 200)])) flash_envoi('Email envoyé au client. Une copie arrive dans contact@madamecho.com.');
                else flash('erreur', 'L\'email n\'est pas parti. Regardez d\'abord dans les Échanges ou dans Gmail (Envoyés) s\'il est arrivé, puis réessayez dans un moment.');
                break;
            case 'envoyer_rappel':   // FR-040 : rappel de retrait, au toucher de Youngmi (R-01)
                if ($k['statut'] !== 'confirmee' || livraison_pro($k) || !$k['retrait_date'] || !email_valide((string)$k['client_email'])) { flash('erreur', 'Pas d\'email pour ce client, ou la commande n\'est pas confirmée avec un jour de retrait.'); break; }
                if (!apercu_a_jour($k, 'rappel')) break;
                // Audit n° 4, A04 : un rappel déjà parti ou déclaré pour ce rendez-vous ne repart que sur « Renvoyer », exprès
                if (($e = rappel_etat($k)) && $e['a_jour'] && empty($_POST['renvoi'])) { flash('erreur', 'Le rappel est déjà parti ou noté (' . date_fr($e['le'], 'heure') . ') : rien n\'a été renvoyé. Pour le renvoyer exprès, rouvrez la commande et touchez « Renvoyer ».'); break; }
                if (envoyer_mail_commande($k, 'rappel', ['accueil' => texte('accueil', 1500), 'mot' => texte('mot', 1000)])) flash_envoi('Rappel envoyé au client. Une copie arrive dans contact@madamecho.com.');
                else flash('erreur', 'L\'email n\'est pas parti. Regardez d\'abord dans les Échanges ou dans Gmail (Envoyés) s\'il est arrivé, puis réessayez, ou envoyez la version courte par SMS ou WhatsApp.');
                break;
            case 'rappel_note':   // le rappel envoyé hors de la gestion (SMS, WhatsApp, téléphone, Gmail), déclaré avec son canal (A03, A07)
                if ($k['statut'] !== 'confirmee') { flash('erreur', 'La commande n\'est pas confirmée.'); break; }
                rappel_noter($k, choix('par', RAPPEL_CANAUX, 'sms'), une_ligne(texte('texte_envoye', 600)));
                flash('ok', 'Rappel noté dans les Échanges.');
                break;
            case 'envoyer_avis':
                if (!apercu_a_jour($k, 'avis')) break;
                $lien = (string)parametre('lien_avis', '');
                if ($k['statut'] !== 'remise' || $lien === '' || !email_valide((string)$k['client_email'])) { flash('erreur', 'Il faut une commande remise, l\'email du client et le lien d\'avis (Paramètres).'); break; }
                if (!envoyer_mail_commande($k, 'avis', ['accueil' => texte('accueil', 1500), 'mot' => texte('mot', 1000), 'lien' => $lien])) { flash('erreur', 'L\'email n\'est pas parti. Regardez d\'abord dans les Échanges ou dans Gmail (Envoyés) s\'il est arrivé, puis réessayez dans un moment.'); break; }
                q("UPDATE clients SET avis_demande_le = ?, maj_le = ? WHERE id = ?", [aujourdhui(), maintenant(), $k['client_id']]);
                evenement('avis', 'Avis Google demandé', ['commande' => $id, 'client' => (int)$k['client_id']]);
                flash_envoi('Demande d\'avis envoyée et notée sur la fiche du client.');
                break;
            case 'remise':
                if (paye_en_ligne($k)) {   // payée en ligne : ni le prix ni le paiement ne changent à la remise (audit n° 11, C11-05)
                    commande_statut($id, 'remise');
                    flash('ok', 'Commande remise (payée en ligne). Pensez à proposer un avis Google au client.');
                    break;
                }
                $prix = centimes(texte('prix_final', 12));
                commande_statut($id, 'remise', $prix !== null ? ['prix_final' => $prix] : []);
                $p = choix('paiement', paiements_proposes($k), 'paye');   // pas d'état d'acompte pour une commande sans acompte (audit n° 10, C10-07)
                commande_paiement($id, $p, choix('moyen', moyens_proposes($k), ''), null, une_ligne(texte('facture', 40)));
                flash('ok', livraison_pro($k) ? 'Livraison notée : elle est dans le relevé du mois du restaurant.' : 'Commande remise. Pensez à proposer un avis Google au client.');
                break;
            case 'supprimer':
                // Une commande d'essai ou saisie par erreur, jamais une vraie vente facturée (demande d'Olivier, test du 07/11/2026)
                if (texte('confirmation', 12) !== 'SUPPRIMER') { flash('erreur', 'Pour supprimer, tapez SUPPRIMER en majuscules.'); break; }
                if (!commande_supprimable($k)) { flash('erreur', 'Cette commande a une facture, un paiement rapproché ou un paiement reçu : elle reste pour les comptes. Annulez-la plutôt.'); break; }
                $ouverts = lignes("SELECT * FROM liens_paiement WHERE commande_id = ? AND etat IN ('open', 'processing') AND paiement_qonto_id IS NULL", [$id]);
                try { foreach ($ouverts as $o) lien_desactiver($o, 'commande supprimée'); }   // toute page de paiement ouverte est fermée d'abord (spécification 006, FR-005)
                catch (\Throwable $e) { flash('erreur', 'Une page de paiement en ligne n\'a pas pu être fermée (Stripe ne répond pas) : rien n\'a été supprimé, réessayez dans un moment.'); break; }
                if (lien_paye($id)) { flash('erreur', 'Le client a payé en ligne : la commande reste pour les comptes. Annulez-la plutôt.'); break; }
                q("DELETE FROM retenues WHERE commande_id = ?", [$id]);
                commande_supprimer($id, une_ligne(texte('motif', 200)) ?: 'essai');
                flash('ok', 'Commande ' . $k['reference'] . ' mise à la corbeille, avec ses échanges : 30 jours pour la restaurer (Plus › Corbeille).');
                rediriger('commandes');
            case 'statut':
                $s = choix('statut', STATUTS, '');
                // Revenir à « confirmée » prend une place : même choix qu'à la confirmation (audit n° 10, C10-01)
                if ($s === 'confirmee' && !commande_prend_place($k) && ($k['mode'] ?? 'retrait') === 'retrait') {
                    $sansPlage = plage_de_commande($k) === null && (string)$k['retrait_date'] >= aujourdhui();
                    $alerte = $sansPlage ? 'Le retrait n\'a pas de jour ni de plage horaire.' : retrait_alerte($k);
                    if ($alerte !== '' && (empty($_POST['quand_meme']) || $sansPlage)) {
                        flash('erreur', 'Étape non changée. ' . $alerte . ' Pour confirmer, changez d\'abord le jour ou la plage (« Modifier la commande »), ou cochez « Confirmer quand même » sous « Changer l\'étape à la main » si c\'est convenu avec le client.');
                        break;
                    }
                    if ($alerte !== '') evenement('agenda', 'Retrait confirmé en exception convenue avec le client : ' . $alerte, ['commande' => $id, 'client' => (int)$k['client_id']]);
                }
                if ($s !== '') commande_statut($id, $s, ['motif' => une_ligne(texte('motif', 300))]);
                flash('ok', 'Étape changée : ' . (STATUTS[$s] ?? '') . '.');
                break;
            case 'annuler':
                $qui = choix('qui', ['client' => 'Annulée par le client', 'madamecho' => 'Annulée par Madame Cho'], 'client');
                $motif = ($qui === 'client' ? 'par le client' : 'par Madame Cho') . (($m = une_ligne(texte('motif', 300))) !== '' ? ', ' . $m : '');
                commande_statut($id, 'annulee', ['motif' => $motif]);
                $sort = choix('acompte_sort', ['' => '', 'acquis' => 'acquis', 'rembourse' => 'remboursé'], '');
                if ($sort === 'rembourse') commande_paiement($id, 'rembourse', (string)$k['moyen'], null, (string)$k['facture']);
                elseif ($sort === 'acquis') commentaire('Acompte de ' . euros((int)$k['acompte']) . ' acquis (annulation moins de 24 h avant le retrait).', $id, (int)$k['client_id']);
                $k2 = commande($id);
                flash('ok', $k2 && ($r = a_rembourser($k2)) > 0 ? 'Commande annulée. Elle a été payée en ligne : remboursez ' . euros($r) . ' en entier dans Stripe (cadre « Paiement en ligne »).' : 'Commande annulée.');
                break;
            case 'paiement':
                // Un paiement constaté par Stripe ne se change pas à la main (audit n° 11, C11-05) : le remboursement passe par « Paiement en ligne »
                if (paye_en_ligne($k)) {
                    flash('erreur', 'Cette commande est payée en ligne : le paiement ne se change pas à la main. Pour un remboursement, voyez le cadre « Paiement en ligne ». Rien n\'a été changé.');
                    break;
                }
                // Un état ou un montant d'acompte seulement sur une commande qui en a déjà un (audit n° 10, C10-07)
                if (!avec_acompte($k) && (in_array((string)($_POST['paiement'] ?? ''), ['acompte_demande', 'acompte_recu'], true) || (centimes(texte('acompte', 12)) ?? 0) > 0)) {
                    flash('erreur', 'Plus d\'acompte pour une nouvelle commande : le client paie tout au retrait. Rien n\'a été changé.');
                    break;
                }
                commande_paiement($id, choix('paiement', paiements_proposes($k), 'aucun'), choix('moyen', moyens_proposes($k), ''), isset($_POST['acompte']) && avec_acompte($k) ? (centimes(texte('acompte', 12)) ?? 0) : null, une_ligne(texte('facture', 40)));
                $pf = texte('prix_final', 12);
                if ($pf !== '') commande_modifier($id, ['prix_final' => centimes($pf)]);
                flash('ok', 'Paiement enregistré.');
                break;
            case 'lien_creer':
            case 'lien_annuler':
            case 'recu_renvoyer':
            case 'rembourse_noter':
            case 'payer_lien_changer':   // audit n° 16, C16-03
                [$t, $m] = paiement_action($a, $k);
                if ($m !== '') flash($t, $m);
                rediriger('commande', ['id' => $id], 'paiement-en-ligne');
            case 'rapprocher':
                $e = commande_rapprocher($id, texte('qonto_ref', 120));
                flash($e === '' ? 'ok' : 'erreur', $e === '' ? 'Paiement rapproché avec Qonto.' : $e);
                break;
            case 'derapprocher':
                commande_derapprocher($id);
                flash('ok', 'Rapprochement Qonto retiré : le paiement est de nouveau à rapprocher.');
                break;
            case 'probleme':
                commande_probleme($id, true, texte('note', 1000));
                flash('ok', 'Problème signalé : il reste visible partout jusqu\'à ce qu\'il soit résolu.');
                break;
            case 'resolu':
                commande_probleme($id, false, texte('note', 1000));
                flash('ok', 'Problème résolu.');
                break;
            case 'commentaire':
                commentaire(texte('texte', 2000), $id, (int)$k['client_id'], choix('par', CANAUX_ECHANGE, ''));
                flash('ok', 'Échange noté.');
                break;
            case 'avis_demande':
                q("UPDATE clients SET avis_demande_le = ?, maj_le = ? WHERE id = ?", [aujourdhui(), maintenant(), $k['client_id']]);
                evenement('avis', 'Avis Google demandé', ['commande' => $id, 'client' => (int)$k['client_id']]);
                flash('ok', 'Demande d\'avis notée sur la fiche du client.');
                break;
            case 'avis_recu':
                q("UPDATE clients SET avis_recu_le = ?, maj_le = ? WHERE id = ?", [aujourdhui(), maintenant(), $k['client_id']]);
                evenement('avis', 'Avis Google reçu', ['commande' => $id, 'client' => (int)$k['client_id']]);
                flash('ok', 'Avis reçu noté.');
                break;
            case 'dupliquer':
                $n = commande_creer(['client_id' => (int)$k['client_id'], 'canal' => $k['canal'], 'type' => $k['type'], 'lignes' => $k['lignes_tab'],
                                     'perso' => $k['perso'], 'besoin' => $k['besoin'], 'retrait_moment' => $k['retrait_moment'], 'origine' => 'Copie de ' . $k['reference']]);
                flash('ok', 'Copie créée : choisissez la date de retrait.');
                rediriger('commande-edition', ['id' => $n]);
        }
        rediriger('commande', ['id' => $id]);
    }
    paiement_relire_commande($id);   // un lien ouvert est relu chez Qonto au plus une fois par minute (spécification 006, T011)
    $k = commande($id);
    $client = client((int)$k['client_id']);
    $nom = commande_client_nom($k);
    $chips = chip_type(commande_est_pro($k)) . chip_statut($k['statut'], false, livraison_pro($k)) . chip_paiement($k['paiement'], (int)$k['acompte']) . ($k['probleme'] ? drapeau() : '');
    $notes = (int)val("SELECT COUNT(*) FROM evenements WHERE commande_id = ? AND type IN ('commentaire', 'email_client', 'email_recu')", [$id]);
    // « Nouvelle réponse » : pour la personne qui regarde, depuis sa dernière visite (FR-041, chacun ses pastilles) ;
    // le repère partagé « lu » reste pour l'assistant
    $seuil = pastilles_seuil('commande', $id);
    $nonLues = (int)val("SELECT COUNT(*) FROM evenements WHERE commande_id = ? AND type = 'email_recu' AND id > ?", [$id, $seuil]);
    $nonLuesTous = (int)val("SELECT COUNT(*) FROM evenements WHERE commande_id = ? AND type = 'email_recu' AND lu = 0", [$id]);
    $versEchanges = lien_bouton('#echanges', icone('assistant') . 'Échanges' . ($notes ? ' <span class="compte">' . $notes . '</span>' : '') . ($nonLues ? ' <span class="chip chip-nouveau">' . ($nonLues > 1 ? $nonLues . ' nouvelles réponses' : 'Nouvelle réponse') . '</span>' : ''), $nonLues ? 'secondaire' : 'discret');
    $c = titre_page(avatar_client((int)$k['client_id'], 'grande') . '<span translate="no">' . h($nom) . '</span>', h($k['reference']) . ' · ' . h(CANAUX[$k['canal']] ?? $k['canal']) . ' · ' . h(TYPES_COMMANDE[$k['type']] ?? '') . ' · reçue le ' . h(date_fr($k['recue_le'], 'heure')) . '<span class="chips">' . $chips . '</span>',
        // « Modifier la commande » en haut, bien visible (retour d'Olivier en test, 07/11/2026 : il ne le trouvait pas)
        lien_bouton(u('commande-edition', ['id' => $id]), icone('crayon') . 'Modifier la commande', 'secondaire') . $versEchanges, u('commandes'));
    $c .= encadre_changements('commande', $id);   // ce qui a changé depuis la dernière visite de la personne (FR-041)
    $c .= parcours_commande($k) . etape_suivante($k);
    // Client
    $tel = $k['client_tel'] !== '' ? '<a href="tel:' . h(preg_replace('/[^0-9+]/', '', $k['client_tel'])) . '">' . h($k['client_tel']) . '</a>' : '';
    $mail = $k['client_email'] !== '' ? '<a href="mailto:' . h($k['client_email']) . '">' . h($k['client_email']) . '</a>' : '';
    $ch = client_chiffres((int)$k['client_id']);
    $c .= '<div class="grille-2">';
    $c .= bloc('Client', definition(['Nom' => '<a href="' . h(u('client', ['id' => $k['client_id']])) . '" translate="no">' . h($nom) . '</a> <span class="petit">' . h($k['client_numero']) . '</span>',
                                     'Email' => $mail, 'Téléphone' => $tel, 'Ville' => $k['client_ville'] !== '' ? '<span translate="no">' . h($k['client_ville']) . '</span>' : '',
                                     'Vous a connue par' => h(CONNU_PAR[$k['connu'] ?? ''] ?? ''),   // sa réponse sur le site, ou ce que Youngmi a noté (14/11/2026)
                                     'Historique' => h($ch['remises'] . ' commande(s) remise(s)' . ($ch['total'] ? ' · ' . ($k['client_type'] === 'professionnel' ? euros($ch['total_ht']) . ' HT' : euros($ch['total']) . ' TTC') : '') . ($ch['derniere'] ? ' · dernière le ' . date_fr($ch['derniere']) : ''))])
                     . avertissement_doublon((int)$k['client_id'])
                     . '<p class="actions">' . lien_bouton(u('client', ['id' => $k['client_id']]), 'Voir la fiche du client', 'discret')
                     . ($k['client_statut'] !== 'efface' ? lien_bouton(u('client-edition', ['id' => $k['client_id']]), icone('crayon') . 'Corriger le nom ou les coordonnées', 'discret') : '') . '</p>');
    $quand = preg_replace('/ \(livraison\)$/', '', retrait_texte($k));   // le bloc s'appelle déjà « Livraison »
    $close = !$k['retrait_date'] && in_array($k['statut'], ['remise', 'annulee', 'sans_suite'], true);
    $c .= bloc(($k['mode'] ?? 'retrait') === 'livraison' ? 'Livraison' : 'Retrait', $close ? definition(['Quand' => h($quand)]) : definition(['Quand' => h($quand), (isset(PLAGES[$k['retrait_moment']]) ? 'Plage horaire' : 'Moment demandé') => h(PLAGES[$k['retrait_moment']] ?? MOMENTS[$k['retrait_moment']] ?? ''),
                                     'Heure précise' => h($k['retrait_heure'] !== '' ? str_replace(':', ' h ', $k['retrait_heure']) : (isset(PLAGES[$k['retrait_moment']]) ? '' : 'à convenir')),
                                     'Où' => h(($k['mode'] ?? 'retrait') === 'livraison' ? 'Livraison' : 'Au 4 avenue du Château, 92190 Meudon')])
                      . (($ind = indispo_de_commande($k)) ? '<p class="erreur">' . icone('alerte') . ' Indispo ce jour-là : ' . h(indispo_texte($ind)) . '. Vérifiez avec le client, ou changez la date. <a href="' . h(u('agenda', ['mois' => substr((string)$k['retrait_date'], 0, 7), 'jour' => (string)$k['retrait_date']])) . '#jour">Voir l\'agenda</a></p>' : '')
                      . (in_array($k['statut'], STATUTS_EN_COURS, true) && ($av = plage_avertissement($k)) !== '' ? '<p class="erreur">' . icone('alerte') . ' ' . h($av) . ' <a href="' . h(u('agenda', ['mois' => substr((string)$k['retrait_date'], 0, 7), 'jour' => (string)$k['retrait_date']])) . '#plages">Voir les plages</a></p>' : '')
                      // Le nombre de bûches du jour (spécification 012, FR-013) : un avertissement, jamais un blocage, à part de celui des plages
                      . (in_array($k['statut'], STATUTS_EN_COURS, true) && ($ab = buches_avertissement($k)) !== '' ? '<p class="erreur">' . icone('alerte') . ' ' . h($ab) . '</p>' : '')
                      . ((livraison_pro($k) && in_array($k['statut'], STATUTS_EN_COURS, true) && ($de = volumes_distance_etat((int)$k['client_id'])))   // vérifiée avant de livrer (contre-expertise n° 9, constat 3)
                          ? '<p class="erreur">' . icone('alerte') . ' ' . h(volumes_distance_message($de)) . ' <a href="' . h(u('obligations', ['vue' => 'volumes'])) . '#restaurants">Voir les restaurants</a></p>' : '')
                      . agenda_boutons($k));
    $c .= '</div>';
    // Contenu
    $rows = ''; $V = variantes_toutes(); $carte = true; $ht = 0; $pro = false;
    foreach ($k['lignes_tab'] as $l) {
        if (!isset($V[$l['v'] ?? ''])) $carte = false;
        if (isset($l['ht'])) { $pro = true; $ht += (int)$l['ht'] * (int)$l['q']; }
        $montant = isset($l['ht']) ? euros((int)$l['ht'] * (int)$l['q']) . ' HT' : euros((int)$l['prix'] * (int)$l['q']);
        $rows .= '<tr><td>' . (int)$l['q'] . ' ×</td><td><b translate="no">' . h($l['nom']) . '</b>' . (($l['libelle'] ?? '') !== '' ? '<br><span class="petit"><span translate="no">' . h($l['libelle']) . '</span>' . (isset($l['ht']) ? ' · ' . h(euros((int)$l['ht'])) . ' HT' : '') . '</span>' : '')
               . (($l['plaque'] ?? '') !== '' ? '<br><span class="plaque">Plaque : « ' . h($l['plaque']) . ' »</span>' : '') . '</td><td class="nombre">' . h($montant) . '</td></tr>';
    }
    // La remise gardée avec la commande, aussi quand une ligne de la gamme pro (HT) est là : seules les bûches TTC comptent (audit n° 17, C17-03)
    $duo = remise_duo_commande($k);
    if ($duo > 0) $rows .= '<tr><td></td><td>Offre Duo de bûches</td><td class="nombre">' . h('− ' . euros($duo)) . '</td></tr>';
    $pied = $pro ? '<tr><td></td><td>Total HT</td><td class="nombre">' . h(euros($ht)) . '</td></tr><tr><td></td><td>Total TTC (TVA comprise)</td><td class="nombre">' . h(euros((int)$k['total_indicatif'])) . '</td></tr>'
                 : '<tr><td></td><td>' . ($carte ? 'Total indicatif (prix de la carte)' : 'Total des lignes') . '</td><td class="nombre">' . h(euros((int)$k['total_indicatif'])) . '</td></tr>';
    $contenu = $rows !== '' ? '<table class="tableau lignes-cmd"><tbody>' . $rows . '</tbody><tfoot>' . $pied . '</tfoot></table>' : '';
    if (livraison_pro($k)) {
        $lien = h(u('releve', ['id' => $k['client_id'], 'mois' => substr((string)($k['retrait_date'] ?? $k['recue_le']), 0, 7)]));
        $contenu .= '<p class="aide">' . fr_ko('Comptée dans le <a href="' . $lien . '">relevé du mois</a>, facturé dans Qonto.',
                                              '<a href="' . $lien . '">월별 내역서</a>에 들어가고 Qonto로 청구해요.') . '</p>';
    }
    if ($k['perso'] !== '') $contenu .= '<div class="texte-client"><h3>Gâteau personnalisé</h3><p translate="no" lang="fr">' . nl2br(h($k['perso'])) . '</p></div>';
    if ($k['besoin'] !== '') $contenu .= '<div class="texte-client"><h3>Demande d\'un professionnel</h3><p translate="no" lang="fr">' . nl2br(h($k['besoin'])) . '</p></div>';
    if ($contenu === '') $contenu = '<p class="vide">Aucun gâteau noté.</p>';
    $c .= bloc('Contenu', $contenu . '<p>' . lien_bouton(u('commande-edition', ['id' => $id]), icone('crayon') . 'Modifier la commande', 'secondaire') . '</p>');
    // Échanges avec le client (demande d'Olivier, 07/11/2026) : retrouver d'un geste la conversation (personnalisation, demandes pour le retrait…).
    // Les emails restent dans la boîte contact@madamecho.com : le bouton y cherche la référence et l'adresse du client.
    $recherche = $k['reference'] . ($k['client_email'] !== '' ? ' OR from:' . $k['client_email'] . ' OR to:' . $k['client_email'] : '');
    $gmail = 'https://mail.google.com/mail/?authuser=contact@madamecho.com#search/' . rawurlencode($recherche);
    // Les notes d'échange d'abord ; le suivi automatique (statuts, paiements) replié dessous
    $evs = historique($id, null);
    $types = ['commentaire', 'probleme', 'email_client', 'email_recu'];
    $echanges = array_values(array_filter($evs, fn($e) => in_array($e['type'], $types, true)));
    // « Nouveaux messages » : ce que la personne n'a pas encore vu (FR-041)
    foreach ($echanges as &$e) if ($e['type'] === 'email_recu') $e['lu'] = (int)$e['id'] > $seuil ? 0 : 1;
    unset($e);
    $suivi = array_values(array_filter($evs, fn($e) => !in_array($e['type'], $types, true)));
    if ($nonLuesTous) q("UPDATE evenements SET lu = 1 WHERE commande_id = ? AND type = 'email_recu' AND lu = 0", [$id]);   // repère partagé, pour l'assistant
    pastilles_vu('commande', (string)$id, $evs ? max(array_map(fn($e) => (int)$e['id'], $evs)) : 0);   // vue pour la personne, jusqu'au dernier événement affiché (FR-041)
    // La conversation d'abord (façon messagerie), puis les deux gestes (retour d'Olivier en test, 07/11/2026), puis Gmail et l'appel en secours
    $c .= bloc('Échanges avec le client', fil_conversation($echanges)
        . '<div class="gestes-echange">' . bloc_ecrire_client($k)
        . '<details class="geste noter-echange" id="noter"><summary>' . icone('crayon') . 'Noter un échange (appel, SMS, WhatsApp, de vive voix…)</summary>' . formulaire_commentaire() . '</details></div>'
        . confirmer_en_bas($k)
        . '<p class="secours-echange">' . lien_bouton($gmail, icone('email') . 'Ses emails dans Gmail', 'discret', ['target' => '_blank', 'rel' => 'noopener'])
            . ($k['client_tel'] !== '' ? lien_bouton('tel:' . preg_replace('/[^0-9+]/', '', $k['client_tel']), icone('tel') . 'Appeler', 'discret') : '') . '</p>'
        . ($suivi ? '<details class="replie suivi"><summary>Suivi de la commande <span class="compte">' . count($suivi) . '</span></summary>' . fil_historique($suivi) . '</details>' : ''), 'echanges', 'echanges');
    // Montants et paiement
    $reste = montant_commande($k) - ($k['paiement'] === 'acompte_recu' ? (int)$k['acompte'] : 0);
    $c .= bloc('Montant et paiement', definition(['Prix final' => h($k['prix_final'] !== null ? euros((int)$k['prix_final']) . ' TTC' : 'pas encore fixé (indicatif : ' . euros((int)$k['total_indicatif']) . ')'),
                                     'Offre Duo de bûches' => $duo > 0 ? h('− ' . euros($duo)) . ($k['prix_final'] !== null && (int)$k['prix_final'] !== (int)$k['total_indicatif'] ? ' <span class="petit">(dans le total des gâteaux, pas dans le prix final que vous avez fixé)</span>' : '') : '',
                                     'Acompte' => h((int)$k['acompte'] ? euros((int)$k['acompte']) : ''), 'Paiement' => h(PAIEMENTS[$k['paiement']] ?? '') . ($k['moyen'] !== '' ? ' · ' . h(MOYENS[$k['moyen']] ?? '') : ''),
                                     'Reste à payer' => in_array($k['paiement'], ['paye', 'rembourse'], true) ? '' : h(euros($reste)),
                                     'Constaté par' => $k['paiement'] === 'aucun' ? '' : ((string)$k['paiement_par'] !== '' ? '<span translate="no">' . h($k['paiement_par']) . '</span> · ' . h(date_fr($k['paiement_le'], 'heure')) : 'Pas noté (avant le 7 novembre 2026)'),
                                     // Un paiement en ligne est constaté par Stripe, pas lu dans Qonto : la ligne porte le nom de Stripe (demande d'Olivier, 09/12/2026)
                                     ($k['moyen'] === 'en_ligne' ? 'Stripe' : 'Qonto') => rapprochement_texte($k),
                                     'Facture Qonto' => h($k['facture'])])
        . rapprochement_formulaire($k)
        . bloc_paiement_en_ligne($k)
        . '<details class="replie"><summary>Modifier le paiement</summary>'
        . formulaire('paiement', '<div class="ligne-champs">' . liste_choix('paiement', 'Paiement', paiements_proposes($k), $k['paiement']) . liste_choix('moyen', 'Moyen', moyens_proposes($k), $k['moyen']) . '</div>'
            . '<div class="ligne-champs">' . champ('prix_final', 'Prix final (€ TTC)', $k['prix_final'] !== null ? number_format((int)$k['prix_final'] / 100, 2, ',', '') : '', ['inputmode' => 'decimal'])
            . (avec_acompte($k) ? champ('acompte', 'Acompte (€)', (int)$k['acompte'] ? number_format((int)$k['acompte'] / 100, 2, ',', '') : '', ['inputmode' => 'decimal']) : '') . '</div>'
            . champ('facture', 'N° de facture Qonto', $k['facture'], ['placeholder' => 'F-2026-013']) . bouton('Enregistrer', 'secondaire'))
        . '</details>');
    // Problème
    if ($k['probleme']) {
        $c .= bloc(icone('alerte') . ' Problème', '<p class="probleme-note"' . ($k['probleme_note'] !== '' ? ' translate="no" lang="fr"' : '') . '>' . nl2br(h($k['probleme_note'] !== '' ? $k['probleme_note'] : 'Problème signalé.')) . '</p>'
            . formulaire('resolu', zone('note', 'Comment il a été résolu', '', ['rows' => '2', 'maxlength' => '1000']) . bouton('Marquer résolu', 'secondaire')), 'alerte');
    }
    // Autres actions
    $autres = '<div class="actions-colonne">'
        . (!$k['probleme'] ? '<details class="replie"><summary>' . icone('alerte') . 'Signaler un problème</summary>' . formulaire('probleme', zone('note', 'Le problème', '', ['rows' => '2', 'maxlength' => '1000', 'required' => true], 'Retard, réclamation, paiement… Allergie ou malaise d\'un client : prévenez Youngmi tout de suite, sans détail médical.') . bouton('Signaler', 'secondaire')) . '</details>' : '')
        . (in_array($k['statut'], STATUTS_EN_COURS, true) ? '<details class="replie"><summary>Annuler la commande</summary>' . formulaire('annuler',
              liste_choix('qui', 'Annulée par', ['client' => 'le client', 'madamecho' => 'Madame Cho']) . champ('motif', 'Motif (facultatif)', '', ['maxlength' => '300'])
            . ((int)$k['acompte'] && $k['paiement'] === 'acompte_recu' ? liste_choix('acompte_sort', 'L\'acompte', ['' => 'Je décide plus tard', 'acquis' => 'Reste acquis (moins de 24 h avant)', 'rembourse' => 'Est remboursé']) : '')
            . bouton('Annuler la commande', 'danger'), ['data-confirmer' => 'Annuler cette commande ?']) . '</details>' : '')
        . '<details class="replie"><summary>Changer l\'étape à la main</summary>' . formulaire('statut', liste_choix('statut', 'Étape', STATUTS, $k['statut']) . champ('motif', 'Précision (facultatif)', '', ['maxlength' => '300'])
              . (!commande_prend_place($k) && ($k['mode'] ?? 'retrait') === 'retrait' ? case_a_cocher('quand_meme', 'Confirmer quand même si la plage est complète ou fermée (exception convenue avec le client)') : '')
              . bouton('Changer', 'secondaire')) . '</details>'
        . formulaire('dupliquer', bouton('Faire une copie (client régulier)', 'discret'))
        . (commande_supprimable($k) ? '<details class="replie"><summary>' . icone('supprimer') . 'Supprimer la commande (essai, erreur de saisie)</summary>'
            . '<p class="aide">La commande et ses échanges vont à la corbeille (Plus › Corbeille) : 30 jours pour la restaurer, puis effacement. D\'ici là, elle n\'est plus dans les listes, les statistiques ni l\'agenda. Pour une vraie commande qui ne se fait pas, utilisez plutôt « Annuler la commande ». Impossible pour une commande facturée, rapprochée avec Qonto ou notée payée. Les mails restent dans Gmail.</p>'
            . formulaire('supprimer', champ('motif', 'Motif', 'essai', ['maxlength' => '200']) . champ('confirmation', 'Tapez SUPPRIMER pour confirmer', '', ['required' => true, 'autocomplete' => 'off', 'pattern' => 'SUPPRIMER'])
                . bouton(icone('supprimer') . 'Supprimer la commande', 'danger'), ['data-confirmer' => 'Supprimer définitivement cette commande ?']) . '</details>' : '')
        . '</div>';
    $c .= bloc('Autres actions', $autres);
    mise_en_page($k['reference'], $c, 'commandes', 'page-commande');
}

/**
 * Un mail au client, préparé dans la gestion (demandes d'Olivier du 07/11/2026) : phrase d'accueil et petit mot modifiables (micro et
 * « Corriger mon français » sous chaque zone), aperçu exact, « Envoyer » (R-01 : au toucher de Youngmi). Gmail en secours : le même
 * texte, à ouvrir dans sa messagerie, et $secours (par exemple « J'ai envoyé la proposition » quand elle l'a envoyée elle-même).
 * $avant : des champs propres au type (prix et acompte de la proposition), pris en compte dans l'aperçu.
 */
function bloc_mail_client(array $k, string $type, string $titre, string $avant = '', string $secours = '', bool $ouvert = true): string {
    $email = (string)$k['client_email'];
    $id = (int)$k['id'];
    $m = mail_commande($k, $type);
    $boite = 'mail-' . $type;
    if (!email_valide($email)) return bloc_email($boite, $titre, $m, '') . $secours;
    $deja = mail_deja($id, $type);
    $change = '';
    if ($type === 'rappel') { $e = rappel_etat($k); $deja = $e && $e['a_jour'] ? ['le' => $e['le']] : null; }
    if ($type === 'confirmation' && ($e = confirmation_etat($k)) && !$e['a_jour']) {   // le retrait a changé depuis l'envoi (audit n° 10, C10-04)
        $deja = null;
        $change = '<p class="erreur">' . icone('alerte') . ' Le retrait a changé depuis la confirmation envoyée ' . h(date_fr($e['le'], 'heure')) . ' : prévenez le client en lui renvoyant la confirmation.</p>';
    }
    $ap = 'apercu-' . $type;
    $form = '<input type="hidden" name="empreinte" value="' . h(empreinte_mail($k, $type)) . '">' . ($deja ? '<input type="hidden" name="renvoi" value="1">' : '')
          . ($deja ? '<p class="aide"><b>Déjà envoyé</b> · ' . h(date_fr($deja['le'], 'heure')) . '</p>' : '') . $change
          . '<p class="aide">Modifiez la phrase d\'accueil si vous voulez, ajoutez un petit mot, vérifiez l\'aperçu, puis envoyez. Le reste vient de la commande.</p>'
          . $avant
          . zone('accueil', 'Phrase d\'accueil', accueil_mail($k, $type), ['rows' => '4', 'maxlength' => '1500', 'data-apercu' => $ap, 'lang' => 'fr', 'data-aide-saisie' => '1', 'id' => 'f-accueil-' . $type])
          . zone('mot', 'Petit mot (facultatif)', '', ['rows' => '3', 'maxlength' => '1000', 'data-apercu' => $ap, 'lang' => 'fr', 'data-aide-saisie' => '1', 'id' => 'f-mot-' . $type,
                 'placeholder' => $type === 'avis' ? 'Par exemple : j\'espère que le gâteau vous a plu !' : 'Par exemple : la plaque sera bien prête, à vendredi !'])
          . '<p class="etiq-apercu">Aperçu du mail (tel que le client le recevra)</p>'
          . '<div class="cadre-apercu" id="' . $ap . '" data-source="' . h(u('apercu-mail', ['id' => $id, 'type' => $type])) . '">' . mail_commande($k, $type, ['apercu' => true])['html'] . '</div>'
          . '<div class="actions">' . bouton(libelle_envoi($deja ? 'Renvoyer à' : 'Envoyer à', $email), 'principal') . '</div>';
    return '<details class="email-pret" name="mail-etape" id="' . $boite . '"' . ($ouvert && !$deja ? ' open' : '') . '><summary>' . icone('email') . h($titre) . ($deja ? ' <span class="compte">envoyé</span>' : '') . '</summary>'
         . formulaire('envoyer_' . $type, $form, ['class' => 'form-mail', 'data-confirmer' => 'Envoyer ce mail à ' . $email . ' maintenant ?'])
         . '<details class="replie"><summary>Autre façon : ouvrir dans ma messagerie</summary>' . bloc_email($boite . '-texte', 'Texte simple, à envoyer vous-même', $m, $email) . $secours . '</details>'
         . '</details>';
}
function bloc_confirmation_client(array $k): string {
    // Le bouton « Payer en ligne » (temps 1) : coché d'office quand le paiement en ligne est possible ; décoché, la confirmation part comme avant
    $payer = paiement_propose($k)
        ? '<label class="case"><input type="checkbox" name="payer" value="1" checked data-apercu="apercu-confirmation"><span>' . h('Avec le bouton « Payer en ligne » (' . euros(montant_du($k)) . ')') . '</span></label>'
          . '<p class="aide">' . h('Le client peut aussi payer au retrait ou par virement, sauf une bûche, qui se paie d\'avance : le mail le dit. Le bouton ouvre une page de paiement de Stripe quand le client le touche, au prix du moment ; il ne sert plus une fois la commande payée, annulée ou remise.') . '</p>'
        : '';
    return bloc_mail_client($k, 'confirmation', 'Envoyer la confirmation au client', $payer);
}

/** Le rappel de retrait (FR-040) : sur une commande confirmée dont le retrait est aujourd'hui, demain ou après-demain. Mail au toucher
 *  de « Envoyer », ou version courte à copier pour un SMS ou WhatsApp, puis « J'ai envoyé le rappel » avec le canal. Pas de bouton
 *  qui ouvre WhatsApp avec le texte prérempli pendant le pilote (audit n° 4, A06 : ce serait un destinataire de plus pour les données). */
function bloc_rappel_client(array $k): string {
    $d = (string)$k['retrait_date'];
    if ($k['statut'] !== 'confirmee' || livraison_pro($k) || $d === '' || $d < aujourdhui() || $d > date('Y-m-d', strtotime('+2 days'))) return '';
    $e = rappel_etat($k);
    $fait = $e && $e['a_jour'] ? $e['le'] : null;
    $modifie = $e && !$e['a_jour'];
    $noter = '<div class="rappel-court"><p class="etiq-apercu">Version courte, pour un SMS ou WhatsApp</p>'
           . '<pre class="corps" id="rappel-sms" translate="no" lang="fr">' . h(rappel_sms($k)) . '</pre>'
           . '<div class="actions"><button type="button" class="btn" data-copier="rappel-sms">' . icone('copier') . 'Copier le texte</button></div>'
           . formulaire('rappel_note', liste_choix('par', 'Envoyé par', RAPPEL_CANAUX, 'sms')
                 . champ('texte_envoye', 'Texte envoyé, si vous l\'avez changé (facultatif)', '', ['maxlength' => '600', 'lang' => 'fr'])
                 . bouton('J\'ai envoyé le rappel', 'secondaire'), ['class' => 'form-etape']) . '</div>';
    $titre = 'Envoyer le rappel au client';
    $alerte = $modifie ? '<p class="erreur">Le jour ou l\'heure du retrait a changé depuis le dernier rappel : prévenez le client.</p>' : '';
    if (!email_valide((string)$k['client_email'])) {
        return '<details class="email-pret" name="mail-etape" id="mail-rappel"' . ($fait ? '' : ' open') . '><summary>' . icone('email') . h($titre) . ($fait ? ' <span class="compte">envoyé</span>' : '') . '</summary>'
             . $alerte . ($fait ? '<p class="aide"><b>Déjà envoyé</b> · ' . h(date_fr($fait, 'heure')) . '</p>' : '')
             . '<p class="aide">Pas d\'email pour ce client : envoyez la version courte par SMS ou WhatsApp, puis notez-le.</p>' . $noter . '</details>';
    }
    // Un seul mail ouvert à la fois (14/11/2026) : tant que la confirmation n'est pas partie, c'est elle qui est ouverte (envoyée la veille
    // ou le jour même, elle tient lieu de rappel) ; le rappel s'ouvre en le touchant, ou en venant de « Rappels à envoyer »
    return $alerte . bloc_mail_client($k, 'rappel', $titre, '', '<p class="aide">Envoyé autrement (SMS, WhatsApp, téléphone, Gmail) ? Notez-le :</p>' . $noter,
        !$fait && rappel_quand($k) !== 'le ' . date_fr($d, 'jour') && mail_deja((int)$k['id'], 'confirmation') !== null);
}
/** Les façons de déclarer un rappel envoyé hors de la gestion (A07). */
const RAPPEL_CANAUX = ['sms' => 'SMS', 'whatsapp' => 'WhatsApp', 'telephone' => 'Téléphone', 'email' => 'Email (Gmail)'];
/** Audit n° 4, A05 : le mail ne part que si la commande n'a pas changé depuis l'aperçu relu (empreinte du formulaire) ; sinon un bandeau
 *  le dit et la page montre le nouvel aperçu. */
function apercu_a_jour(array $k, string $type): bool {
    $e = (string)($_POST['empreinte'] ?? '');
    if ($e !== '' && hash_equals(empreinte_mail($k, $type), $e)) return true;
    flash('erreur', 'La commande a changé depuis l\'aperçu (jour, heure, montant, paiement ou email) : rien n\'est parti. Vérifiez le nouvel aperçu, puis envoyez.');
    return false;
}

/** « Écrire au client » : objet, message, aperçu exact, « Envoyer » ; rangé ensuite dans les Échanges. $reponse : l'objet de l'email auquel elle répond. */
function bloc_ecrire_client(array $k): string {
    $email = (string)$k['client_email'];
    if (!email_valide($email)) return '';
    $id = (int)$k['id'];
    $texteDefaut = salutation($k) . "\n\n";
    $form = champ('sujet', 'Objet', sujet_commande($k), ['maxlength' => '200', 'data-apercu' => 'apercu-libre', 'lang' => 'fr'], 'Le numéro de commande reste toujours dans l\'objet.')
          . zone('texte_mail', 'Message', $texteDefaut, ['rows' => '6', 'maxlength' => '4000', 'required' => true, 'data-apercu' => 'apercu-libre', 'lang' => 'fr', 'data-aide-saisie' => '1'])
          . '<p class="etiq-apercu">Aperçu du mail (tel que le client le recevra)</p>'
          . '<div class="cadre-apercu" id="apercu-libre" data-source="' . h(u('apercu-mail', ['id' => $id, 'type' => 'message'])) . '">' . mail_commande($k, 'message', ['accueil' => $texteDefaut, 'apercu' => true])['html'] . '</div>'
          . '<div class="actions">' . bouton(libelle_envoi('Envoyer à', $email), 'principal') . '</div>';
    return '<details class="geste ecrire-client" id="ecrire"><summary>' . icone('email') . 'Écrire un mail au client</summary>'
         . formulaire('ecrire_client', $form, ['class' => 'form-ecrire', 'data-confirmer' => 'Envoyer ce mail à ' . $email . ' maintenant ?']) . '</details>';
}

/** L'aperçu du mail, mis à jour pendant la saisie (gestion.js) : ?p=apercu-mail&id=…&type=…, en POST, sans rien enregistrer. */
function page_apercu_mail(): void {
    $k = commande(entier('id', 1));
    if (!$k || ($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') { http_response_code(404); exit; }
    csrf_verifier();
    entetes_securite();
    $type = (string)($_GET['type'] ?? 'confirmation');
    if ($type === 'libre') $type = 'message';
    if (!isset(MAIL_TYPES[$type])) $type = 'confirmation';
    if ($type === 'message') { echo mail_commande($k, 'message', ['accueil' => texte('texte_mail', 4000), 'sujet' => texte('sujet', 200), 'apercu' => true])['html']; exit; }
    if ($type === 'proposition') {   // le prix et l'acompte en cours de saisie
        $prix = centimes(texte('prix_final', 12));
        if ($prix !== null) $k['prix_final'] = $prix;
        $k['acompte'] = centimes(texte('acompte', 12)) ?? 0;
    }
    echo mail_commande($k, $type, ['accueil' => texte('accueil', 1500), 'mot' => texte('mot', 1000), 'apercu' => true, 'payer' => !empty($_POST['payer'])])['html'];
    exit;
}

function agenda_boutons(array $k): string {
    if (!$k['retrait_date'] || in_array($k['statut'], ['annulee', 'sans_suite', 'remise'], true)) return '';
    $g = lien_agenda_google($k);
    return '<div class="actions">' . ($g ? lien_bouton($g, icone('agenda') . 'Ajouter à Google Agenda', 'discret', ['target' => '_blank', 'rel' => 'noopener']) : '')
         . lien_bouton(u('agenda', ['id' => $k['id']]), 'Fichier agenda (.ics)', 'discret') . '</div>';
}

/** Sous la conversation, quand une proposition attend : « Confirmer la commande » aussi en bas, avec le jour et l'heure déjà notés
 *  (retour d'Olivier en test, 07/11/2026 : Youngmi lit la réponse du client puis confirme sans remonter). Une fenêtre redit le jour et l'heure. */
function confirmer_en_bas(array $k): string {
    if ($k['statut'] !== 'proposition' || !$k['retrait_date']) return '';
    $quand = retrait_texte($k);
    // Plage complète ou fermée, dimanche, indispo, ou pas de plage : le choix se fait en haut, avec « Confirmer quand même » (audit n° 10, C10-01)
    $alerte = plage_de_commande($k) === null && ($k['mode'] ?? 'retrait') === 'retrait' ? 'Le retrait n\'a pas encore de plage horaire.' : retrait_alerte($k);
    if ($alerte !== '') return '<div class="confirmer-bas"><p><b>Le client a accepté ?</b> <span>' . h($quand) . '</span></p><p class="erreur">' . icone('alerte') . ' ' . h($alerte)
                             . ' <a href="#etape">Confirmer en haut</a></p></div>';
    $prix = number_format(montant_commande($k) / 100, 2, ',', '');
    return '<div class="confirmer-bas"><p><b>Le client a accepté ?</b> <span>' . h($quand) . '</span> · <a href="#etape">changer le jour ou la plage en haut</a></p>'
         . formulaire('confirmer', '<input type="hidden" name="retrait_date" value="' . h((string)$k['retrait_date']) . '"><input type="hidden" name="retrait_heure" value="' . h((string)$k['retrait_heure']) . '">'
             . '<input type="hidden" name="retrait_moment" value="' . h((string)$k['retrait_moment']) . '">'
             . '<input type="hidden" name="prix_final" value="' . h($prix) . '">' . bouton('Confirmer la commande', 'principal'),
             ['class' => 'form-etape', 'data-confirmer' => 'Confirmer la commande pour ' . $quand . ' ?']) . '</div>';
}

/** La frise des étapes d'une commande de particulier (retour d'Olivier en test, 07/11/2026 : Youngmi doit voir où elle en est,
 *  ce qui est fait et ce qui vient). Pas pour les livraisons aux restaurants, ni pour une commande annulée ou sans suite. */
function parcours_commande(array $k): string {
    if (livraison_pro($k) || !in_array($k['statut'], ['demande', 'proposition', 'confirmee', 'remise'], true)) return '';
    $id = (int)$k['id'];
    $rang = ['demande' => 0, 'proposition' => 1, 'confirmee' => 2, 'remise' => 3][$k['statut']];
    $c = client((int)$k['client_id']);
    $faits = [true, $rang >= 1, $rang >= 2, $rang >= 3 || (($ce = confirmation_etat($k)) && $ce['a_jour']), $rang >= 3,
              $c && ($c['avis_demande_le'] || $c['avis_recu_le'])];
    $noms = ['Demande reçue', 'Proposition envoyée', 'Commande confirmée', 'Confirmation envoyée au client', 'Remise au client', 'Avis demandé'];
    $courant = array_search(false, $faits, true);
    $s = '';
    foreach ($noms as $i => $n) {
        $etat = $faits[$i] ? 'fait' : ($i === $courant ? 'courant' : 'avenir');
        $s .= '<li class="pc-' . $etat . '"' . ($etat === 'courant' ? ' aria-current="step"' : '') . '><span class="pc-rond">' . ($faits[$i] ? icone('valider') : ($i + 1)) . '</span>'
            . '<span class="pc-nom">' . h($n) . '</span>' . ($etat === 'courant' ? '<span class="pc-afaire">À faire maintenant</span>' : '') . '</li>';
    }
    // Sur téléphone, les ronds seuls et une ligne qui dit l'étape à faire (la frise reste en haut sans manger l'écran).
    // Elle dit le geste (« à faire : envoyer la proposition »), pas le nom de l'étape une fois faite, qui laissait croire que c'était fait (14/11/2026)
    $afaire = ['', 'envoyer la proposition', 'confirmer la commande', 'envoyer la confirmation au client', 'remettre la commande au client', 'demander un avis'];
    if ($courant !== false) $s .= '<li class="pc-ligne" aria-hidden="true">Étape ' . ($courant + 1) . ' sur 6, à faire : ' . h($afaire[$courant]) . '</li>';
    return '<ol class="parcours" aria-label="Étapes de la commande">' . $s . '</ol>';
}

/** Le grand cadre « prochaine étape » d'une commande, selon où elle en est. */
function etape_suivante(array $k): string {
    $id = (int)$k['id'];
    $email = (string)$k['client_email'];
    $prixDefaut = number_format(montant_commande($k) / 100, 2, ',', '');
    switch ($k['statut']) {
        case 'demande':
            $h = heures_depuis($k['recue_le']);
            $quand = $h >= GESTION_RETARD_HEURES ? '<span class="retard">Reçue il y a ' . attente_lisible($k['recue_le']) . ' : le site promet une réponse sous 24 h.</span>' : 'À répondre avant le ' . h(date_fr(date('Y-m-d H:i:s', strtotime($k['recue_le']) + 86400), 'heure')) . '.';
            // Plus d'acompte (décision d'Olivier du 27/11/2026) : le champ ne reste que pour une commande qui en a déjà un
            $acompteActuel = avec_acompte($k) ? number_format((int)$k['acompte'] / 100, 2, ',', '') : null;
            $gmail = 'https://mail.google.com/mail/?authuser=contact@madamecho.com#search/' . rawurlencode($k['reference']);
            return '<section class="etape"><h2>Prochaine étape : envoyer une proposition</h2><p>' . $quand . '</p>'
                 . '<p class="aide">Indiquez le prix TTC, vérifiez le jour et la plage horaire du retrait dans la commande, puis envoyez.</p>'
                 . bloc_mail_client($k, 'proposition', 'Envoyer la proposition au client',
                       '<div class="ligne-champs">' . champ('prix_final', 'Prix proposé (€ TTC)', $prixDefaut, ['inputmode' => 'decimal', 'data-apercu' => 'apercu-proposition', 'id' => 'f-prix-prop'])
                       . ($acompteActuel !== null ? champ('acompte', 'Acompte demandé (€)', $acompteActuel, ['inputmode' => 'decimal', 'data-apercu' => 'apercu-proposition', 'id' => 'f-acompte-prop'], 'Vide s\'il n\'y en a pas.') : '') . '</div>',
                       '<p class="aide">Vous l\'avez envoyée vous-même ? Notez-la :</p>'
                       . formulaire('proposition', '<div class="ligne-champs">' . champ('prix_final', 'Prix proposé (€ TTC)', $prixDefaut, ['inputmode' => 'decimal'])
                           . ($acompteActuel !== null ? champ('acompte', 'Acompte demandé (€)', $acompteActuel, ['inputmode' => 'decimal'], 'Vide s\'il n\'y en a pas.') : '') . '</div>'
                           . bouton('J\'ai envoyé la proposition', 'secondaire'), ['class' => 'form-etape'])
                       . '<div class="actions">' . lien_bouton($gmail, icone('email') . 'Retrouver la demande dans Gmail', 'discret', ['target' => '_blank', 'rel' => 'noopener']) . '</div>')
                 . formulaire('statut', '<input type="hidden" name="statut" value="sans_suite">' . bouton('Classer sans suite', 'discret'), ['class' => 'form-secondaire'])
                 . '</section>';
        case 'proposition':
            $j = jours_depuis($k['dernier_echange']);
            // Après un refus (plage complète, jour ou plage manquant), le jour, la plage, l'heure et le prix choisis reviennent (audit n° 10, C10-01)
            $cd = date_valide(texte('c_date', 10, $_GET)) ?? (string)$k['retrait_date'];
            $cpl = isset($_GET['c_plage']) && is_string($_GET['c_plage']) && ($_GET['c_plage'] === '' || isset(MOMENTS_TOUS[$_GET['c_plage']])) ? $_GET['c_plage'] : (string)$k['retrait_moment'];
            $ch = isset($_GET['c_heure']) ? heure_valide(texte('c_heure', 5, $_GET)) : (string)$k['retrait_heure'];
            $cprix = isset($_GET['c_prix']) ? texte('c_prix', 12, $_GET) : $prixDefaut;
            $alerteC = retrait_alerte(['retrait_date' => $cd, 'retrait_heure' => $ch, 'retrait_moment' => $cpl] + $k);
            return '<section class="etape" id="etape"><h2>Le client a accepté ?</h2>'
                 . '<p>Proposition envoyée ' . h(date_fr($k['dernier_echange'], 'relative')) . ($j >= GESTION_SANS_SUITE_JOURS ? ' : <span class="dormant">sans nouvelles depuis ' . $j . ' jours, une relance ou « sans suite » ?</span>' : '.') . '</p>'
                 . formulaire('confirmer', '<div class="ligne-champs">' . champ('retrait_date', 'Jour du retrait', $cd, ['type' => 'date', 'required' => true])
                      . liste_choix('retrait_moment', 'Plage horaire', options_plage($cpl), $cpl, ['id' => 'f-plage-confirmer']) . '</div>'
                      . champ('retrait_heure', 'Heure précise (facultatif)', $ch, ['type' => 'time', 'step' => '900'], 'Seulement si vous avez convenu d\'une heure avec le client : la plage suit l\'heure.')
                      . ($alerteC !== '' ? '<p class="erreur">' . icone('alerte') . ' ' . h($alerteC) . '</p>' . case_a_cocher('quand_meme', 'Confirmer quand même (exception convenue avec le client)') : '')
                      . champ('prix_final', 'Prix final (€ TTC)', $cprix, ['inputmode' => 'decimal'])
                      . ((int)$k['acompte'] ? case_a_cocher('acompte_recu', 'Acompte de ' . h(euros((int)$k['acompte'])) . ' reçu', $k['paiement'] === 'acompte_recu') . liste_choix('moyen', 'Moyen de l\'acompte', MOYENS_SAISIE, $k['moyen']) : '')
                      . bouton('Confirmer la commande', 'principal'), ['class' => 'form-etape'])
                 . formulaire('statut', '<input type="hidden" name="statut" value="sans_suite">' . bouton('Classer sans suite', 'discret'), ['class' => 'form-secondaire'])
                 . '</section>';
        case 'confirmee':
            if (livraison_pro($k)) {
                $passe = $k['retrait_date'] && $k['retrait_date'] < aujourdhui();
                return '<section class="etape' . ($passe ? ' etape-alerte' : '') . '"><h2>' . ($passe ? 'Livraison passée : elle a été faite ?' : 'Livraison prévue : ' . h(preg_replace('/ \(livraison\)$/', '', retrait_texte($k)))) . '</h2>'
                     . '<p class="aide">Pas de paiement à la livraison : le restaurant paie la facture Qonto du mois.</p>'
                     . formulaire('remise', '<input type="hidden" name="paiement" value="aucun"><input type="hidden" name="facture" value="' . h($k['facture']) . '">' . bouton('Livrée', 'principal'), ['class' => 'form-etape'])
                     . '</section>';
            }
            $passe = $k['retrait_date'] && $k['retrait_date'] < aujourdhui();
            $ce = confirmation_etat($k);
            $envoyee = $ce && $ce['a_jour'];
            $modifie = $ce && !$ce['a_jour'];   // audit n° 10, C10-04 : le retrait a changé depuis la confirmation
            return '<section class="etape' . ($passe ? ' etape-alerte' : '') . '"><h2>' . ($passe ? 'Retrait passé : la commande a été remise ?' : 'Retrait programmé : ' . h(retrait_texte($k))) . '</h2>'
                 . (!$passe ? '<p class="etape-afaire">' . ($envoyee && in_array((int)$k['id'], array_map(fn($x) => (int)$x['id'], rappels_a_envoyer()), true) ? 'À faire maintenant : envoyer le rappel au client (le retrait est demain).'
                                                                  : ($envoyee ? 'Confirmation envoyée. Prochaine étape, le jour du retrait : touchez « Commande remise au client » en bas de ce cadre.'
                                                                  : ($modifie ? 'À faire maintenant : le retrait a changé, prévenez le client en renvoyant la confirmation (ci-dessous).' : 'À faire maintenant : envoyer la confirmation au client (ci-dessous).'))) . '</p>' : '')
                 . bloc_confirmation_client($k)
                 . bloc_rappel_client($k)
                 . agenda_boutons($k)
                 . formulaire('remise', '<div class="ligne-champs">' . champ('prix_final', 'Prix final (€ TTC)', $prixDefaut, ['inputmode' => 'decimal'])
                      . liste_choix('moyen', 'Payé par', moyens_proposes($k), $k['moyen'] !== '' ? $k['moyen'] : 'carte') . '</div>'
                      . liste_choix('paiement', 'Paiement', ['paye' => 'Payé', 'aucun' => 'Pas encore payé'], 'paye')
                      . champ('facture', 'N° de facture Qonto (si facture)', $k['facture'], ['placeholder' => 'F-2026-013'])
                      . bouton('Commande remise au client', 'principal'), ['class' => 'form-etape'])
                 . '</section>';
        case 'remise':
            if (livraison_pro($k)) {
                $mois = substr((string)($k['retrait_date'] ?? $k['remise_le'] ?? $k['recue_le']), 0, 7);
                return '<section class="etape etape-finie"><h2>Livrée le ' . h(date_fr($k['remise_le'] ?? $k['maj_le'], 'longue')) . '</h2>'
                     . '<p>' . ($k['facture'] !== '' ? 'Facture ' . h($k['facture']) . ($k['paiement'] === 'paye' ? ', payée.' : ', pas encore payée.') : 'Pas encore facturée.') . ' '
                     . '<a href="' . h(u('releve', ['id' => $k['client_id'], 'mois' => $mois])) . '">Voir le relevé de ' . h(mois_texte($mois)) . '</a></p></section>';
            }
            $c = client((int)$k['client_id']);
            $lien = (string)parametre('lien_avis', '');
            $avis = '';
            if ($c && $c['statut'] !== 'efface') {
                if ($c['avis_recu_le']) $avis = '<p>Avis Google reçu le ' . h(date_fr($c['avis_recu_le'], 'longue')) . '. Merci !</p>';
                elseif ($c['avis_demande_le']) $avis = '<p>Avis Google demandé le ' . h(date_fr($c['avis_demande_le'], 'longue')) . '.</p>' . formulaire('avis_recu', bouton(icone('avis') . 'L\'avis est arrivé', 'secondaire'));
                elseif ($lien === '') $avis = '<p class="aide">' . fr_ko('Pour demander un avis Google, ajoutez d\'abord le lien d\'avis de la fiche Google dans <a href="' . h(u('reglages')) . '#avis">Paramètres</a>.',
                    '구글 리뷰를 부탁하려면 먼저 <a href="' . h(u('reglages')) . '#avis">설정</a>에 구글 프로필의 리뷰 링크를 넣어 주세요.') . '</p>';
                else $avis = '<p class="aide">À proposer à tous les clients, sans tri, sans contrepartie ni note demandée (règles de Google).</p>' . bloc_mail_client($k, 'avis', 'Demander un avis Google', '',
                                '<p class="aide">Vous l\'avez demandé vous-même ?</p>' . formulaire('avis_demande', bouton(icone('avis') . 'J\'ai demandé un avis', 'secondaire')), false);
            }
            return '<section class="etape etape-finie"><h2>Remise le ' . h(date_fr($k['remise_le'] ?? $k['maj_le'], 'longue')) . '</h2>' . $avis . '</section>';
        default:
            return '<section class="etape etape-finie"><h2>' . h(STATUTS[$k['statut']]) . ($k['statut'] === 'annulee' && $k['annulee_motif'] !== '' ? ' ' . h($k['annulee_motif']) : '') . '</h2>'
                 . formulaire('statut', '<input type="hidden" name="statut" value="demande">' . bouton('Rouvrir la demande', 'secondaire')) . '</section>';
    }
}

/* ---------- Nouvelle commande, modifier une commande ---------- */
function page_commande_edition(): void {
    $id = entier('id', 1);
    $k = $id ? commande($id) : null;
    if ($id && !$k) rediriger('commandes');
    $clientFixe = $k ? client((int)$k['client_id']) : (entier('client', 1) ? client(entier('client', 1)) : null);
    $erreurs = [];
    $V = variantes_toutes();
    // « Nouvelle livraison » d'un restaurant : type pro, livraison, confirmée, et les quantités de la dernière livraison
    $livraison = !$k && $clientFixe && $clientFixe['type'] === 'professionnel' && !empty($_GET['livraison']);
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        csrf_verifier();
        // Le client
        $cid = $clientFixe ? (int)$clientFixe['id'] : 0;
        if (!$k) {
            $ref = une_ligne(texte('client_ref', 120));
            if (!$cid && preg_match('/CL-\d{4,}/', $ref, $m)) { $cid = (int)val("SELECT id FROM clients WHERE numero = ? AND statut <> 'efface'", [$m[0]]); if (!$cid) $erreurs[] = 'Le client ' . $m[0] . ' n\'existe pas.'; }
            if (!$cid && !$erreurs) {
                $nc = ['type' => choix('c_type', TYPES_CLIENT, 'particulier'), 'prenom' => une_ligne(texte('c_prenom', 60)), 'nom' => une_ligne(texte('c_nom', 80)),
                       'societe' => une_ligne(texte('c_societe', 100)), 'email' => mb_strtolower(une_ligne(texte('c_email', 120))), 'telephone' => une_ligne(texte('c_telephone', 30)),
                       'ville' => une_ligne(texte('c_ville', 60)), 'canal' => choix('canal', CANAUX, 'autre')];
                if ($nc['email'] !== '' && !email_valide($nc['email'])) $erreurs[] = 'L\'email du client n\'est pas valide.';
                // Déjà connu (même email, ou même téléphone sans autre email) : on le reprend, même si son nom n'est pas retapé
                if (!$erreurs && ($e = client_connu($nc['email'], $nc['telephone']))) { $cid = (int)$e['id']; $repris = $e + ['nc' => $nc]; }
                elseif ($nc['nom'] === '' && $nc['societe'] === '') $erreurs[] = 'Choisissez un client existant, ou indiquez au moins le nom du nouveau client.';
                elseif (!$erreurs) $nouveauClient = $nc;
            }
        }
        // Les gâteaux (modele.php : le même travail que l'aperçu du montant et que la carte de l'assistant)
        $lignes = lignes_du_formulaire($_POST['lignes'] ?? null, $k);
        $d = ['canal' => choix('canal', CANAUX, $k['canal'] ?? 'autre'), 'type' => choix('type', TYPES_COMMANDE, $k['type'] ?? 'carte'),
              'retrait_date' => date_valide(texte('retrait_date', 10)), 'retrait_moment' => choix('retrait_moment', ['' => ''] + MOMENTS_TOUS, ''),
              'retrait_heure' => heure_valide(texte('retrait_heure', 5)), 'mode' => choix('mode', MODES, 'retrait'),
              'perso' => texte('perso', 2000), 'besoin' => texte('besoin', 2000), 'lignes' => $lignes]
           // absent de l'envoi (une modification préparée par l'assistant ne le porte pas) : la valeur de la commande reste
           + ($livraison ? [] : ['connu' => choix('connu', ['' => ''] + CONNU_PAR, (string)($k['connu'] ?? ''))]);
        if (!$lignes && $d['perso'] === '' && $d['besoin'] === '') $erreurs[] = 'Ajoutez au moins un gâteau, ou décrivez la demande.';
        $d['retrait_moment'] = plage_alignee($d['retrait_moment'], $d['retrait_heure']);   // une heure précise choisit sa plage (audit n° 10, C10-02)
        // Un retrait qui prend une place (confirmé, à venir) sur une plage complète ou fermée, un dimanche ou une indispo : Youngmi choisit
        // avant que rien ne soit écrit, comme à la confirmation (audit n° 10, C10-01 et C10-11). Seulement si le rendez-vous est nouveau ou change.
        $statutFinal = $k ? (string)$k['statut'] : choix('statut', STATUTS, 'demande');
        $rdvChange = !$k || $d['retrait_date'] !== $k['retrait_date'] || $d['retrait_moment'] !== (string)$k['retrait_moment'] || $d['retrait_heure'] !== (string)$k['retrait_heure'] || $d['mode'] !== $k['mode'];
        $alerteForm = !$livraison && $rdvChange && $statutFinal === 'confirmee' ? retrait_alerte($d + ($k ?? [])) : '';
        if ($alerteForm !== '' && empty($_POST['quand_meme'])) $erreurs[] = 'Rien n\'est enregistré. ' . $alerteForm . ' Changez le jour ou la plage, ou cochez « Exception convenue avec le client » sous la plage.';
        if (!$erreurs) {
            if (!empty($nouveauClient)) $cid = client_creer($nouveauClient + ['premier_contact' => maintenant(), 'dernier_echange' => maintenant()]);
            if (!empty($repris)) client_completer($repris, $repris['nc']['email'], $repris['nc']['telephone'], maintenant(), $repris['nc']['type'] === 'professionnel', $repris['nc']['societe']);
            $prix = centimes(texte('prix_final', 12));
            $acompte = centimes(texte('acompte', 12));
            if ($k) {
                $chg = commande_modifier($id, $d + ['prix_final' => $prix] + (isset($_POST['acompte']) && avec_acompte($k) ? ['acompte' => $acompte ?? 0] : []));
                if ($alerteForm !== '') evenement('agenda', 'Retrait déplacé en exception convenue avec le client : ' . $alerteForm, ['commande' => $id, 'client' => (int)$k['client_id']]);
                // Une demande ou une proposition ne prend pas de place : l'avertissement reste, pour la suite
                $avert = $livraison || $alerteForm !== '' ? '' : retrait_alerte(commande($id) ?? []);
                if ($avert !== '' && $chg !== '') flash('erreur', 'Commande modifiée. Attention : ' . $avert);
                else flash('ok', $chg !== '' ? 'Commande modifiée' . ($alerteForm !== '' ? ', en exception convenue avec le client' : '') . '. Changé : ' . $chg . '.' : 'Rien n\'a changé dans la commande.');
            } else {
                $ref = strtoupper(une_ligne(texte('reference', 20)));
                $statut = choix('statut', STATUTS, 'demande');
                if ($d['type'] === 'pro' && $d['mode'] === 'livraison' && in_array($statut, ['confirmee', 'remise'], true) && !$d['retrait_date']) $d['retrait_date'] = aujourdhui();
                $id = commande_creer($d + ['client_id' => $cid, 'statut' => 'demande', 'origine' => 'Commande saisie à la main (' . (CANAUX[$d['canal']] ?? '') . ')']
                                     + (preg_match('/^MC-\d{6}-[0-9A-F]{4}$/', $ref) && !val("SELECT 1 FROM commandes WHERE reference = ?", [$ref]) ? ['reference' => $ref] : []));
                if ($prix !== null) commande_modifier($id, ['prix_final' => $prix]);   // une nouvelle commande n'a jamais d'acompte (C10-07)
                if ($statut !== 'demande') commande_statut($id, $statut);
                if ($statut === 'remise') commande_paiement($id, choix('paiement', paiements_proposes(['acompte' => 0, 'paiement' => 'aucun']), $d['type'] === 'pro' && $d['mode'] === 'livraison' ? 'aucun' : 'paye'), choix('moyen', MOYENS_SAISIE, ''), null, '');
                $note = texte('note', 2000);
                if ($note !== '') commentaire($note, $id, $cid);
                // Accusé de réception au client, tout seul (demande d'Olivier du 11/11/2026, exception à R-01) : pas pour une livraison de la gamme pro
                $accuse = $livraison ? 'sans' : accuser_reception_commande($id);
                $accuseTexte = ['envoye' => ' Le client a reçu l\'accusé de réception par email.', 'echec' => ' L\'accusé de réception n\'a pas pu partir : prévenez Olivier.'][$accuse] ?? '';
                if ($livraison && empty($repris)) flash('ok', 'Livraison enregistrée.');
                else {
                    if ($alerteForm !== '') evenement('agenda', 'Retrait saisi en exception convenue avec le client : ' . $alerteForm, ['commande' => $id, 'client' => $cid]);
                    $avert = $livraison || $alerteForm !== '' ? '' : retrait_alerte(commande($id) ?? []);   // une demande saisie sur une plage complète : on prévient
                    flash($avert !== '' ? 'erreur' : 'ok', (!empty($repris) ? 'Commande créée, sur la fiche de ' . client_nom($repris) . ' (' . $repris['numero'] . '), retrouvée par son ' . ($repris['par'] === 'email' ? 'email' : 'téléphone') . '.' : 'Commande créée.') . $accuseTexte
                          . ($avert !== '' ? ' Attention : ' . $avert : ''));
                }
            }
            rediriger('commande', ['id' => $id]);
        }
    }
    // Le formulaire
    $src = $_SERVER['REQUEST_METHOD'] === 'POST' ? $_POST : [];
    $val = fn(string $n, $def = '') => isset($src[$n]) && is_string($src[$n]) ? $src[$n] : $def;
    $titre = $k ? 'Modifier ' . $k['reference'] : ($livraison ? 'Nouvelle livraison' : 'Nouvelle commande');
    $c = titre_page(h($titre), $k ? '<span translate="no">' . h(commande_client_nom($k)) . '</span>'
                    : ($livraison ? '<span translate="no">' . h(client_nom($clientFixe)) . '</span> · prix HT de la gamme pro, facturés en fin de mois' : 'Demande reçue hors du site, ou vente déjà faite'), '',
                    $k ? u('commande', ['id' => $k['id']]) : ($clientFixe ? u('client', ['id' => $clientFixe['id']]) : u('commandes')));
    if ($erreurs) $c .= '<div class="erreur" role="alert">' . implode('<br>', array_map(fn($e) => h($e), $erreurs)) . '</div>';
    $f = '';
    // Client
    if ($clientFixe) {
        $f .= bloc('Client', '<p><b translate="no">' . h(client_nom($clientFixe)) . '</b> <span class="petit">' . h($clientFixe['numero']) . '</span></p>');
    } else {
        $opts = '';
        foreach (clients_lister('', 'actifs') as $cl) $opts .= '<option value="' . h($cl['numero'] . ' · ' . client_nom($cl)) . '">';
        $f .= bloc('Client', champ('client_ref', 'Client déjà connu', $val('client_ref'), ['list' => 'liste-clients', 'placeholder' => 'Tapez un nom ou CL-…', 'autocomplete' => 'off']) . '<datalist id="liste-clients">' . $opts . '</datalist>'
            . '<details class="replie"' . ($val('c_nom') !== '' || $val('c_societe') !== '' ? ' open' : '') . '><summary>Ou un nouveau client</summary>'
            . liste_choix('c_type', 'Type', TYPES_CLIENT_LONGS, $val('c_type', 'particulier'))
            . '<div class="ligne-champs">' . champ('c_prenom', 'Prénom', $val('c_prenom'), ['autocomplete' => 'off', 'autocapitalize' => 'words']) . champ('c_nom', 'Nom de famille', $val('c_nom'), ['autocomplete' => 'off', 'autocapitalize' => 'words']) . '</div>'
            . champ('c_societe', 'Entreprise ou restaurant', $val('c_societe'), ['autocomplete' => 'off'])
            . '<div class="ligne-champs">' . champ('c_email', 'Email', $val('c_email'), ['type' => 'email', 'autocomplete' => 'off']) . champ('c_telephone', 'Téléphone', $val('c_telephone'), ['type' => 'tel', 'autocomplete' => 'off']) . '</div>'
            . champ('c_ville', 'Ville', $val('c_ville'), ['autocomplete' => 'off']) . '</details>');
    }
    // Demande
    $f .= bloc($livraison ? 'La livraison' : 'La demande', '<div class="ligne-champs">' . liste_choix('canal', 'Reçue par', CANAUX, $val('canal', $k['canal'] ?? ($livraison ? 'restaurant' : (is_string($_GET['ref'] ?? null) ? 'site' : 'instagram'))))
        . liste_choix('type', 'Type', TYPES_COMMANDE, $val('type', $k['type'] ?? ($livraison ? 'pro' : 'carte'))) . '</div>'
        // « Comment le client a connu Madame Cho » (14/11/2026) : sa réponse sur le site, ou ce qu'il dit au téléphone ; compté dans les Statistiques
        // (pas pour un restaurant : ni sur une nouvelle livraison, ni sur une commande pro déjà enregistrée)
        . ($livraison || ($k && $k['type'] === 'pro') ? '' : liste_choix('connu', 'Vous a connue par', ['' => 'Non précisé'] + CONNU_PAR, $val('connu', $k['connu'] ?? '')))
        . ($k ? '' : champ('reference', 'Référence MC-… si elle existe', $val('reference', is_string($_GET['ref'] ?? null) ? strtoupper($_GET['ref']) : ''), ['placeholder' => 'MC-261106-1A2B', 'pattern' => 'MC-[0-9]{6}-[0-9A-Fa-f]{4}'])));
    // Gâteaux
    $groupes = []; $gpro = [];
    foreach ($V as $cle => $v) {
        if (!empty($v['pro'])) $gpro[$cle] = $v['nom'] . ' · ' . euros($v['ht']) . ' HT ' . $v['libelle'];
        else $groupes[$v['nom']][$cle] = $v['libelle'] . ' · ' . euros($v['prix']) . ($v['plaque'] ? '' : ' la pièce');
    }
    $proDabord = $livraison || ($k && $k['type'] === 'pro') || ($clientFixe && $clientFixe['type'] === 'professionnel');
    $gl = fr_ko('Gamme pro (restaurants, prix HT)', '업체용 제품 (레스토랑, 부가세 별도)');   // étiquette d'un groupe de la liste : pas traduite après coup
    if ($gpro) $groupes = $proDabord ? [$gl => $gpro] + $groupes : $groupes + [$gl => $gpro];
    $existantes = $k ? $k['lignes_tab'] : ($livraison ? derniere_livraison((int)$clientFixe['id'], $V) : []);
    if ($src) $existantes = [];
    $rows = '';
    $i = 0;
    $ligne = function (int $i, string $v, string $q, string $plaque, array $extra = []) use ($groupes, $livraison): string {
        $opts = ['' => $livraison ? '— Choisir un produit —' : '— Choisir un gâteau —'] + $extra + $groupes;
        $ap = $livraison ? [] : ['data-apercu' => 'apercu-montant'];   // le montant se recalcule pendant la saisie (audit n° 17, C17-02)
        return '<div class="ligne-gateau">' . liste_choix('lignes[' . $i . '][v]', $livraison ? 'Produit' : 'Gâteau', $opts, $v, ['id' => 'l' . $i . 'v'] + $ap)
             . champ('lignes[' . $i . '][q]', 'Quantité', $q, ['type' => 'number', 'min' => '1', 'max' => '999', 'inputmode' => 'numeric', 'id' => 'l' . $i . 'q'] + $ap)
             . ($livraison ? '' : champ('lignes[' . $i . '][plaque]', 'Plaque en chocolat', $plaque, ['maxlength' => '60', 'id' => 'l' . $i . 'p', 'placeholder' => 'Prénom, message (gâteaux entiers)'])) . '</div>';
    };
    foreach ($existantes as $l) {
        $v = (string)($l['v'] ?? '');
        $extra = [];
        if (!isset($V[$v])) { $v = 'ancien:' . md5(json_encode($l)); $extra = [$v => $l['nom'] . (($l['libelle'] ?? '') !== '' ? ', ' . $l['libelle'] : '') . ' (hors carte)']; }
        $rows .= $ligne($i++, $v, (string)$l['q'], (string)($l['plaque'] ?? ''), $extra);
    }
    if ($src && is_array($src['lignes'] ?? null)) foreach ($src['lignes'] as $l) if (is_array($l)) $rows .= $ligne($i++, (string)($l['v'] ?? ''), (string)($l['q'] ?? ''), (string)($l['plaque'] ?? ''));
    $vides = $i ? 0 : 1;
    for ($n = 0; $n < $vides; $n++) $rows .= $ligne($i++, '', '', '');
    $f .= bloc($livraison ? 'Les produits' : 'Les gâteaux', '<div id="lignes" data-prochain="' . $i . '">' . $rows . '</div>'
        . '<template id="modele-ligne">' . $ligne(999, '', '', '') . '</template>'
        . '<button type="button" class="btn discret" data-ajouter-ligne="modele-ligne" data-cible="lignes">' . icone('ajouter') . 'Une ligne de plus</button>'
        . zone('perso', 'Gâteau personnalisé', $val('perso', $k['perso'] ?? ''), ['rows' => '3', 'maxlength' => '2000'], 'Personnes, saveurs, couleurs, décor. Allergie : l\'ingrédient à éviter, sans info de santé.')
        . zone('besoin', 'Demande d\'un professionnel', $val('besoin', $k['besoin'] ?? ''), ['rows' => '2', 'maxlength' => '2000']));
    // Retrait
    $f .= bloc($livraison ? 'Le jour' : 'Le retrait', '<div class="ligne-champs">' . champ('retrait_date', 'Jour', $val('retrait_date', (string)($k['retrait_date'] ?? ($livraison ? aujourdhui() : ''))), ['type' => 'date'])
        . liste_choix('retrait_moment', 'Plage horaire', options_plage((string)$val('retrait_moment', $k['retrait_moment'] ?? '')), $val('retrait_moment', $k['retrait_moment'] ?? '')) . '</div>'
        . '<div class="ligne-champs">' . champ('retrait_heure', 'Heure précise (facultatif)', $val('retrait_heure', $k['retrait_heure'] ?? ''), ['type' => 'time', 'step' => '900'], 'La plage suit l\'heure.')
        . liste_choix('mode', 'Mode', MODES, $val('mode', $k['mode'] ?? ($livraison ? 'livraison' : 'retrait'))) . '</div>'
        . (($alerteForm ?? '') !== '' ? '<p class="erreur">' . icone('alerte') . ' ' . h($alerteForm) . '</p>' . case_a_cocher('quand_meme', 'Exception convenue avec le client : enregistrer quand même') : ''));
    // Montants et étape
    $pf = $k && $k['prix_final'] !== null ? number_format((int)$k['prix_final'] / 100, 2, ',', '') : '';
    $ac = $k && (int)$k['acompte'] ? number_format((int)$k['acompte'] / 100, 2, ',', '') : '';
    // Le montant avant d'enregistrer (audit n° 17, C17-02) : gâteaux au prix à l'unité, offre Duo de bûches, total, prix final gardé et,
    // pour une commande qui existe, le montant d'avant. Calculé par la gestion elle-même (commande_montants_apres), au chargement puis
    // à chaque changement d'un gâteau, d'une quantité ou du prix final (gestion.js, data-apercu) : « Enregistrer » attend qu'il soit à jour.
    $apercu = '';
    if (!$livraison) {
        $lignesVues = $src ? lignes_du_formulaire($src['lignes'] ?? null, $k) : ($k ? $k['lignes_tab'] : []);
        $prixVu = $src ? centimes(is_string($src['prix_final'] ?? null) ? $src['prix_final'] : '') : ($k && $k['prix_final'] !== null ? (int)$k['prix_final'] : null);
        $apercu = '<div class="apercu-montant" id="apercu-montant" aria-live="polite" data-source="' . h(u('commande-montant', $k ? ['id' => $k['id']] : [])) . '" data-echec="'
                . h(fr_ko('Le montant n\'a pas pu être recalculé. Il le sera à l\'enregistrement : vérifiez-le ensuite sur la commande.', '금액을 다시 계산하지 못했어요. 저장할 때 계산되니, 저장한 뒤 주문 화면에서 확인해 주세요.'))
                . '">' . montant_apercu($k, $lignesVues, $prixVu) . '</div>';
    }
    $m = $livraison ? '' : $apercu . '<div class="ligne-champs">' . champ('prix_final', 'Prix final (€ TTC)', $val('prix_final', $pf), ['inputmode' => 'decimal', 'data-apercu' => 'apercu-montant'], 'Vide : le total des gâteaux.') . ($k && avec_acompte($k) ? champ('acompte', 'Acompte (€)', $val('acompte', $ac), ['inputmode' => 'decimal']) : '') . '</div>';
    if ($livraison) {
        $m .= liste_choix('statut', 'Où en est-elle ?', ['confirmee' => 'À livrer', 'remise' => 'Déjà livrée'], $val('statut', 'confirmee'))
            . '<input type="hidden" name="paiement" value="aucun">'
            . zone('note', 'Commentaire (facultatif)', $val('note'), ['rows' => '2', 'maxlength' => '2000']);
    } elseif (!$k) {
        $m .= liste_choix('statut', 'Où en est-elle ?', ['demande' => 'Demande reçue, à répondre', 'proposition' => 'Proposition déjà envoyée', 'confirmee' => 'Déjà confirmée', 'remise' => 'Déjà remise (vente faite)'], $val('statut', 'demande'))
            . '<div class="ligne-champs" data-si="f-statut=remise">' . liste_choix('paiement', 'Paiement', ['paye' => 'Payé', 'aucun' => 'Pas encore payé'], $val('paiement', 'paye')) . liste_choix('moyen', 'Payé par', MOYENS_SAISIE, $val('moyen', 'carte')) . '</div>'
            . zone('note', 'Commentaire (facultatif)', $val('note'), ['rows' => '2', 'maxlength' => '2000']);
    }
    $f .= bloc($livraison ? 'Où en est-elle ?' : 'Montant', $m);
    $f .= '<div class="barre-enregistrer">' . bouton($k ? 'Enregistrer les changements' : ($livraison ? 'Enregistrer la livraison' : 'Créer la commande'), 'principal large') . '</div>';
    $c .= formulaire('enregistrer', $f, ['class' => 'form-commande']);
    mise_en_page($titre, $c, 'commandes');
}

/* ---------- Fichier agenda (.ics) d'une commande : ?p=agenda&id=… (l'agenda lui-même est dans pages-agenda.php) ---------- */
/** L'aperçu du montant d'une commande pendant la saisie (audit n° 17, C17-02) : le formulaire « Modifier la commande » ou « Nouvelle
 *  commande » est envoyé tel qu'il est rempli, et rien n'est enregistré. Répond le contenu du cadre « apercu-montant ». */
function page_commande_montant(): void {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') { http_response_code(404); exit; }
    csrf_verifier();
    entetes_securite();
    $id = entier('id', 1);
    $k = $id ? commande($id) : null;
    if ($id && !$k) { http_response_code(404); exit; }
    echo traduire_page(montant_apercu($k, lignes_du_formulaire($_POST['lignes'] ?? null, $k), centimes(texte('prix_final', 12))));
    exit;
}
/** Le contenu de l'aperçu : un petit tableau et, s'il le faut, une phrase d'attention. $k : la commande modifiée (null : nouvelle). */
function montant_apercu(?array $k, array $lignes, ?int $prixFinal): string {
    if (!$k && !$lignes && $prixFinal === null) return '<p class="aide">Le montant s\'affiche ici dès qu\'un gâteau est choisi.</p>';
    $m = commande_montants_apres($k, $lignes, $prixFinal);
    $a = $m['avant'];
    $l = fn(string $nom, string $valeur, string $classe = ''): string => '<tr' . ($classe !== '' ? ' class="' . $classe . '"' : '') . '><td>' . $nom . '</td><td class="nombre">' . h($valeur) . '</td></tr>';
    $rows = '';
    if ($a) $rows .= $l('Montant avant ce changement', euros($a['montant']), 'avant');
    if ($m['remise'] > 0 || ($a && $a['remise'] > 0)) {
        $rows .= $l('Gâteaux au prix à l\'unité', euros($m['brut']));
        $rows .= $l('Offre Duo de bûches', $m['remise'] > 0 ? '− ' . euros($m['remise']) : 'aucune');
    }
    $rows .= $l('Total des gâteaux', euros($m['total']));
    if ($prixFinal !== null) $rows .= $l('Prix final fixé', euros($prixFinal));
    $rows .= $l('Montant de la commande', euros($m['montant']), 'montant');
    $notes = [];
    // Un prix final fixé ne suit jamais le total : c'est dit quand les deux diffèrent
    if ($prixFinal !== null && $prixFinal !== $m['total']) $notes[] = ['erreur', 'Le prix final ne suit pas le total des gâteaux : le client paie le prix final. Changez-le, ou videz-le pour reprendre le total.'];
    if ($a && $a['remise'] > 0 && $m['remise'] === 0) $notes[] = ['erreur', 'L\'offre Duo ne s\'applique plus : il faut deux bûches.'];
    elseif ($a && $a['remise'] !== $m['remise']) $notes[] = ['aide', 'L\'offre Duo change avec les bûches de la commande.'];
    // Une commande passée avant l'offre, avec au moins deux bûches : pas de remise tant que ses bûches ne changent pas
    if ($k && !$m['regle'] && $m['buches'] >= 2 && duo_regle_du_jour()) $notes[] = ['aide', 'Commande passée avant l\'offre Duo : son prix ne change pas tout seul. Pour accorder l\'offre, écrivez le prix final.'];
    if ($a && $a['montant'] !== $m['montant'] && in_array($k['paiement'], ['paye', 'acompte_recu'], true)) $notes[] = ['erreur', 'Cette commande est déjà payée : la différence est à voir avec le client.'];
    $h = '<table class="tableau lignes-cmd"><tbody>' . $rows . '</tbody></table>';
    foreach ($notes as [$classe, $texte]) $h .= '<p class="' . $classe . '">' . ($classe === 'erreur' ? icone('alerte') . ' ' : '') . h($texte) . '</p>';
    return $h;
}

function page_agenda_ics(): void {
    $k = commande_depuis_requete();
    if (!$k || !creneau($k)) rediriger('commandes');
    envoyer_ics($k, false);
}

/** Le texte d'un fichier agenda : pour Youngmi (titre avec le client, prix) ou pour le client (rdv_client_*). */
function ics_texte(array $k, bool $client): string {
    $c = creneau($k);
    $f = fn($s) => date('Ymd\THis', strtotime($s));
    $esc = fn($s) => str_replace(["\\", ";", ",", "\n"], ["\\\\", "\\;", "\\,", "\\n"], $s);
    $titre = $client ? rdv_client_titre($k) : agenda_titre($k);
    $details = $client ? rdv_client_details($k) : $k['reference'] . "\n" . lignes_email($k);
    // Le fuseau de Paris décrit dans le fichier (Outlook en a besoin), et les lignes pliées à 75 octets (norme iCalendar)
    $fuseau = "BEGIN:VTIMEZONE\r\nTZID:Europe/Paris\r\nBEGIN:DAYLIGHT\r\nTZOFFSETFROM:+0100\r\nTZOFFSETTO:+0200\r\nTZNAME:CEST\r\nDTSTART:19700329T020000\r\nRRULE:FREQ=YEARLY;BYMONTH=3;BYDAY=-1SU\r\nEND:DAYLIGHT\r\n"
            . "BEGIN:STANDARD\r\nTZOFFSETFROM:+0200\r\nTZOFFSETTO:+0100\r\nTZNAME:CET\r\nDTSTART:19701025T030000\r\nRRULE:FREQ=YEARLY;BYMONTH=10;BYDAY=-1SU\r\nEND:STANDARD\r\nEND:VTIMEZONE\r\n";
    $ics = "BEGIN:VCALENDAR\r\nVERSION:2.0\r\nPRODID:-//Madame Cho//Gestion//FR\r\nCALSCALE:GREGORIAN\r\nMETHOD:PUBLISH\r\n" . $fuseau . "BEGIN:VEVENT\r\n"
         . 'UID:' . ($client ? 'rdv-' : '') . strtolower($k['reference']) . '@madamecho.com' . "\r\n" . 'DTSTAMP:' . gmdate('Ymd\THis\Z') . "\r\n"
         . 'DTSTART;TZID=Europe/Paris:' . $f($c[0]) . "\r\n" . 'DTEND;TZID=Europe/Paris:' . $f($c[1]) . "\r\n"
         . 'SUMMARY:' . $esc($titre) . "\r\n" . 'LOCATION:' . $esc('4 avenue du Château, 92190 Meudon') . "\r\n"
         . 'DESCRIPTION:' . $esc($details) . "\r\n"
         . "BEGIN:VALARM\r\nTRIGGER:-P1D\r\nACTION:DISPLAY\r\nDESCRIPTION:" . $esc('Demain : ' . $titre) . "\r\nEND:VALARM\r\nEND:VEVENT\r\nEND:VCALENDAR\r\n";
    return implode("\r\n", array_map('MadameCho\\Gestion\\ics_plier', explode("\r\n", $ics)));
}
function ics_plier(string $ligne): string {
    $sortie = '';
    $max = 75;   // 75 octets par ligne, l'espace de début des lignes suivantes compris
    while (strlen($ligne) > $max) {
        $n = $max;
        while ($n > 1 && (ord($ligne[$n]) & 0xC0) === 0x80) $n--;   // ne jamais couper un caractère accentué
        $sortie .= substr($ligne, 0, $n) . "\r\n ";
        $ligne = substr($ligne, $n);
        $max = 74;
    }
    return $sortie . $ligne;
}
function envoyer_ics(array $k, bool $client): void {
    header('Content-Type: text/calendar; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . ($client ? 'retrait-madame-cho-' : 'retrait-') . strtolower($k['reference']) . '.ics"');
    header('Cache-Control: no-store, private');
    header('X-Robots-Tag: noindex, nofollow, noarchive');
    header('X-Content-Type-Options: nosniff');
    echo ics_texte($k, $client);
    exit;
}

/* ---------- Le retrait dans l'agenda du client : ?p=rdv&c=<id>-<jeton>[&vers=google] (page publique, voir vues.php) ---------- */
function page_rdv(): void {
    $c = is_string($_GET['c'] ?? null) ? $_GET['c'] : '';
    $k = preg_match('/^(\d{1,9})-([0-9a-f]{24})$/', $c, $m) ? commande((int)$m[1]) : null;
    if (!$k || !hash_equals(rdv_jeton($k), $m[2]) || !rdv_client_possible($k) || !creneau($k)) {
        entetes_securite();
        http_response_code(404);
        echo '<!doctype html><html lang="fr" translate="no"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
           . '<meta name="robots" content="noindex, nofollow"><title>Madame Cho</title><link rel="stylesheet" href="' . h(fichier_versionne('gestion.css')) . '"></head>'
           . '<body class="deconnecte"><main class="page etroite"><h1>Ce rendez-vous n\'est plus disponible</h1>'
           . '<p>La commande a peut-être changé ou été annulée. Pour toute question : 06 61 31 17 79 (appel, SMS ou WhatsApp) ou contact@madamecho.com.</p>'
           . '<p><a href="https://madamecho.com/">madamecho.com</a></p></main></body></html>';
        exit;
    }
    if (($_GET['vers'] ?? '') === 'google') {
        $cr = creneau($k);
        $f = fn($s) => date('Ymd\THis', strtotime($s));
        header('Cache-Control: no-store, private');
        header('X-Robots-Tag: noindex, nofollow, noarchive');
        header('Location: https://calendar.google.com/calendar/render?' . http_build_query(['action' => 'TEMPLATE', 'text' => rdv_client_titre($k), 'dates' => $f($cr[0]) . '/' . $f($cr[1]),
            'ctz' => 'Europe/Paris', 'details' => rdv_client_details($k), 'location' => '4 avenue du Château, 92190 Meudon']), true, 302);
        exit;
    }
    envoyer_ics($k, true);
}

/* ---------- Fiche de production ---------- */
function page_production(): void {
    $du = date_valide(texte('du', 10, $_GET)) ?? aujourdhui();
    $jours = choix('jours', ['1' => 'Ce jour', '2' => '2 jours', '7' => '7 jours'], '1');
    $au = date('Y-m-d', strtotime($du . ' +' . ((int)$jours - 1) . ' days'));
    $ks = lignes("SELECT k.*, c.nom AS client_nom, c.prenom AS client_prenom, c.societe AS client_societe, c.type AS client_type, c.statut AS client_statut, c.numero AS client_numero
                  FROM commandes k JOIN clients c ON c.id = k.client_id WHERE k.statut = 'confirmee' AND k.retrait_date BETWEEN ? AND ?
                  ORDER BY k.retrait_date, " . ORDRE_DANS_LA_JOURNEE, [$du, $au]);
    $total = [];
    $parJour = [];
    foreach ($ks as $k) {
        $k['lignes_tab'] = json_decode($k['lignes'], true) ?: [];
        $parJour[$k['retrait_date']][] = $k;
        foreach ($k['lignes_tab'] as $l) {
            $cle = $l['nom'] . ' · ' . $l['libelle'];
            $total[$cle] = ($total[$cle] ?? 0) + (int)$l['q'];
        }
    }
    ksort($total);
    $c = titre_page('Fiche de production', 'Commandes confirmées, à imprimer pour l\'atelier',
        '<button type="button" class="btn discret" data-imprimer>' . icone('imprimer') . 'Imprimer</button>');
    $c .= '<form class="filtres" method="get" action=""><input type="hidden" name="p" value="production">'
        . champ('du', 'À partir du', $du, ['type' => 'date', 'data-auto' => true]) . liste_choix('jours', 'Sur', ['1' => 'Ce jour', '2' => '2 jours', '7' => '7 jours'], $jours, ['data-auto' => true])
        . '<noscript>' . bouton('Afficher', 'secondaire') . '</noscript></form>';
    $periode = $du === $au ? ucfirst(date_fr($du, 'jour')) : 'Du ' . date_fr($du, 'jour') . ' au ' . date_fr($au, 'jour');
    $c .= '<h2 class="imprime-titre">' . h($periode) . '</h2>';
    if (!$ks) { $c .= '<p class="vide">Aucune commande confirmée sur cette période.</p>'; mise_en_page('Production', $c, 'production', 'page-production'); }
    $t = '';
    foreach ($total as $l => $q) $t .= '<tr><td class="nombre">' . $q . '</td><td translate="no">' . h($l) . '</td></tr>';
    $c .= bloc('À préparer en tout', '<table class="tableau"><tbody>' . $t . '</tbody></table>');
    foreach ($parJour as $d => $liste) {
        $s = '';
        foreach ($liste as $k) {
            $lg = '';
            foreach ($k['lignes_tab'] as $l) $lg .= '<li><b>' . (int)$l['q'] . ' ×</b> <span translate="no">' . h($l['nom']) . (($l['libelle'] ?? '') !== '' ? ', ' . h($l['libelle']) : '') . '</span>' . (($l['plaque'] ?? '') !== '' ? ' · <span class="plaque">plaque « ' . h($l['plaque']) . ' »</span>' : '') . '</li>';
            if ($k['perso'] !== '') $lg .= '<li><b>Personnalisé :</b> <span translate="no" lang="fr">' . nl2br(h($k['perso'])) . '</span></li>';
            if ($k['besoin'] !== '') $lg .= '<li><b>Pro :</b> <span translate="no" lang="fr">' . nl2br(h($k['besoin'])) . '</span></li>';
            $reste = montant_commande($k) - ($k['paiement'] === 'acompte_recu' ? (int)$k['acompte'] : 0);
            $pay = $k['paiement'] === 'paye' ? 'payé' : (livraison_pro($k) ? 'livraison, facture du mois' : 'à encaisser : ' . euros($reste));
            $quand = $k['retrait_heure'] !== '' ? str_replace(':', ' h ', $k['retrait_heure']) : (MOMENTS_COURTS[$k['retrait_moment']] ?? '');
            $s .= '<article class="fiche-prod"><header><span class="heure">' . h($quand) . '</span><b translate="no">' . h(commande_client_nom($k)) . '</b><span class="petit">' . h($k['reference']) . ' · ' . h($pay) . '</span></header><ul>' . $lg . '</ul>'
                . ($k['probleme'] ? '<p class="probleme-note">' . h(fr_ko('Problème : ', '문제: ')) . '<span translate="no" lang="fr">' . h($k['probleme_note']) . '</span></p>' : '') . '</article>';
        }
        $c .= bloc(h(ucfirst(date_fr($d, 'jour'))), $s, 'jour-prod');
    }
    mise_en_page('Production', $c, 'production', 'page-production');
}

/* ---------- Rapprochement avec Qonto, sur la fiche de la commande (FR-030) ---------- */
function rapprochement_texte(array $k): string {
    $ref = (string)$k['qonto_ref'];
    if ($ref !== '' && (string)$k['qonto_par'] === PAIEMENT_PAR)   // payé en ligne : constaté par Qonto lui-même, rien à rapprocher (spécification 006)
        return '<span class="paiement p-paye">' . h('Payé en ligne') . '</span> · <span translate="no">' . h($ref) . '</span> · ' . h(date_fr($k['qonto_le'], 'heure'));
    if ($ref === RAPPROCHEMENT_HORS) return '<span class="paiement p-paye">Vérifiée hors Qonto</span> · <span translate="no">' . h($k['qonto_par']) . '</span> · ' . h(date_fr($k['qonto_le'], 'heure'));
    if ($ref !== '') return '<span class="paiement p-paye">Rapproché</span> ' . rapprochement_ref_texte($ref) . ' · '
        . ((string)$k['qonto_par'] === RAPPROCHEMENT_PAR ? '<span>' . h('retrouvé tout seul') . '</span>' : '<span translate="no">' . h($k['qonto_par']) . '</span>') . ' · ' . h(date_fr($k['qonto_le'], 'heure'));
    if (!rapprochement_attendu($k)) return in_array($k['paiement'], ['paye', 'acompte_recu'], true) && $k['moyen'] === 'especes' ? 'Espèces : pas de rapprochement' : '';
    $suivi = rapprochement_suivi($k);
    return '<span class="paiement p-acompte-demande">À rapprocher</span>' . ($k['moyen'] === '' ? ' · ' . h('Moyen non noté') : '')
        . (qonto_relie() ? ' · <span>' . h($suivi ? 'La gestion le cherche toute seule dans Qonto' : 'Payé avant le suivi automatique : jamais signalé') . '</span>' : '');
}
function rapprochement_formulaire(array $k): string {
    if ((string)$k['qonto_par'] === PAIEMENT_PAR) return '';
    if ((string)$k['qonto_ref'] !== '') return '<details class="replie"><summary>Retirer le rapprochement</summary>'
        . formulaire('derapprocher', '<p class="aide">' . h((string)$k['qonto_par'] === RAPPROCHEMENT_PAR ? 'Si la gestion s\'est trompée, retirez-le : elle ne le refera pas toute seule.' : 'Si la référence est fausse, retirez-la : le paiement revient dans la liste « À rapprocher ».') . '</p>' . bouton('Retirer le rapprochement', 'discret')) . '</details>';
    if (!rapprochement_attendu($k)) return '';
    return '<details class="replie"><summary>Rapprocher avec Qonto</summary>'
        . formulaire('rapprocher', champ('qonto_ref', 'Référence de l\'opération dans Qonto', '', ['maxlength' => '120', 'autocomplete' => 'off', 'required' => true],
            'Montant à retrouver : ' . h(euros(rapprochement_montant($k))) . '. Dans Qonto, ouvrez l\'opération (versement Tap to Pay ou virement reçu) et copiez sa référence. Un nom ou un montant seuls ne suffisent pas.')
            . bouton('Noter rapprochée', 'secondaire'))
        . '</details>';
}
