#!/usr/bin/env bash
# Beveiligingstest voor het CMS. Draai op een TESTdatabase: het script zet de database terug naar seed.sql.
#   bash tests/security.sh
# Vereist: XAMPP (Apache + MySQL) draait, repository staat in C:/xampp/htdocs/HUA-2.
set -u
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
BASE=http://localhost/HUA-2/src/admin
MYSQL=/c/xampp/mysql/bin/mysql.exe
PHP=/c/xampp/php/php.exe
TMP=$(mktemp -d)
PASS=0; FAIL=0
ok()   { PASS=$((PASS+1)); echo "  OK   $1"; }
bad()  { FAIL=$((FAIL+1)); echo "  FOUT $1"; }
check() { if eval "$2"; then ok "$1"; else bad "$1"; fi; }
sql()  { "$MYSQL" -uroot oudegracht -N -e "$1"; }
reset_db() { "$MYSQL" -uroot < "$ROOT/src/database/schema.sql" && "$MYSQL" -uroot < "$ROOT/src/database/seed.sql" && "$MYSQL" -uroot < "$ROOT/src/database/demo-accounts.sql"; rm -f "$ROOT/mail.log"; }
tok()  { curl -s -b "$TMP/$1" -c "$TMP/$1" "$2" | grep -o 'name="csrf" value="[a-f0-9]*"' | head -1 | sed 's/.*value="//;s/"//'; }
login() { # login <jar> <email> <wachtwoord>  -> schrijft redirect-doel
  local t; t=$(tok "$1" "$BASE/login.php")
  curl -s -b "$TMP/$1" -c "$TMP/$1" -o /dev/null -w "%{redirect_url}" --data-urlencode "csrf=$t" --data-urlencode "email=$2" --data-urlencode "password=$3" "$BASE/login.php"
}
ROOT_W=$(cygpath -m "$ROOT")
totp_now() { "$PHP" -r "require '$ROOT_W/src/includes/totp.php'; echo totp_code('$1', intdiv(time(), 30) + ${2:-0});"; }

ADMIN=admin@hua.local; ADMIN_PW=Oudegracht-admin1; NEW_PW='Lange zin over de Oudegracht 1929'
EDITOR=redacteur@hua.local; EDITOR_PW=Oudegracht-redactie1; EDITOR_NEW='Schrijver werkt graag aan de werven'
reset_db

echo "1. Afgeschermde bestanden"
for u in .git/config .git/HEAD tests/security.sh tools/maak-beheerder.php src/includes/config.php src/includes/config.example.php src/database/demo-accounts.sql src/includes/db.php src/database/seed.sql mail.log; do
  c=$(curl -s -o /dev/null -w "%{http_code}" "http://localhost/HUA-2/$u"); check "$u niet opvraagbaar ($c)" '[[ $c == 403 || $c == 404 ]]'
done

echo "2. SQL-injectie"
r=$(login sqli "' OR '1'='1' -- " "x")
check "login met ' OR '1'='1 werkt niet" '[[ $r != *index.php* ]]'
r=$(login sqli2 "admin@hua.local' -- " "x")
check "login met commentaar-truc werkt niet" '[[ $r != *index.php* ]]'
check "users-tabel nog intact" '[[ $(sql "SELECT COUNT(*) FROM users") == 2 ]]'
sql "DELETE FROM login_attempts"

echo "3. Eerste login: tijdelijk wachtwoord moet worden vervangen"
r=$(login a "$ADMIN" "$ADMIN_PW")
check "na login doorgestuurd" '[[ $r == *index.php* ]]'
c=$(curl -s -b "$TMP/a" -o /dev/null -w "%{redirect_url}" "$BASE/users.php")
check "andere pagina's geblokkeerd tot wachtwoord gewijzigd" '[[ $c == *account.php* ]]'
t=$(tok a "$BASE/account.php")
body=$(curl -s -b "$TMP/a" -c "$TMP/a" -L --data-urlencode "csrf=$t" -d action=password --data-urlencode "current=$ADMIN_PW" --data-urlencode "password=$ADMIN_PW" --data-urlencode "password2=$ADMIN_PW" "$BASE/account.php")
check "demo-wachtwoord opnieuw kiezen geweigerd" 'grep -q "te bekend\|ander wachtwoord\|e-mailadres niet" <<<"$body"'
curl -s -b "$TMP/a" -c "$TMP/a" -o /dev/null --data-urlencode "csrf=$t" -d action=password --data-urlencode "current=$ADMIN_PW" --data-urlencode "password=$NEW_PW" --data-urlencode "password2=$NEW_PW" "$BASE/account.php"
c=$(curl -s -b "$TMP/a" -o /dev/null -w "%{http_code}" "$BASE/users.php")
check "na nieuw wachtwoord toegang tot gebruikers (200)" '[[ $c == 200 ]]'

echo "4. Brute force"
sql "DELETE FROM login_attempts"
for i in 1 2 3 4 5; do login bf "$EDITOR" "fout$i" >/dev/null; done
r=$(login bf "$EDITOR" "$EDITOR_PW")
check "na 5 foute pogingen ook het goede wachtwoord geblokkeerd (per IP)" '[[ $r != *index.php* ]]'
sql "DELETE FROM login_attempts"
sql "INSERT INTO login_attempts (kind, ip, email) SELECT 'login', CONCAT('10.0.0.', seq), 'redacteur@hua.local' FROM (SELECT 1 seq UNION SELECT 2 UNION SELECT 3 UNION SELECT 4 UNION SELECT 5 UNION SELECT 6 UNION SELECT 7 UNION SELECT 8 UNION SELECT 9 UNION SELECT 10) s"
r=$(login bf2 "$EDITOR" "$EDITOR_PW")
check "10 pogingen vanaf wisselende IP's blokkeren het account" '[[ $r != *index.php* ]]'
sql "DELETE FROM login_attempts"

sql "DELETE FROM login_attempts"
for i in 1 2 3 4; do login bf3 "$EDITOR" "fout$i" >/dev/null; done
login own "$ADMIN" "$NEW_PW" >/dev/null   # aanvaller logt tussendoor in met een eigen account
login bf3 "$EDITOR" "fout5" >/dev/null
r=$(login bf3 "$EDITOR" "$EDITOR_PW")
check "inloggen met een eigen account zet de IP-teller niet op nul" '[[ $r != *index.php* ]]'
sql "DELETE FROM login_attempts"

echo "5. Geen informatie over bestaande accounts"
m1=$(t=$(tok e1 "$BASE/login.php"); curl -s -b "$TMP/e1" -d "csrf=$t&email=bestaat.niet@hua.local&password=x" "$BASE/login.php" | grep -o 'role="alert"[^<]*>[^<]*')
m2=$(t=$(tok e2 "$BASE/login.php"); curl -s -b "$TMP/e2" -d "csrf=$t&email=$EDITOR&password=x" "$BASE/login.php" | grep -o 'role="alert"[^<]*>[^<]*')
check "zelfde foutmelding voor onbekend adres en fout wachtwoord" '[[ "$m1" == "$m2" && -n "$m1" ]]'
timing() { # mediaan van 5 inlogpogingen in seconden
  for i in 1 2 3 4 5; do local t; t=$(tok "tm$i" "$BASE/login.php")
    curl -s -b "$TMP/tm$i" -o /dev/null -w "%{time_total}
" -d "csrf=$t&email=$1&password=x" "$BASE/login.php"; sql "DELETE FROM login_attempts"; done | sort -n | sed -n 3p
}
ta=$(timing bestaat.niet@hua.local); tb=$(timing "$EDITOR")
check "reactietijd vergelijkbaar (onbekend ${ta}s / bestaand ${tb}s)" "awk 'BEGIN{d=$ta-$tb; if(d<0)d=-d; exit !(d<0.15)}'"
sql "DELETE FROM login_attempts"

echo "6. CSRF en sessies"
c=$(curl -s -b "$TMP/a" -o /dev/null -w "%{http_code}" -d "action=delete&id=2" "$BASE/users.php")
check "POST zonder CSRF-token geweigerd ($c)" '[[ $c == 400 ]]'
c=$(curl -s -b "$TMP/a" -o /dev/null -w "%{http_code}" -d "csrf=0000&action=delete&id=2" "$BASE/users.php")
check "POST met vals CSRF-token geweigerd ($c)" '[[ $c == 400 ]]'
sid=$(curl -s -D - -o /dev/null -b "hua_cms=aanvallerkozeditid1234567890" "$BASE/login.php" | grep -i "set-cookie: hua_cms" | sed 's/.*hua_cms=\([^;]*\).*/\1/')
check "zelfgekozen sessie-ID wordt niet overgenomen" '[[ -n "$sid" && "$sid" != aanvallerkozeditid1234567890 ]]'
h=$(curl -s -D - -o /dev/null "$BASE/login.php")
check "cookie HttpOnly + SameSite=Strict" 'grep -qi "set-cookie: hua_cms=.*httponly.*samesite=strict" <<<"$h"'
check "Content-Security-Policy aanwezig" 'grep -qi "^content-security-policy:.*frame-ancestors" <<<"$h"'
check "X-Frame-Options DENY" 'grep -qi "^x-frame-options: deny" <<<"$h"'
check "Cache-Control no-store" 'grep -qi "^cache-control: no-store" <<<"$h"'
body=$(curl -s -b "$TMP/a" "$BASE/hotspot-edit.php?id[]=1")
check "vreemde invoer (array) toont geen PHP-fout" '! grep -qi "warning\|fatal\|stack trace\|C:\\\\xampp" <<<"$body"'

echo "7. Rechten omzeilen via 'element inspecteren'"
r=$(login ed "$EDITOR" "$EDITOR_PW"); t=$(tok ed "$BASE/account.php")
curl -s -b "$TMP/ed" -c "$TMP/ed" -o /dev/null --data-urlencode "csrf=$t" -d action=password --data-urlencode "current=$EDITOR_PW" --data-urlencode "password=$EDITOR_NEW" --data-urlencode "password2=$EDITOR_NEW" "$BASE/account.php"
t=$(tok ed "$BASE/index.php")
for p in users.php route.php settings.php; do
  c=$(curl -s -b "$TMP/ed" -o /dev/null -w "%{http_code}" -d "csrf=$t&action=role&id=2" "$BASE/$p")
  check "redacteur POST naar $p geweigerd ($c)" '[[ $c == 403 ]]'
done
check "redacteur is nog steeds redacteur" '[[ $(sql "SELECT role FROM users WHERE email=\"$EDITOR\"") == editor ]]'
t=$(tok a "$BASE/users.php")
curl -s -b "$TMP/a" -o /dev/null -d "csrf=$t&action=role&id=1" "$BASE/users.php"
curl -s -b "$TMP/a" -o /dev/null -d "csrf=$t&action=password&id=1&password=EenHeelLangWachtwoord" "$BASE/users.php"
check "beheerder kan eigen rol/wachtwoord niet via users.php wijzigen" '[[ $(sql "SELECT role FROM users WHERE id=1") == admin ]] && [[ $(sql "SELECT must_change_pw FROM users WHERE id=1") == 0 ]]'
sql "INSERT INTO hotspot_media (hotspot_id, type, file, alt_nl) VALUES (2, 'then', 'nep.jpg', 'test')"
mid=$(sql "SELECT MAX(id) FROM hotspot_media"); t=$(tok ed "$BASE/hotspot-edit.php?id=1")
curl -s -b "$TMP/ed" -o /dev/null -d "csrf=$t&action=delete_media&media_id=$mid" "$BASE/hotspot-edit.php?id=1"
check "foto van een andere hotspot verwijderen via aangepast media_id lukt niet" '[[ $(sql "SELECT COUNT(*) FROM hotspot_media WHERE id=$mid") == 1 ]]'
t=$(tok ed "$BASE/quiz.php")
curl -s -b "$TMP/ed" -o /dev/null --data-urlencode "csrf=$t" -d "hotspot_id=1 OR 1=1&type=evil&correct_answer=99" --data-urlencode "nl_question=Test" "$BASE/quiz.php"
check "gemanipuleerde quizvelden niet opgeslagen" '[[ $(sql "SELECT COUNT(*) FROM quiz_items WHERE type NOT IN (\"find\",\"choice\") OR correct_answer > 10") == 0 ]]'

echo "8. Wachtwoord vergeten"
t=$(tok f1 "$BASE/forgot.php")
m1=$(curl -s -b "$TMP/f1" -d "csrf=$t&email=bestaat.niet@hua.local" "$BASE/forgot.php" | grep -o 'role="status">[^<]*')
t=$(tok f2 "$BASE/forgot.php")
sid=$(awk '$6=="hua_cms"{print $7}' "$TMP/f2")   # curl koppelt cookies aan de Host-header, dus handmatig meesturen
m2=$(curl -s -H "Cookie: hua_cms=$sid" -H "Host: aanvaller.example" -d "csrf=$t&email=$EDITOR" "$BASE/forgot.php" | grep -o 'role="status">[^<]*')
check "zelfde melding voor onbekend en bekend adres" '[[ "$m1" == "$m2" && -n "$m1" ]]'
link=$(grep -o 'http[^ ]*reset.php?token=[A-Za-z0-9_-]*' "$ROOT/mail.log" | tail -1)
check "resetlink gebruikt vast base_url, niet de vervalste Host-header" '[[ $link == http://localhost/HUA-2/src/admin/reset.php* ]]'
check "token staat alleen gehasht in de database" '[[ $(sql "SELECT COUNT(*) FROM password_resets WHERE token_hash = \"${link##*token=}\"") == 0 ]]'
t=$(tok r1 "$link")
curl -s -b "$TMP/r1" -o /dev/null --data-urlencode "csrf=$t" --data-urlencode "token=${link##*token=}" --data-urlencode "password=Nieuw wachtwoord voor de redactie" --data-urlencode "password2=Nieuw wachtwoord voor de redactie" "$BASE/reset.php"
r=$(login r2 "$EDITOR" "Nieuw wachtwoord voor de redactie"); sql "DELETE FROM login_attempts"
check "inloggen met het nieuwe wachtwoord werkt" '[[ $r == *index.php* ]]'
c=$(curl -s -b "$TMP/ed" -o /dev/null -w "%{redirect_url}" "$BASE/index.php")
check "oude sessie van de redacteur is beëindigd na de reset" '[[ $c == *login.php* ]]'
body=$(curl -s "$link")
check "resetlink werkt maar één keer" 'grep -q "ongeldig of verlopen" <<<"$body"'
body=$(curl -s "$BASE/reset.php?token=AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA")
check "geraden token werkt niet" 'grep -q "ongeldig of verlopen" <<<"$body"'
for i in 1 2 3 4; do t=$(tok f3 "$BASE/forgot.php"); curl -s -b "$TMP/f3" -o /dev/null -d "csrf=$t&email=$ADMIN" "$BASE/forgot.php"; done
check "maximaal 3 resetmails per account per kwartier" '[[ $(grep -c "Aan: $ADMIN" "$ROOT/mail.log") -le 3 ]]'
sql "DELETE FROM login_attempts"

echo "9. Tweestapsverificatie (2FA)"
t=$(tok a "$BASE/account.php")
page=$(curl -s -b "$TMP/a" -c "$TMP/a" -L -d "csrf=$t&action=2fa_start" "$BASE/account.php")
secret=$(grep -o 'secret=[A-Z2-7]*' <<<"$page" | head -1 | cut -d= -f2)
check "QR/sleutel getoond bij instellen" '[[ ${#secret} == 32 ]]'
curl -s -b "$TMP/a" -o /dev/null --data-urlencode "csrf=$t" -d action=2fa_confirm --data-urlencode "current=$NEW_PW" -d "code=000000" "$BASE/account.php"
check "verkeerde bevestigingscode zet 2FA niet aan" '[[ $(sql "SELECT totp_secret IS NULL FROM users WHERE id=1") == 1 ]]'
curl -s -b "$TMP/a" -o /dev/null --data-urlencode "csrf=$t" -d action=2fa_confirm --data-urlencode "current=fout" -d "code=$(totp_now "$secret")" "$BASE/account.php"
check "2FA aanzetten zonder juist wachtwoord lukt niet" '[[ $(sql "SELECT totp_secret IS NULL FROM users WHERE id=1") == 1 ]]'
curl -s -b "$TMP/a" -o /dev/null --data-urlencode "csrf=$t" -d action=2fa_confirm --data-urlencode "current=$NEW_PW" -d "code=$(totp_now "$secret")" "$BASE/account.php"
check "goede code + wachtwoord zet 2FA aan" '[[ $(sql "SELECT totp_secret FROM users WHERE id=1") == "$secret" ]]'
r=$(login z "$ADMIN" "$NEW_PW")
check "wachtwoord alleen is niet genoeg: door naar stap 2" '[[ $r == *login-2fa.php* ]]'
c=$(curl -s -b "$TMP/z" -o /dev/null -w "%{redirect_url}" "$BASE/index.php")
check "zonder code geen toegang tot het CMS" '[[ $c == *login.php* ]]'
used=$(sql "SELECT totp_last_step FROM users WHERE id=1")
t=$(tok z "$BASE/login-2fa.php")
r=$(curl -s -b "$TMP/z" -c "$TMP/z" -o /dev/null -w "%{redirect_url}" -d "csrf=$t&code=$(totp_now "$secret")" "$BASE/login-2fa.php")
check "dezelfde code nog een keer gebruiken (replay) wordt geweigerd" '[[ $r != *index.php* ]]'
sleep_until_next() { local s=$(( 30 - $(date +%s) % 30 + 1 )); sleep "$s"; }
sleep_until_next
t=$(tok z "$BASE/login-2fa.php")
r=$(curl -s -b "$TMP/z" -c "$TMP/z" -o /dev/null -w "%{redirect_url}" -d "csrf=$t&code=$(totp_now "$secret")" "$BASE/login-2fa.php")
check "nieuwe geldige code geeft toegang" '[[ $r == *index.php* ]]'
sql "DELETE FROM login_attempts"
login z2 "$ADMIN" "$NEW_PW" >/dev/null
for i in 1 2 3 4 5; do t=$(tok z2 "$BASE/login-2fa.php"); curl -s -b "$TMP/z2" -c "$TMP/z2" -o /dev/null -d "csrf=$t&code=12345$i" "$BASE/login-2fa.php"; done
t=$(tok z2 "$BASE/login-2fa.php")
r=$(curl -s -b "$TMP/z2" -c "$TMP/z2" -o /dev/null -w "%{redirect_url}" -d "csrf=$t&code=$(totp_now "$secret" 1)" "$BASE/login-2fa.php")
check "na 5 foute codes geblokkeerd (codes raden kan niet)" '[[ $r != *index.php* ]]'
sql "DELETE FROM login_attempts"

echo "9b. Mijn account: wachtwoord raden met een overgenomen sessie"
t=$(tok z "$BASE/account.php")
for i in 1 2 3 4 5; do curl -s -b "$TMP/z" -c "$TMP/z" -o /dev/null -d "csrf=$t&action=password&current=gok$i&password=x&password2=x" "$BASE/account.php"; done
c=$(curl -s -b "$TMP/z" -c "$TMP/z" -o /dev/null -w "%{redirect_url}" -d "csrf=$t&action=2fa_off&current=gok6&code_off=000000" "$BASE/account.php")
check "na 5 foute wachtwoorden op Mijn account uitgelogd" '[[ $c == *login.php* ]]'
check "2FA staat nog aan" '[[ $(sql "SELECT totp_secret IS NOT NULL FROM users WHERE id=1") == 1 ]]'
sql "DELETE FROM login_attempts"
sleep $(( 30 - $(date +%s) % 30 + 1 ))
login z "$ADMIN" "$NEW_PW" >/dev/null; t=$(tok z "$BASE/login-2fa.php")
curl -s -b "$TMP/z" -c "$TMP/z" -o /dev/null -d "csrf=$t&code=$(totp_now "$secret")" "$BASE/login-2fa.php"

echo "10. Wachtwoordwijziging beëindigt andere sessies"
t=$(tok z "$BASE/account.php")
curl -s -b "$TMP/z" -c "$TMP/z" -o /dev/null --data-urlencode "csrf=$t" -d action=password --data-urlencode "current=$NEW_PW" --data-urlencode "password=Nog een ander lang wachtwoord" --data-urlencode "password2=Nog een ander lang wachtwoord" "$BASE/account.php"
c=$(curl -s -b "$TMP/a" -o /dev/null -w "%{redirect_url}" "$BASE/index.php")
check "sessie op het andere 'apparaat' is uitgelogd" '[[ $c == *login.php* ]]'
c=$(curl -s -b "$TMP/z" -o /dev/null -w "%{http_code}" "$BASE/index.php")
check "eigen sessie blijft geldig ($c)" '[[ $c == 200 ]]'

reset_db
rm -rf "$TMP"
echo
echo "Resultaat: $PASS geslaagd, $FAIL mislukt"
[[ $FAIL == 0 ]]
