/**
 * Madame Cho : les réponses des clients dans l'espace de gestion (demande d'Olivier du 07/11/2026).
 *
 * À installer UNE fois, connecté avec contact@madamecho.com (et seulement ce compte), sur script.google.com :
 * nouveau projet « Réponses des clients », ce fichier dans Code.gs, le fichier appsscript.json à côté (il limite le script
 * à la LECTURE de la boîte : il ne peut ni envoyer, ni supprimer, ni modifier un mail), le service avancé « Gmail API »,
 * puis la propriété du script CLE (la clé créée dans la gestion, Réglages › Réponses des clients), puis lancer « installer ».
 * Guide pas à pas en français et en coréen : Drive, 15/04.
 *
 * Ce qu'il fait, chaque minute : il cherche les mails des deux derniers jours dont l'objet porte une référence de commande (MC-…),
 * et envoie à la gestion ceux qu'il n'a pas encore envoyés : expéditeur, date, objet, texte, noms des pièces jointes (pas leur contenu).
 * La gestion les range dans la commande. Aucune clé ni donnée de client n'est écrite dans ce fichier : le dépôt du site est public.
 *
 * Photos des clients (demande d'Olivier du 10/11/2026), une fois par jour vers 5 h : la gestion donne la liste des adresses de
 * SES clients ; le script cherche, dans les contacts et les « autres contacts » de contact@ (service avancé « People API », qu'il ne fait
 * que lire pour cela), la photo que Gmail montre pour chacune (photo publique du compte Google ou de la fiche contact), et renvoie une
 * petite image, ou rien. Les photos par défaut (rond de couleur avec une lettre) sont ignorées. Aucun autre contact ne part.
 *
 * Répertoire du téléphone (demande d'Olivier du 29/11/2026), chaque heure : la gestion donne le nom et le téléphone de ses clients
 * (rien d'autre) ; le script les écrit dans les Contacts Google de contact@, libellé « Clients Madame Cho », « MC » devant le nom,
 * le nom entier dans le seul champ « prénom » (ainsi tous les clients restent sous la lettre M, quel que soit le tri du téléphone).
 * Le téléphone de Youngmi les reçoit par la synchronisation des contacts du compte contact@ : le nom s'affiche à l'appel.
 * La gestion fait foi. Le script ne touche QUE les contacts qu'il a créés (identifiant « madamecho » = numéro CL-… du client) :
 * il les ajoute, les corrige, et retire ceux des clients effacés ou sans téléphone. Les autres contacts de contact@ ne sont jamais
 * modifiés. Répertoire arrêté dans la gestion : il retire tous ses contacts. C'est la seule écriture du script (autorisation
 * « contacts » dans appsscript.json) ; la boîte mail reste en lecture seule.
 */
var ADRESSE = 'https://madamecho.com/gestion/index.php?p=reponses';
var RECHERCHE = 'subject:MC newer_than:2d -in:spam -in:trash';
var REFERENCE = /\bMC-\d{6}-[0-9A-F]{4}\b/;   // seuls les mails dont l'objet porte une référence de commande partent
var MAX_PAR_PASSAGE = 30;
var BATTEMENT_MS = 60 * 60 * 1000;   // même sans mail, un signe de vie chaque heure (la gestion alerte si rien depuis 24 h)

var ADRESSE_PHOTOS = 'https://madamecho.com/gestion/index.php?p=photos';
var PHOTOS_TAILLE = 160;      // pixels demandés à Google
var PHOTOS_PAR_ENVOI = 20;

var ADRESSE_REPERTOIRE = 'https://madamecho.com/gestion/index.php?p=repertoire';
var REPERTOIRE_ID = 'madamecho';   // type de l'identifiant externe qui marque les contacts écrits par ce script
var RETRAIT_MAX = 5;               // au-delà (et d'un cinquième de ses contacts), un retrait sans « purge » est refusé

function installer() {
  ScriptApp.getProjectTriggers().forEach(function (t) { ScriptApp.deleteTrigger(t); });
  ScriptApp.newTrigger('transmettre').timeBased().everyMinutes(1).create();
  ScriptApp.newTrigger('photos').timeBased().everyDays(1).atHour(5).create();
  ScriptApp.newTrigger('repertoire').timeBased().everyHours(1).create();
  transmettre();
  try { photos(); } catch (e) { console.warn('Photos : ' + e); }   // une erreur ici n'empêche pas les réponses
  try { repertoire(); } catch (e) { console.warn('Répertoire : ' + e); }
}

/**
 * Les clients dans les contacts de contact@ : chaque heure (voir l'en-tête). Prudent (audit n° 13 du ChatGPT d'Olivier, 29/11/2026) :
 * - un seul passage à la fois (verrou) ;
 * - la liste de la gestion est vérifiée entièrement (format, doublons, nombre annoncé) : au moindre doute, rien ne change ;
 * - retirer tous ses contacts n'est permis que si la gestion dit « purge » (répertoire arrêté exprès) ; sinon, au-delà de
 *   RETRAIT_MAX contacts (ou d'un cinquième), il refuse et le dit dans le bilan ;
 * - chaque lot qui échoue est compté en erreur, sans arrêter les autres ; le bilan part toujours à la gestion.
 */
function repertoire() {
  var verrou = LockService.getScriptLock();
  if (!verrou.tryLock(1000)) { console.log('Répertoire : un autre passage est en cours'); return; }
  try { repertoirePasser(); } finally { verrou.releaseLock(); }
}

function repertoirePasser() {
  var cle = PropertiesService.getScriptProperties().getProperty('CLE');
  if (!cle) throw new Error('Propriété CLE manquante (Paramètres du projet › Propriétés du script)');
  var r = UrlFetchApp.fetch(ADRESSE_REPERTOIRE, { method: 'post', payload: { cle: cle, etape: 'liste' }, muteHttpExceptions: true, followRedirects: false });
  if (r.getResponseCode() !== 200) throw new Error('La gestion a répondu ' + r.getResponseCode());
  var rep = JSON.parse(r.getContentText());
  var bilan = { crees: 0, modifies: 0, retires: 0, total: 0, erreurs: 0, refus: '' };
  var refus = repertoireVerifier(rep);
  if (refus) { bilan.refus = refus; repertoireBilan(cle, bilan); throw new Error('Répertoire : ' + refus + ' ; rien n\'est changé'); }
  var voulus = {};
  rep.contacts.forEach(function (c) { voulus[c.cle] = c; });
  bilan.total = rep.contacts.length;

  // Les contacts déjà écrits par ce script, repérés par leur identifiant ; les autres contacts ne sont jamais lus plus loin.
  var miens = {}, doublons = [], jeton;
  do {
    var page = People.People.Connections.list('people/me', { personFields: 'names,phoneNumbers,externalIds,memberships', pageSize: 1000, pageToken: jeton });
    (page.connections || []).forEach(function (p) {
      var id = (p.externalIds || []).filter(function (x) { return x.type === REPERTOIRE_ID; })[0];
      if (!id || !/^CL-\d+$/.test(id.value || '')) return;
      if (miens[id.value]) doublons.push(p.resourceName); else miens[id.value] = p;
    });
    jeton = page.nextPageToken;
  } while (jeton);

  var aRetirer = doublons.slice();
  Object.keys(miens).forEach(function (k) { if (!voulus[k]) aRetirer.push(miens[k].resourceName); });
  var nbMiens = Object.keys(miens).length;
  if (!rep.purge && aRetirer.length - doublons.length > Math.max(RETRAIT_MAX, Math.floor(nbMiens / 5))) {
    bilan.refus = 'retrait anormal de ' + (aRetirer.length - doublons.length) + ' contacts sur ' + nbMiens;
    repertoireBilan(cle, bilan);
    throw new Error('Répertoire : ' + bilan.refus + ' ; rien n\'est changé');
  }
  for (var i = 0; i < aRetirer.length; i += 500) {
    var lotR = aRetirer.slice(i, i + 500);
    try { People.People.batchDeleteContacts({ resourceNames: lotR }); bilan.retires += lotR.length; }
    catch (e) { bilan.erreurs += lotR.length; console.warn('Retrait : ' + e); }
  }

  var groupe = bilan.total ? groupeRepertoire(rep.libelle) : null;
  var aCreer = [], aCorriger = {}, horsGroupe = [];
  Object.keys(voulus).forEach(function (k) {
    var c = voulus[k], p = miens[k];
    var noms = [{ givenName: c.nom }];   // le nom entier dans un seul champ : tous les clients sous M, quel que soit le tri
    var tels = [{ value: c.tel, type: c.type }];
    if (!p) {
      // Sans libellé à la création : un libellé tout juste créé peut être encore « introuvable » pour Google (essai réel du 29/11/2026) ;
      // le contact est rangé dans le libellé juste après, et sinon au passage suivant.
      aCreer.push({ contactPerson: { names: noms, phoneNumbers: tels, externalIds: [{ type: REPERTOIRE_ID, value: k }] } });
      return;
    }
    var n = (p.names || [])[0] || {}, t = p.phoneNumbers || [];
    if ((n.givenName || '') !== c.nom || (n.familyName || '') !== '' || (n.middleName || '') !== '' || t.length !== 1 || t[0].value !== c.tel || t[0].type !== c.type) {
      aCorriger[p.resourceName] = { etag: p.etag, names: noms, phoneNumbers: tels };
    }
    var dedans = (p.memberships || []).some(function (m) { return m.contactGroupMembership && m.contactGroupMembership.contactGroupResourceName === groupe; });
    if (!dedans) horsGroupe.push(p.resourceName);
  });
  for (var j = 0; j < aCreer.length; j += 200) {
    var lotC = aCreer.slice(j, j + 200);
    try {
      var cr = People.People.batchCreateContacts({ contacts: lotC, readMask: 'names' });
      bilan.crees += lotC.length;
      (cr.createdPeople || []).forEach(function (x) { if (x.person && x.person.resourceName) horsGroupe.push(x.person.resourceName); });
    }
    catch (e) { bilan.erreurs += lotC.length; console.warn('Ajout : ' + e); }
  }
  var cles = Object.keys(aCorriger);
  for (var u = 0; u < cles.length; u += 200) {
    var lot = {};
    cles.slice(u, u + 200).forEach(function (rn) { lot[rn] = aCorriger[rn]; });
    try { People.People.batchUpdateContacts({ contacts: lot, updateMask: 'names,phoneNumbers', readMask: 'names' }); bilan.modifies += Object.keys(lot).length; }
    catch (e) { bilan.erreurs += Object.keys(lot).length; console.warn('Correction : ' + e); }
  }
  for (var g = 0; g < horsGroupe.length; g += 1000) {
    try { People.ContactGroups.Members.modify({ resourceNamesToAdd: horsGroupe.slice(g, g + 1000) }, groupe); }
    catch (e) {   // libellé pas encore visible chez Google : on réessaie une fois après quelques secondes, sinon au passage suivant
      try { Utilities.sleep(5000); People.ContactGroups.Members.modify({ resourceNamesToAdd: horsGroupe.slice(g, g + 1000) }, groupe); }
      catch (e2) { console.warn('Libellé (repris au passage suivant) : ' + e2); }
    }
  }
  repertoireBilan(cle, bilan);
  console.log('Répertoire : ' + bilan.total + ' clients, ' + bilan.crees + ' ajoutés, ' + bilan.modifies + ' corrigés, ' + bilan.retires + ' retirés, ' + bilan.erreurs + ' erreurs');
}

/** '' si la réponse de la gestion est entièrement saine ; sinon, la raison (et le script ne change rien). */
function repertoireVerifier(rep) {
  if (!rep || rep.ok !== true) return 'réponse de la gestion illisible';
  if (typeof rep.actif !== 'boolean' || typeof rep.purge !== 'boolean' || rep.purge === rep.actif) return 'état du répertoire incohérent';
  if (!Array.isArray(rep.contacts) || rep.contacts.length !== rep.total) return 'liste incomplète';
  if (!rep.actif && rep.contacts.length) return 'liste donnée alors que le répertoire est arrêté';
  if (rep.actif && typeof rep.libelle !== 'string' || rep.actif && !rep.libelle) return 'libellé manquant';
  var vus = {};
  for (var i = 0; i < rep.contacts.length; i++) {
    var c = rep.contacts[i];
    if (!c || !/^CL-\d+$/.test(c.cle) || vus[c.cle]) return 'client en double ou mal numéroté';
    if (typeof c.nom !== 'string' || c.nom.indexOf('MC ') !== 0 || c.nom.length > 200) return 'nom inattendu';
    if (!/^\+\d{8,15}$/.test(c.tel) || (c.type !== 'mobile' && c.type !== 'main')) return 'téléphone inattendu';
    vus[c.cle] = true;
  }
  return '';
}

function repertoireBilan(cle, bilan) {
  var r = UrlFetchApp.fetch(ADRESSE_REPERTOIRE, { method: 'post', payload: { cle: cle, etape: 'bilan', bilan: JSON.stringify(bilan) }, muteHttpExceptions: true, followRedirects: false });
  if (r.getResponseCode() !== 200) console.warn('Bilan refusé par la gestion : ' + r.getResponseCode());
}

/** Le libellé « Clients Madame Cho » de contact@, créé s'il n'existe pas encore. */
function groupeRepertoire(nom) {
  var l = People.ContactGroups.list({ pageSize: 1000 });
  var g = (l.contactGroups || []).filter(function (x) { return x.groupType === 'USER_CONTACT_GROUP' && x.name === nom; })[0];
  if (g) return g.resourceName;
  return People.ContactGroups.create({ contactGroup: { name: nom } }).resourceName;
}

/** Les photos des clients : une fois par jour (voir l'en-tête). */
function photos() {
  var cle = PropertiesService.getScriptProperties().getProperty('CLE');
  if (!cle) throw new Error('Propriété CLE manquante (Paramètres du projet › Propriétés du script)');
  var r = UrlFetchApp.fetch(ADRESSE_PHOTOS, { method: 'post', payload: { cle: cle, etape: 'liste' }, muteHttpExceptions: true, followRedirects: false });
  if (r.getResponseCode() !== 200) throw new Error('La gestion a répondu ' + r.getResponseCode());
  var voulues = JSON.parse(r.getContentText()).emails || [];
  if (!voulues.length) return;
  var cherchees = {};
  voulues.forEach(function (e) { cherchees[String(e).toLowerCase()] = true; });
  var trouvees = photosDesContacts(cherchees);
  var lot = [], envoyees = 0;
  voulues.forEach(function (e) {
    var url = trouvees[String(e).toLowerCase()];
    lot.push({ email: e, image: url ? image(url) : null });
    if (lot.length >= PHOTOS_PAR_ENVOI) { envoyer(cle, lot); envoyees += lot.length; lot = []; }
  });
  if (lot.length) { envoyer(cle, lot); envoyees += lot.length; }
  console.log('Photos : ' + voulues.length + ' adresses, ' + Object.keys(trouvees).length + ' photos trouvées, ' + envoyees + ' réponses envoyées');
}

/** Adresse → adresse de la photo, pour les seules adresses cherchées ; contacts d'abord, puis « autres contacts ». */
function photosDesContacts(cherchees) {
  var trouvees = {};
  function garder(personnes) {
    (personnes || []).forEach(function (p) {
      var photo = (p.photos || []).filter(function (x) { return x.url && !x.default; })[0];
      if (!photo) return;
      (p.emailAddresses || []).forEach(function (a) {
        var e = String(a.value || '').toLowerCase().trim();
        if (cherchees[e] && !trouvees[e]) trouvees[e] = photo.url;
      });
    });
  }
  var jeton = null, pages = 0;
  do {
    var c = People.People.Connections.list('people/me', { personFields: 'emailAddresses,photos', pageSize: 1000, pageToken: jeton });
    garder(c.connections);
    jeton = c.nextPageToken;
  } while (jeton && ++pages < 20);
  jeton = null; pages = 0;
  do {
    var o = People.OtherContacts.list({ readMask: 'emailAddresses,photos', sources: ['READ_SOURCE_TYPE_CONTACT', 'READ_SOURCE_TYPE_PROFILE'], pageSize: 1000, pageToken: jeton });
    garder(o.otherContacts);
    jeton = o.nextPageToken;
  } while (jeton && ++pages < 20);
  return trouvees;
}

/** L'image en carré de 160 px (base64), ou null si Google ne la donne pas. */
function image(url) {
  var u = /=[swh]\d+[^\/]*$/.test(url) ? url.replace(/=[swh]\d+[^\/]*$/, '=s' + PHOTOS_TAILLE + '-c') : url + '=s' + PHOTOS_TAILLE + '-c';
  if (!/^https:\/\/[a-z0-9.-]+\.googleusercontent\.com\//.test(u)) return null;   // seulement les images de Google
  try {
    var r = UrlFetchApp.fetch(u, { muteHttpExceptions: true, followRedirects: true });
    if (r.getResponseCode() !== 200) return null;
    var b = r.getBlob();
    if (!/^image\//.test(b.getContentType()) || b.getBytes().length > 300000) return null;
    return Utilities.base64Encode(b.getBytes());
  } catch (e) {
    return null;
  }
}

function envoyer(cle, lot) {
  var r = UrlFetchApp.fetch(ADRESSE_PHOTOS, { method: 'post', payload: { cle: cle, etape: 'photos', photos: JSON.stringify(lot) }, muteHttpExceptions: true, followRedirects: false });
  if (r.getResponseCode() !== 200) throw new Error('La gestion a répondu ' + r.getResponseCode());
}

function transmettre() {
  var props = PropertiesService.getScriptProperties();
  var cle = props.getProperty('CLE');
  if (!cle) throw new Error('Propriété CLE manquante (Paramètres du projet › Propriétés du script)');
  var deja = JSON.parse(props.getProperty('DEJA') || '[]');
  var vus = {};
  deja.forEach(function (id) { vus[id] = true; });
  var liste = Gmail.Users.Messages.list('me', { q: RECHERCHE, maxResults: 100 });
  var nouveaux = (liste.messages || []).filter(function (m) { return !vus[m.id]; }).slice(0, MAX_PAR_PASSAGE);
  var dernier = Number(props.getProperty('DERNIER') || 0);
  if (!nouveaux.length && Date.now() - dernier < BATTEMENT_MS) return;
  var mails = [], ecartes = [];
  nouveaux.forEach(function (m) { var x = lire(m.id); if (REFERENCE.test(x.objet)) mails.push(x); else ecartes.push(m.id); });
  if (!mails.length && Date.now() - dernier < BATTEMENT_MS) { props.setProperty('DEJA', JSON.stringify(deja.concat(ecartes).slice(-500))); return; }
  var r = UrlFetchApp.fetch(ADRESSE, { method: 'post', payload: { cle: cle, mails: JSON.stringify(mails) }, muteHttpExceptions: true, followRedirects: false });
  if (r.getResponseCode() !== 200) throw new Error('La gestion a répondu ' + r.getResponseCode());
  var faits = JSON.parse(r.getContentText()).faits || [];
  props.setProperty('DEJA', JSON.stringify(deja.concat(ecartes, faits).slice(-500)));
  props.setProperty('DERNIER', String(Date.now()));
}

function lire(id) {
  var m = Gmail.Users.Messages.get('me', id, { format: 'full' });
  var entetes = {};
  (m.payload.headers || []).forEach(function (h) { entetes[h.name.toLowerCase()] = h.value; });
  var texte = '', html = '', pj = [];
  (function parcourir(p) {
    if (p.filename) { pj.push(p.filename); return; }
    if (p.mimeType === 'text/plain' && p.body && p.body.data && !texte) texte = decoder(p.body.data);
    else if (p.mimeType === 'text/html' && p.body && p.body.data && !html) html = decoder(p.body.data);
    (p.parts || []).forEach(parcourir);
  })(m.payload);
  if (!texte && html) texte = html.replace(/<br\s*\/?>/gi, '\n').replace(/<\/(p|div|tr|li)>/gi, '\n').replace(/<[^>]+>/g, '')
    .replace(/&nbsp;/g, ' ').replace(/&amp;/g, '&').replace(/&lt;/g, '<').replace(/&gt;/g, '>').replace(/&quot;/g, '"').replace(/&#39;/g, "'");
  return {
    id: m.id, de: entetes['from'] || '', a: entetes['to'] || '', objet: entetes['subject'] || '', date: entetes['date'] || '',
    message_id: entetes['message-id'] || '', references: entetes['references'] || '', texte: texte.slice(0, 50000), pj: pj
  };
}

function decoder(d) {
  // Le service Gmail d'Apps Script rend le corps déjà décodé, en liste d'octets ; l'API brute le rend en base64.
  try {
    if (Array.isArray(d)) return Utilities.newBlob(d).getDataAsString('UTF-8');
    d = String(d);
    while (d.length % 4) d += '=';
    return Utilities.newBlob(Utilities.base64DecodeWebSafe(d)).getDataAsString('UTF-8');
  } catch (e) {
    return '';
  }
}
