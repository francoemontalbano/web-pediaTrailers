<?php
require_once __DIR__ . "/base.php";
session_start();
if (($_SESSION['loggedin'] ?? false) !== true) {
    header('Location: login.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Géneros | pediaTrailers</title>
  <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
  <link rel="icon" href="../img/Icono.png">
  <link rel="stylesheet" href="../css/pedia.css">
</head>
<body class="pedia-app">
<?php require __DIR__ . '/navegacion.php'; ?>
<main class="home-shell collection-page">
  <h1>Explorar por género</h1>
  <div class="genre-controls">
    <div class="catalog-filters collection-filters" role="group" aria-label="Tipo de contenido">
      <button type="button" data-type="movie" aria-pressed="true">Películas</button>
      <button type="button" data-type="tv" aria-pressed="false">Series</button>
    </div>
    <label>Género
      <select id="genre-select" disabled></select>
    </label>
    <label>Ordenar por
      <select id="genre-sort">
        <option value="popularity.desc">Popularidad</option>
        <option value="vote_average.desc">Puntuación</option>
        <option value="date">Más recientes</option>
      </select>
    </label>
  </div>
  <section aria-labelledby="genre-title">
    <h2 id="genre-title">Películas</h2>
    <div id="genre-status" role="status" class="catalog-status">Cargando géneros…</div>
    <div id="genre-results" class="poster-grid"></div>
    <button id="genre-more" class="btn btn-outline-light" type="button" hidden>Cargar más</button>
  </section>
</main>
<script type="module" src="generos.js"></script>
</body>
</html>
