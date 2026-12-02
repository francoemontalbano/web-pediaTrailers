<?php
require_once __DIR__ . "/base.php";
session_start();
if (($_SESSION['loggedin'] ?? false) !== true) {
    header('Location: login.php');
    exit;
}

$userId = filter_var($_SESSION['id_usuario'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$types = [
    'movie' => ['label' => 'Películas', 'table' => 'favoritos', 'column' => 'id_pelicula_api', 'detail' => 'detalle-pelicula.php'],
    'tv' => ['label' => 'Series', 'table' => 'favoritos_series', 'column' => 'id_serie_api', 'detail' => 'detalle-serie.php'],
];
$filter = $_GET['tipo'] ?? 'all';
if (!is_string($filter) || !isset($types[$filter])) {
    $filter = 'all';
}
$page = filter_input(INPUT_GET, 'pagina', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 1;
$pageSize = 8;
$search = is_string($_GET['buscar'] ?? null) ? mb_substr(trim($_GET['buscar']), 0, 120) : '';
$sort = ($_GET['orden'] ?? null) === 'titulo' ? 'titulo' : 'recientes';
$params = ['tipo' => $filter, 'buscar' => $search, 'orden' => $sort];
$libraryUrl = static function (array $overrides = []) use ($params) {
    return 'misfavoritos.php?' . http_build_query(array_replace($params, $overrides));
};
$items = ['movie' => [], 'tv' => []];
$removed = $_SESSION['favorite_removed'] ?? false;
unset($_SESSION['favorite_removed']);
if ($userId) {
    $_SESSION['favorite_token'] ??= bin2hex(random_bytes(32));
}
$token = $_SESSION['favorite_token'] ?? '';
session_write_close();

if ($userId) {
    $conn = new mysqli('127.0.0.1', 'root', '', PEDIA_DB_NAME);
    $conn->set_charset('utf8mb4');
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $mediaId = filter_input(INPUT_POST, 'mediaId', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $type = $_POST['mediaType'] ?? '';
        $submittedToken = $_POST['token'] ?? '';
        if (!$mediaId || !is_string($type) || !isset($types[$type]) ||
            !is_string($submittedToken) || !hash_equals($token, $submittedToken)) {
            http_response_code(400);
            exit('Solicitud inválida');
        }
        $source = $types[$type];
        $stmt = $conn->prepare("DELETE FROM {$source['table']} WHERE id_usuario = ? AND {$source['column']} = ?");
        $stmt->bind_param('ii', $userId, $mediaId);
        $stmt->execute();
        session_start();
        $_SESSION['favorite_removed'] = $stmt->affected_rows > 0;
        session_write_close();
        header('Location: ' . $libraryUrl(['pagina' => $page]), true, 303);
        exit;
    }

    foreach ($types as $type => $source) {
        $stmt = $conn->prepare("SELECT id, {$source['column']} AS media_id, genero, titulo, anio, poster, guardado_en FROM {$source['table']} WHERE id_usuario = ? ORDER BY id DESC");
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $items[$type] = array_map(static function ($item) use ($type) {
            return $item + ['type' => $type];
        }, $stmt->get_result()->fetch_all(MYSQLI_ASSOC));
        $stmt->close();
    }
}

function favoriteSortKey($title)
{
    return strtr(mb_strtolower($title), ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n~']);
}

$library = $filter === 'all' ? array_merge($items['movie'], $items['tv']) : $items[$filter];
if ($search !== '') {
    $needle = favoriteSortKey($search);
    $library = array_values(array_filter($library, static function ($item) use ($needle) {
        return str_contains(favoriteSortKey($item['titulo'] ?? ''), $needle);
    }));
}
if ($sort === 'titulo') {
    usort($library, static function ($a, $b) {
        return (empty($a['titulo']) <=> empty($b['titulo']))
            ?: strnatcmp(favoriteSortKey($a['titulo'] ?? ''), favoriteSortKey($b['titulo'] ?? ''));
    });
} else {
    usort($library, static function ($a, $b) {
        return strcmp($b['guardado_en'] ?? '', $a['guardado_en'] ?? '')
            ?: ($a['type'] === $b['type'] ? $b['id'] <=> $a['id'] : strcmp($a['type'], $b['type']));
    });
}
$total = count($library);
$pageCount = max(1, (int) ceil($total / $pageSize));
$page = min($page, $pageCount);
$offset = ($page - 1) * $pageSize;
$visible = array_slice($library, $offset, $pageSize);

function favoriteGenre($item)
{
    return trim($item['genero'] ?? '') ?: 'Sin género';
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Favoritos | pediaTrailers</title>
  <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
  <link rel="icon" href="../img/Icono.png">
  <link rel="stylesheet" href="../css/pedia.css">
</head>
<body class="pedia-app">
<?php require __DIR__ . '/navegacion.php'; ?>

<main class="home-shell collection-page">
  <h1>Mis favoritos</h1>
  <?php if (!$userId): ?>
    <section class="catalog-status">
      <h2>Guardá tus películas y series</h2>
      <p>Iniciá sesión para crear tu lista y encontrar tus títulos favoritos en un solo lugar.</p>
      <a class="btn btn-primary" href="cerrarsesion.php">Iniciar sesión</a>
      <a class="btn btn-outline-light" href="registro.php">Crear cuenta</a>
    </section>
  <?php else: ?>
    <?php if ($removed): ?><p class="catalog-status" role="status">Quitaste un título de tu lista.</p><?php endif; ?>
    <nav class="library-filters" aria-label="Filtrar favoritos">
      <?php foreach (['all' => 'Todos', 'movie' => 'Películas', 'tv' => 'Series'] as $type => $label): ?>
        <?php $count = $type === 'all' ? count($items['movie']) + count($items['tv']) : count($items[$type]); ?>
        <a href="<?= htmlspecialchars($libraryUrl(['tipo' => $type])) ?>"<?= $type === $filter ? ' aria-current="page"' : '' ?>><?= $label ?> <span><?= $count ?></span></a>
      <?php endforeach; ?>
    </nav>
    <form class="library-tools" action="misfavoritos.php" method="get" role="search" aria-label="Buscar en favoritos">
      <input type="hidden" name="tipo" value="<?= $filter ?>">
      <label>Buscar en mi lista
        <input type="search" name="buscar" value="<?= htmlspecialchars($search) ?>" maxlength="120" placeholder="Nombre de la película o serie">
      </label>
      <label>Ordenar por
        <select name="orden">
          <option value="recientes"<?= $sort === 'recientes' ? ' selected' : '' ?>>Últimos guardados</option>
          <option value="titulo"<?= $sort === 'titulo' ? ' selected' : '' ?>>Título (A–Z)</option>
        </select>
      </label>
      <button class="btn btn-outline-light" type="submit">Aplicar</button>
      <?php if ($search !== ''): ?><a href="<?= htmlspecialchars($libraryUrl(['buscar' => ''])) ?>">Limpiar búsqueda</a><?php endif; ?>
    </form>

    <?php if (!$visible): ?>
      <?php if ($search !== ''): ?>
        <p class="catalog-status">No hay coincidencias para «<?= htmlspecialchars($search) ?>».</p>
      <?php else: ?>
        <p class="catalog-status">Todavía no guardaste <?= $filter === 'all' ? 'ningún título' : strtolower($types[$filter]['label']) ?>. <a href="generos.php">Explorá el catálogo</a>.</p>
      <?php endif; ?>
    <?php else: ?>
      <div class="poster-grid library-grid">
        <?php foreach ($visible as $item): ?>
          <?php $mediaId = (int) $item['media_id']; $type = $item['type']; ?>
          <article class="library-card" data-favorite-type="<?= $type ?>" data-favorite-id="<?= $mediaId ?>"<?= empty($item['titulo']) ? ' data-needs-metadata' : '' ?>>
            <a class="poster-card" href="<?= $types[$type]['detail'] ?>?id=<?= $mediaId ?>">
              <div class="poster-cover">
                <?php if (preg_match('~^/[a-zA-Z0-9_.-]{1,240}$~D', $item['poster'] ?? '')): ?>
                  <img src="https://image.tmdb.org/t/p/w342<?= htmlspecialchars($item['poster']) ?>" alt="" loading="lazy">
                <?php endif; ?>
              </div>
              <strong><?= htmlspecialchars($item['titulo'] ?? "Título guardado #$mediaId") ?></strong>
              <span class="favorite-meta"><?= $type === 'movie' ? 'Película' : 'Serie' ?><?= $item['anio'] ? ' · ' . (int) $item['anio'] : '' ?></span>
            </a>
            <form class="library-form" method="post" action="<?= htmlspecialchars($libraryUrl(['pagina' => $page])) ?>">
              <input type="hidden" name="mediaId" value="<?= $mediaId ?>">
              <input type="hidden" name="mediaType" value="<?= $type ?>">
              <input type="hidden" name="token" value="<?= $token ?>">
              <button class="btn btn-outline-light library-remove" type="submit">Quitar</button>
            </form>
          </article>
        <?php endforeach; ?>
      </div>
      <?php if ($pageCount > 1): ?>
        <nav class="library-pagination" aria-label="Páginas de favoritos">
          <?php if ($page > 1): ?><a class="btn btn-outline-light" href="<?= htmlspecialchars($libraryUrl(['pagina' => $page - 1])) ?>">Anterior</a><?php endif; ?>
          <span><?= $offset + 1 ?>–<?= $offset + count($visible) ?> de <?= $total ?></span>
          <?php if ($page < $pageCount): ?><a class="btn btn-outline-light" href="<?= htmlspecialchars($libraryUrl(['pagina' => $page + 1])) ?>">Siguiente</a><?php endif; ?>
        </nav>
      <?php endif; ?>
      <?php
      $genres = array_count_values(array_map('favoriteGenre', $library));
      arsort($genres);
      ?>
      <details class="library-genres">
        <summary>Resumen por género</summary>
        <ul>
          <?php foreach ($genres as $genre => $count): ?>
            <li><span><?= htmlspecialchars($genre) ?></span><strong><?= $count ?> · <?= round($count * 100 / $total) ?> %</strong></li>
          <?php endforeach; ?>
        </ul>
      </details>
    <?php endif; ?>
  <?php endif; ?>
</main>
<?php if ($userId): ?><script type="module" src="misfavoritos.js"></script><?php endif; ?>
</body>
</html>
