<?php
add_filter('pre_wp_mail','__return_true');
add_filter('pre_http_request',function($v){return false===$v ? new WP_Error('offline','Audit network disabled') : $v;},PHP_INT_MAX);
