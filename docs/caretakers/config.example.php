<?php
// EXAMPLE ONLY. Copy OUTSIDE EVERY public document root; never edit it with real secrets here.
// In THIS installation's existing env.php, manually add:
// define('SAF_CARETAKERS_CONFIG_FILE', '/absolute/private/caretakers/development.php');
// No process environment variables, separate DB credentials or PHP upgrade are needed.
return array(
    'enabled' => false,
    'environment' => 'development', // ONLY development or production; never request-derived.
    'module_path' => '/home/ACCOUNT/domains/safaustin.org/public_html/z_dev/caretakers',
    // Production module_path instead ends /public_html/caretakers. Use exact realpaths.
    // List ALL account document roots, including production (which contains z_dev).
    'public_roots' => array('/home/ACCOUNT/domains/safaustin.org/public_html'),
    'storage_path' => '/absolute/private/development-caretakers-storage',
    'rate_limit_secret' => '', // Generate privately: php -r 'echo bin2hex(random_bytes(32)), PHP_EOL;'
);
