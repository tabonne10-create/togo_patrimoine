# Analyse des besoins — TogoPatrim

## 1. Contexte

TogoPatrim est une plateforme numérique de gestion, d'inventaire, de suivi, de contrôle et de sécurisation du patrimoine public au Togo. Elle s'adresse aux ministères, institutions publiques, établissements publics et collectivités territoriales (régions, préfectures, communes).

Ce n'est **pas** un simple logiciel d'inventaire : c'est une solution intelligente, adaptée aux réalités du terrain togolais.

## 2. Problèmes constatés

| Problème | Impact |
|---|---|
| Perte ou disparition de biens publics | Pertes financières, impossibilité de sanctionner |
| Absence de traçabilité des mouvements | Responsabilités impossibles à identifier |
| Mauvaise localisation des équipements | Retards de maintenance, déplacements inutiles |
| Difficulté des inventaires physiques | Écarts non détectés, biens fantômes |
| Retards de maintenance | Pannes, interruption de services publics |
| Absence de visibilité nationale | Pas de données fiables pour les budgets |
| Faible adoption du numérique | Agents peu familiers avec les outils |
| Connexion Internet faible/instable | Outils classiques inutilisables sur le terrain |

## 3. Réalités du terrain togolais

- **Connectivité** : zones avec Internet faible ou absent → mode hors ligne obligatoire
- **Matériel** : téléphones Android bas de gamme → PWA légère, peu de ressources
- **Utilisateurs** : agents publics peu familiers avec le numérique → interface très simple
- **Territoire** : 5 régions (Maritime, Plateaux, Centrale, Kara, Savanes), préfectures et communes
- **Biens concernés** :
  - Meubles : véhicules, mobilier, ordinateurs, équipements techniques
  - Immeubles : bâtiments, terrains, infrastructures publiques
  - Documents : factures, actes, titres fonciers, assurances, rapports
- **Exigences** : traçabilité, transparence, responsabilité, contrôle des écarts

## 4. Utilisateurs et rôles

| Rôle | Besoins principaux |
|---|---|
| Administrateur | Gérer utilisateurs, services, rôles, paramètres |
| Comptable des matières | Valider entrées, sorties, transferts, inventaires |
| Gestionnaire patrimonial | Enregistrer et mettre à jour les biens |
| Agent d'inventaire | Scanner les QR codes, vérifier les biens sur le terrain |
| Responsable régional | Consulter les biens de sa région |
| Auditeur | Consulter les données sans modifier |
| Décideur | Consulter tableaux de bord et rapports |

## 5. Fonctionnalités prioritaires (P0)

1. Authentification et gestion des rôles
2. CRUD des biens (ajout, modification, consultation, suppression)
3. Génération d'un QR code pour chaque bien
4. Affectation d'un bien à un service
5. Transfert d'un bien entre services
6. Déclaration de panne ou réparation
7. Téléversement de documents
8. Création d'une campagne d'inventaire
9. Scan QR et confirmation de présence
10. Rapport d'écart d'inventaire
11. Tableau de bord
12. Export PDF ou Excel

## 6. Fonctionnalités différenciantes

1. **Mode Terrain Hors Ligne** — scans et saisies sans connexion
2. **Synchronisation automatique** — envoi des données dès que le réseau revient
3. **Alerte Patrimoine** — notifications proactives sur les anomalies
4. **Détection des biens non localisés** — alertes sur les biens introuvables
5. **Détection des biens non inventoriés** — rappel si inventaire en retard
6. **Détection des pannes fréquentes** — statistiques de fiabilité
7. **Plan d'Action Patrimonial** — priorisation des réparations/investissements
8. **Inventaire Express** — campagne rapide par zone ou par catégorie
9. **Carte interactive du Togo** — visualisation géographique des biens (Leaflet + OpenStreetMap)
10. **Interface très simple** — gros boutons, icônes claires, peu de texte technique
11. **Mode sombre** — confort de lecture, économie d'énergie sur OLED
12. **Notifications locales** — alertes même hors ligne (PWA)
13. **Journal d'audit complet** — traçabilité de chaque action
14. **Gestion des responsabilités** — chaque bien a un responsable identifié
15. **Historique complet** — chaque mouvement d'un bien est tracé

## 7. Contraintes non fonctionnelles

- **Performance** : interface rapide même sur connexion 3G/2G
- **Disponibilité hors ligne** : les fonctions terrain critiques doivent fonctionner sans réseau
- **Accessibilité** : utilisable par des non-informaticiens, contrastes élevés, texte en français simple
- **Sécurité** : authentification Sanctum, journal d'audit, contrôle d'accès par rôle
- **Compatibilité** : Android bas de gamme, navigateurs récents
- **Scalabilité** : architecture microservices pour évolutions futures

## 8. Livrables attendus

- Application web TogoPatrim (7 microservices)
- Interface mobile-friendly (PWA) avec mode hors ligne
- Documentation technique et utilisateur
- Diagrammes UML et maquettes Figma
- Tests avec Docker
