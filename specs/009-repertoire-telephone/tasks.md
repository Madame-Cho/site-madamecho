# Tasks: Les clients dans le répertoire du téléphone de Youngmi

**Input**: [spec.md](spec.md), [plan.md](plan.md). Rien n'est publié.

- [X] T001 Liste, numéros, noms, garde, bilan (`repertoire.php`) ; interrupteur et bloc Paramètres (1a81f23)
- [X] T002 Script Google : création, correction, retrait, libellé ; autorisation `contacts` (1a81f23)
- [X] T003 Audit n° 13 (ChatGPT d'Olivier) : 11 constats, vérifiés (7 justes, 4 en partie) ; « Tout corriger avant publication »
- [X] T004 C13-01 Vérification complète de la liste, « purge » explicite, seuil de retrait anormal
- [X] T005 C13-02 Plus de plafond ; nombre annoncé vérifié par le script
- [X] T006 C13-03 Dernier passage réussi séparé de la dernière lecture ; erreurs et refus au bilan ; alerte après 3 h
- [X] T007 C13-04 Seuls les contacts marqués CL-… sont touchés ; l'écran dit qu'une modification sur le téléphone est remise
- [X] T008 C13-05 Même clé que les réponses et les photos, gardée (un seul script) : choix documenté ici
- [X] T009 C13-06 Opposition par client (fiche) ; registre et Confidentialité : T014
- [X] T010 C13-07 L'écran dit qu'arrêter la clé ne retire pas les contacts
- [X] T011 C13-08 Verrou ; un lot en échec n'arrête pas les autres
- [X] T012 C13-09 Nom en un seul champ ; fixe « principal » ; numéros avec lettres refusés et listés à corriger
- [X] T013 C13-10 Interrupteur à état voulu explicite, confirmation à l'arrêt ; manuel FR/KO ; 320 px, cibles de 44 px
- [ ] T014 Registre des traitements, page Confidentialité du site, ligne Outils digitaux si besoin (avec la publication, textes validés par Olivier)
- [ ] T015 Recette réelle après publication : script mis à jour dans contact@, autorisation, installer, interrupteur, un appel d'essai

## Essais (29/11/2026, données fictives)

- Gestion, ligne de commande : 65/65 (numéros, noms, garde, purge, opposition, effacement, bilan, réussite, alerte).
- Écrans Chromium : 22/22 (Paramètres et fiche, français et coréen, état explicite, manuel, 320 px, cibles).
- Script Google avec une fausse People API : 33/33 (création, rien à refaire, corrections, remise d'une modification manuelle,
  retrait, liste vide refusée, liste incomplète ou invalide refusée, doublon retiré, purge, contact personnel jamais touché,
  erreurs par lot, verrou, lots de 200).
