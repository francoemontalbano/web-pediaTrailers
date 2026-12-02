<?php
// Ejecutar contra una instalación de prueba con una base descartable.
$base = rtrim(getenv('PEDIA_TEST_URL') ?: 'http://127.0.0.1:8000/pages', '/');

function browser(): CurlHandle
{
    $client = curl_init();
    curl_setopt_array($client, [
        CURLOPT_COOKIEFILE => '',
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 3,
        CURLOPT_TIMEOUT => 8,
    ]);
    return $client;
}

function request(CurlHandle $client, string $path, ?array $body = null, bool $json = false): array
{
    global $base;
    curl_setopt($client, CURLOPT_URL, "$base/$path");
    curl_setopt($client, CURLOPT_HTTPHEADER, $json ? ['Content-Type: application/json'] : []);
    if ($body === null) {
        curl_setopt($client, CURLOPT_HTTPGET, true);
    } else {
        curl_setopt($client, CURLOPT_POST, true);
        curl_setopt($client, CURLOPT_POSTFIELDS, $json ? json_encode($body, JSON_THROW_ON_ERROR) : http_build_query($body));
    }
    $content = curl_exec($client);
    if ($content === false) {
        throw new RuntimeException("Falló la conexión a $path: " . curl_error($client));
    }
    return [curl_getinfo($client, CURLINFO_RESPONSE_CODE), $content, curl_getinfo($client, CURLINFO_REDIRECT_URL)];
}

function check(bool $condition, string $message): void
{
    if (!$condition) throw new RuntimeException($message);
}

function api(CurlHandle $client, ?array $body = null, int $expectedStatus = 200): array
{
    [$status, $response] = request($client, 'biblioteca-api.php', $body, true);
    check($status === $expectedStatus, "La biblioteca devolvió HTTP $status en lugar de $expectedStatus");
    return json_decode($response, true, 512, JSON_THROW_ON_ERROR);
}

$guest = browser();
[$status, , $location] = request($guest, 'index.php');
check($status === 302 && str_ends_with($location, '/login.php'), 'La portada debe pedir iniciar sesión');
[$status, , $location] = request($guest, 'login.php', ['iniciar_sesion_invitado' => '1', 'username' => '', 'password' => '']);
check($status === 302 && str_ends_with($location, '/index.php'), 'El acceso como invitado debe abrir la portada');
[$status, $page] = request($guest, 'index.php');
check($status === 200 && str_contains($page, 'movie-posters'), 'La portada del invitado debe responder');
check(api($guest)['enabled'] === false, 'El invitado no debe tener biblioteca propia');
api($guest, ['action' => 'save', 'type' => 'movie', 'id' => 603], 403);
echo "Acceso como invitado correcto\n";

$user = browser();
$username = 'Prueba' . strtr(bin2hex(random_bytes(8)), '0123456789', 'ghijklmnop');
$password = bin2hex(random_bytes(10)) . '5';
$credentials = ['username' => $username, 'password' => $password];
[$status, $form] = request($user, 'registro.php');
check($status === 200 && str_contains($form, 'name="password_confirmation"'), 'El registro debe mostrar la confirmación de contraseña');

[$status, $page] = request($user, 'registro.php', $credentials + ['password_confirmation' => $password . 'x']);
check($status === 200 && str_contains($page, 'Las contraseñas no coinciden.'), 'El registro debe rechazar contraseñas distintas');
[$status, $page] = request($user, 'registro.php', $credentials);
check($status === 200 && str_contains($page, 'Por favor complete todos los campos.'), 'El registro debe rechazar la confirmación vacía');

[$status, $page] = request($user, 'registro.php', $credentials + ['password_confirmation' => $password]);
check($status === 200 && str_contains($page, "$('#successModal').modal('show')"), 'El registro debe aceptar contraseñas iguales');
[$status, , $location] = request($user, 'login.php', $credentials);
check($status === 302 && str_ends_with($location, '/index.php'), 'La cuenta nueva debe poder iniciar sesión');
echo "Registro e inicio de sesión correctos\n";

$state = api($user);
check($state['enabled'] && $state['saved'] === ['movie' => [], 'tv' => []], 'La cuenta nueva debe empezar sin favoritos');
foreach (['movie' => [603, 'Matrix'], 'tv' => [1396, 'Breaking Bad']] as $type => [$id, $title]) {
    $item = ['type' => $type, 'id' => $id, 'token' => $state['token']];
    $save = $item + ['action' => 'save', 'title' => $title];
    check(api($user, $save)['saved'] === true, "No se pudo guardar $title");
    api($user, $save);
    check(api($user)['saved'][$type] === [$id], "Guardar dos veces no debe duplicar $title");
    $removed = api($user, $item + ['action' => 'remove']);
    check($removed['saved'] === false && $removed['undo'] === true && api($user)['saved'][$type] === [], "No se pudo quitar $title");
    check(api($user, $item + ['action' => 'undo'])['saved'] === true && api($user)['saved'][$type] === [$id], "No se pudo restaurar $title");
}
[$status, $page] = request($user, 'misfavoritos.php?buscar=Matrix');
check($status === 200 && str_contains($page, '>Matrix</strong>') && !str_contains($page, '>Breaking Bad</strong>'), 'La búsqueda de favoritos debe filtrar por título');
echo "Guardar, quitar, deshacer y buscar favoritos funcionan\n";
