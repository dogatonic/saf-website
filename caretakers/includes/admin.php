<?php
if (!defined('CT_ADMIN')) {
    http_response_code(404);
    exit;
}

function ct_scope($ids, $returnPath)
{
    $scopes = $_SESSION['selection_scopes'] ?? array();
    $scopes = array_filter($scopes, function ($scope) { return $scope['until'] >= time(); });
    while (count($scopes) >= 20) {
        array_shift($scopes);
    }
    $token = bin2hex(random_bytes(32));
    $scopes[$token] = array('ids' => $ids, 'return' => $returnPath, 'until' => time() + 1800);
    $_SESSION['selection_scopes'] = $scopes;
    return $token;
}

function ct_filters($input)
{
    $search = ct_scalar($input, 'search');
    $status = ct_scalar($input, 'status', 'all');
    $from = ct_scalar($input, 'from');
    $to = ct_scalar($input, 'to');
    if (!is_string($search) || !mb_check_encoding($search, 'UTF-8') || mb_strlen($search, 'UTF-8') > 200
        || preg_match('/[\x00-\x1F\x7F]/', $search) || !in_array($status, array('all', 'active', 'expired'), true)
        || !is_string($from) || !is_string($to)) {
        throw new InvalidArgumentException('Check the search text and status filter.');
    }
    foreach (array($from, $to) as $date) {
        if ($date !== '') {
            ct_date_boundary($date);
        }
    }
    if ($from !== '' && $to !== '' && $from > $to) {
        throw new InvalidArgumentException('The start date must be on or before the end date.');
    }
    return array('search' => trim($search), 'status' => $status, 'from' => $from, 'to' => $to);
}

function ct_filter_sql($filters)
{
    $where = array();
    $parameters = array();
    if ($filters['search'] !== '') {
        $where[] = "(first_name LIKE ? ESCAPE '!' OR last_name LIKE ? ESCAPE '!' OR CONCAT(first_name, ' ', last_name) LIKE ? ESCAPE '!')";
        $pattern = ct_like($filters['search']);
        array_push($parameters, $pattern, $pattern, $pattern);
    }
    if ($filters['status'] !== 'all') {
        $where[] = 'is_expired = ?';
        $parameters[] = $filters['status'] === 'expired' ? 1 : 0;
    }
    if ($filters['from'] !== '') {
        $where[] = 'signed_at >= ?';
        $parameters[] = ct_date_boundary($filters['from']);
    }
    if ($filters['to'] !== '') {
        $where[] = 'signed_at < ?';
        $parameters[] = ct_date_boundary($filters['to'], true);
    }
    return array($where ? ' WHERE ' . implode(' AND ', $where) : '', $parameters);
}
