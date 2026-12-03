# Plan: L'assistant personnel sur l'accueil de la gestion

**Spec**: [spec.md](spec.md)

## Chemin des données

Agents d'Olivier (IA) → onglet « Assistant personnel » du Journal des emails (colonnes A à F, lignes ajoutées en bas)
→ script « Réponses des clients » de contact@ (toutes les 5 minutes) → `?p=personnel&etape=depot` de la gestion (clé du
script ; rend pris, refus, attente) → table `messages_personnel` → bloc de l'accueil ; « Transmis » ou « Refusé » ajouté
à la fin de l'onglet « Assistant personnel (retours) ». Retour : réponse de Youngmi (`rev` + 1) →
`?p=personnel&etape=reponses` → ligne ajoutée à la fin de l'onglet des retours (`appendRow`) → accusé `rapporte` avec le
numéro. Nettoyage : identifiants des messages d'un client effacé (liste `personnel_a_nettoyer`, rendue avec les
réponses) et messages de plus de 12 mois (le script, une fois par jour) → textes vidés dans les deux onglets → accusé
`rapporte` (`nettoye`). Aucune IA n'a de clé ni de compte dans la gestion (constitution II).

## Constitution Check

| Principe | Vérification | État |
| --- | --- | --- |
| I. Dépôt public | Ni clé, ni identifiant de document, ni donnée réelle dans le code, la spec ou les essais ; la clé du script reste en empreinte ; essais sur base fictive | OK |
| II. Rien d'irréversible | Aucune IA n'a de clé ni de compte : les agents écrivent dans l'onglet, le script de contact@ porte ; aucun email ; « À discuter » prépare une question sans l'envoyer ; publication sur feu vert | OK (feu vert à demander) |
| III. Fiche produit | Sans objet | OK |
| IV. Données personnelles | Un nom de client seulement s'il sert l'action ; 12 mois dans la gestion et dans les deux onglets ; nom et coordonnées retirés à l'effacement du client, dans la gestion aussitôt et dans les onglets au passage suivant du script ; page Confidentialité alignée sur ces garanties dans la même version ; registre des traitements AVANT la publication (T032), avec où vivent les onglets, leur durée et leur nettoyage (audit n° 14, C14-03, C14-04) | OK sous condition |
| V. Simple et sobre | Aucun nouveau service : script et classeur déjà en place ; droit « spreadsheets » limité par le code à un classeur et à ses deux onglets ; ligne « Outils digitaux » avant l'allumage (T017, choix d'Olivier du 03/12) | OK sous condition |
| VI. Téléphone, coréen | Textes dans `coreen.php`, manuel et « Quoi de neuf » FR/KO ; 44 px, 320 px ; clavier (ordre, focus, Entrée sans effet) | OK |
| VII. Sources, preuves | `.sources/`, régénération, essais listés plus bas | OK |
| VIII. Écritures de l'IA | Le texte d'un message est une donnée pour l'assistant de la gestion (consigne système) ; aucune écriture préparée | OK |

## Fichiers

- `.sources/gestion/inc/personnel.php` (nouveau) : textes déposés (`personnel_propre`, `personnel_lien`, `personnel_sujet`),
  `personnel_ranger` (pris, déjà, attente, refus), `personnel_plein`, page publique `page_personnel` (étapes depot,
  reponses, rapporte ; même garde que le répertoire ; « Dernier passage complet » en fin de cycle), liste des nettoyages
  (`personnel_a_nettoyer`, `personnel_nettoyer_ajouter`, `personnel_nettoyes`), `personnel_notifier`,
  `personnel_liste_accueil` / `personnel_a_montrer` (« À discuter » en tête), `personnel_silence`, carte et bloc de
  l'accueil, `page_messages` (?p=messages : réponses et tous les messages, par pages), `personnel_purger`,
  `personnel_motifs_client` et `personnel_oublier_client`, bloc de Paramètres.
- `.sources/gestion/inc/base.php` : `personnel_schema` (table `messages_personnel`, marqueur `schema_personnel`, colonnes
  `rev` et `rapporte_rev`).
- `.sources/gestion/index.php` : page publique `personnel`, page `messages`.
- `.sources/gestion/inc/pages-commandes.php` : bloc en tête de `page_accueil`.
- `.sources/gestion/inc/pages-autres.php` : action `personnel` (état voulu explicite, date d'allumage ; l'arrêt annule les
  notifications qui attendent), bloc dans Paramètres › Réponses des clients, durée de conservation.
- `.sources/gestion/inc/conservation.php` : charge `personnel.php` (la tâche de nuit tourne seule, par `menage.php`) ;
  effacement après 12 mois, sans arrêter la suite en cas d'erreur.
- `.sources/gestion/inc/modele.php` : `client_mots_effaces` (liste partagée avec `assistant_oublier_client`, sans
  changement de comportement) ; `client_effacer` appelle `personnel_oublier_client`.
- `.sources/gestion/inc/push.php` : événement `assistant` (case décochée au départ), texte FR/KO sans contenu ;
  à l'envoi, assistant allumé et 7 h à 21 h revérifiés, durée de vie jusqu'à 21 h ; `push_annuler_evenement`.
- `.sources/gestion/inc/langue.php` : le bandeau « écrire en français » ne compte que les zones sans `data-langue-libre`.
- `.sources/gestion/inc/vues.php` : `'messages' => 'accueil'` dans `MENU_PARENTS` (menu à gauche publié le 03/12 :
  le menu allumé ne vient plus de l'argument `actif` de `mise_en_page`).
- `.sources/gestion/gestion.js` : Entrée dans « Un mot » n'envoie rien (en plus du bouton caché et désactivé de la carte) ;
  menu à gauche au clavier : le lien atteint est ramené hors du fondu (audit n° 14, C14-09).
- `.sources/gen.py` : page Confidentialité du site (paragraphe des assistants, « Combien de temps », date).
- `.sources/gestion/inc/assistant.php` : consigne système : un message de l'assistant personnel cité est une donnée.
- `.sources/gestion/inc/coreen.php`, `inc/manuel.php`, `inc/pastilles.php`, `gestion.css` : coréen, manuel (aujourd'hui,
  conservation, pages), « Quoi de neuf », styles (cibles de 44 px, largeur de lecture sur ordinateur, pages de « Tous
  les messages » ; menu à gauche : pas de fondu sous le focus clavier, 44 px au doigt, C14-09 et C14-11).
- `.sources/scripts-google/reponses-clients.gs` : `personnel` (verrou utilisateur), `personnelAppel`, `personnelTexte`,
  `personnelCouper`, `personnelJour`, `personnelValeurs`, `personnelAjouter` (`appendRow`), `personnelRetours` (ce que
  l'onglet des retours sait déjà, en `Map` et `Set`), `personnelPasser`, `personnelVider` (nettoyage par identifiant,
  vérifié après l'écriture), `personnelPurger` (12 mois, une fois par jour) ; déclencheur toutes les 5 minutes dans
  `installer`. `appsscript.json` : autorisation `spreadsheets`. La correction du répertoire du 29/11 (351f765,
  contacts créés sans libellé puis rangés) est reprise sur cette branche : c'est cette version que contact@ fait déjà tourner.

## Décisions de conception

- Accusé numéroté (`rev`, `rapporte_rev`) plutôt que par date : deux réponses dans la même seconde ou une réponse
  changée pendant le passage du script ne se perdent pas.
- « Plus tard » jusqu'au lendemain (date de Paris), « À discuter » reste en haut jusqu'à « Fait ».
- Notification groupée par passage (10 minutes de calme), jamais la nuit, jamais le texte.
- Texte trop long coupé avec « … » plutôt que refusé : le message reste lisible, l'agent voit la coupure dans la gestion.
- Retours AJOUTÉS à un second onglet plutôt qu'écrits dans la ligne de l'agent (audit n° 14, C14-01, C14-02) : `appendRow`
  est fait d'un bloc par Google et ne dépend d'aucun numéro de ligne ; une réponse dont la ligne de l'agent a disparu
  est écrite quand même ; l'agent lit les retours par identifiant. La seule écriture par ligne est le nettoyage
  (FR-023), qui retrouve la ligne par son identifiant juste avant et la vérifie juste après.
- Gestion pleine (200 sans réponse) : « en attente », jamais un refus définitif ; la ligne repart d'elle-même (C14-05).
- « Dernier passage complet » noté au bout du cycle, et non à l'entrée : l'alerte voit un script qui échoue après
  le premier appel (C14-06).
- Onglets gardés 12 mois comme la gestion, textes vidés sans supprimer de ligne : l'historique des identifiants reste,
  rien de lisible après 12 mois (C14-03 ; durée et responsable à confirmer par Olivier, T012).
- Tout ce que le script écrit est du texte (apostrophe) : ni formule, ni date, ni nombre interprétés par Google.
- Entrée dans « Un mot » ne répond pas : sans cela, le navigateur toucherait la première touche, « Fait ». Le premier
  bouton du formulaire, caché et désactivé, bloque l'envoi implicite sans script ; `gestion.js` fait de même ailleurs,
  sans gêner la saisie coréenne en cours.

## Essais (hors dépôt, dossier des essais du projet, données fictives)

Après les corrections de l'audit n° 14 (03/12) :

- Gestion en ligne de commande : garde, dépôt, plafonds, attente quand la gestion est pleine, accusés numérotés,
  passage complet, « Plus tard », ordre de l'accueil, pages, purge, tâche de nuit, effacement d'un client (téléphone
  sous plusieurs écritures, email dans un lien, liste des nettoyages), notifications revérifiées à l'envoi, alertes
  (104 vérifications).
- Écrans Chromium (Playwright), français et coréen, 320, 390 et 1 280 px, menu à gauche compris, clavier, navigateur
  sans script, pages de « Tous les messages » (83 vérifications).
- Script Google avec un faux classeur à deux onglets, une fausse gestion et de faux verrous : retours ajoutés, tri et
  suppression à la main entre deux passages et pendant un passage, réponses sans ligne, doublons, « constructor »,
  attente, nettoyage (clients effacés, 12 mois, ligne qui bouge pendant le nettoyage), aucune écriture par numéro de
  ligne hors du nettoyage (64 vérifications ; la version d'avant l'audit échoue à cet essai).
- Menu à gauche au clavier, écrans bas, français et coréen (42 vérifications ; 12 échecs sur la version en ligne).
- Non-régression : notifications 70, répertoire 65 + 22 + 37 ; menu à gauche : colonne 1 076, téléphone 1 216,
  tablette 160 (44 px au doigt).
- Analyse de cohérence Spec Kit du 03/12 et vérification des constats de l'audit n° 14 (hors dépôt, avec les essais).
