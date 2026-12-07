<?php
declare(strict_types=1);

namespace App\Core;

use App\Core\Auth\Auth;
use App\Core\I18n\Translator;
use App\Core\Tenant\Tenant;
use App\Core\Tenant\TenantResolver;

/** Kernel HTTP: sesión → tenant → usuario → idioma → ruta → controlador. */
final class App
{
    public static ?Tenant $tenant = null;
    public static ?Request $request = null;

    private Router $router;

    public function __construct()
    {
        $this->router = new Router();
        foreach (glob(BASE_PATH . '/app/Modules/*/routes.php') ?: [] as $file) {
            (require $file)($this->router);
        }
    }

    public function handle(Request $r): Response
    {
        self::$request = $r;
        try {
            if (is_file(storage_path('maintenance.flag'))) {
                throw new HttpException(503, 'maintenance');
            }
            Session::start($r);
            Session::ageFlashInput();

            self::$tenant = (new TenantResolver())->resolve($r);
            Auth::boot(self::$tenant);
            $this->applyLocale($r);

            $route = $this->router->match($r->method, $r->path);
            $r->params = $route['params'];
            $opts = $route['opts'];

            if ($r->method === 'POST' && ($opts['csrf'] ?? true)) {
                Csrf::verify($r);
            }
            if ($guard = $this->guard($opts['auth'] ?? null)) {
                return $this->withHeaders($guard);
            }

            $handler = $route['handler'];
            $result = is_array($handler)
                ? (new $handler[0]())->{$handler[1]}($r)
                : $handler($r);

            $response = $result instanceof Response ? $result : Response::html((string) $result);
        } catch (HttpException $e) {
            $response = $this->errorResponse($e->status, $e->getMessage());
        } catch (\Throwable $e) {
            error_log(sprintf("[%s] %s in %s:%d\n%s", date('c'), $e->getMessage(), $e->getFile(), $e->getLine(), $e->getTraceAsString()));
            $response = $this->errorResponse(500, env('APP_DEBUG', false) ? $e->getMessage() : '');
        }
        return $this->withHeaders($response);
    }

    private function applyLocale(Request $r): void
    {
        $t = self::$tenant;
        $user = Auth::user();
        $locale = Translator::negotiate($r, $t->enabledLocales, $t->defaultLocale, $user['locale'] ?? null);
        Translator::setLocale($locale);

        // Elección explícita (?lang=xx): se recuerda en sesión, cookie y perfil
        $asked = $r->query['lang'] ?? null;
        if (is_string($asked) && $asked === $locale) {
            Session::put('locale', $locale);
            setcookie('gh_lang', $locale, [
                'expires' => time() + 365 * 86400, 'path' => '/', 'samesite' => 'Lax',
                'secure' => $r->isSecure(), 'httponly' => true,
            ]);
            if ($user && ($user['locale'] ?? null) !== $locale) {
                Database::exec('UPDATE users SET locale = ? WHERE id = ?', [$locale, $user['id']]);
            }
        }
    }

    private function guard(?string $rule): ?Response
    {
        return match ($rule) {
            'client' => Auth::isClient() ? null : Response::redirect('/entrar'),
            'staff'  => Auth::isStaff()  ? null : Response::redirect('/gestion/entrar'),
            'guest'  => Auth::check()    ? Response::redirect(Auth::homePath()) : null,
            default  => null,
        };
    }

    private function errorResponse(int $status, string $detail): Response
    {
        try {
            $html = View::render('errors/error', ['status' => $status, 'detail' => $detail]);
        } catch (\Throwable) {
            $html = '<h1>' . $status . '</h1>';
        }
        $res = Response::html($html, $status);
        if ($status === 503) {
            $res->header('Retry-After', '120');
        }
        return $res;
    }

    private function withHeaders(Response $res): Response
    {
        $res->headers += [
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options'        => 'DENY',
            'Referrer-Policy'        => 'strict-origin-when-cross-origin',
            'Permissions-Policy'     => 'camera=(self), geolocation=(), microphone=()',
            'Content-Security-Policy' => "default-src 'self'; img-src 'self' data: blob:; style-src 'self' 'unsafe-inline'; "
                . "script-src 'self'; connect-src 'self'; frame-ancestors 'none'; base-uri 'self'; form-action 'self'",
            'Content-Language'       => Translator::htmlLang(),
            'Vary'                   => 'Accept-Language, Cookie',
        ];
        if (self::$request?->isSecure()) {
            $res->headers['Strict-Transport-Security'] = 'max-age=31536000; includeSubDomains';
        }
        if (!isset($res->headers['Cache-Control'])) {
            $res->headers['Cache-Control'] = 'no-store';
        }
        return $res;
    }
}
