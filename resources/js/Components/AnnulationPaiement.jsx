import InputError from '@/Components/InputError';
import TextInput from '@/Components/TextInput';
import { useForm } from '@inertiajs/react';
import { useState } from 'react';

/** Annulation d'un paiement : le motif est obligatoire et conservé (qui, quand, pourquoi). */
export default function AnnulationPaiement({ paiement }) {
    const [ouvert, setOuvert] = useState(false);
    const { data, setData, post, processing, errors, reset } = useForm({ motif_annulation: '' });

    const envoyer = (e) => {
        e.preventDefault();
        post(route('paiements.annuler', paiement.id), {
            preserveScroll: true,
            onSuccess: () => {
                reset();
                setOuvert(false);
            },
        });
    };

    if (!ouvert) {
        return (
            <button type="button" onClick={() => setOuvert(true)} className="text-sm text-red-600 hover:underline">
                Annuler ce paiement
            </button>
        );
    }

    return (
        <form onSubmit={envoyer} className="min-w-64 space-y-2">
            <TextInput
                value={data.motif_annulation}
                onChange={(e) => setData('motif_annulation', e.target.value)}
                placeholder="Motif de l'annulation (obligatoire)"
                className="block w-full"
                isFocused
            />
            <InputError message={errors.motif_annulation || errors.paiement} />
            <div className="flex items-center gap-3">
                <button
                    type="submit"
                    disabled={processing}
                    className="rounded-md bg-red-700 px-3 py-1 text-xs font-semibold uppercase tracking-widest text-white hover:bg-red-600 disabled:opacity-50"
                >
                    Confirmer
                </button>
                <button type="button" onClick={() => setOuvert(false)} className="text-sm text-gray-600 hover:underline">
                    Retour
                </button>
            </div>
        </form>
    );
}