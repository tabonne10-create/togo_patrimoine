# Diagramme de cas d'utilisation — TogoPatrim

> Acteurs : les 7 rôles utilisateurs. Le système est découpé par service.

## 1. Vue globale

```mermaid
graph LR
    Admin((Administrateur))
    Comptable((Comptable des matières))
    Gestionnaire((Gestionnaire patrimonial))
    Agent((Agent d'inventaire))
    Regional((Responsable régional))
    Auditeur((Auditeur))
    Decideur((Décideur))

    subgraph Système TogoPatrim
        UC1[Authentification]
        UC2[Gestion des utilisateurs et rôles]
        UC3[CRUD des biens]
        UC4[Génération QR code]
        UC5[Affectation / Transfert]
        UC6[Déclaration panne / réparation]
        UC7[Téléversement documents]
        UC8[Campagne d'inventaire]
        UC9[Scan QR terrain]
        UC10[Confirmation présence / écart]
        UC11[Validation mouvements & inventaires]
        UC12[Tableau de bord]
        UC13[Alertes patrimoine]
        UC14[Export PDF / Excel]
        UC15[Carte interactive du Togo]
        UC16[Consultation historique & audit]
    end

    Admin --> UC1 & UC2 & UC16
    Gestionnaire --> UC1 & UC3 & UC4 & UC5 & UC6 & UC7 & UC15
    Agent --> UC1 & UC8 & UC9 & UC10
    Comptable --> UC1 & UC5 & UC8 & UC11
    Regional --> UC1 & UC15 & UC13
    Auditeur --> UC1 & UC3 & UC12 & UC16
    Decideur --> UC1 & UC12 & UC13 & UC14 & UC15
```

## 2. Cas d'utilisation détaillés

### UC3 — Gérer un bien (Gestionnaire patrimonial)

- **Préconditions** : utilisateur authentifié avec le rôle `gestionnaire_patrimonial`.
- **Scénario nominal** :
  1. L'utilisateur clique sur « Nouveau bien ».
  2. Il remplit : nom, catégorie, type (meuble/immeuble), localisation, responsable, valeur, date d'acquisition.
  3. Le système enregistre le bien et génère un QR code unique.
  4. Le QR code peut être affiché/imprimé pour être collé sur le bien.
- **Scénarios alternatifs** : modification, archivage (réforme), suppression (réservée admin, avec motif).
- **Postcondition** : le bien est dans le patrimoine, traçable, avec QR code.

### UC9 — Scanner un bien sur le terrain (Agent d'inventaire)

- **Préconditions** : campagne d'inventaire active OU scan libre ; agent authentifié.
- **Scénario nominal** :
  1. L'agent ouvre « Scanner » (caméra du téléphone).
  2. Il vise le QR code du bien.
  3. Le système identifie le bien et affiche sa fiche résumée.
  4. L'agent confirme : présent / absent / endommagé / non localisé.
  5. Le scan est enregistré (horodaté, géolocalisé si possible, marqué `offline` si hors ligne).
- **Hors ligne** : le scan est stocké localement et synchronisé au retour du réseau.
- **Postcondition** : l'item d'inventaire est mis à jour ; un écart est créé si nécessaire.

### UC5 — Transférer un bien (Gestionnaire / Comptable)

1. Sélectionner le bien.
2. Choisir le type : affectation, transfert, réparation, réforme ou perte.
3. Préciser l'origine et la destination (service, localisation, responsable).
4. Ajouter un motif.
5. Le comptable valide → le mouvement est effectif et tracé dans l'historique du bien.

### UC8 — Créer une campagne d'inventaire (Comptable / Gestionnaire)

1. Définir le nom, la zone (région/préfecture) ou la catégorie.
2. Choisir les agents inventoriers.
3. Définir les dates de début/fin.
4. Le système génère automatiquement la liste des biens attendus.
5. À la fin, le comptable valide → rapport d'écart généré.

### UC13 — Alerte Patrimoine (automatique)

- Déclencheurs : bien non localisé > X jours, inventaire en retard, équipement en panne fréquente, écart non résolu.
- Le système crée une notification pour les rôles concernés (notifications-service).

## 3. Matrice rôles × actions critiques

| Action | Admin | Comptable | Gestionnaire | Agent | Régional | Auditeur | Décideur |
|---|:-:|:-:|:-:|:-:|:-:|:-:|:-:|
| Gérer utilisateurs | ✔ | | | | | | |
| CRUD biens | ✔ | | ✔ | | | lecture | |
| Valider mouvements | ✔ | ✔ | | | | | |
| Scanner QR | | | | ✔ | | | |
| Valider inventaire | ✔ | ✔ | | | | | |
| Consulter carte | ✔ | ✔ | ✔ | | ✔ | ✔ | ✔ |
| Voir rapports | ✔ | ✔ | | | ✔ | ✔ | ✔ |
| Exporter | ✔ | ✔ | | | | | ✔ |
| Modifier données | ✔ | ✔ | ✔ | | | ✘ | ✘ |
