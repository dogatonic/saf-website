<?php
define('CT_APP', true);
require __DIR__ . '/includes/bootstrap.php';
ct_method(array('GET'));
$confirmation = $_SESSION['confirmation'] ?? null;
unset($_SESSION['confirmation']);
if (!$confirmation || $confirmation['until'] < time()) {
    ct_stop(410, 'This receipt is no longer available. Please contact an authorized coordinator for a copy.');
}
$record = ct_record($confirmation['id']);
if (!$record || !hash_equals($confirmation['token'], $record['submission_token'])) {
    ct_stop(410, 'This receipt is no longer available.');
}
ct_header('Your volunteer waiver has been received');
?>
<div class="no-print"><p role="status">Thank you. Your signed waiver has been saved.</p>
<p>Print or save your receipt now. Reloading or leaving this page ends receipt access. An authorized coordinator can help you obtain a copy later.</p>
<button class="btn btn-outline-dark" type="button" data-print>Print / save receipt and agreement</button>
<p><a href="/caretakers/">Start a separate new registration</a></p></div>
<?php ct_record_view($record); ct_footer(); ?>
