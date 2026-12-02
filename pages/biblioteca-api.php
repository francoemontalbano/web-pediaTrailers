<?php
require_once __DIR__ . "/base.php";
session_start();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function favoriteResponse($data, $status = 200)
{
    http_response_code($status);
    echo json_encode($data, JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

$userId = filter_var($_SESSION['id_usuario'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (($_SESSION['loggedin'] ?? false) !== true || !$userId) {
    favoriteResponse(['enabled' => false], $_SERVER['REQUEST_METHOD'] === 'GET' ? 200 : 403);
}

$tables = ['movie' => ['favoritos', 'id_pelicula_api'], 'tv' => ['favoritos_series', 'id_serie_api']];
$db = new mysqli('127.0.0.1', 'root', '', PEDIA_DB_NAME);
$db->set_charset('utf8mb4');
$_SESSION['favorite_token'] ??= bin2hex(random_bytes(32));
$token = $_SESSION['favorite_token'];

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $saved = [];
    foreach ($tables as $type => [$table, $column]) {
        $rows = $db->execute_query("SELECT $column FROM $table WHERE id_usuario = ?", [$userId]);
        $saved[$type] = array_map('intval', array_column($rows->fetch_all(MYSQLI_NUM), 0));
    }
    favoriteResponse(['enabled' => true, 'token' => $token, 'saved' => $saved]);
}

$input = json_decode(file_get_contents('php://input'), true);
$type = $input['type'] ?? '';
$id = filter_var($input['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 2147483647]]);
$submittedToken = $input['token'] ?? '';
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$id || !is_string($type) || !isset($tables[$type]) ||
    !is_string($submittedToken) || !hash_equals($token, $submittedToken)) {
    favoriteResponse(['message' => 'Solicitud inválida.'], 400);
}

[$table, $column] = $tables[$type];
$key = $type . ':' . $id;
$action = $input['action'] ?? '';
if ($action === 'remove') {
    $db->begin_transaction();
    $db->execute_query('SELECT id FROM usuarios WHERE id = ? FOR UPDATE', [$userId]);
    $row = $db->execute_query("SELECT id, titulo, anio, poster, genero, guardado_en FROM $table WHERE id_usuario = ? AND $column = ? ORDER BY id DESC LIMIT 1", [$userId, $id])->fetch_assoc();
    if ($row) {
        $db->execute_query("DELETE FROM $table WHERE id_usuario = ? AND $column = ?", [$userId, $id]);
    }
    $db->commit();
    if ($row) $_SESSION['favorite_undo'] = ['key' => $key, 'row' => $row, 'expires' => time() + 120];
    favoriteResponse(['saved' => false, 'undo' => (bool) $row]);
}

if ($action === 'undo') {
    $undo = $_SESSION['favorite_undo'] ?? [];
    if (($undo['key'] ?? null) !== $key || ($undo['expires'] ?? 0) < time()) {
        favoriteResponse(['message' => 'Ya no se puede deshacer este cambio.'], 409);
    }
    $row = $undo['row'];
    $db->begin_transaction();
    $db->execute_query('SELECT id FROM usuarios WHERE id = ? FOR UPDATE', [$userId]);
    $db->execute_query("INSERT INTO $table (id, id_usuario, $column, titulo, anio, poster, genero, guardado_en)
        SELECT ?, ?, ?, ?, ?, ?, ?, ? WHERE NOT EXISTS (SELECT 1 FROM $table WHERE id_usuario = ? AND $column = ?)",
        [$row['id'], $userId, $id, $row['titulo'], $row['anio'], $row['poster'], $row['genero'], $row['guardado_en'], $userId, $id]);
    $db->commit();
    unset($_SESSION['favorite_undo']);
    favoriteResponse(['saved' => true]);
}

if ($action !== 'save' && $action !== 'metadata') {
    favoriteResponse(['message' => 'Acción inválida.'], 400);
}

$title = is_string($input['title'] ?? null) ? mb_substr(trim($input['title']), 0, 255) : '';
if ($title === '') {
    favoriteResponse(['message' => 'El título todavía no está disponible.'], 400);
}
$year = filter_var($input['year'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1800, 'max_range' => 9999]]) ?: null;
$poster = $input['poster'] ?? null;
$poster = is_string($poster) && preg_match('~^/[a-zA-Z0-9_.-]{1,240}$~D', $poster) ? $poster : null;
$genre = is_string($input['genre'] ?? null) ? (mb_substr(trim($input['genre']), 0, 255) ?: null) : null;

if ($action === 'save') {
    $db->begin_transaction();
    $db->execute_query('SELECT id FROM usuarios WHERE id = ? FOR UPDATE', [$userId]);
    $db->execute_query("INSERT INTO $table (id_usuario, $column, titulo, anio, poster, genero)
        SELECT ?, ?, ?, ?, ?, ? WHERE NOT EXISTS (SELECT 1 FROM $table WHERE id_usuario = ? AND $column = ?)",
        [$userId, $id, $title, $year, $poster, $genre, $userId, $id]);
    $db->commit();
}
$db->execute_query("UPDATE $table SET titulo = COALESCE(titulo, ?), anio = COALESCE(anio, ?),
    poster = COALESCE(poster, ?), genero = COALESCE(genero, ?) WHERE id_usuario = ? AND $column = ?",
    [$title, $year, $poster, $genre, $userId, $id]);
favoriteResponse(['saved' => true]);
