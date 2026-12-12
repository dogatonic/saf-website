<?php
// Offline subprocess fixtures only: no real env.php, credentials, database or HTTP requests.
$source = dirname(__DIR__, 3) . '/caretakers';
$fixture = sys_get_temp_dir() . '/saf-caretakers-closed-' . bin2hex(random_bytes(8));
mkdir($fixture . '/public_html/z_dev/caretakers/includes', 0700, true);
mkdir($fixture . '/public_html/z_dev/includes', 0700, true);
mkdir($fixture . '/private/storage/sessions', 0700, true);
mkdir($fixture . '/public_html/exposed-storage/sessions', 0700, true);
$fixture = realpath($fixture);
$site = $fixture . '/public_html/z_dev';
$module = $site . '/caretakers';
$marker = $fixture . '/DATABASE-TOUCHED';
$publicMarker = $fixture . '/PUBLIC-CONFIG-EXECUTED';
foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($source, FilesystemIterator::SKIP_DOTS)) as $file) {
    if ($file->getExtension() !== 'php') { continue; }
    $destination = $module . substr($file->getPathname(), strlen($source));
    if (!is_dir(dirname($destination))) { mkdir(dirname($destination), 0700, true); }
    copy($file->getPathname(), $destination);
}
file_put_contents($site . '/includes/dbconn.php', '<?php file_put_contents(' . var_export($marker, true) . ', "blocked"); throw new RuntimeException("Database must never be reached");');
$configPath = $fixture . '/private/config.php';
$base = array('enabled' => true, 'environment' => 'development', 'module_path' => $module,
    'public_roots' => array($fixture . '/public_html'), 'storage_path' => $fixture . '/private/storage',
    'rate_limit_secret' => str_repeat('s', 64));
$cases = array('missing-env', 'missing-constant', 'process-variable-ignored', 'missing-config', 'disabled',
    'unknown-environment', 'wrong-module', 'production-config-in-dev', 'public-config', 'parent-public-storage',
    'production-host', 'parent-url', 'parent-url-spoofed-host', 'nested-url-on-dev', 'http');
$endpoints = array('index.php', 'submit.php', 'waiver.php', 'confirmation.php', 'admin/index.php', 'admin/detail.php', 'admin/update.php');
$checks = 0;
try {
    foreach ($cases as $case) {
        $config = $base;
        $selectedConfig = $configPath;
        $expected = 503;
        if ($case === 'disabled') { $config['enabled'] = false; }
        if ($case === 'unknown-environment') { $config['environment'] = 'unknown'; }
        if ($case === 'wrong-module') { $config['module_path'] = $fixture . '/public_html/caretakers'; }
        if ($case === 'production-config-in-dev') { $config['environment'] = 'production'; }
        if ($case === 'parent-public-storage') { $config['storage_path'] = $fixture . '/public_html/exposed-storage'; }
        file_put_contents($configPath, '<?php return ' . var_export($config, true) . ';');
        if ($case === 'missing-config') { $selectedConfig = $fixture . '/private/missing.php'; }
        if ($case === 'public-config') {
            $selectedConfig = $fixture . '/public_html/exposed.php';
            file_put_contents($selectedConfig, '<?php file_put_contents(' . var_export($publicMarker, true) . ', "executed"); return ' . var_export($config, true) . ';');
        }
        $env = '<?php define("SAF_CARETAKERS_CONFIG_FILE", ' . var_export($selectedConfig, true) . ');';
        if (in_array($case, array('missing-constant', 'process-variable-ignored'), true)) { $env = '<?php // No Caretakers constant.'; }
        file_put_contents($site . '/env.php', $env);
        if ($case === 'missing-env') { unlink($site . '/env.php'); }
        foreach ($endpoints as $endpoint) {
            $script = '/caretakers/' . $endpoint;
            $server = array('DOCUMENT_ROOT' => $site, 'HTTP_HOST' => 'dev.safaustin.org', 'HTTPS' => 'on',
                'REQUEST_METHOD' => 'GET', 'SCRIPT_NAME' => $script, 'REQUEST_URI' => $script);
            if ($case === 'production-host') { $server['HTTP_HOST'] = 'safaustin.org'; $expected = 421; }
            if ($case === 'parent-url' || $case === 'parent-url-spoofed-host') {
                $server['HTTP_HOST'] = $case === 'parent-url' ? 'safaustin.org' : 'dev.safaustin.org';
                $server['DOCUMENT_ROOT'] = $fixture . '/public_html';
                $server['SCRIPT_NAME'] = '/z_dev' . $script; $server['REQUEST_URI'] = '/z_dev' . $script; $expected = 421;
            }
            if ($case === 'nested-url-on-dev') { $server['REQUEST_URI'] = '/z_dev' . $script; $expected = 421; }
            if ($case === 'http') { $server['HTTPS'] = 'off'; $expected = 403; }
            $code = 'putenv(' . var_export('SAF_CARETAKERS_CONFIG=' . $configPath, true) . '); $_SERVER = ' . var_export($server, true)
                . '; register_shutdown_function(function () { echo "\nSTATUS=" . http_response_code(); }); require '
                . var_export($module . '/' . $endpoint, true) . ';';
            $pipes = array();
            $process = proc_open(array(PHP_BINARY, '-r', $code), array(1 => array('pipe', 'w'), 2 => array('pipe', 'w')), $pipes);
            if (!is_resource($process)) { throw new RuntimeException('Cannot start PHP subprocess'); }
            $output = stream_get_contents($pipes[1]); fclose($pipes[1]);
            $errors = stream_get_contents($pipes[2]); fclose($pipes[2]);
            $exit = proc_close($process);
            $expectedLog = $expected === 503 && preg_match('/\ASAF Caretakers startup: [^\r\n]+\r?\n\z/', $errors) === 1;
            if ($exit !== 0 || ($errors !== '' && !$expectedLog) || strpos($output, 'STATUS=' . $expected) === false || file_exists($marker) || file_exists($publicMarker)) {
                throw new RuntimeException('Fail-closed check failed: ' . $case . ' / ' . $endpoint);
            }
            $checks++;
        }
    }
    // Exercise actual bootstrap/session behavior without calling ct_db or any endpoint query.
    // MySQLi is checked lazily at the DB boundary, so these probes need no database driver.
    if (extension_loaded('mbstring')) {
        mkdir($fixture . '/public_html/caretakers/includes', 0700, true);
        foreach (glob($source . '/includes/*.php') as $file) {
            copy($file, $fixture . '/public_html/caretakers/includes/' . basename($file));
        }
        $policies = array(
            array('development', false, false, 'coordinator', 200, false),
            array('development', true, false, 'coordinator', 200, true),
            array('development', false, false, '', 403, null),
            array('development', true, false, '', 403, null),
            array('production', false, false, 'coordinator', 403, null),
            array('production', true, false, '', 200, true),
            array('production', true, true, '', 403, null),
            array('production', true, true, 'coordinator', 200, true),
        );
        foreach ($policies as $policy) {
            list($environment, $https, $admin, $username, $expected, $secure) = $policy;
            $policySite = $environment === 'development' ? $site : $fixture . '/public_html';
            $config = $base;
            $config['environment'] = $environment;
            $config['module_path'] = $policySite . '/caretakers';
            file_put_contents($configPath, '<?php return ' . var_export($config, true) . ';');
            file_put_contents($policySite . '/env.php', '<?php define("SAF_CARETAKERS_CONFIG_FILE", ' . var_export($configPath, true) . ');');
            $script = $admin ? '/caretakers/admin/index.php' : '/caretakers/index.php';
            $server = array('DOCUMENT_ROOT' => $policySite, 'HTTP_HOST' => $environment === 'development' ? 'dev.safaustin.org' : 'safaustin.org',
                'HTTPS' => $https ? 'on' : 'off', 'REMOTE_USER' => $username, 'REQUEST_METHOD' => 'GET', 'SCRIPT_NAME' => $script, 'REQUEST_URI' => $script);
            $code = 'define("CT_APP", true); ' . ($admin ? 'define("CT_ADMIN", true); ' : '')
                . '$_SERVER = ' . var_export($server, true) . '; register_shutdown_function(function () { echo "\nSTATUS=" . http_response_code(); }); require '
                . var_export($policySite . '/caretakers/includes/bootstrap.php', true)
                . '; http_response_code(200); echo json_encode(session_get_cookie_params()); session_write_close();';
            $pipes = array();
            $process = proc_open(array(PHP_BINARY, '-r', $code), array(1 => array('pipe', 'w'), 2 => array('pipe', 'w')), $pipes);
            if (!is_resource($process)) { throw new RuntimeException('Cannot start policy subprocess'); }
            $output = stream_get_contents($pipes[1]); fclose($pipes[1]);
            $errors = stream_get_contents($pipes[2]); fclose($pipes[2]);
            $exit = proc_close($process);
            if ($exit !== 0 || $errors !== '' || strpos($output, 'STATUS=' . $expected) === false || file_exists($marker)) {
                throw new RuntimeException('Transport/authentication policy check failed');
            }
            if ($expected === 200) {
                $cookie = json_decode(explode("\nSTATUS=", $output)[0], true);
                if ($cookie['secure'] !== $secure || !$cookie['httponly'] || $cookie['samesite'] !== 'Lax') {
                    throw new RuntimeException('Session cookie policy check failed');
                }
            }
            $checks++;
        }
    }
    echo "PASS: $checks fail-closed fixture checks; no actual environment files, database or HTTP requests.\n";
} finally {
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($fixture, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
    foreach ($iterator as $item) {
        if ($item->isLink() || $item->isFile()) { unlink($item->getPathname()); } else { rmdir($item->getPathname()); }
    }
    rmdir($fixture);
}
