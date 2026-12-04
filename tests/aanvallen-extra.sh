#!/usr/bin/env bash
# Extra aanvallen naast tests/security.sh: XSS via URL en CMS, kwaadaardige uploads, path traversal,
# rechten omzeilen, sessies, wachtwoord vergeten, rommel-invoer en serverheaders.
# LET OP: zet de database terug naar seed.sql + demo-accounts.sql. Alleen op een testdatabase draaien.
#   bash tests/aanvallen-extra.sh
set -u
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
BASE=http://localhost/HUA-2/src
A=$BASE/admin
MYSQL=/c/xampp/mysql/bin/mysql.exe
TMP=$(mktemp -d)
PASS=0; FAIL=0
ok()  { PASS=$((PASS+1)); echo "  OK   $1"; }
bad() { FAIL=$((FAIL+1)); echo "  FOUT $1"; }
check() { if eval "$2"; then ok "$1"; else bad "$1"; fi; }
sql() { "$MYSQL" -uroot oudegracht -N -e "$1"; }
tok() { curl -s -b "$TMP/$1" -c "$TMP/$1" "$2" | grep -o 'name="csrf" value="[a-f0-9]*"' | head -1 | sed 's/.*value="//;s/"//'; }
login() { local t; t=$(tok "$1" "$A/login.php"); curl -s -b "$TMP/$1" -c "$TMP/$1" -o /dev/null --data-urlencode "csrf=$t" --data-urlencode "email=$2" --data-urlencode "password=$3" "$A/login.php"; }
newpw() { local t; t=$(tok "$1" "$A/account.php"); curl -s -b "$TMP/$1" -c "$TMP/$1" -o /dev/null --data-urlencode "csrf=$t" --data-urlencode "action=password" --data-urlencode "current=$2" --data-urlencode "password=$3" --data-urlencode "password2=$3" "$A/account.php"; }
get() { curl -s -b "$TMP/$1" -c "$TMP/$1" "$2"; }

"$MYSQL" -uroot < $ROOT/src/database/schema.sql && "$MYSQL" -uroot < $ROOT/src/database/seed.sql && "$MYSQL" -uroot < $ROOT/src/database/demo-accounts.sql
ADMIN_PW='Satan krijgt deze gracht nooit 666'; ED_PW='Schrijver werkt graag aan de werven 7'
login adm admin@hua.local Oudegracht-admin1; newpw adm Oudegracht-admin1 "$ADMIN_PW"
login ed redacteur@hua.local Oudegracht-redactie1; newpw ed Oudegracht-redactie1 "$ED_PW"
check "beheerder ingelogd met eigen wachtwoord" 'get adm "$A/index.php" | grep -q "Hotspots"'
check "redacteur ingelogd met eigen wachtwoord" 'get ed "$A/index.php" | grep -q "Hotspots"'

echo "A. Gereflecteerde XSS via de URL"
X='%22%3E%3Cscript%3Ealert(666)%3C%2Fscript%3E'
for u in "$A/login.php?x=$X" "$A/forgot.php?email=$X" "$A/reset.php?token=$X" "$A/hotspot-edit.php?id=1$X" "$A/quiz.php?id=1$X" "$BASE/api/content.php?lang=$X"; do
  check "geen script uit de URL in ${u##*/}" '! get adm "$u" | grep -q "<script>alert(666)"'
done

echo "B. Opgeslagen XSS via het CMS"
t=$(tok adm "$A/hotspot-edit.php")
curl -s -b "$TMP/adm" -c "$TMP/adm" -o /dev/null --data-urlencode "csrf=$t" --data-urlencode "lat=52.09" --data-urlencode "lng=5.12" \
  --data-urlencode "video_time=60" --data-urlencode "window_before=4" --data-urlencode "window_after=8" \
  --data-urlencode 'nl_title=<script>alert(666)</script>"><img src=x onerror=alert(1)>' --data-urlencode 'nl_summary=<svg onload=alert(2)>' \
  --data-urlencode 'nl_body=</textarea><script>alert(3)</script>' --data-urlencode 'nl_source_ref=javascript:alert(4)' --data-urlencode "is_published=1" "$A/hotspot-edit.php"
HID=$(sql "SELECT hotspot_id FROM hotspot_translations WHERE title LIKE '%alert(666)%' LIMIT 1")
check "aanvalstekst opgeslagen als gewone tekst (hotspot $HID)" '[ -n "$HID" ]'
check "overzicht toont titel ge-escaped" 'get adm "$A/index.php" | grep -q "&lt;script&gt;alert(666)"'
check "bewerkpagina: geen ontsnapping uit textarea" '! get adm "$A/hotspot-edit.php?id=$HID" | grep -q "</textarea><script>alert(3)"'
check "speurtocht-keuzelijst ge-escaped" '! get adm "$A/quiz.php" | grep -q "<script>alert(666)"'
check "API levert JSON (geen HTML-context)" 'curl -sI "$BASE/api/content.php" | grep -qi "content-type: application/json"'
t=$(tok adm "$A/users.php")
curl -s -b "$TMP/adm" -c "$TMP/adm" -o /dev/null --data-urlencode "csrf=$t" --data-urlencode 'name=<img src=x onerror=alert(5)>' --data-urlencode "email=xss@hua.local" --data-urlencode "password=Een heel lang wachtwoord 2026" --data-urlencode "role=editor" "$A/users.php"
check "gebruikersnaam ge-escaped in de lijst" 'get adm "$A/users.php" | grep -q "&lt;img src=x onerror=alert(5)&gt;"'

echo "C. Kwaadaardige uploads"
printf '<?php echo "PWNED-".(6*111); ?>' > "$TMP/shell.jpg"
printf '<svg xmlns="http://www.w3.org/2000/svg" onload="alert(1)"><script>alert(2)</script></svg>' > "$TMP/x.svg"
printf '<html><script>alert(1)</script></html>' > "$TMP/x.html"
# polyglot: echte JPEG met PHP-code erachter
cp "$ROOT/src/uploads/archief-werven-17304feb.jpg" "$TMP/poly.php.jpg"; printf '<?php echo "PWNED-".(6*111); ?>' >> "$TMP/poly.php.jpg"
up() { local t; t=$(tok adm "$A/hotspot-edit.php?id=$HID"); curl -s -b "$TMP/adm" -c "$TMP/adm" -o "$TMP/up.html" -w "%{http_code}" -F "csrf=$t" -F "action=add_media" --form-string "alt_nl=test" -F "type=source" -F "media=@$(cygpath -w "$1");filename=$2" "$A/hotspot-edit.php?id=$HID"; }
before=$(sql "SELECT COUNT(*) FROM hotspot_media")
echo "  (php: HTTP $(up "$TMP/shell.jpg" shell.jpg))"; check "PHP vermomd als .jpg geweigerd" '[ "$(sql "SELECT COUNT(*) FROM hotspot_media")" = "$before" ]'
echo "  (svg: HTTP $(up "$TMP/x.svg" x.svg))"; check "SVG met script geweigerd" '[ "$(sql "SELECT COUNT(*) FROM hotspot_media")" = "$before" ]'
echo "  (html: HTTP $(up "$TMP/x.html" x.jpg))"; check "HTML als .jpg geweigerd" '[ "$(sql "SELECT COUNT(*) FROM hotspot_media")" = "$before" ]'
echo "  (polyglot upload: HTTP $(up "$TMP/poly.php.jpg" "evil.php"); melding: $(grep -o 'field-error[^<]*<[^>]*>[^<]*\|flash[^>]*>[^<]*' "$TMP/up.html" | head -2 | tr "
" " "))"
PF=$(sql "SELECT file FROM hotspot_media ORDER BY id DESC LIMIT 1")
check "polyglot krijgt willekeurige naam met .jpg ($PF)" '[[ "$PF" =~ ^[a-f0-9]{24}\.jpg$ ]]'
check "PHP-code in de polyglot wordt niet uitgevoerd" '! curl -s "$BASE/uploads/$PF" | grep -q "PWNED-666"'
check "upload geserveerd met sandbox-CSP en nosniff" 'curl -sI "$BASE/uploads/$PF" | grep -qi "sandbox" && curl -sI "$BASE/uploads/$PF" | grep -qi "nosniff"'

echo "D. Path traversal"
for u in "$BASE/uploads/..%2fincludes%2fconfig.php" "$BASE/uploads/%2e%2e/includes/config.php" "$BASE/public/..%2f..%2fsrc%2fincludes%2fconfig.php" "$BASE/api/..%2fincludes%2fdb.php"; do
  check "traversal geblokkeerd: ${u#$BASE/}" '! curl -s "$u" | grep -q "db_pass"'
done
t=$(tok adm "$A/hotspot-edit.php?id=$HID")
curl -s -b "$TMP/adm" -o /dev/null --data-urlencode "csrf=$t" --data-urlencode "action=delete_media" --data-urlencode "media_id=0 OR 1=1" "$A/hotspot-edit.php?id=$HID"
check "media_id met SQL wist niets" '[ "$(sql "SELECT COUNT(*) FROM hotspot_media")" -gt 0 ]'

echo "E. Rechten omzeilen als redacteur"
for p in route.php settings.php users.php; do
  check "redacteur komt niet op $p" '! get ed "$A/$p" | grep -q "<h1>$(case $p in route.php) echo Vaarroute;; settings.php) echo Instellingen;; users.php) echo Gebruikers;; esac)"'
done
t=$(tok ed "$A/index.php")
curl -s -b "$TMP/ed" -o /dev/null --data-urlencode "csrf=$t" --data-urlencode "name=Hacker" --data-urlencode "email=hacker@evil.test" --data-urlencode "password=Ik word stiekem beheerder 1" --data-urlencode "role=admin" "$A/users.php"
check "redacteur kan geen beheerder aanmaken" '[ "$(sql "SELECT COUNT(*) FROM users WHERE email=\"hacker@evil.test\"")" = 0 ]'
curl -s -b "$TMP/ed" -o /dev/null --data-urlencode "csrf=$t" --data-urlencode "video_time=1" --data-urlencode "lat=52.09" --data-urlencode "lng=5.12" "$A/route.php"
check "redacteur kan geen routepunt opslaan" '[ "$(sql "SELECT COUNT(*) FROM route_points WHERE video_time=1")" = 0 ]'
EDID=$(sql "SELECT id FROM users WHERE email='redacteur@hua.local'")
curl -s -b "$TMP/ed" -o /dev/null --data-urlencode "csrf=$t" --data-urlencode "action=role" --data-urlencode "id=$EDID" "$A/users.php"
check "redacteur kan zichzelf geen beheerder maken" '[ "$(sql "SELECT role FROM users WHERE id=$EDID")" = editor ]'

echo "F. Sessies en cookies"
check "publieke pagina zet geen CMS-cookie" '! curl -sI "$BASE/public/" | grep -qi "set-cookie"'
check "CMS-pagina niet in cache" 'curl -sI -b "$TMP/adm" "$A/index.php" | grep -qi "cache-control: no-store"'
cp "$TMP/adm" "$TMP/oud"; t=$(tok adm "$A/index.php"); curl -s -b "$TMP/adm" -o /dev/null --data-urlencode "csrf=$t" "$A/logout.php"
check "oude sessie werkt niet meer na uitloggen" '! get oud "$A/index.php" | grep -q "<h1>Hotspots"'
check "uitloggen via GET (zonder token) logt niet uit" 'login g admin@hua.local "$ADMIN_PW"; curl -s -b "$TMP/g" -o /dev/null "$A/logout.php"; get g "$A/index.php" | grep -q "<h1>Hotspots"'

echo "G. Wachtwoord vergeten"
r1=$(t=$(tok f1 "$A/forgot.php"); curl -s -b "$TMP/f1" --data-urlencode "csrf=$t" --data-urlencode "email=admin@hua.local" "$A/forgot.php" | grep -o 'role="status"[^<]*<[^>]*>[^<]*' | head -1)
r2=$(t=$(tok f2 "$A/forgot.php"); curl -s -b "$TMP/f2" --data-urlencode "csrf=$t" --data-urlencode "email=bestaatniet@hua.local" "$A/forgot.php" | grep -o 'role="status"[^<]*<[^>]*>[^<]*' | head -1)
check "zelfde melding voor bestaand en onbekend e-mailadres" '[ "$r1" = "$r2" ]'
t=$(tok f3 "$A/forgot.php"); curl -s -b "$TMP/f3" -o /dev/null --data-urlencode "csrf=$t" --data-urlencode $'email=admin@hua.local\r\nBcc: slachtoffer@evil.test' "$A/forgot.php"
check "geen mail-header-injectie" '! grep -qi "evil.test" "$ROOT/mail.log" 2>/dev/null'
check "resetlink gebruikt vast adres, niet de Host-header" 't=$(tok f4 "$A/forgot.php"); curl -s -b "$TMP/f4" -o /dev/null -H "Host: evil.test" --data-urlencode "csrf=$t" --data-urlencode "email=admin@hua.local" "$A/forgot.php"; ! grep -q "http://evil.test" "$ROOT/mail.log" 2>/dev/null'

echo "H. Rommel en grenzen"
check "heel lange titel geeft nette foutmelding" 't=$(tok adm2 "$A/login.php"); login adm2 admin@hua.local "$ADMIN_PW"; t=$(tok adm2 "$A/hotspot-edit.php"); curl -s -b "$TMP/adm2" --data-urlencode "csrf=$t" --data-urlencode "lat=52.09" --data-urlencode "lng=5.12" --data-urlencode "video_time=1" --data-urlencode "window_before=4" --data-urlencode "window_after=8" --data-urlencode "nl_title=$(head -c 5000 /dev/zero | tr "\0" A)" --data-urlencode "nl_summary=x" --data-urlencode "nl_body=x" "$A/hotspot-edit.php" | grep -q "Maximaal 120 tekens"'
check "array in plaats van tekst crasht niet (geen 500)" '[ "$(curl -s -o /dev/null -w "%{http_code}" -b "$TMP/adm2" -d "csrf[]=a&email[]=b&password[]=c" "$A/login.php")" != 500 ]'
check "coördinaten buiten Utrecht geweigerd" 't=$(tok adm2 "$A/route.php"); curl -s -b "$TMP/adm2" -o /dev/null --data-urlencode "csrf=$t" --data-urlencode "video_time=7" --data-urlencode "lat=48.85" --data-urlencode "lng=2.35" "$A/route.php"; [ "$(sql "SELECT COUNT(*) FROM route_points WHERE video_time=7")" = 0 ]'
check "NaN/Infinity als getal geweigerd" 't=$(tok adm2 "$A/route.php"); curl -s -b "$TMP/adm2" -o /dev/null --data-urlencode "csrf=$t" --data-urlencode "video_time=INF" --data-urlencode "lat=NAN" --data-urlencode "lng=5.12" "$A/route.php"; [ "$(sql "SELECT COUNT(*) FROM route_points")" = 6 ]'

echo "I. Server"
check "geen PHP-versie in X-Powered-By" '! curl -sI "$A/login.php" | grep -qi "x-powered-by"'
check "PUT/DELETE/OPTIONS geweigerd" '[ "$(curl -s -o /dev/null -w "%{http_code}" -X PUT "$A/login.php")" = 403 ] && [ "$(curl -s -o /dev/null -w "%{http_code}" -X DELETE "$BASE/api/content.php")" = 403 ]'
check "CMS niet in een iframe te laden (clickjacking)" 'curl -sI "$A/login.php" | grep -qi "frame-ancestors .none."'

echo; echo "Resultaat: $PASS geslaagd, $FAIL mislukt"
rm -rf "$TMP"
