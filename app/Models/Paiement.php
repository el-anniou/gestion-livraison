<?php

namespace App\Models;

use App\Enums\ModePaiement;
use App\Enums\PaiementStatut;
use App\Models\Concerns\GenereReference;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Paiement extends Model
{
    use HasFactory, GenereReference;

    const PREFIXE_REFERENCE = 'PAI';

    // statut, saisi_par, reference et les champs d'annulation sont fixés par PaiementService
    protected $fillable = ['commande_id', 'montant', 'mode_paiement', 'date_paiement'];

    protected function casts(): array
    {
        return [
            'montant' => 'integer',
            'mode_paiement' => ModePaiement::class,
            'date_paiement' => 'datetime',
            'statut' => PaiementStatut::class,
            'annule_le' => 'datetime',
        ];
    }

    public function commande(): BelongsTo
    {
        return $this->belongsTo(Commande::class);
    }

    public function saisiPar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'saisi_par');
    }

    public function annulePar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'annule_par');
    }

    public function test_les_onglets_a_receptionner_et_livrees_non_payees_filtrent_la_liste(): void
    {
        $aReceptionner = $this->commandeAvecColis(CommandeStatut::CONFIRMEE, [ColisStatut::CREE, ColisStatut::PRIS_EN_CHARGE]);
        $this->commandeAvecColis(CommandeStatut::EN_PREPARATION, [ColisStatut::ARRIVE_AGENCE]); // tous à l'agence : rien à réceptionner

        $impayee = Commande::factory()->create(['statut' => CommandeStatut::LIVREE, 'montant' => 9000]);
        $payee = Commande::factory()->create(['statut' => CommandeStatut::LIVREE, 'montant' => 9000]);
        Paiement::factory()->create(['commande_id' => $payee->id, 'montant' => 9000]);

        $liste = fn (array $filtre) => collect(
            $this->actingAs($this->agent)->get(route('commandes.index', $filtre))->viewData('page')['props']['commandes']['data']
        )->pluck('reference')->all();

        $this->assertSame([$aReceptionner->reference], $liste(['a_receptionner' => 1]));
        $this->assertSame([$impayee->reference], $liste(['impayees' => 1]));

        // Les onglets sont réservés au personnel : pour un client, le filtre est ignoré
        $this->assertCount(1, $this->actingAs($payee->client->user)->get(route('commandes.index', ['impayees' => 1]))->viewData('page')['props']['commandes']['data']);
    }
}