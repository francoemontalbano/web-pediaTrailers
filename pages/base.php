<?php
define('PEDIA_DB_NAME', getenv('PEDIA_DB_NAME') ?: 'pelispedialogin');

function pediaDatabase(): mysqli
{
    $password = getenv('PEDIA_DB_PASSWORD');
    $db = new mysqli(
        getenv('PEDIA_DB_HOST') ?: '127.0.0.1',
        getenv('PEDIA_DB_USER') ?: 'root',
        $password === false ? '' : $password,
        PEDIA_DB_NAME,
        (int) (getenv('PEDIA_DB_PORT') ?: 3306)
    );
    $db->set_charset('utf8mb4');
    return $db;
}

if (PEDIA_DB_NAME === 'pelispedialogin') {
    define('PEDIA_GUEST_COOKIE', 'usuario_invitado');
} else {
    $suffix = substr(hash('sha256', PEDIA_DB_NAME), 0, 12);
    session_name('PEDIA' . $suffix);
    define('PEDIA_GUEST_COOKIE', 'usuario_invitado_' . $suffix);
    unset($suffix);
}
