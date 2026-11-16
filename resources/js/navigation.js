export const ROLES = {
    ADMINISTRATEUR: 'Administrateur',
    AGENT: 'Agent',
    LIVREUR: 'Livreur',
    CLIENT: 'Client',
};

const accueil = { label: 'Tableau de bord', route: 'dashboard', courant: 'dashboard' };

// Une entrée est soit un lien, soit une famille : { groupe, entrees }.
// `courant` peut être un motif ou une liste de motifs (la page courante est reconnue par route().current()).
// Les routes citées doivent exister, sinon la fonction route() lève une erreur.
const grille = {
    label: 'Tarifs et zones',
    route: 'grille.index',
    courant: 'grille.*',
    description: 'Tarif de base de chaque arrondissement, prix par colis et quartiers desservis',
};

const operations = {
    groupe: 'Opérations',
    entrees: [
        { label: 'Commandes', route: 'commandes.index', courant: 'commandes.*', description: 'Commandes, colis, confirmation et paiement : le point d\'entrée du travail' },
        { label: 'Suivi des colis', route: 'colis.index', courant: 'colis.*', description: 'Recherche et historique des colis, en lecture seule' },
        { label: 'Tournées', route: 'gestion.tournees.index', courant: ['gestion.tournees.*', 'gestion.affectation.*'], description: 'Tournées et affectation des commandes prêtes à partir' },
        { label: 'Paiements', route: 'paiements.index', courant: 'paiements.*', description: 'Paiements encaissés, filtres et annulation' },
    ],
};

// L'agent consulte les tarifs depuis ses opérations ; l'administrateur les gère dans « Administration »
const operationsAgent = {
    groupe: operations.groupe,
    entrees: [...operations.entrees, grille],
};

const personnes = {
    groupe: 'Personnes',
    entrees: [
        { label: 'Clients', route: 'gestion.clients.index', courant: 'gestion.clients.*', description: 'Comptes clients et historique de leurs commandes' },
        { label: 'Livreurs', route: 'gestion.livreurs.index', courant: 'gestion.livreurs.*', description: 'Comptes livreurs, véhicules et disponibilité' },
    ],
};

const administration = {
    groupe: 'Administration',
    entrees: [
        { label: 'Zones', route: 'admin.zones.index', courant: 'admin.zones.*', description: 'Zones de livraison et tarif de base' },
        { label: 'Tarifs', route: 'admin.tarifs.index', courant: 'admin.tarifs.*', description: 'Tranches de poids et prix' },
        { label: 'Paramètres', route: 'admin.parametres.edit', courant: 'admin.parametres.*', description: 'Adresse de l\'agence, coefficients, supplément par kilo, délais' },
        { label: 'Utilisateurs', route: 'admin.utilisateurs.index', courant: 'admin.utilisateurs.*', description: 'Comptes des agents et des administrateurs' },
    ],
};

// Chaque étape suivante ajoute ses entrées ici, par rôle.
export const MENUS = {
    ADMINISTRATEUR: [accueil, operations, personnes, administration],
    AGENT: [accueil, operationsAgent, personnes],
    LIVREUR: [
        accueil,
        { label: 'Mes tournées', route: 'livreur.tournees.index', courant: 'livreur.tournees.*', description: 'Vos tournées, livraisons et échecs' },
    ],
    CLIENT: [
        accueil,
        { label: 'Mes commandes', route: 'commandes.index', courant: 'commandes.*', description: 'Vos commandes et le suivi de vos colis' },
        { label: 'Mes paiements', route: 'paiements.index', courant: 'paiements.*', description: 'Les paiements de vos commandes' },
    ],
};

/** Liste à plat de tous les liens d'un menu (les familles sont dépliées). */
export const aplatir = (menu) => menu.flatMap((entree) => entree.entrees ?? [entree]);

/** Vrai si la page affichée correspond à cette entrée. */
export const estCourant = (entree) => [].concat(entree.courant).some((motif) => route().current(motif));