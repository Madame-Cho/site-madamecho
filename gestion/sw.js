/*
 * Madame Cho : le service worker de la gestion (spécification 008, 29/11/2026). Il ne fait que deux choses :
 * montrer la notification envoyée par la gestion (déjà déchiffrée par Chrome), et ouvrir la bonne page quand Youngmi la touche.
 * Rien n'est mis en cache : la gestion reste toujours en ligne, comme avant.
 */
"use strict";

self.addEventListener("install", function () { self.skipWaiting(); });
self.addEventListener("activate", function (e) { e.waitUntil(self.clients.claim()); });

self.addEventListener("push", function (e) {
  var m = {};
  try { m = e.data ? e.data.json() : {}; } catch (x) { m = {}; }
  var titre = typeof m.titre === "string" && m.titre ? m.titre : "Madame Cho";
  var options = {
    body: typeof m.texte === "string" ? m.texte : "",
    tag: typeof m.tag === "string" && m.tag ? m.tag : "madamecho",
    renotify: true,
    icon: "icones/icone-192.png",
    data: { url: typeof m.url === "string" ? m.url : "./" }
  };
  e.waitUntil(self.clients.matchAll({ type: "window", includeUncontrolled: true }).then(function (fenetres) {
    // Gestion au premier plan sur cet appareil : on ne se tait que si la page confirme qu'elle signale elle-même la nouvelle demande
    // (bandeau et carillon allumés). Page de connexion, son coupé, pas de réponse en 1,5 s : la notification s'affiche (audit n° 12, C12-10).
    var devant = m.ev === "demande" ? fenetres.filter(function (f) { return f.focused && f.visibilityState === "visible"; })[0] : null;
    if (!devant) return self.registration.showNotification(titre, options);
    return demander(devant).then(function (signale) { if (!signale) return self.registration.showNotification(titre, options); });
  }));
});

function demander(fenetre) {
  return new Promise(function (fin) {
    var canal = new MessageChannel(), fini = false;
    var minuterie = setTimeout(function () { if (!fini) { fini = true; fin(false); } }, 1500);
    canal.port1.onmessage = function (ev) { if (!fini) { fini = true; clearTimeout(minuterie); fin(!!(ev.data && ev.data.signale)); } };
    try { fenetre.postMessage({ type: "mc-demande" }, [canal.port2]); } catch (x) { fini = true; clearTimeout(minuterie); fin(false); }
  });
}

self.addEventListener("notificationclick", function (e) {
  e.notification.close();
  var cible = "";
  try { cible = new URL((e.notification.data && e.notification.data.url) || "./", self.registration.scope).href; } catch (x) { cible = ""; }
  if (cible.indexOf(self.registration.scope) !== 0) cible = self.registration.scope;   // seulement une page de la gestion (C12-15)
  e.waitUntil(self.clients.matchAll({ type: "window", includeUncontrolled: true }).then(function (fenetres) {
    for (var i = 0; i < fenetres.length; i++) {
      var f = fenetres[i];
      if (f.url.indexOf(self.registration.scope) === 0 && "focus" in f) {
        return f.focus().then(function (g) { return (g || f).navigate ? (g || f).navigate(cible) : null; });
      }
    }
    return self.clients.openWindow(cible);
  }));
});
