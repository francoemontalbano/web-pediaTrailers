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
  <title>Iniciar sesión</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="stylesheet" href="../css/pedia.css">
</head>
<body class="pedia-auth">
  <main class="auth-layout"><div class="auth-art" aria-hidden="true"></div><div class="auth-content">
    <div class="auth-card"><a class="pedia-brand" href="login.php"><span class="brand-mark" aria-hidden="true"></span>pedia<span>Trailers</span></a>
    <form method="post" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>">
        <h1>Iniciar sesión</h1>
        <?php if (isset($error_message)) { ?>
          <script>
            window.addEventListener('DOMContentLoaded', function() {
              $('#errorModal').modal('show');
            });
          </script>
        <?php } ?>
        <label for="auth-user">Usuario</label><input id="auth-user" type="text" name="username" autocomplete="username">
        <label for="auth-password">Contraseña</label><input id="auth-password" type="password" name="password" autocomplete="current-password">
        <button class="btn btn-primary auth-submit" type="submit">Iniciar sesión</button>
        <button type="submit" class="btn btn-outline-light auth-guest" name="iniciar_sesion_invitado">Continuar como invitado</button>
        <p>¿No tienes una cuenta? <a href="registro.php" class="guest-link">Regístrate aquí</a></p>
      </form>
    </div>
  </div>

  </main>
  <div class="modal fade" id="errorModal" tabindex="-1" role="dialog" aria-labelledby="errorModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="errorModalLabel">Error de inicio de sesión</h5>
          <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>
        <div class="modal-body">
          <?php echo $error_message; ?>
        </div>
      </div>
    </div>
  </div>

  <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/popper.js/1.16.0/umd/popper.min.js"></script>
  <script src="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>

</body>
</html>
