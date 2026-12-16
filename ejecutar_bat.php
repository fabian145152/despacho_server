<?php
// Opcional: Proteger la página
// include_once "../../funciones/funciones.php";
// protegerPagina([0]); 

// Ruta absoluta al archivo .bat
$ruta_bat = "C:\\xampp\\htdocs\\aplicacion_viajes\\app_viajes\\arrancar.bat";

// Verificamos si el archivo existe
if (!file_exists($ruta_bat)) {
    die("❌ Error: No se encontró el archivo .bat en la ruta: " . $ruta_bat);
}

// 🔥 EL TRUCO: Usamos explorer.exe para forzar la apertura de la ventana
// explorer.exe siempre tiene permisos para dibujar en el escritorio
$comando = 'explorer.exe "' . $ruta_bat . '"';

// Ejecutamos
pclose(popen($comando, 'r'));

// Redirigimos de vuelta al menú (o mostramos un mensaje)
echo "<script>
    alert('✅ Servidor de chat iniciado. Revisá la ventana negra en tu pantalla.');
    window.location.href = 'php/inicio_0.php'; 
</script>";
