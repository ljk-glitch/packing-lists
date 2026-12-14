#!/bin/bash
# Disposable isolated Mac only. Use a fresh directory containing the replay scripts.
set -eu
source env.sh
python3 -c 'import PIL'
node -e 'require("playwright")'
for program in exiftool sqlite3 curl unzip shasum; do command -v "$program" >/dev/null; done
for name in security-audit-package-1.3.80-0c2e189 wordpress baseline baseline-src pkg run audit.sqlite fresh.sqlite;do
  if [ -e "$name" ] || [ -L "$name" ]; then echo "Expected an empty replay folder, found $name";exit 2;fi
done
for name in wp fx fx-sec fx-sec2 wptools; do
  if [ -e "/tmp/$name" ] || [ -L "/tmp/$name" ];then echo "Refusing existing /tmp/$name";exit 2;fi
done
shasum -a 256 -c environment.sha
echo "557ae14650f1d1984d3213e3fcd8d93a5f11418b3f8026d3a2d5022251163951  php-src.tar.gz" |shasum -a 256 -c -
mkdir -p logs tmp shots bin php8.3.0 fixtures/{wptools,fx,fx-sec,fx-sec2} restored
tar xzf php.tgz -C php8.3.0
ln -s ../php8.3.0/php bin/php
bash plain.sh >logs/plain-runtime.log
unzip -q security-audit-package-1.3.80-0c2e189.zip
mv security-audit-package-1.3.80-0c2e189 pkg
unzip -q pkg/source/tourbook-1.3.80.zip -d baseline
unzip -q pkg/source/packing-lists-src-1.3.80-0c2e189.zip -d baseline-src
unzip -q Tour-Book-1.3.81-source.zip -d run
unzip -q wp.zip
unzip -q sqlite.zip -d wordpress/wp-content/plugins
unzip -q elem.zip -d wordpress/wp-content/plugins
unzip -q tourbook-1.3.81.zip -d wordpress/wp-content/plugins
cp wordpress/wp-content/plugins/sqlite-database-integration/db.copy wordpress/wp-content/db.php
mkdir -p wordpress/wp-content/{mu-plugins,uploads/2026/12}
cp local-config.example.php wordpress/wp-config.php
cp test-only.php wordpress/wp-content/mu-plugins/
ln -s "$PWD/wordpress" /tmp/wp
for name in fx fx-sec fx-sec2 wptools;do ln -s "$PWD/fixtures/$name" "/tmp/$name";done
python3 make-images.py
python3 waveform.py
php -n -d memory_limit=512M install.php >logs/install.log
grep 'tourbook/tourbook.php' logs/install.log
cp audit.sqlite fresh.sqlite
