# Plan: Les clients dans le répertoire du téléphone de Youngmi

**Spec**: [spec.md](spec.md)

- `.sources/gestion/inc/repertoire.php` (nouveau) : `repertoire_numero`, `repertoire_type`, `repertoire_nom`, `repertoire_liste`,
  opposition (`repertoire_exclus`, `repertoire_exclure`, paramètre `repertoire_exclus`), page publique `?p=repertoire`
  (même clé et même garde que `?p=photos`), bilan, `repertoire_resume`.
- `.sources/gestion/index.php` : page publique `repertoire`.
- `.sources/gestion/inc/pages-autres.php` : action `repertoire` (état voulu explicite) et bloc de Paramètres.
- `.sources/gestion/inc/pages-clients.php` : bloc et action d'opposition sur la fiche.
- `.sources/gestion/inc/manuel.php`, `inc/coreen.php` : manuel et coréen.
- `.sources/scripts-google/reponses-clients.gs` : `repertoire` (verrou), `repertoirePasser`, `repertoireVerifier`, `repertoireBilan`,
  `groupeRepertoire` ; déclencheur horaire dans `installer`. `appsscript.json` : autorisation `contacts`.
- Essais hors dépôt (dossier des essais du projet, données fictives) : gestion en ligne de commande, écrans Chromium,
  script Google avec une fausse People API.
