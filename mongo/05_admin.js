// mongosh mongo/05_admin.js   (run with an admin account, or before enabling --auth)
const d = db.getSiblingDB("ticket_manager");

["app_tickets", "tableau_de_bord"].forEach((u) => { try { d.dropUser(u); } catch (e) {} });
try { d.dropRole("lecteur_sans_mdp"); } catch (e) {}
try { d.users_public.drop(); } catch (e) {}

// 1) Application account: read/write on ONE database, nothing else
d.createUser({
    user: "app_tickets",
    pwd: passwordPrompt(),
    roles: [{ role: "readWrite", db: "ticket_manager" }],
});

// 2) A view that hides the hashed passwords
d.createView("users_public", "users", [{ $project: { password: 0 } }]);

// 3) Custom read-only role: find on the view and on business collections, NOT on users
d.createRole({
    role: "lecteur_sans_mdp",
    privileges: ["projects", "tickets", "comments", "users_public", "taches_archive"].map((c) => ({
        resource: { db: "ticket_manager", collection: c },
        actions: ["find"],
    })),
    roles: [],
});

d.createUser({
    user: "tableau_de_bord",
    pwd: passwordPrompt(),
    roles: [{ role: "lecteur_sans_mdp", db: "uaz_tickets" }],
});

printjson(d.getUsers().users.map((u) => ({ user: u.user, roles: u.roles })));
