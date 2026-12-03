# Tasks: L'assistant personnel sur l'accueil de la gestion

**Input**: [spec.md](spec.md), [plan.md](plan.md). Code préparé à la demande d'Olivier (03/12/2026 : « fait la spec,
prépare le code, et prépare un audit chatgpt comme d'habitude ») ; rien n'est publié. Les numéros ne changent pas
quand une tâche s'ajoute (T019 à T021 ajoutées après l'analyse de cohérence du 03/12).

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
- [X] T009 Correction du répertoire du 29/11 reprise (351f765) : le script de la branche est complet

## Phase 3 : Vérifications

- [X] T010 Essais : gestion 80/80, écrans 72/72 (clavier et sans script compris), script simulé 43/43 ; notifications
      70/70 ; répertoire 65/65, 22/22, 37/37 ; menu à gauche : colonne 1 076, téléphone 1 216, tablette 160
- [ ] T011 Audit n° 14 (ChatGPT d'Olivier), avec le menu à gauche (eaeb17d..95faf54) dans le périmètre ; constats vérifiés
- [ ] T012 Décisions d'Olivier : contrôles en plus (banque, achats, tâches), récapitulatif hebdomadaire dans le bloc,
      exception R-22, case de notification, messages dans l'export d'un client

## Phase 4 : Mise en service (après le feu vert écrit d'Olivier)

- [ ] T013 Publication (main = production), vérification en ligne ; dates de « Quoi de neuf » et de « Mise à jour »
      (page Confidentialité) recalées sur le jour de publication
- [ ] T014 Onglet « Assistant personnel » dans le Journal des emails, en-têtes A à K ; Mode d'emploi du Journal
- [ ] T015 Script de contact@ mis à jour (code et appsscript.json), propriété CLASSEUR_PERSONNEL, « installer », autorisation
- [ ] T016 Paramètres › Réponses des clients › Assistant personnel : « Afficher » ; une ligne d'essai d'Olivier, réponse de Youngmi
- [ ] T017 Rulebook (Olivier seul) : règle générale, fiche AG-01 (« Écrit » : l'onglet ; lun, mer, ven), Outils digitaux,
      R-22 si retenu ; registre des traitements, avec où vit l'onglet, sa durée et son nettoyage ; Mémoire du projet (Registre)
- [ ] T018 Ferdinand : nouvelle fréquence et lecture des réponses à chaque passage (tâche planifiée, fil à part)
- [ ] T021 Autres veilles (banque en lecture seule, achats, tâches) : fiches d'agents et passages, selon la décision T012
