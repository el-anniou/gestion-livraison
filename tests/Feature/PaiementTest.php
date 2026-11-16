<?php

namespace Tests\Feature;

use App\Enums\ColisStatut;
use App\Enums\CommandeStatut;
use App\Enums\EtatReglement;
use App\Enums\ModePaiement;
use App\Enums\PaiementStatut;
use App\Enums\TourneeStatut;
use App\Models\Client;
use App\Models\Colis;
use App\Models\Commande;
use App\Models\Livraison;
use App\Models\Livreur;
use App\Models\Paiement;
use App\Models\Tournee;
use App\Models\User;
use App\Services\MontantCommandeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaiementTest extends TestCase
{
    use RefreshDatabase;
    use \Tests\Concerns\AvecGrilleTarifaire;

    /** Commande dont un colis a été livré avec succès par ce livreur. */
    private function commandeLivree(Livreur $livreur, int $montant = 15000): Commande
    {
        $commande = Commande::factory()->create(['statut' => CommandeStatut::LIVREE, 'montant' => $montant]);
        $colis = Colis::factory()->statut(ColisStatut::LIVRE)->create(['commande_id' => $commande->id]);
        $tournee = Tournee::factory()->create(['livreur_id' => $livreur->id, 'statut' => TourneeStatut::TERMINEE]);
        $tournee->colis()->attach($colis->id, ['ordre' => 1]);
        Livraison::factory()->create(['colis_id' => $colis->id, 'tournee_id' => $tournee->id]);

        return $commande;
    }

    /** Commande dont un colis est pris en charge par l'agence : le paiement peut déjà être enregistré. */
    private function commandePriseEnCharge(int $montant = 15000): Commande
    {
        $commande = Commande::factory()->create(['statut' => CommandeStatut::EN_PREPARATION, 'montant' => $montant]);
        Colis::factory()->statut(ColisStatut::PRIS_EN_CHARGE)->create(['commande_id' => $commande->id]);

        return $commande;
    }

    private function parLivreur(Livreur $livreur, Commande $commande, array $donnees = [])
    {
        return $this->actingAs($livreur->user)->post(
            route('livreur.commandes.paiement.store', $commande),
            array_merge(['montant' => $commande->montant, 'mode_paiement' => 'PAIEMENT_LIVRAISON'], $donnees)
        );
    }

    private function parLePersonnel(User $acteur, Commande $commande, array $donnees = [])
    {
        return $this->actingAs($acteur)->post(
            route('commandes.paiements.store', $commande),
            array_merge(['montant' => $commande->montant, 'mode_paiement' => 'ESPECES'], $donnees)
        );
    }

    // ---------- Enregistrement ----------

    public function test_le_livreur_encaisse_le_montant_exact_a_la_livraison(): void
    {
        $livreur = Livreur::factory()->create();
        $commande = $this->commandeLivree($livreur);

        // Le livreur ne peut pas annoncer un paiement « à vérifier » : l'option est ignorée
        $this->parLivreur($livreur, $commande, ['mode_paiement' => 'MOBILE_MONEY', 'a_verifier' => true])
            ->assertSessionHasNoErrors();

        $paiement = Paiement::firstOrFail();

        $this->assertMatchesRegularExpression('/^PAI-\d{4}-\d{5}$/', $paiement->reference);
        $this->assertSame(PaiementStatut::PAYE, $paiement->statut);
        $this->assertSame(15000, $paiement->montant);
        $this->assertSame(ModePaiement::MOBILE_MONEY, $paiement->mode_paiement);
        $this->assertSame($livreur->user_id, $paiement->saisi_par);
        $this->assertTrue($paiement->date_paiement->isToday());
        $this->assertSame(EtatReglement::PAYEE, $commande->fresh()->etatReglement());
    }

    public function test_l_agent_enregistre_un_paiement_a_l_agence_avant_la_livraison(): void
    {
        $agent = User::factory()->agent()->create();
        $commande = $this->commandePriseEnCharge();

        $this->parLePersonnel($agent, $commande)->assertSessionHasNoErrors();

        $paiement = Paiement::firstOrFail();
        $this->assertSame(PaiementStatut::PAYE, $paiement->statut);
        $this->assertSame($agent->id, $paiement->saisi_par);
    }

    public function test_un_paiement_mobile_money_peut_etre_annonce_puis_valide(): void
    {
        $agent = User::factory()->agent()->create();
        $commande = $this->commandePriseEnCharge();

        $this->parLePersonnel($agent, $commande, ['mode_paiement' => 'MOBILE_MONEY', 'a_verifier' => true])
            ->assertSessionHasNoErrors();

        $paiement = Paiement::firstOrFail();
        $this->assertSame(PaiementStatut::EN_ATTENTE, $paiement->statut);
        $this->assertSame(EtatReglement::EN_ATTENTE, $commande->fresh()->etatReglement());

        // Un paiement en attente compte : on ne peut pas en enregistrer un second
        $this->parLePersonnel($agent, $commande)->assertSessionHasErrors('commande');

        $this->actingAs($agent)->post(route('paiements.valider', $paiement))->assertSessionHasNoErrors();
        $this->assertSame(PaiementStatut::PAYE, $paiement->fresh()->statut);
        $this->assertSame(EtatReglement::PAYEE, $commande->fresh()->etatReglement());

        // Un paiement déjà validé ne se valide pas une seconde fois
        $this->actingAs($agent)->post(route('paiements.valider', $paiement))->assertSessionHasErrors('paiement');
    }

    public function test_seuls_mobile_money_et_carte_peuvent_etre_mis_en_attente(): void
    {
        $agent = User::factory()->agent()->create();
        $commande = $this->commandePriseEnCharge();

        $this->parLePersonnel($agent, $commande, ['mode_paiement' => 'ESPECES', 'a_verifier' => true])
            ->assertSessionHasErrors('a_verifier');

        $this->assertDatabaseCount('paiements', 0);
    }

    /** Le client a payé à l'agence : le livreur n'a plus rien à encaisser. */
    public function test_le_livreur_n_encaisse_pas_une_commande_deja_payee_a_l_agence(): void
    {
        $livreur = Livreur::factory()->create();
        $agent = User::factory()->agent()->create();
        $commande = $this->commandeLivree($livreur);

        $this->parLePersonnel($agent, $commande)->assertSessionHasNoErrors();
        $this->parLivreur($livreur, $commande)->assertSessionHasErrors('commande');

        $this->assertDatabaseCount('paiements', 1);
    }

    /** Cas de test n° 11 du cahier des charges (RM07). */
    public function test_un_paiement_superieur_au_montant_de_la_commande_est_refuse(): void
    {
        $agent = User::factory()->agent()->create();
        $livreur = Livreur::factory()->create();
        $enAgence = $this->commandePriseEnCharge(15000);
        $livree = $this->commandeLivree($livreur, 15000);

        $this->parLePersonnel($agent, $enAgence, ['montant' => 15001])->assertSessionHasErrors('montant');
        $this->parLivreur($livreur, $livree, ['montant' => 50000])->assertSessionHasErrors('montant');

        $this->assertDatabaseCount('paiements', 0);
    }

    public function test_un_paiement_inferieur_au_montant_est_refuse(): void
    {
        $agent = User::factory()->agent()->create();
        $commande = $this->commandePriseEnCharge(15000);

        $this->parLePersonnel($agent, $commande, ['montant' => 14999])->assertSessionHasErrors('montant');

        $this->assertDatabaseCount('paiements', 0);
    }

    public function test_la_saisie_doit_etre_valide(): void
    {
        $agent = User::factory()->agent()->create();
        $commande = $this->commandePriseEnCharge();

        $this->parLePersonnel($agent, $commande, ['mode_paiement' => 'TROC'])->assertSessionHasErrors('mode_paiement');
        $this->parLePersonnel($agent, $commande, ['montant' => ''])->assertSessionHasErrors('montant');
        $this->parLePersonnel($agent, $commande, ['montant' => 'abc'])->assertSessionHasErrors('montant');
        $this->parLePersonnel($agent, $commande, ['montant' => -5])->assertSessionHasErrors('montant');

        $this->assertDatabaseCount('paiements', 0);
    }

    public function test_un_paiement_n_est_possible_qu_une_fois_les_colis_pris_en_charge(): void
    {
        $agent = User::factory()->agent()->create();

        foreach ([CommandeStatut::EN_ATTENTE, CommandeStatut::CONFIRMEE, CommandeStatut::ANNULEE] as $statut) {
            $commande = Commande::factory()->create(['statut' => $statut, 'montant' => 15000]);

            $this->parLePersonnel($agent, $commande)->assertSessionHasErrors('commande');
        }

        $this->assertDatabaseCount('paiements', 0);
    }

    public function test_une_commande_n_a_qu_un_paiement_puis_un_nouveau_apres_annulation(): void
    {
        $agent = User::factory()->agent()->create();
        $commande = $this->commandePriseEnCharge();

        $this->parLePersonnel($agent, $commande)->assertSessionHasNoErrors();
        $this->parLePersonnel($agent, $commande)->assertSessionHasErrors('commande');
        $this->assertDatabaseCount('paiements', 1);

        $this->actingAs($agent)
            ->post(route('paiements.annuler', Paiement::first()), ['motif_annulation' => 'Erreur de saisie du mode'])
            ->assertSessionHasNoErrors();
        $this->assertSame(EtatReglement::NON_PAYEE, $commande->fresh()->etatReglement());

        $this->parLePersonnel($agent, $commande)->assertSessionHasNoErrors();
        $this->assertDatabaseCount('paiements', 2);
        $this->assertSame(1, Paiement::where('statut', 'PAYE')->count());
    }

    // ---------- Qui peut enregistrer ----------

    public function test_un_livreur_qui_n_a_livre_aucun_colis_de_la_commande_ne_peut_pas_l_encaisser(): void
    {
        $livreur = Livreur::factory()->create();
        $autre = Livreur::factory()->create();
        $commande = $this->commandeLivree($livreur);

        $this->parLivreur($autre, $commande)->assertNotFound();

        $this->assertDatabaseCount('paiements', 0);
    }

    public function test_un_client_ne_peut_pas_enregistrer_de_paiement(): void
    {
        $commande = $this->commandePriseEnCharge();

        $this->actingAs($commande->client->user)
            ->post(route('commandes.paiements.store', $commande), ['montant' => $commande->montant, 'mode_paiement' => 'ESPECES'])
            ->assertForbidden();

        $this->assertDatabaseCount('paiements', 0);
    }

    public function test_seul_le_personnel_valide_ou_annule_un_paiement(): void
    {
        $paiement = Paiement::factory()->create(['statut' => PaiementStatut::EN_ATTENTE]);
        $donnees = ['motif_annulation' => 'Tentative non autorisée'];

        foreach ([$paiement->saisiPar, $paiement->commande->client->user] as $acteur) {
            $this->actingAs($acteur)->post(route('paiements.valider', $paiement))->assertForbidden();
            $this->actingAs($acteur)->post(route('paiements.annuler', $paiement), $donnees)->assertForbidden();
        }

        $this->assertSame(PaiementStatut::EN_ATTENTE, $paiement->fresh()->statut);
    }

    // ---------- Annulation ----------

    public function test_l_annulation_est_tracee_et_exige_un_motif(): void
    {
        $agent = User::factory()->agent()->create();
        $paiement = Paiement::factory()->create();
        $url = route('paiements.annuler', $paiement);

        $this->actingAs($agent)->post($url, [])->assertSessionHasErrors('motif_annulation');
        $this->actingAs($agent)->post($url, ['motif_annulation' => 'abc'])->assertSessionHasErrors('motif_annulation');
        $this->assertSame(PaiementStatut::PAYE, $paiement->fresh()->statut);

        $this->actingAs($agent)->post($url, ['motif_annulation' => 'Montant saisi par erreur'])->assertSessionHasNoErrors();

        $paiement->refresh();
        $this->assertSame(PaiementStatut::ANNULE, $paiement->statut);
        $this->assertSame($agent->id, $paiement->annule_par);
        $this->assertSame('Montant saisi par erreur', $paiement->motif_annulation);
        $this->assertNotNull($paiement->annule_le);

        $this->actingAs($agent)->post($url, ['motif_annulation' => 'Encore une fois'])->assertSessionHasErrors('paiement');
    }

    // ---------- Montant figé ----------

    public function test_le_montant_est_fige_et_les_annulations_sont_bloquees_tant_qu_un_paiement_existe(): void
    {
        $agent = User::factory()->agent()->create();
        $commande = $this->commandePriseEnCharge();
        $colis = $commande->colis->first();

        $this->parLePersonnel($agent, $commande)->assertSessionHasNoErrors();

        $this->actingAs($agent)->post(route('colis.annuler', $colis))->assertSessionHasErrors('colis');
        $this->actingAs($agent)->post(route('commandes.annuler', $commande))->assertSessionHasErrors('commande');
        $this->assertSame(ColisStatut::PRIS_EN_CHARGE, $colis->fresh()->statut);

        // Une fois le paiement annulé, l'annulation du colis est de nouveau possible
        $this->actingAs($agent)
            ->post(route('paiements.annuler', Paiement::first()), ['motif_annulation' => 'Le client renonce à la commande'])
            ->assertSessionHasNoErrors();

        $this->actingAs($agent)->post(route('colis.annuler', $colis))->assertSessionHasNoErrors();
        $this->assertSame(ColisStatut::ANNULE, $colis->fresh()->statut);
    }

    public function test_le_montant_d_une_commande_avec_paiement_ne_change_plus(): void
    {
        $service = app(MontantCommandeService::class);

        // Paiement valide, ou paiement en attente : le montant est figé dans les deux cas
        foreach ([PaiementStatut::PAYE, PaiementStatut::EN_ATTENTE] as $statut) {
            $commande = Commande::factory()->has(Colis::factory(), 'colis')->create(['montant' => 1]);
            Paiement::factory()->create(['commande_id' => $commande->id, 'montant' => 1, 'statut' => $statut]);

            $service->recalculer($commande);
            $this->assertSame(1, $commande->fresh()->montant);
        }

        // Avec un paiement annulé, le montant redevient recalculable
        $annulee = Commande::factory()->has(Colis::factory(), 'colis')->create(['montant' => 1]);
        Paiement::factory()->annule()->create(['commande_id' => $annulee->id, 'montant' => 1]);
        $service->recalculer($annulee);
        $this->assertNotSame(1, $annulee->fresh()->montant);
    }

    // ---------- Consultation ----------

    public function test_un_client_ne_voit_que_le_total_de_ses_propres_paiements(): void
    {
        $moi = Client::factory()->create();
        $autre = Client::factory()->create();

        Paiement::factory()->create(['commande_id' => Commande::factory()->create(['client_id' => $moi->id, 'montant' => 5000]), 'montant' => 5000]);
        Paiement::factory()->create(['commande_id' => Commande::factory()->create(['client_id' => $autre->id, 'montant' => 7000]), 'montant' => 7000]);

        $reponse = $this->actingAs($moi->user)->get(route('paiements.index', ['statut' => 'PAYE']));

        $reponse->assertOk();
        $this->assertSame(5000, $reponse->viewData('page')['props']['total']);
    }

    public function test_les_livreurs_n_ont_pas_acces_a_la_liste_des_paiements(): void
    {
        $this->actingAs(User::factory()->livreur()->create())->get(route('paiements.index'))->assertForbidden();
    }
}