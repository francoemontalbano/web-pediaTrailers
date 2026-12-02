<?php
require_once __DIR__ . "/base.php";
$conn = pediaDatabase();

// Proceso el formulario de registro
if ($_SERVER["REQUEST_METHOD"] == "POST") {
  $username = is_string($_POST["username"] ?? null) ? $_POST["username"] : "";
  $password = is_string($_POST["password"] ?? null) ? $_POST["password"] : "";
  $password_confirmation = is_string($_POST["password_confirmation"] ?? null) ? $_POST["password_confirmation"] : "";

  // Valido los campos del formulario
  if ($username === "" || $password === "" || $password_confirmation === "") {
    $error_message = "Por favor complete todos los campos.";
  } elseif ($password !== $password_confirmation) {
    $error_message = "Las contraseñas no coinciden.";
  } elseif (strlen($password) < 6 || !preg_match("/[0-9]/", $password)) {
    $error_message = "La contraseña debe tener al menos 6 caracteres y al menos 1 número.";
  } elseif (strlen($username) < 6) {
    $error_message = "El nombre de usuario debe tener mínimo 6 caracteres.";
  } elseif (!preg_match("/^[a-zA-Z]+$/", $username)) {
    $error_message = "El nombre de usuario solo puede contener letras.";
  } else {
    // Verifico que el nombre de usuario no exista en la base de datos
    $check_user_query = "SELECT * FROM usuarios WHERE nombre_usuario=?";
    $stmt = $conn->prepare($check_user_query);
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $user_result = $stmt->get_result();
    if ($user_result->num_rows > 0) {
      $error_message = "El nombre de usuario ya existe.";
    } else {
      // Inserto el nuevo usuario en la tabla "usuarios"
      $insert_user_query = "INSERT INTO usuarios (nombre_usuario) VALUES (?)";
      $stmt = $conn->prepare($insert_user_query);
      $stmt->bind_param("s", $username);
      if ($stmt->execute() === TRUE) {
        // Obtengo el ID del usuario recién creado
        $id_usuario = $stmt->insert_id;

        // Inserto la contraseña del usuario en la tabla "contraseñas"
        $insert_password_query = "INSERT INTO contraseñas (id_usuario, contraseña) VALUES (?, ?)";
        $stmt = $conn->prepare($insert_password_query);
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $stmt->bind_param("is", $id_usuario, $hashed_password);
        if ($stmt->execute() === TRUE) {
          $registered = true;
        } else {
          $error_message = "Error al registrar al usuario.";
        }
      } else {
        $error_message = "Error al registrar al usuario.";
      }
    }
  }
}

// Muestro el formulario de registro
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8" />
  <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
  <link rel="icon" href="../img/Icono.png">
  <title>Crear cuenta | pediaTrailers</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="stylesheet" href="../css/pedia.css">
</head>
<body class="pedia-auth">
  <main class="auth-stage">
    <div class="auth-visual" aria-hidden="true">
      <img src="../img/cine-portada.jpg" alt="" fetchpriority="high">
    </div>
    <section class="auth-panel" aria-labelledby="register-title">
      <a class="pedia-brand auth-brand" href="login.php"><span class="brand-mark" aria-hidden="true"></span>pedia<span>Trailers</span></a>
      <?php if (!empty($registered)): ?>
        <h1 id="register-title">Cuenta creada</h1>
        <p id="registro-exitoso" class="auth-intro" role="status">Ya podés iniciar sesión con tu usuario y contraseña.</p>
        <a class="btn btn-primary auth-submit" href="login.php">Iniciar sesión</a>
      <?php else: ?>
        <h1 id="register-title">Crear cuenta</h1>
        <p class="auth-intro">Armá tu lista de favoritos y comentá tus películas y series.</p>
        <form method="post" action="registro.php">
          <?php if (isset($error_message)): ?>
            <p class="auth-error" role="alert"><?= htmlspecialchars($error_message) ?></p>
          <?php endif; ?>
          <div class="auth-fields">
            <div>
              <label for="auth-user">Usuario</label>
              <input id="auth-user" type="text" name="username" autocomplete="username" value="<?= htmlspecialchars($username ?? '') ?>" aria-describedby="user-hint" required>
              <small class="auth-hint" id="user-hint">Al menos 6 letras.</small>
            </div>
            <div>
              <label for="auth-password">Contraseña</label>
              <div class="auth-password">
                <input id="auth-password" type="password" name="password" autocomplete="new-password" aria-describedby="password-hint" required>
                <button type="button" data-password-toggle aria-controls="auth-password" hidden>Mostrar</button>
              </div>
              <small class="auth-hint" id="password-hint">Al menos 6 caracteres y un número.</small>
            </div>
            <div>
              <label for="auth-password-confirmation">Repetir contraseña</label>
              <div class="auth-password">
                <input id="auth-password-confirmation" type="password" name="password_confirmation" autocomplete="new-password" required>
                <button type="button" data-password-toggle aria-controls="auth-password-confirmation" hidden>Mostrar</button>
              </div>
            </div>
          </div>
          <button class="btn btn-primary auth-submit" type="submit">Crear cuenta</button>
        </form>
        <p class="auth-switch">¿Ya tenés cuenta? <a href="login.php">Iniciá sesión</a></p>
      <?php endif; ?>
    </section>
  </main>
  <script src="contrasenas.js" defer></script>
</body>
</html>
