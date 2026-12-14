set -eu
source env.sh
: > logs/wp-exits.txt
run_test(){
 local f="$1" rc=0
 shift
 "$@" >"logs/$f.log" 2>&1 || rc=$?
 echo "$f $rc $(grep -c '^PASS' "logs/$f.log" || true) $(grep -c '^FAIL' "logs/$f.log" || true)" | tee -a logs/wp-exits.txt
 grep -E '^FAIL|^Fatal|^Warning' "logs/$f.log"|cut -c1-170|head -6 || true
}
unzip -qo tourbook-1.3.81.zip -d wordpress/wp-content/plugins
diff -qr run/tourbook-wp/tourbook wordpress/wp-content/plugins/tourbook
for t in clean-page cycling multiday photo-ack;do run_test $t php -n run/tourbook-wp/tests/$t-checks.php;done
for t in security privacy webp wp-handoff stabilization;do
 cp fresh.sqlite audit.sqlite
 run_test wp-$t php -n -d memory_limit=512M run/tourbook-wp/tests/$t-checks.php
done
run_test wp-stabilization-reload php -n -d memory_limit=512M run/tourbook-wp/tests/stabilization-checks.php reload
for t in security wp-handoff;do
 cp fresh.sqlite audit.sqlite
 run_test plain-$t php-8.3.0/sapi/cli/php -n -d memory_limit=512M run/tourbook-wp/tests/$t-checks.php
done
for flag in on off; do
 cp fresh.sqlite audit.sqlite
 php -n -d memory_limit=512M run/tourbook-wp/tests/legacy-init-checks.php setup $flag
 run_test legacy-$flag php -n -d memory_limit=512M run/tourbook-wp/tests/legacy-init-checks.php check $flag
done
for t in security wp-handoff;do
 cp fresh.sqlite audit.sqlite
 sed '/^echo \$fails/i\
ok( "intentional negative control", false );
' "run/tourbook-wp/tests/$t-checks.php" >"tmp/negative-$t.php"
 rc=0
 php -n -d memory_limit=512M "tmp/negative-$t.php" >"tmp/control-$t.log" 2>&1 || rc=$?
 grep -q '^FAIL intentional negative control' "tmp/control-$t.log"
 echo "Control $t expected exit 1, actual $rc" |tee -a logs/negative.log
 test "$rc" = 1
done
cp fresh.sqlite audit.sqlite
run_test seo-fixtures php -n -d memory_limit=512M run/tourbook-wp/tests/seo-fixtures.php
