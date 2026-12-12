<?php
if (!defined('CT_APP')) {
    http_response_code(404);
    exit;
}

function ct_header($title)
{
    global $ctConfig;
    header('Content-Type: text/html; charset=UTF-8');
    ?><!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= ct_escape($title) ?> | SAF Caretakers</title><link rel="icon" href="/img/favicon.ico">
<link rel="stylesheet" href="/css/bootstrap.min.css"><link rel="stylesheet" href="/css/style.css">
<link rel="stylesheet" href="/caretakers/assets/caretakers.css"><script defer src="/caretakers/assets/caretakers.js"></script></head>
<body><div class="big-div ct-shell"><a class="ct-skip" href="#main">Skip to content</a>
<header class="ct-site-header"><a class="logolink" href="/">Suburban Alcoholic Foundation</a>
<nav aria-label="Caretakers"><a href="/caretakers/">Volunteer registration</a><?php if (defined('CT_ADMIN')): ?> <a href="/caretakers/admin/">Waiver records</a><?php endif; ?></nav></header>
<?php if ($ctConfig['environment'] === 'development'): ?><p class="ct-dev no-print">Development prototype — fictional volunteer data only</p><?php endif; ?>
<main id="main" class="container py-4"><h1><?= ct_escape($title) ?></h1>
<?php if (isset($_SESSION['message'])): ?><p class="alert alert-info" role="status"><?= ct_escape($_SESSION['message']) ?></p><?php unset($_SESSION['message']); endif;
}

function ct_footer()
{
    ?></main><footer class="ct-footer"><p>Suburban Alcoholic Foundation · 2809 Northland Drive, Austin, TX 78757</p>
<p><a href="tel:+15124526784">512-452-6784</a> · <a href="mailto:info@safaustin.org">info@safaustin.org</a></p></footer>
<div class="socket text-light text-center py-3">&copy; <?= date('Y') ?> Suburban Alcoholic Foundation</div></div></body></html><?php
}

function ct_hidden_csrf()
{
    ?><input type="hidden" name="csrf" value="<?= ct_escape($_SESSION['csrf']) ?>"><?php
}

function ct_agreement($version)
{
    ?><article class="ct-agreement" aria-label="Complete volunteer agreement"><h2><?= ct_escape($version['title']) ?></h2>
<p>Revision date: <?= ct_escape(ct_revision_date($version['effective_date'])) ?> · Version <?= ct_escape($version['version']) ?></p>
<?php foreach (explode("\n\n", $version['content']) as $paragraph): ?>
<?php if (preg_match('/^[IVX]+\. /', $paragraph)): ?><h3><?= ct_escape($paragraph) ?></h3>
<?php else: ?><p><?= ct_escape($paragraph) ?></p><?php endif; ?>
<?php endforeach; ?></article><?php
}

function ct_record_view($record)
{
    ?><section aria-label="Signed registration"><h2><?= ct_escape($record['first_name'] . ' ' . $record['last_name']) ?></h2>
<dl class="ct-details"><dt>Record</dt><dd><?= ct_escape($record['id']) ?></dd>
<dt>Status</dt><dd><?= $record['is_expired'] ? 'Expired' : 'Active' ?></dd>
<dt>Signed</dt><dd><?= ct_escape(ct_local_time($record['signed_at'])) ?><br>UTC: <?= ct_escape($record['signed_at']) ?></dd>
<dt>Phone</dt><dd><?= ct_escape($record['phone']) ?></dd><dt>Email</dt><dd><?= ct_escape($record['email'] ?? 'Not provided') ?></dd>
<dt>Age confirmation</dt><dd><?= $record['is_adult'] ? 'Confirmed age 18 or older' : 'Not confirmed' ?></dd>
<dt>Emergency contact</dt><dd><?= ct_escape($record['emergency_contact_name']) ?></dd>
<dt>Emergency phone</dt><dd><a class="ct-emergency" href="tel:<?= ct_escape(ct_dial($record['emergency_contact_phone'])) ?>"><?= ct_escape($record['emergency_contact_phone']) ?></a></dd>
<dt>Relationship</dt><dd><?= ct_escape($record['emergency_contact_relationship'] ?? 'Not provided') ?></dd>
<dt>Typed electronic signature</dt><dd class="ct-signature"><?= ct_escape($record['signature']) ?></dd>
<dt>Agreement accepted</dt><dd><?= $record['waiver_accepted'] ? 'Yes' : 'No' ?></dd>
<dt>Acknowledgment</dt><dd><?= ct_escape($record['acknowledgment_text']) ?></dd>
<?php if ($record['is_expired']): ?><dt>Expired</dt><dd><?= ct_escape(ct_local_time($record['expired_at'])) ?> by <?= ct_escape($record['expired_by']) ?></dd><?php endif; ?></dl></section>
<?php ct_agreement($record);
}
