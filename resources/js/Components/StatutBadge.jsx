const STYLES = {
    // Comptes
    ACTIF: 'bg-green-100 text-green-800',
    INACTIF: 'bg-gray-200 text-gray-700',
    INDISPONIBLE: 'bg-yellow-100 text-yellow-800',
    // Commandes
    EN_ATTENTE: 'bg-yellow-100 text-yellow-800',
    CONFIRMEE: 'bg-blue-100 text-blue-800',
    EN_PREPARATION: 'bg-indigo-100 text-indigo-800',
    EN_LIVRAISON: 'bg-purple-100 text-purple-800',
    LIVREE: 'bg-green-100 text-green-800',
    ANNULEE: 'bg-red-100 text-red-800',
    // Colis
    CREE: 'bg-gray-100 text-gray-700',
    PRIS_EN_CHARGE: 'bg-blue-100 text-blue-800',
    EN_TRANSIT: 'bg-indigo-100 text-indigo-800',
    ARRIVE_AGENCE: 'bg-cyan-100 text-cyan-800',
    LIVRE: 'bg-green-100 text-green-800',
    ECHEC_LIVRAISON: 'bg-red-100 text-red-800',
    ANNULE: 'bg-red-100 text-red-800',
    // Tournées
    PLANIFIEE: 'bg-blue-100 text-blue-800',
    EN_COURS: 'bg-purple-100 text-purple-800',
    TERMINEE: 'bg-green-100 text-green-800',
    // Paiements
    PAYE: 'bg-green-100 text-green-800',
    PARTIEL: 'bg-yellow-100 text-yellow-800',
    // Règlement d'une commande
    NON_PAYEE: 'bg-red-100 text-red-800',
    PARTIELLE: 'bg-yellow-100 text-yellow-800',
    PAYEE: 'bg-green-100 text-green-800',
};

/** Pastille de statut : un point de couleur suivi du libellé. */
export default function StatutBadge({ valeur, libelle }) {
    const texte = libelle ?? valeur.charAt(0) + valeur.slice(1).toLowerCase().replaceAll('_', ' ');

    return (
        <span
            className={
                'inline-flex items-center gap-1.5 whitespace-nowrap rounded-full px-2.5 py-0.5 text-xs font-medium ' +
                (STYLES[valeur] ?? 'bg-gray-100 text-gray-700')
            }
        >
            <span className="h-1.5 w-1.5 rounded-full bg-current" />
            {texte}
        </span>
    );
}