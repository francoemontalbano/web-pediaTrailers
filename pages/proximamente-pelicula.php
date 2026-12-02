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
  <title>Estrenos | pediaTrailers</title>
  <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
  <link rel="icon" href="../img/Icono.png">
  <link rel="stylesheet" href="../css/pedia.css">
</head>
<body class="pedia-app">
<?php require __DIR__ . '/navegacion.php'; ?>
<main class="home-shell collection-page">
  <h1>Estrenos de cine en Argentina</h1>
  <p>Fechas informadas por TMDB. La cartelera y las funciones dependen de cada cine.</p>
  <section aria-labelledby="releases-title">
    <h2 id="releases-title" class="sr-only">Estrenos recientes</h2>
    <div class="release-toolbar">
      <div class="catalog-filters" role="group" aria-label="Período de estrenos">
        <button type="button" data-type="recent" aria-pressed="true">Recientes</button>
        <button type="button" data-type="upcoming" aria-pressed="false">Próximos</button>
      </div>
      <div class="release-week-controls">
        <button id="releases-prev" class="btn btn-outline-light" type="button" aria-label="Semana anterior">‹</button>
        <label for="releases-week" class="sr-only">Semana</label>
        <select id="releases-week"></select>
        <button id="releases-next" class="btn btn-outline-light" type="button" aria-label="Semana siguiente">›</button>
      </div>
    </div>
    <div id="releases-status" class="catalog-status" role="status">Cargando estrenos…</div>
    <div id="releases-results" class="poster-grid"></div>
    <button id="releases-more" class="btn btn-outline-light" type="button" hidden>Cargar más</button>
  </section>
</main>
<script type="module" src="proximamente-pelicula.js"></script>
</body>
</html>
