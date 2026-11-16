<?php

namespace Tests\Feature;

use App\Enums\ColisStatut;
use App\Enums\CommandeStatut;
use App\Enums\PaiementStatut;
use App\Enums\TourneeStatut;
use App\Models\Colis;
use App\Models\Commande;
use App\Models\Paiement;
use App\Models\Tournee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccueilPersonnelTest extends TestCase
{
    use RefreshDatabase;

    private function commande(CommandeStatut $statut, array $colis = [], array $attributs = []): Commande
    {
        $commande = Commande::factory()->create(array_merge(['statut' => $statut], $attributs));

        foreach ($colis as $statutColis) {
            Colis::factory()->statut($statutColis)->create(['commande_id' => $commande->id]);
        }

        return $commande;
    }

    public function test_l_accueil_du_personnel_compte_ce_qu_il_y_a_a_faire(): void
    {
        $agent = User::factory()->agent()->create();

        // À traiter : 2 commandes en attente
        $this->commande(CommandeStatut::EN_ATTENTE, [], ['montant' => 0]);
        $this->commande(CommandeStatut::EN_ATTENTE, [ColisStatut::CREE]);

        // À réceptionner : une commande confirmée dont un colis n'est pas à l'agence
        $this->commande(CommandeStatut::CONFIRMEE, [ColisStatut::CREE, ColisStatut::ARRIVE_AGENCE]);

        // À affecter : une commande dont tous les colis sont à l'agence
        $this->commande(CommandeStatut::EN_PREPARATION, [ColisStatut::ARRIVE_AGENCE, ColisStatut::ARRIVE_AGENCE]);

        // Livrées non payées : une commande livrée sans paiement, une payée
        $this->commande(CommandeStatut::LIVREE, [ColisStatut::LIVRE], ['montant' => 8000]);
        $payee = $this->commande(CommandeStatut::LIVREE, [ColisStatut::LIVRE], ['montant' => 8000]);
        Paiement::factory()->create(['commande_id' => $payee->id, 'montant' => 8000]);

        // Paiement à valider
        $enAttente = $this->commande(CommandeStatut::EN_PREPARATION, [], ['montant' => 5000]);
        Paiement::factory()->create(['commande_id' => $enAttente->id, 'montant' => 5000, 'statut' => PaiementStatut::EN_ATTENTE]);

        // Tournées du jour : une planifiée et une en cours aujourd'hui, une hier
        Tournee::factory()->create(['statut' => TourneeStatut::PLANIFIEE, 'date_tournee' => now()->toDateString()]);
        Tournee::factory()->create(['statut' => TourneeStatut::EN_COURS, 'date_tournee' => now()->toDateString()]);
        Tournee::factory()->create(['statut' => TourneeStatut::PLANIFIEE, 'date_tournee' => now()->subDay()->toDateString()]);

        $cartes = collect($this->actingAs($agent)->get(route('dashboard'))->viewData('page')['props']['afaire'])->keyBy('cle');

        $this->assertSame(2, $cartes['a_traiter']['nombre']);
        $this->assertSame(1, $cartes['a_receptionner']['nombre']);
        $this->assertSame(1, $cartes['a_affecter']['nombre']);
        $this->assertSame(2, $cartes['tournees_du_jour']['nombre']);
        $this->assertSame(1, $cartes['impayees']['nombre']);
        $this->assertSame(1, $cartes['a_valider']['nombre']);

        // Chaque carte mène à une liste : l'adresse est bien celle de la page attendue
        $this->assertStringContainsString('a_traiter=1', $cartes['a_traiter']['url']);
        $this->assertStringContainsString('impayees=1', $cartes['impayees']['url']);
        $this->assertSame(route('gestion.affectation.index'), $cartes['a_affecter']['url']);
    }

    public function test_les_compteurs_de_l_accueil_correspondent_aux_listes_filtrees(): void
    {
        $agent = User::factory()->agent()->create();

        $this->commande(CommandeStatut::EN_ATTENTE, [ColisStatut::CREE]);
        $this->commande(CommandeStatut::CONFIRMEE, [ColisStatut::EN_TRANSIT]);
        $this->commande(CommandeStatut::LIVREE, [ColisStatut::LIVRE], ['montant' => 8000]);

        $cartes = collect($this->actingAs($agent)->get(route('dashboard'))->viewData('page')['props']['afaire'])->keyBy('cle');

        foreach (['a_traiter', 'a_receptionner', 'impayees'] as $cle) {
            $liste = $this->actingAs($agent)->get(route('commandes.index', [$cle => 1]))->viewData('page')['props']['commandes'];

            $this->assertSame($cartes[$cle]['nombre'], $liste['total'], $cle);
        }
    }

    public function test_les_clients_et_les_livreurs_n_ont_pas_de_liste_a_faire(): void
    {
        foreach (['client', 'livreur'] as $role) {
            $props = $this->actingAs(User::factory()->{$role}()->create())->get(route('dashboard'))->viewData('page')['props'];

            $this->assertSame([], $props['afaire']);
        }
    }
}