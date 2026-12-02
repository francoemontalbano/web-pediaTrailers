[CmdletBinding()]
param(
    [string]$XamppRoot = 'C:\xampp',
    [ValidateRange(1, 65535)]
    [int]$Port = 8000,
    [ValidatePattern('\A[a-zA-Z0-9_]{1,64}\z')]
    [string]$Database = 'pelispedialogin',
    [switch]$NoBrowser
)

$ErrorActionPreference = 'Stop'

function Test-LocalPort([int]$Number) {
    $client = [System.Net.Sockets.TcpClient]::new()
    try {
        $client.Connect('127.0.0.1', $Number)
        return $true
    } catch [System.Net.Sockets.SocketException] {
        return $false
    } finally {
        $client.Dispose()
    }
}

function Get-AppPage {
    try {
        Invoke-WebRequest -UseBasicParsing -Uri $url -TimeoutSec 2
    } catch {
        return $null
    }
}

$xampp = (Resolve-Path -LiteralPath $XamppRoot -ErrorAction SilentlyContinue).Path
if (!$xampp) {
    throw "No encontré XAMPP en $XamppRoot. Instalalo o indicá la carpeta con -XamppRoot."
}
$php = Join-Path $xampp 'php\php.exe'
$phpIni = Join-Path $xampp 'php\php.ini'
$mysql = Join-Path $xampp 'mysql\bin\mysql.exe'
$mysqlServer = Join-Path $xampp 'mysql\bin\mysqld.exe'
$mysqlIni = Join-Path $xampp 'mysql\bin\my.ini'
$schema = Join-Path $PSScriptRoot 'pelispedialogin.sql'
foreach ($file in @($php, $phpIni, $mysql, $mysqlServer, $mysqlIni, $schema)) {
    if (!(Test-Path -LiteralPath $file -PathType Leaf)) {
        throw "Falta este archivo para iniciar pediaTrailers: $file"
    }
}
& $php -c $phpIni -r 'exit(extension_loaded(''mysqli'') && extension_loaded(''mbstring'') && extension_loaded(''curl'') ? 0 : 1);'
if ($LASTEXITCODE -ne 0) {
    throw 'Activá las extensiones mysqli, mbstring y curl en el php.ini de XAMPP.'
}

$url = "http://127.0.0.1:$Port/pages/login.php"
$startup = [System.Threading.Mutex]::new($false, 'Local\pediaTrailersStartup')
$locked = $false

try {
    try {
        $locked = $startup.WaitOne([TimeSpan]::FromSeconds(45))
    } catch [System.Threading.AbandonedMutexException] {
        $locked = $true
    }
    if (!$locked) { throw 'Otro inicio de pediaTrailers todavía está en curso.' }

    if (Test-LocalPort $Port) {
        $response = Get-AppPage
        if (!$response -or !$response.Content.Contains('pediaTrailers') -or
            !$response.Content.Contains('iniciar_sesion_invitado')) {
            throw "El puerto $Port ya está en uso. Elegí otro con -Port."
        }
        Write-Host 'pediaTrailers ya está en marcha en ese puerto.'
    } else {
        if (!(Test-LocalPort 3306)) {
            Start-Process -FilePath $mysqlServer -ArgumentList ('--defaults-file="' + $mysqlIni + '"'), '--standalone', '--bind-address=127.0.0.1' -WorkingDirectory $xampp -WindowStyle Hidden
            for ($attempt = 0; $attempt -lt 20 -and !(Test-LocalPort 3306); $attempt++) {
                Start-Sleep -Milliseconds 500
            }
        }

        $mysqlArgs = @('--host=127.0.0.1', '--port=3306', '--user=root', '--skip-password', '--default-character-set=utf8mb4')
        & $mysql @mysqlArgs -e ('CREATE DATABASE IF NOT EXISTS `{0}` CHARACTER SET utf8mb4' -f $Database)
        if ($LASTEXITCODE -ne 0) {
            throw 'No pude conectarme a MariaDB con la configuración local de XAMPP.'
        }
        $tables = & $mysql @mysqlArgs --batch --skip-column-names $Database -e 'SHOW TABLES'
        if ($LASTEXITCODE -ne 0) { throw 'No se pudieron consultar las tablas.' }

        if (!$tables) {
            $import = Start-Process -FilePath $mysql -ArgumentList ($mysqlArgs + $Database) -RedirectStandardInput $schema -NoNewWindow -PassThru -Wait
            if ($import.ExitCode -ne 0) { throw "Falló la importación de $Database." }
            Write-Host "Base $Database preparada."
        } else {
            $requiredTables = & $mysql @mysqlArgs --batch --skip-column-names $Database -e "SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND (TABLE_NAME IN ('usuarios','favoritos','favoritos_series','comentarios_peliculas','comentarios_series') OR HEX(TABLE_NAME) = '636F6E7472617365C3B16173')"
            if ($LASTEXITCODE -ne 0 -or $requiredTables -ne '6') {
                throw "La base $Database ya contiene tablas y le faltan algunas para pediaTrailers. Usá una base nueva con -Database o revisá la instalación."
            }
            Write-Host "Usando la base existente $Database."
        }

        $settings = @{
            PEDIA_DB_NAME = $Database
            PEDIA_DB_HOST = '127.0.0.1'
            PEDIA_DB_PORT = '3306'
            PEDIA_DB_USER = 'root'
            PEDIA_DB_PASSWORD = ''
        }
        $originalSettings = @{}
        foreach ($name in $settings.Keys) {
            $originalSettings[$name] = [Environment]::GetEnvironmentVariable($name, 'Process')
        }
        try {
            foreach ($name in $settings.Keys) {
                [Environment]::SetEnvironmentVariable($name, $settings[$name], 'Process')
            }
            $server = Start-Process -FilePath $php -ArgumentList '-c', ('"' + $phpIni + '"'), '-S', "127.0.0.1:$Port" -WorkingDirectory $PSScriptRoot -WindowStyle Hidden -PassThru
        } finally {
            foreach ($name in $settings.Keys) {
                [Environment]::SetEnvironmentVariable($name, $originalSettings[$name], 'Process')
            }
        }

        $response = $null
        for ($attempt = 0; $attempt -lt 12 -and !$server.HasExited -and !$response; $attempt++) {
            $response = Get-AppPage
            if (!$response) { Start-Sleep -Milliseconds 250 }
        }
        if (!$response -or !$response.Content.Contains('iniciar_sesion_invitado')) {
            if (!$server.HasExited) { Stop-Process -Id $server.Id }
            throw 'El servidor de PHP no pudo abrir pediaTrailers. Revisá el puerto y la conexión a MariaDB.'
        }
    }
} finally {
    if ($locked) { $startup.ReleaseMutex() }
    $startup.Dispose()
}

Write-Host $url
if (!$NoBrowser) { Start-Process $url }
