<?php
require_once __DIR__ . '/base.php';
header('Content-Type: application/json; charset=utf-8');

$mediaId = filter_input(INPUT_GET, 'mediaId', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$type = $_GET['type'] ?? null;
$queries = [
    'movie' => ['comentarios_peliculas', 'id_pelicula_api'],
    'tv' => ['comentarios_series', 'id_serie_api'],
];
if (!$mediaId || ($type !== null && (!is_string($type) || !isset($queries[$type])))) {
    http_response_code(400);
    echo '[]';
    exit;
}

$db = pediaDatabase();
$comments = [];
foreach ($type === null ? $queries : [$queries[$type]] as [$table, $column]) {
    $rows = $db->execute_query("SELECT c.id, c.id_usuario, u.nombre_usuario, c.fecha, c.comentario
        FROM $table c LEFT JOIN usuarios u ON c.id_usuario = u.id
        WHERE c.$column = ? ORDER BY c.fecha DESC, c.id DESC", [$mediaId]);
    $comments = array_merge($comments, $rows->fetch_all(MYSQLI_ASSOC));
}
echo json_encode($comments, JSON_INVALID_UTF8_SUBSTITUTE);
