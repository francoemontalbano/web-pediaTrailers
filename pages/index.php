<?php
require_once __DIR__ . "/base.php";
session_start();

// Verifico si el usuario ha iniciado sesión
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
  header('Location: login.php');
  exit;
}

?>

<!DOCTYPE html>
<html lang="es">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>PediaTrailers</title>
  <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
  <link rel="icon" href="../img/Icono.png">
  <link rel="stylesheet" href="../css/pedia.css">
</head>

<body class="pedia-app">
  <?php require __DIR__ . "/navegacion.php"; ?>

  <main class="home-shell">
    <section class="feature" aria-labelledby="featured-title">
      <img class="feature-art" id="featured-art" src="../img/cine-portada.jpg" alt="" fetchpriority="high">
      <div class="feature-copy">
        <p class="feature-kicker">En portada</p>
        <h1 id="featured-title">Tu próxima función</h1>
        <p class="feature-meta" id="featured-meta" hidden></p>
        <p class="feature-summary" id="featured-summary">Descubrí películas y series, mirá sus tráilers y guardá tus favoritas.</p>
        <div class="feature-actions">
          <a id="featured-link" class="btn btn-primary" href="#tendencias">Explorar tendencias</a>
          <a class="btn btn-outline-light" href="generos.php">Explorar géneros</a>
        </div>
      </div>
    </section>
    <section class="trending" id="tendencias" aria-labelledby="trending-title">
      <div class="shelf-heading">
        <h2 id="trending-title">Tendencias de hoy</h2>
        <div class="catalog-filters" role="group" aria-label="Filtrar tendencias">
          <button type="button" data-filter="all" aria-pressed="true">Todo</button>
          <button type="button" data-filter="movie" aria-pressed="false">Películas</button>
          <button type="button" data-filter="tv" aria-pressed="false">Series</button>
        </div>
      </div>
      <div class="catalog-status" id="catalog-status" role="status">Cargando tendencias…</div>
      <div class="poster-grid" id="movie-posters"></div>
    </section>
  </main>
  <script type="module" src="carousel.js"></script>
  <footer class="pedia-footer"><strong>pediaTrailers</strong><span>Datos e imágenes de TMDB</span></footer>
</body>

</html>
