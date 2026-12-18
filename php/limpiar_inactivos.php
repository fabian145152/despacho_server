<?php
include_once "../funciones/funciones.php";

$pdo = conexion();
$limpiados = limpiar_choferes_inactivos($pdo, 90);
echo date('Y-m-d H:i:s') . " - Limpiados: $limpiados\n";
