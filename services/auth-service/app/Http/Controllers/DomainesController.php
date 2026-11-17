<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Vue des domaines métier couverts par la plateforme.
 * Statuts honnêtes : disponible / en préparation / non disponible.
 */
class DomainesController extends Controller
{
    private const DOMAINES = [
        ['nom' => 'Patrimoine', 'statut' => 'disponible', 'detail' => 'Immobilier public, équipements et mobilier, véhicules : fiches, états, localisations et historique.'],
        ['nom' => 'Mouvements', 'statut' => 'disponible', 'detail' => 'Affectations, transferts, réparations et sorties : circuit de validation et traçabilité.'],
        ['nom' => 'Inventaires', 'statut' => 'disponible', 'detail' => 'Campagnes d\'inventaire physique, relevés de présence ou d\'absence, écarts et validation.'],
        ['nom' => 'Documents', 'statut' => 'preparation', 'detail' => 'Factures, actes, assurances et justificatifs associés aux biens — consultation en cours de déploiement.'],
        ['nom' => 'Santé & Éducation', 'statut' => 'non_disponible', 'detail' => 'Équipements et infrastructures des secteurs santé et éducation : domaine prévu dans l\'architecture.'],
        ['nom' => 'Foncier & Réserves', 'statut' => 'non_disponible', 'detail' => 'Titres fonciers, réserves de l\'État et domaines patrimoniaux : cadrage en cours.'],
        ['nom' => 'Marchés & Recettes', 'statut' => 'non_disponible', 'detail' => 'Équipements de marchés et suivi des recettes : nécessite une intégration financière réelle.'],
        ['nom' => 'Paiements', 'statut' => 'non_disponible', 'detail' => 'Aucun paiement n\'est traité : le paiement exige une intégration avec un système de recouvrement certifié.'],
    ];

    public function index(Request $request): View
    {
        return view('domaines.index', ['domaines' => self::DOMAINES]);
    }
}
