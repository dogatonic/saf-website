<?php
define('CT_APP', true);
require __DIR__ . '/includes/bootstrap.php';
ct_method(array('GET'));
$requested = ct_scalar($_GET, 'version');
if (!is_string($requested) || !preg_match('/^[A-Za-z0-9.-]{1,20}$/D', $requested)) {
    ct_stop(404, 'This agreement version is not available.');
}
$version = ct_rows('SELECT title, version, content, effective_date FROM `' . $ctTables['versions'] . '` WHERE version = ?', array($requested))[0] ?? null;
if (!$version) {
    ct_stop(404, 'This agreement version is not available.');
}
ct_header('SAF Volunteer Agreement');
?><div class="no-print"><button class="btn btn-outline-dark" type="button" data-print>Print / save agreement</button><p>You may close this tab to return to your registration.</p></div>
<?php ct_agreement($version); ct_footer(); ?>
