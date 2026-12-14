// mongosh mongo/04_index.js
const d = db.getSiblingDB("ticket_manager");

// ---------- E1: explain BEFORE (only _id index on tickets) ----------
const me = d.users.findOne({ email: "paul@test.com" })._id;
const myTickets = () => d.tickets
    .find({ assignee_ids: me, status: { $ne: "done" } })
    .sort({ estimated_date: 1 })
    .explain("executionStats");

function report(label, e) {
    let p = e.queryPlanner.winningPlan; p = p.queryPlan || p;
    const chain = (x) => (x.inputStage ? x.stage + " > " + chain(x.inputStage) : x.stage);
    const s = e.executionStats;
    print(label, "| stages:", chain(p), "| keys:", s.totalKeysExamined,
        "| docs examined:", s.totalDocsExamined, "| returned:", s.nReturned);
}
d.tickets.dropIndexes();                 // keeps only _id
report("BEFORE", myTickets());

// ---------- indexes ----------
// "My tickets": Equality assignee_ids, Sort estimated_date, Range status ($ne)  => ESR order
d.tickets.createIndex({ assignee_ids: 1, estimated_date: 1, status: 1 }, { name: "mine_esr" });
// Kanban (tickets of a project by column) + D1, D5, D6 ($match project_id/status)
d.tickets.createIndex({ project_id: 1, status: 1 }, { name: "kanban" });
// Late tickets D2 ($match status + estimated_date < now)
d.tickets.createIndex({ status: 1, estimated_date: 1 }, { name: "late" });
// E2: search bar ($text on title and description)
d.tickets.createIndex({ title: "text", description: "text" },
    { name: "search_text", weights: { title: 3, description: 1 }, default_language: "french" });
// "My projects": projects where I am a member, newest first
d.projects.createIndex({ "members.user_id": 1, created_at: -1 }, { name: "my_projects" });
// Ticket page: comments of a ticket, oldest first; D4 groups by ticket_id
d.comments.createIndex({ ticket_id: 1, created_at: 1 }, { name: "comments_by_ticket" });
// E3: TTL, MongoDB removes a token 3600 s after created_at
d.reset_tokens.createIndex({ created_at: 1 }, { name: "ttl_1h", expireAfterSeconds: 3600 });
d.reset_tokens.createIndex({ user_id: 1 }, { name: "token_user" });

report("AFTER ", myTickets());


// ---------- E3: TTL proof ----------
d.reset_tokens.deleteMany({});
d.reset_tokens.insertOne({ user_id: me, token: "test", created_at: new Date(Date.now() - 2 * 3600 * 1000) });
print("TTL test: tokens before waiting =", d.reset_tokens.countDocuments());
print("Waiting 70 s (the TTL monitor runs every 60 s)...");
sleep(70000);
print("TTL test: tokens after waiting  =", d.reset_tokens.countDocuments(), "(expected 0)");
