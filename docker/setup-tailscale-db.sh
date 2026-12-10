#!/usr/bin/env bash
#
# Buka akses MySQL (inventory-db) HANYA lewat Tailscale untuk server production.
# Web (inventory-web) tetap publik di IP VPS untuk client dan tidak disentuh script ini.
# Jalankan di VPS, dari root folder project:  sudo bash docker/setup-tailscale-db.sh
#
# Yang dilakukan (idempotent, aman dijalankan ulang):
#   1. Cek IP Tailscale, port 3306, dan port db di compose hanya bind ke IP Tailscale.
#   2. Backup docker-compose.yml.
#   3. systemd override: docker.service start setelah tailscaled + tunggu IP 100.x muncul.
#   4. Generate PROD_DB_USERNAME / PROD_DB_PASSWORD di .env (jika belum ada).
#   5. Recreate HANYA inventory-db dengan konfirmasi (volume tidak disentuh).
#   6. Buat user MySQL '<user>'@'100.%' dengan akses ke database aplikasi saja.
#   7. Verifikasi: ss, koneksi DB via IP Tailscale, aplikasi tetap jalan.

set -euo pipefail

TS_IP="100.93.214.19"
DB_PORT_HOST="3306"
DB_CONTAINER="inventory-db"
APP_CONTAINER="inventory-app"
ENV_FILE=".env"
COMPOSE_FILE="docker-compose.yml"
OVERRIDE_DIR="/etc/systemd/system/docker.service.d"
OVERRIDE_FILE="${OVERRIDE_DIR}/10-after-tailscale.conf"

info() { printf '\n\033[1;34m==> %s\033[0m\n' "$*"; }
ok() { printf '\033[1;32m    OK\033[0m %s\n' "$*"; }
fail() { printf '\033[1;31m    GAGAL\033[0m %s\n' "$*" >&2; exit 1; }

env_get() {
    local value
    value="$(grep -E "^$1=" "$ENV_FILE" | tail -n 1 | cut -d= -f2- || true)"
    value="${value%\"}"; value="${value#\"}"
    value="${value%\'}"; value="${value#\'}"
    printf '%s' "$value"
}

env_set() {
    local key="$1" value="$2" tmp
    if grep -qE "^${key}=" "$ENV_FILE"; then
        tmp="$(mktemp)"
        awk -v k="$key" -v v="$value" 'BEGIN { FS = OFS = "=" } $1 == k { print k "=" v; next } { print }' "$ENV_FILE" > "$tmp"
        cat "$tmp" > "$ENV_FILE"
        rm -f "$tmp"
    else
        printf '\n%s=%s\n' "$key" "$value" >> "$ENV_FILE"
    fi
}

confirm() {
    local answer
    read -r -p "    $1 [y/N] " answer
    [[ "$answer" =~ ^[Yy]$ ]]
}

# Pastikan setiap port yang dipublish service compose punya host_ip yang diizinkan.
# $1 = nama service, $2 = regex host_ip yang diizinkan
assert_compose_binds() {
    local config published bound
    config="$(docker compose config "$1" 2>/dev/null)" || fail "docker compose config $1 gagal dibaca."
    published="$(grep -c 'published:' <<<"$config" || true)"
    bound="$(grep -cE "host_ip: ($2)$" <<<"$config" || true)"
    if [[ "$published" -lt 1 || "$published" -ne "$bound" ]]; then
        fail "Service $1 di ${COMPOSE_FILE} masih publish port tanpa IP / ke IP lain. Update file compose dulu."
    fi
    ok "Compose: semua port service $1 dibatasi ke $(grep -oE 'host_ip: .*' <<<"$config" | cut -d' ' -f2 | sort -u | paste -sd, -)"
}

# Pastikan port host hanya listen di alamat yang diizinkan.
# $1 = port, $2 = regex alamat yang diizinkan (tanpa port)
assert_listeners() {
    local port="$1" allowed="$2" listeners nat_rules
    echo "    ss -tlnp (port ${port}):"
    listeners="$(ss -Htlnp "sport = :${port}")"
    if [[ -n "$listeners" ]]; then
        sed 's/^/      /' <<<"$listeners"
        if awk '{ print $4 }' <<<"$listeners" | grep -vqE "^(${allowed}):${port}$"; then
            fail "Ada listener port ${port} di alamat selain yang diizinkan!"
        fi
        ok "Port ${port} hanya listen di: $(awk '{ print $4 }' <<<"$listeners" | sort -u | paste -sd, -)"
    else
        echo "      (kosong: userland-proxy Docker nonaktif, cek aturan NAT)"
        nat_rules="$(iptables -t nat -S DOCKER | grep -- "--dport ${port} " || true)"
        [[ -n "$nat_rules" ]] || fail "Port ${port} tidak dipublish sama sekali."
        sed 's/^/      /' <<<"$nat_rules"
        if grep -vqE -- "-d (${allowed})/32" <<<"$nat_rules"; then
            fail "Ada aturan NAT port ${port} yang tidak terbatas ke alamat yang diizinkan!"
        fi
        ok "NAT port ${port} hanya untuk alamat yang diizinkan"
    fi
}

[[ $EUID -eq 0 ]] || fail "Jalankan dengan sudo: sudo bash docker/setup-tailscale-db.sh"
[[ -f "$COMPOSE_FILE" && -f "$ENV_FILE" ]] || fail "Jalankan dari root folder project (butuh $COMPOSE_FILE dan $ENV_FILE)."

TS_IP_RE="${TS_IP//./\\.}"
APP_PORT="$(env_get APP_PORT)"; APP_PORT="${APP_PORT:-8050}"

# --------------------------------------------------------------------------- 1
info "1. Pemeriksaan awal"

ip -4 addr show dev tailscale0 2>/dev/null | grep -q "inet ${TS_IP}/" \
    || fail "IP ${TS_IP} tidak ada di interface tailscale0. Cek: tailscale status / tailscale ip -4"
ok "tailscale0 punya IP ${TS_IP}"

assert_compose_binds db "${TS_IP_RE}"

other_listeners="$(ss -Htlnp "sport = :${DB_PORT_HOST}" | grep -v 'docker-proxy' || true)"
[[ -z "$other_listeners" ]] || fail "Port ${DB_PORT_HOST} sudah dipakai proses lain: ${other_listeners}"
ok "Port ${DB_PORT_HOST} tidak dipakai proses lain"

DB_DATABASE="$(env_get DB_DATABASE)"; DB_DATABASE="${DB_DATABASE:-inventory_monitor}"
DB_ROOT_PASSWORD="$(env_get DB_ROOT_PASSWORD)"
[[ -n "$DB_ROOT_PASSWORD" ]] || fail "DB_ROOT_PASSWORD kosong di ${ENV_FILE}."
[[ "$DB_DATABASE" =~ ^[A-Za-z0-9_-]+$ ]] || fail "DB_DATABASE berisi karakter tidak valid: ${DB_DATABASE}"

# --------------------------------------------------------------------------- 2
info "2. Backup ${COMPOSE_FILE}"
backup="${COMPOSE_FILE}.bak-$(date +%Y%m%d-%H%M%S)"
cp -p "$COMPOSE_FILE" "$backup"
ok "Disalin ke ${backup}"

# --------------------------------------------------------------------------- 3
info "3. systemd: docker.service start setelah tailscaled"
mkdir -p "$OVERRIDE_DIR"
cat > "$OVERRIDE_FILE" <<EOF
# Dibuat oleh docker/setup-tailscale-db.sh (inventory-monitor).
# inventory-db bind ke ${TS_IP}; Docker harus start setelah Tailscale punya IP itu.
[Unit]
After=tailscaled.service
Wants=tailscaled.service

[Service]
ExecStartPre=-/bin/sh -c 'i=0; while [ \$\$i -lt 60 ]; do ip -4 addr show dev tailscale0 2>/dev/null | grep -q "inet ${TS_IP}/" && exit 0; i=\$\$((i+1)); sleep 1; done; echo "IP Tailscale ${TS_IP} belum muncul setelah 60 detik" >&2; exit 0'
EOF
systemctl daemon-reload
ok "Ditulis ${OVERRIDE_FILE} dan systemctl daemon-reload dijalankan (docker TIDAK di-restart)"
systemctl show docker.service -p After -p Wants | sed 's/^/    /'

# --------------------------------------------------------------------------- 4
info "4. Kredensial user production di ${ENV_FILE}"
PROD_DB_USERNAME="$(env_get PROD_DB_USERNAME)"
if [[ -z "$PROD_DB_USERNAME" ]]; then
    PROD_DB_USERNAME="inventory_prod"
    env_set PROD_DB_USERNAME "$PROD_DB_USERNAME"
fi
[[ "$PROD_DB_USERNAME" =~ ^[A-Za-z0-9_]{1,32}$ ]] || fail "PROD_DB_USERNAME tidak valid: ${PROD_DB_USERNAME}"

PROD_DB_PASSWORD="$(env_get PROD_DB_PASSWORD)"
if [[ -z "$PROD_DB_PASSWORD" ]]; then
    PROD_DB_PASSWORD="$(LC_ALL=C tr -dc 'A-Za-z0-9' </dev/urandom | head -c 32)"
    env_set PROD_DB_PASSWORD "$PROD_DB_PASSWORD"
    ok "PROD_DB_PASSWORD baru di-generate dan disimpan di ${ENV_FILE}"
else
    ok "Memakai PROD_DB_PASSWORD yang sudah ada di ${ENV_FILE}"
fi
[[ "$PROD_DB_PASSWORD" != *"'"* && "$PROD_DB_PASSWORD" != *'\'* ]] || fail "PROD_DB_PASSWORD tidak boleh mengandung ' atau \\"

# --------------------------------------------------------------------------- 5
info "5. Recreate container ${DB_CONTAINER} (hanya db, volume mysql_data tetap)"
confirm "Lanjut recreate ${DB_CONTAINER}? Aplikasi kehilangan koneksi DB beberapa detik." \
    || fail "Dibatalkan oleh user. Langkah 1-4 sudah diterapkan, aman dijalankan ulang."

docker compose up -d --no-deps db
status="unknown"
for _ in $(seq 1 60); do
    status="$(docker inspect -f '{{.State.Health.Status}}' "$DB_CONTAINER" 2>/dev/null || echo unknown)"
    [[ "$status" == "healthy" ]] && break
    sleep 2
done
[[ "$status" == "healthy" ]] || fail "${DB_CONTAINER} tidak healthy (status: ${status}). Cek: docker logs ${DB_CONTAINER}"
ok "${DB_CONTAINER} healthy"


# --------------------------------------------------------------------------- 6
info "6. User MySQL '${PROD_DB_USERNAME}'@'100.%' untuk database \`${DB_DATABASE}\`"
docker exec -i -e MYSQL_PWD="$DB_ROOT_PASSWORD" "$DB_CONTAINER" mysql -uroot <<SQL
CREATE USER IF NOT EXISTS '${PROD_DB_USERNAME}'@'100.%' IDENTIFIED BY '${PROD_DB_PASSWORD}';
ALTER USER '${PROD_DB_USERNAME}'@'100.%' IDENTIFIED BY '${PROD_DB_PASSWORD}';
GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, INDEX, DROP, REFERENCES,
      CREATE TEMPORARY TABLES, LOCK TABLES
   ON \`${DB_DATABASE}\`.* TO '${PROD_DB_USERNAME}'@'100.%';
FLUSH PRIVILEGES;
SQL
docker exec -e MYSQL_PWD="$DB_ROOT_PASSWORD" "$DB_CONTAINER" \
    mysql -uroot -N -e "SHOW GRANTS FOR '${PROD_DB_USERNAME}'@'100.%';" | sed 's/^/    /'
ok "User siap"

# --------------------------------------------------------------------------- 7
info "7. Verifikasi"

assert_listeners "$DB_PORT_HOST" "${TS_IP_RE}"

echo "    Tes login ${PROD_DB_USERNAME} via ${TS_IP}:${DB_PORT_HOST} dari host VPS:"
db_image="$(docker inspect -f '{{.Config.Image}}' "$DB_CONTAINER")"
docker run --rm --network host -e MYSQL_PWD="$PROD_DB_PASSWORD" "$db_image" \
    mysql -h "$TS_IP" -P "$DB_PORT_HOST" -u "$PROD_DB_USERNAME" "$DB_DATABASE" -t \
    -e "SELECT CURRENT_USER() AS login_sebagai, DATABASE() AS db, COUNT(*) AS jumlah_tabel FROM information_schema.tables WHERE table_schema = DATABASE();" \
    | sed 's/^/      /' || fail "Login via Tailscale gagal."
ok "Koneksi DB via IP Tailscale berhasil"

echo "    Status aplikasi:"
docker compose ps --format '      {{.Name}}\t{{.Status}}'
docker exec "$APP_CONTAINER" php artisan migrate:status --no-ansi >/dev/null \
    || fail "${APP_CONTAINER} tidak bisa query database."
ok "${APP_CONTAINER} masih terkoneksi ke database"

web_url="http://127.0.0.1:${APP_PORT}/"
http_code="$(curl -s -o /dev/null -w '%{http_code}' "$web_url" || echo 000)"
[[ "$http_code" =~ ^(2|3)[0-9][0-9]$ ]] || fail "Web ${web_url} membalas HTTP ${http_code}"
ok "Web ${web_url} membalas HTTP ${http_code} (web publik tidak diubah)"

info "Selesai."
cat <<EOF
    Isi .env server production:
    DB_CONNECTION=mysql
    DB_HOST=${TS_IP}
    DB_PORT=${DB_PORT_HOST}
    DB_DATABASE=${DB_DATABASE}
    DB_USERNAME=${PROD_DB_USERNAME}
    DB_PASSWORD=<lihat PROD_DB_PASSWORD di ${ENV_FILE} VPS ini>
EOF
