<?php
define('CT_APP', true);
define('CT_ADMIN', true);
require dirname(__DIR__) . '/includes/bootstrap.php';
require dirname(__DIR__) . '/includes/admin.php';
ct_method(array('GET', 'POST'));
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    ct_csrf();
    try {
        $_SESSION['filters'] = ct_filters($_POST);
        unset($_SESSION['selection_scopes'], $_SESSION['pending_action']);
    } catch (InvalidArgumentException $exception) {
        ct_flash('Check your search filters and valid dates. Start date must not follow end date.');
    }
    ct_redirect('/caretakers/admin/');
}
$filters = $_SESSION['filters'] ?? array('search' => '', 'status' => 'all', 'from' => '', 'to' => '');
list($where, $parameters) = ct_filter_sql($filters);
$counts = ct_rows('SELECT COUNT(*) AS total, COALESCE(SUM(is_expired = 0),0) AS active, COALESCE(SUM(is_expired = 1),0) AS expired FROM `' . $ctTables['waivers'] . '`')[0];
$total = (int) ct_rows('SELECT COUNT(*) AS total FROM `' . $ctTables['waivers'] . '`' . $where, $parameters)[0]['total'];
$pages = max(1, (int) ceil($total / 25));
$pageValue = ct_scalar($_GET, 'page', '1');
try { $page = min($pages, ct_positive_id($pageValue)); } catch (InvalidArgumentException $exception) { ct_stop(400, 'Invalid page number.'); }
$offset = ($page - 1) * 25;
$records = ct_rows('SELECT id, first_name, last_name, signed_at, is_expired FROM `' . $ctTables['waivers'] . '`' . $where . ' ORDER BY signed_at DESC, id DESC LIMIT 25 OFFSET ' . $offset, $parameters);
$returnPath = '/caretakers/admin/?page=' . $page;
$scope = ct_scope(array_map(function ($row) { return (int) $row['id']; }, $records), $returnPath);
ct_header('Caretakers waiver records');
?>
<p class="no-print">Signed in as <?= ct_escape($ctAdmin) ?>. Use a personal device. Basic Authentication has no reliable browser logout; close all browser windows after use.</p>
<p>Total: <strong><?= ct_escape($counts['total']) ?></strong> · Active: <strong><?= ct_escape($counts['active']) ?></strong> · Expired: <strong><?= ct_escape($counts['expired']) ?></strong></p>
<form method="post" action="/caretakers/admin/" class="ct-filters">
<?php ct_hidden_csrf(); ?>
<div class="form-group"><label for="search">Search first, last or full name</label><input class="form-control" type="search" name="search" id="search" maxlength="200" value="<?= ct_escape($filters['search']) ?>" autocomplete="off"></div>
<div class="form-group"><label for="status">Status</label><select class="form-control" name="status" id="status"><?php foreach (array('all' => 'All', 'active' => 'Active', 'expired' => 'Expired') as $value => $label): ?><option value="<?= $value ?>" <?= $filters['status'] === $value ? 'selected' : '' ?>><?= $label ?></option><?php endforeach; ?></select></div>
<div class="form-group"><label for="from">Signed from (America/Chicago)</label><input class="form-control" type="date" name="from" id="from" value="<?= ct_escape($filters['from']) ?>"></div>
<div class="form-group"><label for="to">Signed through (inclusive)</label><input class="form-control" type="date" name="to" id="to" value="<?= ct_escape($filters['to']) ?>"></div>
<button class="btn btn-outline-dark" type="submit">Apply filters</button></form>
<p><?= $total ?> matching records · Page <?= $page ?> of <?= $pages ?>. Newest first.</p>
<?php if (!$records): ?><p>No matching records.</p><?php else: ?>
<form method="post" action="/caretakers/admin/update.php" data-selection-form>
<?php ct_hidden_csrf(); ?><input type="hidden" name="phase" value="prepare"><input type="hidden" name="scope" value="<?= ct_escape($scope) ?>">
<p><strong>Selection applies only to the records visible on this page.</strong> <span data-selected-count aria-live="polite">0 selected</span></p>
<div class="ct-check"><input type="checkbox" id="select-visible" data-select-visible><label for="select-visible">Select all visible records</label></div>
<div class="table-responsive"><table class="table ct-records"><thead><tr><th scope="col">Select</th><th scope="col">Volunteer</th><th scope="col">Signed (America/Chicago)</th><th scope="col">Status</th></tr></thead><tbody>
<?php foreach ($records as $record): ?><tr><td><input type="checkbox" name="ids[]" value="<?= ct_escape($record['id']) ?>" aria-label="Select <?= ct_escape($record['first_name'] . ' ' . $record['last_name']) ?>"></td>
<td><a href="/caretakers/admin/detail.php?id=<?= ct_escape($record['id']) ?>"><?= ct_escape($record['first_name'] . ' ' . $record['last_name']) ?></a></td><td><?= ct_escape(ct_local_time($record['signed_at'])) ?></td><td><?= $record['is_expired'] ? 'Expired' : 'Active' ?></td></tr><?php endforeach; ?>
</tbody></table></div>
<label for="action">Action for selected records</label><select name="action" id="action" class="form-control ct-action"><option value="expire">Expire</option><option value="restore">Restore</option></select>
<button type="submit" class="btn btn-outline-dark">Review selected action</button></form>
<?php endif; ?>
<nav aria-label="Record pages" class="ct-pages"><?php if ($page > 1): ?><a href="?page=<?= $page - 1 ?>">Previous page</a><?php endif; ?> <?php if ($page < $pages): ?><a href="?page=<?= $page + 1 ?>">Next page</a><?php endif; ?></nav>
<?php ct_footer(); ?>
