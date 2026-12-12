<?php
define('CT_APP', true);
define('CT_ADMIN', true);
require dirname(__DIR__) . '/includes/bootstrap.php';
require dirname(__DIR__) . '/includes/admin.php';
ct_method(array('GET'));
try { $id = ct_positive_id(ct_scalar($_GET, 'id')); } catch (InvalidArgumentException $exception) { ct_stop(404, 'Record not found.'); }
$record = ct_record($id);
if (!$record) {
    ct_stop(404, 'Record not found.');
}
$scope = ct_scope(array($id), '/caretakers/admin/detail.php?id=' . $id);
ct_header('Signed volunteer waiver');
?><div class="no-print"><p><a href="/caretakers/admin/">Return to records</a></p><button type="button" class="btn btn-outline-dark" data-print>Print / save signed record</button>
<form method="post" action="/caretakers/admin/update.php" class="ct-single-action">
<?php ct_hidden_csrf(); ?><input type="hidden" name="phase" value="prepare"><input type="hidden" name="scope" value="<?= ct_escape($scope) ?>"><input type="hidden" name="ids[]" value="<?= $id ?>">
<input type="hidden" name="action" value="<?= $record['is_expired'] ? 'restore' : 'expire' ?>"><button class="btn btn-outline-dark" type="submit"><?= $record['is_expired'] ? 'Review restoration' : 'Review expiration' ?></button></form></div>
<?php ct_record_view($record); ct_footer(); ?>
