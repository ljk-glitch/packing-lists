set -eu
source env.sh;source serve.sh
export no_proxy=localhost,127.0.0.1 NO_PROXY=localhost,127.0.0.1
wp(){ php -n -d memory_limit=512M "$@"; }
serve_local
python3 -I run/tourbook-wp/tests/seo-checks.py http://localhost:8080 >logs/seo.log
wp integration.php >logs/integration.log
wp media.php >logs/pre-upload.log
python3 media.py >logs/draft-media.log
stop_local
cp -R baseline/tourbook/ wordpress/wp-content/plugins/tourbook/
diff -qr baseline/tourbook wordpress/wp-content/plugins/tourbook
wp fixtures.php blocks >logs/fixtures.log
unzip -qo tourbook-1.3.81.zip -d wordpress/wp-content/plugins
diff -qr run/tourbook-wp/tourbook wordpress/wp-content/plugins/tourbook
wp fixtures.php legacy >>logs/fixtures.log
grep 'classic narrative present=1 revision present=1 valid block story present=1' logs/fixtures.log
wp upgrade-state.php >logs/upgrade-after.log
# Cron is disabled. Run the plugin's image checks explicitly before viewing the gallery.
wp -r '$_SERVER["HTTP_HOST"]="localhost:8080";require "/tmp/wp/wp-load.php";$id=(int)file_get_contents("tmp/blocks");do_action("tourbook_check_images",$id);foreach(tourbook_photo_ids(get_post_meta($id,"_tb_photos",true)) as $a){if(!tourbook_image_safe($a,$id))exit(1);echo "$a ready after background check\n";}' >>logs/fixtures.log
tail -n +2 logs/upgrade-before.log >tmp/before
tail -n +2 logs/upgrade-after.log >tmp/after
diff tmp/before tmp/after
serve_local
: >logs/ui-exits.txt
js_run(){
 local f="$1" rc=0;shift
 node "$@" >logs/"$f".log 2>&1 || rc=$?
 echo "$f $rc" |tee -a logs/ui-exits.txt
}
js_run front ux.cjs front
js_run gallery -r ./launch.cjs run/tourbook-wp/tests/gallery.test.js
js_run gutenberg ux.cjs gutenberg
wp fixtures.php enable >>logs/fixtures.log
wp fixtures.php builder >>logs/fixtures.log
wp layout-cycle.php >logs/layout.log
for mode in builder old elnew elold;do js_run "$mode" ux.cjs "$mode";done
js_run edit edit.cjs elold
js_run contrast balance.cjs
stop_local
mkdir -p restored
sqlite3 audit.sqlite ".backup 'restored/audit.sqlite'"
cp -R wordpress restored/
wp confirm.php wordpress >logs/before-restore.log
wp confirm.php restored/wordpress >logs/after-restore.log
diff logs/before-restore.log logs/after-restore.log
echo 'Restored installation matches'
