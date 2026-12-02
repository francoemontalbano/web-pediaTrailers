<?php
require_once __DIR__ . "/base.php";
session_start();

// Verifico si el usuario ha iniciado sesión
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header('Location: login.php');
    exit;
}

// Verifico si existe la cookie de usuario invitado
if (isset($_COOKIE[PEDIA_GUEST_COOKIE])) {
    // Si es usuario invitado, mostrar el botón con el texto adecuado
    $cerrarSesionTexto = 'Cerrar sesión de Invitado e Iniciar sesión';
    $cerrarSesionEnlace = 'login.php'; 
} else {
    // Si no es usuario invitado, mostrar el botón con el texto estándar
    $cerrarSesionTexto = 'Cerrar Sesión';
    $cerrarSesionEnlace = 'cerrarsesion.php';
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Resultados</title>
  <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
  <link rel="icon" href="../img/Icono.png">
  <script src="detalle-serie.js"></script>
  <link rel="stylesheet" href="../css/pedia.css">
</head>
<body class="pedia-app">
<?php require __DIR__ . "/navegacion.php"; ?>
<main class="home-shell search-page">
  <h1>Resultados de búsqueda</h1>
  <?php
  $searchTerm = is_string($_GET['searchTerm'] ?? null) ? trim($_GET['searchTerm']) : '';
  if ($searchTerm !== ''):
      $apiKey = '5f4e3a08b9be2e852b443b4cb14f45f7';
      $url = 'https://api.themoviedb.org/3/search/multi?' . http_build_query([
          'api_key' => $apiKey,
          'query' => $searchTerm,
          'language' => 'es-ES',
      ]);
      $context = stream_context_create(['http' => ['timeout' => 4]]);
      $response = @file_get_contents($url, false, $context);
      $data = $response !== false ? json_decode($response, true) : null;
      $results = array_filter($data['results'] ?? [], static function ($item) {
          return in_array($item['media_type'] ?? '', ['movie', 'tv'], true);
      });
  ?>
    <p>Resultados para <strong><?= htmlspecialchars($searchTerm, ENT_QUOTES, 'UTF-8') ?></strong></p>
    <?php if (!is_array($data)): ?>
      <p class="catalog-status" role="status">No pudimos cargar los resultados.
        <a class="btn btn-outline-light" href="?<?= htmlspecialchars(http_build_query(['searchTerm' => $searchTerm]), ENT_QUOTES, 'UTF-8') ?>">Reintentar</a>
      </p>
    <?php elseif (!$results): ?>
      <p class="catalog-status" role="status">No se encontraron películas ni series.</p>
    <?php else: ?>
      <div class="poster-grid">
        <?php foreach ($results as $item):
            $isMovie = $item['media_type'] === 'movie';
            $url = ($isMovie ? 'detalle-pelicula.php' : 'detalle-serie.php') . '?id=' . (int) $item['id'];
            $title = $item['title'] ?? $item['name'] ?? '';
        ?>
          <article class="save-card" data-save-item="<?= htmlspecialchars(json_encode(array_intersect_key($item, array_flip(['id', 'media_type', 'title', 'name', 'poster_path', 'release_date', 'first_air_date', 'genre_ids']))), ENT_QUOTES, 'UTF-8') ?>">
          <a class="poster-card" href="<?= $url ?>">
            <div class="poster-cover">
              <?php if (!empty($item['poster_path'])): ?>
                <img src="https://image.tmdb.org/t/p/w342<?= htmlspecialchars($item['poster_path'], ENT_QUOTES, 'UTF-8') ?>" alt="" loading="lazy">
              <?php endif; ?>
            </div>
            <strong><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></strong>
            <span><?= $isMovie ? 'Película' : 'Serie' ?></span>
          </a>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  <?php else: ?>
    <p>Buscá una película o serie desde la barra de búsqueda.</p>
  <?php endif; ?>
</main>
<script type="module" src="guardar.js"></script>
</body>
</html>
