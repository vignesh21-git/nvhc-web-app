#!/usr/bin/env bash
# NVHC dev server: PHP built-in server via WP-CLI, bound to 0.0.0.0:8080.
# Usage: scripts/serve.sh start|stop|restart|status|log
set -euo pipefail
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
PORT="${PORT:-8080}"
HOST="${HOST:-0.0.0.0}"
PIDFILE="$ROOT/logs/server.pid"
LOG="$ROOT/logs/server.log"
mkdir -p "$ROOT/logs"

running() { [[ -f "$PIDFILE" ]] && kill -0 "$(cat "$PIDFILE")" 2>/dev/null; }

start() {
  if running; then echo "Already running (pid $(cat "$PIDFILE")) on $HOST:$PORT"; return; fi
  # Multiple workers: Elementor's editor issues concurrent requests.
  PHP_CLI_SERVER_WORKERS="${WORKERS:-4}" setsid nohup \
    "$ROOT/tools/wp" --path="$ROOT/wordpress" server \
      --host="$HOST" --port="$PORT" --config="$ROOT/php-dev.ini" \
    >>"$LOG" 2>&1 < /dev/null &
  echo $! > "$PIDFILE"
  sleep 1
  running && echo "Started (pid $(cat "$PIDFILE")) on $HOST:$PORT; log: $LOG" || { echo "Failed; see $LOG"; exit 1; }
}

stop() {
  if running; then kill -- "-$(cat "$PIDFILE")" 2>/dev/null || kill "$(cat "$PIDFILE")"; echo "Stopped"; else echo "Not running"; fi
  rm -f "$PIDFILE"
}

case "${1:-status}" in
  start) start ;;
  stop) stop ;;
  restart) stop; start ;;
  status) running && echo "Running (pid $(cat "$PIDFILE")) on $HOST:$PORT" || echo "Not running" ;;
  log) tail -n 50 -f "$LOG" ;;
  *) echo "Usage: $0 start|stop|restart|status|log"; exit 2 ;;
esac
