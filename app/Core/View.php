<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Plantillas PHP planas en resources/views. Siempre escapar con e().
 * Una vista puede declarar layout con $this->layout('client', [...]).
 */
final class View
{
    private ?string $layout = null;
    private array $layoutData = [];
    /** @var array<string,string> */
    private array $sections = [];

    public static function render(string $view, array $data = []): string
    {
        return (new self())->renderView($view, $data);
    }

    private function renderView(string $view, array $data): string
    {
        $content = $this->capture($view, $data);
        if ($this->layout === null) {
            return $content;
        }
        $layout = $this->layout;
        $this->layout = null;
        return $this->renderView('layouts/' . $layout, array_merge($data, $this->layoutData, ['content' => $content]));
    }

    private function capture(string $view, array $data): string
    {
        $file = BASE_PATH . '/resources/views/' . $view . '.php';
        if (!is_file($file)) {
            throw new \RuntimeException("Vista no encontrada: $view");
        }
        extract($data, EXTR_SKIP);
        ob_start();
        try {
            include $file;
        } catch (\Throwable $e) {
            ob_end_clean();
            throw $e;
        }
        return (string) ob_get_clean();
    }

    public function layout(string $name, array $data = []): void
    {
        $this->layout = $name;
        $this->layoutData = $data;
    }

    /** Incluye una vista parcial con datos propios. */
    public function partial(string $view, array $data = []): string
    {
        return (new self())->capture('partials/' . $view, $data);
    }
}
