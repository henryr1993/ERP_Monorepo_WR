<?php

/**
 * Utilidad de base de datos para los .bat (iniciar.bat / instalar_db.bat).
 * No depende de Laravel ni de mysql.exe: solo PHP + pdo_mysql.
 * Lee la configuracion DB_* de backend/.env (o .env.example si aun no existe .env).
 *
 * Uso:  php scripts/bd.php <comando>
 *   ping     -> exit 0 si el servidor MySQL/MariaDB responde
 *   existe   -> exit 0 si la BD existe Y tiene las tablas del ERP migradas
 *   recrear  -> DROP DATABASE IF EXISTS + CREATE DATABASE (deja la BD vacia)
 *   requisitos-> exit 0 si PHP >= 8.2 y estan las extensiones necesarias (no usa BD)
 *   vacia    -> exit 0 si la BD no existe o no tiene ninguna tabla (seguro para instalar)
 *   activar-extensiones -> activa en php.ini (con copia de respaldo) las extensiones que falten
 *   composer-verificar <phar> <sha256sum> -> valida el SHA-256 de un composer.phar descargado (lo borra si no coincide)
 *   puerto N -> exit 0 si algo esta escuchando en 127.0.0.1:N o [::1]:N (no depende del idioma de Windows)
 *   verificar-> exit 0 si la carga esta completa (tablas, trigger, admin, roles, permisos)
 *   info     -> imprime host/puerto/BD/usuario que se estan usando
 */

const EXIT_OK = 0;
const EXIT_NO = 1;
const EXIT_ERROR = 2;

function leerEnv(string $ruta): array
{
    $vars = [];
    if (! is_file($ruta)) {
        return $vars;
    }
    foreach (file($ruta, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $linea) {
        $linea = trim($linea);
        if ($linea === '' || $linea[0] === '#' || ! str_contains($linea, '=')) {
            continue;
        }
        [$k, $v] = explode('=', $linea, 2);
        $v = trim($v);
        if (strlen($v) >= 2 && ($v[0] === '"' || $v[0] === "'") && substr($v, -1) === $v[0]) {
            $v = substr($v, 1, -1);
        }
        $vars[trim($k)] = $v;
    }

    return $vars;
}

const EXTENSIONES_REQUERIDAS = ['pdo_mysql', 'mbstring', 'openssl', 'fileinfo', 'zip', 'curl'];

if (($argv[1] ?? '') === 'activar-extensiones') {
    $ini = php_ini_loaded_file();
    if ($ini === false) {
        fwrite(STDERR, '  [FALLO] Este PHP ('.PHP_BINARY.") no lee ningun php.ini; no hay nada que activar.\n");
        exit(EXIT_ERROR);
    }
    $faltan = array_values(array_filter(EXTENSIONES_REQUERIDAS, fn (string $e) => ! extension_loaded($e)));
    if (! $faltan) {
        echo "Todas las extensiones requeridas ya estan activas.\n";
        exit(EXIT_OK);
    }
    if (! is_writable($ini)) {
        fwrite(STDERR, "  [FALLO] No se puede escribir en {$ini}. Ejecute este .bat como Administrador (clic derecho) o edite el archivo a mano.\n");
        exit(EXIT_ERROR);
    }
    $txt = file_get_contents($ini);
    if (! is_file($ini.'.erp-backup')) {
        copy($ini, $ini.'.erp-backup');
        echo "Copia de respaldo: {$ini}.erp-backup\n";
    }
    $exit = EXIT_OK;
    foreach ($faltan as $e) {
        $q = preg_quote($e, '/');
        if (preg_match('/^[ \t]*extension[ \t]*=[ \t]*(?:php_)?'.$q.'(?:\.dll)?[ \t]*\r?$/mi', $txt)) {
            fwrite(STDERR, "  [FALLO] '{$e}' ya figura activa en php.ini pero no carga (falta su archivo .dll en la carpeta ext).\n");
            $exit = EXIT_ERROR;
            continue;
        }
        $txt = preg_replace('/^[ \t]*;[ \t]*extension[ \t]*=[ \t]*((?:php_)?'.$q.'(?:\.dll)?)[ \t]*(\r?)$/mi', 'extension=${1}${2}', $txt, 1, $n);
        if ($n === 0) {
            $txt .= (str_contains($txt, "\r\n") ? "\r\n" : "\n").'extension='.$e;
        }
        echo "Activada: extension={$e}\n";
    }
    file_put_contents($ini, $txt);
    exit($exit);
}

if (($argv[1] ?? '') === 'requisitos') {
    $problemas = [];
    if (PHP_VERSION_ID < 80200) {
        $problemas[] = 'Se requiere PHP 8.2 o superior (tiene '.PHP_VERSION.').';
    }
    $faltan = array_values(array_filter(EXTENSIONES_REQUERIDAS, fn (string $e) => ! extension_loaded($e)));
    if ($faltan) {
        $ini = php_ini_loaded_file();
        if ($ini === false) {
            $problemas[] = 'Este PHP ('.PHP_BINARY.') NO esta leyendo ningun php.ini, por eso faltan: '.implode(', ', $faltan).'. '
                .'Es un PHP distinto al de XAMPP: use C:\\xampp\\php\\php.exe (ponga C:\\xampp\\php de primero en el PATH) o instale XAMPP.';
        } else {
            $problemas[] = 'Faltan extensiones PHP: '.implode(', ', $faltan).". Activelas en {$ini} quitando el ';' de 'extension=NOMBRE' y reabra la terminal.";
        }
    }
    foreach ($problemas as $p) {
        fwrite(STDERR, "  [FALLO] {$p}\n");
    }
    if (! $problemas) {
        echo 'PHP '.PHP_VERSION." con las extensiones necesarias.\n";
    }
    exit($problemas ? 1 : 0);
}

if (($argv[1] ?? '') === 'composer-verificar') {
    $phar = $argv[2] ?? '';
    $sumFile = $argv[3] ?? '';
    if (! is_file($phar) || ! is_file($sumFile)) {
        fwrite(STDERR, "  [FALLO] No se descargo composer.phar o su archivo de verificacion.\n");
        @unlink($phar);
        exit(EXIT_NO);
    }
    $esperado = strtolower(preg_match('/\b([0-9a-f]{64})\b/i', (string) file_get_contents($sumFile), $m) ? $m[1] : '');
    $real = hash_file('sha256', $phar);
    if ($esperado === '' || ! hash_equals($esperado, $real) || filesize($phar) < 1000000) {
        fwrite(STDERR, "  [FALLO] El composer.phar descargado NO coincide con su SHA-256 oficial; se descarta por seguridad.\n");
        @unlink($phar);
        exit(EXIT_NO);
    }
    echo "composer.phar verificado (SHA-256 correcto).\n";
    exit(EXIT_OK);
}

if (($argv[1] ?? '') === 'puerto') {
    $n = (int) ($argv[2] ?? 0);
    if ($n < 1 || $n > 65535) {
        fwrite(STDERR, "Uso: php scripts/bd.php puerto <1-65535>\n");
        exit(EXIT_ERROR);
    }
    foreach (['127.0.0.1', '[::1]'] as $dir) {
        $c = @stream_socket_client("tcp://{$dir}:{$n}", $errno, $errstr, 1);
        if ($c) {
            fclose($c);
            exit(EXIT_OK);
        }
    }
    exit(EXIT_NO);
}

$base = dirname(__DIR__);
$env = leerEnv($base.'/.env') ?: leerEnv($base.'/.env.example');

$host = $env['DB_HOST'] ?? '127.0.0.1';
$puerto = (int) ($env['DB_PORT'] ?? 3306);
$bd = $env['DB_DATABASE'] ?? 'erp_modular';
$usuario = $env['DB_USERNAME'] ?? 'root';
$clave = $env['DB_PASSWORD'] ?? '';

if (! preg_match('/^[A-Za-z0-9_]+$/', $bd)) {
    fwrite(STDERR, "ERROR: DB_DATABASE='{$bd}' tiene caracteres no permitidos (solo letras, numeros y _).\n");
    exit(EXIT_ERROR);
}

function conectar(string $host, int $puerto, string $usuario, string $clave, ?string $bd = null): PDO
{
    $dsn = "mysql:host={$host};port={$puerto};charset=utf8mb4".($bd ? ";dbname={$bd}" : '');

    return new PDO($dsn, $usuario, $clave, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_TIMEOUT => 3,
    ]);
}

$comando = $argv[1] ?? '';

try {
    switch ($comando) {
        case 'ping':
            conectar($host, $puerto, $usuario, $clave);
            exit(EXIT_OK);

        case 'existe':
            $pdo = conectar($host, $puerto, $usuario, $clave);
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = ? AND TABLE_NAME IN (?, ?, ?)');
            $stmt->execute([$bd, 'users', 'productos', 'detalle_factura']);
            exit(((int) $stmt->fetchColumn()) === 3 ? EXIT_OK : EXIT_NO);

        case 'vacia':
            $pdo = conectar($host, $puerto, $usuario, $clave);
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = ?');
            $stmt->execute([$bd]);
            exit(((int) $stmt->fetchColumn()) === 0 ? EXIT_OK : EXIT_NO);

        case 'panel-sin-datos':
            // Exit 0 = la tabla del panel existe pero esta vacia (BD anterior al panel): hay que cargar el seeder
            $pdo = conectar($host, $puerto, $usuario, $clave, $bd);
            exit(((int) $pdo->query('SELECT COUNT(*) FROM panel_periodos')->fetchColumn()) === 0 ? EXIT_OK : EXIT_NO);

        case 'recrear':
            $pdo = conectar($host, $puerto, $usuario, $clave);
            $pdo->exec("DROP DATABASE IF EXISTS `{$bd}`");
            $pdo->exec("CREATE DATABASE `{$bd}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            echo "Base de datos '{$bd}' recreada vacia.\n";
            exit(EXIT_OK);

        case 'verificar':
            $pdo = conectar($host, $puerto, $usuario, $clave, $bd);
            $cuenta = fn (string $sql, array $p = []) => (function () use ($pdo, $sql, $p) {
                $st = $pdo->prepare($sql);
                $st->execute($p);

                return (int) $st->fetchColumn();
            })();

            $tablasEsperadas = ['users', 'roles', 'permissions', 'role_user', 'permission_role', 'bodegas',
                'productos', 'stock_por_bodega', 'movimientos_stock', 'facturas', 'detalle_factura', 'personal_access_tokens', 'migrations',
                'panel_periodos', 'panel_kpis', 'panel_series', 'programas', 'programa_kpis', 'proyectos', 'panel_notificaciones', 'auditoria'];
            $marcadores = implode(',', array_fill(0, count($tablasEsperadas), '?'));
            $tablas = $cuenta(
                "SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = ? AND TABLE_NAME IN ($marcadores)",
                array_merge([$bd], $tablasEsperadas)
            );
            $trigger = $cuenta('SELECT COUNT(*) FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA = ? AND TRIGGER_NAME = ?', [$bd, 'trg_after_insert_detalle_factura']);
            $admin = $cuenta('SELECT COUNT(*) FROM users WHERE email = ? AND is_active = 1', ['admin@erp.local']);
            $adminConRol = $cuenta('SELECT COUNT(*) FROM role_user ru JOIN users u ON u.id = ru.user_id JOIN roles r ON r.id = ru.role_id WHERE u.email = ? AND r.nombre = ?', ['admin@erp.local', 'admin']);
            $colsSeg = $cuenta('SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME IN (?, ?, ?)', [$bd, 'users', 'employee_code', 'two_factor_secret', 'two_factor_confirmed_at']);
            $periodos = $cuenta('SELECT COUNT(*) FROM panel_periodos');
            $kpisPanel = $cuenta('SELECT COUNT(*) FROM panel_kpis');
            $programas = $cuenta('SELECT COUNT(*) FROM programas');
            $proyectos = $cuenta('SELECT COUNT(*) FROM proyectos');
            $roles = $cuenta('SELECT COUNT(*) FROM roles');
            $permisos = $cuenta('SELECT COUNT(*) FROM permissions');
            $permisosAdmin = $cuenta('SELECT COUNT(*) FROM permission_role pr JOIN roles r ON r.id = pr.role_id WHERE r.nombre = ?', ['admin']);

            $chequeos = [
                ['Tablas del ERP creadas', $tablas.'/'.count($tablasEsperadas), $tablas === count($tablasEsperadas)],
                ['Columnas de seguridad del login (ID empleado, 2FA)', $colsSeg.'/3', $colsSeg === 3],
                ['Trigger de stock instalado', $trigger.'/1', $trigger === 1],
                ['Usuario admin@erp.local activo', $admin.'/1', $admin === 1],
                ['Admin con rol admin', $adminConRol.'/1', $adminConRol === 1],
                ['Roles base cargados', $roles.' (esperado 5)', $roles === 5],
                ['Permisos cargados', $permisos.' (esperado 12)', $permisos === 12],
                ['Panel: periodos y KPIs cargados', $periodos.' periodos / '.$kpisPanel.' KPIs', $periodos === 3 && $kpisPanel === 18],
                ['Panel: programas y proyectos cargados', $programas.' programas / '.$proyectos.' proyectos', $programas === 11 && $proyectos >= 30],
                ['Rol admin con todos los permisos', $permisosAdmin.'/'.$permisos, $permisos > 0 && $permisosAdmin === $permisos],
            ];
            $todoOk = true;
            foreach ($chequeos as [$nombre, $valor, $ok]) {
                echo sprintf("  [%s] %s: %s\n", $ok ? 'OK' : 'FALLO', $nombre, $valor);
                $todoOk = $todoOk && $ok;
            }
            exit($todoOk ? EXIT_OK : EXIT_NO);

        case 'info':
            echo "Servidor: {$host}:{$puerto}  BD: {$bd}  Usuario: {$usuario}\n";
            exit(EXIT_OK);

        default:
            fwrite(STDERR, "Comando desconocido. Usa: activar-extensiones | composer-verificar | ping | existe | vacia | recrear | verificar | requisitos | puerto N | info\n");
            exit(EXIT_ERROR);
    }
} catch (PDOException $e) {
    // 'ping' y 'existe' son consultas de estado: el .bat decide que hacer con el codigo de salida.
    if ($comando === 'ping' || $comando === 'existe') {
        exit(EXIT_NO);
    }
    // 'vacia' y SQLSTATE 1049 (BD desconocida): equivale a "no existe", o sea "vacia" para instalar.
    if ($comando === 'vacia' && str_contains($e->getMessage(), '1049')) {
        exit(EXIT_OK);
    }
    if ($comando === 'verificar') {
        fwrite(STDERR, 'No se pudo verificar: '.$e->getMessage()."\n");
        exit(EXIT_NO);
    }
    fwrite(STDERR, 'ERROR de base de datos: '.$e->getMessage()."\n");
    exit(EXIT_ERROR);
}
