import BoutonSupprimer from '@/Components/BoutonSupprimer';
import { Link, router } from '@inertiajs/react';

/** Actions possibles sur un colis, directement sur sa ligne dans la commande. Chaque bouton n'apparaît que s'il est possible. */
export default function ActionsColis({ colis }) {
    const droits = colis.droits;

    const avancer = () => router.post(route('colis.avancer', colis.id), {}, { preserveScroll: true });

    const annuler = () => {
        if (window.confirm('Annuler le colis ' + colis.reference + ' ?')) {
            router.post(route('colis.annuler', colis.id), {}, { preserveScroll: true });
        }
    };

    return (
        <div className="flex flex-wrap items-center justify-end gap-3 text-sm">
            {droits.avancer && (
                <button
                    type="button"
                    onClick={avancer}
                    className="rounded bg-indigo-700 px-2 py-1 text-xs font-semibold text-white hover:bg-indigo-600"
                >
                    Passer à : {droits.etape_suivante}
                </button>
            )}
            {droits.modifier && (
                <Link href={route('colis.edit', colis.id)} className="text-indigo-600 hover:underline">
                    Modifier
                </Link>
            )}
            {droits.annuler && (
                <button type="button" onClick={annuler} className="text-red-600 hover:underline">
                    Annuler
                </button>
            )}
            {droits.supprimer && (
                <BoutonSupprimer
                    url={route('colis.destroy', colis.id)}
                    confirmation={'Supprimer définitivement le colis ' + colis.reference + ' ?'}
                />
            )}
        </div>
    );
}