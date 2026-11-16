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
use App\Services\CommandeStatutService;
use App\Services\PaiementService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RegleEchecLivraisonTest extends TestCase
{
    use RefreshDatabase;

    private function commande(array $statutsColis, CommandeStatut $statut = CommandeStatut::EN_PREPARATION, int $montant = 9000): Commande
    {
        $commande = Commande::factory()->create(['statut' => $statut, 'montant' => $montant]);

        foreach ($statutsColis as $statutColis) {
            Colis::factory()->statut(ColisStatut::from($statutColis))->create(['commande_id' => $commande->id]);
        }

        return $commande;
    }

    // ---------- A4 : statut d'une commande avec un colis en échec ----------

    public static function situations(): array
    {
        return [
            'un colis en échec' => [['ECHEC_LIVRAISON'], 'EN_PREPARATION'],
            'tous en échec' => [['ECHEC_LIVRAISON', 'ECHEC_LIVRAISON'], 'EN_PREPARATION'],
            'livré et en échec' => [['LIVRE', 'ECHEC_LIVRAISON'], 'EN_PREPARATION'],
            'en livraison et en échec' => [['EN_LIVRAISON', 'ECHEC_LIVRAISON'], 'EN_PREPARATION'],
            'en échec et colis annulé' => [['ECHEC_LIVRAISON', 'ANNULE'], 'EN_PREPARATION'],
            'en livraison seulement' => [['EN_LIVRAISON'], 'EN_LIVRAISON'],
            'en livraison et livré' => [['EN_LIVRAISON', 'LIVRE'], 'EN_LIVRAISON'],
            'tous livrés' => [['LIVRE', 'LIVRE'], 'LIVREE'],
            'livré et annulé' => [['LIVRE', 'ANNULE'], 'LIVREE'],
        ];
    }

    #[DataProvider('situations')]
    public function test_une_commande_avec_un_colis_en_echec_n_est_jamais_en_livraison(array $colis, string $attendu): void
    {
        // La commande était en livraison : le recalcul la remet dans son vrai état
        $commande = $this->commande($colis, CommandeStatut::EN_LIVRAISON);

        app(CommandeStatutService::class)->recalculer($commande);

        $this->assertSame(CommandeStatut::from($attendu), $commande->fresh()->statut);
    }

    public function test_un_echec_pendant_la_tournee_ramene_la_commande_en_preparation(): void
    {
        $livreur = Livreur::factory()->create();
        $commande = Commande::factory()->create(['statut' => CommandeStatut::EN_LIVRAISON, 'montant' => 9000]);
        $a = Colis::factory()->statut(ColisStatut::EN_LIVRAISON)->create(['commande_id' => $commande->id]);
        $b = Colis::factory()->statut(ColisStatut::EN_LIVRAISON)->create(['commande_id' => $commande->id]);
        $tournee = Tournee::factory()->create([
            'livreur_id' => $livreur->id, 'statut' => TourneeStatut::EN_COURS, 'date_tournee' => now()->toDateString(),
        ]);
        $tournee->colis()->attach([$a->id, $b->id]);

        $this->actingAs($livreur->user)
            ->post(route('livreur.tournees.colis.echec', [$tournee, $a]), ['motif_echec' => 'CLIENT_ABSENT'])
            ->assertSessionHasNoErrors();

        $this->assertSame(CommandeStatut::EN_PREPARATION, $commande->fresh()->statut);

        // Le second colis est livré : la commande reste en préparation tant que le premier n'est pas livré
        $this->actingAs($livreur->user)
            ->post(route('livreur.tournees.colis.livrer', [$tournee, $b]), ['nom_receptionnaire' => 'Rabe'])
            ->assertSessionHasNoErrors();

        $this->assertSame(ColisStatut::LIVRE, $b->fresh()->statut);
        $this->assertSame(CommandeStatut::EN_PREPARATION, $commande->fresh()->statut);
    }

    // ---------- A3 : aucun paiement si tous les colis sont en échec ----------

    private function paiement(int $montant = 9000): array
    {
        return ['montant' => $montant, 'mode_paiement' => 'ESPECES'];
    }

    public function test_la_regle_de_paiement_suit_l_etat_des_colis(): void
    {
        $agent = User::factory()->agent()->create();

        $toutEnEchec = $this->commande(['ECHEC_LIVRAISON', 'ECHEC_LIVRAISON']);
        $echecEtAnnule = $this->commande(['ECHEC_LIVRAISON', 'ANNULE']);
        $mixte = $this->commande(['ECHEC_LIVRAISON', 'LIVRE']);
        $aLivrer = $this->commande(['ARRIVE_AGENCE']);

        $this->assertFalse($agent->can('encaisser', $toutEnEchec));
        $this->assertFalse($agent->can('encaisser', $echecEtAnnule));
        $this->assertTrue($agent->can('encaisser', $mixte));
        $this->assertTrue($agent->can('encaisser', $aLivrer));
    }

    public function test_aucun_paiement_n_est_enregistre_si_tous_les_colis_sont_en_echec(): void
    {
        $agent = User::factory()->agent()->create();
        $toutEnEchec = $this->commande(['ECHEC_LIVRAISON', 'ECHEC_LIVRAISON']);

        $this->actingAs($agent)
            ->post(route('commandes.paiements.store', $toutEnEchec), $this->paiement())
            ->assertForbidden();

        $this->assertDatabaseCount('paiements', 0);

        // Même en passant directement par le service : refus avec un message clair
        try {
            app(PaiementService::class)->enregistrer($agent, $toutEnEchec, $this->paiement());
            $this->fail('Le paiement aurait dû être refusé.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('échec de livraison', $e->errors()['commande'][0]);
        }

        $this->assertDatabaseCount('paiements', 0);
    }

    public function test_le_paiement_reste_possible_si_une_partie_des_colis_est_livree(): void
    {
        $agent = User::factory()->agent()->create();
        $mixte = $this->commande(['ECHEC_LIVRAISON', 'LIVRE']);

        $this->actingAs($agent)
            ->post(route('commandes.paiements.store', $mixte), $this->paiement())
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('paiements', 1);
    }

    public function test_la_fiche_de_commande_masque_le_paiement_quand_tous_les_colis_sont_en_echec(): void
    {
        $agent = User::factory()->agent()->create();
        $toutEnEchec = $this->commande(['ECHEC_LIVRAISON']);
        $aLivrer = $this->commande(['ARRIVE_AGENCE']);

        $droits = fn (Commande $commande) => $this->actingAs($agent)
            ->get(route('commandes.show', $commande))->viewData('page')['props']['droits'];

        $this->assertFalse($droits($toutEnEchec)['encaisser']);
        $this->assertTrue($droits($aLivrer)['encaisser']);
    }
}