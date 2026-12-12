<?php
if (!defined('CT_APP')) {
    http_response_code(404);
    exit;
}

function ct_db()
{
    static $connection;
    global $ctRoot;
    if ($connection) {
        return $connection;
    }
    if (!extension_loaded('mysqli')) {
        ct_unavailable('mysqli extension is missing');
    }
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    // Bootstrap already loaded this installation's env.php. Reuse its credentials.
    foreach (array('DB_HOST', 'DB_USERNAME', 'DB_PASSWORD', 'DB_DATABASE') as $name) {
        if (!defined($name)) { throw new RuntimeException('Database configuration unavailable'); }
    }
    require $ctRoot . '/includes/dbconn.php';
    $mysqli->set_charset('utf8mb4');
    $mysqli->query("SET time_zone = '+00:00'");
    $connection = $mysqli;
    return $connection;
}

function ct_query($sql, $parameters = array())
{
    $statement = ct_db()->prepare($sql);
    if ($parameters) {
        $statement->bind_param(str_repeat('s', count($parameters)), ...$parameters);
    }
    $statement->execute();
    return $statement;
}

function ct_rows($sql, $parameters = array())
{
    $statement = ct_query($sql, $parameters);
    // bind_result works without mysqlnd/get_result on shared hosting.
    $metadata = $statement->result_metadata();
    $row = array();
    $references = array();
    foreach ($metadata->fetch_fields() as $field) {
        $row[$field->name] = null;
        $references[] = &$row[$field->name];
    }
    $statement->bind_result(...$references);
    $rows = array();
    while ($statement->fetch()) {
        $copy = array();
        foreach ($row as $key => $value) {
            $copy[$key] = $value;
        }
        $rows[] = $copy;
    }
    $statement->close();
    return $rows;
}

function ct_current_version($lock = false)
{
    global $ctTables;
    $rows = ct_rows('SELECT * FROM `' . $ctTables['versions'] . '` WHERE is_current = 1' . ($lock ? ' LOCK IN SHARE MODE' : ''));
    if (count($rows) !== 1) {
        throw new RuntimeException('Current version unavailable');
    }
    return $rows[0];
}

function ct_record($id)
{
    global $ctTables;
    return ct_rows('SELECT w.*, v.version, v.title, v.content, v.effective_date FROM `' . $ctTables['waivers'] . '` w INNER JOIN `' . $ctTables['versions'] . '` v ON v.id = w.waiver_version_id WHERE w.id = ?', array($id))[0] ?? null;
}
