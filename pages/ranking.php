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
  <title>Ranking | pediaTrailers</title>
  <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
  <link rel="icon" href="../img/Icono.png">
  <link rel="stylesheet" href="../css/pedia.css">
</head>
<body class="pedia-app">
<?php require __DIR__ . '/navegacion.php'; ?>
<main class="home-shell collection-page">
  <h1>Ranking</h1>
  <p>Los 10 títulos mejor valorados según TMDB. La puntuación se muestra sobre 10.</p>
  <div class="catalog-filters collection-filters" role="group" aria-label="Tipo de ranking">
    <button type="button" data-type="movie" aria-pressed="true">Películas</button>
    <button type="button" data-type="tv" aria-pressed="false">Series</button>
  </div>
  <section aria-labelledby="ranking-title">
    <h2 id="ranking-title">Top 10 de películas</h2>
    <div id="ranking-status" class="catalog-status" role="status">Cargando ranking…</div>
    <ol id="ranking-list" class="ranking-list"></ol>
  </section>
</main>
<script type="module" src="ranking.js"></script>
</body>
</html>
