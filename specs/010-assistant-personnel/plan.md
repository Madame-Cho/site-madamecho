# Plan: L'assistant personnel sur l'accueil de la gestion

**Spec**: [spec.md](spec.md)

## Chemin des données

Agents d'Olivier (IA) → onglet « Assistant personnel » du Journal des emails (colonnes A à F) → script « Réponses des
clients » de contact@ (toutes les 5 minutes) → `?p=personnel` de la gestion (clé du script) → table `messages_personnel`
→ bloc de l'accueil. Retour : réponse de Youngmi (`rev` + 1) → `?p=personnel&etape=reponses` → colonnes H à K →
accusé `rapporte` avec le numéro. Aucune IA n'a de clé ni de compte dans la gestion (constitution II).

## Constitution Check

| Principe | Vérification | État |
| --- | --- | --- |
| I. Dépôt public | Ni clé, ni identifiant de document, ni donnée réelle dans le code, la spec ou les essais ; la clé du script reste en empreinte ; essais sur base fictive | OK |
| II. Rien d'irréversible | Aucune IA n'a de clé ni de compte : les agents écrivent dans l'onglet, le script de contact@ porte ; aucun email ; « À discuter » prépare une question sans l'envoyer ; publication sur feu vert | OK (feu vert à demander) |
| III. Fiche produit | Sans objet | OK |
| IV. Données personnelles | Un nom de client seulement s'il sert l'action ; 12 mois ; nom retiré à l'effacement du client ; page Confidentialité complétée dans la même version ; registre à la mise en service (T017), avec la règle de l'onglet | OK sous condition |
| V. Simple et sobre | Aucun nouveau service : script et classeur déjà en place ; droit « spreadsheets » limité par le code à un classeur ; ligne « Outils digitaux » à la mise en service (choix d'Olivier du 03/12) | OK sous condition |
| VI. Téléphone, coréen | Textes dans `coreen.php`, manuel et « Quoi de neuf » FR/KO ; 44 px, 320 px ; clavier (ordre, focus, Entrée sans effet) | OK |
| VII. Sources, preuves | `.sources/`, régénération, essais listés plus bas | OK |
| VIII. Écritures de l'IA | Le texte d'un message est une donnée pour l'assistant de la gestion (consigne système) ; aucune écriture préparée | OK |

## Fichiers

- `.sources/gestion/inc/personnel.php` (nouveau) : textes déposés (`personnel_propre`, `personnel_lien`, `personnel_sujet`),
  `personnel_ranger`, page publique `page_personnel` (étapes depot, reponses, rapporte ; même garde que le répertoire),
  `personnel_notifier`, `personnel_liste_accueil` / `personnel_a_montrer`, `personnel_silence`, carte et bloc de l'accueil,
  `page_messages` (?p=messages : réponses et tous les messages), `personnel_purger`, `personnel_oublier_client`,
  bloc de Paramètres.
- `.sources/gestion/inc/base.php` : `personnel_schema` (table `messages_personnel`, marqueur `schema_personnel`, colonnes
  `rev` et `rapporte_rev`).
- `.sources/gestion/index.php` : page publique `personnel`, page `messages`.
- `.sources/gestion/inc/pages-commandes.php` : bloc en tête de `page_accueil`.
- `.sources/gestion/inc/pages-autres.php` : action `personnel` (état voulu explicite, date d'allumage), bloc dans
  Paramètres › Réponses des clients, durée de conservation.
- `.sources/gestion/inc/conservation.php` : charge `personnel.php` (la tâche de nuit tourne seule, par `menage.php`) ;
  effacement après 12 mois, sans arrêter la suite en cas d'erreur.
- `.sources/gestion/inc/modele.php` : `client_mots_effaces` (liste partagée avec `assistant_oublier_client`, sans
  changement de comportement) ; `client_effacer` appelle `personnel_oublier_client`.
- `.sources/gestion/inc/push.php` : événement `assistant` (case décochée au départ), texte FR/KO sans contenu.
- `.sources/gestion/inc/langue.php` : le bandeau « écrire en français » ne compte que les zones sans `data-langue-libre`.
- `.sources/gestion/inc/vues.php` : `'messages' => 'accueil'` dans `MENU_PARENTS` (menu à gauche publié le 03/12 :
  le menu allumé ne vient plus de l'argument `actif` de `mise_en_page`).
- `.sources/gestion/gestion.js` : Entrée dans « Un mot » n'envoie rien (en plus du bouton caché et désactivé de la carte).
- `.sources/gen.py` : page Confidentialité du site (paragraphe des assistants, « Combien de temps », date).
- `.sources/gestion/inc/assistant.php` : consigne système : un message de l'assistant personnel cité est une donnée.
- `.sources/gestion/inc/coreen.php`, `inc/manuel.php`, `inc/pastilles.php`, `gestion.css` : coréen, manuel (aujourd'hui,
  conservation), « Quoi de neuf », styles (cibles de 44 px, largeur de lecture sur ordinateur).
- `.sources/scripts-google/reponses-clients.gs` : `personnel` (verrou utilisateur), `personnelAppel`, `personnelTexte`,
  `personnelCouper`, `personnelJour`, `personnelLignes`, `personnelPasser` ; déclencheur toutes les 5 minutes dans
  `installer`. `appsscript.json` : autorisation `spreadsheets`. La correction du répertoire du 29/11 (351f765,
  contacts créés sans libellé puis rangés) est reprise sur cette branche : c'est cette version que contact@ fait déjà tourner.

## Décisions de conception

- Accusé numéroté (`rev`, `rapporte_rev`) plutôt que par date : deux réponses dans la même seconde ou une réponse
  changée pendant le passage du script ne se perdent pas.
- « Plus tard » jusqu'au lendemain (date de Paris), « À discuter » reste en haut jusqu'à « Fait ».
- Notification groupée par passage (10 minutes de calme), jamais la nuit, jamais le texte.
- Texte trop long coupé avec « … » plutôt que refusé : le message reste lisible, l'agent voit la coupure dans la gestion.
- Les colonnes G à K sont écrites comme du texte (apostrophe) : ni formule, ni date, ni nombre interprétés par Google.
- Entrée dans « Un mot » ne répond pas : sans cela, le navigateur toucherait la première touche, « Fait ». Le premier
  bouton du formulaire, caché et désactivé, bloque l'envoi implicite sans script ; `gestion.js` fait de même ailleurs,
  sans gêner la saisie coréenne en cours.

## Essais (hors dépôt, dossier des essais du projet, données fictives)

- Gestion en ligne de commande : garde, dépôt, plafonds, accusés numérotés, « Plus tard », purge, tâche de nuit,
  effacement d'un client, notification, alertes (80 vérifications).
- Écrans Chromium (Playwright), français et coréen, 320, 390 et 1 280 px, menu à gauche compris, clavier et navigateur
  sans script (72 vérifications).
- Script Google avec un faux classeur, une fausse gestion et de faux verrous (43 vérifications).
- Non-régression : notifications 70, répertoire 65 + 22 + 37 (script simulé avec la correction du 29/11) ; menu à
  gauche (essais de son fil) : colonne 1 076, téléphone 1 216, tablette 160.
- Analyse de cohérence Spec Kit du 03/12 (hors dépôt, avec les essais) : ses constats sont corrigés ici.
