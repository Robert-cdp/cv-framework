<?php

declare(strict_types=1);

namespace CV\System\Error\Rendering;

use Throwable;

final class ErrorRenderer
{
    public const BRAND = 'Conexión Virtual Framework PHP';

    public function render(
        Throwable $exception,
        string $reference,
        bool $debug,
        string $version
    ): string {
        $brand = self::escape(self::BRAND);
        $version = self::escape($version);
        $reference = self::escape($reference);

        $details = $debug
            ? $this->renderDebugDetails($exception)
            : '<p class="muted">Se produjo un error inesperado. Inténtalo nuevamente más tarde.</p>';

        $heading = $debug ? 'Error de aplicación' : 'Error interno del servidor';

        return '<!doctype html>'
            . '<html lang="es"><head><meta charset="utf-8">'
            . '<meta name="viewport" content="width=device-width, initial-scale=1">'
            . '<meta name="robots" content="noindex,nofollow">'
            . '<title>' . $brand . ' · ' . self::escape($heading) . '</title>'
            . '<style>' . $this->styles() . '</style></head><body>'
            . '<main class="page"><section class="panel">'
            . '<header class="brand"><div class="brand-name">' . $brand . '</div>'
            . '<div class="brand-meta">PHP FRAMEWORK <span>v' . $version . '</span></div></header>'
            . '<div class="content"><div class="status">500</div>'
            . '<h1>' . self::escape($heading) . '</h1>'
            . $details
            . '<div class="reference"><span>Referencia del error</span><code>' . $reference . '</code></div>'
            . '<footer>Conexión Virtual · CV Framework</footer></div>'
            . '</section></main></body></html>';
    }

    private function renderDebugDetails(Throwable $exception): string
    {
        $message = self::escape($exception->getMessage());
        $class = self::escape($exception::class);
        $file = self::escape($exception->getFile());
        $line = (string) $exception->getLine();
        $trace = self::escape($exception->getTraceAsString());

        return '<div class="exception"><strong>' . $class . '</strong><p>' . $message . '</p>'
            . '<div class="location">' . $file . ':' . $line . '</div>'
            . '<details><summary>Stack trace</summary><pre>' . $trace . '</pre></details></div>';
    }

    private function styles(): string
    {
        return '*,*::before,*::after{box-sizing:border-box}body{margin:0;min-height:100vh;'
            . 'background:#09090b;color:#f4f4f5;font-family:Inter,ui-sans-serif,system-ui,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif}'
            . '.page{min-height:100vh;display:grid;place-items:center;padding:32px 18px}'
            . '.panel{width:min(920px,100%);overflow:hidden;border:1px solid #27272a;border-radius:18px;'
            . 'background:#111113;box-shadow:0 24px 80px #0008}.brand{padding:34px 40px;border-bottom:1px solid #27272a;'
            . 'background:linear-gradient(135deg,#18181b,#111113)}.brand-name{font-size:clamp(25px,4vw,42px);'
            . 'font-weight:800;letter-spacing:-1.5px;line-height:1.15}.brand-meta{margin-top:12px;color:#a1a1aa;'
            . 'font-size:11px;font-weight:700;letter-spacing:2px}.brand-meta span{margin-left:10px;color:#60a5fa;letter-spacing:1px}'
            . '.content{padding:38px 40px}.status{color:#60a5fa;font-size:14px;font-weight:800;letter-spacing:2px}'
            . 'h1{margin:9px 0 22px;font-size:27px;letter-spacing:-.5px}.exception{padding:20px;border:1px solid #3f2529;'
            . 'border-radius:12px;background:#1b1215;overflow-wrap:anywhere}.exception strong{color:#fda4af;font-size:13px}'
            . '.exception p{line-height:1.6}.location,.muted{color:#a1a1aa;font-size:13px}.location{font-family:ui-monospace,monospace}'
            . 'details{margin-top:20px}summary{cursor:pointer;color:#93c5fd;font-size:13px}pre{max-height:360px;overflow:auto;'
            . 'padding:16px;border-radius:8px;background:#09090b;color:#d4d4d8;font-size:12px;line-height:1.6;white-space:pre-wrap}'
            . '.reference{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:12px;'
            . 'margin-top:28px;padding:16px;border:1px solid #27272a;border-radius:10px;background:#09090b}'
            . '.reference span{color:#a1a1aa;font-size:12px}.reference code{color:#93c5fd;font-size:13px;letter-spacing:1px}'
            . 'footer{margin-top:30px;color:#71717a;font-size:11px;text-align:center}@media(max-width:560px){'
            . ' .brand{padding:26px 22px}.content{padding:28px 22px}.brand-name{letter-spacing:-1px}}';
    }

    private static function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
