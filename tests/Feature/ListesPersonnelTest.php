<?php

namespace Tests\Feature;

use App\Enums\ColisStatut;
use App\Enums\CommandeStatut;
use App\Models\Colis;
use App\Models\Commande;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ListesPersonnelTest extends TestCase
{
    use RefreshDatabase;

    private User $agent;

    protected function setUp(): void
    {
        parent::setUp();
        $this->agent = User::factory()->agent()->create();
    }

    private function suivi(array $filtre = []): array
    {
        return $this->actingAs($this->agent)->get(route('colis.index', $filtre))->viewData('page')['props'];
    }

    public function test_les_onglets_du_suivi_distinguent_les_echecs_et_les_livres(): void
    {
        $cree = Colis::factory()->statut(ColisStatut::CREE)->create();
        $enLivraison = Colis::factory()->statut(ColisStatut::EN_LIVRAISON)->create();
        $echec = Colis::factory()->statut(ColisStatut::ECHEC_LIVRAISON)->create();
        $livre = Colis::factory()->statut(ColisStatut::LIVRE)->create();
        $annule = Colis::factory()->statut(ColisStatut::ANNULE)->create();

        $references = fn (string $onglet) => collect($this->suivi(['onglet' => $onglet])['colis']['data'])->pluck('reference')->all();

        $this->assertEqualsCanonicalizing([$cree->reference, $enLivraison->reference], $references('en_cours'));
        $this->assertSame([$echec->reference], $references('echecs'));
        $this->assertSame([$livre->reference], $references('livres'));
        $this->assertSame([$annule->reference], $references('annules'));

        // Les compteurs portent sur tous les colis, quel que soit l'onglet affiché
        $this->assertSame(
            ['tous' => 5, 'en_cours' => 2, 'echecs' => 1, 'livres' => 1, 'annules' => 1],
            $this->suivi(['onglet' => 'echecs'])['compteurs']
        );
    }

    public function test_un_onglet_inconnu_est_refuse_et_le_suivi_reste_reserve_au_personnel(): void
    {
        $this->actingAs($this->agent)->get(route('colis.index', ['onglet' => 'inconnu']))->assertSessionHasErrors('onglet');

        foreach (['client', 'livreur'] as $role) {
            $this->actingAs(User::factory()->{$role}()->create())->get(route('colis.index'))->assertForbidden();
        }
    }

    public function test_la_liste_des_commandes_donne_le_nombre_a_affecter_au_personnel_seulement(): void
    {
        $commande = Commande::factory()->create(['statut' => CommandeStatut::EN_PREPARATION]);
        Colis::factory()->statut(ColisStatut::ARRIVE_AGENCE)->create(['commande_id' => $commande->id]);

        $props = $this->actingAs($this->agent)->get(route('commandes.index'))->viewData('page')['props'];
        $this->assertSame(1, $props['a_affecter_total']);

        $propsClient = $this->actingAs($commande->client->user)->get(route('commandes.index'))->viewData('page')['props'];
        $this->assertNull($propsClient['a_affecter_total']);
    }
}