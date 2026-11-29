# Feature Specification: Les clients dans le répertoire du téléphone de Youngmi

**Feature Branch**: `009-repertoire-telephone` (branche de travail `claude/project-thread-nbbfyj`)

**Created**: 2026-11-29

**Status**: Codée, auditée (audit n° 13 du ChatGPT d'Olivier) et corrigée sur la branche (2026-11-29) ; non publiée

**Input**: Fil « Travailler les numéros de téléphone » du 29/11/2026. Olivier : « Youngmi reçoit pas mal d'appels de ses
clients sur son téléphone. Est-ce qu'on pourrait synchroniser la base client (juste noms et téléphones) avec son
téléphone pour que le nom du client s'affiche quand elle reçoit un appel, et qu'elle puisse chercher un client dans
son répertoire. Il faudrait mettre un marqueur pour que les clients Madame Cho apparaissent tous au même endroit. »

Spécification écrite après coup (audit n° 13, C13-11) : la fonction est petite et a été construite dans le fil ; cette
page fixe ce qui a été décidé et ce qui est essayé. Ce dépôt est public : aucune donnée privée ici.

## Clarifications

### Session 2026-11-29 (Olivier)

- Q: Quel marqueur ? → A : « MC » devant le nom (carte de décision), en plus du libellé « Clients Madame Cho ».
- Q: Le compte contact@ est-il sur le téléphone de Youngmi ? → A : oui.
- Q: Que faire des constats de l'audit n° 13 ? → A : « Tout corriger avant publication ».
- Méthode (proposée, non contestée) : les Contacts Google de contact@, écrits par le script « Réponses des clients »
  déjà installé dans contact@. Pas d'application à installer, pas de nouveau service, pas de synchronisation à double sens.

## Exigences

- **FR-001** La gestion donne au script la liste des clients non effacés, non opposés, avec un téléphone lisible :
  numéro CL-…, nom, téléphone international, type (portable ou principal). Rien d'autre (ni email, ni adresse, ni commande).
- **FR-002** Le nom est écrit en un seul champ, « MC » devant : « MC Sophie Martin » ; professionnel : « MC Société (Personne) ».
  Ainsi tous les clients restent sous la lettre M, que le téléphone trie par prénom ou par nom.
- **FR-003** Le script ne touche que les contacts qu'il a créés (identifiant externe « madamecho » = CL-…). Il crée, corrige
  (nom, téléphone), retire (client effacé, opposé, sans téléphone lisible) et range dans le libellé.
- **FR-004** Au moindre doute sur la liste (format, doublon, nombre annoncé, état), le script ne change rien et le dit.
  Retirer plus de 5 contacts (et plus d'un cinquième) n'est permis que si le répertoire a été arrêté exprès (« purge »).
- **FR-005** Un seul passage à la fois (verrou) ; un lot qui échoue est compté en erreur sans arrêter les autres ;
  le bilan part toujours à la gestion.
- **FR-006** Paramètres › Réponses des clients › Répertoire du téléphone : interrupteur à état voulu explicite (éteint au
  départ), clients envoyés, téléphones illisibles avec un lien vers chaque fiche à corriger, clients opposés, dernier passage
  réussi, dernière lecture, dernier bilan, refus et alerte si aucun passage réussi depuis 3 h. Français et coréen.
- **FR-007** Fiche du client › « Répertoire du téléphone » : « Ne pas le mettre dans le répertoire » (opposition) et
  « Le remettre ». Le manuel l'explique (français et coréen).
- **FR-008** Arrêter la clé du script ne retire pas les contacts ; l'écran le dit : arrêter d'abord le répertoire.
- **FR-009** Numéros prudents : un numéro avec des lettres (« poste », « ext. ») ou ambigu est illisible et signalé, jamais deviné.

## Critères de réussite

- **SC-001** Un client qui appelle s'affiche « MC Prénom Nom » sur le Galaxy S25 de Youngmi (recette réelle, après publication).
- **SC-002** Aucun contact de contact@ autre que ceux du script n'est jamais modifié ni effacé.
- **SC-003** Une liste vide ou incomplète par erreur ne retire aucun contact.

## Données personnelles

Nouveau traitement à inscrire au registre (avant ou avec la publication) : nom et téléphone des clients copiés dans les Contacts
Google de contact@ (Google Workspace, déjà prestataire) et sur le téléphone de Youngmi, pour reconnaître un client qui appelle.
Base : intérêt légitime (relation client) ; opposition possible (FR-007) ; durée : tant que le client est dans la gestion.
Les applications du téléphone qui lisent le répertoire (WhatsApp, par exemple) peuvent voir ces numéros : à vérifier avec Youngmi
(permissions Contacts) et à dire sur la page Confidentialité.
