#!/usr/bin/env bash
# Rotate the demo admin password (checklist step before sharing the public URL).
# - Generates a random 24-character password locally (PHP random_bytes); it is NEVER printed, logged or passed on a command line.
# - Sets it through WP-CLI (stdin -> PHP env var), logs out every session of that user, and rewrites
#   .admin-credentials (mode 600, git-ignored). Read the new password from that file yourself.
# - Takes a WAL-safe DB backup first. Dry run by default: pass --apply to make the change.
# Usage: scripts/rotate-admin-password.sh [--apply] [user_login]   (default user: nvhcadmin)
set -euo pipefail
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
APPLY=0; [[ "${1:-}" == "--apply" ]] && { APPLY=1; shift; }
USER_LOGIN="${1:-nvhcadmin}"
WP=("$ROOT/tools/wp" --path="$ROOT/wordpress" --quiet)
CRED="${NVHC_CRED_FILE:-$ROOT/.admin-credentials}"   # override only for testing

"${WP[@]}" user get "$USER_LOGIN" --field=ID >/dev/null || { echo "No such user: $USER_LOGIN" >&2; exit 1; }
if (( ! APPLY )); then
	echo "Dry run: would back up the DB, set a new random password for '$USER_LOGIN', end its sessions and update .admin-credentials."
	echo "Run again with --apply to make the change."
	exit 0
fi

php "$ROOT/scripts/db-backup.php" pre-admin-password-rotation | tail -1
umask 077
NEWPASS="$(php -r 'echo strtr(base64_encode(random_bytes(18)), "+/", "-_");')"   # CSPRNG, 144 bits; no pipe (pipefail-safe)
[[ ${#NEWPASS} -eq 24 ]] || { echo "Password generation failed" >&2; exit 1; }

# Pass the secret via the environment of the WP-CLI process only (not argv, so it is not visible in ps).
NVHC_NEWPASS="$NEWPASS" NVHC_USER="$USER_LOGIN" "${WP[@]}" eval '
	$u = get_user_by( "login", getenv( "NVHC_USER" ) );
	wp_set_password( getenv( "NVHC_NEWPASS" ), $u->ID );
	WP_Session_Tokens::get_instance( $u->ID )->destroy_all();
'
LOGIN_URL="$(sed -n 's/^login: //p' "$CRED" 2>/dev/null || true)"
TMP="$(mktemp "$CRED.XXXXXX")"
printf 'WordPress admin (dev)\nuser: %s\npass: %s\nlogin: %s\n' "$USER_LOGIN" "$NEWPASS" "${LOGIN_URL:-http://localhost:8080/wp-login.php}" > "$TMP"
chmod 600 "$TMP" && mv "$TMP" "$CRED"
unset NEWPASS
echo "Done: password for '$USER_LOGIN' rotated, all its sessions ended, .admin-credentials updated (mode 600). Nothing was printed."
