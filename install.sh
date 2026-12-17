#!/usr/bin/env bash
set -e

REPO_URL="https://github.com/cyber0404/cek-status-voucher.git"
APP_DIR="${APP_DIR:-$HOME/cek-status-voucher}"
PORT="${PORT:-8095}"

echo "== Cek Status Voucher - Quick Install =="

if [ -d "$APP_DIR/.git" ]; then
  echo "Update repo di $APP_DIR"
  git -C "$APP_DIR" pull --ff-only
else
  echo "Clone repo ke $APP_DIR"
  git clone "$REPO_URL" "$APP_DIR"
fi

cd "$APP_DIR"

if [ ! -f config.php ]; then
  cp config.example.php config.php
  echo "config.php dibuat dari config.example.php"
fi

if docker compose version >/dev/null 2>&1; then
  docker compose up -d
elif command -v docker-compose >/dev/null 2>&1; then
  docker-compose up -d
else
  echo "Docker Compose tidak ditemukan. Install Docker dulu, lalu jalankan: docker compose up -d"
  exit 1
fi

echo ""
echo "Selesai. Buka:"
echo "  http://IP-SERVER:$PORT"
echo "  http://IP-SERVER:$PORT/admin.php"
echo "Password admin awal: ganti-password-admin"
echo "SEGERA ganti password admin dan isi IP/port/user/password API MikroTik Anda di admin.php."
