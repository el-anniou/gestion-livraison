<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StatutCompte;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ZoneRequest;
use App\Models\Zone;
use App\Services\SuppressionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ZoneController extends Controller
{
    public function index(Request $request): Response
    {
        $zones = Zone::query()
            ->withCount('commandes')
            ->when($request->string('q')->toString(), fn ($q, $terme) => $q->where('nom', 'like', "%{$terme}%"))
            ->orderBy('nom')
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('Admin/Zones/Index', [
            'zones' => $zones,
            'filtres' => $request->only('q'),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/Zones/Form', [
            'zone' => null,
            'statuts' => StatutCompte::options(),
        ]);
    }

    public function store(ZoneRequest $request): RedirectResponse
    {
        Zone::create($request->validated());

        return redirect()->route('admin.zones.index')->with('success', 'Zone créée.');
    }

    public function edit(Zone $zone): Response
    {
        return Inertia::render('Admin/Zones/Form', [
            'zone' => $zone,
            'statuts' => StatutCompte::options(),
        ]);
    }

    public function update(ZoneRequest $request, Zone $zone): RedirectResponse
    {
        $zone->update($request->validated());

        return redirect()->route('admin.zones.index')->with('success', 'Zone modifiée.');
    }

    /** Suppression possible seulement si aucune commande n'y est rattachée (sinon : désactivation). */
    public function destroy(Zone $zone, SuppressionService $suppressions): RedirectResponse
    {
        $suppressions->supprimerZone($zone);

        return redirect()->route('admin.zones.index')->with('success', 'Zone supprimée.');
    }
}