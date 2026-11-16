import { useEffect } from 'react';

/** Feuille qui monte du bas de l'écran (téléphone) ou fenêtre centrée (grand écran). Échap ou un clic à côté la ferme. */
export default function FeuilleBas({ ouvert, onFermer, titre, children }) {
    useEffect(() => {
        if (!ouvert) {
            return;
        }

        const echap = (e) => e.key === 'Escape' && onFermer();
        const precedent = document.body.style.overflow;

        document.addEventListener('keydown', echap);
        document.body.style.overflow = 'hidden';

        return () => {
            document.removeEventListener('keydown', echap);
            document.body.style.overflow = precedent;
        };
    }, [ouvert]);

    if (!ouvert) {
        return null;
    }

    return (
        <div className="fixed inset-0 z-50 flex items-end justify-center sm:items-center" role="dialog" aria-modal="true" aria-label={titre}>
            <div className="absolute inset-0 bg-slate-900/60" onClick={onFermer} />

            <div className="relative max-h-[92vh] w-full overflow-y-auto rounded-t-3xl bg-white p-6 shadow-2xl sm:max-w-md sm:rounded-3xl">
                <div className="mx-auto mb-4 h-1.5 w-12 rounded-full bg-slate-200 sm:hidden" />

                <div className="flex items-start justify-between gap-3">
                    <h3 className="text-lg font-semibold text-slate-900">{titre}</h3>
                    <button
                        type="button"
                        onClick={onFermer}
                        aria-label="Fermer"
                        className="-mr-2 -mt-1 rounded-full p-2 text-slate-400 hover:bg-slate-100 hover:text-slate-600"
                    >
                        <svg className="h-5 w-5" fill="none" stroke="currentColor" strokeWidth="2" viewBox="0 0 24 24">
                            <path strokeLinecap="round" d="M6 6l12 12M18 6 6 18" />
                        </svg>
                    </button>
                </div>

                <div className="mt-4">{children}</div>
            </div>
        </div>
    );
}