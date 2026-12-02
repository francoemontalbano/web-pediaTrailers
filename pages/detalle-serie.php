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
<html>

<head>
  <meta charset="UTF-8">
  <title>Detalle de la serie</title>
  <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
  <link rel="stylesheet" href="../css/estilos-detalle.css">
  <link rel="stylesheet" href="../css/comentarios.css">
  <link rel="icon" href="../img/Icono.png">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="stylesheet" href="../css/pedia.css">
</head>

<body class="pedia-app">
  <?php require __DIR__ . "/navegacion.php"; ?>

  <main class="home-shell detail-page">
    <section class="detail-hero">
      <div class="detail-intro">
        <h1>Cargando ficha…</h1>
        <p class="detail-meta"></p>
        <p class="detail-synopsis"></p>
        <p class="detail-genres"></p>
        <div id="favoriteForm"></div>
      </div>
      <div class="detail-media"><div class="detail-trailer" aria-label="Tráiler"><p>Cargando tráiler…</p></div><p class="detail-trailer-links" hidden></p></div>
    </section>

  <div class="container section">
    <div class="row">
      <div class="col-md-12">
        <h2>Plataformas:</h2>
        <p id="series-platforms"></p>
        <div id="no-series-platforms-message" style="display: none;">No se encontraron plataformas de transmisión.</div>
      </div>
    </div>
  </div>


  <div class="container section">
    <div class="row">
      <div class="col-md-12">
        <h2>Reparto:</h2>
        <div id="series-cast" class="row"></div>
      </div>
    </div>
  </div>

  <div class="container section">
    <div class="row">
      <div class="col-md-12">
        <h2>Imágenes:</h2>
        <div id="series-images" class="row"></div>
      </div>
    </div>
  </div>

  <div class="container section">
    <div class="row">
      <div class="col-md-12">
        <h2>Comentarios:</h2>
        <div id="comments-container"></div>
        <form id="commentForm">
          <textarea id="commentText" placeholder="Añade un comentario..." rows="4" required></textarea>
          <button type="submit">Comentar</button>
        </form>
      </div>
    </div>
  </div>

  </main>
  <script type="module" src="detalle-serie.js"></script>
  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/popper.js/1.16.0/umd/popper.min.js"></script>
  <script src="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@10"></script>
</body>

</html>