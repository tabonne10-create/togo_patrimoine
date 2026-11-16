# Diagrammes de séquence — TogoPatrim

## 1. Authentification (auth-service + Sanctum)

```mermaid
sequenceDiagram
    actor Utilisateur
    participant Frontend as Application web (Blade/PWA)
    participant Auth as auth-service :8001
    participant DB as db-auth (PostgreSQL)

    Utilisateur->>Frontend: Email + mot de passe
    Frontend->>Auth: POST /api/auth/login
    Auth->>DB: Vérifier identifiants
    DB-->>Auth: Utilisateur + rôles
    Auth->>DB: Créer session / token Sanctum
    Auth-->>Frontend: Token + profil + rôles
    Frontend-->>Utilisateur: Redirection vers le tableau de bord
```

## 2. Scan QR hors ligne puis synchronisation (inventaire-service)

```mermaid
sequenceDiagram
    actor Agent
    participant PWA as PWA (IndexedDB)
    participant Inv as inventaire-service :8003
    participant Pat as patrimoine-service :8002
    participant Auth as auth-service :8001

    Note over Agent,PWA: Étape 1 — Terrain (HORS LIGNE)
    Agent->>PWA: Scanne QR code
    PWA->>PWA: Stocke scan dans IndexedDB (offline=true)
    Agent->>PWA: Confirme présence / signale anomalie
    PWA-->>Agent: « Scan enregistré — sera synchronisé »

    Note over Agent,PWA: Étape 2 — Retour réseau
    PWA->>Auth: Vérifier token (refresh si besoin)
    Auth-->>PWA: Token valide
    loop Pour chaque scan en attente
        PWA->>Inv: POST /api/sync/scans (batch)
        Inv->>Pat: GET /api/assets/{qr} (valider le bien)
        Pat-->>Inv: Bien trouvé
        Inv->>Inv: Créer Scan + mettre à jour InventoryItem
        Inv-->>PWA: Accusé de réception
    end
    PWA->>PWA: Vider la file locale
```

## 3. Transfert de bien (mouvements-service)

```mermaid
sequenceDiagram
    actor Gestionnaire
    actor Comptable
    participant Front as Frontend
    participant Mvt as mouvements-service :8004
    participant Pat as patrimoine-service :8002
    participant Notif as notifications-service :8006
    participant DB as db-mouvements

    Gestionnaire->>Front: Crée une demande de transfert
    Front->>Mvt: POST /api/movements (type=transfert)
    Mvt->>Pat: Vérifier existence du bien (asset_uuid)
    Pat-->>Mvt: Bien OK
    Mvt->>DB: Enregistrer Movement (status=demande)
    Mvt-->>Front: Demande créée
    Front->>Notif: Alerter le comptable (notification)

    Comptable->>Front: Ouvre la demande à valider
    Front->>Mvt: POST /api/movements/{id}/validate
    Mvt->>DB: status=effectue, tracer validated_by
    Mvt->>Pat: Notifier changement de localisation (webhook/HTTP)
    Pat->>Pat: Mettre à jour asset.location_id + historique
    Mvt-->>Front: Transfert validé
```

## 4. Inventaire express avec détection d'écarts

```mermaid
sequenceDiagram
    actor Agent
    participant PWA as PWA
    participant Inv as inventaire-service
    participant Rep as reporting-service

    Agent->>PWA: Lance « Inventaire Express » (zone + catégorie)
    PWA->>Inv: GET /api/campaigns/quick (si en ligne)
    Inv-->>PWA: Liste des biens attendus
    Note over PWA: Si hors ligne : liste en cache ou saisie libre

    loop Pour chaque bien
        Agent->>PWA: Scan QR + statut
        PWA->>Inv: POST /api/scans (ou file locale)
    end

    Agent->>Inv: POST /api/campaigns/{id}/close
    Inv->>Inv: Calculer écarts (absents, endommagés, non localisés)
    Inv->>Rep: Envoyer données pour rapport
    Rep-->>Agent: Rapport d'écart disponible (PDF/Excel)
```

## 5. Alerte patrimoniale automatique

```mermaid
sequenceDiagram
    participant Cron as Planificateur Laravel (schedule)
    participant Inv as inventaire-service
    participant Pat as patrimoine-service
    participant Notif as notifications-service
    participant DB as db-notifications

    Cron->>Inv: Vérifier inventaires en retard
    Inv-->>Cron: Liste des campagnes en retard
    Cron->>Pat: Vérifier biens non localisés / pannes fréquentes
    Pat-->>Cron: Anomalies détectées
    Cron->>Notif: POST /api/alerts (batch)
    Notif->>DB: Créer notifications par rôle concerné
    Notif-->>Cron: Alertes envoyées
```
