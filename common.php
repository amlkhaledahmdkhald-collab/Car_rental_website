<?php
session_start();
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$db = new mysqli('localhost', 'root', '', 'car_rental');
$db->set_charset('utf8mb4');
if (!isset($_SESSION['token'])) {
    $_SESSION['token'] = bin2hex(random_bytes(24));
}
$staff = !empty($_SESSION['staff']);
$customer = $_SESSION['customer'] ?? 0;
$message = '';
$results = null;
function h($s) {
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

// Display query results as an HTML table..
function table($data) {
    if (!$data) {
        echo '<p>No results.</p>';
        return;
    }
    echo '<table><tr>';
    foreach (array_keys($data[0]) as $key) {
        echo '<th>' . h($key) . '</th>';
    }
    echo '</tr>';
    foreach ($data as $row) {
        echo '<tr>';
        foreach ($row as $v) {
            echo '<td>' . h($v) . '</td>';
        }
        echo '</tr>';
    }
    echo '</table>';
}
function need($ok, $message) {
    if (!$ok) throw new Exception($message);
}

function field($name, $label, $type = 'text', $required = true) {
    $extra = '';
    if ($type === 'number') {
        $extra = 'step="any" ';
    }
    if ($required) {
        $extra .= 'required';
    }
    echo '<label>' . h($label) . '<input name="' . h($name) . '" type="' . h($type) . '" ' . $extra . '></label>';
}
function startForm() {
    echo '<form method="post"><input type="hidden" name="token" value="' . h($_SESSION['token']) . '">';
}
function endForm($label) {
    echo '<button>' . h($label) . '</button></form>';
}
function offices() {
    echo '<label>Office<select name="office">';
    global $db;
    $result = $db->query('SELECT * FROM office');
    while ($row = $result->fetch_assoc()) echo '<option value="' . h($row['id']) . '">' . h($row['name']) . '</option>';
    echo '</select></label>';
}


// Protect every submitted form against cross-site requests.
function checkForm() {
    need(hash_equals($_SESSION['token'], $_POST['token'] ?? ''), 'Invalid form token.');
}
function statusChange($db, $id, $status) {
    $stmt = $db->prepare('UPDATE car SET status=? WHERE id=?');
    $stmt->bind_param('si', $status, $id);
    $stmt->execute();
    $stmt = $db->prepare('INSERT INTO car_history(car_id,status) VALUES (?,?)');
    $stmt->bind_param('is', $id, $status);
    $stmt->execute();
}

// Hide internal database errors from users.
function errorMessage($error) {
    if ($error instanceof mysqli_sql_exception) {
        return 'Database operation failed. Check your values.';
    }
    return $error->getMessage();
}
