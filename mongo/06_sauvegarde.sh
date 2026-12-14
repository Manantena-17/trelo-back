#!/usr/bin/env bash
# bash mongo/06_sauvegarde.sh   (needs mongodb-database-tools)
# Admin URI comes from the environment, never written in this file:
#   export MONGO_ADMIN_URI="mongodb://admin:***@127.0.0.1:27017/?authSource=admin"
set -euo pipefail
URI="${MONGO_ADMIN_URI:-mongodb://127.0.0.1:27017}"
OUT="sauvegarde"

rm -rf "$OUT" && mkdir -p "$OUT"

echo "== 1. mongodump of ticket_manager"
mongodump --uri="$URI" --db=ticket_manager --out="$OUT"

echo "== 2. restore into ticket_manager_verif"
mongorestore --uri="$URI" --drop \
  --nsInclude='ticket_manager.*' --nsFrom='ticket_manager.*' --nsTo='ticket_manager_verif.*' "$OUT"

echo "== 3. compare document counts"
mongosh "$URI" --quiet --eval '
  const a = db.getSiblingDB("ticket_manager"), b = db.getSiblingDB("ticket_manager_verif");
  let ok = true;
  a.getCollectionNames().filter(c => !c.startsWith("system.")).forEach(c => {
    const x = a[c].countDocuments(), y = b[c].countDocuments();
    print(c.padEnd(18), x, y, x === y ? "OK" : "DIFFERENT");
    if (x !== y) ok = false;
  });
  quit(ok ? 0 : 1);'

mongosh "$URI" --quiet --eval 'db.getSiblingDB("ticket_manager_verif").dropDatabase();'
