<?php

namespace Tests\Feature;

use App\Models\Colis;
use App\Models\Commande;
use App\Models\Tournee;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RelationsEloquentTest extends TestCase
{
    use RefreshDatabase;

    public function test_une_commande_contient_plusieurs_colis_avec_references_automatiques(): void
    {
        $commande = Commande::factory()
            ->has(Colis::factory()->count(3), 'colis')
            ->create();

        $this->assertCount(3, $commande->colis);
        $this->assertMatchesRegularExpression('/^CMD-\d{4}-\d{5}$/', $commande->reference);
        $this->assertMatchesRegularExpression('/^COL-\d{4}-\d{5}$/', $commande->colis->first()->reference);
        $this->assertSame(3, $commande->colis->pluck('reference')->unique()->count());
    }

    public function test_un_client_retrouve_ses_colis_a_travers_ses_commandes(): void
    {
        $commande = Commande::factory()
            ->has(Colis::factory()->count(2), 'colis')
            ->create();

        $this->assertCount(2, $commande->client->colis);
    }

    public function test_un_colis_est_relie_a_une_tournee_avec_un_ordre_de_passage(): void
    {
        $colis = Colis::factory()->create();
        $tournee = Tournee::factory()->create();

        $tournee->colis()->attach($colis->id, ['ordre' => 1]);

        $this->assertSame(1, $tournee->colis()->first()->pivot->ordre);
        $this->assertTrue($colis->tournees()->get()->contains($tournee));
    }

    /** RM04 : la base refuse deux fois le même colis dans la même tournée. */
    public function test_la_base_refuse_un_colis_en_double_dans_une_tournee(): void
    {
        $colis = Colis::factory()->create();
        $tournee = Tournee::factory()->create();

        $tournee->colis()->attach($colis->id);

        $this->expectException(QueryException::class);
        $tournee->colis()->attach($colis->id);
    }
}