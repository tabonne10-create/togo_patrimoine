# Diagramme de classes — TogoPatrim

> Classes principales regroupées par microservice. Les relations inter-services passent par des identifiants (`uuid`) sans clé étrangère physique (bases séparées).

## 1. auth-service

```mermaid
classDiagram
    class User {
        +uuid id
        +string first_name
        +string last_name
        +string email
        +string password
        +boolean is_active
        +uuid region_id
        +datetime last_login_at
    }
    class Role {
        +uuid id
        +string name
        +string label
        +text description
    }
    class Permission {
        +uuid id
        +string name
        +string label
    }
    class RolePermission {
    }
    class UserRole {
        +uuid user_id
        +uuid role_id
        +datetime assigned_at
    }
    class Session {
        +uuid id
        +uuid user_id
        +string device_info
        +datetime last_activity_at
    }
    class AuditLog {
        +uuid id
        +uuid user_id
        +string action
        +string entity_type
        +string entity_id
        +json old_values
        +json new_values
        +string ip_address
        +datetime created_at
    }
    Role "1" --> "*" RolePermission
    Permission "1" --> "*" RolePermission
    User "1" --> "*" UserRole
    Role "1" --> "*" UserRole
    User "1" --> "*" Session
    User "1" --> "*" AuditLog
```

**Rôles** : `admin`, `comptable_matieres`, `gestionnaire_patrimonial`, `agent_inventaire`, `responsable_regional`, `auditeur`, `decideur`.

## 2. patrimoine-service

```mermaid
classDiagram
    class Asset {
        +uuid id
        +string code
        +string name
        +uuid category_id
        +uuid location_id
        +uuid responsible_user_id
        +enum type (meuble, immeuble)
        +enum status (actif, en_panne, reforme, perdu, sorti)
        +date acquisition_date
        +string brand
        +string model
        +string serial_number
        +decimal value
        +string qr_code
        +text description
        +datetime last_inventory_at
        +geometry location_geo
    }
    class Category {
        +uuid id
        +string name
        +uuid parent_id
        +string icon
    }
    class Location {
        +uuid id
        +string name
        +enum region (maritime, plateaux, centrale, kara, savanes)
        +string prefecture
        +string commune
        +geometry coordinates
    }
    class AssetHistory {
        +uuid id
        +uuid asset_id
        +enum event_type
        +json payload
        +uuid performed_by
        +datetime created_at
    }
    Asset "*" --> "1" Category
    Asset "*" --> "1" Location
    Asset "1" --> "*" AssetHistory
    Category "1" --> "*" Category : parent
```

## 3. inventaire-service

```mermaid
classDiagram
    class InventoryCampaign {
        +uuid id
        +string name
        +uuid location_id
        +uuid category_id
        +date start_date
        +date end_date
        +enum status (planifiee, en_cours, terminee, validee)
        +uuid created_by
    }
    class InventoryItem {
        +uuid id
        +uuid campaign_id
        +uuid asset_uuid
        +enum status (en_attente, trouve, absent, endommage, non_localise)
    }
    class Scan {
        +uuid id
        +uuid inventory_item_id
        +uuid agent_id
        +datetime scanned_at
        +string qr_value
        +boolean offline
        +geometry scan_location
    }
    class Discrepancy {
        +uuid id
        +uuid inventory_item_id
        +enum type (absent, endommage, non_localise, doublon)
        +text comment
        +enum resolution (en_attente, resolu, ignore)
    }
    InventoryCampaign "1" --> "*" InventoryItem
    InventoryItem "1" --> "*" Scan
    InventoryItem "1" --> "0..1" Discrepancy
```

## 4. mouvements-service

```mermaid
classDiagram
    class Movement {
        +uuid id
        +uuid asset_uuid
        +enum type (affectation, transfert, reparation, reforme, perte)
        +uuid from_location_id
        +uuid to_location_id
        +uuid from_user_id
        +uuid to_user_id
        +enum status (demande, valide, rejete, effectue)
        +text reason
        +uuid requested_by
        +uuid validated_by
        +datetime requested_at
        +datetime validated_at
    }
    class Assignment {
        +uuid id
        +uuid asset_uuid
        +uuid user_id
        +uuid location_id
        +date start_date
        +date end_date
    }
    class Repair {
        +uuid id
        +uuid asset_uuid
        +string fault_description
        +string repair_description
        +decimal cost
        +date start_date
        +date end_date
        +enum status (declaree, en_cours, terminee)
    }
    Movement "1" --> "0..1" Assignment
    Movement "1" --> "0..1" Repair
```

## 5. documents-service

```mermaid
classDiagram
    class Document {
        +uuid id
        +uuid asset_uuid
        +uuid type_id
        +string file_path
        +string original_name
        +string mime_type
        +integer size
        +uuid uploaded_by
        +datetime created_at
    }
    class DocumentType {
        +uuid id
        +string name
        +string category (facture, acte, titre_foncier, assurance, rapport)
    }
    Document "*" --> "1" DocumentType
```

## 6. notifications-service

```mermaid
classDiagram
    class Notification {
        +uuid id
        +uuid user_id
        +string title
        +string message
        +enum type (maintenance, anomalie, inventaire, systeme)
        +string link
        +boolean is_read
        +datetime read_at
    }
    class AlertRule {
        +uuid id
        +string name
        +string condition
        +enum severity (info, warning, critical)
        +boolean is_active
    }
    class NotificationLog {
        +uuid id
        +uuid notification_id
        +string channel (in_app, local_push)
        +datetime sent_at
    }
    Notification "1" --> "*" NotificationLog
```

## 7. reporting-service

```mermaid
classDiagram
    class DashboardView {
        +uuid id
        +string name
        +json widgets
        +uuid owner_id
    }
    class Report {
        +uuid id
        +string name
        +enum type (inventaire, mouvements, financier, territorial)
        +json filters
        +datetime generated_at
    }
    class ExportJob {
        +uuid id
        +uuid report_id
        +enum format (pdf, excel)
        +enum status (en_file, termine, erreur)
        +string file_path
    }
    Report "1" --> "*" ExportJob
```

## 8. Relations inter-services (par identifiant)

```mermaid
classDiagram
    class Asset
    class InventoryCampaign
    class Movement
    class Document
    class Notification

    InventoryCampaign ..> Asset : asset_uuid
    Movement ..> Asset : asset_uuid
    Document ..> Asset : asset_uuid
    Notification ..> User : user_id
```
