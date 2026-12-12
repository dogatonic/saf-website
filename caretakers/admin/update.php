<?php
define('CT_APP', true);
define('CT_ADMIN', true);
require dirname(__DIR__) . '/includes/bootstrap.php';
require dirname(__DIR__) . '/includes/admin.php';
ct_method(array('POST'));
ct_csrf();
$phase = ct_scalar($_POST, 'phase');
if ($phase === 'prepare') {
    $scopeToken = ct_scalar($_POST, 'scope');
    $scope = is_string($scopeToken) ? ($_SESSION['selection_scopes'][$scopeToken] ?? null) : null;
    $action = ct_scalar($_POST, 'action');
    $rawIds = $_POST['ids'] ?? null;
    if (!$scope || $scope['until'] < time() || !in_array($action, array('expire', 'restore'), true)
        || !is_array($rawIds) || count($rawIds) < 1 || count($rawIds) > 25) {
        ct_stop(400, 'Select records from the current page and try again.');
    }
    try { $ids = array_map('ct_positive_id', $rawIds); } catch (InvalidArgumentException $exception) { ct_stop(400, 'Invalid record selection.'); }
    $ids = array_values(array_unique($ids));
    if (array_diff($ids, $scope['ids'])) {
        ct_stop(403, 'The selection includes records outside the visible page.');
    }
    sort($ids, SORT_NUMERIC);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $records = ct_rows('SELECT id, first_name, last_name, is_expired FROM `' . $ctTables['waivers'] . '` WHERE id IN (' . $placeholders . ') ORDER BY id', $ids);
    if (count($records) !== count($ids)) {
        ct_stop(400, 'One or more records could not be found.');
    }
    $confirmationToken = bin2hex(random_bytes(32));
    $_SESSION['pending_action'] = array('token' => $confirmationToken, 'ids' => $ids, 'action' => $action, 'return' => $scope['return'], 'until' => time() + 600, 'username' => $ctAdmin);
    unset($_SESSION['selection_scopes'][$scopeToken]);
    ct_header('Confirm ' . ($action === 'expire' ? 'expiration' : 'restoration'));
    ?><p>This action applies only to these <?= count($ids) ?> selected records. Signed information will remain unchanged. Records already in the requested state will be left as they are.</p><ul>
<?php foreach ($records as $record): ?><li><?= ct_escape($record['first_name'] . ' ' . $record['last_name']) ?> — <?= $record['is_expired'] ? 'Expired' : 'Active' ?> (record <?= ct_escape($record['id']) ?>)</li><?php endforeach; ?></ul>
<form method="post" action="/caretakers/admin/update.php"><?php ct_hidden_csrf(); ?><input type="hidden" name="confirmation" value="<?= ct_escape($confirmationToken) ?>"><button class="btn btn-outline-dark" type="submit" name="phase" value="confirm">Confirm <?= $action === 'expire' ? 'expiration' : 'restoration' ?></button> <button class="btn btn-outline-dark" type="submit" name="phase" value="cancel">Cancel</button></form>
<?php ct_footer(); exit;
}
if (!in_array($phase, array('confirm', 'cancel'), true)) {
    ct_stop(400, 'Invalid administrative action.');
}
$pending = $_SESSION['pending_action'] ?? null;
$confirmationToken = ct_scalar($_POST, 'confirmation');
if (!$pending || !is_string($confirmationToken) || !hash_equals($pending['token'], $confirmationToken)
    || $pending['until'] < time() || $pending['username'] !== $ctAdmin) {
    ct_stop(400, 'This confirmation has expired or was already used. Return to the records list.');
}
if ($phase === 'cancel') {
    unset($_SESSION['pending_action']);
    ct_flash('Action cancelled. No records changed.');
    ct_redirect($pending['return']);
}
$db = ct_db();
$db->begin_transaction();
try {
    $ids = $pending['ids'];
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $rows = ct_rows('SELECT id, is_expired FROM `' . $ctTables['waivers'] . '` WHERE id IN (' . $placeholders . ') ORDER BY id FOR UPDATE', $ids);
    if (count($rows) !== count($ids)) {
        throw new RuntimeException('Record selection changed');
    }
    $target = $pending['action'] === 'expire' ? 1 : 0;
    $changed = 0;
    foreach ($rows as $row) {
        if ((int) $row['is_expired'] === $target) {
            continue;
        }
        $now = gmdate('Y-m-d H:i:s');
        ct_query('UPDATE `' . $ctTables['waivers'] . '` SET is_expired = ?, expired_at = ?, expired_by = ? WHERE id = ?',
            array($target, $target ? $now : null, $target ? $ctAdmin : null, $row['id']))->close();
        ct_query('INSERT INTO `' . $ctTables['audit'] . '` (waiver_id, action, admin_username, occurred_at) VALUES (?, ?, ?, ?)',
            array($row['id'], $pending['action'], $ctAdmin, $now))->close();
        $changed++;
    }
    $db->commit();
} catch (Throwable $exception) {
    $db->rollback();
    throw $exception;
}
unset($_SESSION['pending_action']);
ct_flash($changed . ' record(s) changed. Other selected records were already in the requested state.');
ct_redirect($pending['return']);
