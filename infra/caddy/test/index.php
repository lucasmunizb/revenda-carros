<?php
header('Server: php-mock');
echo 'api uri='.$_SERVER['REQUEST_URI'].' tenant=['.($_SERVER['HTTP_X_TENANT_HOST'] ?? '').']';
