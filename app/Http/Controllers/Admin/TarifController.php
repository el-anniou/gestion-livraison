<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\TarifRequest;
use App\Models\Tarif;
use App\Models\Zone;
use App\Services\SuppressionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TarifController extends Controller
{
    public function index(Request $request): Response
    {
        $zone = $request->string('zone')->toString();

        $tarifs = Tarif::query()
            ->with('zone:id,nom')
            ->when($zone === 'generale', fn ($q) => $q->whereNull('zone_id'))
            ->when(ctype_digit($zone), fn ($q) => $q->where('zone_id', (int) $zone))
            ->orderBy('zone_id')
            ->orderBy('poids_min')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Admin/Tarifs/Index', [
            'tarifs' => $tarifs,
            'zones' => Zone::orderBy('nom')->get(['id', 'nom']),
            'filtres' => $request->only('zone'),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/Tarifs/Form', [
            'tarif' => null,
            'zones' => Zone::orderBy('nom')->get(['id', 'nom']),
        ]);
    }

    public function store(TarifRequest $request): RedirectResponse
    {
        Tarif::create($request->validated());

        return redirect()->route('admin.tarifs.index')->with('success', 'Tranche de tarif créée.');
    }

    public function edit(Tarif $tarif): Response
    {
        return Inertia::render('Admin/Tarifs/Form', [
            'tarif' => $tarif,
            'zones' => Zone::orderBy('nom')->get(['id', 'nom']),
        ]);
    }

    public function update(TarifRequest $request, Tarif $tarif): RedirectResponse
    {
        $tarif->update($request->validated());

        return redirect()->route('admin.tarifs.index')->with('success', 'Tranche de tarif modifiée.');
    }

    /** Un tarif n'est référencé par rien : les montants des commandes sont figés. */
    public function destroy(Tarif $tarif, SuppressionService $suppressions): RedirectResponse
    {
        $suppressions->supprimerTarif($tarif);

        return redirect()->route('admin.tarifs.index')->with('success', 'Tranche de tarif supprimée.');
    }
}