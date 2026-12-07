#!/usr/bin/env bash
set -u

BASE_URL=${BASE_URL:-http://127.0.0.1:8000}
ROOT=$(cd "$(dirname "$0")/.." && pwd)
WORK=$(mktemp -d)
CREDS="$WORK/credentials"
PASS=0
FAIL=0
MAIL_FILE="$ROOT/storage/mails.log"
MAIL_EXISTED=0
MAIL_SIZE=0
if [ -f "$MAIL_FILE" ]; then
  MAIL_EXISTED=1
  MAIL_SIZE=$(wc -c < "$MAIL_FILE")
fi

cleanup() {
  if [ "$MAIL_EXISTED" -eq 1 ]; then
    truncate -s "$MAIL_SIZE" "$MAIL_FILE"
  elif [ -f "$MAIL_FILE" ]; then
    rm -f "$MAIL_FILE"
  fi
  rm -rf "$WORK"
}
trap cleanup EXIT

check() {
  label=$1
  shift
  if "$@"; then
    printf 'OK - %s\n' "$label"
    PASS=$((PASS + 1))
  else
    printf 'ÉCHEC - %s\n' "$label"
    FAIL=$((FAIL + 1))
  fi
}

status_is() {
  [ "$1" = "$2" ]
}

get_token() {
  php -r '$html=file_get_contents($argv[1]); preg_match("/name=\"csrf_token\" value=\"([^\"]+)/",$html,$match); echo isset($match[1]) ? $match[1] : "";' "$1"
}

request_status() {
  curl -sS -b "$1" -c "$1" -o "$2" -w '%{http_code}' "$3"
}

check_menu() {
  jar=$1
  path=$2
  curl -sS -b "$jar" "$BASE_URL$path" > "$BODY"
  links=$(php -r '$s=file_get_contents($argv[1]); $s=substr($s,0,strpos($s,"</nav>")+6); preg_match_all("/href=\"([^\"]+)\"/",$s,$m); echo implode(PHP_EOL,$m[1]);' "$BODY")
  for link in $links; do
    code=$(curl -sS -b "$jar" -o /dev/null -w '%{http_code}' "$BASE_URL$link")
    [ "$code" != 404 ] && [ "$code" != 500 ] || return 1
  done
}

login_as() {
  jar=$1
  email=$2
  password=$3
  page="$WORK/login-$(basename "$jar").html"
  curl -sS -c "$jar" "$BASE_URL/login" > "$page"
  token=$(get_token "$page")
  curl -sS -b "$jar" -c "$jar" -o /dev/null -w '%{http_code}' -X POST "$BASE_URL/login" \
    --data-urlencode "csrf_token=$token" --data-urlencode "email=$email" \
    --data-urlencode "password=$password" --data-urlencode "next=/"
}

php -r '
require $argv[1] . "/app/config.php";
$pdo = new PDO("sqlite:" . DB_PATH);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$passwordA = bin2hex(random_bytes(16));
$passwordB = bin2hex(random_bytes(16));
$passwordAdmin = bin2hex(random_bytes(16));
$emailA = "test-a-" . bin2hex(random_bytes(5)) . "@example.test";
$emailB = "test-b-" . bin2hex(random_bytes(5)) . "@example.test";
$emailAdmin = "test-admin-" . bin2hex(random_bytes(5)) . "@example.test";
$insert = $pdo->prepare("INSERT INTO users(nom,prenom,email,password_hash,telephone,role,created_at) VALUES(?,?,?,?,?,?,?)");
foreach (array(array($emailA,$passwordA,"membre"),array($emailB,$passwordB,"membre"),array($emailAdmin,$passwordAdmin,"admin")) as $i=>$row) {
  $insert->execute(array("Test",$i ? "Autre" : "Membre",$row[0],password_hash($row[1],PASSWORD_DEFAULT),"0341234567",$row[2],date("Y-m-d H:i:s")));
}
$bookId = (int)$pdo->query("SELECT id FROM books WHERE deleted_at IS NULL ORDER BY id LIMIT 1")->fetchColumn();
$file = fopen($argv[2],"w");
foreach (array($emailA,$passwordA,$emailB,$passwordB,$emailAdmin,$passwordAdmin,(string)$bookId) as $value) fwrite($file,$value . PHP_EOL);
fclose($file);
' "$ROOT" "$CREDS" || exit 1
mapfile -t CREDENTIALS < "$CREDS"
EMAIL_A=${CREDENTIALS[0]}
PASSWORD_A=${CREDENTIALS[1]}
EMAIL_B=${CREDENTIALS[2]}
PASSWORD_B=${CREDENTIALS[3]}
ADMIN_EMAIL=${CREDENTIALS[4]}
ADMIN_PASSWORD=${CREDENTIALS[5]}
BOOK_ID=${CREDENTIALS[6]}

VISITOR="$WORK/visitor.cookies"
MEMBER_A="$WORK/member-a.cookies"
MEMBER_B="$WORK/member-b.cookies"
ADMIN="$WORK/admin.cookies"
BODY="$WORK/body.html"
HEADERS="$WORK/headers.txt"

curl -sS -D "$HEADERS" -o /dev/null -c "$VISITOR" "$BASE_URL/books"
code=$(awk 'toupper($1) ~ /^HTTP/ {value=$2} END {print value}' "$HEADERS")
check "un visiteur est redirigé depuis le catalogue" status_is "$code" 303
check "la redirection de catalogue mène à la connexion" grep -qi 'Location: .*login?next=' "$HEADERS"

code=$(curl -sS -o "$BODY" -w '%{http_code}' "$BASE_URL/page-inexistante")
check "une route inconnue renvoie 404" status_is "$code" 404

code=$(curl -sS -o "$BODY" -w '%{http_code}' -X POST "$BASE_URL/logout")
check "un POST sans jeton CSRF renvoie 403" status_is "$code" 403

curl -sS -c "$VISITOR" "$BASE_URL/register" > "$BODY"
TOKEN=$(get_token "$BODY")
REGISTER_PASSWORD=$(php -r 'echo bin2hex(random_bytes(16));')
REGISTER_EMAIL="test-register-$(php -r 'echo bin2hex(random_bytes(5));')@example.test"
code=$(curl -sS -b "$VISITOR" -o "$BODY" -w '%{http_code}' -X POST "$BASE_URL/api/validate/register" \
  -H "X-CSRF-Token: $TOKEN" --data-urlencode 'nom=Compte' --data-urlencode 'prenom=Test' \
  --data-urlencode "email=$REGISTER_EMAIL" --data-urlencode "password=$REGISTER_PASSWORD" \
  --data-urlencode "confirm_password=$REGISTER_PASSWORD" --data-urlencode 'telephone=0341234567')
check "la validation AJAX accepte une inscription valide" bash -c 'test "$1" = 200 && grep -q "\"ok\":true" "$2"' _ "$code" "$BODY"
code=$(curl -sS -b "$VISITOR" -c "$VISITOR" -o "$BODY" -w '%{http_code}' -X POST "$BASE_URL/register" \
  --data-urlencode "csrf_token=$TOKEN" --data-urlencode 'nom=Compte' --data-urlencode 'prenom=Test' \
  --data-urlencode "email=$REGISTER_EMAIL" --data-urlencode "password=$REGISTER_PASSWORD" \
  --data-urlencode "confirm_password=$REGISTER_PASSWORD" --data-urlencode 'telephone=0341234567' \
  --data-urlencode 'role=admin')
check "l’inscription redirige après succès" status_is "$code" 303
role=$(php -r 'require $argv[1] . "/app/config.php"; $p=new PDO("sqlite:".DB_PATH); $s=$p->prepare("SELECT role FROM users WHERE email=?"); $s->execute(array($argv[2])); echo $s->fetchColumn();' "$ROOT" "$REGISTER_EMAIL")
check "un rôle transmis à l’inscription reste membre" test "$role" = membre

curl -sS -b "$VISITOR" -c "$VISITOR" "$BASE_URL/forgot-password" > "$BODY"
TOKEN=$(get_token "$BODY")
curl -sS -b "$VISITOR" -c "$VISITOR" -o /dev/null -X POST "$BASE_URL/forgot-password" \
  --data-urlencode "csrf_token=$TOKEN" --data-urlencode "email=$EMAIL_A"
curl -sS -b "$VISITOR" -c "$VISITOR" "$BASE_URL/forgot-password" > "$WORK/forgot-existing.html"
message_existing=$(grep -o 'Si cette adresse existe, un lien de réinitialisation a été envoyé\.' "$WORK/forgot-existing.html" | head -1)
RESET_TOKEN=$(php -r 'require $argv[1] . "/app/config.php"; $s=file_get_contents(MAIL_LOG_PATH); preg_match_all("~reset-password/([a-f0-9]{64})~",$s,$m); echo empty($m[1]) ? "" : end($m[1]);' "$ROOT")
curl -sS -b "$VISITOR" -c "$VISITOR" "$BASE_URL/reset-password/$RESET_TOKEN" > "$BODY"
TOKEN=$(get_token "$BODY")
NEW_PASSWORD=$(php -r 'echo bin2hex(random_bytes(16));')
code=$(curl -sS -b "$VISITOR" -c "$VISITOR" -o /dev/null -w '%{http_code}' -X POST "$BASE_URL/reset-password/$RESET_TOKEN" \
  --data-urlencode "csrf_token=$TOKEN" --data-urlencode "password=$NEW_PASSWORD" \
  --data-urlencode "confirm_password=$NEW_PASSWORD")
check "un jeton de réinitialisation permet de modifier le mot de passe" status_is "$code" 303
PASSWORD_A=$NEW_PASSWORD
code=$(curl -sS -b "$VISITOR" -o /dev/null -w '%{http_code}' "$BASE_URL/reset-password/$RESET_TOKEN")
check "un jeton de réinitialisation ne peut être réutilisé" status_is "$code" 303
curl -sS -b "$VISITOR" -c "$VISITOR" "$BASE_URL/forgot-password" > "$BODY"
TOKEN=$(get_token "$BODY")
unknown_reset_email="reset-absent-$(php -r 'echo bin2hex(random_bytes(5));')@example.test"
curl -sS -b "$VISITOR" -c "$VISITOR" -o /dev/null -X POST "$BASE_URL/forgot-password" \
  --data-urlencode "csrf_token=$TOKEN" --data-urlencode "email=$unknown_reset_email"
curl -sS -b "$VISITOR" -c "$VISITOR" "$BASE_URL/forgot-password" > "$WORK/forgot-unknown.html"
message_unknown_reset=$(grep -o 'Si cette adresse existe, un lien de réinitialisation a été envoyé\.' "$WORK/forgot-unknown.html" | head -1)
check "la demande de réinitialisation ne révèle pas l’existence du compte" test "$message_existing" = "$message_unknown_reset"

code=$(login_as "$MEMBER_A" "$EMAIL_A" "$PASSWORD_A")
check "le membre peut se connecter" status_is "$code" 303
code=$(request_status "$MEMBER_A" "$BODY" "$BASE_URL/login")
check "un membre connecté est redirigé depuis une page réservée aux visiteurs" status_is "$code" 303
code=$(login_as "$MEMBER_B" "$EMAIL_B" "$PASSWORD_B")
check "un second membre peut se connecter" status_is "$code" 303
code=$(login_as "$ADMIN" "$ADMIN_EMAIL" "$ADMIN_PASSWORD")
check "l’administrateur peut se connecter" status_is "$code" 303

code=$(curl -sS -b "$MEMBER_A" -H 'X-Requested-With: fetch' -o "$BODY" -w '%{http_code}' "$BASE_URL/books")
check "la recherche AJAX renvoie un fragment de liste" bash -c 'test "$1" = 200 && ! grep -q "<!DOCTYPE html>" "$2" && grep -q "table-responsive" "$2"' _ "$code" "$BODY"
code=$(request_status "$MEMBER_A" "$BODY" "$BASE_URL/admin/dashboard")
check "un membre reçoit 403 sur le tableau de bord admin" status_is "$code" 403
curl -sS -b "$ADMIN" -c "$ADMIN" "$BASE_URL/books/$BOOK_ID" > "$BODY"
TOKEN=$(get_token "$BODY")
code=$(curl -sS -b "$ADMIN" -c "$ADMIN" -o "$BODY" -w '%{http_code}' -X POST "$BASE_URL/books/$BOOK_ID/loan" \
  --data-urlencode "csrf_token=$TOKEN")
check "un administrateur ne peut pas emprunter" status_is "$code" 403
code=$(request_status "$MEMBER_A" "$BODY" "$BASE_URL/books/999999")
check "un identifiant de livre absent renvoie 404" status_is "$code" 404
code=$(request_status "$MEMBER_A" "$BODY" "$BASE_URL/books/abc")
check "un identifiant de livre non numérique renvoie 404" status_is "$code" 404

curl -sS -b "$MEMBER_A" -c "$MEMBER_A" "$BASE_URL/books/$BOOK_ID" > "$BODY"
TOKEN=$(get_token "$BODY")
code=$(curl -sS -b "$MEMBER_A" -c "$MEMBER_A" -o "$BODY" -w '%{http_code}' -X POST "$BASE_URL/books/$BOOK_ID/loan" \
  --data-urlencode "csrf_token=$TOKEN")
check "un membre peut demander un livre disponible" status_is "$code" 303
loan_id=$(php -r 'require $argv[1] . "/app/config.php"; $p=new PDO("sqlite:".DB_PATH); $s=$p->prepare("SELECT l.id FROM loans l JOIN users u ON u.id=l.user_id WHERE u.email=? AND l.book_id=? ORDER BY l.id DESC LIMIT 1"); $s->execute(array($argv[2],(int)$argv[3])); echo $s->fetchColumn();' "$ROOT" "$EMAIL_A" "$BOOK_ID")
curl -sS -b "$MEMBER_A" -c "$MEMBER_A" "$BASE_URL/books/$BOOK_ID" > "$BODY"
TOKEN=$(get_token "$BODY")
curl -sS -b "$MEMBER_A" -c "$MEMBER_A" -o /dev/null -X POST "$BASE_URL/books/$BOOK_ID/loan" \
  --data-urlencode "csrf_token=$TOKEN" >/dev/null
curl -sS -b "$MEMBER_A" -c "$MEMBER_A" "$BASE_URL/books/$BOOK_ID" > "$BODY"
check "une demande ouverte ne peut pas être dupliquée" grep -q 'vient d’être demandé' "$BODY"
duplicates=$(php -r 'require $argv[1] . "/app/config.php"; $p=new PDO("sqlite:".DB_PATH); $s=$p->prepare("SELECT COUNT(*) FROM loans WHERE book_id=? AND status IN (\"en_attente\",\"en_cours\")"); $s->execute(array((int)$argv[2])); echo $s->fetchColumn();' "$ROOT" "$BOOK_ID")
check "la demande ouverte reste unique en base" test "$duplicates" = 1

curl -sS -b "$MEMBER_B" -c "$MEMBER_B" "$BASE_URL/my-loans" > "$BODY"
TOKEN=$(get_token "$BODY")
code=$(curl -sS -b "$MEMBER_B" -c "$MEMBER_B" -o "$BODY" -w '%{http_code}' -X POST "$BASE_URL/loans/$loan_id/cancel" \
  --data-urlencode "csrf_token=$TOKEN")
check "un membre ne peut pas annuler l’emprunt d’un autre" status_is "$code" 404

curl -sS -b "$MEMBER_A" -c "$MEMBER_A" "$BASE_URL/profile" > "$BODY"
TOKEN=$(get_token "$BODY")
code=$(curl -sS -b "$MEMBER_A" -c "$MEMBER_A" -o /dev/null -w '%{http_code}' -X POST "$BASE_URL/profile" \
  --data-urlencode "csrf_token=$TOKEN" --data-urlencode 'section=info' --data-urlencode 'nom=Test' \
  --data-urlencode 'prenom=Membre' --data-urlencode 'telephone=0341234567' --data-urlencode 'role=admin')
role=$(php -r 'require $argv[1] . "/app/config.php"; $p=new PDO("sqlite:".DB_PATH); $s=$p->prepare("SELECT role FROM users WHERE email=?"); $s->execute(array($argv[2])); echo $s->fetchColumn();' "$ROOT" "$EMAIL_A")
check "un rôle transmis au profil reste membre" test "$code" = 303 -a "$role" = membre
curl -sS -b "$MEMBER_A" -c "$MEMBER_A" "$BASE_URL/profile" > "$BODY"
TOKEN=$(get_token "$BODY")
curl -sS -b "$MEMBER_A" -c "$MEMBER_A" -o /dev/null -X POST "$BASE_URL/profile" \
  --data-urlencode "csrf_token=$TOKEN" --data-urlencode 'section=preference' --data-urlencode 'per_page=20'
curl -sS -b "$MEMBER_A" "$BASE_URL/books" > "$BODY"
rows=$(php -r '$s=file_get_contents($argv[1]); preg_match("/<tbody>(.*?)<\\/tbody>/s",$s,$m); echo isset($m[1]) ? substr_count($m[1],"<tr>") : 0;' "$BODY")
check "la préférence de lignes par page est conservée" test "$rows" = 20

curl -sS -b "$ADMIN" "$BASE_URL/books" > "$BODY"
rows=$(php -r '$s=file_get_contents($argv[1]); preg_match("/<tbody>(.*?)<\\/tbody>/s",$s,$m); echo isset($m[1]) ? substr_count($m[1],"<tr>") : 0;' "$BODY")
check "le catalogue affiche dix lignes par défaut" test "$rows" = 10
curl -sS -b "$ADMIN" "$BASE_URL/books?page=3" > "$BODY"
rows=$(php -r '$s=file_get_contents($argv[1]); preg_match("/<tbody>(.*?)<\\/tbody>/s",$s,$m); echo isset($m[1]) ? substr_count($m[1],"<tr>") : 0;' "$BODY")
check "la troisième page du catalogue affiche huit lignes" test "$rows" = 8
curl -sS -b "$ADMIN" "$BASE_URL/books?q=%25" > "$BODY"
rows=$(php -r '$s=file_get_contents($argv[1]); preg_match("/<tbody>(.*?)<\\/tbody>/s",$s,$m); echo isset($m[1]) ? substr_count($m[1],"<tr>") : 0;' "$BODY")
check "le caractère pourcentage est échappé dans la recherche" test "$rows" = 0
code=$(curl -sS -b "$ADMIN" -o "$BODY" -w '%{http_code}' "$BASE_URL/books?sort=nonautorise")
check "un tri non autorisé est ignoré" status_is "$code" 200

curl -sS -b "$ADMIN" -c "$ADMIN" "$BASE_URL/admin/books/$BOOK_ID/delete" > "$BODY"
deleted=$(php -r 'require $argv[1] . "/app/config.php"; $p=new PDO("sqlite:".DB_PATH); $s=$p->prepare("SELECT deleted_at FROM books WHERE id=?"); $s->execute(array((int)$argv[2])); $v=$s->fetchColumn(); echo $v === null ? "empty" : "deleted";' "$ROOT" "$BOOK_ID")
check "un GET de suppression ne supprime pas le livre" test "$deleted" = "empty"

curl -sS -b "$ADMIN" "$BASE_URL/admin/dashboard" > "$BODY"
dashboard_pending=$(php -r '$s=file_get_contents($argv[1]); preg_match("/<th>Demandes en attente<\\/th>\\s*<td>(.*?)<\\/td>/s",$s,$m); echo isset($m[1]) ? strip_tags($m[1]) : "";' "$BODY")
curl -sS -b "$ADMIN" "$BASE_URL/admin/loans?statut=en_attente" > "$BODY"
list_pending=$(php -r '$s=file_get_contents($argv[1]); preg_match("/<tbody>(.*?)<\\/tbody>/s",$s,$m); echo isset($m[1]) ? substr_count($m[1],"<tr>") : 0;' "$BODY")
check "le total des demandes du tableau de bord correspond à la liste" test "$dashboard_pending" = "$list_pending"

check "les liens du menu visiteur sont accessibles" check_menu "$VISITOR" /
check "les liens du menu membre sont accessibles" check_menu "$MEMBER_A" /
check "les liens du menu administrateur sont accessibles" check_menu "$ADMIN" /

unknown_password=$(php -r 'echo bin2hex(random_bytes(12));')
curl -sS -c "$VISITOR" "$BASE_URL/login" > "$BODY"
TOKEN=$(get_token "$BODY")
curl -sS -b "$VISITOR" -c "$VISITOR" -o /dev/null -X POST "$BASE_URL/login" \
  --data-urlencode "csrf_token=$TOKEN" --data-urlencode "email=$ADMIN_EMAIL" \
  --data-urlencode "password=$unknown_password" --data-urlencode 'next=/' >/dev/null
curl -sS -b "$VISITOR" -c "$VISITOR" "$BASE_URL/login" > "$WORK/wrong.html"
message_wrong=$(grep -o 'Identifiants incorrects\.' "$WORK/wrong.html" | head -1)
curl -sS -b "$VISITOR" -c "$VISITOR" "$BASE_URL/login" > "$BODY"
TOKEN=$(get_token "$BODY")
unknown_email="absent-$(php -r 'echo bin2hex(random_bytes(5));')@example.test"
curl -sS -b "$VISITOR" -c "$VISITOR" -o /dev/null -X POST "$BASE_URL/login" \
  --data-urlencode "csrf_token=$TOKEN" --data-urlencode "email=$unknown_email" \
  --data-urlencode "password=$unknown_password" --data-urlencode 'next=/' >/dev/null
curl -sS -b "$VISITOR" -c "$VISITOR" "$BASE_URL/login" > "$WORK/unknown.html"
message_unknown=$(grep -o 'Identifiants incorrects\.' "$WORK/unknown.html" | head -1)
check "un mot de passe faux et un e-mail inconnu ont le même message" test "$message_wrong" = "$message_unknown"

for attempt in 1 2 3; do
  curl -sS -b "$VISITOR" -c "$VISITOR" "$BASE_URL/login" > "$BODY"
  TOKEN=$(get_token "$BODY")
  curl -sS -b "$VISITOR" -c "$VISITOR" -o /dev/null -X POST "$BASE_URL/login" \
    --data-urlencode "csrf_token=$TOKEN" --data-urlencode "email=$ADMIN_EMAIL" \
    --data-urlencode "password=$unknown_password" --data-urlencode 'next=/' >/dev/null
done
curl -sS -b "$VISITOR" -c "$VISITOR" "$BASE_URL/login" > "$BODY"
TOKEN=$(get_token "$BODY")
curl -sS -b "$VISITOR" -c "$VISITOR" -o /dev/null -X POST "$BASE_URL/login" \
  --data-urlencode "csrf_token=$TOKEN" --data-urlencode "email=$ADMIN_EMAIL" \
  --data-urlencode "password=$ADMIN_PASSWORD" --data-urlencode 'next=/' >/dev/null
curl -sS -b "$VISITOR" -c "$VISITOR" "$BASE_URL/login" > "$BODY"
check "après cinq échecs, le bon mot de passe est limité" grep -q 'Trop de tentatives' "$BODY"

password_literals=$(grep -RniE '(password|secret|token)[[:space:]]*[:=][[:space:]]*["\x27][^"$\x27]{4,}' \
  "$ROOT/app" "$ROOT/public" "$ROOT/database" 2>/dev/null || true)
check "aucun secret ou mot de passe littéral n’est présent" test -z "$password_literals"

php -r '
require $argv[1] . "/app/config.php"; $p=new PDO("sqlite:".DB_PATH);
$emails=array($argv[2],$argv[3],$argv[4],$argv[5]);
$q=implode(",",array_fill(0,count($emails),"?"));
$s=$p->prepare("SELECT id FROM users WHERE email IN ($q)"); $s->execute($emails); $ids=$s->fetchAll(PDO::FETCH_COLUMN);
if ($ids) { $in=implode(",",array_fill(0,count($ids),"?")); foreach (array("loans"=>"user_id","audit_log"=>"user_id","password_resets"=>"user_id") as $table=>$field) { $d=$p->prepare("DELETE FROM $table WHERE $field IN ($in)"); $d->execute($ids); } $d=$p->prepare("DELETE FROM users WHERE id IN ($in)"); $d->execute($ids); }
' "$ROOT" "$EMAIL_A" "$EMAIL_B" "$ADMIN_EMAIL" "$REGISTER_EMAIL"
php -r 'require $argv[1] . "/app/config.php"; $p=new PDO("sqlite:".DB_PATH); $s=$p->prepare("DELETE FROM login_attempts WHERE email=? OR email=?"); $s->execute(array($argv[2],$argv[3]));' "$ROOT" "$ADMIN_EMAIL" "$unknown_email"

printf '\n%d vérifications réussies ; %d en échec.\n' "$PASS" "$FAIL"
test "$FAIL" -eq 0
