<?php
// Pure helpers; this file deliberately does not open a database connection.
if (!defined('CT_APP') && PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

const CT_ACKNOWLEDGMENT = 'I acknowledge that I have read and understand the SAF Volunteer Release and Waiver of Liability Agreement, voluntarily agree to its terms, and consent to signing electronically.';

function ct_is_private_path($path, $publicRoot)
{
    if (!is_string($path) || $path === '' || $path[0] !== '/' || !is_string($publicRoot)) {
        return false;
    }
    $real = realpath($path);
    $root = realpath($publicRoot);
    return $real !== false && $root !== false && $real !== $root
        && strpos($real, rtrim($root, '/') . '/') !== 0;
}

function ct_installation_public_root($siteRoot)
{
    // z_dev is inside production's public tree, not a safe private-file location.
    return basename($siteRoot) === 'z_dev' ? dirname($siteRoot) : $siteRoot;
}

function ct_validate_configuration($config, $modulePath, $configPath, $documentRoot)
{
    if (!is_array($config) || ($config['enabled'] ?? false) !== true
        || ($config['module_path'] ?? '') !== $modulePath) {
        throw new RuntimeException('Configuration unavailable');
    }
    ct_tables($config['environment'] ?? null);
    $siteRoot = dirname($modulePath);
    $isNestedDev = basename($siteRoot) === 'z_dev';
    if (($config['environment'] === 'development') !== $isNestedDev) {
        throw new RuntimeException('Environment does not match installation');
    }
    $roots = $config['public_roots'] ?? null;
    if (!is_array($roots) || !$roots || count($roots) > 20) {
        throw new RuntimeException('Public roots unconfigured');
    }
    $canonicalRoots = array();
    foreach ($roots as $root) {
        if (!is_string($root) || $root === '' || $root[0] !== '/' || !is_dir($root)) {
            throw new RuntimeException('Invalid public root');
        }
        $canonicalRoots[] = realpath($root);
    }
    if (!in_array(ct_installation_public_root($siteRoot), $canonicalRoots, true)) {
        throw new RuntimeException('Production public root must be listed');
    }
    // Include observed roots as well as all account roots declared by the operator.
    $canonicalRoots[] = $siteRoot;
    $canonicalRoots[] = $documentRoot;
    $storage = $config['storage_path'] ?? null;
    if (!is_string($storage) || !is_dir($storage) || !is_writable($storage)
        || !is_dir($storage . '/sessions') || !is_writable($storage . '/sessions')
        || !is_string($config['rate_limit_secret'] ?? null) || strlen($config['rate_limit_secret']) < 32) {
        throw new RuntimeException('Private storage unavailable');
    }
    foreach ($canonicalRoots as $root) {
        foreach (array($configPath, $storage, $storage . '/sessions') as $privatePath) {
            if (!ct_is_private_path($privatePath, $root)) {
                throw new RuntimeException('Private files overlap public storage');
            }
        }
    }
}

function ct_request_is_expected($environment, $server, $siteRoot)
{
    // The trusted configuration selects the environment. Host/path checks only reject requests.
    ct_tables($environment);
    $hosts = $environment === 'development' ? array('dev.safaustin.org') : array('safaustin.org', 'www.safaustin.org');
    $host = $server['HTTP_HOST'] ?? '';
    $documentRoot = $server['DOCUMENT_ROOT'] ?? '';
    $script = $server['SCRIPT_NAME'] ?? '';
    $uri = $server['REQUEST_URI'] ?? '';
    if (!is_string($host) || !in_array(strtolower($host), $hosts, true)
        || !is_string($documentRoot) || realpath($documentRoot) !== $siteRoot
        || !is_string($script) || !is_string($uri)) {
        return false;
    }
    $endpoints = array('/caretakers/index.php', '/caretakers/submit.php', '/caretakers/waiver.php',
        '/caretakers/confirmation.php', '/caretakers/admin/index.php', '/caretakers/admin/detail.php', '/caretakers/admin/update.php');
    $path = explode('?', $uri, 2)[0];
    if ($path === '/caretakers/') { $path = '/caretakers/index.php'; }
    if ($path === '/caretakers/admin/') { $path = '/caretakers/admin/index.php'; }
    // Reject /z_dev aliases, encoded paths, PATH_INFO and unexpected rewrite targets.
    return in_array($script, $endpoints, true) && $path === $script;
}

function ct_tables($environment)
{
    // Identifiers are never derived from host names, request fields, or arbitrary prefixes.
    $tables = array(
        'development' => array('waivers' => 'dev_caretaker_waivers', 'versions' => 'dev_caretaker_waiver_versions', 'audit' => 'dev_caretaker_audit_log'),
        'production' => array('waivers' => 'caretaker_waivers', 'versions' => 'caretaker_waiver_versions', 'audit' => 'caretaker_audit_log'),
    );
    if (!is_string($environment) || !isset($tables[$environment])) {
        throw new RuntimeException('Unconfigured environment');
    }
    return $tables[$environment];
}

function ct_escape($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function ct_scalar($values, $key, $default = '')
{
    if (!isset($values[$key])) {
        return $default;
    }
    return is_string($values[$key]) ? $values[$key] : null;
}

function ct_phone($value)
{
    // Keep the original display string; a dial URI is built separately.
    return is_string($value) && preg_match('/^\+?[0-9 ().\-xX#;a-zA-Z]+$/D', $value)
        && preg_match('/^[+0-9 ().\-]+(?:(?:ext\.?|x|#)\s*[0-9]{1,8})?$/iD', $value)
        && strlen(preg_replace('/\D/', '', $value)) >= 7
        && strlen(preg_replace('/\D/', '', $value)) <= 23;
}

function ct_dial($value)
{
    if (!ct_phone($value)) {
        return '';
    }
    $parts = preg_split('/(?:ext\.?|x|#)\s*/i', $value, 2);
    $number = (strpos($parts[0], '+') === 0 ? '+' : '') . preg_replace('/\D/', '', $parts[0]);
    return $number . (isset($parts[1]) ? ';ext=' . preg_replace('/\D/', '', $parts[1]) : '');
}

function ct_validate_registration($input)
{
    $limits = array('first_name' => 100, 'last_name' => 100, 'phone' => 25, 'email' => 255,
        'emergency_contact_name' => 200, 'emergency_contact_phone' => 25,
        'emergency_contact_relationship' => 100, 'signature' => 200);
    $optional = array('email', 'emergency_contact_relationship');
    $data = array();
    $errors = array();
    foreach ($limits as $key => $limit) {
        $value = ct_scalar($input, $key);
        if ($value === null || !mb_check_encoding($value, 'UTF-8') || preg_match('/[\x00-\x1F\x7F]/', $value)) {
            $errors[$key] = 'Enter a valid single-line value.';
            $data[$key] = '';
            continue;
        }
        $value = trim($value);
        $data[$key] = $value === '' && in_array($key, $optional, true) ? null : $value;
        if ($value === '' && !in_array($key, $optional, true)) {
            $errors[$key] = 'This field is required.';
        } elseif (mb_strlen($value, 'UTF-8') > $limit) {
            $errors[$key] = 'Use ' . $limit . ' characters or fewer.';
            // Do not keep an oversized value in session storage.
            $data[$key] = mb_substr($value, 0, $limit, 'UTF-8');
        }
    }
    foreach (array('phone', 'emergency_contact_phone') as $key) {
        if (!isset($errors[$key]) && !ct_phone($data[$key])) {
            $errors[$key] = 'Enter a phone number with 7 or more digits, using common international formatting.';
        }
    }
    if ($data['email'] !== null && !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Enter a valid email address or leave this blank.';
    }
    foreach (array('is_adult', 'waiver_accepted') as $key) {
        $data[$key] = ct_scalar($input, $key) === '1';
        if (!$data[$key]) {
            $errors[$key] = $key === 'is_adult' ? 'Online registration is only for adults aged 18 or older. Please see the on-site coordinator.' : 'You must acknowledge the agreement before signing.';
        }
    }
    return array($data, $errors);
}

function ct_positive_id($value)
{
    if (!is_string($value) || !preg_match('/^[1-9][0-9]{0,9}$/D', $value) || (float) $value > 2147483647) {
        throw new InvalidArgumentException('Invalid identifier');
    }
    return (int) $value;
}

function ct_date_boundary($value, $nextDay = false)
{
    if (!is_string($value)) {
        throw new InvalidArgumentException('Invalid date');
    }
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value, new DateTimeZone('America/Chicago'));
    if (!$date || $date->format('Y-m-d') !== $value) {
        throw new InvalidArgumentException('Invalid date');
    }
    if ($nextDay) {
        $date = $date->modify('+1 day');
    }
    return $date->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
}

function ct_local_time($utc)
{
    return (new DateTimeImmutable($utc, new DateTimeZone('UTC')))
        ->setTimezone(new DateTimeZone('America/Chicago'))->format('F j, Y g:i:s a T') . ' (America/Chicago)';
}

function ct_revision_date($date)
{
    return (new DateTimeImmutable($date, new DateTimeZone('UTC')))->format('F j, Y');
}

function ct_like($value)
{
    // Use ! rather than backslash so SQL mode cannot change wildcard escaping.
    return '%' . str_replace(array('!', '%', '_'), array('!!', '!%', '!_'), $value) . '%';
}
