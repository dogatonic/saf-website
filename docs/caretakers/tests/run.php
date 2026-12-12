<?php
// Offline tests only: no database include, network calls, credentials, or volunteer data.
if (!extension_loaded('mbstring')) {
    fwrite(STDERR, "SKIP: offline helper checks require the mbstring extension.\n");
    exit(2);
}
require dirname(__DIR__, 3) . '/caretakers/includes/functions.php';
define('CT_ADMIN', true);
require dirname(__DIR__, 3) . '/caretakers/includes/admin.php';
$checks = 0;
function check($condition, $label)
{
    global $checks;
    $checks++;
    if (!$condition) {
        fwrite(STDERR, "FAIL: $label\n");
        exit(1);
    }
}
function rejects($callback, $label)
{
    try { $callback(); } catch (InvalidArgumentException | RuntimeException $exception) { check(true, $label); return; }
    check(false, $label);
}
$valid = array('first_name' => 'Élodie', 'last_name' => "O'Example", 'phone' => '+44 (20) 1234 5678',
    'email' => '', 'is_adult' => '1', 'emergency_contact_name' => 'Example Contact', 'emergency_contact_phone' => '512-555-0100 ext. 12',
    'emergency_contact_relationship' => '', 'waiver_accepted' => '1', 'signature' => 'Élodie Example-Signature');
list($data, $errors) = ct_validate_registration($valid);
check(!$errors, 'valid international adult registration');
check($data['email'] === null && $data['emergency_contact_relationship'] === null, 'optional blanks are NULL');
check($data['signature'] === $valid['signature'], 'signature name variation preserved');
foreach (array('first_name', 'last_name', 'phone', 'emergency_contact_name', 'emergency_contact_phone', 'signature', 'is_adult', 'waiver_accepted') as $field) {
    $bad = $valid; unset($bad[$field]);
    check(isset(ct_validate_registration($bad)[1][$field]), 'required ' . $field);
}
foreach (array('first_name' => array('array'), 'email' => 'bad-email', 'signature' => str_repeat('é', 201), 'phone' => 'javascript:alert(1)',
    'emergency_contact_name' => "name\nnew line", 'is_adult' => 'yes', 'waiver_accepted' => array('1'), 'last_name' => "\xff") as $field => $value) {
    $bad = $valid; $bad[$field] = $value;
    check(isset(ct_validate_registration($bad)[1][$field]), 'reject malformed ' . $field);
}
check(ct_phone('+1 (512) 555-0100') === true, 'common US phone');
check(ct_phone('+81 3 1234 5678') === true, 'international phone');
check(ct_dial('512-555-0100 ext. 12') === '5125550100;ext=12', 'safe dial extension');
check(ct_dial('555-0100" onclick="bad') === '', 'unsafe dial input');
check(ct_escape('<script>"&') === '&lt;script&gt;&quot;&amp;', 'HTML output escaping');
check(ct_like('A_%!') === '%A!_!%!!%', 'literal search wildcard escaping');
check(ct_tables('development')['waivers'] === 'dev_caretaker_waivers', 'development mapping');
check(ct_tables('production')['versions'] === 'caretaker_waiver_versions', 'production mapping');
check(!array_intersect(ct_tables('development'), ct_tables('production')), 'disjoint environment table names');
foreach (array(null, '', 'dev', 'dev.safaustin.org', 'production; DROP TABLE users', array('production')) as $bad) {
    rejects(function () use ($bad) { ct_tables($bad); }, 'unknown environment rejected');
}
foreach (array(null, '0', '-1', '1 OR 1=1', '1.0', '2147483648', array('1')) as $bad) {
    rejects(function () use ($bad) { ct_positive_id($bad); }, 'invalid ID rejected');
}
check(ct_positive_id('2147483647') === 2147483647, 'max signed INT');
check(ct_date_boundary('2026-03-08') === '2026-03-08 06:00:00', 'spring DST date start');
check(ct_date_boundary('2026-03-08', true) === '2026-03-09 05:00:00', 'spring DST exclusive next midnight');
check(ct_date_boundary('2026-11-01') === '2026-11-01 05:00:00', 'fall DST date start');
check(ct_date_boundary('2026-11-01', true) === '2026-11-02 06:00:00', 'fall DST exclusive next midnight');
rejects(function () { ct_date_boundary('2026-02-30'); }, 'impossible date rejected');
rejects(function () { ct_date_boundary('2026-2-01'); }, 'noncanonical date rejected');
$filters = ct_filters(array('search' => " O'Example ", 'status' => 'expired', 'from' => '2026-03-08', 'to' => '2026-03-08'));
list($where, $parameters) = ct_filter_sql($filters);
check(strpos($where, "O'Example") === false && $parameters[0] === "%O'Example%", 'name bound outside SQL');
check($parameters[4] === '2026-03-08 06:00:00' && $parameters[5] === '2026-03-09 05:00:00', 'inclusive local dates use UTC range');
rejects(function () { ct_filters(array('from' => '2026-12-01', 'to' => '2026-01-01')); }, 'reversed date range');
rejects(function () { ct_filters(array('search' => array('x'))); }, 'malformed search rejected');
rejects(function () { ct_filters(array('status' => 'hidden')); }, 'invalid status rejected');
$_SESSION = array();
$scopeToken = ct_scope(array(1, 2), '/caretakers/admin/');
check($_SESSION['selection_scopes'][$scopeToken]['ids'] === array(1, 2), 'selection scope contains only visible IDs');
for ($i = 0; $i < 25; $i++) { ct_scope(array($i + 1), '/caretakers/admin/'); }
check(count($_SESSION['selection_scopes']) === 20, 'selection scope storage bounded');

$root = dirname(__DIR__, 3);
$spec = file_get_contents($root . '/docs/SAF_CARETAKERS_SPEC.md');
$parts = explode("### VOLUNTEER RELEASE AND WAIVER OF LIABILITY AGREEMENT\n\n", $spec, 2);
$expected = rtrim(str_replace('### ', '', $parts[1]));
$title = 'VOLUNTEER RELEASE AND WAIVER OF LIABILITY AGREEMENT';
check(file_get_contents(dirname(__DIR__) . '/waiver-2026-01-01.txt') === $title . "\n\n" . $expected . "\n", 'review text exactly matches Appendix A');
foreach (array('development' => 'dev_', 'production' => '') as $environment => $prefix) {
    $seed = file_get_contents(dirname(__DIR__) . '/migrations/' . $environment . '-seed.sql');
    check(strpos($seed, "'" . str_replace("'", "''", $expected) . "'") !== false, "$environment seed contains exact agreement");
    $schema = file_get_contents(dirname(__DIR__) . '/migrations/' . $environment . '-schema.sql');
    preg_match_all('/CREATE TABLE `([^`]+)`/', $schema, $matches);
    $expectedTables = array_values(ct_tables($environment)); sort($expectedTables);
    $actualTables = $matches[1]; sort($actualTables);
    check($expectedTables === $actualTables, "$environment schema only contains allowed tables");
    check(strpos($schema, 'ip_address') === false && strpos($schema, 'user_agent') === false, "$environment does not collect network metadata");
    check(strpos($schema, 'UNIQUE KEY uq_submission_token') !== false, "$environment database idempotency constraint");
    check(substr_count($schema, 'ENGINE=InnoDB') === 3, "$environment transactional tables");
    check(strpos($schema, 'UNIQUE KEY uq_current_version') !== false, "$environment at most one current version");
}
preg_match('/> (I acknowledge[^\n]+)/', $spec, $acknowledgment);
check(CT_ACKNOWLEDGMENT === $acknowledgment[1], 'exact acknowledgment wording');
$bootstrap = file_get_contents($root . '/caretakers/includes/bootstrap.php');
check(strpos($bootstrap, "require_once $" . "ctRoot . '/env.php'") !== false, 'existing env.php loaded');
check(strpos($bootstrap, "defined('SAF_CARETAKERS_CONFIG_FILE')") !== false && strpos($bootstrap, 'getenv(') === false, 'configuration selected only by env.php constant');
check(strpos($bootstrap, 'PHP_VERSION_ID < 70400') !== false, 'PHP 7.4 minimum');
check(strpos($bootstrap, 'HTTP_X_FORWARDED') === false, 'no forwarded identity or scheme trust');
check(strpos(file_get_contents($root . '/caretakers/admin/.htaccess'), 'Require all denied') !== false, 'admin shipped closed');
foreach (glob($root . '/caretakers/admin/*.php') as $endpoint) {
    check(strpos(file_get_contents($endpoint), "define('CT_ADMIN', true)") !== false, basename($endpoint) . ' enforces authenticated identity');
}

// Existing directories are required so realpath and symlink checks exercise real boundaries.
$fixture = sys_get_temp_dir() . '/saf-caretakers-unit-' . bin2hex(random_bytes(8));
mkdir($fixture . '/public_html/z_dev/caretakers', 0700, true);
mkdir($fixture . '/public_html/caretakers', 0700, true);
mkdir($fixture . '/private/storage/sessions', 0700, true);
mkdir($fixture . '/other_public', 0700, true);
file_put_contents($fixture . '/private/development.php', '<?php return array();');
try {
    $fixture = realpath($fixture);
    $module = $fixture . '/public_html/z_dev/caretakers';
    $site = dirname($module);
    $configPath = $fixture . '/private/development.php';
    $config = array('enabled' => true, 'environment' => 'development', 'module_path' => $module,
        'public_roots' => array($fixture . '/public_html', $fixture . '/other_public'),
        'storage_path' => $fixture . '/private/storage', 'rate_limit_secret' => str_repeat('t', 64));
    ct_validate_configuration($config, $module, $configPath, $site);
    check(true, 'valid nested development configuration');
    foreach (array('enabled' => false, 'environment' => 'unknown', 'module_path' => $fixture . '/public_html/caretakers',
        'public_roots' => array($site), 'storage_path' => $site, 'rate_limit_secret' => '') as $key => $value) {
        $bad = $config; $bad[$key] = $value;
        rejects(function () use ($bad, $module, $configPath, $site) { ct_validate_configuration($bad, $module, $configPath, $site); }, 'invalid configuration ' . $key);
    }
    $bad = $config; $bad['environment'] = 'production';
    rejects(function () use ($bad, $module, $configPath, $site) { ct_validate_configuration($bad, $module, $configPath, $site); }, 'production environment cannot bind nested development installation');
    mkdir($fixture . '/public_html/exposed-storage/sessions', 0700, true);
    $bad = $config; $bad['storage_path'] = $fixture . '/public_html/exposed-storage';
    rejects(function () use ($bad, $module, $configPath, $site) { ct_validate_configuration($bad, $module, $configPath, $site); }, 'storage outside dev but inside production rejected');
    file_put_contents($fixture . '/public_html/exposed.php', '<?php return array();');
    rejects(function () use ($config, $module, $fixture, $site) { ct_validate_configuration($config, $module, $fixture . '/public_html/exposed.php', $site); }, 'configuration in production public root rejected');
    mkdir($fixture . '/other_public/storage/sessions', 0700, true);
    $bad = $config; $bad['storage_path'] = $fixture . '/other_public/storage';
    rejects(function () use ($bad, $module, $configPath, $site) { ct_validate_configuration($bad, $module, $configPath, $site); }, 'storage in additional public root rejected');
    symlink($fixture . '/public_html/exposed-storage', $fixture . '/private/storage-link');
    $bad = $config; $bad['storage_path'] = $fixture . '/private/storage-link';
    rejects(function () use ($bad, $module, $configPath, $site) { ct_validate_configuration($bad, $module, $configPath, $site); }, 'private-looking symlink to public storage rejected');
    $production = $config; $production['environment'] = 'production'; $production['module_path'] = $fixture . '/public_html/caretakers';
    ct_validate_configuration($production, $production['module_path'], $configPath, $fixture . '/public_html');
    check(true, 'valid production layout');
    $server = array('HTTP_HOST' => 'dev.safaustin.org', 'DOCUMENT_ROOT' => $site,
        'SCRIPT_NAME' => '/caretakers/index.php', 'REQUEST_URI' => '/caretakers/?unused=1');
    check(ct_request_is_expected('development', $server, $site), 'canonical development URL accepted');
    $server['HTTP_HOST'] = 'safaustin.org';
    check(!ct_request_is_expected('development', $server, $site), 'production hostname cannot access dev');
    $server['HTTP_HOST'] = 'dev.safaustin.org'; $server['DOCUMENT_ROOT'] = $fixture . '/public_html';
    check(!ct_request_is_expected('development', $server, $site), 'parent document root rejected even with spoofed Host');
    $server['DOCUMENT_ROOT'] = $site;
    foreach (array('/z_dev/caretakers/', '/z_dev/caretakers/admin/detail.php?id=1', '/%63aretakers/', '/caretakers/index.php/extra', '/caretakers//index.php') as $path) {
        $server['REQUEST_URI'] = $path;
        check(!ct_request_is_expected('development', $server, $site), 'noncanonical request path rejected');
    }
    $server['REQUEST_URI'] = '/caretakers/admin/detail.php?id=1'; $server['SCRIPT_NAME'] = '/caretakers/admin/detail.php';
    check(ct_request_is_expected('development', $server, $site), 'canonical admin request accepted');
    $server['SCRIPT_NAME'] = '/z_dev/caretakers/admin/detail.php';
    check(!ct_request_is_expected('development', $server, $site), 'nested script alias rejected');
    check(!ct_is_private_path($fixture . '/public_html', $fixture . '/public_html'), 'public root itself is not private');
    check(!ct_is_private_path('relative/path', $fixture . '/public_html'), 'relative private paths rejected');
} finally {
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($fixture, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
    foreach ($iterator as $item) {
        if ($item->isLink() || $item->isFile()) { unlink($item->getPathname()); } else { rmdir($item->getPathname()); }
    }
    rmdir($fixture);
}
echo "PASS: $checks offline checks. No database or live host contacted.\n";
