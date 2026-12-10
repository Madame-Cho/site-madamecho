# Tasks: L'assistant personnel sur l'accueil de la gestion

**Input**: [spec.md](spec.md), [plan.md](plan.md). Code préparé à la demande d'Olivier (03/12/2026 : « fait la spec,
prépare le code, et prépare un audit chatgpt comme d'habitude ») ; rien n'est publié. Les numéros ne changent pas
quand une tâche s'ajoute (T019 à T021 ajoutées après l'analyse de cohérence du 03/12, T022 à T032 après l'audit n° 14).

## Phase 1 : Gestion

- [X] T001 Table `messages_personnel` et marqueur `schema_personnel` (`base.php`)
- [X] T002 Page publique `?p=personnel` : garde, dépôt, réponses, accusés numérotés, plafonds (`personnel.php`)
- [X] T003 Bloc de l'accueil, carte, touches, mot ; page « Tous les messages » ; « À discuter » vers l'assistant
- [X] T004 Paramètres : interrupteur, état, alerte de silence ; alerte de l'accueil après 24 h
- [X] T005 Notification « N nouveaux messages » (case décochée, une par passage, 7 h à 21 h)
- [X] T006 Conservation 12 mois (tâche de nuit, qui charge le fichier) ; effacement d'un client (RGPD)
- [X] T007 Coréen, manuel (aujourd'hui, conservation), « Quoi de neuf », consigne de l'assistant, bandeau coréen
- [X] T019 Page Confidentialité du site (constitution IV) : ce que relèvent les assistants s'affiche dans l'outil,
      12 mois, nom retiré à l'effacement du client (`.sources/gen.py`, régénération)
- [X] T020 Menu à gauche : « Tous les messages » allume « Aujourd'hui » (`MENU_PARENTS`) ; clavier : Entrée dans
      « Un mot » n'envoie rien (bouton caché et désactivé, `gestion.js`)

## Phase 2 : Script de contact@

- [X] T008 `personnel()` : verrou à part, onglet, dépôt, marques en G, réponses en H à K, accusé ; textes en texte
      (première version ; remplacée par T022 après l'audit n° 14)
- [X] T009 Correction du répertoire du 29/11 reprise (351f765) : le script de la branche est complet

## Phase 3 : Vérifications

- [X] T010 Essais de la première version : gestion 80/80, écrans 72/72 (clavier et sans script compris), script simulé
      43/43 ; notifications 70/70 ; répertoire 65/65, 22/22, 37/37 ; menu à gauche : colonne 1 076, téléphone 1 216, tablette 160
- [X] T011 Audit n° 14 (ChatGPT d'Olivier), avec le menu à gauche (eaeb17d..95faf54) dans le périmètre : 12 constats,
      vérifiés dans le code (11 justes, C14-11 juste en partie) ; Olivier : « Tout corriger avant publication »
- [X] T012 Décisions d'Olivier (03/12, cartes) : emails d'abord, banque, achats et tâches après deux semaines d'essai ;
      récapitulatif du lundi dans le bloc ; exception R-22 acceptée ; case de notification décochée (Youngmi choisit à
      l'essai) ; demande d'accès traitée à la main ; onglets 12 mois, vidés par le script. Reste à part : ratification
      de la constitution

## Phase 3 bis : Corrections de l'audit n° 14 (03/12, sur la branche, rien de publié)

- [X] T022 C14-01, C14-02, C14-10 Script : retours AJOUTÉS (`appendRow`) à la fin de l'onglet « Assistant personnel
      (retours) », jamais par numéro de ligne ; réponse sans ligne d'agent écrite quand même ; réponse déjà écrite
      (même numéro) non recopiée ; identifiants en `Map` et `Set`
- [X] T023 C14-05 Gestion pleine : « en attente », rien noté par le script, ligne renvoyée ; alerte dans Paramètres
- [X] T024 C14-06 « Dernier passage complet » au bout du cycle ; alerte si une réponse attend d'être écrite depuis 3 h
- [X] T025 C14-07 Accueil : « À discuter » en tête ; « Tous les messages » par pages de 50, les messages ouverts d'abord
- [X] T026 C14-08 Notification revérifiée à l'envoi (assistant allumé, 7 h à 21 h), durée de vie jusqu'à 21 h, annulée à l'arrêt
- [X] T027 C14-03 Effacement d'un client : email aussi dans un lien, téléphone sous toutes ses écritures, lien vidé ;
      nettoyage des deux onglets par le script (clients effacés, 12 mois), vérifié après l'écriture ; page
      Confidentialité alignée (`.sources/gen.py`, régénération)
- [X] T028 C14-09, C14-11 Menu à gauche : pas de fondu sous le focus clavier, lien atteint hors du fondu ; 44 px au doigt
- [X] T029 C14-12 Spécification écrite après coup du menu à gauche (`specs/011-menu-gauche`)
- [X] T030 C14-04 Spec, plan et tâches alignés : registre des traitements avant la publication, rulebook avant l'allumage
- [X] T031 Essais après corrections : gestion 104/104, écrans 83/83, script simulé 64/64 (la version d'avant échoue),
      menu au clavier 42/42 (12 échecs sur la version en ligne) ; notifications 70, répertoire 65 + 22 + 37 ; menu :
      colonne 1 076, téléphone 1 216, tablette 160

## Phase 4 : Mise en service (après le feu vert écrit d'Olivier), dans cet ordre (C14-04)

- [X] T032 Registre des traitements (20/01), AVANT la publication : T15, traitement prévu, éteint ; messages des
      assistants à la dirigeante et ses réponses ; 12 mois dans la gestion et dans les deux onglets, nettoyés par le
      script ; inscrit le 03/12 sur l'accord de publication d'Olivier ; Mémoire du projet (Registre)
- [X] T013 Publication (main = production), vérification en ligne ; dates de « Quoi de neuf » et de « Mise à jour »
      (page Confidentialité) recalées sur le jour de publication (publiée éteinte le 03/12 à 16:43, 0db32b5)
- [X] T017 Rulebook (Olivier seul), AVANT l'allumage : règle générale, fiche AG-01 (« Écrit » : l'onglet des agents ;
      lit les retours ; lun, mer, ven), Outils digitaux (droit « spreadsheets » limité à un classeur), R-22 si retenu ;
      Mémoire du projet (Registre) (v0.56 le 10/12 à 15:03 : R-46, P-28 « en préparation » ; fiche AG-01 à 15:05)
- [X] T014 Deux onglets dans le Journal des emails : « Assistant personnel » (en-têtes A à F) et « Assistant personnel
      (retours) » (vide : le script écrit l'en-tête) ; les deux protégés en mode « avertissement » ; Mode d'emploi du Journal (10/12)
- [X] T015 Script de contact@ mis à jour (code et appsscript.json), propriété CLASSEUR_PERSONNEL, « installer », autorisation (10/12, par Olivier)
- [ ] T016 Allumage : Paramètres › Réponses des clients › Assistant personnel : « Afficher » ; une ligne d'essai
      d'Olivier, réponse de Youngmi, retour lu dans l'onglet des retours (allumé le 10/12 ; essai ESSAI-20261210-01
      transmis ; réponse de Youngmi attendue)
- [ ] T018 Ferdinand : nouvelle fréquence (lundi, mercredi, vendredi), lecture des retours à chaque passage,
      récapitulatif du lundi dans le bloc au lieu du brouillon de mail (tâche planifiée, fil à part)
- [ ] T021 Autres veilles (banque en lecture seule, factures d'achat manquantes, tâches) : fiches d'agents et passages,
      après deux semaines d'essai avec les emails seuls (décision T012)

## Phase 5 : Sujets, liens et clôture par l'assistant (choix d'Olivier du 10/12/2026)

- [X] T033 FR-024 Sujets « Administratif » et « Marketing » (`PERSONNEL_SUJETS`, colonne C, « Admin »), coréen
- [X] T034 FR-025 Liens : bouton selon la destination, écran de la gestion par son chemin dans le même onglet, sites
      officiels de l'administratif et du marketing (adresses exactes), coréen
- [X] T035 FR-026 Clôture par l'assistant : ligne « X.fait » (`personnel_clore`), colonnes `clos_fr` et `clos_ko`
      (marqueur `schema_personnel` 2, base existante complétée), carte, effacement d'un client, Paramètres, manuel
- [X] T036 Essais : gestion 188/188, écrans 102/102, script simulé 68/68 (script inchangé)
- [ ] T037 Publication avec le feu vert écrit d'Olivier (main = production), vérification en ligne par Olivier
- [ ] T038 Rulebook (Olivier seul, texte montré avant), avec P-28 « en place » après l'essai : sujets, liens, ligne
      « X.fait » et « vérifier soi-même » dans P-28 et la fiche AG-01 ; Mémoire du projet (Registre)
