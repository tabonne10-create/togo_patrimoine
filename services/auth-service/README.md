# auth-service — TogoPatrim

Microservice d'authentification, de gestion des utilisateurs, rôles, permissions et journal d'audit.

- **Framework** : Laravel 12 / PHP 8.2+
- **Base** : PostgreSQL 16 — base `auth_db` (conteneur `db-auth`, port hôte 5433)
- **API** : `http://localhost:8001/api` (ou via nginx `:80`)
- **Auth** : Laravel Sanctum (tokens Bearer)

## Installation (hors Docker)

```bash
cd services/auth-service
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve --port=8001
```

## Installation (Docker)

Depuis la racine du projet :

```bash
docker compose up -d --build auth-service db-auth
```

Puis dans le conteneur :

```bash
docker compose exec auth-service php artisan migrate --seed
```

## Comptes de démonstration

Mot de passe par défaut : `TogoPatrim2026!` (modifiable via `SEED_USER_PASSWORD` dans `.env`).

| Email | Rôle |
|---|---|
| admin@togopatrim.tg | Administrateur |
| comptable@togopatrim.tg | Comptable des matières |
| gestionnaire@togopatrim.tg | Gestionnaire patrimonial |
| agent@togopatrim.tg | Agent d'inventaire |
| regional@togopatrim.tg | Responsable régional |
| auditeur@togopatrim.tg | Auditeur |
| decideur@togopatrim.tg | Décideur |

## Routes API

### Publiques

| Méthode | URI | Description |
|---|---|---|
| POST | `/api/auth/login` | Connexion → token Sanctum |
| POST | `/api/auth/forgot-password` | Demande de réinitialisation |
| POST | `/api/auth/reset-password` | Réinitialisation du mot de passe |

### Protégées (`Authorization: Bearer <token>`)

| Méthode | URI | Permission requise |
|---|---|---|
| POST | `/api/auth/logout` | — |
| POST | `/api/auth/refresh` | — |
| GET | `/api/auth/me` | — |
| GET | `/api/users` | `users.view` |
| POST | `/api/users` | `users.create` |
| GET | `/api/users/{id}` | `users.view` |
| PUT/PATCH | `/api/users/{id}` | `users.update` |
| DELETE | `/api/users/{id}` | `users.delete` (désactive) |
| POST | `/api/users/{user}/roles/{role}` | `users.update` |
| DELETE | `/api/users/{user}/roles/{role}` | `users.update` |
| GET | `/api/roles` | `roles.view` |
| POST | `/api/roles` | `roles.manage` |
| GET | `/api/roles/{id}` | `roles.view` |
| PUT/PATCH | `/api/roles/{id}` | `roles.manage` |
| DELETE | `/api/roles/{id}` | `roles.manage` |
| PUT | `/api/roles/{role}/permissions` | `roles.manage` |
| GET | `/api/permissions` | `permissions.view` |
| POST | `/api/permissions` | `permissions.manage` |
| DELETE | `/api/permissions/{id}` | `permissions.manage` |

## Tests

```bash
php artisan test
```

## Structure

```
app/
├── Http/
│   ├── Controllers/Api/   # AuthController, UserController, RoleController, PermissionController
│   ├── Middleware/        # EnsureRole, EnsurePermission
│   └── Requests/          # Form Requests de validation
├── Models/                # User, Role, Permission, UserRole, RolePermission, AuditLog
├── Policies/              # UserPolicy, RolePolicy, PermissionPolicy
└── Services/              # AuditLogger
database/
├── migrations/            # 7 migrations PostgreSQL (UUID partout)
└── seeders/               # Rôles, permissions, matrice, utilisateurs démo
routes/api.php
tests/Feature/             # AuthTest, UserManagementTest
```
