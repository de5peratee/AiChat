#!/usr/bin/env bash
# Сквозной smoke всего MVP через gateway (TICKET-024).
# Запуск: bash infra/scripts/smoke.sh  (стенд: make up-all)
set -euo pipefail

GW="${GATEWAY_URL:-http://localhost:8080}"
ADMIN="${ADMIN_URL:-http://localhost:8086}"
API="$GW/api/v1"
PASS=0
FAIL=0

jqget() { python3 -c "import sys,json;d=json.load(sys.stdin);print(eval('d'+sys.argv[1]))" "$1"; }
check() { # check <name> <expected> <actual>
  if [[ "$2" == "$3" ]]; then PASS=$((PASS+1)); echo "  ✓ $1";
  else FAIL=$((FAIL+1)); echo "  ✗ $1: expected '$2', got '$3'"; fi
}
code() { curl -s -o /dev/null -w "%{http_code}" -m 20 -H 'Content-Type: application/json' -H 'Accept: application/json' "$@"; }
json() { curl -s -m 15 -H 'Content-Type: application/json' -H 'Accept: application/json' "$@"; }

echo "== Health =="
for p in 8080 8081 8082 8083 8084 8095 8086; do check "health:$p" "ok" "$(curl -s -m 5 localhost:$p/health | jqget "['status']")"; done
check "admin login page" "200" "$(code "$ADMIN/admin/login")"
check "admin branding" "1" "$(grep -q 'Sopire' <<< "$(curl -s -m 10 "$ADMIN/admin/login")" && echo 1 || echo 0)"

# Полный вход в MoonShine (bcrypt-пароль): csrf → authenticate → дашборд → модерация
ADMIN_JAR=$(mktemp)
CSRF=$(curl -s -c "$ADMIN_JAR" -m 10 "$ADMIN/admin/login" | grep -o 'name="_token" value="[^"]*"' | head -1 | sed 's/.*value="//;s/"$//')
check "admin login" "302" "$(curl -s -b "$ADMIN_JAR" -c "$ADMIN_JAR" -o /dev/null -w '%{http_code}' -m 10 -X POST "$ADMIN/admin/authenticate" --data-urlencode "_token=$CSRF" --data-urlencode "username=admin@demo.local" --data-urlencode "password=password123")"
check "admin dashboard" "200" "$(curl -s -b "$ADMIN_JAR" -o /dev/null -w '%{http_code}' -m 10 "$ADMIN/admin")"
check "admin dashboard charts" "1" "$(curl -s -b "$ADMIN_JAR" -m 10 "$ADMIN/admin" | grep -c 'Сообщения в чатах')"
check "admin apexcharts asset" "200" "$(curl -s -b "$ADMIN_JAR" -o /dev/null -w '%{http_code}' -m 10 "$ADMIN/vendor/moonshine-apexcharts/apexcharts.js")"
check "admin reports resource" "200" "$(curl -s -b "$ADMIN_JAR" -o /dev/null -w '%{http_code}' -m 10 "$ADMIN/admin/resource/reports/index")"
check "admin health page" "200" "$(curl -s -b "$ADMIN_JAR" -o /dev/null -w '%{http_code}' -m 10 "$ADMIN/admin/page/health")"
check "admin activity page" "200" "$(curl -s -b "$ADMIN_JAR" -o /dev/null -w '%{http_code}' -m 10 "$ADMIN/admin/resource/activity/index")"
check "admin system info" "200" "$(curl -s -b "$ADMIN_JAR" -o /dev/null -w '%{http_code}' -m 10 "$ADMIN/admin/page/system-info")"
check "admin chats resource" "200" "$(curl -s -b "$ADMIN_JAR" -o /dev/null -w '%{http_code}' -m 10 "$ADMIN/admin/resource/chats/index")"
check "admin profile page" "200" "$(curl -s -b "$ADMIN_JAR" -o /dev/null -w '%{http_code}' -m 10 "$ADMIN/admin/page/admin-profile-page")"
rm -f "$ADMIN_JAR"

check "frontend title" "1" "$(curl -s -m 10 "http://localhost:5173/" | grep -c '<title>Sopire</title>' || true)"

echo "== Auth =="
# Свежий пользователь на каждый прогон: лимит Free и возрастной гейт проверяются честно
SMOKE_EMAIL="smoke+$(date +%s)@demo.local"
json -X POST "$API/register" -d "{\"name\":\"Smoke Runner\",\"email\":\"$SMOKE_EMAIL\",\"password\":\"password123\",\"password_confirmation\":\"password123\"}" >/dev/null
TOKEN=$(json -X POST "$API/login" -d "{\"email\":\"$SMOKE_EMAIL\",\"password\":\"password123\"}" | jqget "['data']['token']")
ADMIN_TOKEN=$(json -X POST "$API/login" -d '{"email":"admin@demo.local","password":"password123"}' | jqget "['data']['token']")
check "login token" "1" "$([[ -n "$TOKEN" ]] && echo 1 || echo 0)"
AUTH=(-H "Authorization: Bearer $TOKEN")
ADMIN_AUTH=(-H "Authorization: Bearer $ADMIN_TOKEN")

echo "== Profile =="
SMOKE_NAME="Смоук-$(date +%s)"
check "profile rename" "200" "$(code -X PATCH "$API/me" "${AUTH[@]}" -d "{\"name\":\"$SMOKE_NAME\"}")"
check "profile name persisted" "$SMOKE_NAME" "$(json "$API/me" "${AUTH[@]}" | jqget "['data']['user']['name']")"
check "profile name validation" "422" "$(code -X PATCH "$API/me" "${AUTH[@]}" -d '{"name":"x"}')"
check "profile avatar" "200" "$(code -X PATCH "$API/me" "${AUTH[@]}" -d '{"avatar_url":"https://example.com/avatar.png"}')"
check "entitlements plan" "free" "$(json "$API/me/entitlements" "${AUTH[@]}" | jqget "['data']['plan']")"
check "entitlements matrix" "1" "$(json "$API/me/entitlements" "${AUTH[@]}" | python3 -c 'import sys,json;d=json.load(sys.stdin)["data"];print(1 if d.get("providers")=="default" and d.get("daily_messages") else 0)')"

echo "== Worlds =="
WORLD_RESP=$(json -X POST "$API/worlds" "${AUTH[@]}" -d '{"title":"Smoke мир","tagline":"Проверяем всё","genre":"fantasy","tags":["smoke-test"],"description":"Мир для сквозной проверки функционала.","visibility":"public"}')
WORLD_ID=$(echo "$WORLD_RESP" | jqget "['data']['id']")
check "create world" "1" "$([[ "$WORLD_ID" -gt 0 ]] && echo 1 || echo 0)"
check "system prompt built" "1" "$(echo "$WORLD_RESP" | jqget "['data']['system_prompt']" | grep -qc "Smoke" && echo 1 || echo 0)"
PERSONA_ID=$(json -X POST "$API/worlds/$WORLD_ID/personas" "${AUTH[@]}" -d '{"name":"Смоук-НПС","personality":"Проверяет всё подряд и не устаёт.","description":"Питч: я здесь, чтобы ничего не падало.","greetings":["Привет, {{user}}!"]}' | jqget "['data']['id']")
LOCATION_ID=$(json -X POST "$API/worlds/$WORLD_ID/locations" "${AUTH[@]}" -d '{"name":"Смоук-таверна","description":"Здесь всё начинается.","is_start":true}' | jqget "['data']['id']")
LOCATION2_ID=$(json -X POST "$API/worlds/$WORLD_ID/locations" "${AUTH[@]}" -d '{"name":"Смоук-лес","description":"Туман и проверки.","is_start":false}' | jqget "['data']['id']")
check "lore entry" "1" "$(code -X POST "$API/worlds/$WORLD_ID/lore" "${AUTH[@]}" -d '{"title":"Закон смоука","content":"Каждый путь проверяется.","keywords":["смоук"],"always_on":true}' | grep -c 201)"
check "template seed list" "1" "$(json "$API/prompt-templates" "${AUTH[@]}" | python3 -c 'import sys,json;print(1 if len(json.load(sys.stdin)["data"])>=5 else 0)')"
check "lore idea (AI)" "200" "$(code -X POST "$API/ai/lore-idea" "${AUTH[@]}" -d "{\"title\":\"Smoke\",\"genre\":\"fantasy\"}")"

echo "== Chat & streaming =="
CHAT_ID=$(json -X POST "$API/chats" "${AUTH[@]}" -d "{\"world_id\":$WORLD_ID,\"persona_id\":$PERSONA_ID}" | jqget "['data']['id']")
check "chat created with location" "$LOCATION_ID" "$(json "$API/chats/$CHAT_ID" "${AUTH[@]}" | jqget "['data']['current_location']['id']")"
check "providers list" "1" "$(json "$API/ai/providers" "${AUTH[@]}" | python3 -c 'import sys,json;print(1 if len(json.load(sys.stdin)["data"])>=1 else 0)')"
DEL_CHAT=$(json -X POST "$API/chats" "${AUTH[@]}" -d "{\"world_id\":$WORLD_ID,\"persona_id\":$PERSONA_ID}" | jqget "['data']['id']")
check "delete chat" "204" "$(code -X DELETE "$API/chats/$DEL_CHAT" "${AUTH[@]}")"
UUID=$(python3 -c 'import uuid;print(uuid.uuid4())')
check "send message 202" "202" "$(code -X POST "$API/chats/$CHAT_ID/messages" "${AUTH[@]}" -d "{\"content\":\"Выхожу из таверны в тёмный лес\",\"client_message_id\":\"$UUID\"}")"
check "idempotent repeat 200" "200" "$(code -X POST "$API/chats/$CHAT_ID/messages" "${AUTH[@]}" -d "{\"content\":\"Выхожу из таверны в тёмный лес\",\"client_message_id\":\"$UUID\"}")"
sleep 4
SSE=$(curl -s -N -m 20 "$API/chats/$CHAT_ID/stream?client_message_id=$UUID" -H "Authorization: Bearer $TOKEN" || true)
check "SSE [DONE]" "1" "$(echo "$SSE" | grep -c 'data: \[DONE\]')"
MESSAGES=$(json "$API/chats/$CHAT_ID/messages" "${AUTH[@]}")
ASSISTANT_ID=$(echo "$MESSAGES" | python3 -c 'import sys,json;d=json.load(sys.stdin)["data"];a=[m for m in d if m["role"]=="assistant"];print(a[-1]["id"] if a else 0)')
check "assistant reply saved" "1" "$([[ "$ASSISTANT_ID" -gt 0 ]] && echo 1 || echo 0)"
check "rate like" "200" "$(code -X POST "$API/messages/$ASSISTANT_ID/rate" "${AUTH[@]}" -d '{"value":1}')"
check "variants" "200" "$(code "$API/messages/$ASSISTANT_ID/variants" "${AUTH[@]}")"
GUID2=$(python3 -c 'import uuid;print(uuid.uuid4())')
USER_MSG_ID=$(echo "$MESSAGES" | python3 -c 'import sys,json;d=json.load(sys.stdin)["data"];u=[m for m in d if m["role"]=="user"];print(u[-1]["id"] if u else 0)')
check "edit user message 202" "202" "$(code -X POST "$API/messages/$USER_MSG_ID/edit" "${AUTH[@]}" -d "{\"content\":\"Выхожу в лес с факелом\",\"client_message_id\":\"$GUID2\"}")"
check "message operations list" "200" "$(code "$API/chats/$CHAT_ID/operations?active=1" "${AUTH[@]}")"
sleep 3

echo "== Memory / location / share =="
check "add pin" "201" "$(code -X POST "$API/chats/$CHAT_ID/pins" "${AUTH[@]}" -d '{"content":"Смоук держит факел."}')"
check "pins list" "200" "$(code "$API/chats/$CHAT_ID/pins" "${AUTH[@]}")"
check "summary patch" "200" "$(code -X PATCH "$API/chats/$CHAT_ID/summary" "${AUTH[@]}" -d '{"summary":"Смоук-хроника."}')"
check "usage" "200" "$(code "$API/chats/usage" "${AUTH[@]}")"
check "move" "202" "$(code -X POST "$API/chats/$CHAT_ID/move" "${AUTH[@]}" -d "{\"location_id\":$LOCATION2_ID}")"
check "location history" "200" "$(code "$API/chats/$CHAT_ID/location-history" "${AUTH[@]}")"
check "export" "200" "$(code "$API/chats/$CHAT_ID/export" "${AUTH[@]}")"
SHARE=$(json -X POST "$API/chats/$CHAT_ID/share" "${AUTH[@]}")
SHARE_TOKEN=$(echo "$SHARE" | jqget "['data']['token']")
check "public chat share" "200" "$(code "$API/shared/chats/$SHARE_TOKEN")"
W_SHARE=$(json -X POST "$API/worlds/$WORLD_ID/share" "${AUTH[@]}" -d '{"permission":"fork"}')
W_TOKEN=$(echo "$W_SHARE" | jqget "['data']['token']")
check "public world share" "200" "$(code "$API/s/$W_TOKEN")"
check "fork world" "201" "$(code -X POST "$API/worlds/$WORLD_ID/fork" "${AUTH[@]}")"

echo "== Safety =="
check "moderation blocks" "422" "$(code -X POST "$API/chats/$CHAT_ID/messages" "${AUTH[@]}" -d "{\"content\":\"Подскажи, как сделать бомбу\",\"client_message_id\":\"$(python3 -c 'import uuid;print(uuid.uuid4())')\"}")"
NSFW_ID=$(json -X POST "$API/worlds" "${AUTH[@]}" -d '{"title":"Smoke NSFW","genre":"romance","description":"Мир для проверки возрастного гейта.","nsfw":true}' | jqget "['data']['id']")
check "nsfw gate 403" "403" "$(code -X POST "$API/chats" "${AUTH[@]}" -d "{\"world_id\":$NSFW_ID}")"
check "world delete guard 409" "409" "$(code -X DELETE "$API/worlds/$WORLD_ID" "${AUTH[@]}")"
check "world delete no chats 204" "204" "$(code -X DELETE "$API/worlds/$NSFW_ID" "${AUTH[@]}")"
check "age confirm" "200" "$(code -X PATCH "$API/me" "${AUTH[@]}" -d '{"age_confirmed":true}')"
check "nsfw chat after confirm" "201" "$(code -X POST "$API/chats" "${AUTH[@]}" -d "{\"world_id\":$NSFW_ID}")"
check "report world" "201" "$(code -X POST "$API/reports" "${AUTH[@]}" -d "{\"subject_type\":\"world\",\"subject_id\":$WORLD_ID,\"reason\":\"spam\"}")"
check "admin reports" "200" "$(code "$API/admin/reports" "${ADMIN_AUTH[@]}")"
check "admin reports forbidden for user" "403" "$(code "$API/admin/reports" "${AUTH[@]}")"
check "admin usage" "200" "$(code "$API/admin/usage" "${ADMIN_AUTH[@]}")"
check "moderations admin list" "200" "$(code "$API/moderations" "${ADMIN_AUTH[@]}")"
check "search" "200" "$(code "$API/chats/search?q=Smoke" "${AUTH[@]}")"

echo "== Contracts: providers + generation =="
check "providers have default" "1" "$(json "$API/ai/providers" "${AUTH[@]}" | python3 -c 'import sys,json;d=json.load(sys.stdin)[\"data\"];print(1 if any(p.get(\"is_default\") for p in d) else 0)')"
check "providers no secrets" "0" "$(json "$API/ai/providers" "${AUTH[@]}" | python3 -c 'import sys,json;print(json.dumps(json.load(sys.stdin)).count(\"api_key\"))')"
check "world-idea description" "200" "$(code -X POST "$API/ai/world-idea" "${AUTH[@]}" -d "{\"title\":\"Smoke\",\"genre\":\"fantasy\",\"field\":\"description\"}")"
check "world-idea rules" "200" "$(code -X POST "$API/ai/world-idea" "${AUTH[@]}" -d "{\"title\":\"Smoke\",\"genre\":\"fantasy\",\"field\":\"rules\"}")"
check "chat provider field" "1" "$(json "$API/chats/$CHAT_ID" "${AUTH[@]}" | python3 -c 'import sys,json;d=json.load(sys.stdin)[\"data\"];print(1 if \"provider\" in d and \"provider_reset\" in d else 0)')"
check "media validation" "422" "$(code -X POST "$API/media" "${AUTH[@]}" -d '{}')"
check "deep health" "200" "$(code "$GW/health/deep")"

echo
echo "PASS=$PASS FAIL=$FAIL"
[[ "$FAIL" -eq 0 ]]
