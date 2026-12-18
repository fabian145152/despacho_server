<?php
header('Content-Type: application/json; charset=utf-8');

$host = 'localhost';
$db   = 'app_viajes';
$user = 'root';
$pass = 'belgrado';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    echo json_encode(['ok' => false, 'mensajes' => []]);
    exit;
}

$mi_id       = isset($_GET['mi_id']) ? (int)$_GET['mi_id'] : 0;
$otro_id     = isset($_GET['otro_id']) ? (int)$_GET['otro_id'] : 0;
$ultimo_id   = isset($_GET['ultimo_id']) ? (int)$_GET['ultimo_id'] : 0;
$marcar_leido = isset($_GET['marcar_leido']) && $_GET['marcar_leido'] == '1';

if ($mi_id === 0 || $otro_id === 0) {
    echo json_encode(['ok' => false, 'mensajes' => []]);
    exit;
}

try {
    // Buscamos mensajes nuevos entre ambos
    $sql = "SELECT id, emisor_id, receptor_id, mensaje, leido, fecha
            FROM mensajes
            WHERE ((emisor_id = :mi AND receptor_id = :otro)
                OR (emisor_id = :otro AND receptor_id = :mi))
              AND id > :ultimo
            ORDER BY id ASC";

    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(':mi', $mi_id, PDO::PARAM_INT);
    $stmt->bindParam(':otro', $otro_id, PDO::PARAM_INT);
    $stmt->bindParam(':ultimo', $ultimo_id, PDO::PARAM_INT);
    $stmt->execute();
    $mensajes = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Si nos piden marcar como leído, actualizamos los mensajes que el otro me envió
    if ($marcar_leido) {
        $sqlLeido = "UPDATE mensajes
                     SET leido = 1
                     WHERE emisor_id = :otro AND receptor_id = :mi AND leido = 0";
        $stmtLeido = $pdo->prepare($sqlLeido);
        $stmtLeido->bindParam(':otro', $otro_id, PDO::PARAM_INT);
        $stmtLeido->bindParam(':mi', $mi_id, PDO::PARAM_INT);
        $stmtLeido->execute();
    }

    echo json_encode([
        'ok' => true,
        'mensajes' => $mensajes
    ]);
} catch (Exception $e) {
    echo json_encode(['ok' => false, 'mensajes' => [], 'error' => $e->getMessage()]);
}
