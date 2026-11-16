import { useEffect, useState } from 'react';

/** Une horloge qui se met à jour toutes les `ms` millisecondes : pour afficher « il y a 5 minutes » sans recharger. */
export default function useHorloge(ms = 1000) {
    const [maintenant, setMaintenant] = useState(Date.now());

    useEffect(() => {
        const minuteur = setInterval(() => setMaintenant(Date.now()), ms);

        return () => clearInterval(minuteur);
    }, [ms]);

    return maintenant;
}