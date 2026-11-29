# Fiche technique — TogoPatrim

## 1. Vue d'ensemble

TogoPatrim est une plateforme de gestion du patrimoine public togolais, organisée en **microservices Laravel 12** communiquant par API REST, chacun adossé à sa propre base **PostgreSQL 16**.

## 2. Architecture microservices

```
                    ┌──────────────┐
                    │    nginx     │  :80 (passerelle unique)
                    └──────┬───────┘
        ┌──────────┬───────┼───────┬──────────┬──────────┐
        ▼          ▼       ▼       ▼          ▼          ▼
   auth-svc   patrimoine  inventaire  mouvements  documents  notifications  reporting
   :8001      :8002       :8003      :8004      :8005      :8006           :8007
        │          │           │          │          │          │               │
        ▼          ▼           ▼          ▼          ▼          ▼               ▼
   db-auth   db-patrim   db-invent  db-mouv   db-doc   db-notif  db-reporting
   :5433     :5434       :5435      :5436     :5437    :5438      :5439
```

### Responsabilités par service

| Service | Responsabilité | Tables principales |
|---|---|---|
| auth-service | Authentification, utilisateurs, rôles, permissions | users, roles, permissions, user_roles, sessions, audit_logs |
| patrimoine-service | Biens, QR codes, catégories, localisation | assets, categories, locations, asset_history |
| inventaire-service | Campagnes, scans, écarts, validation | campaigns, inventory_items, scans, discrepancies |
| mouvements-service | Affectations, transferts, réparations, réformes, pertes | movements, assignments, repairs, write_offs |
| documents-service | Documents liés aux biens | documents, document_types |
| notifications-service *(prévu)* | Alertes maintenance et anomalies | notifications, alert_rules, notification_logs |
| reporting-service *(prévu)* | Tableaux de bord, statistiques, exports | dashboard_views, reports, export_jobs |

> **Statut d'implémentation** : 5 services sont développés (`auth`, `patrimoine`,
> `inventaire`, `mouvements`, `documents`). `notifications-service` et
> `reporting-service` sont planifiés — leurs bases sont commentées dans
> `docker-compose.yml` et leurs fonctionnalités (alertes, exports) sont
> prises en charge par `auth-service`. Le schéma nginx ci-dessus est la
> cible de production ; en développement chaque service tourne via
> `php artisan serve` (ports 8001-8005).

## 3. Stack technique

| Couche | Technologie |
|---|---|
| Backend | Laravel 12, PHP 8.2+, API REST |
| Auth | Laravel Sanctum (tokens + SPA stateful) |
| BDD | PostgreSQL 16 (1 base par service) |
| Frontend | Blade + CSS personnalisé (variables), PWA, mode sombre |
| Cartographie | Leaflet + OpenStreetMap |
| QR codes | `simple-qrcode` (SimpleSoftwareIO) |
| Exports | `maatwebsite/excel`, DomPDF (PDF) |
| Conteneurisation | Docker + Docker Compose |
| Conception | UML (classes, cas d'utilisation, séquences), Figma |
| Versioning | Git / GitHub |

## 4. Communication entre services

- **Synchrone** : appels HTTP REST via `Http::` de Laravel (ex. inventaire-service interroge patrimoine-service pour valider un QR code)
- **Asynchrone** : files d'attente Laravel (`database` driver) pour les notifications et exports
- **Identité** : le token Sanctum de l'utilisateur est propagé ; chaque service valide le token auprès d'auth-service ou via un guard partagé
- **Pas de base partagée** : chaque service possède ses données ; les références croisées utilisent des identifiants (`asset_uuid`) sans clé étrangère inter-bases

## 5. Sécurité

- Authentification par token Sanctum
- Autorisation par rôles (7 rôles) via policies Laravel
- HTTPS en production (recommandé : Caddy/Traefik ou nginx + Let's Encrypt)
- Journal d'audit : chaque action sensible est enregistrée (qui, quoi, quand, depuis où)
- Validation stricte des entrées (Form Requests Laravel)

## 6. Mode hors ligne (PWA)

- **Service Worker** : cache des assets statiques et des pages déjà visitées
- **IndexedDB** : stockage local des scans QR et saisies terrain
- **File de synchronisation** : file d'attente locale envoyée au retour du réseau
- **Conflits** : stratégie "last-write-wins" avec horodatage, journalisation des conflits pour l'administrateur
- **Notifications locales** : alertes stockées localement, affichées même hors ligne

## 7. Identité visuelle

Couleurs : vert `#006A4E`, jaune `#FFCE00`, rouge `#CE1126`, bleu `#0B3D91`, blanc, gris `#F4F6F8`. Mode sombre disponible. Interface en français simple, gros boutons, responsive mobile-first.

## 8. Environnements

| Environnement | Usage |
|---|---|
| `local` | Développement avec Docker Compose |
| `staging` | Pré-production |
| `production` | Déploiement (voir proposition financière / guide) |
