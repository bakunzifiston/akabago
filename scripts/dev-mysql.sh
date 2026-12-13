#!/usr/bin/env bash
#
# Local MySQL 8.4 LTS helper for developers WITHOUT Docker.
#
#   scripts/dev-mysql.sh install   download + initialise MySQL 8.4 under ~/.local/akabago-mysql
#   scripts/dev-mysql.sh start     start the server (127.0.0.1 only)
#   scripts/dev-mysql.sh stop      stop the server
#   scripts/dev-mysql.sh status    show whether it is running
#   scripts/dev-mysql.sh setup     create the akabago / akabago_test databases and the app user
#   scripts/dev-mysql.sh shell     open a mysql shell as root (local socket only)
#
# This is a DEVELOPMENT convenience. Production database hosting is a separate, still-open decision.
# If you prefer Docker, run any MySQL 8.4 image on 127.0.0.1:3307 instead and skip this script.

set -euo pipefail

ROOT_DIR="${AKABAGO_MYSQL_HOME:-$HOME/.local/akabago-mysql}"
VERSION="${AKABAGO_MYSQL_VERSION:-8.4.11}"
PLATFORM="${AKABAGO_MYSQL_PLATFORM:-macos15-x86_64}"
BASE="$ROOT_DIR/mysql-$VERSION-$PLATFORM"
DATA="$ROOT_DIR/data"
SOCK="$DATA/mysql.sock"
PIDFILE="$DATA/mysqld.pid"
LOG="$DATA/mysqld.log"
PORT="${AKABAGO_MYSQL_PORT:-3307}"

cmd="${1:-}"

case "$cmd" in
  install)
    mkdir -p "$ROOT_DIR/download"
    if [ ! -d "$BASE" ]; then
      url="https://cdn.mysql.com/Downloads/MySQL-8.4/mysql-$VERSION-$PLATFORM.tar.gz"
      echo "Downloading $url"
      curl -fL -o "$ROOT_DIR/download/mysql.tar.gz" "$url"
      tar -xzf "$ROOT_DIR/download/mysql.tar.gz" -C "$ROOT_DIR"
    fi
    if [ ! -d "$DATA/mysql" ]; then
      mkdir -p "$DATA"
      "$BASE/bin/mysqld" --no-defaults --initialize-insecure --basedir="$BASE" --datadir="$DATA"
    fi
    echo "Installed. Next: scripts/dev-mysql.sh start && scripts/dev-mysql.sh setup"
    ;;
  start)
    if [ -f "$PIDFILE" ] && kill -0 "$(cat "$PIDFILE")" 2>/dev/null; then
      echo "Already running (pid $(cat "$PIDFILE"))."
      exit 0
    fi
    nohup "$BASE/bin/mysqld" --no-defaults \
      --basedir="$BASE" --datadir="$DATA" \
      --bind-address=127.0.0.1 --port="$PORT" \
      --socket="$SOCK" --mysqlx=OFF \
      --pid-file="$PIDFILE" --log-error="$LOG" \
      --character-set-server=utf8mb4 --collation-server=utf8mb4_0900_ai_ci \
      >/dev/null 2>&1 &
    for _ in $(seq 1 30); do
      if "$BASE/bin/mysqladmin" --no-defaults --socket="$SOCK" -uroot ping >/dev/null 2>&1; then
        echo "MySQL $VERSION is up on 127.0.0.1:$PORT"
        exit 0
      fi
      sleep 1
    done
    echo "MySQL did not start. See $LOG" >&2
    exit 1
    ;;
  stop)
    "$BASE/bin/mysqladmin" --no-defaults --socket="$SOCK" -uroot shutdown && echo "Stopped."
    ;;
  status)
    if [ -f "$PIDFILE" ] && kill -0 "$(cat "$PIDFILE")" 2>/dev/null; then
      echo "Running (pid $(cat "$PIDFILE")) on 127.0.0.1:$PORT"
    else
      echo "Not running"
      exit 1
    fi
    ;;
  setup)
    # Reads DB_USERNAME / DB_PASSWORD from .env so the password never appears in the repo.
    env_file="$(cd "$(dirname "$0")/.." && pwd)/.env"
    if [ ! -f "$env_file" ]; then
      cp "$(dirname "$env_file")/.env.example" "$env_file"
      echo "Created .env from .env.example"
    fi
    user="$(grep -E '^DB_USERNAME=' "$env_file" | head -1 | cut -d= -f2-)"
    pass="$(grep -E '^DB_PASSWORD=' "$env_file" | head -1 | cut -d= -f2-)"
    if [ -z "$user" ]; then
      echo "Set DB_USERNAME in .env first." >&2
      exit 1
    fi
    if [ -z "$pass" ]; then
      # Local development convenience: generate a strong random password and save it to .env.
      pass="$(openssl rand -base64 24 | tr -d '/+=' | cut -c1-28)"
      sed -i.bak "s/^DB_PASSWORD=.*/DB_PASSWORD=$pass/" "$env_file" && rm -f "$env_file.bak"
      echo "DB_PASSWORD was empty: generated a random one and saved it to .env"
    fi
    # Escape backslashes and single quotes so any password is safe inside the SQL string.
    pass_sql="$(printf '%s' "$pass" | sed -e 's/\\/\\\\/g' -e "s/'/''/g")"
    "$BASE/bin/mysql" --no-defaults --socket="$SOCK" -uroot <<SQL
CREATE DATABASE IF NOT EXISTS akabago CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;
CREATE DATABASE IF NOT EXISTS akabago_test CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;
CREATE USER IF NOT EXISTS '$user'@'localhost' IDENTIFIED BY '$pass_sql';
CREATE USER IF NOT EXISTS '$user'@'127.0.0.1' IDENTIFIED BY '$pass_sql';
-- Always sync the password with .env, so re-running setup repairs a changed or lost password.
ALTER USER '$user'@'localhost' IDENTIFIED BY '$pass_sql';
ALTER USER '$user'@'127.0.0.1' IDENTIFIED BY '$pass_sql';
GRANT ALL PRIVILEGES ON akabago.* TO '$user'@'localhost';
GRANT ALL PRIVILEGES ON akabago_test.* TO '$user'@'localhost';
GRANT ALL PRIVILEGES ON akabago.* TO '$user'@'127.0.0.1';
GRANT ALL PRIVILEGES ON akabago_test.* TO '$user'@'127.0.0.1';
FLUSH PRIVILEGES;
SQL
    echo "Databases akabago and akabago_test ready for user '$user'."
    ;;
  shell)
    exec "$BASE/bin/mysql" --no-defaults --socket="$SOCK" -uroot
    ;;
  *)
    sed -n '3,14p' "$0"
    exit 1
    ;;
esac
