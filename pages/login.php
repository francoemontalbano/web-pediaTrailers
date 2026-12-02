<?php
require_once __DIR__ . "/base.php";

session_start();
$_SESSION = [];
if (isset($_COOKIE[PEDIA_GUEST_COOKIE])) {
    setcookie(PEDIA_GUEST_COOKIE, '', time() - 3600, '/');
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["iniciar_sesion_invitado"])) {
    session_regenerate_id(true);
    $guestId = uniqid('guest_', true);
    $_SESSION = ['id_usuario' => $guestId, 'loggedin' => true];
    setcookie(PEDIA_GUEST_COOKIE, $guestId, time() + 3600, '/');
    header("Location: index.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $username = is_string($_POST["username"] ?? null) ? $_POST["username"] : "";
    $password = is_string($_POST["password"] ?? null) ? $_POST["password"] : "";

    if ($username === "" || $password === "") {
        $error_message = "Por favor complete todos los campos.";
    } else {
        $conn = pediaDatabase();
        $stmt = $conn->prepare("SELECT usuarios.id, contraseñas.contraseña FROM usuarios INNER JOIN contraseñas ON usuarios.id = contraseñas.id_usuario WHERE usuarios.nombre_usuario = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();

        if (!$user) {
            $error_message = "El nombre de usuario no existe.";
        } elseif (!password_verify($password, $user["contraseña"])) {
            $error_message = "La contraseña es incorrecta.";
        } else {
            session_regenerate_id(true);
            $_SESSION = ['id_usuario' => $user["id"], 'loggedin' => true];
            header("Location: index.php");
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8" />
  <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
  <link rel="icon" href="../img/Icono.png">
  <title>Iniciar sesión | pediaTrailers</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="stylesheet" href="../css/pedia.css">
</head>
<body class="pedia-auth">
  <main class="auth-stage">
    <div class="auth-visual" aria-hidden="true">
      <img src="../img/cine-portada.jpg" alt="" fetchpriority="high">
    </div>
    <section class="auth-panel" aria-labelledby="login-title">
      <a class="pedia-brand auth-brand" href="login.php"><span class="brand-mark" aria-hidden="true"></span>pedia<span>Trailers</span></a>
      <h1 id="login-title">Iniciar sesión</h1>
      <p class="auth-intro">Guardá tus películas y series favoritas en un solo lugar.</p>
      <form method="post" action="login.php">
        <?php if (isset($error_message)) { ?>
          <p class="auth-error" role="alert"><?= htmlspecialchars($error_message) ?></p>
        <?php } ?>
        <div class="auth-fields">
          <label for="auth-user">Usuario
            <input id="auth-user" type="text" name="username" autocomplete="username" value="<?= htmlspecialchars($username ?? '') ?>" required>
          </label>
          <div>
            <label for="auth-password">Contraseña</label>
            <div class="auth-password">
              <input id="auth-password" type="password" name="password" autocomplete="current-password" required>
              <button type="button" data-password-toggle aria-controls="auth-password" hidden>Mostrar</button>
            </div>
          </div>
        </div>
        <button class="btn btn-primary auth-submit" type="submit">Ingresar</button>
        <div class="auth-divider" aria-hidden="true"><span>o</span></div>
        <button type="submit" class="btn btn-outline-light auth-guest" name="iniciar_sesion_invitado" formnovalidate>Continuar como invitado</button>
      </form>
      <p class="auth-switch">¿Primera vez? <a href="registro.php">Creá una cuenta</a></p>
    </section>
  </main>
  <script src="contrasenas.js" defer></script>
</body>
</html>
