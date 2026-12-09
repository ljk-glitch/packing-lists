<?php
// Standalone check (no WordPress needed): the website's fingerprint equals git's own blob hash, and the ack endpoint
// answers only for asked ids. Run: php tourbook-wp/tests/photo-ack-checks.php
$routes=array(); $opts=array();
$hooks=array(); function add_action($h,$cb){global $hooks;$hooks[$h][]=$cb;} function register_deactivation_hook(){} function register_rest_route($ns,$r,$a){global $routes;$routes[$r]=$a;}
function get_option($k,$d=false){global $opts;return $opts[$k]??$d;} function update_option($k,$v){global $opts;$opts[$k]=$v;return true;}
class WP_REST_Response{public $data;function __construct($d){$this->data=$d;}function header(){}}
define('ABSPATH','/tmp/'); define('TOURBOOK_FILE','x'); define('MINUTE_IN_SECONDS',60);
require __DIR__.'/../tourbook/includes/photo-inbox.php';
foreach(($hooks['rest_api_init']??array()) as $cb) $cb();
$fails=0; function ok($n,$c){global $fails;echo ($c?'PASS ':'FAIL ').$n."\n"; if(!$c)$fails++;}
$bin="RIFF\x01\x02WEBPdata\n";
$tmp=tempnam(sys_get_temp_dir(),'g'); file_put_contents($tmp,$bin); $git=trim(shell_exec('git hash-object '.escapeshellarg($tmp))); unlink($tmp);
ok('fingerprint equals git hash-object', tourbook_git_blob_sha($bin)===$git);
ok('public list endpoint is gone', !isset($routes['/photo-ids']) && isset($routes['/photo-ack']));
$opts['tourbook_inbox_done']=array('aaaaaaaaaaaa'=>5,'bbbbbbbbbbbb'=>6); $opts['tourbook_inbox_sha']=array('aaaaaaaaaaaa'=>$git);
$cb=$routes['/photo-ack']['callback']; $val=$routes['/photo-ack']['args']['ids']['validate_callback'];
$r=$cb(array('ids'=>'aaaaaaaaaaaa,bbbbbbbbbbbb,cccccccccccc'))->data['ack'];
ok('only imported+fingerprinted ids are acknowledged', array_keys((array)$r)===array('aaaaaaaaaaaa') && $r->aaaaaaaaaaaa===$git);
ok('no way to list: ids must be given, 12 hex each, max 40', $val('aaaaaaaaaaaa') && !$val('') && !$val('*') && !$val('a,b') && !$val(implode(',',array_fill(0,41,'aaaaaaaaaaaa'))) && !$val('../../x'));
echo $fails?"\n$fails FAILED\n":"\nall passed\n"; exit($fails?1:0);
