<?php

namespace Tests\Feature;

use App\Enums\ColisStatut;
use App\Enums\PaiementStatut;
use App\Enums\StatutLivreur;
use App\Models\Client;
use App\Models\Colis;
use App\Models\Commande;
use App\Models\Livreur;
use App\Models\Paiement;
use App\Models\Tarif;
use App\Models\Tournee;
use App\Models\Zone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DonneesDemoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_les_quantites_de_demonstration_sont_correctes(): void
    {
        $this->assertSame(40, Commande::count());
        $this->assertSame(15, Client::count());
        $this->assertSame(6, Livreur::count());
        $this->assertSame(6, Zone::count());
        $this->assertSame(4, Tarif::count());
        $this->assertSame(12, Tournee::count());
        $this->assertSame(16, Paiement::count());
    }

    /** RM06 : le dernier changement enregistré correspond toujours au statut actuel du colis. */
    public function test_l_historique_de_chaque_colis_correspond_a_son_statut(): void
    {
        foreach (Colis::all() as $colis) {
            $dernier = $colis->historiques()->orderBy('id')->get()->last();

            $this->assertNotNull($dernier, "Colis {$colis->reference} sans historique");
            $this->assertSame($colis->statut, $dernier->nouveau_statut);
        }
    }

    /** RM07 : chaque commande livrée est payée une seule fois, du montant exact. */
    public function test_chaque_commande_livree_est_payee_du_montant_exact(): void
    {
        $livrees = Commande::where('statut', 'LIVREE')->with('paiements')->get();
        $this->assertCount(16, $livrees);

        foreach ($livrees as $commande) {
            $payes = $commande->paiements->where('statut', PaiementStatut::PAYE);

            $this->assertCount(1, $payes);
            $this->assertSame($commande->montant, $payes->first()->montant);
        }
    }

    /** RM02 : seuls des livreurs ACTIF ont des tournées actives. */
    public function test_les_tournees_actives_appartiennent_a_des_livreurs_actifs(): void
    {
        $actives = Tournee::whereIn('statut', ['PLANIFIEE', 'EN_COURS'])->with('livreur')->get();

        $this->assertCount(3, $actives);

        foreach ($actives as $tournee) {
            $this->assertSame(StatutLivreur::ACTIF, $tournee->livreur->statut);
        }
    }

    /** RM10 : un livreur n'a pas deux tournées actives le même jour. */
    public function test_aucun_livreur_n_a_deux_tournees_actives_le_meme_jour(): void
    {
        $groupes = Tournee::whereIn('statut', ['PLANIFIEE', 'EN_COURS'])->get()
            ->groupBy(fn (Tournee $t) => $t->livreur_id . '|' . $t->date_tournee->toDateString());

        foreach ($groupes as $groupe) {
            $this->assertCount(1, $groupe);
        }
    }

    /** RM09 : un colis d'une commande annulée n'est affecté à aucune tournée. */
    public function test_les_commandes_annulees_n_ont_aucune_tournee(): void
    {
        $annulees = Commande::where('statut', 'ANNULEE')->with('colis')->get();
        $this->assertCount(3, $annulees);

        foreach ($annulees as $commande) {
            foreach ($commande->colis as $colis) {
                $this->assertSame(ColisStatut::ANNULE, $colis->statut);
                $this->assertCount(0, $colis->tournees);
            }
        }
    }
}