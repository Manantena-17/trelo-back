// mongosh mongo/01_creation.js
const d = db.getSiblingDB("ticket_manager");

// Re-runnable: drop only OUR collections (never "taches")
["users", "projects", "tickets", "comments", "reset_tokens"].forEach((n) => d[n].drop());

const oid  = { bsonType: "objectId" };
const date = { bsonType: "date" };

// ---------- users ----------
d.createCollection("users", { validator: { $jsonSchema: {
            bsonType: "object",
            required: ["last_name", "first_name", "phone", "email", "password", "created_at"],
            properties: {
                last_name:  { bsonType: "string", minLength: 2 },
                first_name: { bsonType: "string", minLength: 2 },
                // format 034 12 345 67
                phone:      { bsonType: "string", pattern: "^03[2-478] [0-9]{2} [0-9]{3} [0-9]{2}$" },
                email:      { bsonType: "string", pattern: "^[^@\\s]+@[^@\\s]+\\.[^@\\s]+$" },
                // only a bcrypt hash is accepted: a plain text password is refused by the database
                password:   { bsonType: "string", pattern: "^\\$2[aby]\\$[0-9]{2}\\$.{53}$" },
                created_at: date,
                updated_at: date,
            },
        }}});
d.users.createIndex({ email: 1 }, { unique: true, name: "uniq_email" });

// ---------- projects (members are embedded with their role) ----------
d.createCollection("projects", { validator: { $jsonSchema: {
            bsonType: "object",
            required: ["title", "description", "status", "owner_id", "members", "created_at"],
            properties: {
                title:       { bsonType: "string", minLength: 2 },
                description: { bsonType: "string" },
                status:      { enum: ["active", "inactive", "archived"] },
                owner_id:    oid,
                members: {
                    bsonType: "array", minItems: 1,
                    items: {
                        bsonType: "object",
                        required: ["user_id", "role"],
                        properties: { user_id: oid, role: { enum: ["owner", "admin", "member"] } },
                    },
                },
                created_at: date,
                updated_at: date,
            },
        }}});

// ---------- tickets ----------
d.createCollection("tickets", { validator: { $jsonSchema: {
            bsonType: "object",
            required: ["project_id", "title", "description", "status", "estimated_date",
                "creator_id", "assignee_ids", "created_at"],
            properties: {
                project_id:     oid,
                title:          { bsonType: "string", minLength: 2 },
                description:    { bsonType: "string" },
                status:         { enum: ["todo", "in_progress", "in_review", "done"] },
                estimated_date: date,
                creator_id:     oid,
                assignee_ids:   { bsonType: "array", items: oid },
                created_at:     date,
                updated_at:     date,
            },
        }}});

// ---------- comments ----------
d.createCollection("comments", { validator: { $jsonSchema: {
            bsonType: "object",
            required: ["ticket_id", "author_id", "content", "created_at"],
            properties: {
                ticket_id:  oid,
                author_id:  oid,
                content:    { bsonType: "string", minLength: 1 },
                created_at: date,
                updated_at: date,
            },
        }}});

// ---------- reset_tokens (TTL index created in 04_index.js) ----------
d.createCollection("reset_tokens", { validator: { $jsonSchema: {
            bsonType: "object",
            required: ["user_id", "token", "created_at"],
            properties: { user_id: oid, token: { bsonType: "string" }, created_at: date },
        }}});

// =============== PROOF: refused insertions (for the report) ===============
const HASH = "$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi";
const now = new Date();

function refuse(label, coll, doc) {
    try {
        d[coll].insertOne(doc);
        print("!! NOT REFUSED:", label);
    } catch (e) {
        print("REFUSED [" + coll + "] " + label + " -> code " + e.code + " : " + e.message);
    }
}

const okUser = { last_name: "TEST", first_name: "Test", phone: "034 00 000 00",
    email: "dup@test.com", password: HASH, created_at: now };

refuse("plain text password + bad email", "users",
    { ...okUser, email: "not-an-email", password: "123456" });
refuse("invalid status", "projects",
    { title: "X1", description: "d", status: "wrong", owner_id: ObjectId(),
        members: [{ user_id: ObjectId(), role: "owner" }], created_at: now });
refuse("estimated_date is a string, not a Date", "tickets",
    { project_id: ObjectId(), title: "T1", description: "d", status: "todo",
        estimated_date: "2026-12-31", creator_id: ObjectId(), assignee_ids: [], created_at: now });
refuse("author_id is a string + missing content", "comments",
    { ticket_id: ObjectId(), author_id: "abc", created_at: now });
refuse("created_at is a string", "reset_tokens",
    { user_id: ObjectId(), token: "x", created_at: "yesterday" });

// duplicate email (code 11000)
d.users.insertOne(okUser);
refuse("duplicate email", "users", okUser);
d.users.deleteOne({ email: "dup@test.com" });
