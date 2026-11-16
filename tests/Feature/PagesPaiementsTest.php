<?php

namespace Tests\Feature;

use App\Enums\ColisStatut;
use App\Enums\CommandeStatut;
use App\Enums\ModePaiement;
use App\Enums\TourneeStatut;
use App\Models\Client;
use App\Models\Colis;
use App\Models\Commande;
use App\Models\Livraison;
use App\Models\Livreur;
use App\Models\Paiement;
use App\Models\Tournee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PagesPaiementsTest extends TestCase
{
    use RefreshDatabase;

    /** @return array{0: Commande, 1: Tournee} */
    private function commandeLivree(Livreur $livreur, int $montant = 15000): array
    {
        $commande = Commande::factory()->create(['statut' => CommandeStatut::LIVREE, 'montant' => $montant]);
        $colis = Colis::factory()->statut(ColisStatut::LIVRE)->create(['commande_id' => $commande->id]);
        $tournee = Tournee::factory()->create(['livreur_id' => $livreur->id, 'statut' => TourneeStatut::TERMINEE]);
        $tournee->colis()->attach($colis->id, ['ordre' => 1]);
        Livraison::factory()->create(['colis_id' => $colis->id, 'tournee_id' => $tournee->id]);

        return [$commande, $tournee];
    }

        public function test_la_liste_des_paiements_se_filtre_et_donne_le_total_encaisse(): void
    {
        $agent = User::factory()->agent()->create();
        $livreur = Livreur::factory()->create();

        // Tous les champs sur lesquels le test filtre sont fixés : aucun tirage aléatoire
        Paiement::factory()->create(['montant' => 5000, 'mode_paiement' => ModePaiement::CARTE, 'saisi_par' => $livreur->user_id]);
        Paiement::factory()->create(['montant' => 7000, 'mode_paiement' => ModePaiement::ESPECES]);
        Paiement::factory()->annule()->create(['montant' => 9000, 'mode_paiement' => ModePaiement::MOBILE_MONEY]);

        $this->actingAs($agent)
            ->get(route('paiements.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Paiements/Index')
                ->has('paiements.data', 3)
                ->where('total', 12000));   // les paiements annulés ne comptent pas

        $this->actingAs($agent)
            ->get(route('paiements.index', ['mode' => 'CARTE']))
            ->assertInertia(fn (Assert $page) => $page->has('paiements.data', 1)->where('total', 5000));

        $this->actingAs($agent)
            ->get(route('paiements.index', ['livreur' => $livreur->id]))
            ->assertInertia(fn (Assert $page) => $page->has('paiements.data', 1));

        $this->actingAs($agent)
            ->get(route('paiements.index', ['statut' => 'ANNULE']))
            ->assertInertia(fn (Assert $page) => $page->has('paiements.data', 1)->where('total', 0));
    }

    public function test_un_client_ne_voit_que_ses_paiements(): void
    {
        $moi = Client::factory()->create();

        Paiement::factory()->create([
            'commande_id' => Commande::factory()->create(['client_id' => $moi->id, 'montant' => 5000]),
            'montant' => 5000,
        ]);
        Paiement::factory()->count(2)->create();

        $this->actingAs($moi->user)
            ->get(route('paiements.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->has('paiements.data', 1)
                ->where('paiements.data.0.peut_annuler', false)
                ->where('personnel', false));
    }

    public function test_la_fiche_commande_indique_qui_peut_enregistrer_un_paiement(): void
    {
        [$commande] = $this->commandeLivree(Livreur::factory()->create());

        foreach ([User::factory()->administrateur()->create(), User::factory()->agent()->create()] as $personnel) {
            $this->actingAs($personnel)
                ->get(route('commandes.show', $commande))
                ->assertInertia(fn (Assert $page) => $page
                    ->where('droits.encaisser', true)
                    ->where('reglement.valeur', 'NON_PAYEE')
                    ->has('modes', 4));
        }

        $this->actingAs($commande->client->user)
            ->get(route('commandes.show', $commande))
            ->assertInertia(fn (Assert $page) => $page->where('droits.encaisser', false));

        // Commande pas encore prise en charge : rien à enregistrer
        $enAttente = Commande::factory()->create(['statut' => CommandeStatut::EN_ATTENTE]);
        $this->actingAs(User::factory()->agent()->create())
            ->get(route('commandes.show', $enAttente))
            ->assertInertia(fn (Assert $page) => $page->where('droits.encaisser', false));
    }

    public function test_la_fiche_commande_affiche_les_paiements_et_leur_annulation(): void
    {
        $agent = User::factory()->agent()->create();
        [$commande] = $this->commandeLivree(Livreur::factory()->create());

        $paiement = Paiement::factory()->create(['commande_id' => $commande->id, 'montant' => $commande->montant]);

        $this->actingAs($agent)
            ->post(route('paiements.annuler', $paiement), ['motif_annulation' => 'Paiement saisi sur la mauvaise commande']);

        $this->actingAs($agent)
            ->get(route('commandes.show', $commande))
            ->assertInertia(fn (Assert $page) => $page
                ->has('paiements', 1)
                ->where('paiements.0.statut', 'ANNULE')
                ->where('paiements.0.annulation.motif', 'Paiement saisi sur la mauvaise commande')
                ->where('paiements.0.peut_annuler', false));
    }

     public function test_une_commande_deja_payee_a_l_agence_n_est_pas_a_encaisser_par_le_livreur(): void
    {
        $livreur = Livreur::factory()->create();
        [$commande, $tournee] = $this->commandeLivree($livreur, 15000);

        $this->actingAs(User::factory()->agent()->create())
            ->post(route('commandes.paiements.store', $commande), ['montant' => 15000, 'mode_paiement' => 'ESPECES'])
            ->assertSessionHasNoErrors();

        $this->actingAs($livreur->user)
            ->get(route('livreur.tournees.show', $tournee))
            ->assertInertia(fn (Assert $page) => $page
                ->where('commandes.0.a_encaisser', false)
                ->where('commandes.0.paiement.statut', 'PAYE'));
    }

    public function test_une_livraison_partielle_peut_deja_etre_encaissee(): void
    {
        $livreur = Livreur::factory()->create();
        [$commande, $tournee] = $this->commandeLivree($livreur, 15000);
        $commande->forceFill(['statut' => CommandeStatut::EN_LIVRAISON])->save();

        $this->actingAs($livreur->user)
            ->get(route('livreur.tournees.show', $tournee))
            ->assertInertia(fn (Assert $page) => $page->where('commandes.0.a_encaisser', true));
    }

    public function test_une_commande_non_prise_en_charge_n_est_pas_a_encaisser(): void
    {
        $livreur = Livreur::factory()->create();
        [$commande, $tournee] = $this->commandeLivree($livreur);
        $commande->forceFill(['statut' => CommandeStatut::CONFIRMEE])->save();

        $this->actingAs($livreur->user)
            ->get(route('livreur.tournees.show', $tournee))
            ->assertInertia(fn (Assert $page) => $page->where('commandes.0.a_encaisser', false));
    }
}