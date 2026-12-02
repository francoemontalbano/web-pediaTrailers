<?php
define('PEDIA_DB_NAME', getenv('PEDIA_DB_NAME') ?: 'pelispedialogin');
if (PEDIA_DB_NAME === 'pelispedialogin') {
    define('PEDIA_GUEST_COOKIE', 'usuario_invitado');
} else {
    $suffix = substr(hash('sha256', PEDIA_DB_NAME), 0, 12);
    session_name('PEDIA' . $suffix);
    define('PEDIA_GUEST_COOKIE', 'usuario_invitado_' . $suffix);
    unset($suffix);
}
