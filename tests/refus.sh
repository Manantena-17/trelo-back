BASE=http://localhost:8000/api
H=(-H "Accept: application/json" -H "Content-Type: application/json")

login() { curl -s -X POST "$BASE/login" "${H[@]}" -d "{\"email\":\"$1\",\"password\":\"password\"}"; }
JEAN=$(login jean@test.com  | jq -r .token)
MARIE=$(login marie@test.com | jq -r .token)
PAUL_J=$(login paul@test.com)
PAUL=$(echo "$PAUL_J" | jq -r .token)
PAUL_ID=$(echo "$PAUL_J" | jq -r '.user.id // .user._id')
ZO_ID=$(login zo@test.com | jq -r '.user.id // .user._id')

get()  { curl -s "$BASE$2" "${H[@]}" -H "Authorization: Bearer $1"; }
call() {
  echo "\$ curl -X $2 $BASE$3 ${4:+-d '$4'}   (as $5)"
  curl -s -o /tmp/r.json -w "HTTP %{http_code}\n" -X "$2" "$BASE$3" "${H[@]}" \
       -H "Authorization: Bearer $1" ${4:+-d "$4"}
  cat /tmp/r.json; echo; echo
}

PA=$(get "$JEAN" /projects | jq -r '.[] | select(.title=="Website Redesign") | ._id')
PARCH=$(get "$JEAN" /projects | jq -r '.[] | select(.title=="Old Intranet") | ._id')
OTHER_T=$(get "$JEAN" "/projects/$PA/tickets" | jq -r --arg p "$PAUL_ID" '[.[] | select(.creator_id != $p)][0]._id')
OTHER_C=$(get "$JEAN" "/tickets/$OTHER_T/comments" | jq -r --arg p "$PAUL_ID" '[.[] | select(.author_id != $p)][0]._id')
DATE=$(date -d "+10 days" +%F)

echo "=== 1. A simple member adds someone to the project (expected 403)"
call "$PAUL" POST "/projects/$PA/teams" '{"email":"zo@test.com"}' "paul, member"

echo "=== 2. A person outside the project is assigned to a ticket (expected 422)"
call "$JEAN" POST "/projects/$PA/tickets" \
  "{\"title\":\"Test\",\"description\":\"x\",\"estimated_date\":\"$DATE\",\"assignee_ids\":[\"$ZO_ID\"]}" "jean, owner"

echo "=== 3. A ticket is created in an archived project (expected 422)"
call "$JEAN" POST "/projects/$PARCH/tickets" \
  "{\"title\":\"Test\",\"description\":\"x\",\"estimated_date\":\"$DATE\"}" "jean, owner"

echo "=== 4. A member deletes another person's ticket (expected 403)"
call "$PAUL" DELETE "/tickets/$OTHER_T" "" "paul, member"

echo "=== 5. A member edits another person's comment (expected 403)"
call "$PAUL" PUT "/comments/$OTHER_C" '{"content":"hacked"}' "paul, member"

echo "=== 6. An admin deletes the project (expected 403)"
call "$MARIE" DELETE "/projects/$PA" "" "marie, admin"

echo "=== E6. NoSQL injection on login (expected 422, no token)"
curl -s -w "\nHTTP %{http_code}\n" -X POST "$BASE/login" "${H[@]}" \
  -d '{"email":"jean@test.com","password":{"$ne":""}}'
curl -s -w "\nHTTP %{http_code}\n" -X POST "$BASE/login" "${H[@]}" \
  -d '{"email":{"$ne":""},"password":"password"}'
