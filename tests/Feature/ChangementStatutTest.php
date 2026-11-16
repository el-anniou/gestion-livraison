<?php

namespace Tests\Feature;

use App\Enums\ColisStatut;
use App\Enums\CommandeStatut;
use App\Enums\TourneeStatut;
use App\Models\Colis;
use App\Models\Commande;
use App\Models\Tournee;
use App\Models\User;
use App\Services\ChangementStatutService;
use App\Services\CommandeStatutService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ChangementStatutTest extends TestCase
{
    use RefreshDatabase;
    use \Tests\Concerns\AvecGrilleTarifaire;

    private ChangementStatutService $service;

    private User $agent;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(ChangementStatutService::class);
        $this->agent = User::factory()->agent()->create();
    }

    private function colis(ColisStatut $statut, CommandeStatut $commande = CommandeStatut::CONFIRMEE): Colis
    {
        $cmd = Commande::factory()->create(['statut' => $commande]);

        return Colis::factory()->statut($statut)->create(['commande_id' => $cmd->id]);
    }

    /** Cas de test n° 9 du cahier des charges : l'historique s'enregistre automatiquement. */
    public function test_un_changement_de_statut_est_enregistre_dans_l_historique(): void
    {
        $colis = $this->colis(ColisStatut::CREE);

        $this->actingAs($this->agent)->post(route('colis.avancer', $colis))->assertSessionHasNoErrors();

        $this->assertSame(ColisStatut::PRIS_EN_CHARGE, $colis->fresh()->statut);
        $this->assertDatabaseHas('historique_statuts', [
            'colis_id' => $colis->id,
            'ancien_statut' => 'CREE',
            'nouveau_statut' => 'PRIS_EN_CHARGE',
            'user_id' => $this->agent->id,
        ]);
    }

    /** Cas de test n° 10 du cahier des charges : un colis livré ne revient jamais en arrière. */
    public function test_un_colis_livre_ne_peut_jamais_changer_de_statut(): void
    {
        $colis = $this->colis(ColisStatut::LIVRE);

        foreach (ColisStatut::cases() as $cible) {
            try {
                $this->service->changer($colis, $cible, $this->agent);
                $this->fail("LIVRE vers {$cible->value} aurait dû être refusé.");
            } catch (ValidationException) {
                // attendu
            }
        }

        $this->assertSame(ColisStatut::LIVRE, $colis->fresh()->statut);
        $this->assertDatabaseCount('historique_statuts', 0);
    }

    public function test_toute_transition_hors_matrice_est_refusee_sans_laisser_de_trace(): void
    {
        $commande = Commande::factory()->create(['statut' => CommandeStatut::CONFIRMEE]);

        foreach (ColisStatut::cases() as $depart) {
            foreach (ColisStatut::cases() as $cible) {
                if ($depart->peutPasserA($cible)) {
                    continue;
                }

                $colis = Colis::factory()->statut($depart)->create(['commande_id' => $commande->id]);

                try {
                    $this->service->changer($colis, $cible, $this->agent);
                    $this->fail("{$depart->value} vers {$cible->value} aurait dû être refusé.");
                } catch (ValidationException) {
                    // attendu
                }

                $this->assertSame($depart, $colis->fresh()->statut);
            }
        }

        $this->assertDatabaseCount('historique_statuts', 0);
    }

    public function test_toute_transition_de_la_matrice_est_appliquee_et_historisee(): void
    {
        foreach (ColisStatut::cases() as $depart) {
            foreach ($depart->transitionsAutorisees() as $cible) {
                $colis = $this->colis($depart, CommandeStatut::EN_LIVRAISON);

                $this->service->changer($colis, $cible, $this->agent);

                $this->assertSame($cible, $colis->fresh()->statut);
                $this->assertDatabaseHas('historique_statuts', [
                    'colis_id' => $colis->id,
                    'ancien_statut' => $depart->value,
                    'nouveau_statut' => $cible->value,
                ]);
            }
        }
    }

    public function test_un_colis_n_avance_que_si_la_commande_est_confirmee(): void
    {
        $enAttente = $this->colis(ColisStatut::CREE, CommandeStatut::EN_ATTENTE);

        $this->actingAs($this->agent)->post(route('colis.avancer', $enAttente))->assertSessionHasErrors('colis');

        $this->assertSame(ColisStatut::CREE, $enAttente->fresh()->statut);
    }

    public function test_le_personnel_ne_peut_pas_poser_un_statut_de_livraison_a_la_main(): void
    {
        // Arrivé à l'agence : il n'y a plus d'étape d'agence à franchir, la suite revient au livreur
        $colis = $this->colis(ColisStatut::ARRIVE_AGENCE, CommandeStatut::EN_PREPARATION);

        $this->actingAs($this->agent)->post(route('colis.avancer', $colis))->assertSessionHasErrors('colis');

        $this->assertSame(ColisStatut::ARRIVE_AGENCE, $colis->fresh()->statut);
    }

    public function test_avancer_un_colis_fait_passer_la_commande_en_preparation(): void
    {
        $colis = $this->colis(ColisStatut::CREE, CommandeStatut::CONFIRMEE);

        $this->actingAs($this->agent)->post(route('colis.avancer', $colis));

        $this->assertSame(CommandeStatut::EN_PREPARATION, $colis->commande->fresh()->statut);
    }

    public function test_un_client_ne_peut_pas_faire_avancer_ni_annuler_un_colis(): void
    {
        $colis = $this->colis(ColisStatut::CREE);
        $client = $colis->commande->client->user;

        $this->actingAs($client)->post(route('colis.avancer', $colis))->assertForbidden();
        $this->actingAs($client)->post(route('colis.annuler', $colis))->assertForbidden();
    }

    #[DataProvider('casDeDerivation')]
    public function test_le_statut_de_la_commande_derive_de_ses_colis(CommandeStatut $depart, array $colis, CommandeStatut $attendu): void
    {
        $commande = Commande::factory()->create(['statut' => $depart]);

        foreach ($colis as $statut) {
            Colis::factory()->statut($statut)->create(['commande_id' => $commande->id]);
        }

        app(CommandeStatutService::class)->recalculer($commande);

        $this->assertSame($attendu, $commande->fresh()->statut);
    }

    public static function casDeDerivation(): array
    {
        return [
            'tous livrés' => [CommandeStatut::EN_LIVRAISON, [ColisStatut::LIVRE, ColisStatut::LIVRE], CommandeStatut::LIVREE],
            'livrés, annulés ignorés' => [CommandeStatut::EN_LIVRAISON, [ColisStatut::LIVRE, ColisStatut::ANNULE], CommandeStatut::LIVREE],
            'livraison partielle' => [CommandeStatut::EN_PREPARATION, [ColisStatut::LIVRE, ColisStatut::ARRIVE_AGENCE], CommandeStatut::EN_LIVRAISON],
            'colis en livraison' => [CommandeStatut::EN_PREPARATION, [ColisStatut::EN_LIVRAISON, ColisStatut::ARRIVE_AGENCE], CommandeStatut::EN_LIVRAISON],
            'échec de livraison' => [CommandeStatut::EN_PREPARATION, [ColisStatut::ECHEC_LIVRAISON], CommandeStatut::EN_PREPARATION],
            'colis à l\'agence' => [CommandeStatut::CONFIRMEE, [ColisStatut::ARRIVE_AGENCE, ColisStatut::ARRIVE_AGENCE], CommandeStatut::EN_PREPARATION],
            'créé et pris en charge' => [CommandeStatut::CONFIRMEE, [ColisStatut::CREE, ColisStatut::PRIS_EN_CHARGE], CommandeStatut::EN_PREPARATION],
            'tous créés' => [CommandeStatut::CONFIRMEE, [ColisStatut::CREE, ColisStatut::CREE], CommandeStatut::CONFIRMEE],
            'tous annulés' => [CommandeStatut::CONFIRMEE, [ColisStatut::ANNULE, ColisStatut::ANNULE], CommandeStatut::ANNULEE],
            'en attente reste en attente' => [CommandeStatut::EN_ATTENTE, [ColisStatut::PRIS_EN_CHARGE], CommandeStatut::EN_ATTENTE],
            'annulée reste annulée' => [CommandeStatut::ANNULEE, [ColisStatut::CREE], CommandeStatut::ANNULEE],
            'commande sans colis' => [CommandeStatut::CONFIRMEE, [], CommandeStatut::CONFIRMEE],
        ];
    }

    public function test_un_colis_isole_peut_etre_annule_et_le_montant_est_recalcule(): void
    {
        $commande = Commande::factory()->has(Colis::factory()->count(2), 'colis')
            ->create(['statut' => CommandeStatut::CONFIRMEE, 'montant' => 999999]);
        $colis = $commande->colis->first();

        $this->actingAs($this->agent)->post(route('colis.annuler', $colis))->assertSessionHasNoErrors();

        $this->assertSame(ColisStatut::ANNULE, $colis->fresh()->statut);
        $this->assertDatabaseHas('historique_statuts', [
            'colis_id' => $colis->id, 'ancien_statut' => 'CREE', 'nouveau_statut' => 'ANNULE', 'user_id' => $this->agent->id,
        ]);
        $this->assertNotSame(999999, $commande->fresh()->montant);
        $this->assertSame(CommandeStatut::CONFIRMEE, $commande->fresh()->statut);
    }

    public function test_annuler_le_dernier_colis_annule_la_commande(): void
    {
        $agent = \App\Models\User::factory()->agent()->create();
        $commande = \App\Models\Commande::factory()->create(['statut' => \App\Enums\CommandeStatut::CONFIRMEE, 'montant' => 7000]);
        $premier = \App\Models\Colis::factory()->statut(\App\Enums\ColisStatut::CREE)->create(['commande_id' => $commande->id]);
        $dernier = \App\Models\Colis::factory()->statut(\App\Enums\ColisStatut::CREE)->create(['commande_id' => $commande->id]);

        // Un colis annulé sur deux : la commande reste
        $this->actingAs($agent)->post(route('colis.annuler', $premier))->assertSessionHasNoErrors();
        $this->assertSame(\App\Enums\ColisStatut::ANNULE, $premier->fresh()->statut);
        $this->assertModelExists($commande);

        // Le dernier colis annulé annule la commande : elle est supprimée avec tous ses colis
        $this->actingAs($agent)->post(route('colis.annuler', $dernier))->assertSessionHasNoErrors();
        $this->assertModelMissing($commande);
        $this->assertModelMissing($premier);
        $this->assertModelMissing($dernier);
    }

    public function test_un_colis_dans_une_tournee_active_ne_peut_pas_etre_annule(): void
    {
        $agent = \App\Models\User::factory()->agent()->create();
        $commande = \App\Models\Commande::factory()->create(['statut' => \App\Enums\CommandeStatut::CONFIRMEE, 'montant' => 7000]);
        $colis = \App\Models\Colis::factory()->statut(\App\Enums\ColisStatut::CREE)->create(['commande_id' => $commande->id]);
        $tournee = \App\Models\Tournee::factory()->create([
            'statut' => \App\Enums\TourneeStatut::PLANIFIEE,
            'date_tournee' => now()->addDay()->toDateString(),
        ]);
        $tournee->colis()->attach($colis->id, ['ordre' => 1]);

        // Tant que le colis est dans une tournée active, son annulation est refusée
        $this->actingAs($agent)->post(route('colis.annuler', $colis))->assertSessionHasErrors();
        $this->assertSame(\App\Enums\ColisStatut::CREE, $colis->fresh()->statut);
        $this->assertModelExists($commande);

        // Sorti de la tournée, il peut être annulé : la commande (un seul colis) est alors supprimée
        $tournee->colis()->detach($colis->id);
        $this->actingAs($agent)->post(route('colis.annuler', $colis))->assertSessionHasNoErrors();
        $this->assertModelMissing($commande);
        $this->assertModelMissing($colis);
    }

    public function test_un_colis_en_livraison_ou_livre_ne_peut_pas_etre_annule(): void
    {
        foreach ([ColisStatut::EN_LIVRAISON, ColisStatut::LIVRE] as $statut) {
            $colis = $this->colis($statut, CommandeStatut::EN_LIVRAISON);

            $this->actingAs($this->agent)->post(route('colis.annuler', $colis))->assertSessionHasErrors('colis');
            $this->assertSame($statut, $colis->fresh()->statut);
        }
    }
}
