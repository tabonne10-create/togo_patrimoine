# Proposition financière — TogoPatrim

> Document indicatif pour la soutenance et les échanges avec les administrations clientes.

## 1. Résumé

TogoPatrim est proposé en deux volets :
1. **Réalisations du projet scolaire** (version de démonstration / MVP)
2. **Déploiement institutionnel** (mise en production pour une administration)

## 2. Estimation des coûts de développement (projet scolaire)

| Poste | Détail | Estimation |
|---|---|---|
| Développement backend | 7 microservices Laravel, API REST, PostgreSQL | 1 500 – 2 500 h |
| Développement frontend | Blade + Tailwind, PWA, mode hors ligne | 400 – 700 h |
| Conception | UML, maquettes Figma, UX | 150 – 250 h |
| Tests et recette | Tests unitaires, tests Docker, recette terrain | 200 – 300 h |
| Documentation | Guides, rapport de soutenance | Inclus |

**Total estimé** : environ **2 250 – 3 750 heures** de travail.

## 3. Coûts de déploiement (par an, par administration)

| Poste | Option économique | Option recommandée |
|---|---|---|
| Hébergement | Serveur mutualisé / VPS ~ 30 000 FCFA/mois | VPS dédié ~ 75 000 FCFA/mois |
| Domaine | ~ 10 000 FCFA/an | ~ 10 000 FCFA/an |
| Sauvegardes | Inclus | Backup externe ~ 15 000 FCFA/mois |
| Maintenance | Correctifs mineurs | Contrat de maintenance ~ 150 000 FCFA/mois |

> Les montants sont indicatifs et à ajuster selon le fournisseur et le nombre d'utilisateurs.

## 4. Alternatives de déploiement gratuit (phase pilote)

- **Render / Railway** : hébergement des microservices (offre gratuite limitée)
- **Neon / Supabase** : PostgreSQL managé gratuit (alternative au multi-bases : schémas séparés)
- **Vercel/Netlify** : frontend statique (si le frontend est séparé)
- **GitHub Pages** : documentation publique

> ⚠️ En architecture microservices stricte, l'offre gratuite est souvent insuffisante ; le pilote peut démarrer en mode « mono-instance » (un serveur, plusieurs services) avant de migrer vers du multi-serveurs.

## 5. Modèle de déploiement progressif

1. **Pilote** : une préfecture ou un ministère pilote (3 mois)
2. **Évaluation** : mesure des gains (temps d'inventaire, écarts détectés)
3. **Déploiement national** : extension aux 5 régions, puis communes
4. **Monétisation possible** : licence annuelle par administration + support

## 6. Valeur ajoutée pour le décideur

- Réduction des pertes de biens publics
- Inventaires plus rapides et fiables
- Données pour des décisions budgétaires éclairées
- Traçabilité en cas d'audit
- Transparence accrue pour les citoyens

## 7. Recommandations

- Commencer par un pilote sur un périmètre restreint
- Former 2-3 « référents TogoPatrim » par administration
- Prendre en compte le coût de formation et de conduite du changement
- Budgétiser la maintenance dès le départ (correctifs, évolutions)
