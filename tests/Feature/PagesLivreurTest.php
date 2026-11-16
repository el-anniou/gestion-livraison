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
        $livreur = Livreur::factory()->create();
        $tournee = $this->tourneeEnCours($livreur, 2);

        $this->actingAs($livreur->user)
            ->get(route('livreur.tournees.show', $tournee))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Livreur/Tournees/Show')
                ->has('colis', 2)
                ->where('colis.0.a_traiter', true)
                ->where('droits.restants', 2)
                ->where('droits.terminer', false)
                ->where('droits.demarrer', false));

        // Une fois les deux colis traités, la tournée peut être terminée
        foreach ($tournee->colis as $colis) {
            $this->actingAs($livreur->user)->post(
                route('livreur.tournees.colis.livrer', [$tournee, $colis]),
                ['nom_receptionnaire' => 'Mme Rabe']
            );
        }

        $this->actingAs($livreur->user)
            ->get(route('livreur.tournees.show', $tournee))
            ->assertInertia(fn (Assert $page) => $page
                ->where('droits.restants', 0)
                ->where('droits.terminer', true)
                ->where('colis.0.a_traiter', false)
                ->where('colis.0.resultat.issue', 'SUCCES'));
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