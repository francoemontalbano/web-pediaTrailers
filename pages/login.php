<?php
require_once __DIR__ . "/base.php";
$servername = "127.0.0.1";
$username = "root";
$password = "";
$dbname = PEDIA_DB_NAME;
$conn = new mysqli($servername, $username, $password, $dbname);


if (isset($_COOKIE[PEDIA_GUEST_COOKIE])) {
  setcookie(PEDIA_GUEST_COOKIE, '', time() - 3600, '/');
}

// Iniciar sesión solo si no hay una sesión iniciada
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Limpiar y destruir la sesión al cargar la página de inicio de sesión
session_unset();
session_destroy();

// Proceso el formulario de inicio de sesión
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = $_POST["username"];
    $password = $_POST["password"];

    // Valido los campos del formulario
    if (empty($username) || empty($password)) {
        $error_message = "Por favor complete todos los campos.";
    } else {
        // Busco el nombre de usuario en la base de datos
        $check_user_query = "SELECT usuarios.id, contraseñas.contraseña FROM usuarios INNER JOIN contraseñas ON usuarios.id = contraseñas.id_usuario WHERE usuarios.nombre_usuario=?";
        $stmt = $conn->prepare($check_user_query);
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $user_result = $stmt->get_result();
        if ($user_result->num_rows == 0) {
            $error_message = "El nombre de usuario no existe.";
        } else {
            // Verifico la contraseña del usuario
            $user_row = $user_result->fetch_assoc();
            if (password_verify($password, $user_row["contraseña"])) {
                // Limpio cualquier sesión existente antes de iniciar una nueva
                session_unset();
                session_destroy();
                session_start();

                // Elimino la cookie de usuario invitado si existe
                if (isset($_COOKIE[PEDIA_GUEST_COOKIE])) {
                    unset($_COOKIE[PEDIA_GUEST_COOKIE]);
                    setcookie(PEDIA_GUEST_COOKIE, null, -1, '/');
                }

                // Iniciar sesión y redirigir al inicio
                $_SESSION["id_usuario"] = $user_row["id"];
                $_SESSION["loggedin"] = true; // Variable para verificar inicio de sesión
                header("Location: index.php");
                exit();
            } else {
                $error_message = "La contraseña es incorrecta.";
            }
        }
    }
}

// Manejo el inicio de sesión como invitado
if (isset($_POST["iniciar_sesion_invitado"])) {
    // Limpio cualquier sesión existente antes de iniciar una nueva
    session_unset();
    session_destroy();
    session_start();

    // Eliminar la cookie de usuario invitado si existe
    if (isset($_COOKIE[PEDIA_GUEST_COOKIE])) {
        unset($_COOKIE[PEDIA_GUEST_COOKIE]);
        setcookie(PEDIA_GUEST_COOKIE, null, -1, '/');
    }

    // Genero un identificador unico para el usuario invitado
    $usuario_invitado_id = uniqid('guest_', true);

    // Iniciar sesión como invitado
    $_SESSION["id_usuario"] = $usuario_invitado_id;
    $_SESSION["loggedin"] = true; // Variable para verificar inicio de sesión

    // Establezco la cookie con el identificador del usuario invitado
    setcookie(PEDIA_GUEST_COOKIE, $usuario_invitado_id, time() + 3600, "/");

    // Redirigir al inicio
    header("Location: index.php");
    exit();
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
