# TogoPatrim — mouvements-service

Microservice de **suivi du cycle de vie des biens publics** : affectations, transferts, pannes, réparations, réformes, cessions, destructions, pertes et sorties définitives.

- **Laravel 12** · PHP 8.2+ · **PostgreSQL 16** (`mouvements_db`) · port **8004**
- Authentification : token Sanctum vérifié auprès de l'**auth-service** (`GET /api/auth/me`)
- Biens : existence et état vérifiés auprès du **patrimoine-service** (`GET /api/assets/{uuid}`)
- Identifiants publics : **UUID** · pas de table `users` locale · pas de FK inter-services

## Installation locale

```bash
# Depuis la racine du projet
bash scripts/setup-mouvements-service.sh

# Base de données
cd /c/PROJETS/togopatrim
docker compose up -d db-mouvements

# Lancer le service
cd services/mouvements-service
php artisan serve --port=8004
```

`.env` local : `DB_HOST=127.0.0.1`, `DB_PORT=5436`, `DB_DATABASE=mouvements_db`,
`AUTH_SERVICE_URL=http://127.0.0.1:8001`, `PATRIMOINE_SERVICE_URL=http://127.0.0.1:8002`.

## Tests

```bash
php artisan test
```

## API (base : http://localhost:8004/api)

| Méthode | Route | Permission |
|---|---|---|
| GET | `/movements` | movements.view (ou agent_inventaire) |
| GET | `/movements/{id}` | idem |
| GET | `/assets/{uuid}/movements` | historique complet d'un bien |
| GET | `/movements-types` | types de mouvements |
| POST | `/assignments` | movements.create |
| POST | `/transfers` | movements.create |
| POST | `/repairs` | movements.create (déclaration de panne) |
| POST | `/repairs/{id}/complete` | movements.create/validate |
| GET | `/repairs` | consultation |
| POST | `/write-offs` | movements.create |
| POST | `/movements/{id}/validate` | movements.validate |
| POST | `/movements/{id}/reject` | movements.validate |
| POST | `/movements/{id}/confirm` | movements.create/validate (arrivée) |
| GET | `/alerts`, `/alerts/stats` | consultation |
| POST | `/alerts/scan`, `/alerts/{id}/resolve` | movements.create/validate |

## Cycle de vie d'un mouvement

```
création (en_attente) → validate (valide) → confirm (confirme, arrivées)
                     ↘ reject (rejete)
```

- **Affectation / transfert** : motif obligatoire, service destination requis,
  vérification du bien auprès du patrimoine-service, puis confirmation d'arrivée.
- **Panne** : description obligatoire ; une seule réparation ouverte par bien.
- **Retour après réparation** : exige une réparation validée ; crée un mouvement
  `retour_reparation` validé automatiquement.
- **Sorties** (réforme, cession, destruction, perte, sortie définitive) :
  décision administrative tracée, anti-doublon par type.

## Règles d'interdiction implémentées

- Transfert d'un bien en réparation, en panne, réformé ou archivé.
- Double réforme / cession / destruction / perte déjà actée et validée.
- Mouvement sans motif (validation `required`).
- Confirmation d'arrivée sans validation préalable.
- Retour après réparation sans validation de la réparation.

## Alertes générées (`POST /alerts/scan`)

`transfert_non_confirme` (> 48 h) · `panne_longue` (> 30 j) ·
`pannes_frequentes` (≥ 3 réparations) · `en_attente_validation` (> 7 j) ·
`reforme` · `perte`

## Rôles

| Rôle | Droits mouvements |
|---|---|
| Administrateur | tout |
| Comptable des matières | consultation + validation |
| Gestionnaire patrimonial | consultation + création |
| Agent d'inventaire | consultation (via policy) |
| Responsable régional | consultation filtrée par région |
| Auditeur | consultation |
| Décideur | consultation |
