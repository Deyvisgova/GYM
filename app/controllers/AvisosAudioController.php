<?php
require_once '../app/lib/Auth.php';
require_once '../app/models/AvisoAudio.php';
require_once '../app/models/Configuracion.php';
require_once '../app/lib/Auditoria.php';

class AvisosAudioController
{
    private function verificarAuth(): void
    {
        Auth::requerirRol(['admin', 'recepcionista']);
    }

    public function index(): void
    {
        $this->verificarAuth();
        $config = Configuracion::getInfo();
        $avisos = (new AvisoAudio())->obtenerTodos();
        require_once '../app/views/avisos_audio/index.php';
    }

    public function voz(): void
    {
        $this->verificarAuth();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit('Método no permitido');
        }

        $mensaje = trim($_POST['mensaje'] ?? '');
        if ($mensaje === '' || mb_strlen($mensaje) > 700) {
            http_response_code(422);
            exit('Mensaje inválido');
        }

        $directorio = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'lagosfit_tts';
        if (!is_dir($directorio) && !mkdir($directorio, 0775, true) && !is_dir($directorio)) {
            http_response_code(500);
            exit('No se pudo preparar el audio');
        }

        $archivo = $directorio . DIRECTORY_SEPARATOR . hash('sha256', 'paloma-neural-1.15|' . $mensaje) . '.mp3';
        if (!is_file($archivo) || filesize($archivo) < 1000) {
            @unlink($archivo);
            $entrada = tempnam($directorio, 'mensaje_');
            if ($entrada === false || file_put_contents($entrada, $mensaje) === false) {
                http_response_code(500);
                exit('No se pudo preparar el mensaje');
            }
            $salida = [];
            $codigo = 1;
            $node = (getenv('ProgramFiles') ?: 'C:\\Program Files') . '\\nodejs\\node.exe';
            $generador = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'scripts' . DIRECTORY_SEPARATOR . 'generar-voz.mjs';
            exec(escapeshellarg($node) . ' ' . escapeshellarg($generador) . ' ' . escapeshellarg($entrada) . ' ' . escapeshellarg($archivo) . ' 2>&1', $salida, $codigo);
            @unlink($entrada);
            if ($codigo !== 0 || !is_file($archivo) || filesize($archivo) < 1000) {
                @unlink($archivo);
                http_response_code(500);
                exit('No se pudo generar la voz neural. Revise la conexión a internet.');
            }
        }

        while (ob_get_level()) ob_end_clean();
        header('Content-Type: audio/mpeg');
        header('Content-Length: ' . filesize($archivo));
        header('Cache-Control: private, max-age=86400');
        readfile($archivo);
        exit;
    }

    public function guardar(): void
    {
        $this->verificarAuth();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: /avisosAudio/index');
            exit;
        }

        $nombre = trim($_POST['nombre'] ?? '');
        $mensaje = trim($_POST['mensaje'] ?? '');
        $tono = $_POST['tono'] ?? 'suave';
        $velocidad = 1.15;
        $volumen = (float) ($_POST['volumen'] ?? 1);

        if ($nombre === '' || mb_strlen($nombre) > 80 || $mensaje === '' || mb_strlen($mensaje) > 700
            || !in_array($tono, ['suave', 'doble', 'ninguno'], true)
            || $volumen < 0 || $volumen > 1) {
            header('Location: /avisosAudio/index?error=datos_invalidos');
            exit;
        }

        (new AvisoAudio())->guardar([
            'nombre' => $nombre,
            'mensaje' => $mensaje,
            'tono' => $tono,
            'velocidad' => $velocidad,
            'volumen' => $volumen,
            'creado_por' => (int) $_SESSION['user_id'],
        ]);
        Auditoria::registrar('aviso_guardado', 'avisos_audio', 'aviso', null,
            'Plantilla de audio guardada: ' . $nombre . '.', ['nombre' => $nombre, 'tono' => $tono, 'volumen' => $volumen]);
        header('Location: /avisosAudio/index?success=guardado');
        exit;
    }

    public function eliminar($id): void
    {
        $this->verificarAuth();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if ((new AvisoAudio())->eliminar((int) $id)) {
                Auditoria::registrar('aviso_eliminado', 'avisos_audio', 'aviso', (int)$id,
                    'Plantilla de audio eliminada.');
            }
        }
        header('Location: /avisosAudio/index?success=eliminado');
        exit;
    }
}
