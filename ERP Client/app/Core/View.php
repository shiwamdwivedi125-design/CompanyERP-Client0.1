<?php

declare(strict_types=1);

namespace App\Core;

final class View
{
    public static function render(string $__template, array $__data = [], ?string $__layout = 'app'): string
    {
        $__viewFile = base_path('resources/views/' . str_replace('.', '/', $__template) . '.php');
        if (!is_file($__viewFile)) {
            throw new \RuntimeException("View [{$__template}] not found at {$__viewFile}");
        }

        extract($__data, EXTR_SKIP);
        ob_start();
        require $__viewFile;
        $content = (string) ob_get_clean();

        if ($__layout === null || $__layout === '') {
            return $content;
        }

        $__layoutFile = base_path('resources/views/layouts/' . $__layout . '.php');
        if (!is_file($__layoutFile)) {
            throw new \RuntimeException("Layout [{$__layout}] not found.");
        }

        ob_start();
        require $__layoutFile;
        return (string) ob_get_clean();
    }

    public static function partial(string $__name, array $__data = []): string
    {
        return self::render('partials/' . $__name, $__data, null);
    }
}
