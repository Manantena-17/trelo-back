// mongosh mongo/examen_taches.js
// WARNING: drops the whole uaz_tickets database before recreating it
const d = db.getSiblingDB("uaz_tickets");
d.dropDatabase();

const taches = [
    ["Sauvegarder la base de la scolarité",       true,  "2026-10-05T14:00:00Z"],
    ["Mettre à jour les antivirus des salles",    true,  "2026-10-06T08:30:00Z"],
    ["Réparer l'imprimante de la bibliothèque",   true,  "2026-10-08T10:15:00Z"],
    ["Installer Windows sur 10 postes",           true,  "2026-10-09T09:00:00Z"],
    ["Changer le câble réseau du bureau 12",      true,  "2026-10-12T13:45:00Z"],
    ["Créer les comptes email des nouveaux",      true,  "2026-10-14T11:00:00Z"],
    ["Configurer le Wi-Fi de l'amphithéâtre",     false, "2026-10-15T08:00:00Z"],
    ["Remplacer le disque du serveur de fichiers",false, "2026-10-16T15:30:00Z"],
    ["Mettre à jour le site web de l'université", false, "2026-10-19T09:30:00Z"],
    ["Former le personnel à la messagerie",       false, "2026-10-20T14:00:00Z"],
    ["Inventaire du matériel informatique",       false, "2026-10-21T10:00:00Z"],
    ["Installer le projecteur de la salle B3",    false, "2026-10-22T16:00:00Z"],
    ["Vérifier l'onduleur de la salle serveur",   false, "2026-10-23T08:45:00Z"],
    ["Supprimer les comptes des anciens étudiants",false,"2026-10-26T13:00:00Z"],
    ["Renouveler le certificat SSL",              false, "2026-10-27T09:15:00Z"],
    ["Documenter la procédure de sauvegarde",     false, "2026-10-28T11:30:00Z"],
];

d.taches.insertMany(taches.map((t) => ({
    titre: t[0],
    fait: t[1],
    creeLe: new Date(t[2]),
})));

print("taches:", d.taches.countDocuments(),
    "| faites:", d.taches.countDocuments({ fait: true }));
