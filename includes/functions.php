<?php
function h($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// All values are passed separately from the SQL statement.
function run($sql, $values = []) {
    global $db;
    $statement = $db->prepare($sql);
    if ($values) {
        $statement->bind_param(str_repeat('s', count($values)), ...$values);
    }
    $statement->execute();
    return $statement;
}
function rows($sql, $values = []) {
    return run($sql, $values)->get_result()->fetch_all(MYSQLI_ASSOC);
}
function one($sql, $values = []) {
    return rows($sql, $values)[0] ?? null;
}
function transaction($work) {
    global $db;
    $db->begin_transaction();
    try {
        $result = $work();
        $db->commit();
        return $result;
    } catch (Throwable $e) {
        $db->rollback();
        throw $e;
    }
}
function flash($message, $type = 'success') {
    $_SESSION['flash'] = [$message, $type];
}
function redirect_to($path) {
    header('Location: ' . BASE . '/' . $path);
    exit;
}
function problem_message($e) {
    if ($e instanceof mysqli_sql_exception) {
        if ($e->getCode() === 1451) return 'This record is used by another record and cannot be deleted or changed.';
        if ($e->getCode() === 1452) return 'A selected related record no longer exists. Refresh the page and try again.';
        if ($e->getCode() === 1062) return 'That record already exists. Check the email or the selected combination.';
        return 'The database could not save this change. Check the entered values and related records.';
    }
    return $e->getMessage();
}
function positive_id($value) {
    if (!is_scalar($value) || !ctype_digit((string) $value) || (int) $value < 1) {
        throw new RuntimeException('Choose a valid record.');
    }
    return (int) $value;
}
function valid_date($value) {
    $date = DateTime::createFromFormat('!Y-m-d', (string) $value);
    return $date && $date->format('Y-m-d') === $value;
}
function money($value) {
    return number_format((float) $value, 2);
}
