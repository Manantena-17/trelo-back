// mongosh mongo/02_donnees.js
const d = db.getSiblingDB("ticket_manager");
["comments", "tickets", "projects", "users", "reset_tokens"].forEach((n) => d[n].deleteMany({}));

const DAY = 24 * 3600 * 1000;
const day = (n) => new Date(Date.now() + n * DAY);   // today + n days

// bcrypt hash of the word "password" (all test accounts use it)
const HASH = "$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi";

// ---------- users ----------
const people = [
    ["RAKOTO",  "Jean",  "034 11 111 11", "jean@test.com"],    // owner of A and C
    ["RASOA",   "Marie", "033 22 222 22", "marie@test.com"],   // admin of A, owner of B
    ["RABE",    "Paul",  "032 33 333 33", "paul@test.com"],    // member of A
    ["RALAY",   "Lala",  "034 44 444 44", "lala@test.com"],
    ["RANDRIA", "Hery",  "038 55 555 55", "hery@test.com"],
    ["ZAFY",    "Zo",    "037 66 666 66", "zo@test.com"],      // member of NO project
];
const ids = Object.values(d.users.insertMany(people.map((p) => ({
    last_name: p[0], first_name: p[1], phone: p[2], email: p[3],
    password: HASH, created_at: day(-60), updated_at: day(-60),
}))).insertedIds);
const [jean, marie, paul, lala, hery, zo] = ids;

// ---------- projects ----------
const projectDefs = [
    ["Website Redesign", "Redesign of the university website", "active",
        [[jean, "owner"], [marie, "admin"], [paul, "member"], [lala, "member"]]],
    ["Mobile App", "Student mobile application", "active",
        [[marie, "owner"], [paul, "admin"], [hery, "member"], [jean, "member"]]],
    ["Old Intranet", "Archived intranet project", "archived",
        [[jean, "owner"], [hery, "admin"], [paul, "member"]]],
];
const projects = projectDefs.map((p) => {
    const doc = {
        title: p[0], description: p[1], status: p[2], owner_id: p[3][0][0],
        members: p[3].map((m) => ({ user_id: m[0], role: m[1] })),
        created_at: day(-45), updated_at: day(-45),
    };
    doc._id = d.projects.insertOne(doc).insertedId;
    return doc;
});
const membersOf = (k) => projects[k].members.map((m) => m.user_id);

// ---------- tickets (20) ----------
const statuses = ["todo", "in_progress", "in_review", "done"];
const tickets = [];
for (let i = 0; i < 20; i++) {
    const k = i < 8 ? 0 : i < 15 ? 1 : 2;              // project index
    const mem = membersOf(k);
    const doc = {
        project_id: projects[k]._id,
        title: "Ticket " + (i + 1),
        description: "Description of ticket " + (i + 1),
        status: statuses[i % 4],
        created_at: day(-30 + i),
        // every 5th ticket is overdue (i = 0, 5, 10 are not done -> 3 late tickets)
        estimated_date: i % 5 === 0 ? day(-3 - (i % 3)) : day(5 + i),
        creator_id: mem[i % mem.length],
        assignee_ids: i === 3 ? []                         // ticket 4: nobody assigned
            : i % 4 === 1 ? [mem[i % mem.length], mem[(i + 1) % mem.length]]
                : [mem[(i + 1) % mem.length]],
    };
    doc.updated_at = doc.created_at;
    doc._id = d.tickets.insertOne(doc).insertedId;
    tickets.push({ ...doc, k });
}

// ---------- comments (30) ----------
// ticket 1 gets 6 comments, ticket 2 gets 4, ticket 3 gets 3 -> "top 3" has no tie
const target = [0,0,0,0,0,0, 1,1,1,1, 2,2,2, 3,3, 4,5,6,7,8,9,10,11,12,13,14,15,16,17,18];
target.forEach((t, j) => {
    const tk = tickets[t];
    const mem = membersOf(tk.k);
    d.comments.insertOne({
        ticket_id: tk._id,
        author_id: mem[j % mem.length],
        content: "Comment " + (j + 1) + " on " + tk.title,
        created_at: new Date(tk.created_at.getTime() + (j + 1) * 3600 * 1000),
        updated_at: new Date(tk.created_at.getTime() + (j + 1) * 3600 * 1000),
    });
});

print("users:", d.users.countDocuments(), "| projects:", d.projects.countDocuments(),
    "| tickets:", d.tickets.countDocuments(), "| comments:", d.comments.countDocuments());
print("late tickets:", d.tickets.countDocuments({ status: { $ne: "done" }, estimated_date: { $lt: new Date() } }));
print("tickets without assignee:", d.tickets.countDocuments({ assignee_ids: { $size: 0 } }));
