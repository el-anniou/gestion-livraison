<?php

namespace Tests\Feature;

use App\Enums\ColisStatut;
use App\Enums\CommandeStatut;
use App\Enums\IssueLivraison;
use App\Enums\PaiementStatut;
use App\Enums\StatutCompte;
use App\Enums\TourneeStatut;
use App\Models\Client;
use App\Models\Colis;
use App\Models\Commande;
use App\Models\HistoriqueStatut;
use App\Models\Livraison;
use App\Models\Paiement;
use App\Models\Tournee;
use App\Models\User;
use App\Models\Zone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Tests\TestCase;

class TableauDeBordTest extends TestCase
{
    use RefreshDatabase;

    private function props(User $user, array $requete = []): array
    {
        return $this->actingAs($user)->get(route('dashboard', $requete))->viewData('page')['props'];
    }

    private function tableau(User $user, array $requete = []): ?array
    {
        return $this->props($user, $requete)['tableau'];
    }

    private function kpis(array $tableau): Collection
    {
        return collect($tableau['kpis'])->keyBy('cle');
    }

    // ---------- Indicateurs ----------

    public function test_les_commandes_de_la_periode_sont_comparees_a_la_periode_precedente(): void
    {
        $admin = User::factory()->administrateur()->create();

        foreach ([0, 1, 3] as $jours) {
            Commande::factory()->create(['date_commande' => now()->subDays($jours)]);
        }
        Commande::factory()->create(['date_commande' => now()->subDays(10)]); // période précédente
        Commande::factory()->create(['date_commande' => now()->subDays(40)]); // hors des deux périodes

        $kpi = $this->kpis($this->tableau($admin))['commandes'];

        $this->assertSame(3, $kpi['valeur']);
        $this->assertSame(200, $kpi['variation']); // de 1 à 3 : + 200 %
        $this->assertCount(7, $kpi['serie']);
    }

    public function test_les_livraisons_et_le_taux_de_reussite(): void
    {
        $admin = User::factory()->administrateur()->create();

        foreach (range(1, 2) as $_) {
            Livraison::factory()->create(['issue' => IssueLivraison::SUCCES, 'date_heure' => now()]);
        }
        Livraison::factory()->create(['issue' => IssueLivraison::ECHEC, 'date_heure' => now()]);
        Livraison::factory()->create(['issue' => IssueLivraison::SUCCES, 'date_heure' => now()->subDays(10)]);

        $kpis = $this->kpis($this->tableau($admin));

        $this->assertSame(2, $kpis['livraisons']['valeur']);
        $this->assertSame(100, $kpis['livraisons']['variation']); // de 1 à 2
        $this->assertSame(67, $kpis['taux']['valeur']);           // 2 réussies sur 3
        $this->assertSame('pourcentage', $kpis['taux']['format']);
    }

    public function test_le_taux_est_vide_sans_livraison(): void
    {
        $kpis = $this->kpis($this->tableau(User::factory()->administrateur()->create()));

        $this->assertNull($kpis['taux']['valeur']);
    }

    public function test_l_encaisse_ne_compte_que_les_paiements_valides_et_les_impayes_les_commandes_livrees_sans_paiement(): void
    {
        $admin = User::factory()->administrateur()->create();
        $commande = Commande::factory()->create(['statut' => CommandeStatut::EN_PREPARATION, 'montant' => 9000, 'date_commande' => now()->subDays(30)]);

        Paiement::factory()->create(['commande_id' => $commande->id, 'montant' => 9000, 'date_paiement' => now(), 'statut' => PaiementStatut::PAYE]);
        Paiement::factory()->create(['commande_id' => $commande->id, 'montant' => 5000, 'date_paiement' => now(), 'statut' => PaiementStatut::EN_ATTENTE]);
        Paiement::factory()->annule()->create(['commande_id' => $commande->id, 'montant' => 7000, 'date_paiement' => now()]);

        Commande::factory()->create(['statut' => CommandeStatut::LIVREE, 'montant' => 8000, 'date_commande' => now()->subDays(30)]);

        $kpis = $this->kpis($this->tableau($admin));

        $this->assertSame(9000, $kpis['encaisse']['valeur']);
        $this->assertSame(8000, $kpis['impayes']['valeur']);
        $this->assertStringContainsString('1 commande', $kpis['impayes']['detail']);
    }

    public function test_les_echecs_a_traiter_comptent_les_colis_en_echec(): void
    {
        Colis::factory()->count(2)->statut(ColisStatut::ECHEC_LIVRAISON)->create();
        Colis::factory()->statut(ColisStatut::LIVRE)->create();

        $kpi = $this->kpis($this->tableau(User::factory()->agent()->create()))['echecs'];

        $this->assertSame(2, $kpi['valeur']);
        $this->assertSame('rouge', $kpi['ton']);
    }

    // ---------- Période et courbe ----------

    public function test_la_courbe_a_un_point_par_jour_et_la_periode_se_choisit(): void
    {
        $admin = User::factory()->administrateur()->create();
        Commande::factory()->create(['date_commande' => now()]);

        $tableau = $this->tableau($admin, ['periode' => 30]);

        $this->assertSame(30, $tableau['periode']);
        $this->assertCount(30, $tableau['courbe']);

        $courbe = $tableau['courbe'];
        $this->assertSame(today()->subDays(29)->toDateString(), $courbe[0]['jour']);
        $this->assertSame(today()->toDateString(), end($courbe)['jour']);
        $this->assertSame(1, end($courbe)['commandes']);

        $this->assertSame(90, $this->tableau($admin, ['periode' => 90])['periode']);
    }

    public function test_une_periode_inconnue_revient_a_sept_jours(): void
    {
        $admin = User::factory()->administrateur()->create();

        foreach ([5, 0, -3, 365] as $periode) {
            $this->assertSame(7, $this->tableau($admin, ['periode' => $periode])['periode']);
        }

        $this->assertSame(7, $this->tableau($admin)['periode']);
    }

    // ---------- L'argent est réservé à l'administrateur ----------

    public function test_l_agent_ne_voit_aucun_montant_d_argent(): void
    {
        Zone::create(['nom' => '1er arrondissement', 'description' => '', 'tarif_base' => 2000, 'statut' => StatutCompte::ACTIF]);
        $zone = Zone::first();
        Commande::factory()->create(['zone_id' => $zone->id, 'montant' => 5000, 'date_commande' => now()]);

        $tableau = $this->tableau(User::factory()->agent()->create());

        $this->assertFalse($tableau['finances']);
        $this->assertFalse($this->kpis($tableau)->has('encaisse'));
        $this->assertFalse($this->kpis($tableau)->has('impayes'));
        $this->assertTrue($this->kpis($tableau)->has('colis_en_cours'));
        $this->assertArrayNotHasKey('encaisse', $tableau['courbe'][0]);
        $this->assertNull($tableau['zones'][0]['montant']);
    }

    public function test_l_administrateur_voit_l_argent_et_les_montants_par_zone(): void
    {
        $a = Zone::create(['nom' => '1er arrondissement', 'description' => '', 'tarif_base' => 2000, 'statut' => StatutCompte::ACTIF]);
        $b = Zone::create(['nom' => '2e arrondissement', 'description' => '', 'tarif_base' => 3000, 'statut' => StatutCompte::ACTIF]);

        Commande::factory()->count(2)->create(['zone_id' => $a->id, 'montant' => 5000, 'date_commande' => now()]);
        Commande::factory()->create(['zone_id' => $b->id, 'montant' => 7000, 'date_commande' => now()]);

        $tableau = $this->tableau(User::factory()->administrateur()->create());

        $this->assertTrue($tableau['finances']);
        $this->assertTrue($this->kpis($tableau)->has('encaisse'));
        $this->assertArrayHasKey('encaisse', $tableau['courbe'][0]);

        // Classées de la plus demandée à la moins demandée
        $this->assertSame(['1er arrondissement', '2e arrondissement'], array_column($tableau['zones'], 'nom'));
        $this->assertSame([2, 1], array_column($tableau['zones'], 'commandes'));
        $this->assertSame([10000, 7000], array_column($tableau['zones'], 'montant'));
    }

    // ---------- Répartition, tournées, activité ----------

    public function test_la_repartition_des_colis_de_la_periode_par_statut(): void
    {
        Colis::factory()->count(2)->statut(ColisStatut::LIVRE)->create();
        Colis::factory()->statut(ColisStatut::ECHEC_LIVRAISON)->create();

        $parStatut = collect($this->tableau(User::factory()->agent()->create())['statuts_colis'])->keyBy('statut');

        $this->assertSame(2, $parStatut['LIVRE']['nombre']);
        $this->assertSame(1, $parStatut['ECHEC_LIVRAISON']['nombre']);
        $this->assertSame(0, $parStatut['CREE']['nombre']);
        $this->assertCount(count(ColisStatut::cases()), $parStatut);
    }

    public function test_les_tournees_du_jour_donnent_leur_progression(): void
    {
        $tournee = Tournee::factory()->create(['statut' => TourneeStatut::EN_COURS, 'date_tournee' => today()->toDateString()]);

        foreach ([ColisStatut::LIVRE, ColisStatut::ECHEC_LIVRAISON, ColisStatut::EN_LIVRAISON] as $i => $statut) {
            $tournee->colis()->attach(Colis::factory()->statut($statut)->create()->id, ['ordre' => $i + 1]);
        }

        Tournee::factory()->create(['statut' => TourneeStatut::ANNULEE, 'date_tournee' => today()->toDateString()]);
        Tournee::factory()->create(['statut' => TourneeStatut::PLANIFIEE, 'date_tournee' => today()->addDays(3)->toDateString()]);

        $tournees = $this->tableau(User::factory()->agent()->create())['tournees'];

        $this->assertCount(1, $tournees);
        $this->assertSame(
            ['total' => 3, 'livres' => 1, 'echecs' => 1, 'restants' => 1, 'progression' => 67],
            collect($tournees[0])->only(['total', 'livres', 'echecs', 'restants', 'progression'])->all()
        );
    }

    public function test_une_tournee_en_cours_reste_affichee_meme_si_elle_date_d_hier(): void
    {
        Tournee::factory()->create(['statut' => TourneeStatut::EN_COURS, 'date_tournee' => today()->subDay()->toDateString()]);

        $this->assertCount(1, $this->tableau(User::factory()->agent()->create())['tournees']);
    }

    public function test_l_activite_regroupe_statuts_commandes_et_paiements_les_plus_recents_d_abord(): void
    {
        $agent = User::factory()->agent()->create();
        $commande = Commande::factory()->create(['date_commande' => now()->subMinutes(30), 'montant' => 5000]);
        $colis = Colis::factory()->statut(ColisStatut::ARRIVE_AGENCE)->create(['commande_id' => $commande->id]);

        Paiement::factory()->create(['commande_id' => $commande->id, 'date_paiement' => now()->subMinutes(10), 'montant' => 5000]);
        HistoriqueStatut::create([
            'colis_id' => $colis->id, 'user_id' => $agent->id,
            'ancien_statut' => ColisStatut::EN_TRANSIT, 'nouveau_statut' => ColisStatut::ARRIVE_AGENCE,
        ]);

        $activite = $this->tableau($agent)['activite'];

        $this->assertSame(['colis', 'paiement', 'commande'], array_column($activite, 'type'));
        $this->assertStringContainsString($colis->reference, $activite[0]['texte']);
        $this->assertStringContainsString('5 000 Ar', $activite[1]['texte']);
        $this->assertStringContainsString($commande->reference, $activite[2]['texte']);
    }

    // ---------- Qui reçoit quoi ----------

    public function test_seul_le_personnel_recoit_le_tableau_de_bord(): void
    {
        foreach (['administrateur', 'agent'] as $role) {
            $this->assertIsArray($this->tableau(User::factory()->{$role}()->create()));
        }

        foreach (['client', 'livreur'] as $role) {
            $this->assertNull($this->tableau(User::factory()->{$role}()->create()));
        }
    }

    public function test_le_client_recoit_la_vitrine_des_tarifs_et_le_suivi_de_ses_commandes(): void
    {
        Zone::create(['nom' => '1er arrondissement', 'description' => 'Centre-ville : Analakely, Isotry', 'tarif_base' => 2000, 'statut' => StatutCompte::ACTIF]);

        $client = Client::factory()->create();
        Commande::factory()->create(['client_id' => $client->id, 'statut' => CommandeStatut::EN_PREPARATION, 'date_commande' => now()->subDay()]);
        Commande::factory()->create(['client_id' => $client->id, 'statut' => CommandeStatut::LIVREE, 'date_commande' => now()->subDays(5)]);
        $derniere = Commande::factory()->create(['client_id' => $client->id, 'statut' => CommandeStatut::CONFIRMEE, 'date_commande' => now()]);

        $props = $this->props($client->user);

        $this->assertSame('1er arrondissement', $props['grille']['zones'][0]['nom']);
        $this->assertSame(2000, $props['grille']['zones'][0]['tarif_base']);
        $this->assertArrayHasKey('a_partir_de', $props['grille']);

        $this->assertSame(2, $props['suivi']['en_cours']);
        $this->assertSame(1, $props['suivi']['livrees']);
        $this->assertTrue($props['suivi']['peut_commander']);
        $this->assertSame($derniere->reference, $props['suivi']['derniere']['reference']);

        // Le client ne reçoit rien du pilotage
        $this->assertNull($props['tableau']);
        $this->assertSame([], $props['afaire']);
    }

    public function test_le_personnel_et_le_livreur_ne_recoivent_pas_la_vitrine(): void
    {
        foreach (['administrateur', 'agent', 'livreur'] as $role) {
            $props = $this->props(User::factory()->{$role}()->create());

            $this->assertNull($props['grille']);
            $this->assertNull($props['suivi']);
        }
    }

    public function test_le_livreur_voit_ses_tournees_a_effectuer(): void
    {
        $livreur = \App\Models\Livreur::factory()->create();
        $enCours = Tournee::factory()->create(['livreur_id' => $livreur->id, 'statut' => TourneeStatut::EN_COURS, 'date_tournee' => today()->toDateString()]);
        Tournee::factory()->create(['livreur_id' => $livreur->id, 'statut' => TourneeStatut::PLANIFIEE, 'date_tournee' => today()->addDay()->toDateString()]);
        Tournee::factory()->create(['livreur_id' => $livreur->id, 'statut' => TourneeStatut::TERMINEE, 'date_tournee' => today()->subDay()->toDateString()]);

        $resume = $this->props($livreur->user)['livreur'];

        $this->assertSame(2, $resume['a_effectuer']);
        $this->assertSame($enCours->reference, $resume['en_cours']);
    }
}