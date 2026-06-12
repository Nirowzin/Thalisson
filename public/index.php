<?php

declare(strict_types=1);

use App\CiotAPI;

if (PHP_SAPI === 'cli-server') {
    $requestedFile = __DIR__ . parse_url((string)($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH);
    if (is_file($requestedFile)) {
        return false;
    }
}

require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'src' . DIRECTORY_SEPARATOR . 'CiotAPI.php';

$config = require dirname(__DIR__) . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'ciot.php';

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Access-Control-Allow-Origin: ' . (string)$config['cors_allowed_origin']);
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Authorization, Content-Type, Accept');
header('Access-Control-Max-Age: 86400');

try {
    $method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));
    $path = normalizePath(parse_url((string)($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/');

    if ($method === 'OPTIONS') {
        respondJson(204, []);
    }

    if ($method === 'GET' && $path === '/') {
        respondJson(200, [
            'sucesso' => true,
            'mensagem' => 'API CIOT em homologacao pronta para receber JSON via AJAX.',
            'ambiente' => $config['environment'],
            'rotas' => [
                'emitir' => 'POST /emitir-ciot',
                'encerrar' => 'POST /encerrar-ciot',
                'pagina_teste' => '/teste.html',
            ],
        ]);
    }

    if ($method !== 'POST') {
        respondJson(405, standardError('Metodo nao permitido. Utilize POST.'));
    }

    authorizeRequest($config);
    $requestData = readJsonBody();
    $ciotApi = makeCiotApi($config);

    $response = match ($path) {
        '/', '/emitir-ciot', '/api/ciot/emitir' => $ciotApi->emitirCiot($requestData),
        '/encerrar-ciot', '/api/ciot/encerrar' => $ciotApi->encerrarCiot($requestData),
        default => null,
    };

    if ($response === null) {
        respondJson(404, standardError('Rota nao encontrada. Use /emitir-ciot ou /encerrar-ciot.'));
    }

    $httpStatus = $response['sucesso'] === true ? 200 : mapFailureToHttpStatus($response['http_status'] ?? null);
    respondJson($httpStatus, $response);
} catch (JsonException) {
    respondJson(400, standardError('JSON invalido no corpo da requisicao.'));
} catch (Throwable $exception) {
    error_log('[CIOT API] ' . $exception->getMessage());

    respondJson(500, standardError('Erro interno ao processar a requisicao CIOT.'));
}

function normalizePath(string $path): string
{
    $scriptBase = str_replace('\\', '/', dirname((string)($_SERVER['SCRIPT_NAME'] ?? '')));
    if ($scriptBase !== '/' && $scriptBase !== '.' && str_starts_with($path, $scriptBase . '/')) {
        $path = substr($path, strlen($scriptBase));
    }

    $path = '/' . trim($path, '/');

    return $path === '/' ? '/' : rtrim($path, '/');
}

/**
 * @param array<string, mixed> $config
 */
function authorizeRequest(array $config): void
{
    $authorizationHeader = getAuthorizationHeader();
    $expectedToken = trim((string)$config['api_bearer_token']);

    if ($expectedToken === '' || !hash_equals('Bearer ' . $expectedToken, $authorizationHeader)) {
        respondJson(401, standardError('Nao autorizado. Bearer Token ausente ou invalido.'));
    }
}

/**
 * @return array<string, mixed>
 */
function readJsonBody(): array
{
    $rawBody = file_get_contents('php://input') ?: '';
    $requestData = json_decode($rawBody, true, 512, JSON_THROW_ON_ERROR);

    if (!is_array($requestData)) {
        respondJson(400, standardError('Corpo da requisicao deve ser um objeto JSON.'));
    }

    return $requestData;
}

/**
 * @param array<string, mixed> $config
 */
function makeCiotApi(array $config): CiotAPI
{
    return new CiotAPI([
        'environment' => $config['environment'],
        'bearer_token' => $config['provider_bearer_token'],
        'homologation_url' => $config['homologation_url'],
        'production_url' => $config['production_url'],
        'timeout' => $config['timeout'],
        'connect_timeout' => $config['connect_timeout'],
        'log_file' => $config['log_file'],
        'client_certificate_path' => $config['client_certificate_path'],
        'client_certificate_password' => $config['client_certificate_password'],
        'client_certificate_type' => $config['client_certificate_type'],
    ]);
}

function getAuthorizationHeader(): string
{
    $headers = function_exists('getallheaders') ? getallheaders() : [];

    foreach ($headers as $name => $value) {
        if (strtolower((string)$name) === 'authorization') {
            return trim((string)$value);
        }
    }

    return trim((string)($_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? ''));
}

function mapFailureToHttpStatus(?int $providerStatus): int
{
    return match ($providerStatus) {
        400, 401, 403, 404, 429, 500 => $providerStatus,
        default => 502,
    };
}

/**
 * @return array{sucesso: false, mensagem: string, ciot: null, protocolo: null, data_emissao: null}
 */
function standardError(string $message): array
{
    return [
        'sucesso' => false,
        'mensagem' => $message,
        'ciot' => null,
        'protocolo' => null,
        'data_emissao' => null,
    ];
}

/**
 * @param array<string, mixed> $payload
 */
function respondJson(int $statusCode, array $payload): void
{
    http_response_code($statusCode);

    if ($statusCode !== 204) {
        echo json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    }

    exit;
}
