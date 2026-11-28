<?php
/**
 * Script de restauración rápida de la base de datos local (navegador o CLI).
 * Uso CLI: php database/restaurar.php
 * Uso Web: http://localhost/PPI_Proyect/database/restaurar.php
 */

$isCli = (PHP_SAPI === 'cli');

if (!$isCli) {
    $remoteAddr = $_SERVER['REMOTE_ADDR'] ?? '';
    $host = $_SERVER['HTTP_HOST'] ?? '';
    $isLocal = in_array($remoteAddr, ['127.0.0.1', '::1'], true)
        || str_starts_with($host, 'localhost')
        || str_starts_with($host, '127.0.0.1');

    if (!$isLocal) {
        http_response_code(403);
        exit('Acceso denegado: este script solo puede ejecutarse en entorno local.');
    }
}

$envPath = dirname(__DIR__) . '/config/env.php';
$sqlPath = __DIR__ . '/restaurar_bd.sql';

if (!file_exists($envPath)) {
    exit("Error: No se encontró config/env.php.\n");
}
if (!file_exists($sqlPath)) {
    exit("Error: No se encontró database/restaurar_bd.sql.\n");
}

require_once $envPath;

function ejecutarRestauracion(string $sqlPath): array
{
    $sql = file_get_contents($sqlPath);
    if ($sql === false || trim($sql) === '') {
        return ['ok' => false, 'mensaje' => 'No se pudo leer database/restaurar_bd.sql o está vacío.'];
    }

    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

    try {
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS);
        $conn->set_charset('utf8mb4');

        $dbName = $conn->real_escape_string(DB_NAME);
        $conn->query("CREATE DATABASE IF NOT EXISTS `{$dbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $conn->select_db(DB_NAME);

        if (!$conn->multi_query($sql)) {
            throw new RuntimeException($conn->error);
        }

        do {
            if ($res = $conn->store_result()) {
                $res->free();
            }
        } while ($conn->more_results() && $conn->next_result());

        $conn->close();
        return ['ok' => true, 'mensaje' => 'Base de datos "' . DB_NAME . '" restaurada correctamente con los datos de prueba.'];
    } catch (Throwable $e) {
        return ['ok' => false, 'mensaje' => 'Error al restaurar: ' . $e->getMessage()];
    }
}

if ($isCli) {
    $resultado = ejecutarRestauracion($sqlPath);
    echo ($resultado['ok'] ? "[OK] " : "[ERROR] ") . $resultado['mensaje'] . PHP_EOL;
    exit($resultado['ok'] ? 0 : 1);
}

$resultado = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['restaurar'])) {
    $resultado = ejecutarRestauracion($sqlPath);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Restaurar Base de Datos — Gavel.net</title>
    <style>
        body { font-family: system-ui, -apple-system, sans-serif; background: #f4f6f8; color: #1f2937; margin: 0; padding: 2rem; }
        .card { max-width: 560px; margin: 2rem auto; background: #fff; border-radius: 10px; padding: 2rem; box-shadow: 0 4px 14px rgba(0,0,0,.08); }
        h1 { margin-top: 0; font-size: 1.4rem; }
        .info { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 1rem; margin: 1rem 0; font-size: .92rem; }
        .alert { padding: .9rem 1rem; border-radius: 8px; margin: 1rem 0; font-weight: 500; }
        .alert-ok { background: #ecfdf5; color: #065f46; border: 1px solid #a7f3d0; }
        .alert-err { background: #fef2f2; color: #991b1b; border: 1px solid #fecaca; }
        button { background: #2563eb; color: #fff; border: 0; padding: .75rem 1.25rem; border-radius: 8px; font-size: 1rem; cursor: pointer; font-weight: 600; }
        button:hover { background: #1d4ed8; }
        code { background: #e2e8f0; padding: .15rem .35rem; border-radius: 4px; font-size: .88rem; }
        a.back { display: inline-block; margin-top: 1rem; color: #2563eb; text-decoration: none; font-size: .92rem; }
    </style>
</head>
<body>
    <div class="card">
        <h1>Restaurar Base de Datos Local</h1>
        <p>Este asistente crea (si no existe) y restaura la base de datos <code><?= htmlspecialchars(DB_NAME) ?></code> usando <code>database/restaurar_bd.sql</code>.</p>

        <?php if ($resultado !== null): ?>
            <div class="alert <?= $resultado['ok'] ? 'alert-ok' : 'alert-err' ?>">
                <?= htmlspecialchars($resultado['mensaje']) ?>
            </div>
        <?php endif; ?>

        <div class="info">
            <strong>Cuentas demo incluidas</strong> (contraseña: <code>Gavel123!</code>):
            <ul>
                <li>Admin: <code>admin@gavel.local</code> (<code>admin_demo</code>)</li>
                <li>Moderador: <code>moderador@gavel.local</code> (<code>moderador_demo</code>)</li>
                <li>Usuario: <code>usuario@gavel.local</code> (<code>usuario_demo</code>)</li>
            </ul>
        </div>

        <form method="post">
            <button type="submit" name="restaurar" value="1" onclick="return confirm('Esto eliminará y recreará todas las tablas de <?= htmlspecialchars(DB_NAME) ?>. ¿Continuar?');">
                Restaurar Base de Datos
            </button>
        </form>

        <a class="back" href="../index.php">← Volver al inicio</a>
    </div>
</body>
</html>
