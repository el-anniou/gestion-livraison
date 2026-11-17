<?php

use App\Http\Controllers\Admin\ParametreController;
use App\Http\Controllers\Admin\TarifController;
use App\Http\Controllers\Admin\ZoneController;
use App\Http\Controllers\ColisController;
use App\Http\Controllers\CommandeController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EstimationController;
use App\Http\Controllers\GrilleTarifaireController;
use App\Http\Controllers\SimulationPrixController;
use App\Http\Controllers\Gestion\AffectationController;
use App\Http\Controllers\Gestion\ClientController;
use App\Http\Controllers\Gestion\LivreurController;
use App\Http\Controllers\Livreur\TourneeController as LivreurTourneeController;
use App\Http\Controllers\PaiementController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TourneeController;
use App\Http\Controllers\AccueilController;
use App\Http\Controllers\InscriptionController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\UtilisateurController;

Route::get('/', AccueilController::class)->name('accueil');

// Inscription libre des clients : un compte client seulement, jamais un compte du personnel
Route::middleware('guest')->group(function () {
    Route::get('inscription', [InscriptionController::class, 'create'])->name('inscription');
    Route::post('inscription', [InscriptionController::class, 'store'])->middleware('throttle:6,1')->name('inscription.store');
});

Route::get('/dashboard', DashboardController::class)->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    
});

// Paramétrage : réservé à l'administrateur
Route::middleware(['auth', 'role:ADMINISTRATEUR'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::resource('zones', ZoneController::class)->except(['show']);
        Route::resource('tarifs', TarifController::class)->except(['show']);
        Route::get('parametres', [ParametreController::class, 'edit'])->name('parametres.edit');
        Route::put('parametres', [ParametreController::class, 'update'])->name('parametres.update');
                
        Route::resource('utilisateurs', UtilisateurController::class)->except(['show']);
        Route::post('utilisateurs/{utilisateur}/statut', [UtilisateurController::class, 'statut'])->name('utilisateurs.statut');
    });

// Gestion courante : agents et administrateurs
Route::middleware(['auth', 'role:ADMINISTRATEUR,AGENT'])
    ->prefix('gestion')
    ->name('gestion.')
    ->group(function () {
        // La recherche doit être déclarée avant la ressource, sinon « recherche » serait pris pour un identifiant
        Route::get('clients/recherche', [ClientController::class, 'recherche'])->name('clients.recherche');
        Route::resource('clients', ClientController::class);
        Route::resource('livreurs', LivreurController::class);

        // Tournées et affectation : un seul espace
        Route::resource('tournees', TourneeController::class);
        Route::post('tournees/{tournee}/annuler', [TourneeController::class, 'annuler'])->name('tournees.annuler');
        Route::delete('tournees/{tournee}/commandes/{commande}', [TourneeController::class, 'retirer'])->name('tournees.commandes.retirer');
        Route::get('affectation', [AffectationController::class, 'index'])->name('affectation.index');
        Route::post('affectation', [AffectationController::class, 'store'])->name('affectation.store');
    });

// Commandes, colis, paiements : personnel et clients. Les droits fins sont dans les Policies.
Route::middleware(['auth', 'role:ADMINISTRATEUR,AGENT,CLIENT'])->group(function () {
    Route::get('commandes/estimation', EstimationController::class)->name('commandes.estimation');
    Route::resource('commandes', CommandeController::class);
    Route::post('commandes/{commande}/confirmer', [CommandeController::class, 'confirmer'])->name('commandes.confirmer');
    Route::post('commandes/{commande}/annuler', [CommandeController::class, 'annuler'])->name('commandes.annuler');
    Route::post('commandes/{commande}/avancer', [CommandeController::class, 'avancer'])->name('commandes.avancer');

    Route::get('tarifs-et-zones', GrilleTarifaireController::class)->name('grille.index');
    Route::get('tarifs-et-zones/simulation', SimulationPrixController::class)->name('grille.simulation');
    Route::get('colis', [ColisController::class, 'index'])->name('colis.index');
    Route::get('commandes/{commande}/colis/create', [ColisController::class, 'create'])->name('commandes.colis.create');
    Route::post('commandes/{commande}/colis', [ColisController::class, 'store'])->name('commandes.colis.store');
    Route::get('colis/{colis}', [ColisController::class, 'show'])->name('colis.show');
    Route::get('colis/{colis}/edit', [ColisController::class, 'edit'])->name('colis.edit');
    Route::put('colis/{colis}', [ColisController::class, 'update'])->name('colis.update');
    Route::delete('colis/{colis}', [ColisController::class, 'destroy'])->name('colis.destroy');
    Route::post('colis/{colis}/avancer', [ColisController::class, 'avancer'])->name('colis.avancer');
    Route::post('colis/{colis}/annuler', [ColisController::class, 'annuler'])->name('colis.annuler');

    Route::get('paiements', [PaiementController::class, 'index'])->name('paiements.index');
    Route::post('commandes/{commande}/paiements', [PaiementController::class, 'store'])->name('commandes.paiements.store');
    Route::post('paiements/{paiement}/annuler', [PaiementController::class, 'annuler'])->name('paiements.annuler');
    Route::post('paiements/{paiement}/valider', [PaiementController::class, 'valider'])->name('paiements.valider');
});

// Espace du livreur : ses propres tournées uniquement (la Policy vérifie le titulaire)
Route::middleware(['auth', 'role:LIVREUR'])
    ->prefix('livreur')
    ->name('livreur.')
    ->group(function () {
        Route::get('tournees', [LivreurTourneeController::class, 'index'])->name('tournees.index');
        Route::get('tournees/{tournee}', [LivreurTourneeController::class, 'show'])->name('tournees.show');
        Route::post('tournees/{tournee}/demarrer', [LivreurTourneeController::class, 'demarrer'])->name('tournees.demarrer');
        Route::post('tournees/{tournee}/terminer', [LivreurTourneeController::class, 'terminer'])->name('tournees.terminer');
        Route::post('tournees/{tournee}/colis/{colis}/livrer', [LivreurTourneeController::class, 'livrer'])->name('tournees.colis.livrer');
        Route::post('tournees/{tournee}/colis/{colis}/echec', [LivreurTourneeController::class, 'echec'])->name('tournees.colis.echec');
        Route::post('commandes/{commande}/paiement', [PaiementController::class, 'store'])->name('commandes.paiement.store');
    });

require __DIR__.'/auth.php';