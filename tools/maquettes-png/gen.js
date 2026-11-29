// Génère les maquettes TogoPatrim en HTML (une page par écran) pour capture PNG.
const fs = require('fs');
const path = require('path');

const OUT = path.join(__dirname, 'html');
fs.mkdirSync(OUT, { recursive: true });

const C = {
  vert: '#006A4E', vertSombre: '#073B32', jaune: '#F4C542',
  rouge: '#CE1126', bleu: '#0B3D91',
  fond: '#F8FAFC', texte: '#172B26', gris: '#5B6B66',
  bordure: '#E2E8F0', carte: '#FFFFFF',
};
const SOM = { fond: '#0C1A16', carte: '#122019', texte: '#E2ECE8', gris: '#93ACA3', bordure: '#26403A', sidebar: '#0A130F', accent: '#6FD3B4' };

const CSS = `
*{margin:0;padding:0;box-sizing:border-box;font-family:'Segoe UI',Arial,sans-serif;}
body{background:${C.fond};color:${C.texte};}
.screen{position:relative;overflow:hidden;}
.abs{position:absolute;}
.card{background:${C.carte};border:1px solid ${C.bordure};border-radius:12px;}
.btn{display:flex;align-items:center;justify-content:center;height:48px;border-radius:10px;font-weight:700;font-size:15px;}
.btn-p{background:${C.vert};color:#fff;}
.btn-s{background:${C.carte};color:${C.vert};border:1px solid ${C.bordure};}
.badge{display:inline-flex;align-items:center;height:24px;padding:0 10px;border-radius:999px;font-size:12px;font-weight:700;}
.b-ok{background:#EAF4F0;color:${C.vertSombre};}.b-bad{background:#FEF2F2;color:#991B1B;}
.b-warn{background:#FDF6E3;color:#7A5B00;}.b-info{background:#EFF6FF;color:#1E40AF;}
.b-neutre{background:#F1F5F4;color:${C.gris};}
.field label{display:block;font-size:12px;font-weight:700;margin-bottom:4px;}
.field .in{height:44px;border:1px solid ${C.bordure};border-radius:8px;background:#fff;}
.field .aide{font-size:11px;color:${C.gris};margin-top:4px;}
.topbar{height:64px;background:${C.carte};border-bottom:1px solid ${C.bordure};display:flex;align-items:center;padding:0 16px;}
.topbar h1{font-size:18px;}
.topbar p{font-size:12px;color:${C.gris};}
.bell{width:40px;height:40px;border-radius:10px;background:${C.fond};margin-left:auto;}
.moon{width:40px;height:40px;border-radius:10px;background:${C.fond};margin-left:12px;}
`;

// ---------- composants HTML ----------
const topbar = (titre, sous) => `<div class="topbar abs" style="top:0;left:0;right:0"><div><h1>${titre}</h1>${sous ? `<p>${sous}</p>` : ''}</div><div class="bell abs" style="right:56px;top:12px"></div><div class="moon abs" style="right:12px;top:12px"></div></div>`;

const sidebar = (actif) => {
  const items = ['Tableau de bord', 'Patrimoine', 'Mouvements', 'Inventaires', 'Carte', 'Domaines', 'Scanner'];
  return `<div class="abs" style="left:0;top:0;width:240px;height:100%;background:${C.vertSombre}">
    <div style="padding:24px 20px"><div style="color:#fff;font-size:17px;font-weight:700">TogoPatrim</div><div style="color:#9DBFB4;font-size:11px;margin-top:4px">Gestion du patrimoine</div></div>
    ${items.map((it, i) => `<div style="margin:4px 16px;height:36px;border-radius:8px;display:flex;align-items:center;padding:0 12px;font-size:13px;${it === actif ? 'background:rgba(255,255,255,.09);color:#fff;font-weight:600' : 'color:#DCEBE5'}">${it}</div>`).join('')}
  </div>`;
};

const card = (x, y, w, h, extra = '') => `<div class="card abs" style="left:${x}px;top:${y}px;width:${w}px;height:${h}px;${extra}"></div>`;
const txt = (s, x, y, size, opt = {}) => `<div class="abs" style="left:${x}px;top:${y}px;font-size:${size}px;${opt.bold ? 'font-weight:700;' : ''}${opt.color ? `color:${opt.color};` : ''}${opt.w ? `width:${opt.w}px;` : ''}${opt.align ? `text-align:${opt.align};` : ''}">${s}</div>`;
const badge = (s, x, y, type = 'neutre') => `<span class="badge b-${type} abs" style="left:${x}px;top:${y}px">${s}</span>`;
const btn = (s, x, y, w, cls = 'btn-p') => `<div class="btn ${cls} abs" style="left:${x}px;top:${y}px;width:${w}px">${s}</div>`;
const field = (label, x, y, w, aide) => `<div class="field abs" style="left:${x}px;top:${y}px;width:${w}px"><label>${label}</label><div class="in"></div>${aide ? `<div class="aide">${aide}</div>` : ''}</div>`;

function wrap(w, h, inner) {
  return `<!DOCTYPE html><html><head><meta charset="utf-8"><style>${CSS}</style></head><body><div class="screen" style="width:${w}px;height:${h}px">${inner}</div></body></html>`;
}

// ==================== MOBILE 360×800 ====================
const M = [];
const mx = (nom, titre, sous, inner) => M.push({ nom, w: 360, h: 800, html: wrap(360, 800, topbar(titre, sous) + inner) });

mx('01-connexion', 'TogoPatrim', 'Connexion à votre espace', `
  <div class="abs" style="left:144px;top:96px;width:72px;height:72px;background:${C.vert};border-radius:20px"></div>
  ${txt('TP', 144, 112, 30, { bold: true, color: '#fff', align: 'center', w: 72 })}
  ${txt('Le patrimoine public, suivi et protégé', 30, 184, 13, { color: C.gris, align: 'center', w: 300 })}
  ${field('Identifiant', 16, 248, 328)}
  ${field('Mot de passe', 16, 338, 328)}
  ${btn('Se connecter', 16, 438, 328)}
  ${txt('Mot de passe oublié ?', 16, 504, 13, { color: C.vert, align: 'center', w: 328 })}`);

mx('02-dashboard', 'Tableau de bord', 'Vue d’ensemble du patrimoine', (() => {
  const kpis = [['Total biens', '1 248'], ['Localisés', '1 102'], ['Inventaires', '96 %'], ['Alertes', '12']];
  let s = '';
  kpis.forEach((k, i) => { s += card(16 + i * 86, 80, 78, 86) + txt(k[0], 24 + i * 86, 92, 10, { color: C.gris }) + txt(k[1], 24 + i * 86, 110, 20, { bold: true, color: C.vert }); });
  s += card(16, 182, 328, 210) + txt('Carte du Togo', 30, 194, 13, { bold: true, color: C.gris })
    + `<div class="abs" style="left:36px;top:216px;width:288px;height:160px;background:#DCEBE5;border-radius:16px"></div>`
    + badge('Maritime', 50, 380, 'ok') + badge('Plateaux', 130, 380, 'info') + badge('Centrale', 220, 380, 'warn')
    + card(16, 408, 328, 140) + txt('Dernières alertes', 30, 420, 13, { bold: true, color: C.gris })
    + txt('• Panne signalée — PAT-042', 30, 444, 12) + txt('• Inventaire Savanes en retard', 30, 466, 12) + txt('• Écart KARA-02 — 3 biens', 30, 488, 12);
  return s;
})());

mx('03-scanner', 'Scanner un bien', 'Visez le QR code du bien', `
  <div class="abs" style="left:36px;top:80px;width:288px;height:300px;background:#0C1A16;border-radius:20px"></div>
  <div class="abs" style="left:80px;top:120px;width:200px;height:200px;border:3px solid ${C.jaune};border-radius:8px"></div>
  ${txt('Cadre de visée — alignez le QR code', 36, 392, 13, { color: '#93ACA3', align: 'center', w: 288 })}
  ${btn('Activer la caméra', 16, 428, 328, 'btn-s')}
  ${btn('Saisie manuelle du code', 16, 488, 328)}
  ${txt('⚡ Torche', 16, 552, 12, { color: C.gris, align: 'center', w: 328 })}
  ${card(16, 590, 328, 90)}${txt('File de synchronisation', 30, 602, 13, { bold: true })}${txt('3 scans en attente', 30, 626, 12, { color: '#7A5B00' })}`);

mx('04-confirmation', 'Résultat du scan', 'Vérifiez avant d’enregistrer', `
  ${card(16, 80, 328, 160)}
  ${badge('Bien trouvé', 30, 94, 'ok')}
  ${txt('PAT-2024-0042', 30, 128, 20, { bold: true })}
  ${txt('Ordinateur portable — Dell Latitude', 30, 156, 14)}
  ${txt('Lomé · Maritime · Direction informatique', 30, 182, 12, { color: C.gris })}
  ${[['Présent', '#EAF4F0', C.vertSombre], ['Absent', '#FEF2F2', '#991B1B'], ['Endommagé', '#FFFBEB', C.texte], ['Non localisé', '#F1F5F4', C.texte]].map((b, i) => {
    const x = 16 + (i % 2) * 169, y = 264 + Math.floor(i / 2) * 62;
    return `<div class="abs" style="left:${x}px;top:${y}px;width:159px;height:52px;background:${b[1]};border:1px solid ${C.bordure};border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:15px;font-weight:700;color:${b[2]}">${b[0]}</div>`;
  }).join('')}
  ${btn('Enregistrer le relevé', 16, 424, 328)}`);

mx('05-fiche', 'Fiche du bien', 'Réf. PAT-2024-0042', `
  ${card(16, 80, 328, 130)}
  <div class="abs" style="left:32px;top:94px;width:296px;height:102px;background:#E2E8F0;border-radius:12px;display:flex;align-items:center;justify-content:center;color:${C.gris};font-size:11px">Photo du bien</div>
  ${txt('Ordinateur portable', 16, 226, 18, { bold: true })}
  ${badge('En service', 16, 256, 'ok')}${badge('Maritime', 110, 256, 'info')}
  ${[['Catégorie', 'Informatique'], ['État', 'Bon'], ['Localisation', 'Lomé — Direction informatique'], ['Responsable', 'K. Mensah'], ['Dernier inventaire', '12/11/2026']].map((r, i) => {
    const y = 296 + i * 40;
    return txt(r[0], 16, y, 12, { color: C.gris }) + txt(r[1], 16, y + 16, 13, { bold: true }) + (i < 4 ? `<div class="abs" style="left:16px;top:${y + 34}px;width:328px;height:1px;background:${C.bordure}"></div>` : '');
  }).join('')}
  ${btn('Historique', 16, 520, 159, 'btn-s')}${btn('Documents', 185, 520, 159, 'btn-s')}`);

mx('06-liste', 'Patrimoine', '1 248 biens enregistrés', (() => {
  let s = field('Rechercher un bien…', 16, 80, 328) + badge('Toutes catégories', 16, 160, 'neutre') + badge('Toutes régions', 150, 160, 'neutre') + badge('Tous statuts', 270, 160, 'neutre');
  let y = 200;
  [['PAT-0042', 'Véhicule — Toyota Hilux', 'En service', 'ok'], ['PAT-011', 'Mobilier — Bureau direction', 'En service', 'ok'], ['PAT-023', 'Immeuble — Préfecture', 'En service', 'ok'], ['PAT-031', 'Équipement — Groupe électrogène', 'En panne', 'bad'], ['PAT-042', 'Informatique — Serveur', 'En service', 'ok'], ['PAT-087', 'Véhicule — Moto admin', 'Réforme', 'neutre']].forEach(r => {
    s += card(16, y, 328, 64) + txt(r[0], 30, y + 10, 14, { bold: true }) + txt(r[1], 30, y + 32, 12, { color: C.gris }) + badge(r[2], 230, y + 20, r[3]);
    y += 72;
  });
  return s;
})());

mx('07-nouveau', 'Nouveau bien', 'Remplissez les informations', (() => {
  let s = '', y = 80;
  ['Désignation *', 'Catégorie *', 'Type', 'Localisation', 'Responsable', 'Description'].forEach((l, i) => { s += field(l, 16, y + i * 90, 328); });
  s += btn('Enregistrer et générer le QR', 16, y + 6 * 90 - 20, 328);
  return s;
})());

mx('08-mouvements', 'Mouvements', 'Demandes et validations', (() => {
  let s = badge('En attente (4)', 16, 80, 'warn');
  let y = 122;
  [['Affectation', 'PAT-011 → Direction régionale', 'info'], ['Transfert', 'PAT-023 → Préfecture du Golfe', 'neutre'], ['Réparation', 'PAT-042 → Garage partenaire', 'warn'], ['Perte', 'PAT-087 → Signalée par agent', 'bad']].forEach(m => {
    s += card(16, y, 328, 70) + txt(m[0] + ' — ' + m[1], 30, y + 10, 13, { bold: true }) + txt('Demandé le 27/11/2026', 30, y + 32, 11, { color: C.gris }) + badge(m[0], 230, y + 22, m[2]);
    y += 80;
  });
  s += btn('+ Nouveau mouvement', 16, y + 10, 328, 'btn-s');
  return s;
})());

mx('09-inventaires', 'Campagnes d’inventaire', 'Suivi des campagnes', (() => {
  let s = '', y = 80;
  [['KARA-2026-02', 'Région de la Kara', 'En cours', 'warn', 62], ['PLT-2026-01', 'Région des Plateaux', 'Terminée', 'ok', 100], ['SAV-2026-01', 'Région des Savanes', 'Planifiée', 'neutre', 0], ['MAR-2026-03', 'Région Maritime', 'Validée', 'info', 100]].forEach(c => {
    s += card(16, y, 328, 96) + txt(c[0], 30, y + 10, 15, { bold: true }) + txt(c[1], 30, y + 34, 12, { color: C.gris }) + badge(c[2], 30, y + 56, c[3])
      + txt(c[4] + ' %', 250, y + 30, 16, { bold: true, color: C.vert })
      + `<div class="abs" style="left:30px;top:${y + 76}px;width:180px;height:8px;background:${C.bordure};border-radius:4px"><div style="width:${c[4]}%;height:100%;background:${C.vert};border-radius:4px"></div></div>`;
    y += 108;
  });
  s += btn('+ Nouvelle campagne', 16, y + 6, 328, 'btn-s');
  return s;
})());

mx('10-notifications', 'Notifications', 'Alertes et messages', (() => {
  let s = ['Inventaire', 'Maintenance', 'Anomalie', 'Système'].map((f, i) => badge(f, 16 + i * 84, 80, i === 0 ? 'info' : 'neutre')).join('');
  let y = 124;
  [['Panne signalée — PAT-042', 'Équipement en panne à Lomé', 'Il y a 2 h', '#CE1126'], ['Inventaire en retard — Savanes', 'Campagne non démarrée', 'Il y a 1 j', C.jaune], ['Écart détecté — KARA-02', '3 biens non localisés', 'Il y a 2 j', C.jaune], ['Mouvement validé — PAT-011', 'Affectation approuvée', 'Il y a 3 j', C.vert]].forEach(n => {
    s += card(16, y, 328, 72) + `<div class="abs" style="left:30px;top:${y + 18}px;width:10px;height:10px;background:${n[3]};border-radius:5px"></div>`
      + txt(n[0], 48, y + 10, 14, { bold: true }) + txt(n[1], 48, y + 32, 12, { color: C.gris }) + txt(n[2], 48, y + 52, 11, { color: C.gris });
    y += 82;
  });
  return s;
})());

mx('11-rapports', 'Rapports & exports', 'Décideur — synthèses', (() => {
  let s = '', y = 80;
  [['Inventaire national', 'État des campagnes par région', 'PDF · Excel'], ['Mouvements', 'Affectations, transferts, pertes', 'PDF · Excel'], ['Financier', 'Valeurs et amortissements', 'PDF'], ['Territorial', 'Répartition par région', 'PDF · Excel'], ['Plan d’action', 'Actions prioritaires', 'PDF']].forEach(r => {
    s += card(16, y, 328, 72) + txt(r[0], 30, y + 10, 15, { bold: true }) + txt(r[1], 30, y + 34, 12, { color: C.gris }) + badge(r[2], 30, y + 50, 'info');
    y += 82;
  });
  return s;
})());

mx('12-admin', 'Administration', 'Utilisateurs & rôles', (() => {
  let s = badge('Utilisateurs', 16, 80, 'info') + badge('Rôles', 120, 80, 'neutre') + badge('Audit', 190, 80, 'neutre');
  let y = 122;
  [['A. Directeur', 'admin@togopatrim.tg', 'Administrateur', 'ok'], ['K. Mensah', 'gestionnaire@togopatrim.tg', 'Gestionnaire', 'info'], ['S. Agent', 'agent@togopatrim.tg', 'Agent inventaire', 'warn'], ['D. Régional', 'regional@togopatrim.tg', 'Responsable régional', 'neutre']].forEach(u => {
    s += card(16, y, 328, 66)
      + `<div class="abs" style="left:28px;top:${y + 15}px;width:36px;height:36px;background:${C.vert};border-radius:18px;display:flex;align-items:center;justify-content:center;color:#fff;font-weight:700;font-size:15px">${u[0][0]}</div>`
      + txt(u[0], 76, y + 12, 14, { bold: true }) + txt(u[1], 76, y + 32, 11, { color: C.gris }) + badge(u[2], 190, y + 21, u[3]);
    y += 76;
  });
  s += btn('+ Nouvel utilisateur', 16, y + 8, 328, 'btn-s');
  return s;
})());

// ==================== DESKTOP 1440×900 ====================
const D = [];
const desk = (nom, titre, sous, actif, innerDark, innerFn) => {
  const P = innerDark ? SOM : null;
  const bg = P ? P.fond : C.fond, sideBg = P ? P.sidebar : C.vertSombre;
  const cardBg = P ? P.carte : C.carte, bord = P ? P.bordure : C.bordure;
  const tx = P ? P.texte : C.texte, gr = P ? P.gris : C.gris;
  let s = `<div class="abs" style="left:0;top:0;width:240px;height:900px;background:${sideBg}">
    <div style="padding:24px 20px"><div style="color:#fff;font-size:17px;font-weight:700">TogoPatrim</div><div style="color:#9DBFB4;font-size:11px;margin-top:4px">Gestion du patrimoine</div></div>
    ${['Tableau de bord', 'Patrimoine', 'Mouvements', 'Inventaires', 'Carte', 'Domaines', 'Scanner'].map(it => `<div style="margin:4px 16px;height:36px;border-radius:8px;display:flex;align-items:center;padding:0 12px;font-size:13px;${it === actif ? 'background:rgba(255,255,255,.09);color:#fff;font-weight:600' : 'color:#DCEBE5'}">${it}</div>`).join('')}</div>
    <div class="abs" style="left:240px;top:0;width:1200px;height:64px;background:${cardBg};border-bottom:1px solid ${bord};display:flex;align-items:center;padding:0 16px"><div><div style="font-size:18px;font-weight:700;color:${tx}">${titre}</div><div style="font-size:12px;color:${gr}">${sous}</div></div>
    <div style="margin-left:auto;width:40px;height:40px;border-radius:10px;background:${P ? P.carte : C.fond}"></div><div style="width:40px;height:40px;border-radius:10px;background:${P ? P.carte : C.fond};margin-left:12px"></div></div>`;
  return { bg, cardBg, bord, tx, gr, accent: P ? P.accent : C.vert, inner: innerFn(s, P) };
};

const dk = (nom, titre, sous, actif, inner) => {
  const d = desk(nom, titre, sous, actif, true, inner || (() => ''));
  D.push({ nom, w: 1440, h: 900, dark: true, html: `<!DOCTYPE html><html><head><meta charset="utf-8"><style>${CSS}</style></head><body style="background:${d.bg}"><div class="screen" style="width:1440px;height:900px">${d.inner}</div></body></html>` });
};
const lt = (nom, titre, sous, actif, inner) => {
  const d = desk(nom, titre, sous, actif, false, inner || (() => ''));
  D.push({ nom, w: 1440, h: 900, html: `<!DOCTYPE html><html><head><meta charset="utf-8"><style>${CSS}</style></head><body><div class="screen" style="width:1440px;height:900px">${d.inner}</div></body></html>` });
};

// D01 dashboard clair
lt('D01-dashboard', 'Tableau de bord', 'Vue d’ensemble — Administrateur', 'Tableau de bord', (s, P) => {
  const card = (x, y, w, h) => `<div class="abs" style="left:${x}px;top:${y}px;width:${w}px;height:${h}px;background:${C.carte};border:1px solid ${C.bordure};border-radius:12px"></div>`;
  const tx = (str, x, y, size, o = {}) => `<div class="abs" style="left:${x}px;top:${y}px;font-size:${size}px;${o.b ? 'font-weight:700;' : ''}${o.c ? `color:${o.c};` : ''}">${str}</div>`;
  let r = '';
  const w4 = (1152 - 60) / 4;
  [['Total biens', '1 248'], ['Biens localisés', '1 102'], ['Inventaires à jour', '96 %'], ['Alertes actives', '12']].forEach((k, i) => {
    r += card(264 + i * (w4 + 20), 88, w4, 110) + tx(k[0], 282 + i * (w4 + 20), 102, 12, { c: C.gris }) + tx(k[1], 282 + i * (w4 + 20), 126, 30, { b: true, c: C.vert });
  });
  r += card(264, 216, 680, 420) + tx('Carte interactive du Togo — Leaflet / OpenStreetMap', 282, 232, 13, { b: true, c: C.gris })
    + `<div class="abs" style="left:294px;top:254px;width:620px;height:360px;background:#DCEBE5;border-radius:16px"></div>`
    + badge('Maritime', 314, 560, 'ok') + badge('Plateaux', 414, 560, 'info') + badge('Centrale', 514, 560, 'warn');
  r += card(964, 216, 368, 420) + tx('Dernières alertes', 982, 232, 15, { b: true });
  ['Panne — PAT-042 (Lomé)', 'Inventaire Savanes en retard', 'Écart KARA-02 : 3 biens', 'Transfert PAT-087 en attente'].forEach((a, i) => r += tx('• ' + a, 982, 268 + i * 36, 13));
  tx('Actions recommandées', 982, 430, 15, { b: true });
  ['Traiter : panne PAT-042', 'Relancer inventaire Savanes', 'Vérifier écart KARA-02'].forEach((a, i) => r += `<div class="abs" style="left:982px;top:${470 + i * 52}px;width:332px;height:40px;border-radius:8px;border:1px solid ${C.bordure};background:${i === 0 ? C.vert : C.carte};display:flex;align-items:center;padding:0 12px;font-size:12px;font-weight:${i === 0 ? 700 : 400};color:${i === 0 ? '#fff' : C.texte}">${a}</div>`);
  return s + r;
});

// D02 liste desktop
lt('D02-liste', 'Patrimoine', '1 248 biens — Gestionnaire patrimonial', 'Patrimoine', (s) => {
  let r = field('Rechercher (référence, nom, localisation)…', 264, 88, 500)
    + badge('Catégorie ▾', 780, 88, 'neutre') + badge('Région ▾', 910, 88, 'neutre') + badge('Statut ▾', 1030, 88, 'neutre');
  r += `<div class="abs" style="left:264px;top:152px;width:1152px;height:36px;background:${C.vertSombre};border-radius:8px;display:flex;align-items:center">${['Référence', 'Désignation', 'Catégorie', 'Localisation', 'Région', 'État'].map((h, i) => `<div style="width:${1152 / 6}px;padding-left:16px;font-size:12px;font-weight:700;color:#fff">${h}</div>`).join('')}</div>`;
  const rows = [['PAT-0042', 'Ordinateur portable Dell', 'Informatique', 'Lomé', 'Maritime', 'En service'], ['PAT-011', 'Véhicule Toyota Hilux', 'Véhicules', 'Kara', 'Kara', 'En service'], ['PAT-023', 'Immeuble préfecture', 'Immobilier', 'Atakpamé', 'Plateaux', 'En service'], ['PAT-031', 'Groupe électrogène', 'Énergie', 'Dapaong', 'Savanes', 'En panne'], ['PAT-042', 'Serveur Dell PowerEdge', 'Informatique', 'Lomé', 'Maritime', 'En service'], ['PAT-087', 'Moto administrative', 'Véhicules', 'Kara', 'Kara', 'Réforme'], ['PAT-102', 'Bureau direction', 'Mobilier', 'Lomé', 'Maritime', 'En service']];
  rows.forEach((row, i) => {
    const y = 196 + i * 46;
    if (i % 2 === 0) r += `<div class="abs" style="left:264px;top:${y}px;width:1152px;height:44px;background:#F8FAFC"></div>`;
    row.forEach((cell, j) => {
      const col = j === 5 ? (cell === 'En service' ? '#16A34A' : (cell === 'En panne' ? '#DC2626' : C.gris)) : C.texte;
      r += `<div class="abs" style="left:${264 + 16 + j * (1152 / 6)}px;top:${y + 14}px;font-size:13px;${j === 0 ? 'font-weight:700;' : ''}color:${col}">${cell}</div>`;
    });
  });
  r += badge('← Précédent', 264, 580, 'neutre') + badge('1', 394, 580, 'info') + badge('2', 434, 580, 'neutre') + badge('3', 474, 580, 'neutre') + badge('Suivant →', 514, 580, 'neutre');
  return s + r;
});

// D03 fiche bien desktop
lt('D03-fiche', 'Fiche du bien', 'PAT-2024-0042 — Ordinateur portable', 'Patrimoine', (s) => {
  let r = `<div class="abs" style="left:264px;top:88px;width:430px;height:480px;background:${C.carte};border:1px solid ${C.bordure};border-radius:12px"></div>`
    + `<div class="abs" style="left:304px;top:128px;width:350px;height:400px;background:#E2E8F0;border-radius:12px;display:flex;align-items:center;justify-content:center;color:${C.gris};font-size:13px">Photo du bien</div>`
    + `<div class="abs" style="left:304px;top:548px;width:140px;height:140px;background:#fff;border:1px solid ${C.bordure};border-radius:12px"></div>`
    + [0, 1, 2, 3, 4].map(i => [0, 1, 2, 3, 4].map(j => ((i * 7 + j * 3) % 2 === 0 ? `<div style="position:absolute;left:${324 + j * 24}px;top:${568 + i * 24}px;width:18px;height:18px;background:#172B26;border-radius:2px"></div>` : '')).join('')).join('')
    + `<div class="abs" style="left:304px;top:700px;font-size:11px;color:${C.gris}">QR code — étiquette</div>`;
  const ix = 734, iw = 682;
  r += `<div class="abs" style="left:${ix}px;top:96px;font-size:22px;font-weight:700">Ordinateur portable — Dell Latitude 5420</div>`
    + badge('En service', ix, 136, 'ok') + badge('Informatique', ix + 110, 136, 'info') + badge('Maritime', ix + 220, 136, 'neutre');
  [['Référence', 'PAT-2024-0042'], ['Catégorie', 'Informatique / Portable'], ['Localisation', 'Lomé — Direction informatique'], ['Responsable', 'K. Mensah'], ['Affectation', 'Direction des systèmes d’information'], ['État', 'Bon'], ['Acquisition', '15/03/2023 — 850 000 FCFA'], ['Dernier inventaire', '12/11/2026 — Présent']].forEach((row, i) => {
    const y = 196 + i * 48;
    r += `<div class="abs" style="left:${ix}px;top:${y}px;font-size:12px;color:${C.gris}">${row[0]}</div><div class="abs" style="left:${ix + 200}px;top:${y}px;font-size:14px;font-weight:700">${row[1]}</div><div class="abs" style="left:${ix}px;top:${y + 34}px;width:${iw}px;height:1px;background:${C.bordure}"></div>`;
  });
  r += `<div class="abs" style="left:${ix}px;top:600px;width:${iw}px;height:240px;background:${C.carte};border:1px solid ${C.bordure};border-radius:12px"></div>`
    + `<div class="abs" style="left:${ix + 18}px;top:616px;font-size:15px;font-weight:700">Historique chronologique</div>`
    + ['12/11/2026 — Relevé inventaire : présent', '03/10/2026 — Affectation DSI', '15/03/2023 — Acquisition'].map((h, i) => `<div class="abs" style="left:${ix + 18}px;top:${650 + i * 40}px;font-size:13px">• ${h}</div>`).join('')
    + btn('Modifier', ix, 740, 140, 'btn-s') + btn('Nouveau mouvement', ix + 160, 740, 200);
  return s + r;
});

// D04 mode sombre
{
  const { bg, carte, bord, texte, gris, accent } = { bg: SOM.fond, carte: SOM.carte, bord: SOM.bordure, texte: SOM.texte, gris: SOM.gris, accent: SOM.accent };
  let r = `<div class="abs" style="left:0;top:0;width:1440px;height:900px;background:${bg}"></div>`
    + `<div class="abs" style="left:0;top:0;width:240px;height:900px;background:${SOM.sidebar}"></div>`
    + `<div style="position:absolute;left:20px;top:24px;color:#fff;font-size:17px;font-weight:700">TogoPatrim</div><div style="position:absolute;left:20px;top:46px;color:#9DBFB4;font-size:11px">Gestion du patrimoine</div>`
    + ['Tableau de bord', 'Patrimoine', 'Mouvements', 'Inventaires', 'Carte', 'Domaines', 'Scanner'].map((it, i) => `<div style="position:absolute;left:16px;top:${96 + i * 42}px;width:208px;height:36px;border-radius:8px;display:flex;align-items:center;padding:0 12px;font-size:13px;${it === 'Tableau de bord' ? 'background:rgba(255,255,255,.09);color:#fff;font-weight:600' : 'color:#DCEBE5'}">${it}</div>`).join('')
    + `<div class="abs" style="left:240px;top:0;width:1200px;height:64px;background:${carte};border-bottom:1px solid ${bord}"></div>`
    + `<div class="abs" style="left:256px;top:12px;font-size:18px;font-weight:700;color:${texte}">Tableau de bord</div><div class="abs" style="left:256px;top:38px;font-size:12px;color:${gris}">Vue d’ensemble — Déclinaison mode sombre</div>`
    + `<div class="abs" style="left:1344px;top:12px;width:40px;height:40px;border-radius:10px;background:${carte}"></div><div class="abs" style="left:1396px;top:12px;width:40px;height:40px;border-radius:10px;background:${carte}"></div>`;
  const w4 = (1152 - 60) / 4;
  [['Total biens', '1 248'], ['Biens localisés', '1 102'], ['Inventaires à jour', '96 %'], ['Alertes actives', '12']].forEach((k, i) => {
    r += `<div class="abs" style="left:${264 + i * (w4 + 20)}px;top:88px;width:${w4}px;height:110px;background:${carte};border-radius:12px"></div>`
      + `<div class="abs" style="left:${282 + i * (w4 + 20)}px;top:102px;font-size:12px;color:${gris}">${k[0]}</div>`
      + `<div class="abs" style="left:${282 + i * (w4 + 20)}px;top:126px;font-size:30px;font-weight:700;color:${accent}">${k[1]}</div>`;
  });
  const mapW = 1152 * 0.62, ax = 264 + mapW + 20, aw = 1152 - mapW - 20;
  r += `<div class="abs" style="left:264px;top:216px;width:${mapW}px;height:420px;background:${carte};border-radius:12px"></div>`
    + `<div class="abs" style="left:282px;top:230px;font-size:13px;font-weight:700;color:${gris}">Carte interactive du Togo</div>`
    + `<div class="abs" style="left:294px;top:252px;width:${mapW - 60}px;height:340px;background:#1B2A26;border-radius:16px"></div>`
    + `<div class="abs" style="left:${ax}px;top:216px;width:${aw}px;height:420px;background:${carte};border-radius:12px"></div>`
    + `<div class="abs" style="left:${ax + 18}px;top:232px;font-size:15px;font-weight:700;color:${texte}">Dernières alertes</div>`
    + ['Panne — PAT-042 (Lomé)', 'Inventaire Savanes en retard', 'Écart KARA-02 : 3 biens'].map((a, i) => `<div class="abs" style="left:${ax + 18}px;top:${270 + i * 36}px;font-size:13px;color:${texte}">• ${a}</div>`).join('');
  D.push({ nom: 'D04-sombre', w: 1440, h: 900, html: `<!DOCTYPE html><html><head><meta charset="utf-8"><style>${CSS}</style></head><body><div class="screen" style="width:1440px;height:900px">${r}</div></body></html>` });
}

// ---------- écriture ----------
const manifest = [];
M.forEach(s => { const f = s.nom + '.html'; fs.writeFileSync(path.join(OUT, f), s.html); manifest.push({ f, w: s.w, h: s.h, out: 'M-' + s.nom + '.png' }); });
D.forEach(s => { const f = s.nom + '.html'; fs.writeFileSync(path.join(OUT, f), s.html); manifest.push({ f, w: s.w, h: s.h, out: 'D-' + s.nom + '.png' }); });
fs.writeFileSync(path.join(OUT, 'manifest.json'), JSON.stringify(manifest, null, 2));
console.log(manifest.length + ' pages générées dans ' + OUT);
