<?php
if (!defined('CT_APP')) {
    http_response_code(404);
    exit;
}
ini_set('display_errors', '0');
header('Cache-Control: no-store, private, max-age=0');
header('Pragma: no-cache');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self'; img-src 'self'; font-src 'self'; connect-src 'none'; object-src 'none'; base-uri 'none'; frame-ancestors 'none'; form-action 'self'");
header('X-Frame-Options: DENY');

function ct_stop($status, $message)
{
    http_response_code($status);
    header('Content-Type: text/html; charset=UTF-8');
    echo '<!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>SAF Caretakers</title><body><h1>SAF Caretakers</h1><p>' . htmlspecialchars($message, ENT_QUOTES, 'UTF-8') . '</p><p>Please contact the on-site coordinator if you need assistance.</p></body></html>';
    exit;
}

function ct_unavailable($reason)
{
    // Only pass fixed internal descriptions; never configuration values or credentials.
    error_log('SAF Caretakers startup: ' . $reason);
    ct_stop(503, 'Volunteer registration is not yet available.');
}

set_exception_handler(function ($exception) {
    // Exception messages and SQL parameters can contain personal data. Never log them.
    error_log('SAF Caretakers: request failed; inspect configuration and database availability.');
    ct_stop(503, 'This service is temporarily unavailable. Your submission has not been confirmed.');
});
if (PHP_VERSION_ID < 70400) {
    ct_unavailable('PHP 7.4 or newer is required');
}
require_once __DIR__ . '/functions.php';

$ctRoot = realpath(dirname(__DIR__, 2));
$ctModule = realpath(dirname(__DIR__));
$ctDocumentRoot = realpath($_SERVER['DOCUMENT_ROOT'] ?? '');
// Same env.php as the legacy entry point, but no router or database connection.
if (!is_file($ctRoot . '/env.php')) {
    ct_unavailable('installation env.php is missing');
}
if (!defined('__ROOT__')) { define('__ROOT__', $ctRoot); }
if (__ROOT__ !== $ctRoot) { ct_unavailable('installation root does not match'); }
require_once $ctRoot . '/env.php';
$ctConfigPath = defined('SAF_CARETAKERS_CONFIG_FILE') ? SAF_CARETAKERS_CONFIG_FILE : null;
if (!is_string($ctConfigPath) || !is_file($ctConfigPath) || !ct_is_private_path($ctConfigPath, $ctRoot)
    || !ct_is_private_path($ctConfigPath, ct_installation_public_root($ctRoot))
    || !ct_is_private_path($ctConfigPath, $ctDocumentRoot)) {
    ct_unavailable('configuration constant/file is missing or not outside public roots');
}
$ctConfig = require $ctConfigPath;
try {
    ct_validate_configuration($ctConfig, $ctModule, $ctConfigPath, $ctDocumentRoot);
} catch (RuntimeException $exception) {
    // These messages are fixed descriptions defined in functions.php, without supplied values.
    ct_unavailable($exception->getMessage());
}
$ctTables = ct_tables($ctConfig['environment'] ?? null);
if (!ct_request_is_expected($ctConfig['environment'], $_SERVER, $ctRoot)) {
    ct_stop(421, 'This address is not configured for SAF Caretakers.');
}
// Production always requires HTTPS. Development is a site-authenticated fictional-data demo.
// Host, installation and URL validation above still apply; never trust forwarded headers.
$ctIsHttps = in_array(strtolower($_SERVER['HTTPS'] ?? ''), array('on', '1'), true);
$ctIsDevelopment = $ctConfig['environment'] === 'development';
if (!$ctIsHttps && !$ctIsDevelopment) {
    ct_stop(403, 'Please use the secure HTTPS website.');
}
// Inherit Hostinger's site-wide Basic Auth for ALL development routes, including the form.
// Administrative routes in either environment still require the authenticated username.
if ($ctIsDevelopment || defined('CT_ADMIN')) {
    $ctAdmin = $_SERVER['REMOTE_USER'] ?? '';
    if (!is_string($ctAdmin) || preg_match('/\A[^\x00-\x1F\x7F]{1,100}\z/u', $ctAdmin) !== 1) {
        ct_stop(403, 'Site authentication is required.');
    }
}
if (!extension_loaded('mbstring')) {
    ct_unavailable('mbstring extension is missing');
}
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $ctLength = $_SERVER['CONTENT_LENGTH'] ?? '';
    if (!ctype_digit((string) $ctLength) || (int) $ctLength > 32768) {
        ct_stop(413, 'The submitted form is too large or malformed.');
    }
    $ctType = strtolower(explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0]);
    if ($ctType !== 'application/x-www-form-urlencoded') {
        ct_stop(415, 'Please use the volunteer registration form.');
    }
}
$ctStorage = $ctConfig['storage_path'] ?? '';
date_default_timezone_set('UTC');
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
ini_set('session.use_trans_sid', '0');
ini_set('session.save_handler', 'files');
ini_set('session.gc_maxlifetime', '3600');
ini_set('session.gc_probability', '1');
ini_set('session.gc_divisor', '100');
session_save_path($ctStorage . '/sessions');
session_name($ctConfig['environment'] === 'development' ? 'SAFCTDEV' : 'SAFCT');
session_set_cookie_params(array('lifetime' => 0, 'path' => '/caretakers/', 'domain' => '', 'secure' => $ctIsHttps, 'httponly' => true, 'samesite' => 'Lax'));
if (!session_start()) {
    throw new RuntimeException('Session unavailable');
}
if (isset($_SESSION['last_activity']) && $_SESSION['last_activity'] < time() - 3600) {
    $_SESSION = array();
    session_regenerate_id(true);
}
$_SESSION['last_activity'] = time();
if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}
if (defined('CT_ADMIN')) {
    // Clear selections/searches when a different authenticated identity uses this session.
    if (($_SESSION['admin_username'] ?? '') !== $ctAdmin) {
        unset($_SESSION['filters'], $_SESSION['selection_scopes'], $_SESSION['pending_action']);
        $_SESSION['admin_username'] = $ctAdmin;
    }
}
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/view.php';

function ct_method($methods)
{
    if (!in_array($_SERVER['REQUEST_METHOD'], $methods, true)) {
        header('Allow: ' . implode(', ', $methods));
        ct_stop(405, 'This request method is not allowed.');
    }
}

function ct_csrf()
{
    $token = ct_scalar($_POST, 'csrf');
    if (!is_string($token) || !hash_equals($_SESSION['csrf'], $token)) {
        ct_stop(403, 'Your form session could not be verified. Reload the form and try again.');
    }
}

function ct_redirect($path)
{
    header('Location: ' . $path, true, 303);
    exit;
}

function ct_flash($message)
{
    $_SESSION['message'] = $message;
}

function ct_rate_limit()
{
    global $ctStorage, $ctConfig;
    $key = $ctConfig['rate_limit_secret'] ?? '';
    if (!is_string($key) || strlen($key) < 32) {
        throw new RuntimeException('Rate limiter unconfigured');
    }
    // No IP or user-agent is stored in signed records, sessions, or application logs.
    // A keyed digest of the direct peer is kept only in this bounded rate-limit file.
    $digest = hash_hmac('sha256', (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown'), $key);
    $handle = fopen($ctStorage . '/rate-limit.json', 'c+');
    if (!$handle || !flock($handle, LOCK_EX)) {
        throw new RuntimeException('Rate limiter unavailable');
    }
    try {
        $raw = stream_get_contents($handle, 1048577);
        if (strlen($raw) > 1048576) {
            throw new RuntimeException('Rate limiter capacity');
        }
        $entries = $raw === '' ? array() : json_decode($raw, true, 32, JSON_THROW_ON_ERROR);
        $now = time();
        foreach ($entries as $id => $entry) {
            if ($entry['start'] <= $now - 900) {
                unset($entries[$id]);
            }
        }
        $entry = $entries[$digest] ?? array('start' => $now, 'count' => 0);
        $blocked = $entry['count'] >= 30;
        $entry['count']++;
        $entries[$digest] = $entry;
        if (count($entries) > 4096) {
            throw new RuntimeException('Rate limiter capacity');
        }
        $encoded = json_encode($entries, JSON_THROW_ON_ERROR);
        rewind($handle);
        if (!ftruncate($handle, 0) || fwrite($handle, $encoded) !== strlen($encoded) || !fflush($handle)) {
            throw new RuntimeException('Rate limiter write');
        }
    } finally {
        flock($handle, LOCK_UN);
        fclose($handle);
    }
    if ($blocked) {
        header('Retry-After: 900');
        ct_stop(429, 'Too many attempts. Please wait 15 minutes or see the on-site coordinator.');
    }
}
