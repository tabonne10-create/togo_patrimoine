# TogoPatrim

> **TogoPatrim — Le patrimoine public, visible, suivi et protégé.**

Plateforme numérique de gestion, d'inventaire, de suivi, de contrôle et de sécurisation du patrimoine public au Togo.

TogoPatrim aide les administrations, établissements publics et collectivités territoriales à mieux gérer leurs biens publics : véhicules, mobilier, ordinateurs, équipements techniques, bâtiments, terrains et infrastructures.

## Problèmes résolus

- Perte ou disparition de biens publics
- Absence de traçabilité des mouvements
- Mauvaise localisation des équipements
- Difficulté à réaliser les inventaires physiques
- Retards dans la maintenance des biens
- Absence de visibilité nationale sur le patrimoine
- Manque de données fiables pour les décisions budgétaires
- Difficulté à identifier les responsabilités en cas de perte ou d'avarie

## Réalités du terrain togolais prises en compte

- Connexion Internet faible ou instable → **mode hors ligne** avec synchronisation automatique
- Agents publics peu familiers avec le numérique → interface très simple, gros boutons, messages d'aide
- Téléphones Android bas de gamme → application légère, PWA
- Zones rurales → inventaire express, mode terrain
- Besoin de transparence → journal d'audit complet

## Architecture

Microservices Laravel 12 indépendants, chacun avec sa propre base PostgreSQL :

| Service | Rôle | Statut |
|---|---|---|
| `auth-service` | Authentification, utilisateurs, rôles et permissions, portail web | ✅ Implémenté |
| `patrimoine-service` | Gestion des biens, QR codes, catégories, localisation | ✅ Implémenté |
| `inventaire-service` | Campagnes d'inventaire, scans, écarts, validation | ✅ Implémenté |
| `mouvements-service` | Affectations, transferts, réparations, réformes, pertes | ✅ Implémenté |
| `documents-service` | Documents liés aux biens (factures, actes, assurances) | ✅ Implémenté |
| `notifications-service` | Alertes de maintenance et anomalies | 🔜 Prévu (base commentée dans `docker-compose.yml`) |
| `reporting-service` | Tableaux de bord, statistiques, exports PDF/Excel | 🔜 Prévu (les exports sont assurés par `auth-service`) |

## Stack technique

- **Backend** : Laravel 12, PHP 8.2+, API REST, Laravel Sanctum
- **Base de données** : PostgreSQL 16 (une base par microservice)
- **Frontend** : Laravel Blade + CSS personnalisé (variables), PWA (mode hors ligne + file de synchronisation), mode sombre
- **Cartographie** : Leaflet + OpenStreetMap (carte interactive des localisations sur `/carte`)
- **QR codes** : `simple-qrcode`
- **Conteneurisation** : Docker + Docker Compose
- **Conception** : UML (classes, cas d'utilisation, séquences) ; écrans décrits dans `docs/maquettes-figma/`
- **Versioning** : Git / GitHub

## Identité visuelle

- **Vert togolais** : `#006A4E`
- **Jaune togolais** : `#FFCE00`
- **Rouge togolais** : `#CE1126`
- **Bleu institutionnel** : `#0B3D91`
- **Blanc** : `#FFFFFF`
- **Gris clair** : `#F4F6F8`

Logo : carte du Togo + QR code stylisé + bouclier de protection + nom TogoPatrim.

## Démarrage rapide (aperçu)

```bash
docker compose up -d
```

Voir `docs/fiche-technique.md` pour les détails techniques et `docs/guide-utilisateur.md` pour le guide d'utilisation.

## Documentation

- `docs/analyse-des-besoins.md` — analyse des besoins
- `docs/fiche-technique.md` — architecture et stack technique
- `docs/guide-utilisateur.md` — guide utilisateur
- `docs/proposition-financiere.md` — proposition financière
- `docs/diagrammes-uml/` — diagrammes de classes, cas d'utilisation, séquences
- `docs/maquettes-figma/` — maquettes Figma
