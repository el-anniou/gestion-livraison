<?php

namespace Tests\Feature;

use App\Enums\ColisStatut;
use App\Enums\CommandeStatut;
use App\Enums\StatutLivreur;
use App\Enums\TourneeStatut;
use App\Models\Colis;
use App\Models\Commande;
use App\Models\Livreur;
use App\Models\Tournee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AffectationTest extends TestCase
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

    private function donneesTournee(Livreur $livreur, array $surcharges = []): array
    {
        return array_merge([
            'livreur_id' => $livreur->id,
            'date_tournee' => $this->demain(),
            'heure_depart' => '08:00',
            'heure_fin' => '12:00',
        ], $surcharges);
    }

    private function tourneePlanifiee(?Livreur $livreur = null, array $surcharges = []): Tournee
    {
        return Tournee::factory()->create(array_merge([
            'livreur_id' => ($livreur ?? Livreur::factory()->create())->id,
            'date_tournee' => $this->demain(),
            'heure_depart' => '08:00:00',
            'heure_fin' => '12:00:00',
            'statut' => TourneeStatut::PLANIFIEE,
        ], $surcharges));
    }

    /** Commande confirmée dont tous les colis sont au même statut (à l'agence par défaut) : elle peut partir. */
    private function commandeAffectable(int $nbColis = 1, ColisStatut $statut = ColisStatut::ARRIVE_AGENCE, array $commande = []): Commande
    {
        $cmd = Commande::factory()->create(array_merge(['statut' => CommandeStatut::EN_PREPARATION], $commande));
        Colis::factory()->count($nbColis)->statut($statut)->create(['commande_id' => $cmd->id]);

        return $cmd->load('colis');
    }

    /** L'affectation d'une commande à une tournée existante passe par l'unique écran d'affectation. */
    private function affecter(Tournee $tournee, array $commandes)
    {
        return $this->actingAs($this->agent)->post(route('gestion.affectation.store'), [
            'commandes' => collect($commandes)->pluck('id')->all(),
            'mode' => 'existante',
            'tournee_id' => $tournee->id,
        ]);
    }

    private function proposees(): array
    {
        return $this->actingAs($this->agent)
            ->get(route('gestion.affectation.index'))
            ->viewData('page')['props']['commandes'];
    }

    private function message(string $champ): string
    {
        return implode(' ', session('errors')->getBag('default')->get($champ));
    }

    // ---------- Création de tournée : RM02, RM10 ----------

    public function test_un_agent_cree_une_tournee_planifiee(): void
    {
        $livreur = Livreur::factory()->create();

        $this->actingAs($this->agent)
            ->post(route('gestion.tournees.store'), $this->donneesTournee($livreur))
            ->assertSessionHasNoErrors();

        $tournee = Tournee::firstOrFail();

        $this->assertMatchesRegularExpression('/^TOU-\d{4}-\d{5}$/', $tournee->reference);
        $this->assertSame(TourneeStatut::PLANIFIEE, $tournee->statut);
        $this->assertSame($this->agent->id, $tournee->cree_par);
        $this->assertSame('08:00:00', $tournee->heure_depart);
    }

    /** Cas de test n° 5 du cahier des charges. */
    public function test_une_tournee_ne_peut_pas_etre_creee_pour_un_livreur_inactif(): void
    {
        $livreur = Livreur::factory()->inactif()->create();

        $this->actingAs($this->agent)
            ->post(route('gestion.tournees.store'), $this->donneesTournee($livreur))
            ->assertSessionHasErrors('livreur_id');

        $this->assertDatabaseCount('tournees', 0);
    }

    /** Cas de test n° 6 du cahier des charges. */
    public function test_une_tournee_ne_peut_pas_etre_creee_pour_un_livreur_indisponible(): void
    {
        $livreur = Livreur::factory()->indisponible()->create();

        $this->actingAs($this->agent)
            ->post(route('gestion.tournees.store'), $this->donneesTournee($livreur))
            ->assertSessionHasErrors('livreur_id');
    }

    public function test_une_tournee_a_une_date_passee_ou_un_creneau_inverse_est_refusee(): void
    {
        $livreur = Livreur::factory()->create();

        $this->actingAs($this->agent)
            ->post(route('gestion.tournees.store'), $this->donneesTournee($livreur, ['date_tournee' => now()->subDay()->toDateString()]))
            ->assertSessionHasErrors('date_tournee');

        $this->actingAs($this->agent)
            ->post(route('gestion.tournees.store'), $this->donneesTournee($livreur, ['heure_depart' => '14:00', 'heure_fin' => '10:00']))
            ->assertSessionHasErrors('heure_fin');

        $this->assertDatabaseCount('tournees', 0);
    }

    /** RM10 : un livreur ne peut pas avoir deux tournées actives incompatibles. */
    public function test_deux_tournees_actives_qui_se_chevauchent_sont_refusees(): void
    {
        $livreur = Livreur::factory()->create();
        $this->tourneePlanifiee($livreur); // demain 08:00 – 12:00

        $this->actingAs($this->agent)
            ->post(route('gestion.tournees.store'), $this->donneesTournee($livreur, ['heure_depart' => '11:00', 'heure_fin' => '15:00']))
            ->assertSessionHasErrors('heure_depart');

        $this->assertDatabaseCount('tournees', 1);
    }

    public function test_des_creneaux_adjacents_un_autre_jour_ou_un_autre_livreur_sont_acceptes(): void
    {
        $livreur = Livreur::factory()->create();
        $this->tourneePlanifiee($livreur); // demain 08:00 – 12:00

        // Adjacent : l'une finit à 12:00, l'autre commence à 12:00
        $this->actingAs($this->agent)
            ->post(route('gestion.tournees.store'), $this->donneesTournee($livreur, ['heure_depart' => '12:00', 'heure_fin' => '15:00']))
            ->assertSessionHasNoErrors();

        // Même créneau, mais un autre jour
        $this->actingAs($this->agent)
            ->post(route('gestion.tournees.store'), $this->donneesTournee($livreur, ['date_tournee' => now()->addDays(2)->toDateString()]))
            ->assertSessionHasNoErrors();

        // Même créneau, mais un autre livreur
        $this->actingAs($this->agent)
            ->post(route('gestion.tournees.store'), $this->donneesTournee(Livreur::factory()->create()))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('tournees', 4);
    }

    public function test_une_tournee_annulee_ou_terminee_ne_bloque_pas_un_nouveau_creneau(): void
    {
        $livreur = Livreur::factory()->create();
        $this->tourneePlanifiee($livreur, ['statut' => TourneeStatut::ANNULEE]);
        $this->tourneePlanifiee($livreur, ['statut' => TourneeStatut::TERMINEE]);

        $this->actingAs($this->agent)
            ->post(route('gestion.tournees.store'), $this->donneesTournee($livreur))
            ->assertSessionHasNoErrors();
    }

    public function test_modifier_une_tournee_ne_la_met_pas_en_conflit_avec_elle_meme(): void
    {
        $livreur = Livreur::factory()->create();
        $tournee = $this->tourneePlanifiee($livreur);

        $this->actingAs($this->agent)
            ->put(route('gestion.tournees.update', $tournee), $this->donneesTournee($livreur, ['heure_depart' => '09:00', 'heure_fin' => '13:00']))
            ->assertSessionHasNoErrors();

        $this->assertSame('09:00:00', $tournee->fresh()->heure_depart);
    }

    public function test_une_tournee_en_cours_ne_peut_plus_etre_modifiee(): void
    {
        $livreur = Livreur::factory()->create();
        $tournee = $this->tourneePlanifiee($livreur, ['statut' => TourneeStatut::EN_COURS]);

        $this->actingAs($this->agent)
            ->put(route('gestion.tournees.update', $tournee), $this->donneesTournee($livreur))
            ->assertSessionHasErrors('tournee');
    }

    // ---------- Affectation par commande ----------

    public function test_une_commande_entiere_est_ajoutee_avec_tous_ses_colis_qui_se_suivent(): void
    {
        $tournee = $this->tourneePlanifiee();
        $a = $this->commandeAffectable(3);
        $b = $this->commandeAffectable(1, ColisStatut::ECHEC_LIVRAISON); // un échec peut être réaffecté

        $this->affecter($tournee, [$a, $b])->assertSessionHasNoErrors();

        $this->assertSame(4, $tournee->colis()->count());

        // Les colis d'une même commande se suivent : le client n'a qu'une seule livraison
        $this->assertSame(
            [$a->id, $a->id, $a->id, $b->id],
            $tournee->colis()->orderBy('tournee_details.ordre')->pluck('colis.commande_id')->all()
        );
    }

    /** Une commande sans colis à livrer n'est jamais affectable, ni proposée. */
    public function test_une_commande_sans_colis_a_livrer_ne_peut_pas_etre_affectee(): void
    {
        $tournee = $this->tourneePlanifiee();

        $sansColis = Commande::factory()->create(['statut' => CommandeStatut::CONFIRMEE, 'montant' => 0]);
        $tousAnnules = $this->commandeAffectable(2, ColisStatut::ANNULE);
        $tousLivres = $this->commandeAffectable(1, ColisStatut::LIVRE);

        foreach ([$sansColis, $tousAnnules, $tousLivres] as $commande) {
            $this->affecter($tournee, [$commande])->assertSessionHasErrors('commandes');
        }

        $this->assertDatabaseCount('tournee_details', 0);
        $this->assertCount(0, $this->proposees());
    }

    /** Cas de test n° 7 du cahier des charges. */
    public function test_une_commande_annulee_ne_peut_pas_etre_affectee(): void
    {
        $tournee = $this->tourneePlanifiee();
        $commande = $this->commandeAffectable(1, ColisStatut::ARRIVE_AGENCE, ['statut' => CommandeStatut::ANNULEE]);

        $this->affecter($tournee, [$commande])->assertSessionHasErrors('commandes');

        $this->assertDatabaseCount('tournee_details', 0);
    }

    /** La commande attend que TOUS ses colis soient à l'agence : une seule livraison pour le client. */
    public function test_une_commande_dont_un_colis_n_est_pas_arrive_n_est_ni_proposee_ni_acceptee(): void
    {
        $tournee = $this->tourneePlanifiee();
        $commande = Commande::factory()->create(['statut' => CommandeStatut::EN_PREPARATION]);
        Colis::factory()->statut(ColisStatut::ARRIVE_AGENCE)->create(['commande_id' => $commande->id]);
        $enTransit = Colis::factory()->statut(ColisStatut::EN_TRANSIT)->create(['commande_id' => $commande->id]);

        $this->affecter($tournee, [$commande])->assertSessionHasErrors('commandes');
        $this->assertStringContainsString($enTransit->reference, $this->message('commandes'));
        $this->assertDatabaseCount('tournee_details', 0);
        $this->assertCount(0, $this->proposees());

        // Une fois le dernier colis arrivé à l'agence, la commande devient affectable
        $enTransit->forceFill(['statut' => ColisStatut::ARRIVE_AGENCE])->save();
        $this->assertCount(1, $this->proposees());

        $this->affecter($tournee, [$commande])->assertSessionHasNoErrors();
        $this->assertSame(2, $tournee->colis()->count());
    }

    /** Après un échec, seuls les colis restant à livrer repartent, ensemble. */
    public function test_les_colis_deja_livres_ne_repartent_pas_avec_les_colis_en_echec(): void
    {
        $tournee = $this->tourneePlanifiee();
        $commande = Commande::factory()->create(['statut' => CommandeStatut::EN_LIVRAISON]);
        $livre = Colis::factory()->statut(ColisStatut::LIVRE)->create(['commande_id' => $commande->id]);
        $echec = Colis::factory()->statut(ColisStatut::ECHEC_LIVRAISON)->create(['commande_id' => $commande->id]);
        $pret = Colis::factory()->statut(ColisStatut::ARRIVE_AGENCE)->create(['commande_id' => $commande->id]);

        $this->affecter($tournee, [$commande])->assertSessionHasNoErrors();

        $ids = $tournee->colis()->pluck('colis.id')->all();
        $this->assertEqualsCanonicalizing([$echec->id, $pret->id], $ids);
        $this->assertNotContains($livre->id, $ids);
    }

    /** Cas de test n° 8 du cahier des charges. */
    public function test_la_meme_commande_ne_peut_pas_etre_ajoutee_deux_fois_a_la_meme_tournee(): void
    {
        $tournee = $this->tourneePlanifiee();
        $commande = $this->commandeAffectable(2);

        $this->affecter($tournee, [$commande])->assertSessionHasNoErrors();
        $this->affecter($tournee, [$commande])->assertSessionHasErrors('commandes');

        $this->assertDatabaseCount('tournee_details', 2);
    }

    public function test_une_commande_deja_dans_une_autre_tournee_active_est_refusee_puis_liberee_a_l_annulation(): void
    {
        $premiere = $this->tourneePlanifiee();
        $seconde = $this->tourneePlanifiee();
        $commande = $this->commandeAffectable(2);

        $this->affecter($premiere, [$commande])->assertSessionHasNoErrors();
        $this->affecter($seconde, [$commande])->assertSessionHasErrors('commandes');
        $this->assertStringContainsString($premiere->reference, $this->message('commandes'));

        $this->actingAs($this->agent)->post(route('gestion.tournees.annuler', $premiere))->assertSessionHasNoErrors();
        $this->assertSame(TourneeStatut::ANNULEE, $premiere->fresh()->statut);

        $this->affecter($seconde, [$commande])->assertSessionHasNoErrors();
        $this->assertSame(2, $seconde->colis()->count());
    }

    public function test_l_ajout_groupe_est_tout_ou_rien(): void
    {
        $tournee = $this->tourneePlanifiee();
        $bonne = $this->commandeAffectable(2);
        $incomplete = Commande::factory()->create(['statut' => CommandeStatut::EN_PREPARATION]);
        Colis::factory()->statut(ColisStatut::CREE)->create(['commande_id' => $incomplete->id]);

        $this->affecter($tournee, [$bonne, $incomplete])->assertSessionHasErrors('commandes');

        $this->assertDatabaseCount('tournee_details', 0);
    }

    public function test_un_livreur_devenu_indisponible_ne_peut_plus_recevoir_de_commande(): void
    {
        $livreur = Livreur::factory()->create();
        $tournee = $this->tourneePlanifiee($livreur);
        $livreur->update(['statut' => StatutLivreur::INDISPONIBLE]);

        $this->affecter($tournee, [$this->commandeAffectable()])->assertSessionHasErrors('livreur_id');

        $this->assertDatabaseCount('tournee_details', 0);
    }

    /** RM03 : une commande ne peut être affectée qu'à une tournée valide. */
    public function test_on_n_ajoute_pas_de_commande_a_une_tournee_non_planifiee(): void
    {
        foreach ([TourneeStatut::EN_COURS, TourneeStatut::TERMINEE, TourneeStatut::ANNULEE] as $statut) {
            $tournee = $this->tourneePlanifiee(null, ['statut' => $statut]);

            $this->affecter($tournee, [$this->commandeAffectable()])->assertSessionHasErrors('tournee');
        }

        $this->assertDatabaseCount('tournee_details', 0);
    }

    // ---------- Retrait ----------

    public function test_on_retire_une_commande_entiere_et_seulement_d_une_tournee_planifiee(): void
    {
        $tournee = $this->tourneePlanifiee();
        $commande = $this->commandeAffectable(2);
        $this->affecter($tournee, [$commande]);

        $this->actingAs($this->agent)
            ->delete(route('gestion.tournees.commandes.retirer', [$tournee, $commande]))
            ->assertSessionHasNoErrors();
        $this->assertDatabaseCount('tournee_details', 0);

        // Une commande absente de la tournée
        $this->actingAs($this->agent)
            ->delete(route('gestion.tournees.commandes.retirer', [$tournee, $commande]))
            ->assertSessionHasErrors('commandes');

        // Une tournée en cours : plus de retrait
        $enCours = $this->tourneePlanifiee(null, ['statut' => TourneeStatut::EN_COURS]);
        $enCours->colis()->attach($commande->colis->pluck('id')->all());

        $this->actingAs($this->agent)
            ->delete(route('gestion.tournees.commandes.retirer', [$enCours, $commande]))
            ->assertSessionHasErrors('tournee');
        $this->assertDatabaseCount('tournee_details', 2);
    }

    public function test_les_anciennes_routes_d_affectation_n_existent_plus(): void
    {
        $tournee = $this->tourneePlanifiee();
        $commande = $this->commandeAffectable(2);

        // Ni colis par colis, ni commandes depuis la fiche de la tournée : un seul écran d'affectation
        $this->actingAs($this->agent)
            ->post("/gestion/tournees/{$tournee->id}/colis", ['colis' => [$commande->colis->first()->id]])
            ->assertNotFound();

        $this->actingAs($this->agent)
            ->post("/gestion/tournees/{$tournee->id}/commandes", ['commandes' => [$commande->id]])
            ->assertNotFound();

        $this->assertDatabaseCount('tournee_details', 0);
    }

    // ---------- Accès ----------

    public function test_les_clients_et_les_livreurs_n_ont_pas_acces_aux_tournees(): void
    {
        foreach (['client', 'livreur'] as $role) {
            $this->actingAs(User::factory()->{$role}()->create())
                ->get(route('gestion.tournees.index'))
                ->assertForbidden();
        }
    }
}