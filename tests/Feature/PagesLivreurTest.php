<?php

namespace Tests\Feature;

use App\Enums\ColisStatut;
use App\Enums\CommandeStatut;
use App\Enums\TourneeStatut;
use App\Models\Client;
use App\Models\Colis;
use App\Models\Commande;
use App\Models\Livreur;
use App\Models\Tournee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PagesLivreurTest extends TestCase
{
    use RefreshDatabase;

    private function tourneeEnCours(Livreur $livreur, int $nbColis): Tournee
    {
        $tournee = Tournee::factory()->create([
            'livreur_id' => $livreur->id,
            'date_tournee' => now()->toDateString(),
            'statut' => TourneeStatut::EN_COURS,
        ]);

        for ($i = 1; $i <= $nbColis; $i++) {
            $commande = Commande::factory()->create(['statut' => CommandeStatut::EN_LIVRAISON]);
            $colis = Colis::factory()->statut(ColisStatut::EN_LIVRAISON)->create(['commande_id' => $commande->id]);
            $tournee->colis()->attach($colis->id, ['ordre' => $i]);
        }

        return $tournee;
    }

    public function test_le_detail_d_une_tournee_indique_les_colis_a_traiter_et_les_droits(): void
    {
        $livreur = \App\Models\Livreur::factory()->create();
        $commande = \App\Models\Commande::factory()->create(['statut' => \App\Enums\CommandeStatut::EN_LIVRAISON, 'montant' => 9000]);
        \App\Models\Paiement::factory()->create(['commande_id' => $commande->id, 'montant' => 9000]); // déjà payée : n'empêche pas de terminer

        $livre = \App\Models\Colis::factory()->statut(\App\Enums\ColisStatut::LIVRE)->create(['commande_id' => $commande->id]);
        $aLivrer = \App\Models\Colis::factory()->statut(\App\Enums\ColisStatut::EN_LIVRAISON)->create(['commande_id' => $commande->id]);
        $tournee = \App\Models\Tournee::factory()->create([
            'livreur_id' => $livreur->id,
            'statut' => \App\Enums\TourneeStatut::EN_COURS,
            'date_tournee' => now()->toDateString(),
        ]);
        $tournee->colis()->attach([$livre->id => ['ordre' => 1], $aLivrer->id => ['ordre' => 2]]);

        $this->actingAs($livreur->user)
            ->get(route('livreur.tournees.show', $tournee))
            ->assertInertia(fn (\Inertia\Testing\AssertableInertia $page) => $page
                ->component('Livreur/Tournees/Show')
                ->has('colis', 2)
                ->where('colis.0.a_traiter', false)
                ->where('colis.1.a_traiter', true)
                ->where('droits.restants', 1)
                ->where('droits.terminer', false)
                ->where('droits.a_encaisser_refs', []));

        // Le dernier colis livré : tout est traité, et la commande est déjà payée
        $aLivrer->forceFill(['statut' => \App\Enums\ColisStatut::LIVRE])->save();

        $this->actingAs($livreur->user)
            ->get(route('livreur.tournees.show', $tournee))
            ->assertInertia(fn (\Inertia\Testing\AssertableInertia $page) => $page
                ->where('droits.restants', 0)
                ->where('droits.terminer', true));
    }

        public function test_les_actions_de_chaque_colis_sont_dans_la_commande(): void
    {
        $agent = User::factory()->agent()->create();
        $commande = Commande::factory()->create(['statut' => CommandeStatut::CONFIRMEE]);
        Colis::factory()->count(2)->create(['commande_id' => $commande->id]);

        $this->actingAs($agent)
            ->get(route('commandes.show', $commande))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Commandes/Show')
                ->has('colis', 2)
                ->where('colis.0.droits.avancer', true)
                ->where('colis.0.droits.etape_suivante', 'Pris en charge')
                ->where('colis.0.droits.modifier', true)
                ->where('colis.0.droits.annuler', true)
                ->where('colis.0.droits.supprimer', true));

        // Le client propriétaire voit ses colis, sans aucune action
        $this->actingAs($commande->client->user)
            ->get(route('commandes.show', $commande))
            ->assertInertia(fn (Assert $page) => $page
                ->where('colis.0.droits.avancer', false)
                ->where('colis.0.droits.modifier', false)
                ->where('colis.0.droits.annuler', false)
                ->where('colis.0.droits.supprimer', false));
    }

    public function test_la_fiche_d_un_colis_est_en_lecture_seule(): void
    {
        $agent = User::factory()->agent()->create();
        $commande = Commande::factory()->create(['statut' => CommandeStatut::CONFIRMEE]);
        $colis = Colis::factory()->create(['commande_id' => $commande->id]);

        $this->actingAs($agent)
            ->get(route('colis.show', $colis))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Colis/Show')
                ->missing('droits')
                ->where('commande.reference', $commande->reference));
    }
}