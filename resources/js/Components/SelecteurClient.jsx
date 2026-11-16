import { CLASSE_CHAMP, Champ } from '@/Components/Ui';
import { useEffect, useState } from 'react';

/** Choix d'un client par recherche : nom, prénom, téléphone ou e-mail. Les résultats viennent du serveur. */
export default function SelecteurClient({ onChoisir, erreur }) {
    const [terme, setTerme] = useState('');
    const [resultats, setResultats] = useState([]);
    const [ouvert, setOuvert] = useState(false);
    const [choisi, setChoisi] = useState(null);

    useEffect(() => {
        if (!ouvert) {
            return;
        }

        const controleur = new AbortController();

        // Petite attente : on n'interroge pas le serveur à chaque frappe
        const minuteur = setTimeout(() => {
            fetch(route('gestion.clients.recherche', { q: terme }), {
                headers: { Accept: 'application/json' },
                signal: controleur.signal,
            })
                .then((reponse) => (reponse.ok ? reponse.json() : []))
                .then(setResultats)
                .catch(() => {});
        }, 250);

        return () => {
            clearTimeout(minuteur);
            controleur.abort();
        };
    }, [terme, ouvert]);

    const choisir = (client) => {
        setChoisi(client);
        setOuvert(false);
        onChoisir(client.id);
    };

    const changer = () => {
        setChoisi(null);
        setTerme('');
        onChoisir('');
    };

    return (
        <Champ id="recherche_client" libelle="Client" erreur={erreur}>
            {choisi ? (
                <div className="flex items-center justify-between rounded-lg border border-blue-200 bg-blue-50 px-4 py-3 text-sm">
                    <span className="font-medium text-blue-900">{choisi.libelle}</span>
                    <button type="button" onClick={changer} className="font-medium text-blue-700 hover:underline">
                        Changer
                    </button>
                </div>
            ) : (
                <div className="relative">
                    <input
                        id="recherche_client"
                        className={CLASSE_CHAMP}
                        value={terme}
                        placeholder="Nom, prénom, téléphone ou e-mail"
                        autoComplete="off"
                        onFocus={() => setOuvert(true)}
                        onChange={(e) => {
                            setTerme(e.target.value);
                            setOuvert(true);
                        }}
                    />

                    {ouvert && (
                        <ul className="absolute z-10 mt-1 max-h-64 w-full overflow-auto rounded-xl border border-slate-200 bg-white text-sm shadow-lg">
                            {resultats.map((client) => (
                                <li key={client.id}>
                                    <button
                                        type="button"
                                        onClick={() => choisir(client)}
                                        className="block w-full px-4 py-2.5 text-left text-slate-800 hover:bg-blue-50"
                                    >
                                        {client.libelle}
                                    </button>
                                </li>
                            ))}
                            {resultats.length === 0 && <li className="px-4 py-2.5 text-slate-500">Aucun client trouvé.</li>}
                            <li className="border-t border-slate-100 px-4 py-2.5">
                                <a href={route('gestion.clients.create')} target="_blank" rel="noreferrer" className="font-medium text-blue-700 hover:underline">
                                    Client introuvable ? Créer un client
                                </a>
                            </li>
                        </ul>
                    )}
                </div>
            )}
        </Champ>
    );
}