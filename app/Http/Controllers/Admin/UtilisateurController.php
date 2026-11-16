<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Enums\StatutCompte;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UtilisateurRequest;
use App\Models\User;
use App\Services\UtilisateurService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class UtilisateurController extends Controller
{
    private const ROLES = ['ADMINISTRATEUR' => 'Administrateur', 'AGENT' => 'Agent'];

    public function __construct(private UtilisateurService $service) {}

    public function index(Request $request): Response
    {
        $acteur = $request->user();

        $f = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'role' => ['nullable', Rule::in(array_keys(self::ROLES))],
            'statut' => ['nullable', Rule::enum(StatutCompte::class)],
        ]);

        $utilisateurs = User::query()
            // U2 : seuls les comptes du personnel apparaissent ici
            ->whereIn('role', array_keys(self::ROLES))
            ->whereNull('supprime_le')
            ->when($f['q'] ?? null, fn ($q, $terme) => $q->where(fn ($w) => $w
                ->where('nom', 'like', "%{$terme}%")
                ->orWhere('prenom', 'like', "%{$terme}%")
                ->orWhere('email', 'like', "%{$terme}%")
                ->orWhere('telephone', 'like', "%{$terme}%")))
            ->when($f['role'] ?? null, fn ($q, $role) => $q->where('role', $role))
            ->when($f['statut'] ?? null, fn ($q, $statut) => $q->where('statut', $statut))
            ->orderBy('nom')
            ->orderBy('prenom')
            ->paginate(10)
            ->withQueryString()
            ->through(function (User $u) use ($acteur) {
                $actif = $this->valeur($u->statut) === StatutCompte::ACTIF->value;
                $bascule = $actif ? StatutCompte::INACTIF : StatutCompte::ACTIF;
                $raisonStatut = $this->service->obstacleStatut($u, $bascule, $acteur);

                return [
                    'id' => $u->id,
                    'nom' => $u->nom,
                    'prenom' => $u->prenom,
                    'email' => $u->email,
                    'telephone' => $u->telephone,
                    'role' => $this->valeur($u->role),
                    'role_libelle' => self::ROLES[$this->valeur($u->role)] ?? '',
                    'statut' => $this->valeur($u->statut),
                    'est_moi' => $u->is($acteur),
                    'droits' => [
                        'bascule' => $bascule->value,
                        'statut' => $raisonStatut === null,
                        'raison_statut' => $raisonStatut,
                        'supprimer' => $this->service->obstacleSuppression($u, $acteur) === null,
                    ],
                ];
            });

        return Inertia::render('Admin/Utilisateurs/Index', [
            'utilisateurs' => $utilisateurs,
            'filtres' => $request->only(['q', 'role', 'statut']),
            'roles' => self::ROLES,
            'statuts' => StatutCompte::options(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/Utilisateurs/Form', [
            'utilisateur' => null,
            'roles' => self::ROLES,
        ]);
    }

    public function store(UtilisateurRequest $request): RedirectResponse
    {
        $this->service->creer($request->validated());

        return redirect()->route('admin.utilisateurs.index')->with('success', 'Compte créé.');
    }

    public function edit(Request $request, User $utilisateur): Response
    {
        $this->exigerPersonnel($utilisateur);

        return Inertia::render('Admin/Utilisateurs/Form', [
            'utilisateur' => [
                'id' => $utilisateur->id,
                'nom' => $utilisateur->nom,
                'prenom' => $utilisateur->prenom,
                'email' => $utilisateur->email,
                'telephone' => $utilisateur->telephone,
                'role' => $this->valeur($utilisateur->role),
                'est_moi' => $utilisateur->is($request->user()),
            ],
            'roles' => self::ROLES,
        ]);
    }

    public function update(UtilisateurRequest $request, User $utilisateur): RedirectResponse
    {
        $this->exigerPersonnel($utilisateur);

        $this->service->modifier($utilisateur, $request->validated(), $request->user());

        return redirect()->route('admin.utilisateurs.index')->with('success', 'Compte modifié.');
    }

    public function statut(Request $request, User $utilisateur): RedirectResponse
    {
        $this->exigerPersonnel($utilisateur);

        $donnees = $request->validate(['statut' => ['required', Rule::enum(StatutCompte::class)]]);

        $this->service->changerStatut($utilisateur, StatutCompte::from($donnees['statut']), $request->user());

        return back()->with('success', $donnees['statut'] === StatutCompte::ACTIF->value ? 'Compte réactivé.' : 'Compte désactivé.');
    }

    public function destroy(Request $request, User $utilisateur): RedirectResponse
    {
        $this->exigerPersonnel($utilisateur);

        $this->service->supprimer($utilisateur, $request->user());

        return redirect()->route('admin.utilisateurs.index')->with('success', 'Compte supprimé.');
    }

    /** U2 : un client ou un livreur n'existe pas pour cet écran. */
    private function exigerPersonnel(User $utilisateur): void
    {
        abort_unless($this->service->estPersonnel($utilisateur), 404);
    }

    private function valeur(mixed $champ): string
    {
        return $champ instanceof \BackedEnum ? $champ->value : (string) $champ;
    }
}