<?php
define('CT_APP', true);
require __DIR__ . '/includes/bootstrap.php';
ct_method(array('POST'));
ct_csrf();
$token = ct_scalar($_POST, 'submission_token');
$form = is_string($token) ? ($_SESSION['forms'][$token] ?? null) : null;
if (!$form || $form['issued'] < time() - 3600 || !preg_match('/^[a-f0-9]{64}$/D', $token)) {
    ct_stop(403, 'This registration form has expired. Please start a new registration.');
}
// Already committed tokens are session-bound and cannot disclose another visitor's record.
$existing = ct_rows('SELECT id FROM `' . $ctTables['waivers'] . '` WHERE submission_token = ?', array($token));
if ($existing) {
    ct_flash('This registration has already been received. Please see the coordinator if you need a copy.');
    ct_redirect('/caretakers/');
}
ct_rate_limit();
list($data, $errors) = ct_validate_registration($_POST);
try {
    $presentedVersion = ct_positive_id(ct_scalar($_POST, 'waiver_version_id'));
} catch (InvalidArgumentException $exception) {
    ct_stop(400, 'The agreement version could not be verified. Please reload the form.');
}
if ($presentedVersion !== $form['version_id']) {
    ct_stop(400, 'The agreement version could not be verified. Please reload the form.');
}
if ($errors) {
    $_SESSION['form_return'] = array('token' => $token, 'version_id' => $form['version_id'], 'data' => $data, 'errors' => $errors);
    ct_redirect('/caretakers/');
}
$db = ct_db();
$db->begin_transaction();
try {
    $version = ct_current_version(true);
    if ((int) $version['id'] !== $presentedVersion) {
        $db->rollback();
        $data['waiver_accepted'] = false;
        $data['signature'] = '';
        $newToken = bin2hex(random_bytes(32));
        $_SESSION['form_return'] = array('token' => $newToken, 'version_id' => (int) $version['id'], 'data' => $data,
            'errors' => array('waiver_accepted' => 'The waiver has changed. Read the new version, acknowledge it, and sign again.'));
        ct_redirect('/caretakers/');
    }
    $signedAt = gmdate('Y-m-d H:i:s');
    $sql = 'INSERT INTO `' . $ctTables['waivers'] . '` (first_name, last_name, phone, email, is_adult, emergency_contact_name, emergency_contact_phone, emergency_contact_relationship, waiver_version_id, waiver_accepted, acknowledgment_text, signature, signed_at, submission_token) VALUES (?, ?, ?, ?, 1, ?, ?, ?, ?, 1, ?, ?, ?, ?)';
    $parameters = array($data['first_name'], $data['last_name'], $data['phone'], $data['email'], $data['emergency_contact_name'],
        $data['emergency_contact_phone'], $data['emergency_contact_relationship'], $presentedVersion, CT_ACKNOWLEDGMENT, $data['signature'], $signedAt, $token);
    ct_query($sql, $parameters)->close();
    $id = $db->insert_id;
    $db->commit();
} catch (mysqli_sql_exception $exception) {
    $db->rollback();
    if ((int) $exception->getCode() === 1062 && ct_rows('SELECT id FROM `' . $ctTables['waivers'] . '` WHERE submission_token = ?', array($token))) {
        ct_flash('This registration has already been received. Please see the coordinator if you need a copy.');
        ct_redirect('/caretakers/');
    }
    throw $exception;
} catch (Throwable $exception) {
    $db->rollback();
    throw $exception;
}
// Save only a short-lived receipt capability; it never appears in the URL.
$_SESSION['confirmation'] = array('id' => $id, 'token' => $token, 'until' => time() + 600);
ct_redirect('/caretakers/confirmation.php');
