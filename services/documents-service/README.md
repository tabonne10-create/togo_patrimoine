# TogoPatrim — documents-service

Microservice de **gestion centralisée des documents du patrimoine** :
photos, factures, contrats, procès-verbaux, garanties, justificatifs.
Chaque document est rattaché à un bien (ou une campagne/mouvement)
et chaque consultation/téléchargement est journalisé.

- **Laravel 12** · PHP 8.3 · PostgreSQL 16 · UUID partout
- Port HTTP : **8005** · Base : `documents_db` (hôte : **5437**)
- Auth : tokens Sanctum vérifiés auprès de `auth-service`
- Biens : vérifiés auprès de `patrimoine-service`
- Fichiers : disque privé `storage/app/documents` (servi uniquement
  via les routes autorisées — jamais d'URL publique)

## Fonctionnalités

- **Upload** : multipart (`file`) **ou base64** (`file_base64` + `filename`)
  pour les clients mobiles en faible connectivité
- **Types** : photo, facture, contrat, pv, garantie, justificatif, autre
- **Rattachement** : `asset_uuid` (vérifié en temps réel), ou
  `reference_type` + `reference_uuid` (asset/campaign/movement)
- **Traçabilité** : sha256 du fichier, journal `document_accesses`
  (qui a consulté/téléchargé, quand, depuis quelle IP)
- **Expiration** : `expires_at` + filtres `expiring` / `expired`
- **Filtrage régional** : le responsable régional ne voit que les
  documents des biens de sa région (région dénormalisée à l'upload)

## Permissions (auth-service)

| Permission | Rôles |
|---|---|
| `documents.view` | comptable, gestionnaire, auditeur, admin |
| `documents.manage` | gestionnaire, admin |

L'agent d'inventaire et le décideur n'ont **pas** accès aux documents.

## Installation (local)

```bash
cd /c/PROJETS/togopatrim
docker compose up -d db-documents         # PostgreSQL sur :5437
bash scripts/setup-documents-service.sh    # scaffold + migrate
php artisan serve --port=8005              # dans services/documents-service
```

Prérequis : `auth-service` (:8001) et `patrimoine-service` (:8002) actifs.

## Routes API

```
GET    /api/documents                ?asset_uuid=&type=&status=&expiring=&expired=&search=
POST   /api/documents                (multipart file OU file_base64+filename)
GET    /api/documents/stats
GET    /api/documents/asset/{uuid}   (documents d'un bien)
GET    /api/documents/{id}           (métadonnées — log 'view')
GET    /api/documents/{id}/download  (fichier — log 'download')
GET    /api/documents/{id}/accesses  (journal d'accès)
PUT/PATCH /api/documents/{id}        (métadonnées, archivage)
DELETE /api/documents/{id}           (fichier + entrée)
```

Toutes les routes exigent `Authorization: Bearer <token>`.

## Exemple

```bash
TOKEN=$(curl -s -X POST http://localhost:8001/api/auth/login \
  -H 'Content-Type: application/json' \
  -d '{"email":"gestionnaire@togopatrim.tg","password":"TogoPatrim2026!"}' \
  | php -r 'echo json_decode(file_get_contents("php://stdin"))->token;')

# Upload multipart
curl -X POST http://localhost:8005/api/documents \
  -H "Authorization: Bearer $TOKEN" \
  -F 'title=Facture Land Cruiser' -F 'type=facture' \
  -F 'asset_uuid=<uuid-du-bien>' -F 'expires_at=2027-12-31' \
  -F 'file=@/chemin/vers/facture.pdf'

# Upload base64 (mobile)
curl -X POST http://localhost:8005/api/documents \
  -H "Authorization: Bearer $TOKEN" -H 'Content-Type: application/json' \
  -d '{"title":"Photo bien","type":"photo","asset_uuid":"<uuid>",
       "file_base64":"<base64>","filename":"photo.jpg"}'

# Télécharger (journalisé)
curl -OJ "http://localhost:8005/api/documents/{id}/download" \
  -H "Authorization: Bearer $TOKEN"
```

## Tests

```bash
php artisan test    # SQLite en mémoire, services externes simulés (Http::fake)
```
