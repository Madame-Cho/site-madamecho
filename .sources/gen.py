# Génère le site Madame Cho v2 (maquette « Galerie » choisie par Youngmi le 03/11/2026).
# Usage, depuis la racine du dépôt : python3 -I .sources/gen.py . --en-ligne   (voir .sources/LISEZMOI.md)
# Autres modes : python3 -I gen.py SORTIE [--apercu | --essai]
#   --apercu : liens vers index.html (lecture hors serveur), bandeau « aperçu privé », envoi du formulaire simulé.
# Sans --apercu : liens propres (/carte/…/), prêt pour OVH ; la balise noindex reste sans --en-ligne (version de la racine, R-19).
import os, sys, json, html, shutil, hashlib, datetime

sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
from donnees import *

OUT = sys.argv[1]
APERCU = "--apercu" in sys.argv
ESSAI = "--essai" in sys.argv   # copie d'essai sous atelier-site/site/ : vrai formulaire, bandeau « version d'essai », noindex
EN_LIGNE = "--en-ligne" in sys.argv   # version de la racine, publiée seulement après le go d'Olivier (R-19) : pages indexables, sitemap, robots.txt, .htaccess complet
AVEC_PROS = True          # section Professionnels (restaurants cités, avec leurs liens)
DEMANDE_PRO = True        # offre, devis et demande des professionnels (décision d'Olivier du 03/11/2026, audit C02 : partie Pros gardée)
DELAI_PRO = 14            # « Commande deux semaines à l'avance » : appliqué aussi par le formulaire et par le serveur (audit C02)
VERSION = "2026-12-15-avis-google"
SITE = "https://madamecho.com/"
# Mesure d'audience (T-06) : Matomo installé chez OVH sur stats.madamecho.com, réglé pour l'exemption de la CNIL (sans cookie).
# Vide = aucune mesure, le site reste exactement comme avant. À remplir seulement quand Matomo répond à cette adresse.
MATOMO = "https://stats.madamecho.com/"   # Matomo installé le 06/11/2026 (avec la barre finale)
MATOMO_SITE = 1           # numéro du site dans Matomo
MESURE = bool(MATOMO) and EN_LIGNE
BASE = "/atelier-site/site/" if ESSAI else "/"   # chemin absolu du site sur le serveur (page 404, servie à n'importe quelle adresse)
MAJ = VERSION[:10]        # date de la version
ICI = os.path.dirname(os.path.abspath(__file__))
COMMUN = os.path.join(ICI, "commun") + "/"   # police Jost et logo, repris des maquettes (retirées du site le 03/11/2026)
E = html.escape
PHOTOS = json.load(open(os.path.join(ICI, "photos.json")))   # dimensions des photos de assets/photos (photos.py)
# La carte montrée : les gâteaux du panier (PRODUITS), puis les fiches « vitrine » complètes (VITRINES, donnees.py : sans panier,
# la demande passe par « Ma demande » déjà commencée). Une fiche vitrine dont une information manque n'est pas sur le site (R-39).
VITRINES_EN_LIGNE = [v for v in VITRINES if all(v.get(k) for k in VITRINE_OBLIGATOIRE)]
CARTE = PRODUITS + VITRINES_EN_LIGNE
NOMBRES = {6: "Six", 7: "Sept", 8: "Huit", 9: "Neuf", 10: "Dix"}

# Adresse email cliquable (ouvre la messagerie) suivie d'un bouton « copier » : sur un ordinateur sans
# messagerie installée, le lien mailto ne fait rien ; l'icône copie l'adresse (demande d'Olivier, 08/11/2026).
EMAIL_HTML = (f'<span class="email"><a href="mailto:{EMAIL}">{EMAIL}</a>'
              f'<button type="button" class="copier-email" data-copier-email="{EMAIL}" '
              'aria-label="Copier l\'adresse email" title="Copier l\'adresse">'
              '<svg aria-hidden="true" focusable="false" viewBox="0 0 24 24" width="16" height="16">'
              '<rect x="9" y="9" width="11" height="11" rx="2" fill="none" stroke="currentColor" stroke-width="1.7"/>'
              '<path d="M5 15H4.5A1.5 1.5 0 0 1 3 13.5v-9A1.5 1.5 0 0 1 4.5 3h9A1.5 1.5 0 0 1 15 4.5V5" fill="none" stroke="currentColor" stroke-width="1.7"/></svg>'
              '<span class="copie-ok" aria-live="polite"></span></button></span>')

def R(prof):
    """Préfixe des liens : relatif (../) selon la profondeur, ou absolu (prof < 0) pour la page 404."""
    return BASE if prof < 0 else "../" * prof

def euros(c):
    e, ct = divmod(c, 100)
    return f"{e} €" if ct == 0 else f"{e},{ct:02d} €"

def lien(cible, prof):
    """cible : '' (accueil), 'carte/', 'carte/x/', 'ma-demande/'…  prof : profondeur de la page courante."""
    r = R(prof)
    if APERCU:
        if cible == "":   # l'aperçu publié sert l'accueil comme page principale ; les sous-pages pointent vers sa copie accueil/
            return "" if prof == 0 else r + "accueil/index.html"
        return r + cible + "index.html"
    return (r + cible) if (r + cible) else "./"

def img(nom, prof, alt, tailles="100vw", lazy=True, cls="", grand=None, petit=None):
    r = R(prof)
    if grand is None:
        grand, petit = f"{nom}-grand.webp", f"{nom}-600.webp"
    w, h = PHOTOS[grand]
    pw = PHOTOS[petit][0]
    c = f' class="{cls}"' if cls else ""
    l = ' loading="lazy" decoding="async"' if lazy else ' fetchpriority="high"'
    return (f'<img{c} src="{r}assets/photos/{grand}" srcset="{r}assets/photos/{petit} {pw}w, {r}assets/photos/{grand} {w}w" '
            f'sizes="{tailles}" width="{w}" height="{h}" alt="{E(alt)}"{l}>')

def entete(prof):
    a = lien("", prof)
    pros = f'<a href="{a}#pros">Professionnels</a>' if AVEC_PROS else ""
    return f'''<a class="aller" href="#contenu">Aller au contenu</a>
<header class="entete">
 <a class="logo-lien" href="{a}"><img class="logo" src="{R(prof)}assets/logo-chocolat.svg" alt="Madame Cho, retour à l'accueil" width="168" height="50"></a>
 <nav class="nav" aria-label="Menu principal">
  <a href="{lien("carte/", prof)}">La carte</a>
  <a href="{a}#anniversaires">Anniversaires</a>
  <a href="{a}#evenements">Événements</a>
  {pros}
  <a href="{a}#maison">La maison</a>
  <a class="nav-demande" href="{lien('ma-demande/', prof)}">Ma demande<span class="compteur" data-compteur hidden></span></a>
 </nav>
</header>'''

def bouton_insta(classe=""):
    """Bouton Instagram aux couleurs de Madame Cho : chocolat et ivoire, pictogramme dessiné au trait."""
    pseudo = "@" + INSTAGRAM.rstrip("/").rsplit("/", 1)[-1]
    cl = ("insta " + classe).strip()
    return (f'<a class="{cl}" href="{E(INSTAGRAM)}" rel="noopener" target="_blank">'
            '<svg aria-hidden="true" focusable="false" viewBox="0 0 24 24" width="20" height="20">'
            '<rect x="3" y="3" width="18" height="18" rx="5.5" fill="none" stroke="currentColor" stroke-width="1.7"/>'
            '<circle cx="12" cy="12" r="4.1" fill="none" stroke="currentColor" stroke-width="1.7"/>'
            '<circle cx="17.2" cy="6.8" r="1.15" fill="currentColor"/></svg>'
            f'<span>Suivre sur Instagram</span><span class="insta-pseudo">{E(pseudo)}</span></a>')

def lien_avis(classe=""):
    """Lien vers les avis de la fiche Google (spécification 013, choix de Youngmi du 15/12/2026) : le lien seul,
    sans note, sans nombre d'avis ni avis recopié, sans logo ni script de Google."""
    cl = ("avis-google " + classe).strip()
    return (f'<a class="{cl}" href="{E(FICHE_GOOGLE)}" rel="noopener" target="_blank">'
            '<svg aria-hidden="true" focusable="false" viewBox="0 0 24 24" width="18" height="18">'
            '<path d="M12 3.2l2.7 5.6 6.1.8-4.5 4.3 1.1 6.1L12 17.1 6.6 20l1.1-6.1-4.5-4.3 6.1-.8z" fill="currentColor"/></svg>'
            '<span>Lire les avis des clients sur Google</span></a>')

def pied(prof):
    r = R(prof)
    return f'''<footer class="pied">
 <img class="logo-pied" src="{r}assets/logo-chocolat.svg" alt="Madame Cho" width="150" height="45" loading="lazy">
 <p class="activite">{E(ACTIVITE).replace("Hauts-de-Seine", '<span class="insecable">Hauts-de-Seine</span>')}</p>
 <address>{E(ADRESSE)}<br><a href="{lien('retrait/', prof)}">Retrait sur rendez-vous</a>, du lundi au samedi de 9 h à 19 h<br>
 <a href="tel:{TEL_LIEN}">{TEL}</a> · {EMAIL_HTML}<br>
 </address>
 {bouton_insta("insta-pied")}
 {lien_avis("avis-pied")}
 <nav class="liens-pied" aria-label="Informations légales">
  <a href="{lien('questions/', prof)}">Questions fréquentes</a>
  <a href="{lien('mentions-legales/', prof)}">Mentions légales</a>
  <a href="{lien('conditions-de-commande/', prof)}">Conditions de commande</a>
  <a href="{lien('confidentialite/', prof)}">Confidentialité</a>
 </nav>
</footer>'''

def bandeau():
    if ESSAI:
        return ('<div class="bandeau-apercu" role="note">Version d\'essai du nouveau site, non référencée par les moteurs de recherche : '
                'une demande envoyée ici arrive vraiment à contact@madamecho.com.</div>')
    if not APERCU:
        return ""
    return ('<div class="bandeau-apercu" role="note">Aperçu privé du nouveau site, version du 3 novembre : '
            'rien n\'est en ligne et le formulaire n\'envoie rien.</div>')

def page(chemin, titre, desc, corps, prof, script_page="", jsonld=None, classe="", indexer=True, image=None, image_alt=None, titre_partage=None):
    """indexer=False : page utile mais sans intérêt dans les résultats (Ma demande, 404), « noindex, follow » même en ligne.
    image : image de partage (1200 x 630) propre à la page, sinon celle du site."""
    r = R(prof)
    url = SITE + (chemin[:-len("index.html")] if chemin.endswith("index.html") else chemin)
    if not EN_LIGNE:
        robots = '<meta name="robots" content="noindex, nofollow">\n'
    elif not indexer:
        robots = '<meta name="robots" content="noindex, follow">\n'
    else:
        robots = '<meta name="robots" content="index, follow, max-image-preview:large">\n'
    canon = f'<link rel="canonical" href="{url}">\n' if indexer else ""
    image = image or "partage.jpg"
    image_alt = image_alt or "Choux craquelin de Madame Cho posés sur une pierre claire"
    tp = titre_partage or titre
    ld = f'<script type="application/ld+json">{json.dumps(jsonld, ensure_ascii=False)}</script>\n' if jsonld else ""
    cfg = '<script>window.MC_APERCU=true;</script>\n' if APERCU else ""
    mesure = f'<script src="{r}assets/mesure.js?v={VERSION}" data-matomo="{E(MATOMO)}" data-site="{MATOMO_SITE}"></script>\n' if MESURE else ""
    return f'''<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>{E(titre)}</title>
<meta name="description" content="{E(desc)}">
{robots}{canon}<meta property="og:type" content="website">
<meta property="og:site_name" content="Madame Cho">
<meta property="og:title" content="{E(tp)}">
<meta property="og:description" content="{E(desc)}">
<meta property="og:url" content="{url}">
<meta property="og:image" content="{SITE}assets/photos/{image}">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta property="og:image:alt" content="{E(image_alt)}">
<meta property="og:locale" content="fr_FR">
<meta name="twitter:card" content="summary_large_image">
<meta name="theme-color" content="#ffffff">
<link rel="icon" href="{r}favicon.ico" sizes="48x48">
<link rel="icon" href="{r}assets/favicon.svg" type="image/svg+xml">
<link rel="apple-touch-icon" href="{r}assets/apple-touch-icon.png">
<link rel="manifest" href="{r}assets/site.webmanifest?v={VERSION}">
<link rel="preload" href="{r}assets/polices/jost-latin-400-normal.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="{r}assets/site.css?v={VERSION}">
{ld}</head>
<body class="{classe}">
{bandeau()}{entete(prof)}
<main id="contenu">
{corps}
</main>
{pied(prof)}
{cfg}<script src="{r}assets/catalogue.js?v={VERSION}"></script>
<script src="{r}assets/site.js?v={VERSION}"></script>
{mesure}{script_page}<!-- test -->
</body>
</html>
'''

# ---------- Données structurées (25/11/2026) : ce que Google et les assistants IA lisent, invisible pour les visiteurs ----------
# Rien d'inventé (R-39) : noms, phrases, photos, tailles, parts et prix viennent de donnees.py, comme les pages.
def fil_ld(*etapes):
    """Fil d'Ariane d'une page : l'accueil, puis les (nom, chemin) donnés."""
    return {"@type": "BreadcrumbList", "itemListElement": [
        {"@type": "ListItem", "position": i + 1, "name": nom, "item": SITE + chemin}
        for i, (nom, chemin) in enumerate((("Accueil", ""),) + etapes)]}

def offre_ld(p):
    """Les prix d'un gâteau : une offre par taille (avec le nombre de parts), ou le prix à la pièce et le minimum de commande."""
    url = SITE + "carte/" + p["id"] + "/"
    vendeur = {"@type": "Bakery", "@id": SITE + "#maison", "name": "Madame Cho"}
    if "tarifs" in p:      # fiche vitrine (Number cake) : prix « à partir de »
        return {"@type": "AggregateOffer", "priceCurrency": "EUR", "lowPrice": f"{min(t[1] for t in p['tarifs'])/100:.2f}",
                "offerCount": len(p["tarifs"]), "url": url, "seller": vendeur}
    if p["mode"] == "taille":
        prix = [t[3] for t in p["tailles"]]
        return {"@type": "AggregateOffer", "priceCurrency": "EUR", "lowPrice": f"{min(prix)/100:.2f}", "highPrice": f"{max(prix)/100:.2f}",
                "offerCount": len(prix), "url": url, "seller": vendeur,
                "offers": [{"@type": "Offer", "name": f"{l} · {pour}", "price": f"{px/100:.2f}", "priceCurrency": "EUR", "url": url}
                           for _c, l, pour, px in p["tailles"]]}
    return {"@type": "Offer", "priceCurrency": "EUR", "price": f"{p['unite']/100:.2f}", "url": url, "seller": vendeur,
            "eligibleQuantity": {"@type": "QuantitativeValue", "minValue": p["minimum"], "unitText": "pièces"}}

def produit_ld(p):
    """Un gâteau de la carte (Product), le même sur sa fiche et dans la carte de l'accueil."""
    url = SITE + "carte/" + p["id"] + "/"
    return {"@type": "Product", "@id": url + "#gateau", "name": p["nom"], "url": url,
            "description": p["phrase"] + (" " + " ".join(p["textes"]) if "textes" in p else ""),
            "image": [SITE + "assets/photos/" + p["photo"] + "-grand.webp", SITE + "assets/photos/partage-" + p["id"] + ".jpg"],
            "brand": {"@type": "Brand", "name": "Madame Cho"}, "category": "Pâtisserie", "offers": offre_ld(p)}

def carte_items(prof, h="h3"):
    out = []
    for p in CARTE:
        out.append(f'''<a class="gateau" href="{lien('carte/' + p['id'] + '/', prof)}">
 <div class="cadre">{img('charlotte-dessus' if p['id'] == 'charlotte-chocolat-framboise' else p['photo'], prof, p['alt'], "(min-width: 860px) 31vw, (min-width: 700px) 46vw, 100vw")}</div>
 <div class="legende"><{h}>{E(p['nom'])}</{h}><p>{E(p['court'])}</p>
 <div class="meta"><span>{E(p['carte_pour'])}</span><b>{E(p['carte_prix'])}</b></div></div>
</a>''')
    if DUO["actif"]:
        out.insert(0, f'''<a class="gateau" data-jusqua="{duo_jusqua()[0]}" href="{lien("carte/buche-duo/", prof)}"><div class="cadre">{img("buche-duo", prof, "Bûches chocolat-noisette et exotique", "(min-width: 860px) 31vw, (min-width: 700px) 46vw, 100vw")}</div><div class="legende"><{h}>{E(DUO["titre"])}</{h}><p>{E(DUO["fin"])}</p><div class="meta"><span>Deux bûches au choix</span><b>dès {duo_formules()[0][1]}</b></div></div></a>''')
    return "\n".join(out)

# ---------- Offre Duo de bûches (DUO, donnees.py) ----------
MOIS_FR = ["", "janvier", "février", "mars", "avril", "mai", "juin", "juillet", "août", "septembre", "octobre", "novembre", "décembre"]
def duo_buches():
    """Les bûches qui comptent pour l'offre : payées d'avance, vendues à la taille."""
    return [p for p in PRODUITS if p.get("paiement_direct") and p["mode"] == "taille"]

def duo_jusqua():
    """Le dernier jour de l'offre : le dernier jour de commande des bûches (« cloture » de leur saison). (AAAA-MM-JJ, « 21 décembre 2026 »)."""
    jours = {p["saison"]["cloture"] for p in duo_buches()}
    assert len(jours) == 1, "Offre Duo : les bûches n'ont pas toutes le même dernier jour de commande"
    iso = jours.pop()
    a, m, j = (int(x) for x in iso.split("-"))
    return iso, f"{j} {MOIS_FR[m]} {a}"

def duo_formules():
    """Les trois formules de l'offre, calculées depuis les tarifs des bûches :
    (texte, prix Duo, prix des mêmes bûches à l'unité, détail de ce prix, pourcentage)."""
    buches = duo_buches()
    tailles = {c: (pour, prix) for c, _, pour, prix in buches[0]["tailles"]}
    for p in buches:   # l'offre annonce un seul tarif par taille : les bûches doivent avoir les mêmes prix
        assert {c: (pour, prix) for c, _, pour, prix in p["tailles"]} == tailles, "Offre Duo : les bûches n'ont pas toutes les mêmes tailles et prix"
    assert set(DUO["remises"]) == set(tailles), "Offre Duo : une remise par taille de bûche"
    codes = sorted(tailles, key=lambda c: tailles[c][1])
    out = []
    for i, c1 in enumerate(codes):
        for c2 in codes[i:]:
            plein = tailles[c1][1] + tailles[c2][1]
            duo = plein - DUO["remises"][c1] - DUO["remises"][c2]
            texte = f"2 bûches de {tailles[c1][0]}" if c1 == c2 else f"1 bûche de {tailles[c1][0]} + 1 bûche de {tailles[c2][0]}"
            detail = f"2 × {euros(tailles[c1][1])}" if c1 == c2 else f"{euros(tailles[c1][1])} + {euros(tailles[c2][1])}"
            pc = f"{(plein - duo) * 100 / plein:.1f}".replace(".", ",")
            out.append((texte, euros(duo), euros(plein), detail, pc))
    return out

def duo_bloc(titre="h2", lien_carte=""):
    """L'encart de l'offre (accueil et fiches des bûches) ; vide quand l'offre est éteinte. Le prix comparé est celui des mêmes
    bûches achetées à l'unité, écrit sous chaque tarif, sur sa propre ligne (audit n° 17, C17-04 ; lisible sur un téléphone de 320 px).
    data-jusqua : après ce jour, site.js retire l'encart."""
    if not DUO["actif"]: return ""
    iso, clair = duo_jusqua()
    ins = lambda s: E(s).replace(" €", "\u00a0€").replace(" × ", "\u00a0×\u00a0")   # jamais de retour à la ligne entre un montant et son « € » (téléphone)
    li = "".join(f'<li>{ins(t)} : <b>{ins(d)}</b> <span class="ref">au lieu de {ins(pl)} à l’unité ({ins(det)}), soit\u00a0−{pc}\u00a0%</span></li>' for t, d, pl, det, pc in duo_formules())
    bouton = f'<a class="bouton" href="{lien_carte}">Composer mon duo</a>' if lien_carte else ""
    return f'''<div class="offre-duo" data-jusqua="{iso}"><{titre} class="etiquette">{E(DUO["titre"])}</{titre}>
 <p>{E(DUO["texte"])}</p>
 <ul>{li}</ul>
 <p>{E(DUO["fin"])}</p>
 <p class="petit">{E(DUO["petit"].format(jusqua=clair))}</p>{bouton}</div>'''

def duo_phrases():
    """L'offre en phrases, pour les Conditions de commande et les Questions fréquentes (audit n° 17, C17-04) : (prix, règle des paires)."""
    f = duo_formules()
    prix = " ; ".join(f"{d} au lieu de {pl} pour {t[0].lower() + t[1:]}" for t, d, pl, _, _ in f)
    prix = prix.replace("pour 2 bûches", "pour deux bûches").replace("pour 1 bûche de ", "pour une bûche de ").replace(" + 1 bûche de ", " et une de ")
    return prix

# ---------- Accueil ----------
def accueil(prof=0):
    a = lien("ma-demande/", prof)
    def depuis(cle):
        """Lien vers « Ma demande » déjà commencée (ENVIES, 14/11/2026) : ?demande=<clé>, et le clic compté par Matomo."""
        return f'href="{a}?demande={cle}#perso" data-evenement="{E(ENVIES[cle]["evenement"])}"'
    anniv = "".join(f"<p>{E(x)}</p>" for x in ANNIV)
    rep = "".join(f"<li>{E(x)}</li>" for x in REPERES)
    etapes = "".join(f'<li><span class="num">{i}</span><b>{E(t)}</b><span>{E(d)}</span></li>' for i, (t, d) in enumerate(ETAPES, 1))
    prat = "".join(f"<div><dt>{E(t)}</dt><dd>{E(d)}</dd></div>" for t, d in PRATIQUE)
    pros = ""
    if AVEC_PROS:
        rs = "".join(f'<li><a href="{E(u)}" rel="noopener" target="_blank">{E(x)}</a></li>' for x, u in RESTOS)
        of = "".join(f"<li>{E(x)}</li>" for x in OFFRE)
        offre = (f'''<ul class="offre">{of}</ul><p class="petit">Commande deux semaines à l'avance, sur devis.</p>
 <a class="bouton" href="{a}?pro=1#coordonnees">Demander un devis</a>''') if DEMANDE_PRO else ""
        titre = "Pour les restaurants et les entreprises" if DEMANDE_PRO else "Pour les restaurants et les cafés"
        pros = f'''<section class="bloc" id="pros" aria-labelledby="t-pros"><div class="deux">
 <div><h2 class="titre" id="t-pros"><span class="etiquette">Professionnels</span> {titre}</h2><p>{E(PROS if DEMANDE_PRO else PROS_REF)}</p>
 <div class="sous-titre">Ils servent nos desserts</div><ul class="restos">{rs}</ul>
 {offre}</div>
 <div>{img("professionnels-desserts", prof, "Assortiment de desserts : tarte aux fruits à coque, pâtisseries individuelles et gâteau aux carottes", "(min-width: 860px) 45vw, 100vw", grand="professionnels-final-grand.webp", petit="professionnels-final-600.webp")}</div>
</div></section>'''
    # Offre Duo de bûches (DUO, donnees.py), juste sous la carte
    duo = f'<section class="bloc" id="offre-duo" data-jusqua="{duo_jusqua()[0]}" aria-label="{E(DUO["titre"])}"><div class="large">{duo_bloc("h2", lien("carte/buche-duo/", prof))}</div></section>\n' if DUO["actif"] else ""
    # Bûches de Noël (NOEL, donnees.py) : la section n'existe que si elle est allumée
    noel = ""
    if NOEL["actif"]:
        nt = "".join(f"<p>{E(x)}</p>" for x in NOEL["textes"])
        noel = f'''<section class="bloc" id="noel" aria-labelledby="t-noel"><div class="large">
 <h2 class="titre" id="t-noel"><span class="etiquette">{E(NOEL['etiquette'])}</span> {E(NOEL['titre'])}</h2>
 {nt}
 <p class="petit">{E(NOEL['petit'])}</p>
 <a class="bouton" {depuis("buche-noel")}>{E(NOEL['bouton'])}</a>
</div></section>
'''
    # Bloc Événements de Youngmi (12/11/2026). Décision d'Olivier du 14/11/2026 : les photos d'Halloween restent, elles montrent ce que
    # Madame Cho sait faire sur un thème. Seuls le deuxième paragraphe (« Quel que soit votre thème… ») et le début de la légende ont
    # été écrits ce jour-là, pour dire que tous les thèmes sont possibles ; le reste est le texte de Youngmi.
    corps = f'''<section class="ouverture" aria-labelledby="t-accueil">
 {img("ouverture", prof, "Quatre choux craquelin posés sur une pierre claire, dans la lumière du matin", "(min-width: 860px) calc(100vw - 96px), 100vw", lazy=False, grand="ouverture-1600.webp", petit="ouverture-800.webp")}
 <div class="texte"><h1 id="t-accueil">{E(H1)}</h1><p>{E(SOUS)}</p><a class="lien" href="#carte">Voir la carte</a></div>
</section>
<p class="intro">{E(INTRO)}</p>
<section class="bloc" id="carte" aria-labelledby="t-carte"><h2 class="etiquette centre" id="t-carte">La carte</h2>
 <div class="grille">{carte_items(prof)}</div>
 <p class="petit centre">{E(TRACES)}</p>
</section>
{duo}{noel}<section class="bloc anniversaires-selecteur" id="anniversaires" aria-labelledby="t-anniversaires"><div class="heading"><span class="etiquette">Anniversaires &amp; moments à partager</span><h2 id="t-anniversaires">À chaque fête, son gâteau.</h2><p>Choisissez la création qui vous ressemble.</p></div>
<div class="choices" role="tablist" aria-label="Choisir un gâteau">
<button id="tab-carre" class="choice" role="tab" aria-selected="true" aria-controls="panel-carre" data-cake="carre"><img src="assets/photos/carre-dessus.png" alt="Gâteau carré aux fruits et à la crème"><span class="card-text"><strong>Le Carré à partager</strong><span>Facile à découper, généreux à partager.</span><b>À partir de 45 €</b></span><span class="selected-mark" aria-hidden="true">✓</span></button>
<button id="tab-number" class="choice" role="tab" aria-selected="false" aria-controls="number-cake" tabindex="-1" data-cake="number"><img src="assets/photos/number-cake-dessus-grand.webp" alt="Number Cake façon Saint-Honoré"><span class="card-text"><strong>Number Cake</strong><span>Le Saint-Honoré, à votre chiffre.</span><b>À partir de 40 €</b></span><span class="selected-mark" aria-hidden="true">✓</span></button>
<button id="tab-nom" class="choice" role="tab" aria-selected="false" aria-controls="gateau-nom" tabindex="-1" data-cake="nom"><img src="assets/photos/anniversaire-grand.webp" alt="Gâteau d’anniversaire au chocolat"><span class="card-text"><strong>Un gâteau à votre nom</strong><span>Vos saveurs, votre message, votre fête.</span><b>Une création sur mesure</b></span><span class="selected-mark" aria-hidden="true">✓</span></button></div>
<section class="detail" id="panel-carre" role="tabpanel" aria-labelledby="tab-carre" tabindex="0"><div class="gallery"><img class="main-photo" src="assets/photos/carre-dessus.png" alt="Le Carré à partager, vue du dessus"><div class="thumbs" aria-label="Photos du Carré"><button aria-label="Vue du dessus" aria-pressed="true" data-image="carre-dessus.png"><img src="assets/photos/carre-dessus.png" alt=""></button><button aria-label="Détail du gâteau" aria-pressed="false" data-image="carre-detail.png"><img src="assets/photos/carre-detail.png" alt=""></button></div><p class="caption">Une création aux fruits, à personnaliser selon vos envies.</p></div><div class="description"><span class="etiquette">À partager</span><h3>Le Carré à partager</h3><p class="lead">De belles parts à partager,<br>de beaux moments à savourer.</p><p>Pour un anniversaire d’enfant, une fête entre collègues ou le plaisir de se retrouver, un gâteau généreux, facile à découper et à partager.</p><p>Fruits et crèmes se choisissent selon vos envies.</p><div class="facts"><span>Formats</span><strong>De 20 × 20 cm à 30 × 30 cm</strong><span class="price">À partir de 45 €</span></div><p class="caption">Pour plus de parts, contactez-nous pour un devis.<br>Prix TTC · Création sur commande.</p><a class="bouton plein" {depuis("carre-partager")}>Personnaliser mon carré</a><p class="caption">Parlez-nous de votre occasion, de vos envies et de la date souhaitée.</p></div></section>
<section class="birthday-panel" id="number-cake" role="tabpanel" aria-labelledby="tab-number" tabindex="0"><div class="deux">
 <figure class="number-galerie">
  {img("number-cake-dessus", prof, "Number Cake façon Saint-Honoré en deux chiffres, vu du dessus", "(min-width: 860px) 45vw, 100vw", cls="number-photo")}
  <div class="number-miniatures" role="group" aria-label="Photos du Number Cake">
   <button type="button" data-number-photo="number-cake-detail" data-alt="Détail des choux caramélisés et du feuilletage" aria-label="Détail des choux et du feuilletage" aria-pressed="false">{img("number-cake-detail", prof, "", "72px")}</button>
   <button type="button" data-number-photo="number-cake-dessus" data-alt="Number Cake façon Saint-Honoré en deux chiffres, vu du dessus" aria-label="Vue du dessus" aria-pressed="true">{img("number-cake-dessus", prof, "", "72px")}</button>
   <button type="button" data-number-photo="number-cake-perspective" data-alt="Number Cake façon Saint-Honoré, vu de trois quarts" aria-label="Vue de trois quarts" aria-pressed="false">{img("number-cake-perspective", prof, "", "72px")}</button>
  </div>
  <figcaption>Le modèle présenté est composé de deux chiffres pour 8 personnes,<br>disposés sur un support de 25 × 25 cm.</figcaption>
 </figure>
 <div><h3 class="titre" id="t-number-cake"><span class="etiquette">Anniversaires</span> Number Cake façon Saint-Honoré</h3>
  <p>Le Saint-Honoré revisité en gâteau chiffre pour les anniversaires !</p>
  <p>Une pâte feuilletée croustillante, une crème à la vanille, du caramel, une chantilly à la vanille et de petits choux caramélisés.</p>
  <div class="number-tarifs">
   <div><span>1 chiffre · à partir de 4 personnes</span><strong>40 € <small>(pour 4 personnes)</small></strong></div>
   <div><span>2 chiffres · à partir de 8 personnes</span><strong>70 € <small>(pour 8 personnes)</small></strong></div>
  </div>
  <p class="petit">Pour plus de parts, contactez-nous pour un devis.<br>Prix TTC · Création sur commande.</p>
  <a class="bouton" {depuis("number-cake")}>Faire ma demande</a>
 </div>
</div></section>
<section class="birthday-panel" id="gateau-nom" role="tabpanel" aria-labelledby="tab-nom" tabindex="0"><div class="deux">
 <div>{img("anniversaire", prof, "Tiramisu cerclé de chocolat, saupoudré de cacao et de feuilles d'or", "(min-width: 860px) 45vw, 100vw")}</div>
 <div><h3 class="titre" id="t-anniv"><span class="etiquette">Anniversaires</span> Un gâteau à votre nom</h3>{anniv}
 <a class="bouton" {depuis("anniversaire")}>Faire ma demande</a></div>
</div></section>
</section>
<section class="bloc" id="evenements" aria-labelledby="t-evenements"><div class="large">
 <h2 class="titre" id="t-evenements"><span class="etiquette">Événements &amp; créations sur commande</span> Un thème, une occasion, une touche gourmande.</h2>
 <p>Anniversaire d’enfant, baptême, mariage ou toute autre occasion : Madame Cho imagine des créations gourmandes sur commande, adaptées au thème et à l’ambiance que vous souhaitez.</p>
 <p>Quel que soit votre thème, du plus classique au plus fantaisiste, Madame Cho lui donne forme avec le même soin du détail. Halloween n’est ici qu’un exemple parmi tant d’autres !</p>
 <p>Partagez vos envies, votre thème, la date et le nombre de personnes : imaginons ensemble les douceurs qui accompagneront votre événement.</p>
 <figure class="evenements-collage">{img("halloween-triptyque", prof, "Créations d’Halloween : truffes araignées et biscuits doigts de sorcière, mini-gâteaux au chocolat et desserts fantômes", "(min-width: 1200px) 1100px, 100vw")}<figcaption>Halloween à la façon de Madame Cho : truffes au chocolat en forme d’araignées et biscuits « doigts de sorcière », mini-gâteaux au chocolat et desserts fantômes.</figcaption></figure>
 <a class="bouton" {depuis("evenement")}>Parlons de votre événement</a>
</div></section>
{pros}
<section class="bloc" id="maison" aria-labelledby="t-maison"><div class="maison">
 <figure class="portrait">{img("youngmi", prof, "Madame Cho en cuisine, en toque, dressant des assiettes", "(min-width: 860px) 40vw, 100vw", grand="youngmi-900.webp", petit="youngmi-450.webp")}</figure>
 <div><h2 class="titre" id="t-maison"><span class="etiquette">La maison</span> Madame Cho</h2><p>{E(PARCOURS)}</p><ul class="reperes">{rep}</ul>
 {bouton_insta()}
 {lien_avis()}</div>
</div><div class="deux atelier">
 <figure>{img("atelier", prof, "Étagères et matériel de pâtisserie dans l’atelier de Madame Cho", "(min-width: 860px) 40vw, 100vw")}<figcaption>Dans l’atelier de Madame Cho.</figcaption></figure>
 <div><h3 class="titre">Dans l’atelier</h3><p>C’est dans cet atelier que Madame Cho prépare ses créations. Ustensiles, moules et petits équipements composent son espace de travail au quotidien.</p><a class="bouton" href="{lien('carte/', prof)}">Découvrir les gâteaux</a></div>
</div></section>
<section class="bloc" id="commander" aria-labelledby="t-cmd"><div class="large">
 <h2 class="titre" id="t-cmd"><span class="etiquette">Commander</span> Comment ça marche</h2>
 <ol class="etapes">{etapes}</ol>
 <dl class="pratique">{prat}</dl>
 <div class="centre"><a class="bouton plein" href="#carte">Choisir les gâteaux</a></div>
</div></section>'''
    ld = {"@context": "https://schema.org", "@graph": [
        {"@type": "WebSite", "@id": SITE + "#site", "url": SITE, "name": "Madame Cho", "inLanguage": "fr-FR",
         "publisher": {"@id": SITE + "#maison"}},
        dict(MAISON_LD, hasOfferCatalog={"@type": "OfferCatalog", "name": "La carte", "url": SITE + "carte/",
                                         "itemListElement": [produit_ld(p) for p in CARTE]})]}
    result = page("index.html", SEO_ACCUEIL[0], SEO_ACCUEIL[1], corps, prof, jsonld=ld, classe="accueil",
                image_alt="Quatre choux craquelin de Madame Cho posés sur une pierre claire")
    result = result.replace('</head>', f'<link rel="stylesheet" href="{R(prof)}assets/anniversaires.css?v={VERSION}">\n</head>')
    result = result.replace('</body>', f'<script src="{R(prof)}assets/anniversaires.js?v={VERSION}"></script>\n</body>')
    result = result.replace('</head>', f'<link rel="stylesheet" href="{R(prof)}assets/number-cake.css?v=2026-11-12">\n</head>')
    return result.replace('</body>', f'<script src="{R(prof)}assets/number-cake.js?v=2026-11-12"></script>\n</body>')

# ---------- La carte (page seule, pour le QR code et Instagram) ----------
def carte():
    prof = 1
    corps = f'''<section class="bloc premier" aria-labelledby="t-carte"><div class="tete-page"><h1 class="etiquette centre" id="t-carte">La carte</h1>
 <p class="chapo centre">{NOMBRES.get(len(CARTE), str(len(CARTE)))} gâteaux préparés à la commande par Madame Cho, à retirer sur rendez-vous à Meudon.</p></div>
 <div class="grille">{carte_items(prof, "h2")}</div>
 <p class="petit centre">{E(TRACES)}</p>
 <p class="centre"><a class="bouton" href="{lien('', prof)}#anniversaires">Un gâteau d'anniversaire ?</a></p>
</section>'''
    ld = {"@context": "https://schema.org", "@graph": [
        fil_ld(("La carte", "carte/")),
        {"@type": "ItemList", "name": "La carte", "numberOfItems": len(CARTE), "itemListElement": [
            {"@type": "ListItem", "position": i + 1, "name": p["nom"], "url": SITE + "carte/" + p["id"] + "/"}
            for i, p in enumerate(CARTE)]}]}
    return page("carte/index.html", SEO_CARTE[0], SEO_CARTE[1], corps, prof, jsonld=ld)

# ---------- Page d'un gâteau ----------
def autres_gateaux(p, prof):
    """« Les autres gâteaux » d'une fiche : les vignettes, et la classe de leur grille (cinq de front ; six quand une fiche vitrine est sur le site)."""
    autres = [q for q in CARTE if q["id"] != p["id"]]
    vignettes = "".join(
        f'<a class="autre" href="{lien("carte/" + q["id"] + "/", prof)}">{img(q["photo"], prof, q["alt"], "(min-width: 860px) 18vw, 45vw")}<span>{E(q["nom"])}</span></a>'
        for q in autres)
    return vignettes, "autres" if len(autres) == 5 else "autres par-six"

def fiche(p):
    prof = 2
    compo = ""
    if p["compo"]:
        compo = '<ul class="compo">' + "".join(f"<li>{E(x)}</li>" for x in p["compo"]) + "</ul>"
    if p["mode"] == "taille":
        opts = "".join(
            f'<label class="taille"><input type="radio" name="taille" value="{c}"{" checked" if i == 1 else ""}>'
            f'<span class="t-nom">{E(l)}{(" · " + E(pour)) if pour else ""}</span><b>{euros(prix)}</b></label>'
            for i, (c, l, pour, prix) in enumerate(p["tailles"]))
        choix = f'''<fieldset class="choix"><legend>Taille</legend>{opts}</fieldset>
<div class="quantite-ligne"><span id="q-libelle">Quantité</span>
 <div class="pas" role="group" aria-labelledby="q-libelle"><button type="button" data-moins aria-label="Un de moins">−</button><output data-q aria-live="polite">1</output><button type="button" data-plus aria-label="Un de plus">+</button></div></div>'''
    else:
        lignes = "".join(
            f'''<div class="parfum" data-parfum="{c}"><div class="p-texte"><span class="p-nom" id="pn-{c}">{E(l)}</span>{f'<span class="p-desc">{E(d)}</span>' if d else ''}</div>
 <div class="pas" role="group" aria-labelledby="pn-{c}"><button type="button" data-moins aria-label="{p['pas']} de moins : {E(l)}">−</button><output data-q aria-live="polite">0</output><button type="button" data-plus aria-label="{p['pas']} de plus : {E(l)}">+</button></div></div>'''
            for c, l, d in p["parfums"])
        choix = f'''<fieldset class="choix parfums"><legend>{"Parfums" if p["id"] != "cookies" else "Combinaisons"}</legend>{lignes}</fieldset>
<p class="regle">{E(p["regle"])} <span class="prix-u">{euros(p["unite"])} la pièce · {E(p["taille"].lower())}.</span></p>
<p class="total" data-total aria-live="polite"></p>'''
    perso = PLAQUE if p["plaque"] else "Pas de personnalisation pour ce gâteau."
    details = [("Commander", p["delai_txt"].capitalize() + ", sur rendez-vous à Meudon."),
               ("Personnalisation", perso + (" Sur demande : goût, couleurs, ingrédients, recette." if p["plaque"] else "")),
               ("Allergènes", p["allergenes"] + " " + TRACES),
               ("Conservation", p["conservation"])]
    dl = "".join(f"<div><dt>{E(a)}</dt><dd>{E(b)}</dd></div>" for a, b in details)
    autres_html, autres_classe = autres_gateaux(p, prof)
    photo_html = f'<div class="fiche-photo">{img(p["photo"], prof, p["alt"], "(min-width: 860px) 50vw, 100vw", lazy=False)}</div>'
    if p['id'] == 'charlotte-chocolat-framboise':
        photo_html = f'''<div class="fiche-photo charlotte-galerie">
 {img("charlotte-dessus", prof, "Charlotte chocolat-framboise vue du dessus", "(min-width: 860px) 50vw, 100vw", lazy=False, cls="charlotte-principale")}
 <div class="charlotte-miniatures" role="group" aria-label="Photos de la charlotte">
 <button type="button" aria-label="Vue du dessus" aria-pressed="true">{img("charlotte-dessus", prof, "Charlotte chocolat-framboise vue du dessus", "72px")}</button>
 <button type="button" aria-label="Vue de trois quarts" aria-pressed="false">{img("charlotte-profil", prof, "Charlotte chocolat-framboise vue de trois quarts", "72px")}</button>
 </div></div>'''
    if p['id'] == 'framboisier':
        photo_html = f'''<div class="fiche-photo charlotte-galerie">
 {img("framboisier", prof, p["alt"], "(min-width: 860px) 50vw, 100vw", lazy=False, cls="charlotte-principale")}
 <div class="charlotte-miniatures" role="group" aria-label="Photos du framboisier">
 <button type="button" aria-label="Vue de trois quarts" aria-pressed="true">{img("framboisier", prof, "Framboisier vu de trois quarts", "72px")}</button>
 <button type="button" aria-label="Vue du dessus" aria-pressed="false">{img("framboisier-dessus", prof, "Framboisier vu du dessus", "72px")}</button>
 </div></div>'''
        dl = "".join(f"<div><dt>{E(a)}</dt><dd>{E(b)}</dd></div>" for a, b in details[2:])  # allergènes et conservation, comme les bûches
        choix = choix.replace('<legend>Taille</legend>', '<legend>Nombre de personnes</legend>')
    if p['id'] == 'entremets-fruits':
        photo_html = f'''<div class="fiche-photo charlotte-galerie">
 {img("entremets-hiver-sans-support", prof, p["alt"], "(min-width: 860px) 50vw, 100vw", lazy=False, cls="charlotte-principale")}
 <div class="charlotte-miniatures" role="group" aria-label="Photos de l'entremets aux fruits">
 <button type="button" aria-label="Mangue et kiwi, version d'hiver" aria-pressed="true">{img("entremets-hiver-sans-support", prof, p["alt"], "72px")}</button>
 <button type="button" aria-label="Figues et fruits de saison" aria-pressed="false">{img("entremets", prof, "Entremets aux figues et fruits de saison", "72px")}</button>
 </div></div>'''
    if p['id'] in ('buche-exotique', 'buche-chocolat-noisette'):
        # Les deux bûches : même fiche (photo entière, coupe, part sur assiette) et mêmes dates de retrait.
        b = p['id']
        alt_entiere = "Bûche exotique entière, décor mangue-passion sur fond sauge" if b == 'buche-exotique' else p["alt"]
        vues = [(b + "-entiere", "Bûche entière"), (b + "-coupe", "Vue de la coupe"), (b + "-assiette", "Part sur assiette")]
        miniatures = "".join(f'<button type="button" aria-label="{E(a)}" aria-pressed="{str(i == 0).lower()}">{img(n, prof, a, "72px")}</button>' for i, (n, a) in enumerate(vues))
        photo_html = f'<div class="fiche-photo charlotte-galerie">{img(b + "-entiere", prof, alt_entiere, "(min-width: 860px) 50vw, 100vw", lazy=False, cls="charlotte-principale")}<div class="charlotte-miniatures" role="group" aria-label="Photos de la bûche">{miniatures}</div></div>'
        dl = "".join(f"<div><dt>{E(a)}</dt><dd>{E(b)}</dd></div>" for a, b in details[2:])
        choix = choix.replace('<legend>Taille</legend>', '<legend>Nombre de personnes</legend>')
        choix = choix.replace('value="24" checked', 'value="24"').replace('value="18"', 'value="18" checked')
        retrait = '<div class="reservation-buche"><h2 class="etiquette">Réservation &amp; retrait</h2><p>Retrait sur rendez-vous du <b>7 au 24 décembre</b>, jusqu’à <b>midi le 24</b>.<br>Merci de commander au moins <b>48 h à l’avance</b>.<br>Pour un retrait le <b>24 décembre</b>, réservez au plus tard le <b>21 décembre</b>.</p></div>'
        choix = choix.replace('<div class="quantite-ligne">', retrait + duo_bloc("h2", lien("carte/buche-duo/", prof)) + '<div class="quantite-ligne">')
    conclusion = f'<p class="phrase">{E(p["conclusion"])}</p>' if p.get("conclusion") else ""
    corps = f'''<nav class="fil" aria-label="Fil d'Ariane"><a href="{lien('carte/', prof)}">← La carte</a></nav>
<article class="fiche" data-produit="{p['id']}">
 {photo_html}
 <div class="fiche-texte">
  <div class="etiquette">La carte</div>
  <h1 class="titre">{E(p['nom'])}</h1>
  <p class="phrase">{E(p['phrase'])}</p>
{conclusion}
  {compo}
  <form class="ajout" data-ajout novalidate>
   {choix}
   <button class="bouton plein" type="submit" data-ajouter>Ajouter à ma demande</button>
   <p class="confirmation" data-confirmation role="status" aria-live="polite"></p>
  </form>
  <dl class="details">{dl}</dl>
  <div class="partage"><button type="button" class="lien-bouton" data-partager>Partager ce gâteau</button></div>
 </div>
</article>
<section class="bloc autres-bloc" aria-labelledby="t-autres"><h2 class="etiquette centre" id="t-autres">Les autres gâteaux</h2><div class="{autres_classe}">{autres_html}</div></section>'''
    url = SITE + "carte/" + p["id"] + "/"
    ld = {"@context": "https://schema.org", "@graph": [produit_ld(p), fil_ld(("La carte", "carte/"), (p["nom"], "carte/" + p["id"] + "/"))]}
    titre_seo, desc = SEO_PRODUITS[p["id"]]
    result = page(f"carte/{p['id']}/index.html", f"{titre_seo} · Madame Cho", desc, corps, prof, jsonld=ld, classe="page-fiche",
                image="partage-" + p["id"] + ".jpg", image_alt=p["alt"], titre_partage=f"{p['nom']} · Madame Cho")
    if p['id'] in ('charlotte-chocolat-framboise', 'framboisier', 'entremets-fruits', 'buche-exotique', 'buche-chocolat-noisette'):
        result = result.replace('</head>', f'<link rel="stylesheet" href="{R(prof)}assets/charlotte-galerie.css?v=2026-11-12">\n</head>')
        result = result.replace('</body>', f'<script src="{R(prof)}assets/charlotte-galerie.js?v=2026-11-12"></script>\n</body>')
    return result

# ---------- Fiche de l'offre Duo de bûches ----------
def fiche_duo():
    """Deux bûches du catalogue existant, sans nouveau produit facturable."""
    prof = 2
    buches = duo_buches()
    iso, clair = duo_jusqua() if DUO["actif"] else ("", "")
    photo = img("buche-duo", prof, "Les deux bûches de Noël, chocolat-noisette et exotique", "(min-width: 860px) 50vw, 100vw", lazy=False)
    tarifs = "".join(f'<div class="duo-tarif"><span>{E(t)}</span><b>{E(d)}</b><span class="duo-ref">au lieu de <s>{E(pl)}</s> à l’unité</span></div>' for t, d, pl, _, _ in duo_formules()) if DUO["actif"] else ""
    textes = ""
    for p in reversed(buches):
        compo = "".join(f"<li>{E(x)}</li>" for x in p["compo"])
        textes += f'''<section class="duo-parfum"><h2>{E(p["nom"])}</h2><p class="phrase">{E(p["court"])}</p><ul class="compo">{compo}</ul></section>'''
    choix = ""
    for i, initial in enumerate(reversed(buches), 1):
        opts = "".join(f'<option value="{p["id"]}"{" selected" if p == initial else ""}>{E(p["nom"])}</option>' for p in buches)
        tailles = "".join(f'<option value="{t}">{E(pour)}</option>' for t, _, pour, _ in initial["tailles"])
        choix += f'''<fieldset class="choix duo-ligne" data-duo-ligne><legend>Bûche {i}</legend><label class="champ"><span>Parfum</span><select data-duo-parfum>{opts}</select></label><label class="champ"><span>Nombre de personnes</span><select data-duo-taille>{tailles}</select></label></fieldset>'''
    infos = "".join(f'<div><dt>Allergènes — {E(p["nom"])}</dt><dd>{E(p["allergenes"])}</dd></div>' for p in buches)
    infos += f'<div><dt>Traces</dt><dd>{E(TRACES)}</dd></div><div><dt>Conservation</dt><dd>{E(buches[0]["conservation"])}</dd></div>'
    retrait = '<div class="reservation-buche"><h2 class="etiquette">Réservation &amp; retrait</h2><p>Retrait sur rendez-vous du <b>7 au 24 décembre</b>, jusqu’à <b>midi le 24</b>.<br>Merci de commander au moins <b>48 h à l’avance</b>.<br>Pour un retrait le <b>24 décembre</b>, réservez au plus tard le <b>21 décembre</b>.</p></div>'
    commande = f'''<div data-jusqua="{iso}" data-duo-commande><form class="ajout duo-commande" data-duo-form><h2 class="etiquette">Composez votre duo</h2><p class="petit">Vous pouvez choisir deux fois le même parfum.</p>{choix}<p class="total" data-duo-total aria-live="polite"></p><button class="bouton plein" type="submit" data-duo-ajouter disabled>Ajouter au panier</button><p class="confirmation" data-duo-confirmation role="status"></p></form>{retrait}<p class="petit">{E(DUO["petit"].format(jusqua=clair))}</p><noscript>Activez JavaScript pour composer votre duo.</noscript></div>''' if DUO["actif"] else ""
    fin = '<p data-duo-ferme' + (' hidden' if DUO["actif"] else '') + '>L’offre Duo de bûches est terminée.</p>'
    prix = f'<div class="duo-prix" data-jusqua="{iso}"><h2 class="etiquette">Tarifs de l’offre Duo</h2>{tarifs}</div>' if DUO["actif"] else ""
    corps = f'''<nav class="fil" aria-label="Fil d’Ariane"><a href="{lien("carte/", prof)}">← La carte</a></nav>
<article class="fiche fiche-duo">
 <div class="duo-visuel"><div class="fiche-photo">{photo}</div>{prix}</div>
 <div class="fiche-texte"><div class="etiquette">La carte</div><h1 class="titre">{E(DUO["titre"])}</h1><p class="phrase">{E(DUO["texte"])}</p>{textes}{commande}{fin}<dl class="details">{infos}</dl><div class="partage"><button type="button" class="lien-bouton" data-partager>Partager cette offre</button></div></div>
</article>'''
    ld = dict({"@context": "https://schema.org"}, **fil_ld(("La carte", "carte/"), (DUO["titre"], "carte/buche-duo/")))
    description = "Bûches de Noël chocolat-noisette et exotique façon cheesecake."
    if DUO["actif"]:
        description += f" Composez votre duo dès {duo_formules()[0][1]} les deux."
    return page("carte/buche-duo/index.html", "Offre Duo de bûches à Meudon · Madame Cho", description, corps, prof, jsonld=ld, classe="page-fiche", indexer=DUO["actif"], image="partage-buche-duo.jpg", image_alt="Deux bûches de Noël Madame Cho")

# ---------- Page d'une création sur commande, sans panier (fiche « vitrine » : le Number cake) ----------
def fiche_vitrine(v):
    """Comme la page d'un gâteau, sauf le choix : les prix sont montrés, et le bouton ouvre « Ma demande » déjà commencée (ENVIES).
    Galerie, tarifs et styles : ceux du bloc de l'accueil (number-cake.css et number-cake.js de Youngmi), sans rien y changer."""
    prof = 2
    minis = "".join(
        f'<button type="button" data-number-photo="{n}" data-alt="{E(a)}" aria-label="{E(l)}" aria-pressed="{"true" if n == v["photo"] else "false"}">{img(n, prof, "", "72px")}</button>'
        for n, a, l in v["photos"])
    textes = "".join(f"<p>{E(x)}</p>" for x in v["textes"])
    tarifs = "".join(f'<div><span>{E(l)}</span><strong>{euros(prix)} <small>({E(pour)})</small></strong></div>' for l, prix, pour in v["tarifs"])
    details = [("Commander", v["delai_txt"][:1].upper() + v["delai_txt"][1:] + ", sur rendez-vous à Meudon."),
               ("Personnalisation", v["personnalisation"]),
               ("Allergènes", v["allergenes"] + " " + TRACES),
               ("Conservation", v["conservation"])]
    dl = "".join(f"<div><dt>{E(a)}</dt><dd>{E(b)}</dd></div>" for a, b in details)
    autres_html, autres_classe = autres_gateaux(v, prof)
    envie = ENVIES[v["envie"]]
    corps = f'''<nav class="fil" aria-label="Fil d'Ariane"><a href="{lien('carte/', prof)}">← La carte</a></nav>
<article class="fiche fiche-vitrine">
 <div class="fiche-photo fiche-galerie"><figure class="number-galerie">
  {img(v["photo"], prof, v["alt"], "(min-width: 860px) 50vw, 100vw", lazy=False, cls="number-photo")}
  <div class="number-miniatures" role="group" aria-label="Photos : {E(v['nom'])}">{minis}</div>
  <figcaption>{E(" ".join(v["legende_photo"])).replace(" × ", "\u00a0×\u00a0").replace(" cm", "\u00a0cm")}</figcaption>
 </figure></div>
 <div class="fiche-texte">
  <div class="etiquette">La carte</div>
  <h1 class="titre">{_re.sub(r"(\w+-\w+)", r'<span class="insecable">\1</span>', E(v['nom']))}</h1>
  <p class="phrase">{E(v['phrase'])}</p>
  {textes}
  <div class="number-tarifs">{tarifs}</div>
  <p class="petit">{"<br>".join(E(x) for x in v["tarifs_note"])}</p>
  <a class="bouton plein" href="{lien('ma-demande/', prof)}?demande={v['envie']}#perso" data-evenement="{E(envie['evenement'].replace('|Accueil|', '|Fiche|'))}">Faire ma demande</a>
  <p class="petit apres-bouton">Vous indiquez vos chiffres et le nombre de personnes : Madame Cho vous répond sous 24 heures par une proposition écrite, sans engagement.</p>
  <dl class="details">{dl}</dl>
  <div class="partage"><button type="button" class="lien-bouton" data-partager>Partager ce gâteau</button></div>
 </div>
</article>
<section class="bloc autres-bloc" aria-labelledby="t-autres"><h2 class="etiquette centre" id="t-autres">Les autres gâteaux</h2><div class="{autres_classe}">{autres_html}</div></section>'''
    url = SITE + "carte/" + v["id"] + "/"
    ld = {"@context": "https://schema.org", "@graph": [produit_ld(v), fil_ld(("La carte", "carte/"), (v["nom"], "carte/" + v["id"] + "/"))]}
    titre_seo, desc = SEO_PRODUITS[v["id"]]
    result = page(f"carte/{v['id']}/index.html", f"{titre_seo} · Madame Cho", desc, corps, prof, jsonld=ld, classe="page-fiche",
                  image="partage-" + v["id"] + ".jpg", image_alt=v["alt"], titre_partage=f"{v['nom']} · Madame Cho")
    result = result.replace('</head>', f'<link rel="stylesheet" href="{R(prof)}assets/number-cake.css?v=2026-11-12">\n</head>')
    return result.replace('</body>', f'<script src="{R(prof)}assets/number-cake.js?v=2026-11-12"></script>\n</body>')

def verifier_vitrines(html_accueil):
    """L'accueil (bloc écrit à la main par Youngmi) et la fiche vitrine doivent dire la même chose : textes, prix, légende.
    Sinon la génération s'arrête : mieux vaut ne rien publier que deux prix différents pour le même gâteau (R-39)."""
    for v in VITRINES_EN_LIGNE:
        attendus = ([E(v["phrase"])] + [E(x) for x in v["textes"]] + ["<br>".join(E(x) for x in v["tarifs_note"]), "<br>".join(E(x) for x in v["legende_photo"])]
                    + [f"<span>{E(l)}</span><strong>{euros(prix)} <small>({E(pour)})</small></strong>" for l, prix, pour in v["tarifs"]])
        absents = [x for x in attendus if x not in html_accueil]
        if absents:
            sys.exit(f"ARRÊT : la fiche « {v['nom']} » (donnees.py) et son bloc de l'accueil (gen.py) ne disent plus la même chose.\n"
                     "Absent de l'accueil : " + " | ".join(absents) + "\nCorriger l'un des deux, puis générer de nouveau. Rien n'a été écrit.")

# ---------- Ma demande ----------
def demande():
    prof = 1
    plages = '<option value="" selected disabled>Choisissez une date d\'abord</option>' + "".join(f'<option value="{c}">{E(l)}</option>' for c, l in PLAGES)
    # « Comment avez-vous connu Madame Cho ? » (14/11/2026) : facultatif, une réponse à toucher (on peut la retirer en la touchant de nouveau)
    connu = "".join(f'<label class="puce"><input type="radio" name="connu" value="{c}"><span>{E(l)}</span></label>' for c, l in CONNU)
    corps = f'''<section class="bloc premier demande" aria-labelledby="t-dem">
<div class="etroit">
 <h1 class="titre" id="t-dem">Ma demande</h1>
 <p class="chapo">Sans engagement : Madame Cho vérifie ses disponibilités et vous répond sous 24 heures par une proposition écrite. Votre commande n'est réservée qu'après votre accord et sa confirmation.</p>

 <form id="formulaire" class="formulaire" method="post" action="envoyer.php" novalidate>
  <h2 class="sous-titre">Vos gâteaux</h2>
  <div class="panier" data-panier aria-live="polite"><p class="vide">Votre demande est vide pour l'instant. <a href="{lien('', prof)}#carte">Voir la carte</a></p></div>

  <h2 class="sous-titre" id="perso">Un gâteau personnalisé ?</h2>
  <p class="aide" data-perso-aide>Pour un anniversaire ou une envie particulière : nombre de personnes (4 à 12), saveurs, couleurs, ingrédients, décoration.</p>
  <label class="champ"><span>Votre envie <i>(facultatif)</i></span>
   <textarea name="perso" rows="4" maxlength="1200" data-perso aria-describedby="aide-sante"></textarea></label>
  <p class="aide" id="aide-sante">N'écrivez pas d'information médicale ici. Les allergènes sont indiqués sur la page de chaque gâteau ; pour une allergie ou un besoin particulier, appelez Madame Cho au <a href="tel:{TEL_LIEN}">{TEL}</a>.</p>

  <h2 class="sous-titre">Le retrait</h2>
  <p class="aide" data-retrait-aide>Au {E(ADRESSE)}, du lundi au samedi (ouverture exceptionnelle les 13 et 20 décembre 2026, de 9 h à 19 h). Choisissez la plage qui vous arrange : Madame Cho vous la confirme dans sa réponse, puis vous venez quand vous voulez pendant cette plage.</p>
  <div class="deux-champs">
   <label class="champ"><span>Date souhaitée</span><input type="date" name="date" required data-date aria-describedby="aide-date indispo-date"></label>
   <label class="champ"><span>Plage horaire</span><select name="plage" required data-plage aria-describedby="indispo-date">{plages}</select></label>
  </div>
  <p class="aide" id="aide-date" data-date-aide></p>
  <p class="indispo" id="indispo-date" data-date-indispo role="status"></p>

  <h2 class="sous-titre" id="coordonnees">Vos coordonnées</h2>
  <div class="deux-champs">
   <label class="champ"><span>Prénom</span><input type="text" name="prenom" autocomplete="given-name" autocapitalize="words" required maxlength="60"></label>
   <label class="champ"><span>Nom</span><input type="text" name="nom" autocomplete="family-name" autocapitalize="words" required maxlength="80"></label>
  </div>
  <label class="champ"><span>Email</span><input type="email" name="email" autocomplete="email" required maxlength="120"></label>
  <label class="champ"><span>Téléphone <i>(facultatif)</i></span><input type="tel" name="telephone" autocomplete="tel" maxlength="30"></label>
  <label class="case" data-pro-case {'hidden' if not DEMANDE_PRO else ''}><input type="checkbox" name="pro" value="1" data-pro> Je fais cette demande pour une entreprise ou un restaurant</label>
  <label class="champ" data-societe hidden><span>Nom de l'entreprise</span><input type="text" name="societe" autocomplete="organization" maxlength="100"></label>
  <label class="champ" data-message-pro hidden><span>Votre besoin <i>(nombre de personnes, date, budget)</i></span><textarea name="besoin" rows="3" maxlength="1200"></textarea></label>
  <fieldset class="connu"><legend>Comment avez-vous connu Madame Cho ? <i>(facultatif)</i></legend>
   <div class="puces">{connu}</div></fieldset>
  <div class="piege" aria-hidden="true"><label>Ne pas remplir <input type="text" name="site_web" tabindex="-1" autocomplete="off"></label></div>
  <input type="hidden" name="via" value="">
  <input type="hidden" name="depuis" value="">

  <p class="notice">Vos coordonnées servent seulement à répondre à votre demande ; elles ne sont ni vendues ni utilisées pour de la publicité. <a href="{lien('confidentialite/', prof)}">Confidentialité</a> · <a href="{lien('conditions-de-commande/', prof)}">Conditions de commande</a></p>
  <p class="erreurs" id="erreurs" data-erreurs role="alert" tabindex="-1" hidden></p>
  <p class="aide" data-sans-stockage hidden>Votre navigateur ne garde pas la demande d'une page à l'autre. Si vous voulez d'autres gâteaux, ajoutez-les depuis leur page juste avant d'envoyer, ou écrivez-les dans « Votre envie ».</p>
  <!-- « Réserver et payer » (spécifications 006 et 012, avenant du 09/12/2026) : montré seulement quand Madame Cho l'a allumé, pour un
       panier de gâteaux de la carte (fiches « payer »), sans personnalisation, d'un particulier, un jour ouvert et une plage libre. Sans
       bûche, le client choisit : payer maintenant, ou envoyer sa demande sans engagement ; avec une bûche, la commande se réserve
       seulement en payant (le bouton de la demande est caché). Le serveur revérifie tout -->
  <div class="payer" data-payer hidden>
   <h2 class="sous-titre">Réserver et payer maintenant</h2>
   <p class="aide">En payant maintenant, votre commande est confirmée tout de suite, et la plage de retrait vous est réservée. Vérifiez votre commande :</p>
   <pre class="recap" data-payer-recap></pre>
   <label class="case"><input type="checkbox" name="conditions" value="1" data-conditions> <span>J'ai lu et j'accepte les <a href="{lien('conditions-de-commande/', prof)}" target="_blank" rel="noopener">conditions de commande</a>, et je m'engage à payer cette commande.</span></label>
   <button class="bouton plein envoyer" type="button" data-commander-payer>Réserver et payer</button>
   <p class="aide">Paiement sécurisé par Stripe, par carte bancaire, Apple Pay ou Google Pay : la page de paiement s'ouvre à la place de celle-ci, puis vous revenez ici. Si vous annulez votre commande, vous êtes remboursé en entier.</p>
  </div>
  <p class="aide" data-payer-non hidden></p>
  <p class="aide ou-demande" data-ou-demande hidden>Ou, sans payer maintenant : envoyez votre demande, Madame Cho vous répond sous 24 heures et vous payez au retrait.</p>
  <button class="bouton plein envoyer" type="submit" data-envoyer>Envoyer ma demande, sans engagement</button>
  <p class="aide centre">Un souci ? Appelez Madame Cho au <a href="tel:{TEL_LIEN}">{TEL}</a> ou écrivez à {EMAIL_HTML}.</p>
 </form>

 <div class="suivi-paiement" data-suivi hidden tabindex="-1">
  <div class="etiquette">Paiement en cours</div>
  <h2 class="titre" data-suivi-titre>Votre paiement</h2>
  <p data-suivi-texte role="status">Nous vérifions votre paiement auprès de Stripe : cette page le dira toute seule dans quelques secondes. Ne payez pas une deuxième fois.</p>
  <p><a class="bouton plein" data-suivi-lien href="#" hidden>Reprendre le paiement</a></p>
  <p class="aide" data-suivi-delai></p>
  <p class="ref">Référence : <b data-suivi-ref></b></p>
 </div>

 <div class="recu" data-recu hidden tabindex="-1">
  <div class="recu-merci" role="status">
   <svg class="recu-coche" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="11"/><path d="M7 12.5l3.2 3.2L17 9"/></svg>
   <div>
    <div class="etiquette" data-recu-etiquette>Demande bien reçue</div>
    <h2 class="titre">Merci<span data-merci-prenom></span><span data-recu-titre>, votre demande est bien arrivée chez Madame Cho</span></h2>
    <p data-recu-texte>Elle la regarde avec soin et vous recontacte très vite, au plus tard sous 24 heures, avec une proposition écrite : le prix, le jour et la plage horaire du retrait.</p>
   </div>
  </div>
  <p class="avert" data-recu-message hidden></p>
  <p data-recu-suite>Rien n'est encore réservé ni à payer : si la proposition vous convient, répondez-y, et Madame Cho vous confirme la commande par écrit. Votre retrait est réservé à ce moment-là.</p>
  <p><span data-recu-courrier>Sa réponse viendra</span> de <b>{EMAIL}</b> : <a href="{lien('madame-cho.vcf', prof)}">ajoutez Madame Cho à vos contacts</a>, et regardez dans vos courriers indésirables <span data-recu-delai>si vous ne la voyez pas sous 24 heures</span>.</p>
  <p class="ref">Référence : <b data-ref></b></p>
  <pre class="recap" data-recap></pre>
  <p class="aide">Gardez ce récapitulatif. <button type="button" class="lien-bouton" data-copier>Copier le récapitulatif</button></p>
  <a class="bouton" href="{lien('', prof)}">Retour à l'accueil</a>
 </div>
</div>
</section>'''
    return page("ma-demande/index.html", "Ma demande · Madame Cho", "Envoyer une demande sans engagement à Madame Cho : gâteaux, date de retrait à Meudon, coordonnées.",
                corps, prof, classe="page-demande", indexer=False,
                jsonld=dict({"@context": "https://schema.org"}, **fil_ld(("Ma demande", "ma-demande/"))))

# ---------- Pages légales ----------
def legale(slug, titre, desc, sections, maj="3 novembre 2026"):
    prof = 1
    s = ""
    for h, ps in sections:
        s += f'<h2 class="sous-titre">{E(h)}</h2>' + "".join(p if p.startswith("<") else f"<p>{p}</p>" for p in ps)
    corps = f'''<section class="bloc premier" aria-labelledby="t-leg"><div class="etroit texte-long">
 <h1 class="titre" id="t-leg">{E(titre)}</h1>{s}
 <p class="petit">Mise à jour : {maj}.</p></div></section>'''
    return page(f"{slug}/index.html", f"{titre} · Madame Cho", desc, corps, prof,
                jsonld=dict({"@context": "https://schema.org"}, **fil_ld((titre, slug + "/"))))

# ---------- Questions fréquentes (08/11/2026) : réponses courtes que les moteurs et les assistants IA peuvent citer ----------
def faq():
    """Les questions fréquentes, avec celle de l'offre Duo de bûches tant qu'elle est allumée (audit n° 17, C17-04), après « Comment payer ? »."""
    if not DUO["actif"]: return FAQ
    duo = ("Comment fonctionne l’offre Duo de bûches ?",
           f"Jusqu’au {duo_jusqua()[1]} inclus, deux bûches commandées ensemble coûtent moins cher que les mêmes bûches achetées à l’unité : {duo_phrases()}. "
           "Les parfums sont au choix. L’offre vaut par paire : avec trois bûches, deux sont en duo et la troisième reste à son prix à l’unité. "
           "La remise s’applique toute seule dans votre demande sur le site, et pour une commande par téléphone.")
    i = next((n + 1 for n, (q, _) in enumerate(FAQ) if q == "Comment payer ?"), len(FAQ))
    return FAQ[:i] + [duo] + FAQ[i:]

def questions():
    prof = 1
    FAQ = faq()
    items = "".join(f'<h2 class="sous-titre">{E(q)}</h2><p>{E(r)}</p>' for q, r in FAQ)
    corps = f'''<section class="bloc premier" aria-labelledby="t-faq"><div class="etroit texte-long">
 <h1 class="titre" id="t-faq">Questions fréquentes</h1>{items}
 <p>Une autre question ? <a href="tel:{TEL_LIEN}">{TEL}</a> · {EMAIL_HTML}, ou <a href="{lien('ma-demande/', prof)}">votre demande en ligne</a>.</p></div></section>'''
    ld = {"@context": "https://schema.org", "@graph": [
        {"@type": "FAQPage", "mainEntity": [
            {"@type": "Question", "name": q, "acceptedAnswer": {"@type": "Answer", "text": r}} for q, r in FAQ]},
        fil_ld(("Questions fréquentes", "questions/"))]}
    return page("questions/index.html", "Questions fréquentes · Madame Cho, pâtisserie à Meudon",
                "Commander, délais, retrait à Meudon, tailles, plaque en chocolat, paiement : les réponses de Madame Cho.", corps, prof, jsonld=ld)

# ---------- Retrait à Meudon (référencement local, 07/11/2026) ----------
# Une seule page pour les villes voisines, jamais une page par ville au texte recopié (Google y voit du spam)
def retrait():
    prof = 1
    voisines = VILLES[1:]
    liste = ", ".join(voisines[:-1]) + " et " + voisines[-1]
    itineraire = "https://www.google.com/maps/dir/?api=1&destination=" + "4+avenue+du+Ch%C3%A2teau+92190+Meudon"
    corps = f'''<section class="bloc premier" aria-labelledby="t-ret"><div class="etroit texte-long">
 <h1 class="titre" id="t-ret">Retrait de vos gâteaux à Meudon</h1>
 <p>Madame Cho ne livre pas : chaque commande se retire au <b>{E(ADRESSE)}</b>, du lundi au samedi de 9 h à 19 h, sur la plage horaire choisie. Pas de retrait le dimanche, sauf cas particulier convenu par téléphone. Le 24 décembre : retrait de 9 h à midi.</p>
 <h2 class="sous-titre">Pour les villes voisines</h2>
 <p>Meudon est à quelques minutes de {E(liste)}. Pour un gâteau d'anniversaire, un entremets ou des choux, vous choisissez le jour et la plage horaire du retrait dans votre demande, et Madame Cho vous la confirme.</p>
 <p><a href="{E(itineraire)}" rel="noopener" target="_blank">Préparer l'itinéraire jusqu'au 4 avenue du Château</a></p>
 <h2 class="sous-titre">Comment commander</h2>
 <p>Choisissez vos gâteaux sur <a href="{lien('carte/', prof)}">la carte</a> et envoyez votre demande, sans engagement. Madame Cho vous répond sous 24 heures avec une proposition écrite : le prix, le jour et la plage horaire du retrait. Pour une question : <a href="tel:{TEL_LIEN}">{TEL}</a> ou {EMAIL_HTML}.</p>
 <p class="centre"><a class="bouton plein" href="{lien('ma-demande/', prof)}">Faire ma demande</a></p></div></section>'''
    ld = dict({"@context": "https://schema.org"}, **fil_ld(("Retrait à Meudon", "retrait/")))
    return page("retrait/index.html", SEO_RETRAIT[0], SEO_RETRAIT[1], corps, prof, jsonld=ld)

# Médiateur : CM2C choisi par Olivier ; texte à remplacer par ses coordonnées et le numéro d'adhérent dès la confirmation de l'adhésion
MEDIATION = ("En cas de litige non résolu avec Madame Cho, le client consommateur peut recourir gratuitement à un médiateur de la consommation. "
             "L'adhésion de Madame Cho au CM2C est en cours : ses coordonnées seront indiquées ici dès qu'elle sera confirmée.")
# Encadré imposé par l'article D211-2 du code de la consommation (version en vigueur depuis le 01/10/2022), audit C01.
# Texte comparé phrase par phrase le 03/11/2026 ; à revérifier sur Légifrance avant la mise en ligne à la racine.
GARANTIES = '<div class="encadre" role="note" aria-label="Garanties légales"><p>Le consommateur dispose d&#x27;un délai de deux ans à compter de la délivrance du bien pour obtenir la mise en œuvre de la garantie légale de conformité en cas d&#x27;apparition d&#x27;un défaut de conformité. Durant ce délai, le consommateur n&#x27;est tenu d&#x27;établir que l&#x27;existence du défaut de conformité et non la date d&#x27;apparition de celui-ci.</p><p>Lorsque le contrat de vente du bien prévoit la fourniture d&#x27;un contenu numérique ou d&#x27;un service numérique de manière continue pendant une durée supérieure à deux ans, la garantie légale est applicable à ce contenu numérique ou ce service numérique tout au long de la période de fourniture prévue. Durant ce délai, le consommateur n&#x27;est tenu d&#x27;établir que l&#x27;existence du défaut de conformité affectant le contenu numérique ou le service numérique et non la date d&#x27;apparition de celui-ci.</p><p>La garantie légale de conformité emporte obligation pour le professionnel, le cas échéant, de fournir toutes les mises à jour nécessaires au maintien de la conformité du bien.</p><p>La garantie légale de conformité donne au consommateur droit à la réparation ou au remplacement du bien dans un délai de trente jours suivant sa demande, sans frais et sans inconvénient majeur pour lui.</p><p>Si le bien est réparé dans le cadre de la garantie légale de conformité, le consommateur bénéficie d&#x27;une extension de six mois de la garantie initiale.</p><p>Si le consommateur demande la réparation du bien, mais que le vendeur impose le remplacement, la garantie légale de conformité est renouvelée pour une période de deux ans à compter de la date de remplacement du bien.</p><p>Le consommateur peut obtenir une réduction du prix d&#x27;achat en conservant le bien ou mettre fin au contrat en se faisant rembourser intégralement contre restitution du bien, si :<br>1° Le professionnel refuse de réparer ou de remplacer le bien ;<br>2° La réparation ou le remplacement du bien intervient après un délai de trente jours ;<br>3° La réparation ou le remplacement du bien occasionne un inconvénient majeur pour le consommateur, notamment lorsque le consommateur supporte définitivement les frais de reprise ou d&#x27;enlèvement du bien non conforme, ou s&#x27;il supporte les frais d&#x27;installation du bien réparé ou de remplacement ;<br>4° La non-conformité du bien persiste en dépit de la tentative de mise en conformité du vendeur restée infructueuse.</p><p>Le consommateur a également droit à une réduction du prix du bien ou à la résolution du contrat lorsque le défaut de conformité est si grave qu&#x27;il justifie que la réduction du prix ou la résolution du contrat soit immédiate. Le consommateur n&#x27;est alors pas tenu de demander la réparation ou le remplacement du bien au préalable.</p><p>Le consommateur n&#x27;a pas droit à la résolution de la vente si le défaut de conformité est mineur.</p><p>Toute période d&#x27;immobilisation du bien en vue de sa réparation ou de son remplacement suspend la garantie qui restait à courir jusqu&#x27;à la délivrance du bien remis en état.</p><p>Les droits mentionnés ci-dessus résultent de l&#x27;application des articles L. 217-1 à L. 217-32 du code de la consommation.</p><p>Le vendeur qui fait obstacle de mauvaise foi à la mise en œuvre de la garantie légale de conformité encourt une amende civile d&#x27;un montant maximal de 300 000 euros, qui peut être porté jusqu&#x27;à 10 % du chiffre d&#x27;affaires moyen annuel (article L. 241-5 du code de la consommation).</p><p>Le consommateur bénéficie également de la garantie légale des vices cachés en application des articles 1641 à 1649 du code civil, pendant une durée de deux ans à compter de la découverte du défaut. Cette garantie donne droit à une réduction de prix si le bien est conservé ou à un remboursement intégral contre restitution du bien.</p></div>'

MENTIONS = [
 ("Éditeur du site", ["MADAME CHO, société par actions simplifiée unipersonnelle au capital de 1 000 €, immatriculée au RCS de Nanterre sous le numéro 941 761 918. TVA intracommunautaire : FR37941761918.",
   f"Siège : {E(ADRESSE)}. Téléphone : <a href=\"tel:{TEL_LIEN}\">{TEL}</a>. Email : {EMAIL_HTML}.",
   "Directrice de la publication : Youngmi Cho, présidente."]),
 ("Hébergeur", ["OVH SAS, 2 rue Kellermann, 59100 Roubaix, France. Téléphone : 1007."]),
 ("Médiation de la consommation", [MEDIATION]),
 ("Photos et textes", ["Les photos et les textes du site appartiennent à Madame Cho ; ils ne peuvent pas être repris sans son accord.",
   "Le logo Madame Cho utilise la police Jost, sous licence SIL Open Font License."]),
 ("Cookies", [("Ce site ne dépose aucun cookie. Il compte ses visites de façon anonyme, sans cookie, avec Matomo installé chez son hébergeur ; vous pouvez refuser cette mesure sur la page <a href=\"../confidentialite/#mesure\">Confidentialité</a>." if MESURE else "Ce site ne dépose aucun cookie et ne mesure pas l'audience.") + " Votre demande en cours (gâteaux, tailles et quantités) est gardée dans votre navigateur, pour ne pas la perdre : après 7 jours, le site ne la reprend plus et l'efface à votre visite suivante. Vous pouvez la vider à tout moment en retirant les gâteaux."]),
]
CONFID = [
 ("Qui traite vos données", [f"MADAME CHO, {E(ADRESSE)}, {EMAIL_HTML}."]),
 ("Pourquoi", ["Seulement pour répondre à votre demande, vous faire une proposition, préparer et retirer votre commande. Base légale : les mesures prises à votre demande avant un contrat, puis le contrat lui-même. Aucune publicité, aucune revente."]),
 ("Quelles données", ["Votre nom, votre email, votre téléphone si vous le donnez, le jour et la plage horaire de retrait souhaités (puis l'heure convenue avec Madame Cho, s'il y en a une) et le contenu de votre demande, votre réponse à la question « Comment avez-vous connu Madame Cho ? » si vous y répondez, puis le suivi de votre commande (étapes, montant, paiement, notes de préparation) et les échanges à son sujet : emails, et résumé des appels ou messages notés par Madame Cho. N'écrivez pas d'information médicale dans le formulaire : les allergènes sont indiqués sur la page de chaque gâteau, et pour une allergie ou un besoin particulier, Madame Cho en parle avec vous au téléphone."]),
 ("Qui les reçoit", ["Madame Cho. Prestataires techniques : OVH (hébergement du site, envoi du formulaire et outil de suivi des commandes, en France) et Google (messagerie).",
   "Votre demande est enregistrée dans l'outil de suivi des commandes de Madame Cho, hébergé avec le site chez OVH en France et réservé à Madame Cho.",
   "Si vous payez en ligne, le paiement est traité par Stripe (Stripe Payments Europe, Ltd., Irlande), le prestataire de paiement de Madame Cho, qui reçoit les données de votre carte : Madame Cho ne les voit jamais. L'outil de suivi des commandes crée chez Stripe la page de paiement de votre commande : si vous réservez sur le site, avec sa référence, les gâteaux, le montant et votre adresse email (pour la page de paiement) ; par le bouton « Payer en ligne » d'un email de confirmation, avec sa référence et le montant seulement, et la page de Stripe vous demande votre email. Il reçoit de Stripe la confirmation du paiement : date, montant et moyen de paiement, gardés avec votre commande (l'adresse email du payeur n'est pas gardée). Le lien de ce bouton mène à une page personnelle de votre commande (sa référence, ses gâteaux, le retrait et le montant) : ne le transférez pas. Il ne marche plus 7 jours après le jour du retrait, et Madame Cho peut le désactiver et vous en envoyer un nouveau. Stripe traite aussi certaines données pour son propre compte, comme responsable de traitement, notamment pour prévenir la fraude et respecter ses obligations légales, selon sa propre politique de confidentialité (stripe.com/fr/privacy).",
   "Quand vous payez par carte ou par virement, l'outil retrouve votre paiement dans les comptes bancaires de Madame Cho (Qonto, et son compte au Crédit Mutuel relié à Qonto) : il y lit les paiements reçus (date, montant, libellé du virement avec le nom de celui qui paie) pour les rapprocher de votre commande, en lecture seule. Ce libellé n'est transmis à aucun assistant d'intelligence artificielle.",
   "Les emails de Madame Cho au sujet de votre commande partent de cet outil, depuis contact@madamecho.com, quand elle les envoie. Deux exceptions : dès que votre commande arrive, par ce site ou par téléphone, un email automatique vous confirme que Madame Cho l'a bien reçue ; et si vous payez en ligne, l'email de confirmation, qui vaut reçu, part tout seul dès que le paiement est reçu. Vos réponses à ces emails (celles dont l'objet porte la référence de la commande, MC-…) sont recopiées automatiquement de sa messagerie Google vers l'outil, pour être rangées avec votre commande : expéditeur, date, objet, texte et nom des pièces jointes, sans leur contenu. L'original reste dans la messagerie. Un email qui ne correspond à aucune commande est retiré de l'outil après 30 jours.",
   "Pour classer les emails, suivre les commandes et préparer les réponses, Madame Cho se fait aider par des assistants d'intelligence artificielle : Claude (Anthropic) et ChatGPT (OpenAI). L'outil de suivi des commandes a son propre assistant (Claude), qui lit les demandes, les commandes et les échanges pour répondre aux questions de Madame Cho, lui préparer des mises à jour et corriger le français de ses messages ; quand elle lui parle à voix haute, sa voix est transcrite par le service vocal de son navigateur (Google ou Apple). Ce que ces assistants relèvent pour elle dans ses emails (une réponse à faire, une facture à vérifier, parfois avec le nom du client concerné) passe par un tableau Google et s'affiche dans l'outil de suivi des commandes, sous « Assistant personnel ». Ces assistants ne décident de rien et n'envoient aucun email : Madame Cho relit, confirme et envoie elle-même. Aucun autre destinataire.",
   "Google, Apple, Anthropic, OpenAI et Stripe peuvent traiter des données hors de l'Union européenne, notamment aux États-Unis, avec les garanties prévues par leurs conditions (cadre de protection des données UE–États-Unis ou clauses contractuelles types de la Commission européenne)."]),
 ("Photo de profil", [f"Si vous écrivez à Madame Cho depuis un compte Google qui montre une photo de profil publique, ou si votre fiche contact dans sa messagerie porte une photo, cette photo, telle que la messagerie Google de Madame Cho l'affiche déjà, est recopiée en petit format dans son outil de suivi des commandes, pour vous reconnaître d'un coup d'œil. Elle n'y est visible que de Madame Cho, n'est transmise à aucun assistant d'intelligence artificielle, est revue chaque mois et effacée avec vos informations de client. Base légale : l'intérêt légitime de Madame Cho à reconnaître ses clients. Vous pouvez vous y opposer à tout moment en écrivant à {EMAIL_HTML} : elle est alors effacée et n'est plus recopiée."]),
 ("Répertoire du téléphone", [f"Si vous avez donné un numéro de téléphone, votre nom et ce numéro, et rien d'autre (ni email, ni adresse, ni commande), sont recopiés dans les contacts de la messagerie Google de Madame Cho et donc dans le répertoire de son téléphone, pour qu'elle sache que c'est vous quand vous appelez. Ils sont corrigés quand vous changez de numéro et retirés quand vos informations de client sont effacées. Base légale : l'intérêt légitime de Madame Cho à reconnaître ses clients. Vous pouvez vous y opposer à tout moment en écrivant à {EMAIL_HTML} : ils sont alors retirés et ne sont plus recopiés."]),
 ("Sécurité du formulaire", ["Pour bloquer les envois abusifs, le site garde une empreinte pseudonymisée de votre adresse IP (calculée avec une clé secrète ; l'adresse elle-même n'est jamais enregistrée) et l'heure de vos envois. Elles sont effacées automatiquement 48 heures au plus après votre dernier envoi. Pour qu'une même adresse ne reçoive pas plusieurs emails de confirmation dans la journée, le site garde aussi une empreinte pseudonymisée de votre email, effacée après 24 heures. Base légale : l'intérêt légitime de Madame Cho à protéger son formulaire. L'hébergeur OVH tient aussi des journaux techniques de connexion, comme la loi l'y oblige."]),
 ("Combien de temps", ["Une demande sans suite est supprimée au plus tard 12 mois après le dernier échange. Les échanges d'une commande suivent la même durée que la commande. Les informations d'un client sont effacées 3 ans après sa dernière commande ou son dernier échange avec Madame Cho. Les factures sont conservées 10 ans, comme la loi l'exige. Les échanges avec l'assistant de l'outil de suivi des commandes sont effacés après 6 mois. Les points relevés par l'assistant personnel sont effacés après 12 mois, dans l'outil comme dans le tableau Google ; quand les informations d'un client sont effacées, son nom et ses coordonnées sont retirés de ces points, aussitôt dans l'outil et dans les minutes qui suivent dans le tableau Google. Une commande ou une fiche supprimée par erreur reste 30 jours dans la corbeille de l'outil, puis elle est effacée."]),
 ("Vos droits", [f"Vous pouvez demander l'accès à vos données, leur correction, leur effacement, leur portabilité, la limitation de leur usage ou vous y opposer, en écrivant à {EMAIL_HTML}. Si vous estimez que vos droits ne sont pas respectés, vous pouvez saisir la CNIL (cnil.fr)."]),
 ("Navigateur", [("Le site ne dépose aucun cookie." if MESURE else "Le site ne dépose aucun cookie et ne mesure pas l'audience.") + " Votre demande en cours (gâteaux, tailles et quantités, sans nom ni coordonnées) est gardée dans votre navigateur : après 7 jours, le site ne la reprend plus et l'efface à votre visite suivante. Si vous réservez en payant en ligne, l'onglet garde aussi, le temps du paiement, la référence de la commande, son récapitulatif (sans nom ni coordonnées), l'adresse de la page de paiement de Stripe et un code de suivi : ils s'effacent à la fin du paiement, ou quand vous fermez l'onglet. Quand vous choisissez la date du retrait, la page demande au site quelles plages horaires sont encore libres ce jour-là : seule la date est envoyée, et rien n'est enregistré. Si vous arrivez par le QR code d'un emballage ou par le lien de la page Instagram de Madame Cho, les pages que vous ouvrez ensuite gardent cette indication dans leur adresse, et votre demande la signale à Madame Cho. Si vous commencez votre demande par un bouton du site (anniversaire, Number cake, événement), elle signale aussi ce bouton ; rien d'autre n'est noté."]),
] + ([("Mesure d'audience", [
   "Pour savoir quelles pages sont lues et améliorer le site, Madame Cho compte les visites avec Matomo, un outil installé sur son propre hébergement chez OVH, en France. "
   "Aucun cookie n'est déposé, l'adresse IP est tronquée avant d'être enregistrée, les données ne sont ni croisées avec d'autres ni transmises à quiconque, et elles servent seulement à produire des statistiques anonymes. "
   "Elles sont conservées 13 mois au plus. Cette mesure est exemptée de consentement, selon les recommandations de la CNIL ; si votre navigateur demande de ne pas être suivi, le site n'est pas mesuré.",
   '<p class="choix-mesure" id="mesure"><label><input type="checkbox" id="mesure-choix" checked> Compter mes visites de façon anonyme</label> <span id="mesure-etat" class="petit" aria-live="polite"></span></p>'])] if MESURE else [])
CONDITIONS = [
 ("Madame Cho", [f"MADAME CHO, SASU au capital de 1 000 €, RCS Nanterre 941 761 918, {E(ADRESSE)}. Téléphone : <a href=\"tel:{TEL_LIEN}\">{TEL}</a>. Email : {EMAIL_HTML}."]),
 ("1. La demande", ["Le formulaire du site envoie une demande sans engagement. Elle ne vaut ni commande ni réservation d'un créneau.",
   "Lorsque le site le propose, les gâteaux de la carte commandés sans personnalisation peuvent aussi se réserver en payant en ligne ; s'ils comprennent une bûche de Noël, la commande se réserve seulement ainsi. Le client vérifie le récapitulatif (gâteaux, prix TTC total, jour et plage horaire du retrait), accepte les présentes conditions et touche « Réserver et payer ». La commande est conclue dès que le paiement est reçu ; un email la confirme et vaut reçu. Si le paiement n'aboutit pas, rien n'est débité et la commande redevient une demande sans engagement."]),
 ("2. La proposition et l'acceptation", ["Madame Cho répond sous 24 heures par une proposition écrite : gâteaux, tailles, personnalisation, prix TTC total, jour et plage horaire du retrait. Le client l'accepte par écrit (réponse à l'email ou message) ; la commande est conclue quand Madame Cho la confirme par écrit."]),
 ("3. Les prix", ["Les prix sont indiqués en euros TTC. Le prix de la carte est celui de la proposition ; une personnalisation au-delà de la plaque en chocolat (comprise) est chiffrée dans la proposition."]
   # Offre Duo de bûches (DUO, donnees.py ; audit n° 17, C17-04) : ses conditions, tant qu'elle est allumée
   + ([f"Offre Duo de bûches de Noël, pour toute commande passée jusqu’au {duo_jusqua()[1]} inclus, sur le site comme par téléphone : deux bûches commandées ensemble coûtent moins cher que les mêmes bûches achetées à l’unité, soit {duo_phrases()}. Les parfums se choisissent librement. L’offre vaut par paire : avec un nombre impair de bûches, une seule reste à son prix à l’unité, la plus petite quand les tailles diffèrent. La remise figure sur le récapitulatif de la commande, avant le paiement."] if DUO["actif"] else [])),
 ("4. Le retrait", [f"Pas de livraison : la commande est retirée au {E(ADRESSE)}, du lundi au samedi de 9 h à 19 h, sur la plage horaire convenue (pas de retrait le dimanche, sauf cas particulier convenu par téléphone). Le 24 décembre : retrait de 9 h à midi. Le client vérifie sa commande au retrait."]),
 ("5. Le paiement", ["Au retrait, par carte bancaire, virement ou espèces. Aucun acompte n'est demandé.",
   "Pour une commande réservée en payant en ligne (article 1), le client paie le prix total au moment de réserver, par carte bancaire, Apple Pay ou Google Pay. Le paiement est sécurisé par Stripe, le prestataire de paiement de Madame Cho ; Madame Cho ne voit jamais les données de la carte. Un email confirme le paiement et vaut reçu ; une facture est envoyée sur simple demande.",
   "Pour une commande confirmée par Madame Cho (article 2), l'email de confirmation peut porter un bouton « Payer en ligne » : le client peut alors payer le prix total en ligne avant le retrait, de la même façon, ou payer au retrait.",
   "Les bûches de Noël se paient toujours d'avance : en ligne comme ci-dessus ou, à défaut, par virement avant le retrait, par exemple pour une commande passée par téléphone."]),
 # Délai d'annulation fixé par Youngmi le 04/11/2026 (réponse au mail du 03/11) : 24 heures avant le retrait ; depuis les plages
 # (audit n° 10, décision d'Olivier du 28/11/2026) : avant le début de la plage, ou avant l'heure convenue
 ("6. Annulation", ["Le client peut annuler sans frais, par écrit, une commande confirmée jusqu'à 24 heures avant le début de la plage de retrait, ou avant l'heure convenue s'il y en a une. Pour un empêchement après ce délai, le client prévient Madame Cho au plus tôt, par téléphone ou par écrit.",
   "Une commande payée en ligne puis annulée, à quelque moment que ce soit, est remboursée en entier, sur le moyen de paiement utilisé, dans les meilleurs délais."]),
 ("7. Droit de rétractation", ["Les gâteaux de la carte sont des denrées fraîches, à consommer dans les 3 jours : le droit de rétractation ne s'applique pas à eux, car ils sont susceptibles de se détériorer rapidement (code de la consommation, article L221-28, 4°). Il ne s'applique pas non plus à un gâteau confectionné selon les choix du client, comme un gâteau personnalisé (même article, 3°)."]),
 ("8. Allergènes", ["Les allergènes de chaque gâteau sont indiqués sur sa page et rappelés au retrait. Tous les gâteaux sont préparés dans un atelier qui utilise aussi des fruits à coque et des arachides."]),
 ("9. Réclamations", [f"Une réclamation s'adresse à {EMAIL_HTML} ou au {TEL}, de préférence le jour du retrait."]),
 ("10. Garanties légales", ["Le client consommateur bénéficie des garanties légales rappelées ci-dessous.", GARANTIES]),
 ("11. Médiation", [MEDIATION]),
]

# ---------- Page introuvable (404) ----------
def introuvable():
    prof = -1
    corps = f'''<section class="bloc premier" aria-labelledby="t-404"><div class="etroit">
 <h1 class="titre" id="t-404"><span class="etiquette">Page introuvable</span> Cette page n'existe pas, ou plus.</h1>
 <p>Les gâteaux de Madame Cho sont sur la carte. Pour une question, appelez Madame Cho au <a href="tel:{TEL_LIEN}">{TEL}</a> ou écrivez à {EMAIL_HTML}.</p>
 <p class="liens-404"><a class="bouton plein" href="{lien('carte/', prof)}">Voir la carte</a> <a class="bouton" href="{lien('', prof)}">Retour à l'accueil</a></p>
</div></section>'''
    return page("404.html", "Page introuvable · Madame Cho", "Cette page n'existe pas sur le site de Madame Cho.", corps, prof, indexer=False)

# Madame Cho dans les données structurées (accueil ; les fiches y renvoient par son @id)
def _jours_fermes_ld():
    """Les jours sans retrait (JOURS_FERMES, « MM-JJ ») : la prochaine date de chacun, comptée depuis la date de la version."""
    lignes = []
    for mj in JOURS_FERMES:
        an = int(MAJ[:4]) + (1 if mj < MAJ[5:] else 0)
        lignes.append({"@type": "OpeningHoursSpecification", "validFrom": f"{an}-{mj}", "validThrough": f"{an}-{mj}",
                       "opens": "00:00", "closes": "00:00"})
    return lignes
MAISON_LD = {"@type": "Bakery", "@id": SITE + "#maison", "name": "Madame Cho", "url": SITE,
             "description": INTRO,
             "image": [SITE + "assets/photos/partage.jpg", SITE + "assets/photos/ouverture-1600.webp"],
             "logo": SITE + "assets/icone-512.png",
             "telephone": "+33 6 61 31 17 79", "email": EMAIL,
             "address": {"@type": "PostalAddress", "streetAddress": "4 avenue du Château", "postalCode": "92190",
                         "addressLocality": "Meudon", "addressRegion": "Hauts-de-Seine", "addressCountry": "FR"},
             "areaServed": [{"@type": "City", "name": v} for v in VILLES],
             "openingHoursSpecification": [{"@type": "OpeningHoursSpecification",
                                            "dayOfWeek": ["Monday", "Tuesday", "Wednesday", "Thursday", "Friday", "Saturday"],   # dimanche fermé (27/11/2026)
                                            "opens": "09:00", "closes": "19:00"}],
             "specialOpeningHoursSpecification": _jours_fermes_ld(),
             "hasMap": FICHE_GOOGLE,
             "hasMenu": SITE + "carte/", "servesCuisine": "Pâtisserie", "priceRange": "€€",
             "paymentAccepted": "Carte bancaire, virement, espèces", "currenciesAccepted": "EUR",
             "founder": {"@type": "Person", "name": "Youngmi Cho", "jobTitle": "Pâtissière",
                         "alumniOf": [{"@type": "CollegeOrUniversity", "name": "Université nationale de Séoul"},
                                      {"@type": "EducationalOrganization", "name": "École Ducasse"}]},
             "sameAs": [INSTAGRAM, FICHE_GOOGLE]}

# Réglages du serveur (Apache chez OVH) : page 404, compression, cache, en-têtes de sécurité.
# Chaque bloc est protégé par IfModule : un module absent ne casse pas le site.
def htaccess():
    l = ["# Réglages du serveur pour le site Madame Cho, générés par gen.py (passe SEO du 03/11/2026) : ne pas modifier à la main."]
    if EN_LIGNE:
        l += ["", "# Toujours en HTTPS, sur l'adresse principale madamecho.com (sans www)", "RewriteEngine On",
              "RewriteCond %{SERVER_PORT} 80 [OR]", "RewriteCond %{HTTP_HOST} ^www\\. [NC]",
              "RewriteRule ^ https://madamecho.com%{REQUEST_URI} [L,R=301]", "",
              "# Ne servir ni les fichiers internes du dépôt ni l'historique Git", "RedirectMatch 404 /\\.git",
              '<FilesMatch "^(README\\.md|\\.gitignore)$">', "  Require all denied", "</FilesMatch>", "Options -Indexes", "",
              "# Fichiers et dossiers cachés (limites du formulaire, clés…) jamais servis, où qu'ils soient, sauf .well-known",
              "RewriteRule (^|/)\\.(?!well-known(/|$)) - [R=404,L]", "",
              "# Spécifications du projet (Spec Kit, dossier specs/ du dépôt) : documents de travail, jamais servis par le site",
              "RewriteRule ^specs(/|$) - [R=404,L]", "",
              "# Anciennes pages de travail, retirées à la mise en ligne du 03/11/2026 :",
              "# la version d'essai renvoie vers la même page du site, l'atelier du logo et l'atelier du site n'existent plus (410)",
              "RewriteRule ^atelier-site/site/(.*)$ /$1 [R=301,L]",
              "RewriteRule ^atelier-(site|logo)(/|$) - [G,L]", "",
              "# QR code imprimé sur les emballages (décision d'Olivier du 07/11/2026) : adresse fixe madamecho.com/qr, redirection temporaire (302)",
              "# pour changer un jour la destination sans réimprimer ; Matomo compte chaque scan dans la campagne « qr-code », mot-clé « packaging »",
              "RewriteRule ^qr/?$ /carte/?mtm_campaign=qr-code&mtm_kwd=packaging [R=302,L,NC,NE]", "",
              "# Lien de la page Instagram de Madame Cho (14/11/2026) : adresse courte madamecho.com/insta, même principe que /qr ;",
              "# Matomo compte chaque arrivée dans la campagne « instagram », mot-clé « bio », et la demande envoyée ensuite le dit à la gestion",
              "RewriteRule ^insta/?$ /?mtm_campaign=instagram&mtm_kwd=bio [R=302,L,NC,NE]", "",
              "# Retrait dans l'agenda du client (email de confirmation, demande d'Olivier du 07/11/2026) : adresses courtes madamecho.com/rdv/…,",
              "# servies par la gestion (?p=rdv, jeton secret) sans changer l'adresse affichée",
              "RewriteRule ^rdv/([0-9]+-[0-9a-f]{24})/google/?$ /gestion/index.php?p=rdv&c=$1&vers=google [L]",
              "RewriteRule ^rdv/([0-9]+-[0-9a-f]{24})/?$ /gestion/index.php?p=rdv&c=$1 [L]", "",
              "# Bouton « Payer en ligne » de l'email de confirmation (spécification 012, avenant du 09/12/2026) : adresse courte madamecho.com/payer/…,",
              "# servie par la gestion (?p=payer, jeton secret) : …/aller ouvre une page de paiement de Stripe neuve, …/fait est le retour de Stripe",
              "RewriteRule ^payer/([0-9]+-[0-9a-f]{24})/(aller|fait)/?$ /gestion/index.php?p=payer&c=$1&suite=$2 [L]",
              "RewriteRule ^payer/([0-9]+-[0-9a-f]{24})/?$ /gestion/index.php?p=payer&c=$1 [L]"]
    if ESSAI:
        l += ["", "# Version d'essai : le dossier atelier-site/ refuse les .js (scripts de feuille) ; ici, les scripts du site",
              "# (panier et formulaire) doivent être servis. Le reste des règles d'atelier-site/ s'applique.",
              '<FilesMatch "\\.js$">', "  Require all granted", "</FilesMatch>"]
    l += ["", "# Page introuvable (et anciennes pages retirées)", f"ErrorDocument 404 {BASE}404.html"] + ([f"ErrorDocument 410 {BASE}404.html"] if EN_LIGNE else []) + [
          "", "# Types des fichiers", "AddType image/webp .webp", "AddType font/woff2 .woff2", "AddType application/manifest+json .webmanifest", "AddType text/vcard .vcf",
          "", "# Compression des textes",
          "<IfModule mod_deflate.c>", "  <IfModule mod_filter.c>",
          "    AddOutputFilterByType DEFLATE text/html text/css text/plain text/xml application/xml application/javascript text/javascript application/json image/svg+xml application/manifest+json",
          "  </IfModule>", "</IfModule>",
          "", "# Cache du navigateur : les feuilles de style et scripts portent leur version (?v=…), les pages sont toujours relues",
          "<IfModule mod_expires.c>", "  ExpiresActive On",
          '  ExpiresByType text/html "access plus 0 seconds"',
          '  ExpiresByType text/css "access plus 1 year"',
          '  ExpiresByType application/javascript "access plus 1 year"',
          '  ExpiresByType text/javascript "access plus 1 year"',
          '  ExpiresByType font/woff2 "access plus 1 year"',
          '  ExpiresByType image/webp "access plus 1 month"',
          '  ExpiresByType image/jpeg "access plus 1 month"',
          '  ExpiresByType image/png "access plus 1 month"',
          '  ExpiresByType image/svg+xml "access plus 1 month"',
          '  ExpiresByType image/x-icon "access plus 1 month"',
          '  ExpiresByType application/manifest+json "access plus 1 week"',
          "</IfModule>",
          "", "# En-têtes de sécurité (audit du site, C09) ; la politique de contenu n'autorise que les fichiers du site",
          "<IfModule mod_headers.c>",
          '  Header always set X-Content-Type-Options "nosniff"',
          '  Header always set Referrer-Policy "strict-origin-when-cross-origin"',
          '  Header always set X-Frame-Options "SAMEORIGIN"',
          '  # HTTPS imposé aux navigateurs pendant 30 jours, sans les sous-domaines (audit global du 13/11/2026, E-02 ; à allonger après un mois sans souci)',
          '  Header always set Strict-Transport-Security "max-age=2592000"',
          '  Header always set Permissions-Policy "camera=(), microphone=(), geolocation=(), payment=()"',
          f'  Header always set Content-Security-Policy "{CSP}"',
          "</IfModule>", ""]
    return "\n".join(l)

_M = (" " + MATOMO.rstrip("/")) if MESURE else ""   # Matomo autorisé seulement quand la mesure est active
CSP = (f"default-src 'self'; img-src 'self' data:{_M}; style-src 'self'; script-src 'self'{_M}; font-src 'self'; connect-src 'self'{_M}; "
       "manifest-src 'self'; form-action 'self'; frame-ancestors 'self'; base-uri 'self'; object-src 'none'")

# Images de partage (1200 x 630) de chaque gâteau, recadrées au centre de sa photo carrée
def images_partage():
    try:
        from PIL import Image
    except ImportError:
        print("PIL absent : images de partage non refaites"); return
    for p in CARTE + [{"id": "buche-duo", "photo": "buche-duo"}]:
        cible = os.path.join(OUT, "assets/photos", f"partage-{p['id']}.jpg")
        source = os.path.join(OUT, "assets/photos", f"{p['photo']}-grand.webp")
        if os.path.exists(cible) and os.path.getmtime(cible) >= os.path.getmtime(source):
            continue
        im = Image.open(source).convert("RGB")
        w, h = im.size
        haut = round(w * 630 / 1200)
        y = (h - haut) // 2
        im.crop((0, y, w, y + haut)).resize((1200, 630), Image.LANCZOS).save(cible, "JPEG", quality=82, optimize=True, progressive=True)

# ---------- Catalogue (navigateur et serveur) ----------
_AVERTIS = set()   # fiches « paiement_direct » déjà signalées (catalogue() sert deux fois)
def catalogue():
    prods = {}
    for p in PRODUITS:
        d = {"nom": p["nom"], "url": "carte/" + p["id"] + "/", "photo": p["photo"], "mode": p["mode"], "delai": p["delai"], "plaque": p["plaque"]}
        if p["mode"] == "taille":
            d["tailles"] = {c: {"libelle": f"{l}, {pour}" if pour else l, "prix": prix} for c, l, pour, prix in p["tailles"]}
        else:
            d["parfums"] = {c: {"libelle": l} for c, l, _ in p["parfums"]}
            d.update(unite=p["unite"], minimum=p["minimum"], pas=p["pas"])
        if p.get("saison"): d["saison"] = p["saison"]
        # Offre Duo de bûches (DUO, donnees.py) : les bûches comptent pour l'offre, payables en ligne ou non
        if DUO["actif"] and p in duo_buches(): d["duo"] = True
        # Paiement en ligne (spécification 012, avenant du 09/12/2026, décision d'Olivier : « on fait tout ce qu'on avait dit ») : toute
        # fiche de la carte se paie en ligne si ses allergènes et sa conservation sont remplis (information du consommateur avant l'achat,
        # règlement INCO). Les bûches (paiement_direct) se réservent SEULEMENT en payant, et comptent dans le nombre de bûches par jour.
        if (p.get("allergenes") or "").strip() and (p.get("conservation") or "").strip():
            d["payer"] = True
            if p.get("paiement_direct"): d["buche"] = True
        elif p.get("paiement_direct"):
            if p["id"] not in _AVERTIS:
                _AVERTIS.add(p["id"])
                print(f"Attention : « {p['id']} » porte paiement_direct, mais ses allergènes ou sa conservation sont vides : pas de paiement en ligne pour elle.", file=sys.stderr)
        prods[p["id"]] = d
    return {"version": VERSION, "produits": prods, "plages": dict(PLAGES), "fermes": JOURS_FERMES, "plagesSpeciales": PLAGES_SPECIALES, "fermesSemaine": JOURS_SEMAINE_FERMES, "joursOuverts": JOURS_OUVERTS, "delaiPerso": 2, "delaiPro": DELAI_PRO,
            # demandes déjà commencées (ENVIES) : textes pour la page, « origine » pour l'email et la gestion ; « connu » : réponses acceptées
            "envies": {c: {k: v for k, v in e.items() if k != "evenement"} for c, e in ENVIES.items()},
            "connu": dict(CONNU),
            # Offre Duo de bûches : la remise par bûche d'une paire, en centimes, selon la taille (vide : pas d'offre)
            "duo": dict(DUO["remises"]) if DUO["actif"] else {},
            # … et son dernier jour (AAAA-MM-JJ, heure de Paris) : ensuite, plus de remise pour une nouvelle commande, sans rien régénérer
            "duoFin": duo_jusqua()[0] if DUO["actif"] else ""}

def catalogue_gestion():
    """Carte pour l'espace de gestion : la même, plus les textes publics des fiches (comparaison des allergènes, R-39)."""
    cat = catalogue()
    for p in PRODUITS:
        cat["produits"][p["id"]].update(phrase=p["phrase"], compo=list(p["compo"]), allergenes=p["allergenes"], conservation=p["conservation"],
                                        delai_txt=p["delai_txt"])
    cat["traces"] = TRACES
    return cat

def php_val(v):
    if isinstance(v, bool): return "true" if v else "false"
    if isinstance(v, int): return str(v)
    if isinstance(v, str): return "'" + v.replace("\\", "\\\\").replace("'", "\\'") + "'"
    if isinstance(v, list): return "[" + ", ".join(php_val(x) for x in v) + "]"
    if isinstance(v, dict): return "[" + ", ".join(f"{php_val(k)} => {php_val(x)}" for k, x in v.items()) + "]"
    raise TypeError(v)

# ---------- Écriture ----------
import re as _re
_BLOCS = _re.compile(r"(<script\b.*?</script>|<style\b.*?</style>|<[^>]*>)", _re.S | _re.I)
def typo(html_txt):
    """Espace insécable avant : ; ? ! » et après « dans le texte visible, pour qu'un « : » ne commence jamais une ligne."""
    morceaux = _BLOCS.split(html_txt)
    for i in range(0, len(morceaux), 2):
        t = morceaux[i]
        t = _re.sub(r" ([:;?!»])", "\u00a0\\1", t)
        t = t.replace("« ", "«\u00a0")
        morceaux[i] = t
    return "".join(morceaux)

EMPREINTES = {}   # page écrite -> empreinte de son contenu
def ecrire(chemin, texte):
    if chemin.endswith(".html"):
        texte = typo(texte)
    if chemin.endswith(".html"):
        # Empreinte du contenu, sans les « ?v=… » qui changent à chaque version : sert aux dates du plan du site
        EMPREINTES[chemin] = hashlib.sha256(_re.sub(r'\?v=[^"&\s]*', "", texte.replace("\r", "")).encode("utf-8")).hexdigest()[:16]
    f = os.path.join(OUT, chemin)
    os.makedirs(os.path.dirname(f), exist_ok=True)
    with open(f, "w", encoding="utf-8") as h:
        h.write(texte)

_accueil = accueil()
verifier_vitrines(_accueil)   # avant toute écriture
ecrire("index.html", _accueil)
if APERCU:
    ecrire("accueil/index.html", accueil(1))
ecrire("carte/index.html", carte())
ecrire("carte/buche-duo/index.html", fiche_duo())
for p in PRODUITS:
    ecrire(f"carte/{p['id']}/index.html", fiche(p))
for v in VITRINES_EN_LIGNE:
    ecrire(f"carte/{v['id']}/index.html", fiche_vitrine(v))
ecrire("ma-demande/index.html", demande())
ecrire("retrait/index.html", retrait())
ecrire("questions/index.html", questions())
if not APERCU:
    ecrire("404.html", introuvable())
    ecrire(".htaccess", htaccess())
images_partage()
ecrire("mentions-legales/index.html", legale("mentions-legales", "Mentions légales", "Mentions légales du site de Madame Cho, pâtisserie à Meudon.", MENTIONS))
ecrire("confidentialite/index.html", legale("confidentialite", "Confidentialité", "Comment Madame Cho utilise les données envoyées avec une demande.", CONFID, maj="9 décembre 2026"))
ecrire("conditions-de-commande/index.html", legale("conditions-de-commande", "Conditions de commande", "Conditions de commande de Madame Cho : demande, proposition, retrait, paiement.", CONDITIONS, maj="9 décembre 2026"))
cat = catalogue()
ecrire("assets/catalogue.js", "/* Carte de Madame Cho, générée par gen.py : ne pas modifier à la main. */\nwindow.MC_CATALOGUE=" + json.dumps(cat, ensure_ascii=False) + ";\n")
ecrire("ma-demande/catalogue.php", "<?php\n// Carte de Madame Cho, générée par gen.py : ne pas modifier à la main.\nreturn " + php_val(cat) + ";\n")
for f in ("site.css", "site.js", "anniversaires.css", "anniversaires.js", "number-cake.css", "number-cake.js", "charlotte-galerie.css", "charlotte-galerie.js") + (("mesure.js",) if MESURE else ()):
    shutil.copy(os.path.join(ICI, f), os.path.join(OUT, "assets", f))
for f in ("envoyer.php", "dkim.php", "menage.php", "cle-dkim.php"):
    shutil.copy(os.path.join(ICI, f), os.path.join(OUT, "ma-demande", f))
ecrire("ma-demande/.htaccess", "# Le dossier des limites d'envoi, la carte, la signature, le ménage et la page de préparation DKIM ne sont pas servis\n"
       "# (cle-dkim.php a servi une fois, le 03/11/2026 ; pour la rouvrir, retirer « cle-dkim » de la liste)\nRedirectMatch 404 /ma-demande/\\.limites\n"
       "<FilesMatch \"^(catalogue|dkim|menage|cle-dkim)\\.php$|\\.pem$\">\n  Require all denied\n</FilesMatch>\n")
if not APERCU:
    # Espace de gestion (clients, commandes, produits), spécification du 06/11/2026 : PHP et SQLite chez OVH, réservé à Madame Cho.
    # Les données (base, comptes) vivent sur le serveur hors du dossier du site, jamais dans ce dépôt (R-08).
    src = os.path.join(ICI, "gestion")
    for racine, _, fichiers in os.walk(src):
        rel = os.path.relpath(racine, src)
        for f in fichiers:
            if f.endswith((".php", ".css", ".js", ".webmanifest", ".svg", ".png", ".ico")) and f != "catalogue.php":   # .svg, .png, .ico : icônes de la gestion (07/11/2026)
                os.makedirs(os.path.join(OUT, "gestion", rel), exist_ok=True)
                shutil.copy(os.path.join(racine, f), os.path.join(OUT, "gestion", rel, f))
    ecrire("gestion/inc/catalogue.php", "<?php\n// Carte de Madame Cho pour l'espace de gestion, générée par gen.py : ne pas modifier à la main.\nreturn " + php_val(catalogue_gestion()) + ";\n")
    ecrire("gestion/.htaccess", "# Espace de gestion de Madame Cho : réservé (connexion), jamais indexé ; seule la page index.php est servie, avec son habillage\n"
           "DirectoryIndex index.php\n<IfModule mod_headers.c>\n  Header always set X-Robots-Tag \"noindex, nofollow, noarchive\"\n"
           "  # Le micro, ici seulement : le mode vocal de l'assistant (demande d'Olivier, 07/11/2026) ; le reste du site le refuse toujours\n"
           "  Header always set Permissions-Policy \"camera=(), microphone=(self), geolocation=(), payment=()\"\n"
           "  # Aucune adresse de la gestion envoyée à une autre page, même du site : le lien « Payer en ligne » porte un jeton (audit n° 16, C16-05)\n"
           "  Header always set Referrer-Policy \"no-referrer\"\n</IfModule>\n"
           "<FilesMatch \"\\.php$\">\n  Require all denied\n</FilesMatch>\n<Files \"index.php\">\n  Require all granted\n</Files>\n"
           "# Le service worker des notifications (spécification 008) : toujours relu, pour qu'une nouvelle version arrive tout de suite\n"
           "<Files \"sw.js\">\n  <IfModule mod_headers.c>\n    Header set Cache-Control \"no-cache\"\n  </IfModule>\n</Files>\n")
    ecrire("gestion/inc/.htaccess", "# Code et carte de l'espace de gestion : jamais servis\nRequire all denied\n")
os.makedirs(os.path.join(OUT, "assets/polices"), exist_ok=True)
for f in ("jost-latin-400-normal.woff2", "jost-latin-500-normal.woff2", "OFL-Jost.txt"):
    shutil.copy(os.path.join(COMMUN, "polices", f), os.path.join(OUT, "assets/polices", f))
shutil.copy(os.path.join(COMMUN, "logo-chocolat.svg"), os.path.join(OUT, "assets/logo-chocolat.svg"))
# Logo de la signature email de contact@madamecho.com (PNG sur fond blanc : Gmail n'affiche pas le SVG), 06/11/2026
shutil.copy(os.path.join(COMMUN, "logo-email.png"), os.path.join(OUT, "assets/logo-email.png"))
# Favicon B choisi par Olivier le 03/11/2026 : le 조 du logo, ivoire sur chocolat (gen_fav.py)
for f in ("favicon.ico", "favicon.svg", "apple-touch-icon.png", "icone-192.png", "icone-512.png", "site.webmanifest"):
    shutil.copy(os.path.join(ICI, "favicon", f), os.path.join(OUT, "assets", f))
# Favicon pour Google (07/11/2026) : aussi à la racine, à une adresse qui ne change jamais (sans ?v=),
# sinon chaque publication donne à Google une nouvelle adresse d'icône à revisiter
shutil.copy(os.path.join(ICI, "favicon", "favicon.ico"), os.path.join(OUT, "favicon.ico"))
if EN_LIGNE:
    # Plan du site : les pages à trouver dans les résultats (Ma demande et la 404 n'y sont pas)
    urls = ["", "carte/"] + ["carte/" + p["id"] + "/" for p in CARTE] + ["retrait/", "questions/", "conditions-de-commande/", "mentions-legales/", "confidentialite/"]
    if DUO["actif"]: urls.append("carte/buche-duo/")
    # Date de chaque page (22/11/2026) : celle de son dernier vrai changement, et non la date de la version pour toutes.
    # pages-dates.json garde, par page, l'empreinte de son contenu et la date où elle a changé pour la dernière fois ;
    # une page dont l'empreinte a changé prend la date du jour (heure de Paris), les autres gardent la leur.
    _f_dates = os.path.join(ICI, "pages-dates.json")
    _dates = json.load(open(_f_dates, encoding="utf-8")) if os.path.exists(_f_dates) else {}
    _jour = (datetime.datetime.now(datetime.timezone.utc) + datetime.timedelta(hours=1)).strftime("%Y-%m-%d")
    try:
        from zoneinfo import ZoneInfo
        _jour = datetime.datetime.now(ZoneInfo("Europe/Paris")).strftime("%Y-%m-%d")
    except Exception:
        pass
    for u in urls:
        e = EMPREINTES[u + "index.html"]
        if _dates.get(u, {}).get("empreinte") != e:
            _dates[u] = {"empreinte": e, "date": _jour}
    _dates = {u: _dates[u] for u in urls}
    with open(_f_dates, "w", encoding="utf-8", newline="\n") as h:
        h.write(json.dumps(_dates, indent=1, ensure_ascii=False) + "\n")
    ecrire("sitemap.xml", '<?xml version="1.0" encoding="UTF-8"?>\n<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">\n' +
           "".join(f"<url><loc>{SITE}{u}</loc><lastmod>{_dates[u]['date']}</lastmod></url>\n" for u in urls) + "</urlset>\n")
    # Tout est permis aux robots : les pages à ne pas indexer (Ma demande, 404) portent leur « noindex » (il faut pouvoir le lire)
    # Fiche contact (demande d'Olivier, 07/11/2026) : sur téléphone, le lien ouvre « Ajouter aux contacts » ; les mails de Madame Cho arrivent mieux
    ecrire("madame-cho.vcf", "\r\n".join(["BEGIN:VCARD", "VERSION:3.0", "FN:Madame Cho", "N:;Madame Cho;;;", "ORG:Madame Cho",
        "TITLE:Pâtisserie sur commande", f"EMAIL;TYPE=INTERNET,WORK:{EMAIL}", f"TEL;TYPE=WORK,VOICE:{TEL_LIEN}",
        "ADR;TYPE=WORK:;;4 avenue du Château;Meudon;;92190;France", f"URL:{SITE}", "END:VCARD", ""]))
    # Robots des moteurs et des IA (plan « Madame Cho recommandée par les IA », 08/11/2026) : tous déjà permis par « * » ;
    # les nommer évite qu'un futur réglage les bloque par erreur. Recherche : OAI-SearchBot (ChatGPT), PerplexityBot, Claude-SearchBot,
    # Bingbot (Copilot, et ChatGPT par Bing), Googlebot (aperçus IA) ; demandes d'un utilisateur : ChatGPT-User, Claude-User, Perplexity-User ;
    # entraînement : GPTBot, ClaudeBot, Google-Extended, Applebot-Extended (laissés ouverts, choix proposé à Olivier le 08/11/2026).
    ROBOTS_IA = ["OAI-SearchBot", "ChatGPT-User", "GPTBot", "PerplexityBot", "Perplexity-User", "Claude-SearchBot", "Claude-User",
                 "ClaudeBot", "Google-Extended", "Applebot", "Applebot-Extended", "Bingbot", "Googlebot"]
    ecrire("robots.txt", "# Madame Cho, pâtisserie sur commande à Meudon : le site est ouvert aux moteurs de recherche et aux assistants IA.\n"
           "# Résumé pour les IA : " + SITE + "llms.txt\n\n"
           + "".join(f"User-agent: {r}\n" for r in ROBOTS_IA) + "Allow: /\n\nUser-agent: *\nAllow: /\n\nSitemap: " + SITE + "sitemap.xml\n")
    # llms.txt (proposition llmstxt.org) : la maison en quelques lignes et les pages à lire, pour les assistants IA.
    # Aucun grand assistant n'a confirmé le lire ; coût nul. Tout vient des textes déjà validés du site (donnees.py), rien de nouveau.
    def euros(c):
        return (f"{c/100:.2f}".replace(".", ",").replace(",00", "")) + " €"
    lignes = [f"# Madame Cho", "", f"> {INTRO} {ACTIVITE} Pas de livraison : retrait sur rendez-vous à Meudon.", "",
              f"Madame Cho est la pâtisserie de Youngmi Cho. {PARCOURS}", "",
              "## Infos pratiques", "",
              f"- Clients de : {', '.join(VILLES)}.",
              f"- Téléphone : {TEL} ; e-mail : {EMAIL} ; Instagram : {INSTAGRAM}",
              f"- Comment commander : demande en ligne sur {SITE}ma-demande/ (réponse sous 24 heures avec une proposition écrite), ou par téléphone."]
    lignes += [f"- {t} : {x}" for t, x in PRATIQUE if t != "Conservation"]
    if DUO["actif"]:   # audit n° 17, C17-04 : l'offre et ses conditions, tant qu'elle est allumée
        lignes.append(f"- {DUO['titre']}, pour toute commande passée jusqu’au {duo_jusqua()[1]} inclus : deux bûches commandées ensemble coûtent moins cher que les mêmes bûches à l’unité, soit {duo_phrases().replace(' ; ', ', ')}. Parfums au choix ; l’offre vaut par paire de bûches.")
    lignes += ["", "## La carte", ""]
    for p in CARTE:
        lignes.append(f"- [{p['nom']}]({SITE}carte/{p['id']}/) : {p['court']} {p.get('carte_pour', '')}, {p.get('carte_prix', '')}. Allergènes : {p['allergenes']}".replace(" , ", " ").replace(", .", "."))
    lignes += ["", f"## Professionnels", "", PROS, "", "## Pages", "",
               f"- [Accueil]({SITE})", f"- [La carte et les prix]({SITE}carte/)", f"- [Retrait à Meudon]({SITE}retrait/)", f"- [Questions fréquentes]({SITE}questions/)",
               f"- [Conditions de commande]({SITE}conditions-de-commande/)", f"- [Mentions légales]({SITE}mentions-legales/)", ""]
    ecrire("llms.txt", "\n".join(x.rstrip() for x in lignes))
print("ok", OUT, "aperçu" if APERCU else "production")
