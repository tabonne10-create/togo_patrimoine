# TogoPatrim — inventaire-service

Microservice de **gestion des campagnes d'inventaire physique** du patrimoine
public togolais : scans QR en terrain (avec mode hors ligne), écarts,
clôture et validation des campagnes.

- **Laravel 12** · PHP 8.3 · PostgreSQL 16 · UUID partout
- Port HTTP : **8003** · Base : `inventaire_db` (hôte : **5435**)
- Auth : tokens Sanctum vérifiés auprès de `auth-service` (`/api/auth/me`)
- Biens : vérifiés auprès de `patrimoine-service` (`/api/assets/...`)

## Fonctionnalités

- **Campagnes** : brouillon → en_cours → terminée → clôturée
  (régionale ou nationale, filtrage par région pour le responsable régional)
- **Items** : biens attendus dans une campagne (`asset_uuid` → patrimoine)
- **Scans** : QR code / référence / n° série / uuid, avec GPS et horodatage
- **Hors ligne** : `POST /api/scans/sync` — batch idempotent via `client_ref`
- **Écarts automatiques** : `manquant` (non scanné à la clôture),
  `hors_campagne` (scanné mais pas dans la campagne), signalement manuel
  (`endommage`, `localisation_douteuse`, `doublon`)
- **Validation** : la clôture définitive exige `inventory.validate`
  (comptable des matières / admin)

## Permissions (auth-service)

| Permission | Rôles |
|---|---|
| `inventory.view` | tous les rôles métier |
| `inventory.manage` | admin, comptable_matieres |
| `inventory.scan` | admin, agent_inventaire |
| `inventory.validate` | admin, comptable_matieres |

## Installation (local)

```bash
cd /c/PROJETS/togopatrim
docker compose up -d db-inventaire        # PostgreSQL sur :5435
bash scripts/setup-inventaire-service.sh   # scaffold + migrate
php artisan serve --port=8003              # dans services/inventaire-service
```

Prérequis : `auth-service` (:8001) et `patrimoine-service` (:8002) actifs.

## Routes API

```
GET/POST        /api/campaigns                     GET  /api/campaigns/{id}/items
GET/PUT/PATCH/DELETE /api/campaigns/{id}
POST            /api/campaigns/{id}/items          DELETE /api/campaigns/{id}/items/{item}
POST            /api/campaigns/{id}/start|close|validate
POST            /api/scans                          (scan live — inventory.scan)
POST            /api/scans/sync                     (batch hors ligne, idempotent)
GET             /api/scans  /api/scans/{id}
GET/POST        /api/discrepancies                  GET  /api/discrepancies/stats
GET             /api/discrepancies/{id}
PATCH           /api/discrepancies/{id}/status      (en_cours|resolu|clos)
```

Toutes les routes exigent `Authorization: Bearer <token>` (login via
auth-service `POST /api/auth/login`).

## Cycle type

```bash
TOKEN=$(curl -s -X POST http://localhost:8001/api/auth/login \
  -H 'Content-Type: application/json' \
  -d '{"email":"comptable@togopatrim.tg","password":"TogoPatrim2026!"}' \
  | php -r 'echo json_decode(file_get_contents("php://stdin"))->token;')

# 1. Créer une campagne (comptable)
curl -X POST http://localhost:8003/api/campaigns \
  -H "Authorization: Bearer $TOKEN" -H 'Content-Type: application/json' \
  -d '{"name":"Inventaire Maritime 2026","region":"maritime"}'

# 2. Ajouter des biens (asset_uuid du patrimoine-service)
curl -X POST http://localhost:8003/api/campaigns/{id}/items \
  -H "Authorization: Bearer $TOKEN" -H 'Content-Type: application/json' \
  -d '{"asset_uuid":"<uuid-du-bien>"}'

# 3. Démarrer puis scanner (agent)
curl -X POST http://localhost:8003/api/campaigns/{id}/start -H "Authorization: Bearer $TOKEN"
curl -X POST http://localhost:8003/api/scans \
  -H "Authorization: Bearer $TOKEN" -H 'Content-Type: application/json' \
  -d '{"campaign_id":"<id>","code":"togopatrim://asset/<uuid>","latitude":6.1,"longitude":1.2}'

# 4. Clôturer (génère les écarts « manquant ») puis valider
curl -X POST http://localhost:8003/api/campaigns/{id}/close -H "Authorization: Bearer $TOKEN"
curl -X POST http://localhost:8003/api/campaigns/{id}/validate -H "Authorization: Bearer $TOKEN"
```

## Mode hors ligne (terrain)

L'application Android enregistre les scans localement avec un
`client_ref` (UUID généré par l'appareil). Quand le réseau revient :

```bash
curl -X POST http://localhost:8003/api/scans/sync \
  -H "Authorization: Bearer $TOKEN" -H 'Content-Type: application/json' \
  -d '{"campaign_id":"<id>","scans":[
    {"client_ref":"<uuid>","code":"togopatrim://asset/<uuid>",
     "scanned_at":"2026-02-10T08:30:00Z","device_id":"android-001"}
  ]}'
```

Rejouer le même batch est sans danger : les `client_ref` déjà reçus
sont ignorés (`duplicates` dans la réponse).

## Tests

```bash
php artisan test    # SQLite en mémoire, services externes simulés (Http::fake)
```
