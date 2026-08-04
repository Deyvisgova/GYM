<?php

class Security
{
    private const CSRF_SESSION_KEY = '_csrf_token';
    private const IDLE_TIMEOUT = 28800;

    public static function bootstrap(): void
    {
        date_default_timezone_set('America/Lima');
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.cookie_httponly', '1');
        ini_set('session.cookie_samesite', 'Lax');
        ini_set('expose_php', '0');

        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_name('LAGOSFITSESSID');
            session_set_cookie_params([
                'lifetime' => 0, 'path' => '/', 'secure' => self::isHttps(),
                'httponly' => true, 'samesite' => 'Lax',
            ]);
            session_start();
        }

        self::sendHeaders();
        self::checkAuthenticatedSession();
        if (empty($_SESSION[self::CSRF_SESSION_KEY])) {
            $_SESSION[self::CSRF_SESSION_KEY] = bin2hex(random_bytes(32));
        }
        self::validateCsrfRequest();
        self::injectCsrfIntoHtml();
    }

    public static function csrfToken(): string
    {
        return (string) ($_SESSION[self::CSRF_SESSION_KEY] ?? '');
    }

    public static function clientIp(): string
    {
        return substr((string) ($_SERVER['REMOTE_ADDR'] ?? 'local'), 0, 45);
    }

    public static function passwordIsStrong(string $password): bool
    {
        $length = strlen($password);
        return $length >= 10 && $length <= 72
            && preg_match('/[a-z]/', $password) && preg_match('/[A-Z]/', $password)
            && preg_match('/\d/', $password) && preg_match('/[^a-zA-Z0-9]/', $password);
    }

    public static function markLoginSession(): void
    {
        session_regenerate_id(true);
        $_SESSION['_ua_hash'] = hash('sha256', (string) ($_SERVER['HTTP_USER_AGENT'] ?? ''));
        $_SESSION['_last_activity'] = time();
        $_SESSION['_last_regeneration'] = time();
    }

    private static function checkAuthenticatedSession(): void
    {
        if (empty($_SESSION['user_id'])) return;
        $now = time();
        $expectedAgent = (string) ($_SESSION['_ua_hash'] ?? '');
        $currentAgent = hash('sha256', (string) ($_SERVER['HTTP_USER_AGENT'] ?? ''));
        $expired = !empty($_SESSION['_last_activity']) && ($now - (int) $_SESSION['_last_activity']) > self::IDLE_TIMEOUT;
        $agentChanged = $expectedAgent !== '' && !hash_equals($expectedAgent, $currentAgent);
        if ($expired || $agentChanged) {
            foreach (['user_id', 'user_name', 'user_rol', '_ua_hash', '_last_activity', '_last_regeneration'] as $key) unset($_SESSION[$key]);
            session_regenerate_id(true);
            return;
        }
        $_SESSION['_last_activity'] = $now;
        if (empty($_SESSION['_last_regeneration']) || ($now - (int) $_SESSION['_last_regeneration']) > 1800) {
            session_regenerate_id(true);
            $_SESSION['_last_regeneration'] = $now;
        }
    }

    private static function validateCsrfRequest(): void
    {
        $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
        if (!in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true)) return;
        $provided = (string) ($_POST['_csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
        $expected = self::csrfToken();
        if ($expected === '' || $provided === '' || !hash_equals($expected, $provided)) {
            http_response_code(403);
            header('Content-Type: text/plain; charset=UTF-8');
            exit('La solicitud expiró o no es segura. Recargue la página e inténtelo nuevamente.');
        }
    }

    private static function injectCsrfIntoHtml(): void
    {
        $token = self::csrfToken();
        ob_start(static function (string $output) use ($token): string {
            if (stripos($output, '<html') === false) return $output;
            $escaped = htmlspecialchars($token, ENT_QUOTES, 'UTF-8');
            $output = preg_replace_callback('/<form\b([^>]*)>/i', static function ($match) use ($escaped) {
                if (!preg_match('/\bmethod\s*=\s*(["\']?)post\1/i', $match[1])) return $match[0];
                return $match[0] . '<input type="hidden" name="_csrf" value="' . $escaped . '">';
            }, $output);
            $jsonToken = json_encode($token, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
            $script = '<meta name="csrf-token" content="' . $escaped . '"><script>(function(){'
                . 'const token=' . $jsonToken . ',originalFetch=window.fetch;window.fetch=function(input,options){options=options||{};'
                . 'const url=typeof input==="string"?input:input.url,method=String(options.method||(typeof input!=="string"&&input.method)||"GET").toUpperCase();'
                . 'if(!["GET","HEAD","OPTIONS"].includes(method)&&new URL(url,location.href).origin===location.origin){'
                . 'const headers=new Headers(options.headers||(typeof input!=="string"?input.headers:undefined));headers.set("X-CSRF-Token",token);options.headers=headers;}'
                . 'return originalFetch.call(this,input,options);};})();</script>';
            return preg_replace('/<\/head>/i', $script . '</head>', $output, 1) ?? $output;
        });
    }

    private static function sendHeaders(): void
    {
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: DENY');
        header('Referrer-Policy: same-origin');
        header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=()');
        header("Content-Security-Policy: default-src 'self'; base-uri 'self'; frame-ancestors 'none'; form-action 'self'; object-src 'none'; script-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://code.jquery.com https://cdn.datatables.net https://cdn.sheetjs.com https://cdnjs.cloudflare.com; style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://cdn.datatables.net https://cdnjs.cloudflare.com; font-src 'self' data: https://cdnjs.cloudflare.com; img-src 'self' data: blob: https://ui-avatars.com; connect-src 'self'; media-src 'self' blob:");
        if (self::isHttps()) header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
    }

    private static function isHttps(): bool
    {
        return (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off')
            || (string) ($_SERVER['SERVER_PORT'] ?? '') === '443';
    }
}
