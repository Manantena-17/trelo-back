// mongosh mongo/03_migration.js
const d = db.getSiblingDB("ticket_manager");

if (!d.getCollectionNames().includes("taches")) throw new Error("Collection 'taches' not found (already migrated?)");

const owner = d.users.findOne({ email: "jean@test.com" });
const projectId = d.projects.insertOne({
    title: "Reprise de l'ancienne application",
    description: "Reprise de l'ancienne application",
    status: "active",
    owner_id: owner._id,
    members: [{ user_id: owner._id, role: "owner" }],
    created_at: new Date(), updated_at: new Date(),
}).insertedId;

d.taches.aggregate([
    { $project: {
            _id: 1,                                            // keep id: re-running never duplicates
            project_id: { $literal: projectId },
            title: "$titre",
            description: { $literal: "Reprise de l'ancienne application" },
            status: { $cond: ["$fait", "done", "todo"] },
            estimated_date: { $add: ["$creeLe", 14 * 24 * 3600 * 1000] },   // creation + 14 days
            creator_id: { $literal: owner._id },
            assignee_ids: { $literal: [] },
            created_at: "$creeLe",
            updated_at: "$creeLe",
        }},
    { $merge: { into: "tickets", on: "_id", whenMatched: "keepExisting", whenNotMatched: "insert" } },
]);

// Check BEFORE renaming
const expected = d.taches.countDocuments();
const migrated = d.tickets.countDocuments({ project_id: projectId });
print("taches:", expected, "| migrated tickets:", migrated);
if (migrated !== expected || expected !== 16) throw new Error("Migration check failed: no rename done");

d.taches.renameCollection("taches_archive");
print("OK: taches renamed to taches_archive");
print("done:", d.tickets.countDocuments({ project_id: projectId, status: "done" }), "(expected 6)");
