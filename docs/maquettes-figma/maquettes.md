# Maquettes Figma — TogoPatrim

> Ce document décrit les écrans à reproduire dans Figma. Charte : vert `#006A4E`, jaune `#FFCE00`, rouge `#CE1126`, bleu `#0B3D91`, blanc, gris `#F4F6F8`. Mode sombre inclus. Mobile-first (Android).

## 1. Design system

### Composants de base
- **Boutons** : grand format (min. 48px de haut), coins arrondis, icône + texte
- **Cartes** : coins arrondis 12px, ombre légère, statut coloré
- **Badges de statut** : Actif (vert), En panne (rouge), Réforme (gris), Transfert (bleu)
- **Champs de formulaire** : label clair au-dessus, message d'aide simple en dessous
- **Icônes** : style outline, lisibles sur petit écran

### Typographie
- Titres : gras, 20-24px
- Corps : 14-16px, interligne large pour la lisibilité
- Messages d'aide : 12-13px, gris

## 2. Écrans à maquetter

### 2.1 Authentification
- **Écran de connexion** : logo TogoPatrim (carte du Togo + QR stylisé + bouclier), champs identifiant/mot de passe, bouton « Se connecter », lien « Mot de passe oublié ? »
- **Sélection de rôle** (après connexion) : cartes des modules accessibles selon le rôle

### 2.2 Tableau de bord (tous rôles)
- En-tête : nom utilisateur, rôle, icône notifications, bascule jour/nuit
- Cartes KPI : Total biens | Biens localisés | Inventaires à jour | Alertes actives
- **Carte interactive du Togo** (Leaflet) : marqueurs par région, code couleur par statut
- Liste « Dernières alertes » et « Actions recommandées »

### 2.3 Gestion des biens (Gestionnaire patrimonial)
- Liste des biens : recherche, filtres (catégorie, région, statut), pagination
- **Fiche bien** : photo, QR code, infos, responsable, localisation, historique chronologique
- **Formulaire « Nouveau bien »** : champs courts, étapes si nécessaire, bouton « Générer le QR code »
- **Étiquette QR** : format étiquette à imprimer (nom + QR + code)

### 2.4 Mode terrain — Agent d'inventaire
- **Écran Scanner** : grand bouton caméra, cadre de visée, torche
- **Confirmation après scan** : fiche résumée du bien + 4 gros boutons : Présent / Absent / Endommagé / Non localisé
- **File de synchronisation** : liste des scans en attente + icône d'état réseau
- **Bannière hors ligne** : « Mode hors ligne — vos données seront envoyées automatiquement »
- **Inventaire Express** : choix zone/catégorie → liste → scan en série → récapitulatif

### 2.5 Mouvements (Comptable / Gestionnaire)
- Liste des demandes en attente de validation
- **Formulaire mouvement** : type (affectation/transfert/réparation/réforme/perte), bien, origine, destination, motif
- **Détail mouvement** : timeline du bien, boutons Valider / Rejeter (comptable)

### 2.6 Inventaires
- Liste des campagnes : statut (planifiée/en cours/terminée/validée)
- **Création campagne** : nom, zone ou catégorie, agents, dates
- **Suivi campagne** : barre de progression, écarts en cours
- **Rapport d'écart** : tableau des anomalies + boutons Export PDF / Excel

### 2.7 Documents
- Onglet « Documents » dans la fiche bien
- Téléversement : glisser-déposer ou caméra, types (facture, acte, titre foncier, assurance, rapport)
- Liste des documents avec aperçu

### 2.8 Notifications & Alertes
- Centre de notifications : liste filtrable par type (maintenance, anomalie, inventaire)
- **Règles d'alerte** (admin) : seuils (jours sans inventaire, nombre de pannes)

### 2.9 Rapports & Exports (Décideur)
- Bibliothèque de rapports : inventaire, mouvements, financier, territorial
- Filtres : période, région, catégorie
- Boutons Export PDF / Export Excel
- **Plan d'Action Patrimonial** : liste priorisée (gravité, coût estimé, délai)

### 2.10 Administration
- Gestion des utilisateurs : liste, création, attribution des rôles
- Gestion des rôles & permissions : matrice cases à cocher
- Journal d'audit : tableau filtrable (qui, action, objet, date)
- Paramètres : régions, préfectures, catégories de biens

## 3. Versions à produire

- **Mobile** : 360×800 (Android bas de gamme)
- **Tablette** : 768×1024
- **Desktop** : 1440×900
- **Mode sombre** : déclinaison de chaque écran clé

## 4. Parcours utilisateurs à illustrer

1. **Premier inventaire** : admin crée compte → gestionnaire ajoute bien + QR → campagne → agent scanne → comptable valide → rapport
2. **Alerte maintenance** : bien en panne → notification → mouvement réparation → retour en service
3. **Audit** : auditeur consulte historique → décideur exporte rapport régional
