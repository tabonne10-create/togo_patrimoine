// TogoPatrim — Générateur de maquettes
// Génère le design system + les écrans clés dans de nouvelles pages Figma.
// Usage : Figma → Plugins → Development → Import plugin from manifest…
//         → sélectionner ce dossier → lancer « TogoPatrim — Générateur de maquettes ».

const C = {
  vert: '#006A4E', vertSombre: '#073B32', jaune: '#F4C542',
  rouge: '#CE1126', bleu: '#0B3D91',
  fond: '#F8FAFC', texte: '#172B26', gris: '#5B6B66',
  bordure: '#E2E8F0', carte: '#FFFFFF',
  ok: '#EAF4F0', warn: '#FDF6E3', bad: '#FEF2F2', info: '#EFF6FF'
};
const FOND_SOMBRE = '#0C1A16', CARTE_SOMBRE = '#122019', TEXTE_SOMBRE = '#E2ECE8',
      GRIS_SOMBRE = '#93ACA3', BORDURE_SOMBRE = '#26403A';

const MOBILE = { w: 360, h: 800 };
const DESKTOP = { w: 1440, h: 900 };

// ---------- Utilitaires ----------
function hex(c) {
  const n = parseInt(c.slice(1), 16);
  return { r: ((n >> 16) & 255) / 255, g: ((n >> 8) & 255) / 255, b: (n & 255) / 255 };
}
function paint(c, opacity = 1) { return [{ type: 'SOLID', color: hex(c), opacity }]; }

async function font(style) {
  for (const fam of ['Inter', 'Roboto', 'Arial']) {
    try { await figma.loadFontAsync({ family: fam, style }); return { family: fam, style }; } catch (e) {}
  }
  return { family: 'Inter', style };
}
let F_REG, F_BOLD, F_SEMI;

function txt(parent, str, size, opts = {}) {
  const t = figma.createText();
  t.fontName = opts.bold ? F_BOLD : F_REG;
  t.characters = str;
  t.fontSize = size;
  t.fills = paint(opts.color || C.texte);
  if (opts.align) t.textAlignHorizontal = opts.align;
  parent.appendChild(t);
  if (opts.x !== undefined) t.x = opts.x;
  if (opts.y !== undefined) t.y = opts.y;
  if (opts.w) { t.resize(opts.w, t.height); if (opts.align) {} }
  return t;
}

function rect(parent, w, h, opts = {}) {
  const r = figma.createRectangle();
  r.fills = opts.fill === null ? [] : paint(opts.fill || C.carte);
  if (opts.opacity !== undefined) r.opacity = opts.opacity;
  if (opts.radius !== undefined) r.cornerRadius = opts.radius;
  if (opts.stroke) { r.strokes = paint(opts.stroke); r.strokeWeight = opts.strokeWeight || 1; }
  parent.appendChild(r);
  r.resize(w, h);
  if (opts.x !== undefined) r.x = opts.x;
  if (opts.y !== undefined) r.y = opts.y;
  return r;
}

function frame(parent, name, w, h, opts = {}) {
  const f = figma.createFrame();
  f.name = name;
  f.resize(w, h);
  f.fills = opts.fill === null ? [] : paint(opts.fill || C.carte);
  f.clipsContent = true;
  if (opts.radius) f.cornerRadius = opts.radius;
  if (opts.stroke) { f.strokes = paint(opts.stroke); f.strokeWeight = 1; }
  parent.appendChild(f);
  if (opts.x !== undefined) f.x = opts.x;
  if (opts.y !== undefined) f.y = opts.y;
  return f;
}

function shadow(node) {
  node.effects = [{ type: 'DROP_SHADOW', color: { r: 0.03, g: 0.18, b: 0.15, a: 0.08 }, offset: { x: 0, y: 2 }, radius: 10, spread: 0, visible: true, blendMode: 'NORMAL' }];
}

function btn(parent, label, x, y, w = 160, opts = {}) {
  const b = rect(parent, w, 48, {
    fill: opts.primary === false ? C.carte : (opts.danger ? '#FFFFFF' : C.vert),
    radius: 10,
    stroke: opts.primary === false || opts.danger ? (opts.danger ? '#FECACA' : C.bordure) : null
  });
  b.x = x; b.y = y;
  const t = txt(parent, label, 15, { bold: true, color: opts.primary === false ? C.vert : (opts.danger ? '#991B1B' : '#FFFFFF'), align: 'CENTER' });
  t.x = x; t.y = y + 14; t.resize(w, 20);
  return b;
}

function badge(parent, label, x, y, opts = {}) {
  const colors = {
    ok: [C.ok, C.vertSombre], warn: [C.warn, '#7A5B00'], bad: [C.bad, '#991B1B'],
    info: [C.info, '#1E40AF'], neutre: ['#F1F5F4', C.gris], bleu: ['#EFF6FF', C.bleu]
  };
  const [bg, fg] = colors[opts.type || 'neutre'];
  const g = frame(parent, 'badge', 0, 0, { fill: bg });
  g.cornerRadius = 999;
  const t = txt(g, label, 12, { bold: true, color: fg });
  t.x = 10; t.y = 5;
  g.resize(t.width + 20, 24);
  g.x = x; g.y = y;
  return g;
}

function champ(parent, label, x, y, w, opts = {}) {
  txt(parent, label, 12, { bold: true, color: opts.color || C.texte, x, y });
  rect(parent, w, 44, { fill: opts.inputFill || '#FFFFFF', radius: 8, stroke: C.bordure, x, y: y + 20 });
  if (opts.aide) txt(parent, opts.aide, 11, { color: C.gris, x, y: y + 68 });
}

function ligne(parent, x, y, w, h, opts = {}) {
  return rect(parent, w, h, { fill: opts.fill || C.carte, radius: opts.radius ?? 12, stroke: opts.stroke || C.bordure, x, y });
}

function topBar(parent, titre, sousTitre, opts = {}) {
  rect(parent, parent.width, 64, { fill: opts.fill || C.carte, x: 0, y: 0 });
  rect(parent, parent.width, 1, { fill: C.bordure, x: 0, y: 64 });
  txt(parent, titre, 18, { bold: true, color: C.texte, x: 16, y: 12 });
  if (sousTitre) txt(parent, sousTitre, 12, { color: C.gris, x: 16, y: 38 });
  // cloche + thème
  rect(parent, 40, 40, { fill: C.fond, radius: 10, x: parent.width - 96, y: 12 });
  rect(parent, 40, 40, { fill: C.fond, radius: 10, x: parent.width - 48, y: 12 });
  return 64;
}

function sidebar(parent, actif) {
  const sb = rect(parent, 240, parent.height, { fill: C.vertSombre, x: 0, y: 0 });
  txt(parent, 'TogoPatrim', 17, { bold: true, color: '#FFFFFF', x: 20, y: 24 });
  txt(parent, 'Gestion du patrimoine', 11, { color: '#9DBFB4', x: 20, y: 46 });
  const items = ['Tableau de bord', 'Patrimoine', 'Mouvements', 'Inventaires', 'Carte', 'Domaines', 'Scanner'];
  items.forEach((it, i) => {
    const y = 96 + i * 42;
    if (it === actif) rect(parent, 208, 36, { fill: 'rgba(255,255,255,0.09)', radius: 8, x: 16, y });
    txt(parent, it, 13, { color: it === actif ? '#FFFFFF' : '#DCEBE5', x: 28, y: y + 9 });
  });
  return 240;
}

// ---------- Page : Design system ----------
function pageDesignSystem() {
  let pg = figma.root.children.find(p => p.name === 'TP — Design system');
  if (pg) pg.remove();
  pg = figma.createPage();
  pg.name = 'TP — Design system';
  figma.currentPage = pg;

  txt(pg, 'TogoPatrim — Design system', 32, { bold: true, color: C.texte, x: 80, y: 60 });
  txt(pg, 'Charte : vert #006A4E · jaune #F4C542 · rouge #CE1126 · bleu #0B3D91 · Mobile-first Android', 15, { color: C.gris, x: 80, y: 104 });

  // Palette
  txt(pg, 'Palette', 20, { bold: true, x: 80, y: 160 });
  const palette = [
    ['Vert', C.vert], ['Vert sombre', C.vertSombre], ['Jaune', C.jaune],
    ['Rouge', C.rouge], ['Bleu', C.bleu], ['Fond', C.fond],
    ['Texte', C.texte], ['Gris', C.gris], ['Bordure', C.bordure]
  ];
  palette.forEach(([nom, c], i) => {
    const x = 80 + (i % 5) * 180, y = 200 + Math.floor(i / 5) * 110;
    rect(pg, 150, 64, { fill: c, radius: 10, x, y, stroke: c === C.fond ? C.bordure : null });
    txt(pg, nom, 13, { bold: true, color: c === C.fond || c === C.jaune ? C.texte : '#FFFFFF', x: x + 12, y: y + 40 });
    txt(pg, c.toUpperCase(), 11, { color: c === C.fond || c === C.jaune ? C.gris : '#FFFFFF', x: x + 12, y: y + 20 });
  });

  // Typo
  txt(pg, 'Typographie (Inter)', 20, { bold: true, x: 80, y: 420 });
  txt(pg, 'Titre de page — 24px gras', 24, { bold: true, x: 80, y: 458 });
  txt(pg, 'Sous-titre — 15px gris', 15, { color: C.gris, x: 80, y: 494 });
  txt(pg, 'Corps de texte — 14-16px, interligne large pour la lisibilité des agents terrain.', 15, { x: 80, y: 528 });
  txt(pg, 'Message d’aide — 12-13px gris', 12, { color: C.gris, x: 80, y: 560 });

  // Boutons
  txt(pg, 'Boutons (min. 48px, coins arrondis)', 20, { bold: true, x: 80, y: 610 });
  btn(pg, 'Action principale', 80, 650, 180);
  btn(pg, 'Action secondaire', 280, 650, 180, { primary: false });
  btn(pg, 'Supprimer', 480, 650, 160, { danger: true });
  btn(pg, 'Désactivé', 660, 650, 160, { primary: false });

  // Badges
  txt(pg, 'Badges de statut', 20, { bold: true, x: 80, y: 730 });
  badge(pg, 'Actif', 80, 770, { type: 'ok' });
  badge(pg, 'En panne', 160, 770, { type: 'bad' });
  badge(pg, 'Réforme', 260, 770, { type: 'neutre' });
  badge(pg, 'Transfert', 370, 770, { type: 'info' });
  badge(pg, 'En attente', 480, 770, { type: 'warn' });

  // Cartes
  txt(pg, 'Cartes & champs', 20, { bold: true, x: 80, y: 830 });
  const k = ligne(pg, 80, 870, 340, 120); shadow(k);
  txt(pg, 'Carte KPI', 13, { bold: true, color: C.gris, x: 100, y: 890 });
  txt(pg, '1 248', 26, { bold: true, color: C.vert, x: 100, y: 912 });
  txt(pg, 'Total des biens', 12, { color: C.gris, x: 100, y: 946 });
  champ(pg, 'Champ de saisie', 460, 870, 300, { aide: 'Message d’aide sous le champ' });
}

// ---------- Helpers écrans mobile ----------
function ecranMobile(parent, nom, titre, sousTitre) {
  const e = frame(parent, nom, MOBILE.w, MOBILE.h, { fill: C.fond });
  const bh = topBar(e, titre, sousTitre);
  return { e, bh, y: bh + 16, pad: 16, w: MOBILE.w - 32 };
}

function kpiRow(e, y, items) {
  const w = (e.width - 32 - (items.length - 1) * 10) / items.length;
  items.forEach((k, i) => {
    const c = ligne(e, 16 + i * (w + 10), y, w, 86); shadow(c);
    txt(e, k.label, 11, { color: C.gris, x: 16 + i * (w + 10) + 12, y: y + 12 });
    txt(e, k.val, 24, { bold: true, color: C.vert, x: 16 + i * (w + 10) + 12, y: y + 34 });
  });
  return y + 96;
}

function listeRow(e, y, w, opts = {}) {
  ligne(e, 16, y, w, opts.h || 64, { fill: opts.fill || C.carte });
  txt(e, opts.t1 || '—', 14, { bold: true, x: 30, y: y + 10 });
  txt(e, opts.t2 || '', 12, { color: C.gris, x: 30, y: y + 30 });
  if (opts.badge) badge(e, opts.badge, 16 + w - 110, y + 20, { type: opts.badgeType || 'neutre' });
}

// ---------- Écrans mobile ----------
function ecransMobile() {
  let pg = figma.root.children.find(p => p.name === 'TP — Écrans mobile');
  if (pg) pg.remove();
  pg = figma.createPage();
  pg.name = 'TP — Écrans mobile';
  figma.currentPage = pg;
  txt(pg, 'TogoPatrim — Écrans mobile (360×800)', 24, { bold: true, x: 80, y: 40 });
  let col = 0, row = 0, X = 80, Y = 100;
  const espX = MOBILE.w + 60, espY = MOBILE.h + 80;
  function place(nom, titre, sous, build) {
    const holder = frame(pg, nom, MOBILE.w, MOBILE.h, { fill: C.fond });
    holder.x = X + col * espX; holder.y = Y + row * espY;
    col++; if (col === 3) { col = 0; row++; }
    const { e, bh, y: yy, w } = ecranMobile(holder, nom, titre, sous);
    build(e, yy, w);
  }

  place('01 — Connexion', 'TogoPatrim', 'Connexion à votre espace', (e, y, w) => {
    rect(e, 72, 72, { fill: C.vert, radius: 20, x: e.width / 2 - 36, y: y + 20 });
    txt(e, 'TP', 30, { bold: true, color: '#FFFFFF', align: 'CENTER', x: e.width / 2 - 30, y: y + 36, w: 60 });
    txt(e, 'Le patrimoine public, suivi et protégé', 13, { color: C.gris, align: 'CENTER', x: 20, y: y + 116, w: e.width - 40 });
    champ(e, 'Identifiant', 16, y + 160, w);
    champ(e, 'Mot de passe', 16, y + 250, w);
    btn(e, 'Se connecter', 16, y + 350, w);
    txt(e, 'Mot de passe oublié ?', 13, { color: C.vert, align: 'CENTER', x: 16, y: y + 416, w });
  });

  place('02 — Tableau de bord', 'Tableau de bord', 'Vue d’ensemble du patrimoine', (e, y, w) => {
    y = kpiRow(e, y, [
      { label: 'Total biens', val: '1 248' }, { label: 'Localisés', val: '1 102' },
      { label: 'Inventaires', val: '96%' }, { label: 'Alertes', val: '12' }
    ]);
    ligne(e, 16, y, w, 150); // carte
    txt(e, 'Carte du Togo', 13, { bold: true, color: C.gris, x: 30, y: y + 12 });
    // pseudo-carte
    rect(e, w - 60, 110, { fill: '#DCEBE5', radius: 16, x: 36, y: y + 34 });
    badge(e, 'Maritime', 50, y + 100, { type: 'ok' });
    badge(e, 'Plateaux', 50, y + 130, { type: 'info' });
    y += 166;
    ligne(e, 16, y, w, 120); txt(e, 'Dernières alertes', 13, { bold: true, x: 30, y: y + 12 });
    txt(e, '• Bien PAT-042 : panne signalée', 12, { color: C.texte, x: 30, y: y + 40 });
    txt(e, '• Inventaire Savanes en retard', 12, { color: C.texte, x: 30, y: y + 62 });
    txt(e, '• Écart détecté — campagne KARA-02', 12, { color: C.texte, x: 30, y: y + 84 });
  });

  place('03 — Scanner', 'Scanner un bien', 'Visez le QR code du bien', (e, y, w) => {
    // cadre de visée
    rect(e, w - 40, 320, { fill: '#0C1A16', radius: 20, x: 36, y: y });
    rect(e, w - 120, w - 120, { fill: null, radius: 0, x: e.width / 2 - (w - 120) / 2, y: y + (w - 40 - (w - 120)) / 2, stroke: C.jaune, strokeWeight: 3 });
    txt(e, 'Cadre de visée', 13, { color: '#93ACA3', align: 'CENTER', x: 16, y: y + 290, w });
    btn(e, 'Activer la caméra', 16, y + 330, w, { primary: false });
    btn(e, 'Saisie manuelle du code', 16, y + 400, w);
    txt(e, 'Torche', 12, { color: C.gris, align: 'CENTER', x: 16, y: y + 470, w });
    ligne(e, 16, y + 500, w, 90);
    txt(e, 'File de synchronisation', 13, { bold: true, x: 30, y: y + 512 });
    txt(e, '3 scans en attente', 12, { color: C.warn && '#7A5B00', x: 30, y: y + 536 });
  });

  place('04 — Confirmation scan', 'Résultat du scan', 'Vérifiez avant d’enregistrer', (e, y, w) => {
    const fiche = ligne(e, 16, y, w, 170); shadow(fiche);
    badge(e, 'Bien trouvé', 30, y + 14, { type: 'ok' });
    txt(e, 'PAT-2024-0042', 20, { bold: true, x: 30, y: y + 46 });
    txt(e, 'Ordinateur portable — Dell Latitude', 14, { color: C.texte, x: 30, y: y + 76 });
    txt(e, 'Lomé · Maritime · Affecté : Direction informatique', 12, { color: C.gris, x: 30, y: y + 104 });
    const labels = ['Présent', 'Absent', 'Endommagé', 'Non localisé'];
    const cols = ['#EAF4F0', '#FEF2F2', '#FFFBEB', '#F1F5F4'];
    labels.forEach((l, i) => {
      const bx = 16 + (i % 2) * ((w - 32 + 10) / 2), by = y + 200 + Math.floor(i / 2) * 62;
      const bw = (w - 32 - 10) / 2;
      rect(e, bw, 52, { fill: cols[i], radius: 12, stroke: C.bordure, x: bx, y: by });
      txt(e, l, 15, { bold: true, color: i === 0 ? C.vertSombre : (i === 1 ? '#991B1B' : C.texte), align: 'CENTER', x: bx, y: by + 16, w: bw });
    });
    btn(e, 'Enregistrer le relevé', 16, y + 350, w);
  });

  place('05 — Fiche bien', 'Fiche du bien', 'Réf. PAT-2024-0042', (e, y, w) => {
    ligne(e, 16, y, w, 140); // photo
    rect(e, w - 64, 112, { fill: '#E2E8F0', radius: 12, x: 32, y: y + 14 });
    txt(e, 'Photo du bien', 11, { color: C.gris, align: 'CENTER', x: 32, y: y + 62, w: w - 64 });
    txt(e, 'Ordinateur portable', 18, { bold: true, x: 16, y: y + 156 });
    badge(e, 'En service', 16, y + 186, { type: 'ok' });
    badge(e, 'Maritime', 110, y + 186, { type: 'info' });
    const rows = [['Catégorie', 'Informatique'], ['État', 'Bon'], ['Localisation', 'Lomé — Direction informatique'], ['Responsable', 'K. Mensah'], ['Dernier inventaire', '12/11/2026']];
    rows.forEach((r, i) => {
      const ry = y + 232 + i * 40;
      txt(e, r[0], 12, { color: C.gris, x: 16, y: ry });
      txt(e, r[1], 13, { bold: true, x: 16, y: ry + 16 });
      if (i < rows.length - 1) rect(e, w, 1, { fill: C.bordure, x: 16, y: ry + 34 });
    });
    btn(e, 'Historique', 16, y + 460, (w - 10) / 2, { primary: false });
    btn(e, 'Documents', 16 + (w - 10) / 2 + 10, y + 460, (w - 10) / 2, { primary: false });
  });

  place('06 — Liste patrimoine', 'Patrimoine', '1 248 biens enregistrés', (e, y, w) => {
    champ(e, 'Rechercher un bien…', 16, y, w);
    badge(e, 'Toutes catégories', 16, y + 80, { type: 'neutre' });
    badge(e, 'Toutes régions', 160, y + 80, { type: 'neutre' });
    badge(e, 'Tous statuts', 320, y + 80, { type: 'neutre' });
    y += 120;
    for (let i = 0; i < 6; i++) {
      listeRow(e, y, w, {
        t1: 'PAT-2024-00' + (42 + i * 7),
        t2: ['Véhicule — Toyota Hilux', 'Mobilier — Bureau direction', 'Immeuble — Préfecture', 'Équipement — Groupe électrogène', 'Informatique — Serveur', 'Véhicule — Moto'][i],
        badge: ['En service', 'En service', 'En service', 'En panne', 'En service', 'Réforme'][i],
        badgeType: ['ok', 'ok', 'ok', 'bad', 'ok', 'neutre'][i]
      });
      y += 72;
    }
  });

  place('07 — Nouveau bien', 'Nouveau bien', 'Remplissez les informations', (e, y, w) => {
    champ(e, 'Désignation *', 16, y, w); champ(e, 'Catégorie *', 16, y + 90, w);
    champ(e, 'Type', 16, y + 180, w); champ(e, 'Localisation', 16, y + 270, w);
    champ(e, 'Responsable', 16, y + 360, w); champ(e, 'Description', 16, y + 450, w);
    btn(e, 'Enregistrer et générer le QR', 16, y + 560, w);
  });

  place('08 — Mouvements', 'Mouvements', 'Demandes et validations', (e, y, w) => {
    badge(e, 'En attente (4)', 16, y, { type: 'warn' });
    y += 40;
    const types = [['Affectation', 'PAT-011 → Direction régionale', 'info'], ['Transfert', 'PAT-023 → Préfecture du Golfe', 'neutre'], ['Réparation', 'PAT-042 → Garage partenaire', 'warn'], ['Perte', 'PAT-087 → Signalée par agent', 'bad']];
    types.forEach((m, i) => {
      listeRow(e, y, w, { t1: m[0] + ' — ' + m[1], t2: 'Demandé le 27/11/2026 · ' + ['K. Mensah', 'A. Dossou', 'S. Koffi', 'Agent terrain'][i], badge: m[0], badgeType: m[2] });
      y += 74;
    });
    btn(e, '+ Nouveau mouvement', 16, y + 10, w);
  });

  place('09 — Inventaires', 'Campagnes d’inventaire', 'Suivi des campagnes', (e, y, w) => {
    const camps = [
      ['KARA-2026-02', 'Région de la Kara', 'En cours', 'warn', '62%'],
      ['PLT-2026-01', 'Région des Plateaux', 'Terminée', 'ok', '100%'],
      ['SAV-2026-01', 'Région des Savanes', 'Planifiée', 'neutre', '—'],
      ['MAR-2026-03', 'Région Maritime', 'Validée', 'info', '100%']
    ];
    camps.forEach((c, i) => {
      ligne(e, 16, y, w, 92);
      txt(e, c[0], 15, { bold: true, x: 30, y: y + 12 });
      txt(e, c[1], 12, { color: C.gris, x: 30, y: y + 36 });
      badge(e, c[2], 30, y + 58, { type: c[3] });
      txt(e, c[4], 16, { bold: true, color: C.vert, x: 16 + w - 90, y: y + 32 });
      // barre de progression
      rect(e, w - 110, 8, { fill: C.bordure, radius: 4, x: 30, y: y + 70 });
      const pct = c[4] === '100%' ? w - 110 : (c[4] === '62%' ? (w - 110) * 0.62 : 0);
      if (pct) rect(e, pct, 8, { fill: C.vert, radius: 4, x: 30, y: y + 70 });
      y += 106;
    });
    btn(e, '+ Nouvelle campagne', 16, y + 6, w);
  });

  place('10 — Notifications', 'Notifications', 'Alertes et messages', (e, y, w) => {
    ['Inventaire', 'Maintenance', 'Anomalie', 'Système'].forEach((f, i) => {
      badge(e, f, 16 + i * 88, y, { type: i === 0 ? 'info' : 'neutre' });
    });
    y += 46;
    const notifs = [
      ['Panne signalée — PAT-042', 'Équipement en panne à Lomé', 'Il y a 2 h', 'bad'],
      ['Inventaire en retard — Savanes', 'Campagne non démarrée', 'Il y a 1 j', 'warn'],
      ['Écart détecté — KARA-02', '3 biens non localisés', 'Il y a 2 j', 'warn'],
      ['Mouvement validé — PAT-011', 'Affectation approuvée', 'Il y a 3 j', 'ok']
    ];
    notifs.forEach((n) => {
      ligne(e, 16, y, w, 76);
      txt(e, n[0], 14, { bold: true, x: 30, y: y + 10 });
      txt(e, n[1], 12, { color: C.gris, x: 30, y: y + 32 });
      txt(e, n[2], 11, { color: C.gris, x: 30, y: y + 52 });
      rect(e, 10, 10, { fill: n[3] === 'bad' ? C.rouge : (n[3] === 'warn' ? C.jaune : C.vert), radius: 5, x: 26, y: y + 16 });
      y += 88;
    });
  });

  place('11 — Rapports', 'Rapports & exports', 'Décideur — synthèses', (e, y, w) => {
    const rapports = [
      ['Inventaire national', 'État des campagnes par région', 'PDF · Excel'],
      ['Mouvements', 'Affectations, transferts, pertes', 'PDF · Excel'],
      ['Financier', 'Valeurs et amortissements', 'PDF'],
      ['Territorial', 'Répartition par région', 'PDF · Excel'],
      ['Plan d’action', 'Actions prioritaires classées', 'PDF']
    ];
    rapports.forEach((r) => {
      ligne(e, 16, y, w, 74);
      txt(e, r[0], 15, { bold: true, x: 30, y: y + 12 });
      txt(e, r[1], 12, { color: C.gris, x: 30, y: y + 36 });
      badge(e, r[2], 30, y + 48, { type: 'info' });
      y += 86;
    });
  });

  place('12 — Admin utilisateurs', 'Administration', 'Utilisateurs & rôles', (e, y, w) => {
    badge(e, 'Utilisateurs', 16, y, { type: 'info' });
    badge(e, 'Rôles', 120, y, { type: 'neutre' });
    badge(e, 'Audit', 190, y, { type: 'neutre' });
    y += 42;
    const users = [
      ['A. Directeur', 'admin@togopatrim.tg', 'Administrateur', 'ok'],
      ['K. Mensah', 'gestionnaire@togopatrim.tg', 'Gestionnaire', 'info'],
      ['S. Agent', 'agent@togopatrim.tg', 'Agent inventaire', 'warn'],
      ['D. Regional', 'regional@togopatrim.tg', 'Responsable régional', 'neutre']
    ];
    users.forEach((u) => {
      ligne(e, 16, y, w, 68);
      rect(e, 36, 36, { fill: C.vert, radius: 18, x: 28, y: y + 16 });
      txt(e, u[0].charAt(0), 15, { bold: true, color: '#FFFFFF', align: 'CENTER', x: 28, y: y + 24, w: 36 });
      txt(e, u[0], 14, { bold: true, x: 76, y: y + 12 });
      txt(e, u[1], 11, { color: C.gris, x: 76, y: y + 32 });
      badge(e, u[2], 16 + w - 150, y + 22, { type: u[3] });
      y += 78;
    });
    btn(e, '+ Nouvel utilisateur', 16, y + 8, w);
  });
}

// ---------- Écrans desktop (extraits) ----------
function ecransDesktop() {
  let pg = figma.root.children.find(p => p.name === 'TP — Écrans desktop');
  if (pg) pg.remove();
  pg = figma.createPage();
  pg.name = 'TP — Écrans desktop';
  figma.currentPage = pg;
  txt(pg, 'TogoPatrim — Écrans desktop (1440×900)', 24, { bold: true, x: 80, y: 40 });

  const SIDE = 240, PAD = 24;
  const CW = DESKTOP.w - SIDE - PAD * 2; // largeur utile du contenu
  const CX = SIDE + PAD;

  function ecranDesk(nom, titre, sous, actif, x, y, build) {
    const h = frame(pg, nom, DESKTOP.w, DESKTOP.h, { fill: C.fond });
    h.x = x; h.y = y;
    sidebar(h, actif);
    rect(h, DESKTOP.w - SIDE, 64, { fill: C.carte, x: SIDE, y: 0 });
    rect(h, DESKTOP.w - SIDE, 1, { fill: C.bordure, x: SIDE, y: 64 });
    txt(h, titre, 18, { bold: true, x: SIDE + 16, y: 12 });
    txt(h, sous, 12, { color: C.gris, x: SIDE + 16, y: 38 });
    rect(h, 40, 40, { fill: C.fond, radius: 10, x: DESKTOP.w - 96, y: 12 });
    rect(h, 40, 40, { fill: C.fond, radius: 10, x: DESKTOP.w - 48, y: 12 });
    build(h);
    return h;
  }

  // 1. Dashboard desktop
  ecranDesk('D01 — Tableau de bord', 'Tableau de bord', 'Vue d’ensemble — Administrateur', 'Tableau de bord', 80, 100, (h) => {
    const w4 = (CW - 3 * 20) / 4;
    [{ l: 'Total biens', v: '1 248' }, { l: 'Biens localisés', v: '1 102' }, { l: 'Inventaires à jour', v: '96 %' }, { l: 'Alertes actives', v: '12' }].forEach((k, i) => {
      const c = ligne(h, CX + i * (w4 + 20), 88, w4, 110); shadow(c);
      txt(h, k.l, 12, { color: C.gris, x: CX + i * (w4 + 20) + 18, y: 102 });
      txt(h, k.v, 30, { bold: true, color: C.vert, x: CX + i * (w4 + 20) + 18, y: 126 });
    });
    // carte à gauche + alertes à droite
    const mapW = CW * 0.62;
    ligne(h, CX, 216, mapW, 420); shadow(ligne);
    txt(h, 'Carte interactive du Togo — Leaflet / OpenStreetMap', 13, { bold: true, color: C.gris, x: CX + 18, y: 230 });
    rect(h, mapW - 60, 360, { fill: '#DCEBE5', radius: 16, x: CX + 30, y: 252 });
    badge(h, 'Maritime', CX + 50, 560, { type: 'ok' });
    badge(h, 'Plateaux', CX + 150, 560, { type: 'info' });
    badge(h, 'Centrale', CX + 260, 560, { type: 'warn' });
    // panneau alertes
    const ax = CX + mapW + 20, aw = CW - mapW - 20;
    ligne(h, ax, 216, aw, 420); shadow(ligne);
    txt(h, 'Dernières alertes', 15, { bold: true, x: ax + 18, y: 232 });
    const alerts = ['Panne — PAT-042 (Lomé)', 'Inventaire Savanes en retard', 'Écart KARA-02 : 3 biens', 'Transfert PAT-087 en attente'];
    alerts.forEach((a, i) => {
      txt(h, '• ' + a, 13, { color: C.texte, x: ax + 18, y: 262 + i * 34 });
    });
    txt(h, 'Actions recommandées', 15, { bold: true, x: ax + 18, y: 420 });
    alerts.slice(0, 3).forEach((a, i) => {
      rect(h, aw - 36, 40, { fill: i === 0 ? C.vert : C.fond, radius: 8, stroke: C.bordure, x: ax + 18, y: 452 + i * 52 });
      txt(h, 'Traiter : ' + a.split('—')[0].trim(), 12, { bold: i === 0, color: i === 0 ? '#FFFFFF' : C.texte, x: ax + 30, y: 465 + i * 52 });
    });
  });

  // 2. Liste patrimoine desktop
  ecranDesk('D02 — Liste patrimoine', 'Patrimoine', '1 248 biens — Gestionnaire patrimonial', 'Patrimoine', 1560, 100, (h) => {
    champ(h, 'Rechercher (référence, nom, localisation)…', CX, 88, CW * 0.45);
    badge(h, 'Catégorie ▾', CX + CW * 0.47, 88, { type: 'neutre' });
    badge(h, 'Région ▾', CX + CW * 0.47 + 130, 88, { type: 'neutre' });
    badge(h, 'Statut ▾', CX + CW * 0.47 + 250, 88, { type: 'neutre' });
    // en-tête tableau
    rect(h, CW, 36, { fill: C.vertSombre, radius: 8, x: CX, y: 152 });
    ['Référence', 'Désignation', 'Catégorie', 'Localisation', 'Région', 'État'].forEach((th, i) => {
      txt(h, th, 12, { bold: true, color: '#FFFFFF', x: CX + 16 + i * (CW / 6), y: 161 });
    });
    const rows = [
      ['PAT-0042', 'Ordinateur portable Dell', 'Informatique', 'Lomé', 'Maritime', 'En service'],
      ['PAT-011', 'Véhicule Toyota Hilux', 'Véhicules', 'C Kara', 'Kara', 'En service'],
      ['PAT-023', 'Immeuble préfecture', 'Immobilier', 'Atakpamé', 'Plateaux', 'En service'],
      ['PAT-031', 'Groupe électrogène', 'Énergie', 'Dapaong', 'Savanes', 'En panne'],
      ['PAT-042', 'Serveur Dell PowerEdge', 'Informatique', 'Lomé', 'Maritime', 'En service'],
      ['PAT-087', 'Moto administrative', 'Véhicules', 'Kara', 'Kara', 'Réforme'],
      ['PAT-102', 'Bureau direction', 'Mobilier', 'Lomé', 'Maritime', 'En service']
    ];
    rows.forEach((r, i) => {
      const ry = 196 + i * 46;
      if (i % 2 === 0) rect(h, CW, 44, { fill: '#F8FAFC', radius: 0, x: CX, y: ry });
      r.forEach((cell, j) => {
        const col = j === 5 ? (cell === 'En service' ? '#16A34A' : (cell === 'En panne' ? '#DC2626' : C.gris)) : C.texte;
        txt(h, cell, 13, { bold: j === 0, color: col, x: CX + 16 + j * (CW / 6), y: ry + 14 });
      });
    });
    // pagination
    badge(h, '← Précédent', CX, 560, { type: 'neutre' });
    badge(h, '1', CX + 130, 560, { type: 'info' });
    badge(h, '2', CX + 170, 560, { type: 'neutre' });
    badge(h, '3', CX + 210, 560, { type: 'neutre' });
    badge(h, 'Suivant →', CX + 250, 560, { type: 'neutre' });
  });

  // 3. Fiche bien desktop
  ecranDesk('D03 — Fiche bien', 'Fiche du bien', 'PAT-2024-0042 — Ordinateur portable', 'Patrimoine', 80, 1080, (h) => {
    // photo + QR à gauche
    ligne(h, CX, 88, CW * 0.38, 480);
    rect(h, CW * 0.38 - 80, 400, { fill: '#E2E8F0', radius: 12, x: CX + 40, y: 120 });
    txt(h, 'Photo du bien', 13, { color: C.gris, align: 'CENTER', x: CX + 40, y: 300, w: CW * 0.38 - 80 });
    // QR
    rect(h, 140, 140, { fill: '#FFFFFF', radius: 12, stroke: C.bordure, x: CX + 40, y: 540 });
    for (let i = 0; i < 5; i++) for (let j = 0; j < 5; j++) {
      if ((i * 7 + j * 3) % 2 === 0) rect(h, 18, 18, { fill: '#172B26', radius: 2, x: CX + 60 + j * 24, y: 560 + i * 24 });
    }
    txt(h, 'QR code — étiquette', 11, { color: C.gris, x: CX + 40, y: 690 });
    // infos à droite
    const ix = CX + CW * 0.38 + 40, iw = CW * 0.62 - 40;
    txt(h, 'Ordinateur portable — Dell Latitude 5420', 22, { bold: true, x: ix, y: 96 });
    badge(h, 'En service', ix, 132, { type: 'ok' });
    badge(h, 'Informatique', ix + 110, 132, { type: 'info' });
    badge(h, 'Maritime', ix + 220, 132, { type: 'neutre' });
    const rows = [['Référence', 'PAT-2024-0042'], ['Catégorie', 'Informatique / Portable'], ['Localisation', 'Lomé — Direction informatique'], ['Responsable', 'K. Mensah'], ['Affectation', 'Direction des systèmes d’information'], ['État', 'Bon'], ['Acquisition', '15/03/2023 — 850 000 FCFA'], ['Dernier inventaire', '12/11/2026 — Présent']];
    rows.forEach((r, i) => {
      const ry = 190 + i * 48;
      txt(h, r[0], 12, { color: C.gris, x: ix, y: ry });
      txt(h, r[1], 14, { bold: true, x: ix + 200, y: ry });
      rect(h, iw, 1, { fill: C.bordure, x: ix, y: ry + 34 });
    });
    // historique
    ligne(h, ix, 600, iw, 240); shadow(ligne);
    txt(h, 'Historique chronologique', 15, { bold: true, x: ix + 18, y: 616 });
    const hist = ['12/11/2026 — Relevé inventaire : présent', '03/10/2026 — Affectation DSI', '15/03/2023 — Acquisition'];
    hist.forEach((hh, i) => txt(h, '• ' + hh, 13, { color: C.texte, x: ix + 18, y: 650 + i * 40 }));
    btn(h, 'Modifier', ix, 860 - 120, 140, { primary: false });
    btn(h, 'Nouveau mouvement', ix + 160, 740, 200);
  });

  // 4. Mode sombre — dashboard déclinaison (frame dédiée, pas de surcouche)
  const h4 = frame(pg, 'D04 — Mode sombre (dashboard)', DESKTOP.w, DESKTOP.h, { fill: FOND_SOMBRE });
  h4.x = 80; h4.y = 1080;
  rect(h4, SIDE, DESKTOP.h, { fill: '#0A130F', x: 0, y: 0 });
  txt(h4, 'TogoPatrim', 17, { bold: true, color: '#FFFFFF', x: 20, y: 24 });
  txt(h4, 'Gestion du patrimoine', 11, { color: '#9DBFB4', x: 20, y: 46 });
  ['Tableau de bord', 'Patrimoine', 'Mouvements', 'Inventaires', 'Carte', 'Domaines', 'Scanner'].forEach((it, i) => {
    const y = 96 + i * 42;
    if (it === 'Tableau de bord') rect(h4, 208, 36, { fill: 'rgba(255,255,255,0.09)', radius: 8, x: 16, y });
    txt(h4, it, 13, { color: it === 'Tableau de bord' ? '#FFFFFF' : '#DCEBE5', x: 28, y: y + 9 });
  });
  rect(h4, DESKTOP.w - SIDE, 64, { fill: CARTE_SOMBRE, x: SIDE, y: 0 });
  rect(h4, DESKTOP.w - SIDE, 1, { fill: BORDURE_SOMBRE, x: SIDE, y: 64 });
  txt(h4, 'Tableau de bord', 18, { bold: true, color: TEXTE_SOMBRE, x: SIDE + 16, y: 12 });
  txt(h4, 'Vue d’ensemble — Déclinaison mode sombre', 12, { color: GRIS_SOMBRE, x: SIDE + 16, y: 38 });
  rect(h4, 40, 40, { fill: CARTE_SOMBRE, radius: 10, x: DESKTOP.w - 96, y: 12 });
  rect(h4, 40, 40, { fill: CARTE_SOMBRE, radius: 10, x: DESKTOP.w - 48, y: 12 });
  const w4 = (CW - 3 * 20) / 4;
  [{ l: 'Total biens', v: '1 248' }, { l: 'Biens localisés', v: '1 102' }, { l: 'Inventaires à jour', v: '96 %' }, { l: 'Alertes actives', v: '12' }].forEach((k, i) => {
    rect(h4, w4, 110, { fill: CARTE_SOMBRE, radius: 12, x: CX + i * (w4 + 20), y: 88 });
    txt(h4, k.l, 12, { color: GRIS_SOMBRE, x: CX + i * (w4 + 20) + 18, y: 102 });
    txt(h4, k.v, 30, { bold: true, color: '#6FD3B4', x: CX + i * (w4 + 20) + 18, y: 126 });
  });
  const mapW = CW * 0.62, ax = CX + mapW + 20, aw = CW - mapW - 20;
  rect(h4, mapW, 420, { fill: CARTE_SOMBRE, radius: 12, x: CX, y: 216 });
  txt(h4, 'Carte interactive du Togo', 13, { bold: true, color: GRIS_SOMBRE, x: CX + 18, y: 230 });
  rect(h4, mapW - 60, 340, { fill: '#1B2A26', radius: 16, x: CX + 30, y: 250 });
  rect(h4, aw, 420, { fill: CARTE_SOMBRE, radius: 12, x: ax, y: 216 });
  txt(h4, 'Dernières alertes', 15, { bold: true, color: TEXTE_SOMBRE, x: ax + 18, y: 232 });
  ['Panne — PAT-042 (Lomé)', 'Inventaire Savanes en retard', 'Écart KARA-02 : 3 biens'].forEach((a, i) => {
    txt(h4, '• ' + a, 13, { color: TEXTE_SOMBRE, x: ax + 18, y: 270 + i * 36 });
  });
}

// ---------- Point d'entrée ----------
async function main() {
  F_REG = await font('Regular');
  F_BOLD = await font('Bold');
  F_SEMI = await font('Semi Bold');

  pageDesignSystem();
  ecransMobile();
  ecransDesktop();

  figma.notify('Maquettes TogoPatrim générées : Design system + 12 écrans mobile + 4 écrans desktop.');
  figma.closePlugin();
}

main().catch(e => { figma.notify('Erreur : ' + e.message, { error: true }); figma.closePlugin(); });
