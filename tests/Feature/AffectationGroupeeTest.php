<?php

namespace Tests\Feature;

use App\Enums\ColisStatut;
use App\Enums\CommandeStatut;
use App\Enums\TourneeStatut;
use App\Models\Colis;
use App\Models\Commande;
use App\Models\Livreur;
use App\Models\Tournee;
use App\Models\User;
use App\Models\Zone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AffectationGroupeeTest extends TestCase
{
    use RefreshDatabase;

    private User $agent;

    protected function setUp(): void
    {
        parent::setUp();
        $this->agent = User::factory()->agent()->create();
    }

    private function demain(): string
    {
        return now()->addDay()->toDateString();
    }

    private function commandeAffectable(int $nbColis = 1, array $commande = []): Commande
    {
        $cmd = Commande::factory()->create(array_merge(['statut' => CommandeStatut::EN_PREPARATION], $commande));
        Colis::factory()->count($nbColis)->statut(ColisStatut::ARRIVE_AGENCE)->create(['commande_id' => $cmd->id]);

        return $cmd->load('colis');
    }

    private function nouvelle(array $commandes, Livreur $livreur, array $surcharges = []): array
    {
        return array_merge([
            'commandes' => collect($commandes)->pluck('id')->all(),
            'mode' => 'nouvelle',
            'livreur_id' => $livreur->id,
            'date_tournee' => $this->demain(),
            'heure_depart' => '08:00',
            'heure_fin' => '12:00',
        ], $surcharges);
    }

    private function props(array $requete = []): array
    {
        return $this->actingAs($this->agent)
            ->get(route('gestion.affectation.index', $requete))
            ->viewData('page')['props'];
    }

    // ---------- La page ----------

    public function test_la_page_ne_propose_que_les_commandes_pretes_a_partir(): void
    {
        $prete = $this->commandeAffectable(2);

        // Pas prête : un colis est encore en transit
        $incomplete = Commande::factory()->create(['statut' => CommandeStatut::EN_PREPARATION]);
        Colis::factory()->statut(ColisStatut::ARRIVE_AGENCE)->create(['commande_id' => $incomplete->id]);
        Colis::factory()->statut(ColisStatut::EN_TRANSIT)->create(['commande_id' => $incomplete->id]);

        // Sans colis, annulée, ou déjà dans une tournée active
        Commande::factory()->create(['statut' => CommandeStatut::CONFIRMEE, 'montant' => 0]);
        $this->commandeAffectable(1, ['statut' => CommandeStatut::ANNULEE]);
        $dansUneTournee = $this->commandeAffectable(1);
        Tournee::factory()->create(['statut' => TourneeStatut::PLANIFIEE])->colis()->attach($dansUneTournee->colis->pluck('id')->all());

        $commandes = $this->props()['commandes'];

        $this->assertCount(1, $commandes);
        $this->assertSame($prete->reference, $commandes[0]['reference']);
        $this->assertSame(2, $commandes[0]['nb_colis']);
    }

    public function test_le_filtre_par_zone_restreint_la_liste(): void
    {
        $zone = Zone::factory()->create();
        $this->commandeAffectable(1);
        $dansLaZone = $this->commandeAffectable(1, ['zone_id' => $zone->id]);

        $commandes = $this->props(['zone' => $zone->id])['commandes'];

        $this->assertCount(1, $commandes);
        $this->assertSame($dansLaZone->reference, $commandes[0]['reference']);
    }

    public function test_les_tournees_proposees_sont_planifiees_a_venir_et_d_un_livreur_actif(): void
    {
        $bonne = Tournee::factory()->create(['statut' => TourneeStatut::PLANIFIEE, 'date_tournee' => $this->demain()]);
        Tournee::factory()->create(['statut' => TourneeStatut::ANNULEE, 'date_tournee' => $this->demain()]);
        Tournee::factory()->create(['statut' => TourneeStatut::PLANIFIEE, 'date_tournee' => now()->subDay()->toDateString()]);
        Tournee::factory()->create([
            'statut' => TourneeStatut::PLANIFIEE,
            'date_tournee' => $this->demain(),
            'livreur_id' => Livreur::factory()->inactif()->create()->id,
        ]);

        $tournees = $this->props()['tournees'];

        $this->assertCount(1, $tournees);
        $this->assertSame($bonne->id, $tournees[0]['id']);
    }

    // ---------- Tournée existante ----------

    public function test_les_commandes_sont_affectees_a_une_tournee_existante(): void
    {
        $tournee = Tournee::factory()->create(['statut' => TourneeStatut::PLANIFIEE, 'date_tournee' => $this->demain()]);
        $a = $this->commandeAffectable(2);
        $b = $this->commandeAffectable(1);

        $this->actingAs($this->agent)
            ->post(route('gestion.affectation.store'), [
                'commandes' => [$a->id, $b->id], 'mode' => 'existante', 'tournee_id' => $tournee->id,
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('gestion.tournees.show', $tournee));

        $this->assertSame(3, $tournee->colis()->count());
    }

    public function test_une_tournee_non_planifiee_est_refusee(): void
    {
        $enCours = Tournee::factory()->create(['statut' => TourneeStatut::EN_COURS]);

        $this->actingAs($this->agent)
            ->post(route('gestion.affectation.store'), [
                'commandes' => [$this->commandeAffectable()->id], 'mode' => 'existante', 'tournee_id' => $enCours->id,
            ])
            ->assertSessionHasErrors('tournee');

        $this->assertDatabaseCount('tournee_details', 0);
    }

    // ---------- Nouvelle tournée ----------

    public function test_une_nouvelle_tournee_est_creee_et_les_commandes_y_sont_affectees_en_une_operation(): void
    {
        $livreur = Livreur::factory()->create();
        $a = $this->commandeAffectable(2);
        $b = $this->commandeAffectable(1);

        $this->actingAs($this->agent)
            ->post(route('gestion.affectation.store'), $this->nouvelle([$a, $b], $livreur))
            ->assertSessionHasNoErrors();

        $tournee = Tournee::firstOrFail();

        $this->assertSame(TourneeStatut::PLANIFIEE, $tournee->statut);
        $this->assertSame($livreur->id, $tournee->livreur_id);
        $this->assertSame($this->agent->id, $tournee->cree_par);
        $this->assertSame('08:00:00', $tournee->heure_depart);
        $this->assertSame(3, $tournee->colis()->count());
    }

    /** Tout ou rien : une commande refusée empêche aussi la création de la tournée. */
    public function test_si_une_commande_est_refusee_la_tournee_n_est_pas_creee(): void
    {
        $livreur = Livreur::factory()->create();
        $bonne = $this->commandeAffectable(1);
        $incomplete = Commande::factory()->create(['statut' => CommandeStatut::EN_PREPARATION]);
        Colis::factory()->statut(ColisStatut::CREE)->create(['commande_id' => $incomplete->id]);

        $this->actingAs($this->agent)
            ->post(route('gestion.affectation.store'), $this->nouvelle([$bonne, $incomplete], $livreur))
            ->assertSessionHasErrors('commandes');

        $this->assertDatabaseCount('tournees', 0);
        $this->assertDatabaseCount('tournee_details', 0);
    }

    public function test_un_livreur_inactif_ou_indisponible_est_refuse_sans_creer_de_tournee(): void
    {
        $commande = $this->commandeAffectable();

        foreach ([Livreur::factory()->inactif()->create(), Livreur::factory()->indisponible()->create()] as $livreur) {
            $this->actingAs($this->agent)
                ->post(route('gestion.affectation.store'), $this->nouvelle([$commande], $livreur))
                ->assertSessionHasErrors('livreur_id');
        }

        $this->assertDatabaseCount('tournees', 0);
        $this->assertDatabaseCount('tournee_details', 0);
    }

    public function test_deux_tournees_qui_se_chevauchent_pour_le_meme_livreur_sont_refusees(): void
    {
        $livreur = Livreur::factory()->create();
        Tournee::factory()->create([
            'livreur_id' => $livreur->id, 'statut' => TourneeStatut::PLANIFIEE,
            'date_tournee' => $this->demain(), 'heure_depart' => '08:00:00', 'heure_fin' => '12:00:00',
        ]);

        $this->actingAs($this->agent)
            ->post(route('gestion.affectation.store'), $this->nouvelle([$this->commandeAffectable()], $livreur, ['heure_depart' => '10:00', 'heure_fin' => '14:00']))
            ->assertSessionHasErrors('heure_depart');

        $this->assertDatabaseCount('tournees', 1);
    }

    // ---------- Validation et accès ----------

    public function test_le_mode_conditionne_les_champs_obligatoires(): void
    {
        $commande = $this->commandeAffectable();

        $this->actingAs($this->agent)
            ->post(route('gestion.affectation.store'), ['commandes' => [$commande->id], 'mode' => 'existante'])
            ->assertSessionHasErrors('tournee_id');

        $this->actingAs($this->agent)
            ->post(route('gestion.affectation.store'), ['commandes' => [$commande->id], 'mode' => 'nouvelle'])
            ->assertSessionHasErrors(['livreur_id', 'date_tournee', 'heure_depart', 'heure_fin']);

        $this->actingAs($this->agent)
            ->post(route('gestion.affectation.store'), ['mode' => 'nouvelle'])
            ->assertSessionHasErrors('commandes');
    }

    public function test_les_clients_et_les_livreurs_n_ont_pas_acces_a_l_affectation(): void
    {
        foreach (['client', 'livreur'] as $role) {
            $acteur = User::factory()->{$role}()->create();

            $this->actingAs($acteur)->get(route('gestion.affectation.index'))->assertForbidden();
            $this->actingAs($acteur)->post(route('gestion.affectation.store'), [])->assertForbidden();
        }
    }

    public function test_la_page_presélectionne_la_tournee_demandee_et_compte_les_commandes_a_affecter(): void
    {
        $tournee = Tournee::factory()->create(['statut' => TourneeStatut::PLANIFIEE, 'date_tournee' => $this->demain()]);
        $this->commandeAffectable(1);
        $this->commandeAffectable(2);

        $props = $this->props(['tournee' => $tournee->id]);
        $this->assertSame($tournee->id, $props['tournee_preselection']);
        $this->assertSame(2, $props['a_affecter_total']);

        // Une tournée qui ne peut plus recevoir de commandes n'est pas présélectionnée
        $annulee = Tournee::factory()->create(['statut' => TourneeStatut::ANNULEE, 'date_tournee' => $this->demain()]);
        $this->assertNull($this->props(['tournee' => $annulee->id])['tournee_preselection']);

        // Le total de l'onglet ne dépend pas du filtre de zone
        $zone = Zone::factory()->create();
        $this->assertSame(2, $this->props(['zone' => $zone->id])['a_affecter_total']);
    }
}