---
name: Cinémarche ASBL
description: Le site de la salle de cinéma culturelle de Marche-en-Famenne, programmation hebdomadaire, ciné-clubs et événements.
colors:
  bleu-cinemarche: "#2596be"
  bleu-bouton: "#1a7ba1"
  bleu-bouton-survol: "#186382"
  bleu-lien: "#1a526b"
  bleu-clair: "#a7d9e3"
  bleu-ciel: "#83c9f4"
  bleu-controle: "#4fb3d8"
  rouge-programme: "#c0161d"
  rouge-libelle: "#9f1219"
  rouge-pastille: "#fde3e1"
  rouge-colonne: "#fef3f2"
  noir-de-salle: "#0a1720"
  noir-de-cadre: "#1a2e39"
  blanc: "#ffffff"
  gris-de-pied: "#fafafa"
  encre-titre: "#18181b"
  encre: "#27272a"
  encre-secondaire: "#52525c"
  clair-sur-sombre: "#d4d4d8"
  indication-sur-sombre: "#9f9fa9"
typography:
  display:
    fontFamily: "Oswald, ui-sans-serif, system-ui, sans-serif"
    fontSize: "clamp(2.25rem, 5vw, 3.75rem)"
    fontWeight: 600
    lineHeight: 1.05
  headline:
    fontFamily: "Oswald, ui-sans-serif, system-ui, sans-serif"
    fontSize: "2.25rem"
    fontWeight: 600
    lineHeight: 1.11
  title:
    fontFamily: "Oswald, ui-sans-serif, system-ui, sans-serif"
    fontSize: "1.5rem"
    fontWeight: 500
    lineHeight: 1.33
  body:
    fontFamily: "InterVariable, ui-sans-serif, system-ui, sans-serif"
    fontSize: "1.125rem"
    fontWeight: 400
    lineHeight: 1.556
    fontFeature: "'cv02', 'cv03', 'cv04', 'cv11', 'ss03'"
  label:
    fontFamily: "InterVariable, ui-sans-serif, system-ui, sans-serif"
    fontSize: "1rem"
    fontWeight: 500
    lineHeight: 1.5
rounded:
  md: "6px"
  lg: "8px"
  xl: "12px"
  2xl: "16px"
  full: "9999px"
spacing:
  gouttiere: "16px"
  gouttiere-sm: "24px"
  gouttiere-lg: "32px"
  carte: "24px"
  section: "64px"
  section-sm: "96px"
components:
  button-primary:
    backgroundColor: "{colors.bleu-bouton}"
    textColor: "{colors.blanc}"
    typography: "{typography.label}"
    rounded: "{rounded.lg}"
    padding: "10px 12px"
  button-primary-hover:
    backgroundColor: "{colors.bleu-bouton-survol}"
  button-light:
    backgroundColor: "{colors.blanc}"
    textColor: "{colors.noir-de-salle}"
    rounded: "{rounded.lg}"
    padding: "10px 12px"
  chip-seance:
    backgroundColor: "{colors.rouge-pastille}"
    textColor: "{colors.rouge-libelle}"
    typography: "{typography.label}"
    rounded: "{rounded.full}"
    padding: "4px 8px"
  grille-film:
    backgroundColor: "{colors.rouge-programme}"
    textColor: "{colors.blanc}"
    rounded: "{rounded.md}"
    padding: "6px 8px"
  card-film:
    backgroundColor: "{colors.blanc}"
    textColor: "{colors.encre-secondaire}"
    rounded: "{rounded.2xl}"
    padding: "24px"
  input-sombre:
    textColor: "{colors.blanc}"
    rounded: "{rounded.lg}"
    padding: "10px 12px"
---

# Design System: Cinémarche ASBL

<!-- impeccable:design-map -->
Name: Cinémarche ASBL
Colors: primary: bleu-cinemarche #2596be; secondary: rouge-programme #c0161d; neutral: noir-de-salle #0a1720; primary: bleu-bouton #1a7ba1; primary: bleu-bouton-survol #186382 (+15 more in the sidecar)
Fonts: Oswald (display, headline, title); InterVariable (body, label)
Type sizes: display clamp(2.25rem, 5vw, 3.75rem), headline 2.25rem, title 1.5rem, body 1.125rem, label 1rem
Spacing: gouttiere 16px, gouttiere-sm 24px, gouttiere-lg 32px, carte 24px, section 64px, section-sm 96px
Radius: md 6px, lg 8px, xl 12px, 2xl 16px, full 9999px
North Star: "Le programme, puis la salle"
Elevation:
- Ombre d'infobulle: 0 10px 15px -3px rgb(0 0 0 / 0.1), 0 4px 6px -4px rgb(0 0 0 / 0.1)
Don't:
- Don't poser de texte blanc sur le bleu Cinémarche (#2596be) : il faut le bleu de bouton ou plus foncé.
- Don't utiliser un gris plus clair que l'encre secondaire pour du texte sur fond clair.
- Don't descendre sous 16px, ni mettre une phrase à lire sous 18px.
- Don't charger une police, un script ou une feuille de style depuis un CDN tiers.
- Don't étendre le fond sombre à la grille, aux cartes de film ou au pied de page.
- Don't ajouter d'ombre aux cartes ou aux boutons, ni de rayon au-delà de 16px.
- Don't ajouter de dégradé décoratif, de dégradé sur du texte ou un second halo dans une même zone.
- Don't mettre de sur-titre en petites capitales espacées.
- Don't remplacer la grille par un carrousel, ni les cartes « Nos Xtras » par un rang à faire défiler.
- Don't écrire « RÉSERVER » en gros, ni de superlatif promotionnel.
- Don't recadrer une affiche en carré ou la remplacer par un aplat de couleur.
Do:
- Do garder la grille de la semaine en `<table>` sémantique avec sa version liste sous 768px.
- Do garder la grille de la semaine en tête de la page d'accueil, juste après la phrase d'introduction et avant la bannière ; elle doit rester visible dans le premier écran.
- Do réserver le noir de salle à l'en-tête, à la bannière et à la lettre d'info, et mettre toute l'information sur blanc.
- Do utiliser le bleu pour l'ambiance et les actions, le rouge pour la programmation.
- Do tenir le texte courant à 18px et à 7:1 de contraste au moins ; vérifier chaque nouvelle paire de couleurs par le calcul.
- Do écrire le type de séance et le lieu en toutes lettres, en plus de la couleur.
- (+6 more)
Components (10): Buttons, Chips, Navigation, Phrase d'introduction, Bande de pellicule, Bouton principal, Bouton clair, Pastille de séance, Séance (liste mobile), Carte de film
Map: data/cinedesign/index.html
Map: data/cinedesign/src/css/app.css
Map: resources/css/app.css
Map: resources/js/app.js
Full: .impeccable/design-full.md (read a section when you need its detail)
