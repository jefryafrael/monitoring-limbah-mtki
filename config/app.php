<?php
define('BASE_URL', 'http://localhost/project_native/monitoring-limbah-final');
define('APP_NAME', 'Monitoring Limbah');

if (!function_exists('asset')) {
    function asset($path) {
        return BASE_URL . '/assets/' . $path;
    }
}
