<?php
header('Server: php-mock');
echo 'api uri='.$_SERVER['REQUEST_URI'].' tenant=['.($_SERVER['HTTP_X_TENANT_HOST'] ?? '').'] ssr=['.($_SERVER['HTTP_X_SSR_TOKEN'] ?? '').'] remote=['.$_SERVER['REMOTE_ADDR'].']';
