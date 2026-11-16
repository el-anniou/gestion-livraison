<?php

namespace Tests\Feature;

use App\Enums\ColisStatut;
use App\Enums\CommandeStatut;
use App\Enums\TourneeStatut;
use App\Models\Colis;
use App\Models\Commande;
use App\Models\Livreur;
use App\Models\Tournee;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MesTourneesTest extends TestCase
{
    use RefreshDatabase;

    private Livreur $livreur;

    protected function setUp(): void
    {
        parent::setUp();
        $this->livreur = Livreur::factory()->create();
    }

    private function tournee(TourneeStatut $statut, int $jours = 1, ?Livreur $livreur = null): Tournee
    {
        return Tournee::factory()->create([
            'livreur_id' => ($livreur ?? $this->livreur)->id,
            'statut' => $statut,
            'date_tournee' => now()->addDays($jours)->toDateString(),
        ]);
    }

    private function liste(): array
    {
        return collect($this->actingAs($this->livreur->user)->get(route('livreur.tournees.index'))->viewData('page')['props']['tournees']['data'])
            ->pluck('reference')->all();
    }

    public function test_mes_tournees_ne_montre_que_les_tournees_a_effectuer(): void
    {
        $planifiee = $this->tournee(TourneeStatut::PLANIFIEE, 2);
        $enCours = $this->tournee(TourneeStatut::EN_COURS, 0);
        $this->tournee(TourneeStatut::TERMINEE, -3);
        $this->tournee(TourneeStatut::ANNULEE, 4);
        $this->tournee(TourneeStatut::PLANIFIEE, 1, Livreur::factory()->create()); // celle d'un autre livreur

        // La tournée en cours d'abord, puis les planifiées
        $this->assertSame([$enCours->reference, $planifiee->reference], $this->liste());
    }

    public function test_quand_tout_est_termine_la_liste_est_vide(): void
    {
        $this->tournee(TourneeStatut::TERMINEE, -1);
        $this->tournee(TourneeStatut::TERMINEE, -2);

        $this->assertSame([], $this->liste());
    }

    public function test_une_tournee_terminee_disparait_de_la_liste_des_la_fin(): void
    {
        $tournee = $this->tournee(TourneeStatut::EN_COURS, 0);
        $this->assertSame([$tournee->reference], $this->liste());

        // Mise à jour directe en base : le statut n'est pas modifiable en masse sur le modèle
        DB::table('tournees')->where('id', $tournee->id)->update(['statut' => TourneeStatut::TERMINEE->value]);

        $this->assertSame([], $this->liste());
    }

    public function test_la_fiche_propose_demarrer_sans_condition_de_date_si_elle_contient_des_colis(): void
    {
        $avecColis = $this->tournee(TourneeStatut::PLANIFIEE, 5);
        $commande = Commande::factory()->create(['statut' => CommandeStatut::EN_PREPARATION]);
        $avecColis->colis()->attach(Colis::factory()->statut(ColisStatut::ARRIVE_AGENCE)->create(['commande_id' => $commande->id])->id);

        $vide = $this->tournee(TourneeStatut::PLANIFIEE, 6);

        $droits = fn (Tournee $t) => $this->actingAs($this->livreur->user)
            ->get(route('livreur.tournees.show', $t))->viewData('page')['props']['droits'];

        $this->assertTrue($droits($avecColis)['demarrer']);
        $this->assertFalse($droits($avecColis)['demarrage_differe']);
        $this->assertFalse($droits($vide)['demarrer']);
    }
}