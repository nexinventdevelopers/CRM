#!/usr/bin/env bash
# ==========================================================================
#  Nexinvent CRM — schedule the automation with cron (macOS / Linux).
#
#    scripts/schedule-unix.sh             print the crontab lines (with your real paths)
#    scripts/schedule-unix.sh --install   add them to your crontab (safe to re-run)
#    scripts/schedule-unix.sh --remove    remove them again
#    scripts/schedule-unix.sh --demo ...  also include the nightly demo reset
# ==========================================================================
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
PHP_BIN="$(command -v php || true)"
MARKER="# nexinvent-crm"

if [[ -z "$PHP_BIN" ]]; then
  echo "php not found on PATH. Install PHP 8.1+ or edit PHP_BIN in this script." >&2
  exit 1
fi

DEMO=0; ACTION="print"
for arg in "$@"; do
  case "$arg" in
    --install) ACTION="install" ;;
    --remove)  ACTION="remove" ;;
    --demo)    DEMO=1 ;;
  esac
done

LINES="0 * * * * \"$PHP_BIN\" \"$ROOT/cron/send_reminders.php\" --quiet >> \"$ROOT/storage/logs/cron.log\" 2>&1 $MARKER"
if [[ $DEMO -eq 1 ]]; then
  LINES+=$'\n'"0 3 * * * \"$PHP_BIN\" \"$ROOT/cron/reset_demo.php\" >> \"$ROOT/storage/logs/cron.log\" 2>&1 $MARKER"
fi

current="$(crontab -l 2>/dev/null | grep -v "$MARKER" || true)"

case "$ACTION" in
  print)
    echo "Add these lines with 'crontab -e' (or re-run with --install):"
    echo
    echo "$LINES"
    ;;
  install)
    printf '%s\n%s\n' "$current" "$LINES" | sed '/^$/d' | crontab -
    echo "Installed. Current crontab:"; crontab -l
    echo; echo "Note (macOS): cron may need Full Disk Access — System Settings → Privacy & Security."
    ;;
  remove)
    printf '%s\n' "$current" | sed '/^$/d' | crontab -
    echo "Removed Nexinvent CRM entries."
    ;;
esac
