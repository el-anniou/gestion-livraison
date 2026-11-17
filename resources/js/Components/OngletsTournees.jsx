import { Link } from '@inertiajs/react';

const BASE = 'rounded-full px-4 py-1.5 text-sm font-medium transition ';
const ACTIF = 'bg-blue-800 text-white shadow-sm';
const INACTIF = 'bg-white text-slate-600 ring-1 ring-inset ring-slate-200 hover:bg-slate-50';

/** Les deux vues d'un même espace : la liste des tournées, et les commandes prêtes à y être affectées. */
export default function OngletsTournees({ actif, aAffecter }) {
    return (
        <div className="mb-4 flex flex-wrap gap-2">
            <Link href={route('gestion.tournees.index')} className={BASE + (actif === 'tournees' ? ACTIF : INACTIF)}>
                Tournées
            </Link>
            <Link href={route('gestion.affectation.index')} className={BASE + (actif === 'affecter' ? ACTIF : INACTIF)}>
                Commandes à affecter ({aAffecter})
            </Link>
        </div>
    );
}