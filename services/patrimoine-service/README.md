# patrimoine-service — TogoPatrim

Microservice de gestion du patrimoine public : biens, catégories, localisations, QR codes, documents, historique et alertes patrimoniales.

- **Framework** : Laravel 12 / PHP 8.2+
- **Base** : PostgreSQL 16 — base `patrimoine_db` (conteneur `db-patrimoine`, port hôte 5434)
- **API** : `http://localhost:8002/api`
- **QR codes** : `simple-qrcode` (SVG)
- **Cartographie** : prête pour Leaflet + OpenStreetMap (lat/lng sur assets et locations)

## Authentification inter-services

Ce service ne possède **pas** de table users. Le middleware `auth.service`
(`VerifyServiceToken`) appelle `GET {AUTH_SERVICE_URL}/api/auth/me` avec le
token Bearer reçu, puis injecte un `ServiceUser` local. Les permissions
(`assets.*`, `alerts.*`, etc.) sont vérifiées via le middleware `permission:`.

## Installation

```bash
# Une seule fois : scaffolder Laravel 12 + dépendances
bash ../../scripts/setup-patrimoine-service.sh   # depuis la racine : bash scripts/setup-patrimoine-service.sh

# Puis :
cp .env.example .env
# Adapter DB_HOST=127.0.0.1 et DB_PORT=5434 pour un run local (hors Docker)
php artisan key:generate
php artisan migrate --seed
php artisan serve --port=8002
```

## Routes API (toutes protégées par token + permission)

| Méthode | URI | Permission |
|---|---|---|
| GET | `/api/assets` | `assets.view` |
| POST | `/api/assets` | `assets.create` |
| GET | `/api/assets/{uuid}` | `assets.view` |
| PUT/PATCH | `/api/assets/{uuid}` | `assets.update` |
| DELETE | `/api/assets/{uuid}` | `assets.delete` (archive) |
| GET | `/api/assets/lookup/{code}` | `assets.view` — scan QR/référence |
| GET | `/api/assets/{uuid}/qrcode` | `assets.view` — QR SVG |
| POST | `/api/assets/{uuid}/assign` | `assets.update` / `movements.create` |
| POST | `/api/assets/{uuid}/transfer` | `assets.update` / `movements.create` |
| PATCH | `/api/assets/{uuid}/position` | `assets.update` / `inventory.scan` — GPS |
| POST | `/api/assets/{uuid}/documents` | `assets.update` / `documents.manage` |
| DELETE | `/api/assets/{uuid}/documents/{id}` | idem |
| GET/POST/PUT/DELETE | `/api/categories` | `assets.*` |
| GET | `/api/regions` | `assets.view` — les 5 régions du Togo |
| GET/POST/PUT/DELETE | `/api/locations` | `assets.*` |
| GET | `/api/alerts` `/api/alerts/stats` | `assets.view` / `alerts.view` |
| POST | `/api/alerts/scan` | `assets.update` — détection automatique |
| POST | `/api/alerts/{id}/resolve` | `assets.update` |

## Alertes automatiques (`AssetAlertService`)

Déclenchées via `POST /api/alerts/scan` ou planifiable en cron :
`non_localise`, `inventaire_retard` (>365 j), `pannes_frequentes` (statut en_panne),
`sans_responsable`, `sans_document`, `a_reformer`. Une alerte non résolue
n'est pas dupliquée ; elle est auto-résolue quand la condition disparaît.

## Tests

```bash
php artisan test
```
