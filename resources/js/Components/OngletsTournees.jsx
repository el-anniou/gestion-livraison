import { Link } from '@inertiajs/react';

const BASE = 'rounded-md px-4 py-2 text-sm font-medium ';
const ACTIF = 'bg-gray-800 text-white';
const INACTIF = 'bg-white text-gray-700 shadow-sm hover:bg-gray-50';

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