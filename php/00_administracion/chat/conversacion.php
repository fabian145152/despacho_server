<?php
include_once "../../../funciones/funciones.php";

protegerPagina([0, 1]);

$id_usuario = $_SESSION['id_usuario'];
$nombre_operador = $_SESSION['nom_apellido'] ?? 'Operador';

$movil_chofer = isset($_GET['movil']) ? $_GET['movil'] : '0';
$nombre_chofer = isset($_GET['nombre']) ? $_GET['nombre'] : 'Chofer Desconocido';

if ($movil_chofer == '0') {
    die("Error: No se seleccionó un móvil válido para chatear. Volvé al listado y hacé clic en 'Chatear' en un viaje específico.");
}
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chat - Móvil <?php echo $movil_chofer; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            background: #e5ddd5;
            height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .chat-container {
            width: 100%;
            max-width: 500px;
            height: 90vh;
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }

        .chat-header {
            background: #075e54;
            color: white;
            padding: 15px;
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .chat-header i {
            font-size: 20px;
        }

        .chat-header .info h3 {
            font-size: 16px;
            margin-bottom: 2px;
        }

        .chat-header .info p {
            font-size: 12px;
            color: #d1d1d1;
        }

        .chat-messages {
            flex: 1;
            padding: 20px;
            overflow-y: auto;
            background-image: url('https://user-images.githubusercontent.com/15075759/28719144-86dc0f70-73b1-11e7-911d-60d70fcded21.png');
            background-size: cover;
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .message {
            max-width: 75%;
            padding: 10px 14px;
            border-radius: 8px;
            font-size: 14px;
            position: relative;
            word-wrap: break-word;
            display: flex;
            align-items: flex-end;
            gap: 5px;
        }

        .message.mio {
            align-self: flex-end;
            background: #dcf8c6;
            border-top-right-radius: 0;
        }

        .message.otro {
            align-self: flex-start;
            background: #fff;
            border-top-left-radius: 0;
        }

        .tildes {
            font-size: 12px;
            margin-bottom: 2px;
        }

        .tilde-gris {
            color: #999;
        }

        .tilde-azul {
            color: #34B7F1;
        }

        .chat-input {
            background: #f0f0f0;
            padding: 10px;
            display: flex;
            gap: 10px;
        }

        .chat-input input {
            flex: 1;
            padding: 12px;
            border: none;
            border-radius: 20px;
            outline: none;
            font-size: 14px;
        }

        .chat-input button {
            background: #075e54;
            color: white;
            border: none;
            width: 45px;
            height: 45px;
            border-radius: 50%;
            cursor: pointer;
            transition: 0.2s;
        }

        .chat-input button:hover {
            background: #128c7e;
        }
    </style>
</head>

<body>

    <div class="chat-container">
        <div class="chat-header">
            <a href="index.php" style="color: white; text-decoration: none;"><i class="fas fa-arrow-left"></i></a>
            <div class="info">
                <h3>Móvil <?php echo htmlspecialchars($movil_chofer); ?> - <?php echo htmlspecialchars($nombre_chofer); ?></h3>
                <p id="estado-conexion">Conectando...</p>
            </div>
        </div>

        <div class="chat-messages" id="chat-messages"></div>

        <div class="chat-input">
            <input type="text" id="mensaje-input" placeholder="Escribí un mensaje..." autocomplete="off">
            <button onclick="enviarMensaje()"><i class="fas fa-paper-plane"></i></button>
        </div>
    </div>

    <script>
        const miId = <?php echo (int)$id_usuario; ?>;
        const otroId = parseInt("<?php echo (int)$movil_chofer; ?>");
        const chatMessages = document.getElementById('chat-messages');
        const mensajeInput = document.getElementById('mensaje-input');
        const estadoConexion = document.getElementById('estado-conexion');

        const audioNotificacion = new Audio('notificacion.mp3');

        let ultimoId = 0;
        let intervaloConexion = null;
        let mensajesMostrados = new Set();

        function cargarHistorial() {
            fetch(`historial.php?mi_id=${miId}&otro_id=${otroId}`)
                .then(r => r.json())
                .then(data => {
                    chatMessages.innerHTML = '';
                    mensajesMostrados.clear();
                    data.forEach(msg => {
                        const tipo = msg.emisor_id == miId ? 'mio' : 'otro';
                        const estaLeido = msg.leido == 1;
                        if (msg.id != null) {
                            mensajesMostrados.add(Number(msg.id));
                        }
                        agregarMensaje(msg.mensaje, tipo, estaLeido, msg.id);
                        if (msg.id && Number(msg.id) > ultimoId) {
                            ultimoId = Number(msg.id);
                        }
                    });
                    chatMessages.scrollTop = chatMessages.scrollHeight;
                })
                .catch(e => console.error("Error historial:", e));
        }

        function consultarNuevos() {
            fetch(`obtener_mensajes_nuevos.php?mi_id=${miId}&otro_id=${otroId}&ultimo_id=${ultimoId}&marcar_leido=1`)
                .then(r => r.json())
                .then(data => {
                    if (data.ok && data.mensajes.length > 0) {
                        let hayNuevos = false;

                        data.mensajes.forEach(msg => {
                            const id = msg.id != null ? Number(msg.id) : null;
                            if (id !== null && mensajesMostrados.has(id)) {
                                return;
                            }
                            if (id !== null) {
                                mensajesMostrados.add(id);
                            }

                            const tipo = msg.emisor_id == miId ? 'mio' : 'otro';
                            agregarMensaje(msg.mensaje, tipo, msg.leido == 1, id);
                            if (id !== null && id > ultimoId) {
                                ultimoId = id;
                            }
                            hayNuevos = true;

                            if (tipo === 'otro') {
                                audioNotificacion.play().catch(() => {});
                            }
                        });

                        if (hayNuevos) {
                            chatMessages.scrollTop = chatMessages.scrollHeight;
                        }
                    }
                    estadoConexion.textContent = "En línea";
                    estadoConexion.style.color = "#aef5af";
                })
                .catch(e => {
                    estadoConexion.textContent = "Error de conexión";
                    estadoConexion.style.color = "#ff8a8a";
                });
        }

        function enviarMensaje() {
            const texto = mensajeInput.value.trim();
            if (texto === "") return;

            const formData = new FormData();
            formData.append('emisor_id', miId);
            formData.append('receptor_id', otroId);
            formData.append('mensaje', texto);

            fetch('enviar_mensaje.php', {
                    method: 'POST',
                    body: formData
                })
                .then(r => r.json())
                .then(data => {
                    if (data.ok) {
                        const idNuevo = data.id_mensaje != null ? Number(data.id_mensaje) : null;
                        if (idNuevo !== null) {
                            mensajesMostrados.add(idNuevo);
                            if (idNuevo > ultimoId) ultimoId = idNuevo;
                        }
                        agregarMensaje(texto, 'mio', false, idNuevo);
                        mensajeInput.value = '';
                        chatMessages.scrollTop = chatMessages.scrollHeight;
                    } else {
                        alert("Error al enviar: " + (data.error || "desconocido"));
                    }
                })
                .catch(e => console.error("Error enviar:", e));
        }

        function agregarMensaje(texto, tipo, leido = false, id = null) {
            if (id !== null) {
                const existente = document.querySelector(`[data-id="${id}"]`);
                if (existente) return;
            }

            const div = document.createElement('div');
            div.classList.add('message', tipo);
            if (id !== null) div.setAttribute('data-id', id);

            if (tipo === 'mio') {
                const spanTexto = document.createElement('span');
                spanTexto.textContent = texto;
                div.appendChild(spanTexto);

                const spanTildes = document.createElement('span');
                spanTildes.classList.add('tildes');
                spanTildes.innerHTML = '<i class="fas fa-check-double ' + (leido ? 'tilde-azul' : 'tilde-gris') + '"></i>';
                div.appendChild(spanTildes);
            } else {
                div.textContent = texto;
            }

            chatMessages.appendChild(div);
        }

        document.body.addEventListener('click', function() {
            audioNotificacion.play().then(() => {
                audioNotificacion.pause();
                audioNotificacion.currentTime = 0;
            }).catch(() => {});
        }, {
            once: true
        });

        mensajeInput.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') enviarMensaje();
        });

        cargarHistorial();
        intervaloConexion = setInterval(consultarNuevos, 2000);
    </script>

</body>

</html>