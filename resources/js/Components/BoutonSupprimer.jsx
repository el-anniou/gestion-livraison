import { router } from '@inertiajs/react';

/** Bouton de suppression avec confirmation. À n'afficher que si la suppression est possible. */
export default function BoutonSupprimer({ url, libelle = 'Supprimer', confirmation = 'Supprimer définitivement ?', className = '' }) {
    const supprimer = () => {
        if (window.confirm(confirmation)) {
            router.delete(url, { preserveScroll: true });
        }
    };

    return (
        <button type="button" onClick={supprimer} className={'text-sm text-red-600 hover:underline ' + className}>
            {libelle}
        </button>
    );
}