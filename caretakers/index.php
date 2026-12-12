<?php
define('CT_APP', true);
require __DIR__ . '/includes/bootstrap.php';
ct_method(array('GET'));
$version = ct_current_version();
// Each separately loaded form has its own token; returning from validation preserves it.
$state = $_SESSION['form_return'] ?? null;
unset($_SESSION['form_return']);
if (!is_array($state) || ($state['version_id'] ?? 0) !== (int) $version['id']) {
    $state = array('data' => array(), 'errors' => array(), 'token' => bin2hex(random_bytes(32)), 'version_id' => (int) $version['id']);
}
$_SESSION['forms'] = array_filter($_SESSION['forms'] ?? array(), function ($form) { return $form['issued'] > time() - 3600; });
if (count($_SESSION['forms']) >= 20 && !isset($_SESSION['forms'][$state['token']])) {
    array_shift($_SESSION['forms']);
}
$_SESSION['forms'][$state['token']] = array('version_id' => $state['version_id'], 'issued' => time());
$data = $state['data'];
$errors = $state['errors'];
ct_header('SAF Caretakers — Volunteer Registration');
?>
<p class="lead">Taking care of the place that takes care of us.</p><p>Every Third Saturday — Monthly Maintenance Day</p>
<p>Online registration is for adults aged 18 or older. If you are under 18, please speak with the on-site coordinator about the paper guardian process.</p>
<?php if ($errors): ?><div class="alert alert-danger" role="alert" tabindex="-1" id="form-errors"><h2>Please review your registration</h2><ul>
<?php foreach ($errors as $field => $error): ?><li><a href="#<?= ct_escape($field) ?>"><?= ct_escape($error) ?></a></li><?php endforeach; ?></ul></div><?php endif; ?>
<form method="post" action="/caretakers/submit.php" class="ct-registration">
<?php ct_hidden_csrf(); ?><input type="hidden" name="submission_token" value="<?= ct_escape($state['token']) ?>">
<input type="hidden" name="waiver_version_id" value="<?= ct_escape($version['id']) ?>">
<p>Fields marked <span aria-hidden="true">*</span> are required.</p>
<?php
function ct_input($key, $label, $limit, $type = 'text', $required = true, $autocomplete = '')
{
    global $data, $errors;
    ?><div class="form-group"><label for="<?= $key ?>"><?= ct_escape($label) ?><?= $required ? ' *' : ' (optional)' ?></label>
<input class="form-control" id="<?= $key ?>" name="<?= $key ?>" type="<?= $type ?>" maxlength="<?= $limit ?>" value="<?= ct_escape($data[$key] ?? '') ?>" <?= $required ? 'required' : '' ?> autocomplete="<?= ct_escape($autocomplete ?: 'off') ?>" <?= isset($errors[$key]) ? 'aria-invalid="true" aria-describedby="' . $key . '-error"' : '' ?>>
<?php if (isset($errors[$key])): ?><p class="ct-error" id="<?= $key ?>-error"><?= ct_escape($errors[$key]) ?></p><?php endif; ?></div><?php
}
ct_input('first_name', 'First name', 100, 'text', true, 'given-name');
ct_input('last_name', 'Last name', 100, 'text', true, 'family-name');
ct_input('phone', 'Phone number', 25, 'tel', true, 'tel');
ct_input('email', 'Email address', 255, 'email', false, 'email');
?>
<div class="ct-check"><input type="checkbox" id="is_adult" name="is_adult" value="1" required <?= !empty($data['is_adult']) ? 'checked' : '' ?>><label for="is_adult">I am 18 years of age or older. *</label></div>
<fieldset><legend>Emergency contact</legend>
<?php ct_input('emergency_contact_name', 'Emergency contact full name', 200); ct_input('emergency_contact_phone', 'Emergency contact phone', 25, 'tel'); ct_input('emergency_contact_relationship', 'Relationship', 100, 'text', false); ?>
</fieldset>
<section aria-label="Agreement acceptance" class="ct-acceptance"><h2><?= ct_escape($version['title']) ?></h2>
<p>Revision date: <?= ct_escape(ct_revision_date($version['effective_date'])) ?></p>
<p><a class="ct-waiver-link" href="/caretakers/waiver.php?version=<?= rawurlencode($version['version']) ?>" target="_blank" rel="noopener">Read the complete waiver (opens in a new tab)</a></p>
<div class="ct-check"><input type="checkbox" id="waiver_accepted" name="waiver_accepted" value="1" required <?= !empty($data['waiver_accepted']) ? 'checked' : '' ?>><label for="waiver_accepted"><?= ct_escape(CT_ACKNOWLEDGMENT) ?> *</label></div>
<?php ct_input('signature', 'Electronic signature — full legal name', 200); ?>
<p>By typing your name, you intend to electronically sign the agreement.</p></section>
<p>SAF collects this information to document your volunteer waiver and contact someone in an emergency. Access is restricted to authorized personnel. For questions about your records, contact <a href="mailto:info@safaustin.org">info@safaustin.org</a>.</p>
<button class="btn btn-outline-dark" type="submit">Submit volunteer waiver</button></form>
<?php ct_footer(); ?>
