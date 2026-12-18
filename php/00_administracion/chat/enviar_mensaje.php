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
    echo json_encode(['ok' => false, 'error' => 'Error de conexión']);
    exit;
}

$emisor_id   = isset($_POST['emisor_id']) ? (int)$_POST['emisor_id'] : 0;
$receptor_id = isset($_POST['receptor_id']) ? (int)$_POST['receptor_id'] : 0;
$mensaje     = isset($_POST['mensaje']) ? trim($_POST['mensaje']) : '';

if ($emisor_id === 0 || $receptor_id === 0 || $mensaje === '') {
    echo json_encode(['ok' => false, 'error' => 'Datos incompletos']);
    exit;
}

try {
    $sql = "INSERT INTO mensajes (emisor_id, receptor_id, mensaje, leido) VALUES (:emisor, :receptor, :mensaje, 0)";
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(':emisor', $emisor_id, PDO::PARAM_INT);
    $stmt->bindParam(':receptor', $receptor_id, PDO::PARAM_INT);
    $stmt->bindParam(':mensaje', $mensaje, PDO::PARAM_STR);
    $stmt->execute();

    $id_mensaje = $pdo->lastInsertId();

    echo json_encode([
        'ok' => true,
        'id_mensaje' => $id_mensaje,
        'fecha' => date('Y-m-d H:i:s')
    ]);
} catch (Exception $e) {
    echo json_encode(['ok' => false, 'error' => 'Error al guardar: ' . $e->getMessage()]);
}
