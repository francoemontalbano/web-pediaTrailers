<?php
require_once __DIR__ . '/base.php';
if (!isset($detailType)) {
    http_response_code(404);
    exit;
}

session_start();
if (($_SESSION['loggedin'] ?? false) !== true) {
    header('Location: login.php');
    exit;
}
$canComment = filter_var($_SESSION['id_usuario'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Ficha | pediaTrailers</title>
  <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
  <link rel="icon" href="../img/Icono.png">
  <link rel="stylesheet" href="../css/pedia.css">
  <link rel="stylesheet" href="../css/ficha.css">
</head>
<body class="pedia-app">
  <?php require __DIR__ . '/navegacion.php'; ?>

  <main class="detail-page" data-media-type="<?= $detailType ?>">
    <section class="detail-hero" aria-labelledby="detail-title">
      <div class="detail-backdrop" aria-hidden="true"></div>
      <div class="detail-hero-content">
        <div class="detail-poster" hidden aria-hidden="true"></div>
        <div class="detail-intro">
          <p class="detail-meta"></p>
          <h1 id="detail-title">Cargando ficha…</h1>
          <div class="detail-facts">
            <p id="detail-score" class="detail-score" hidden></p>
            <ul class="detail-genres" aria-label="Géneros" hidden></ul>
          </div>
          <div class="detail-actions">
            <a id="detail-watch" class="btn btn-primary" href="#trailer" hidden>Ver tráiler</a>
            <div id="favoriteForm"></div>
          </div>
          <div id="detail-error" hidden></div>
        </div>
      </div>
    </section>

    <div class="detail-content" hidden>
      <div class="detail-main">
        <section class="detail-media" id="trailer" aria-labelledby="trailer-title">
          <div class="detail-heading detail-toolbar">
            <h2 id="trailer-title">Tráiler</h2>
            <a id="trailer-youtube" class="btn btn-outline-light" target="_blank" rel="noopener noreferrer" hidden>Ver en YouTube <span aria-hidden="true">↗</span></a>
          </div>
          <div class="detail-trailer"><p role="status">Buscando tráiler…</p></div>
        </section>

        <div class="detail-aside">
          <section aria-labelledby="synopsis-title">
            <h2 id="synopsis-title">Sinopsis</h2>
            <p class="detail-synopsis"></p>
          </section>
          <section class="detail-streaming" aria-labelledby="streaming-title">
            <h2 id="streaming-title">Dónde ver en Argentina</h2>
            <div id="detail-providers" aria-live="polite">Cargando plataformas…</div>
          </section>
        </div>
      </div>

      <section class="detail-section" id="reparto" aria-labelledby="cast-title">
        <div class="detail-heading">
          <h2 id="cast-title">Reparto</h2>
          <div class="detail-scroll-controls" data-scroll-target="detail-cast" hidden>
            <button type="button" aria-label="Reparto anterior" data-scroll="-1">‹</button>
            <button type="button" aria-label="Reparto siguiente" data-scroll="1">›</button>
          </div>
        </div>
        <div id="cast-status" role="status">Cargando reparto…</div>
        <ul id="detail-cast" class="detail-cast" aria-labelledby="cast-title" hidden></ul>
      </section>

      <section class="detail-section" id="imagenes" aria-labelledby="gallery-title">
        <div class="detail-heading"><h2 id="gallery-title">Imágenes</h2></div>
        <div id="gallery-status" role="status">Cargando imágenes…</div>
        <ul id="detail-gallery" class="detail-gallery" aria-labelledby="gallery-title" hidden></ul>
      </section>

      <section class="detail-section" id="comentarios" aria-labelledby="comments-title">
        <div class="detail-heading"><h2 id="comments-title">Comentarios</h2></div>
        <?php if ($canComment): ?>
          <form id="commentForm" class="detail-comment-form">
            <label for="commentText">Escribí un comentario</label>
            <textarea id="commentText" rows="3" maxlength="3000" required></textarea>
            <div class="detail-comment-actions">
              <button type="submit" class="btn btn-primary">Publicar comentario</button>
              <p id="comment-status" role="status"></p>
            </div>
          </form>
        <?php else: ?>
          <p>Para comentar, <a href="cerrarsesion.php">iniciá sesión</a> o <a href="registro.php">creá una cuenta</a>.</p>
        <?php endif; ?>
        <div id="comments-container" class="detail-comments" aria-live="polite">Cargando comentarios…</div>
      </section>
    </div>
  </main>
  <script type="module" src="detalle-ui.js"></script>
</body>
</html>
