<?php
require_once __DIR__ . "/base.php";
$currentPage = basename($_SERVER['SCRIPT_NAME']);
$navigation = [
    'index.php' => 'Inicio',
    'proximamente-pelicula.php' => 'Estrenos',
    'ranking.php' => 'Ranking',
    'generos.php' => 'Géneros',
    'misfavoritos.php' => 'Favoritos',
];
$sessionLabel = isset($_COOKIE[PEDIA_GUEST_COOKIE]) ? 'Iniciar sesión' : 'Cerrar sesión';
?>
<header class="pedia-header">
  <nav class="pedia-nav" aria-label="Navegación principal">
    <a class="pedia-brand" href="index.php"><span class="brand-mark" aria-hidden="true"></span>pedia<span>Trailers</span></a>
    <div class="pedia-links">
      <?php foreach ($navigation as $path => $label): ?>
        <a href="<?= $path ?>"<?= $currentPage === $path ? ' aria-current="page"' : '' ?>><?= $label ?></a>
      <?php endforeach; ?>
    </div>
    <form class="pedia-search" action="resultados.php" method="get" role="search">
      <input type="search" name="searchTerm" placeholder="Buscar películas y series" aria-label="Buscar películas y series" required>
      <button type="submit" aria-label="Buscar"><span class="search-icon" aria-hidden="true"></span></button>
      <div class="search-suggestions" id="search-suggestions" hidden></div>
    </form>
    <a class="pedia-session" href="cerrarsesion.php"><?= $sessionLabel ?></a>
  </nav>
</header>
<script type="module" src="sugerencias.js"></script>
