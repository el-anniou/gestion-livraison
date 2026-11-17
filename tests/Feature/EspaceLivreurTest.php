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

class EspaceLivreurTest extends TestCase
{
    use RefreshDatabase;

    /** Tournée planifiée aujourd'hui, avec des colis arrivés à l'agence (une commande par colis). */
    private function tourneeDuJour(Livreur $livreur, int $nbColis = 2, array $tournee = []): Tournee
    {
        $t = Tournee::factory()->create(array_merge([
            'livreur_id' => $livreur->id,
            'date_tournee' => now()->toDateString(),
            'heure_depart' => '08:00:00',
            'heure_fin' => '12:00:00',
            'statut' => TourneeStatut::PLANIFIEE,
        ], $tournee));

        for ($i = 1; $i <= $nbColis; $i++) {
            $commande = Commande::factory()->create(['statut' => CommandeStatut::EN_PREPARATION]);
            $colis = Colis::factory()->statut(ColisStatut::ARRIVE_AGENCE)->create(['commande_id' => $commande->id]);
            $t->colis()->attach($colis->id, ['ordre' => $i]);
        }

        return $t;
    }

    /** Tournée déjà démarrée : colis en livraison, commandes en livraison. */
    private function tourneeEnCours(Livreur $livreur, int $nbColis = 2): Tournee
    {
        $t = Tournee::factory()->create([
            'livreur_id' => $livreur->id,
            'date_tournee' => now()->toDateString(),
            'statut' => TourneeStatut::EN_COURS,
        ]);

        for ($i = 1; $i <= $nbColis; $i++) {
            $commande = Commande::factory()->create(['statut' => CommandeStatut::EN_LIVRAISON]);
            $colis = Colis::factory()->statut(ColisStatut::EN_LIVRAISON)->create(['commande_id' => $commande->id]);
            $t->colis()->attach($colis->id, ['ordre' => $i]);
        }

        return $t;
    }

    private function livraison(array $surcharges = []): array
    {
        return array_merge(['nom_receptionnaire' => 'Mme Rabe', 'commentaire' => 'Remis en main propre'], $surcharges);
    }

    // ---------- Démarrer ----------

    public function test_le_livreur_demarre_sa_tournee(): void
    {
        $livreur = Livreur::factory()->create();
        $tournee = $this->tourneeDuJour($livreur, 2);

        $this->actingAs($livreur->user)
            ->post(route('livreur.tournees.demarrer', $tournee))
            ->assertSessionHasNoErrors();

        $this->assertSame(TourneeStatut::EN_COURS, $tournee->fresh()->statut);

        foreach ($tournee->colis as $colis) {
            $this->assertSame(ColisStatut::EN_LIVRAISON, $colis->fresh()->statut);
            $this->assertSame(CommandeStatut::EN_LIVRAISON, $colis->commande->fresh()->statut);
            $this->assertDatabaseHas('historique_statuts', [
                'colis_id' => $colis->id,
                'ancien_statut' => 'ARRIVE_AGENCE',
                'nouveau_statut' => 'EN_LIVRAISON',
                'user_id' => $livreur->user_id,
            ]);
        }
    }

    public function test_une_tournee_ne_demarre_pas_si_un_colis_n_est_plus_a_l_agence(): void
    {
        $livreur = Livreur::factory()->create();
        $tournee = $this->tourneeDuJour($livreur, 2);
        $tournee->colis->first()->forceFill(['statut' => ColisStatut::CREE])->save();

        $this->actingAs($livreur->user)
            ->post(route('livreur.tournees.demarrer', $tournee))
            ->assertSessionHasErrors('tournee');

        $this->assertSame(TourneeStatut::PLANIFIEE, $tournee->fresh()->statut);
    }

    public function test_un_livreur_indisponible_execute_ses_tournees_deja_affectees(): void
    {
        $livreur = Livreur::factory()->create();
        $tournee = $this->tourneeDuJour($livreur, 1);
        $livreur->update(['statut' => StatutLivreur::INDISPONIBLE]);

        $this->actingAs($livreur->user)
            ->post(route('livreur.tournees.demarrer', $tournee))
            ->assertSessionHasNoErrors();

        $this->assertSame(TourneeStatut::EN_COURS, $tournee->fresh()->statut);
    }

    // ---------- Livrer ----------

    public function test_le_livreur_confirme_une_livraison_avec_le_nom_du_receptionnaire(): void
    {
        $livreur = Livreur::factory()->create();
        $tournee = $this->tourneeEnCours($livreur, 1);
        $colis = $tournee->colis->first();

        $this->actingAs($livreur->user)
            ->post(route('livreur.tournees.colis.livrer', [$tournee, $colis]), $this->livraison(['latitude' => -18.9, 'longitude' => 47.52]))
            ->assertSessionHasNoErrors();

        $this->assertSame(ColisStatut::LIVRE, $colis->fresh()->statut);
        $this->assertSame(CommandeStatut::LIVREE, $colis->commande->fresh()->statut);
        $this->assertDatabaseHas('livraisons', [
            'colis_id' => $colis->id,
            'tournee_id' => $tournee->id,
            'issue' => 'SUCCES',
            'nom_receptionnaire' => 'Mme Rabe',
        ]);
        $this->assertDatabaseHas('historique_statuts', [
            'colis_id' => $colis->id, 'ancien_statut' => 'EN_LIVRAISON', 'nouveau_statut' => 'LIVRE', 'user_id' => $livreur->user_id,
        ]);
    }

    public function test_le_nom_du_receptionnaire_est_obligatoire_et_le_gps_va_par_paire(): void
    {
        $livreur = Livreur::factory()->create();
        $tournee = $this->tourneeEnCours($livreur, 1);
        $colis = $tournee->colis->first();
        $url = route('livreur.tournees.colis.livrer', [$tournee, $colis]);

        $this->actingAs($livreur->user)->post($url, ['commentaire' => 'x'])->assertSessionHasErrors('nom_receptionnaire');
        $this->actingAs($livreur->user)->post($url, $this->livraison(['latitude' => -18.9]))->assertSessionHasErrors('longitude');

        $this->assertSame(ColisStatut::EN_LIVRAISON, $colis->fresh()->statut);
        $this->assertDatabaseCount('livraisons', 0);
    }

    public function test_une_livraison_partielle_laisse_la_commande_en_livraison(): void
    {
        $livreur = Livreur::factory()->create();
        $tournee = Tournee::factory()->create([
            'livreur_id' => $livreur->id, 'date_tournee' => now()->toDateString(), 'statut' => TourneeStatut::EN_COURS,
        ]);
        $commande = Commande::factory()->create(['statut' => CommandeStatut::EN_LIVRAISON]);
        $colis = Colis::factory()->count(2)->statut(ColisStatut::EN_LIVRAISON)->create(['commande_id' => $commande->id]);
        $tournee->colis()->attach($colis->pluck('id')->all());

        $this->actingAs($livreur->user)
            ->post(route('livreur.tournees.colis.livrer', [$tournee, $colis[0]]), $this->livraison());
        $this->assertSame(CommandeStatut::EN_LIVRAISON, $commande->fresh()->statut);

        $this->actingAs($livreur->user)
            ->post(route('livreur.tournees.colis.livrer', [$tournee, $colis[1]]), $this->livraison());
        $this->assertSame(CommandeStatut::LIVREE, $commande->fresh()->statut);
    }

    public function test_un_colis_deja_livre_ne_peut_pas_etre_livre_une_seconde_fois(): void
    {
        $livreur = Livreur::factory()->create();
        $tournee = $this->tourneeEnCours($livreur, 1);
        $colis = $tournee->colis->first();
        $url = route('livreur.tournees.colis.livrer', [$tournee, $colis]);

        $this->actingAs($livreur->user)->post($url, $this->livraison())->assertSessionHasNoErrors();
        $this->actingAs($livreur->user)->post($url, $this->livraison())->assertSessionHasErrors('colis');

        $this->assertDatabaseCount('livraisons', 1);
    }

    // ---------- Échec ----------

    public function test_le_motif_est_obligatoire_et_autre_exige_un_commentaire(): void
    {
        $livreur = Livreur::factory()->create();
        $tournee = $this->tourneeEnCours($livreur, 1);
        $colis = $tournee->colis->first();
        $url = route('livreur.tournees.colis.echec', [$tournee, $colis]);

        $this->actingAs($livreur->user)->post($url, [])->assertSessionHasErrors('motif_echec');
        $this->actingAs($livreur->user)->post($url, ['motif_echec' => 'INCONNU'])->assertSessionHasErrors('motif_echec');
        $this->actingAs($livreur->user)->post($url, ['motif_echec' => 'AUTRE'])->assertSessionHasErrors('commentaire');
        $this->actingAs($livreur->user)->post($url, ['motif_echec' => 'AUTRE', 'commentaire' => 'Portail fermé'])->assertSessionHasNoErrors();

        $this->assertSame(ColisStatut::ECHEC_LIVRAISON, $colis->fresh()->statut);
    }

    // ---------- Terminer ----------

    public function test_la_tournee_ne_se_termine_que_lorsque_tous_les_colis_sont_traites(): void
    {
        $livreur = \App\Models\Livreur::factory()->create();
        $commande = \App\Models\Commande::factory()->create(['statut' => \App\Enums\CommandeStatut::EN_LIVRAISON, 'montant' => 9000]);
        $premier = \App\Models\Colis::factory()->statut(\App\Enums\ColisStatut::EN_LIVRAISON)->create(['commande_id' => $commande->id]);
        $second = \App\Models\Colis::factory()->statut(\App\Enums\ColisStatut::EN_LIVRAISON)->create(['commande_id' => $commande->id]);
        $tournee = \App\Models\Tournee::factory()->create([
            'livreur_id' => $livreur->id,
            'statut' => \App\Enums\TourneeStatut::EN_COURS,
            'date_tournee' => now()->toDateString(),
        ]);
        $tournee->colis()->attach([$premier->id => ['ordre' => 1], $second->id => ['ordre' => 2]]);

        // Le client a déjà payé à l'agence : l'encaissement ne bloque pas (cette règle a son propre test)
        \App\Models\Paiement::factory()->create(['commande_id' => $commande->id, 'montant' => 9000]);

        // Il reste des colis à traiter : refus
        $this->actingAs($livreur->user)->post(route('livreur.tournees.terminer', $tournee))->assertSessionHasErrors('tournee');
        $this->assertSame(\App\Enums\TourneeStatut::EN_COURS, $tournee->fresh()->statut);

        $this->actingAs($livreur->user)
            ->post(route('livreur.tournees.colis.livrer', [$tournee, $premier]), ['nom_receptionnaire' => 'Rabe'])
            ->assertSessionHasNoErrors();

        // Un colis traité sur deux : toujours refusé
        $this->actingAs($livreur->user)->post(route('livreur.tournees.terminer', $tournee))->assertSessionHasErrors('tournee');

        $this->actingAs($livreur->user)
            ->post(route('livreur.tournees.colis.echec', [$tournee, $second]), ['motif_echec' => 'CLIENT_ABSENT'])
            ->assertSessionHasNoErrors();

        // Tous les colis sont traités : la tournée se termine
        $this->actingAs($livreur->user)->post(route('livreur.tournees.terminer', $tournee))->assertSessionHasNoErrors();
        $this->assertSame(\App\Enums\TourneeStatut::TERMINEE, $tournee->fresh()->statut);
    }

    public function test_les_colis_en_echec_peuvent_etre_reaffectes_a_une_nouvelle_tournee(): void
    {
        $livreur = Livreur::factory()->create();
        $tournee = $this->tourneeEnCours($livreur, 1);
        $colis = $tournee->colis->first();

        $this->actingAs($livreur->user)
            ->post(route('livreur.tournees.colis.echec', [$tournee, $colis]), ['motif_echec' => 'CLIENT_ABSENT']);
        $this->actingAs($livreur->user)->post(route('livreur.tournees.terminer', $tournee));

        $agent = User::factory()->agent()->create();
        $nouvelle = Tournee::factory()->create([
            'livreur_id' => $livreur->id,
            'date_tournee' => now()->addDay()->toDateString(),
            'statut' => TourneeStatut::PLANIFIEE,
        ]);

        // L'unité d'affectation est la commande : elle repart avec ses colis en échec, par l'écran d'affectation
        $this->actingAs($agent)
            ->post(route('gestion.affectation.store'), [
                'commandes' => [$colis->commande_id], 'mode' => 'existante', 'tournee_id' => $nouvelle->id,
            ])
            ->assertSessionHasNoErrors();

        $this->assertTrue($nouvelle->colis()->whereKey($colis->id)->exists());
    }

    // ---------- Accès ----------

    public function test_un_livreur_ne_voit_ni_n_execute_la_tournee_d_un_autre(): void
    {
        $titulaire = Livreur::factory()->create();
        $autre = Livreur::factory()->create();
        $tournee = $this->tourneeDuJour($titulaire, 1);

        $this->actingAs($titulaire->user)->get(route('livreur.tournees.show', $tournee))->assertOk();

        $this->actingAs($autre->user)->get(route('livreur.tournees.show', $tournee))->assertNotFound();
        $this->actingAs($autre->user)->post(route('livreur.tournees.demarrer', $tournee))->assertNotFound();

        $this->assertSame(TourneeStatut::PLANIFIEE, $tournee->fresh()->statut);
    }

    public function test_le_personnel_et_les_clients_n_ont_pas_acces_a_l_espace_livreur(): void
    {
        foreach (['agent', 'client', 'administrateur'] as $role) {
            $this->actingAs(User::factory()->{$role}()->create())
                ->get(route('livreur.tournees.index'))
                ->assertForbidden();
        }
    }

    public function test_le_livreur_signale_un_echec_avec_un_motif(): void
    {
        $livreur = \App\Models\Livreur::factory()->create();
        $commande = \App\Models\Commande::factory()->create(['statut' => \App\Enums\CommandeStatut::EN_LIVRAISON, 'montant' => 9000]);
        $colis = \App\Models\Colis::factory()->statut(\App\Enums\ColisStatut::EN_LIVRAISON)->create(['commande_id' => $commande->id]);
        $tournee = \App\Models\Tournee::factory()->create([
            'livreur_id' => $livreur->id,
            'statut' => \App\Enums\TourneeStatut::EN_COURS,
            'date_tournee' => now()->toDateString(),
        ]);
        $tournee->colis()->attach($colis->id);

        // Le motif est obligatoire et doit etre connu
        $this->actingAs($livreur->user)
            ->post(route('livreur.tournees.colis.echec', [$tournee, $colis]), [])
            ->assertSessionHasErrors('motif_echec');

        $this->actingAs($livreur->user)
            ->post(route('livreur.tournees.colis.echec', [$tournee, $colis]), ['motif_echec' => 'MOTIF_INCONNU'])
            ->assertSessionHasErrors('motif_echec');

        $this->assertSame(\App\Enums\ColisStatut::EN_LIVRAISON, $colis->fresh()->statut);

        $this->actingAs($livreur->user)
            ->post(route('livreur.tournees.colis.echec', [$tournee, $colis]), ['motif_echec' => 'CLIENT_ABSENT', 'commentaire' => 'Sonne deux fois'])
            ->assertSessionHasNoErrors();

        $livraison = \App\Models\Livraison::where('colis_id', $colis->id)->firstOrFail();
        $this->assertSame(\App\Enums\IssueLivraison::ECHEC, $livraison->issue);
        $this->assertSame(\App\Enums\ColisStatut::ECHEC_LIVRAISON, $colis->fresh()->statut);

        // La commande n'est plus "en livraison" : elle attend une nouvelle affectation
        $this->assertSame(\App\Enums\CommandeStatut::EN_PREPARATION, $commande->fresh()->statut);
    }
}