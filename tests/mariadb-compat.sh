#!/usr/bin/env bash
# MariaDB compatibility test for nvhc-core (R-15 safeguard 1). No sudo, user-space only.
# Uses tools/mariadb/ (git-ignored): mariadb.tar.gz (verified against sha256.expected) + libaio .deb.
# Creates a throwaway WordPress (core + nvhc-core only) on 127.0.0.1:3307, runs
# tests/relationships.php, imports the seed CSVs and compares finder results with SQLite.
# Usage: tests/mariadb-compat.sh [stop]
set -euo pipefail
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
M="$ROOT/tools/mariadb"
PORT=3307
SOCK="$M/mysqld.sock"
WPD="$M/wp"
WP="$ROOT/tools/wp --path=$WPD"

if [[ "${1:-}" == "stop" ]]; then
	[[ -f "$M/mysqld.pid" ]] && kill "$(cat "$M/mysqld.pid")" && echo "MariaDB stopped" || echo "not running"
	exit 0
fi

cd "$M"
echo "== verify download"
expected=$(awk '{print $1}' sha256.expected)
actual=$(sha256sum mariadb.tar.gz | awk '{print $1}')
[[ "$expected" == "$actual" ]] || { echo "SHA-256 mismatch: $actual"; exit 1; }
echo "sha256 OK"

if [[ ! -d dist ]]; then
	echo "== extract"
	mkdir -p dist && tar -xzf mariadb.tar.gz -C dist --strip-components=1
	mkdir -p libs && dpkg-deb -x libaio.deb libs-deb
	find libs-deb -name 'libaio.so.1t64*' -exec cp -a {} libs/ \;
	( cd libs && for f in libaio.so.1t64*; do ln -sf "$f" libaio.so.1; done )
fi
export LD_LIBRARY_PATH="$M/libs:${LD_LIBRARY_PATH:-}"
echo "== missing libs for mariadbd: $(ldd dist/bin/mariadbd | grep -c 'not found' || true)"
ldd dist/bin/mariadbd | grep 'not found' || true

if [[ ! -d data/mysql ]]; then
	echo "== initialise datadir"
	dist/scripts/mariadb-install-db --no-defaults --basedir="$M/dist" --datadir="$M/data" --auth-root-authentication-method=socket --skip-test-db > install.log 2>&1 || { tail -20 install.log; exit 1; }
fi

if ! { [[ -f mysqld.pid ]] && kill -0 "$(cat mysqld.pid)" 2>/dev/null; }; then
	echo "== start mariadbd on 127.0.0.1:$PORT"
	setsid nohup dist/bin/mariadbd --no-defaults --basedir="$M/dist" --datadir="$M/data" --socket="$SOCK" --port=$PORT --bind-address=127.0.0.1 --skip-name-resolve --pid-file="$M/mysqld.pid" --log-error="$M/mariadbd.err" > /dev/null 2>&1 < /dev/null &
	for i in $(seq 30); do [[ -S "$SOCK" ]] && break; sleep 1; done
	[[ -S "$SOCK" ]] || { tail -20 mariadbd.err; exit 1; }
fi
CLI="dist/bin/mariadb --no-defaults --socket=$SOCK -u$(whoami)"  # socket auth: install creates an account for the OS user
echo "server: $($CLI -N -e 'SELECT VERSION()')"
PASS=$(php -r 'echo bin2hex(random_bytes(12));')
$CLI -e "DROP DATABASE IF EXISTS nvhc_test; CREATE DATABASE nvhc_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci; CREATE USER IF NOT EXISTS 'nvhc_test'@'127.0.0.1' IDENTIFIED BY '$PASS'; ALTER USER 'nvhc_test'@'127.0.0.1' IDENTIFIED BY '$PASS'; GRANT ALL ON nvhc_test.* TO 'nvhc_test'@'127.0.0.1';"

echo "== throwaway WordPress (core + nvhc-core only)"
rm -rf "$WPD" && mkdir -p "$WPD"
( cd "$ROOT/wordpress" && tar --exclude='./wp-content/plugins/*' --exclude='./wp-content/themes/*' --exclude='./wp-content/uploads' --exclude='./wp-content/db.php' --exclude='./wp-content/database' --exclude='./wp-config.php' -cf - . ) | ( cd "$WPD" && tar -xf - )
mkdir -p "$WPD/wp-content/plugins" "$WPD/wp-content/themes"
cp -a "$ROOT/wordpress/wp-content/plugins/nvhc-core" "$WPD/wp-content/plugins/"
cp -a "$ROOT/wordpress/wp-content/themes/twentytwentyfive" "$WPD/wp-content/themes/"
$WP config create --dbname=nvhc_test --dbuser=nvhc_test --dbpass="$PASS" --dbhost=127.0.0.1:$PORT --skip-check --quiet
$WP core install --url=http://localhost:8099 --title="NVHC MariaDB test" --admin_user=admin --admin_password="$(php -r 'echo bin2hex(random_bytes(12));')" --admin_email=admin@example.test --skip-email --quiet
$WP plugin activate nvhc-core --quiet
echo "db driver: $($WP eval 'global $wpdb; echo get_class($wpdb), " / ", $wpdb->db_server_info();')"

echo "== relationship / sanitising / permission tests on MariaDB"
$WP eval-file "$ROOT/tests/relationships.php"

echo "== seed import + finder comparison"
$WP nvhc import services "$ROOT/data-seed/services.csv" --demo
$WP nvhc import locations "$ROOT/data-seed/locations.csv" --demo
$WP nvhc import providers "$ROOT/data-seed/providers.csv" --demo
$WP eval '
$cases = array(
	array("provider", array()), array("provider", array("language" => array("spanish"))),
	array("provider", array("language" => array("spanish"), "accepting" => "1")), array("provider", array("service" => "dental")),
	array("provider", array("location" => "elko-family-medical-dental-center")), array("provider", array("q" => "quinn")),
	array("location", array()), array("location", array("where" => "north las vegas")), array("location", array("where" => "N. Las Vegas")),
	array("location", array("where" => "89801")), array("location", array("where" => "ELKO")), array("location", array("type" => array("wic-office"))),
	array("location", array("service" => "pharmacy")),
);
foreach ($cases as $c) { $r = nvhc_core_finder($c[0], $c[1]); echo $c[0], " ", json_encode($c[1]), " => ", $r["total"], "\n"; }'
echo "== MariaDB test finished"
