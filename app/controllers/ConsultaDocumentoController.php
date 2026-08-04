<?php

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../models/Cliente.php';

class ConsultaDocumentoController
{
    private array $providers;
    private ?PDO $db = null;
    private Cliente $clienteModel;

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (!isset($_SESSION['user_id']) || ($_SESSION['user_rol'] ?? '') === 'entrenador') {
            $this->json(['success' => false, 'message' => 'Sesión no autorizada.'], 401);
        }

        $this->providers = require __DIR__ . '/../config/document_lookup.php';
        $this->db = (new Database())->getConnection();
        $this->clienteModel = new Cliente();
    }

    public function estado(): void
    {
        $this->json([
            'success' => true,
            'providers' => [
                'dni' => [
                    'name' => $this->providers['dni']['name'],
                    'configured' => $this->isConfigured('dni'),
                ],
                'ruc' => [
                    'name' => $this->providers['ruc']['name'],
                    'configured' => $this->isConfigured('ruc'),
                ],
            ],
        ]);
    }

    public function buscar(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['success' => false, 'message' => 'Método no permitido.'], 405);
        }

        $tipo = strtolower(trim($_POST['tipo'] ?? ''));
        $documento = preg_replace('/\D+/', '', $_POST['documento'] ?? '');
        $expectedLength = $tipo === 'dni' ? 8 : ($tipo === 'ruc' ? 11 : 0);

        if (!$expectedLength || strlen($documento) !== $expectedLength) {
            $this->json([
                'success' => false,
                'message' => $tipo === 'ruc' ? 'Ingrese un RUC válido de 11 dígitos.' : 'Ingrese un DNI válido de 8 dígitos.',
            ], 422);
        }

        $cliente = $this->clienteModel->buscarPorDocumento($tipo, $documento);
        if ($cliente !== null) {
            $cliente['source'] = 'local';
            $this->json(['success' => true, 'data' => $cliente]);
        }

        if ($tipo === 'dni') {
            $socio = $this->clienteModel->buscarSocioPorDni($documento);
            if ($socio !== null) {
                $clienteId = $this->clienteModel->guardar([
                    'tipo' => 'dni',
                    'documento' => $documento,
                    'nombre' => $socio['nombre'],
                    'email' => $socio['email'] ?? '',
                    'telefono' => $socio['telefono'] ?? '',
                    'origen' => 'socio',
                ]);
                $this->clienteModel->vincularSocio((int) $socio['id'], $clienteId, true);
                $this->json(['success' => true, 'data' => [
                    'cliente_id' => $clienteId,
                    'tipo' => 'dni',
                    'documento' => $documento,
                    'nombre' => $socio['nombre'],
                    'direccion' => '',
                    'source' => 'local',
                ]]);
            }
        }

        $stored = $this->findStoredDocument($tipo, $documento);
        if ($stored !== null) {
            $stored['cliente_id'] = $this->clienteModel->guardar([
                'tipo' => $stored['tipo'],
                'documento' => $stored['documento'],
                'nombre' => $stored['nombre'],
                'direccion' => $stored['direccion'] ?? '',
                'origen' => 'api',
            ]);
            $stored['source'] = 'local';
            $this->json(['success' => true, 'data' => $stored]);
        }

        if (!$this->isConfigured($tipo)) {
            $this->json([
                'success' => false,
                'code' => 'PROVIDER_NOT_CONFIGURED',
                'provider' => $this->providers[$tipo]['name'],
                'message' => 'La conexión está preparada, pero faltan la URL y el token del proveedor. Puede ingresar los datos manualmente.',
            ], 503);
        }

        $provider = $this->providers[$tipo];
        $result = $this->requestProvider($provider, $documento);

        if (!$result['success']) {
            $this->json($result, $result['status'] ?? 502);
        }

        $normalized = $this->normalize($tipo, $documento, $result['payload']);
        if (!$normalized['nombre']) {
            $this->json([
                'success' => false,
                'message' => 'El proveedor respondió, pero no devolvió un nombre válido. Complete los datos manualmente.',
            ], 502);
        }

        $this->storeDocument($normalized, $provider['name']);
        $normalized['cliente_id'] = $this->clienteModel->guardar([
            'tipo' => $normalized['tipo'],
            'documento' => $normalized['documento'],
            'nombre' => $normalized['nombre'],
            'direccion' => $normalized['direccion'],
            'origen' => 'api',
        ]);

        $this->json(['success' => true, 'data' => $normalized]);
    }

    public function guardar(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['success' => false, 'message' => 'Método no permitido.'], 405);
        }

        $tipo = strtolower(trim($_POST['tipo'] ?? ''));
        $documento = preg_replace('/\D+/', '', $_POST['documento'] ?? '');
        $nombre = trim($_POST['nombre'] ?? '');
        $direccion = trim($_POST['direccion'] ?? '');
        $expectedLength = $tipo === 'dni' ? 8 : ($tipo === 'ruc' ? 11 : 0);

        if (!$expectedLength || strlen($documento) !== $expectedLength || $nombre === '') {
            $this->json(['success' => false, 'message' => 'Complete un documento y nombre válidos.'], 422);
        }

        $clienteId = $this->clienteModel->guardar([
            'tipo' => $tipo,
            'documento' => $documento,
            'nombre' => $nombre,
            'direccion' => $direccion,
            'origen' => 'manual',
        ]);

        if ($tipo === 'dni') {
            $socio = $this->clienteModel->buscarSocioPorDni($documento);
            if ($socio !== null) {
                $this->clienteModel->vincularSocio((int) $socio['id'], $clienteId, true);
            }
        }

        $this->json(['success' => true, 'data' => [
            'cliente_id' => $clienteId,
            'tipo' => $tipo,
            'documento' => $documento,
            'nombre' => $nombre,
            'direccion' => $direccion,
        ]]);
    }

    private function requestProvider(array $provider, string $documento): array
    {
        $method = strtoupper((string) ($provider['method'] ?? 'GET'));
        $url = $provider['url'];
        $headers = ['Accept: application/json'];

        if ($method === 'POST') {
            $headers[] = 'Content-Type: application/json';
        } else {
            $url = str_replace('{documento}', rawurlencode($documento), $url);
            if (!str_contains($provider['url'], '{documento}')) {
                $url .= (str_contains($url, '?') ? '&' : '?') . 'numero=' . rawurlencode($documento);
            }
        }

        if ($provider['token'] !== '') {
            $headers[] = 'Authorization: Bearer ' . $provider['token'];
        }

        $curl = curl_init($url);
        curl_setopt_array($curl, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT => (int) $provider['timeout'],
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);

        if ($method === 'POST') {
            curl_setopt($curl, CURLOPT_POST, true);
            curl_setopt($curl, CURLOPT_POSTFIELDS, json_encode([
                $provider['body_key'] => $documento,
            ], JSON_UNESCAPED_SLASHES));
        }

        $body = curl_exec($curl);
        $curlError = curl_error($curl);
        $status = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);

        if ($body === false || $curlError !== '') {
            return [
                'success' => false,
                'status' => 502,
                'message' => 'El servicio de consulta no está disponible. Ingrese los datos manualmente e inténtelo nuevamente después.',
            ];
        }

        $payload = json_decode($body, true);
        if ($status < 200 || $status >= 300 || !is_array($payload) || ($payload['success'] ?? true) === false) {
            return [
                'success' => false,
                'status' => 502,
                'message' => 'El proveedor rechazó la consulta o devolvió una respuesta inválida.',
            ];
        }

        return ['success' => true, 'payload' => $payload];
    }

    private function normalize(string $tipo, string $documento, array $payload): array
    {
        $data = isset($payload['data']) && is_array($payload['data']) ? $payload['data'] : $payload;
        $nombre = $data['razon_social']
            ?? $data['nombre_o_razon_social']
            ?? $data['razonSocial']
            ?? $data['nombre_completo']
            ?? $data['nombreCompleto']
            ?? $data['fullName']
            ?? $data['nombre']
            ?? '';

        if ($nombre === '' && isset($data['nombres'])) {
            $nombre = trim(($data['nombres'] ?? '') . ' ' . ($data['apellidoPaterno'] ?? $data['apellido_paterno'] ?? '') . ' ' . ($data['apellidoMaterno'] ?? $data['apellido_materno'] ?? ''));
        }

        return [
            'tipo' => $tipo,
            'documento' => $documento,
            'nombre' => trim((string) $nombre),
            'direccion' => trim((string) ($data['direccion_completa'] ?? $data['direccion'] ?? $data['address'] ?? $data['domicilio_fiscal'] ?? '')),
            'estado' => trim((string) ($data['estado'] ?? $data['status'] ?? '')),
            'condicion' => trim((string) ($data['condicion'] ?? $data['condition'] ?? '')),
            'source' => strtolower($this->providers[$tipo]['name']),
        ];
    }

    private function isConfigured(string $tipo): bool
    {
        return isset($this->providers[$tipo])
            && $this->providers[$tipo]['url'] !== ''
            && $this->providers[$tipo]['token'] !== '';
    }

    private function findStoredDocument(string $tipo, string $documento): ?array
    {
        if (!$this->db) {
            return null;
        }

        try {
            $statement = $this->db->prepare(
                'SELECT tipo, documento, nombre, direccion, estado, condicion
                 FROM documento_consultas
                 WHERE tipo = :tipo AND documento = :documento
                 LIMIT 1'
            );
            $statement->execute(['tipo' => $tipo, 'documento' => $documento]);
            $result = $statement->fetch(PDO::FETCH_ASSOC);

            return $result ?: null;
        } catch (PDOException $exception) {
            return null;
        }
    }

    private function storeDocument(array $document, string $provider): void
    {
        if (!$this->db) {
            return;
        }

        try {
            $statement = $this->db->prepare(
                'INSERT INTO documento_consultas
                    (tipo, documento, nombre, direccion, estado, condicion, proveedor)
                 VALUES
                    (:tipo, :documento, :nombre, :direccion, :estado, :condicion, :proveedor)
                 ON DUPLICATE KEY UPDATE
                    nombre = VALUES(nombre),
                    direccion = VALUES(direccion),
                    estado = VALUES(estado),
                    condicion = VALUES(condicion),
                    proveedor = VALUES(proveedor),
                    actualizado_en = CURRENT_TIMESTAMP'
            );
            $statement->execute([
                'tipo' => $document['tipo'],
                'documento' => $document['documento'],
                'nombre' => $document['nombre'],
                'direccion' => $document['direccion'] ?: null,
                'estado' => $document['estado'] ?: null,
                'condicion' => $document['condicion'] ?: null,
                'proveedor' => $provider,
            ]);
        } catch (PDOException $exception) {
            // The lookup still succeeds if local persistence is temporarily unavailable.
        }
    }

    private function json(array $payload, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }
}
