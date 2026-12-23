#!/usr/bin/env bash
# bash mongo/06_sauvegarde.sh   (needs mongodb-database-tools)
# The admin URI comes from the environment, never written in this file:
#   export MONGO_ADMIN_URI="mongodb://admin:***@127.0.0.1:27017/?authSource=admin"
set -euo pipefail
URI="${MONGO_ADMIN_URI:-mongodb://127.0.0.1:27017}"
OUT="sauvegarde"

rm -rf "$OUT" && mkdir -p "$OUT"

echo "== 1. mongodump of uaz_tickets"
mongodump --uri="$URI" --db=uaz_tickets --out="$OUT"

echo "== 2. restore into uaz_tickets_verif"
mongorestore --uri="$URI" --drop \
  --nsInclude='uaz_tickets.*' --nsFrom='uaz_tickets.*' --nsTo='uaz_tickets_verif.*' "$OUT"

echo "== 3. compare document counts"
mongosh "$URI" --quiet --eval '
  const a = db.getSiblingDB("uaz_tickets"), b = db.getSiblingDB("uaz_tickets_verif");
  let ok = true;
  a.getCollectionNames().filter(c => !c.startsWith("system.")).forEach(c => {
    const x = a[c].countDocuments(), y = b[c].countDocuments();
    print(c.padEnd(18), x, y, x === y ? "OK" : "DIFFERENT");
    if (x !== y) ok = false;
  });
  quit(ok ? 0 : 1);'
