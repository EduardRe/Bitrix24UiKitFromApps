<?php

declare(strict_types=1);

namespace Bootstrap\Core\Support;

use RuntimeException;

final class View
{
    /**
     * @param array<string, mixed> $data
     */
    public static function render(string $name, array $data = []): string
    {
        $normalized = str_replace(['\\', '.'], '/', trim($name));
        $path = dirname(__DIR__, 3) . '/views/' . $normalized . '.php';

        if (!is_file($path)) {
            throw new RuntimeException("View [{$name}] not found.");
        }

        $props = $data['props'] ?? null;
        if (is_array($props)) {
            Vite::setProps($props);
        }

        unset($data['props']);

        extract($data, EXTR_SKIP);

        ob_start();
        require $path;

        $output = ob_get_clean();
        return is_string($output) ? $output : '';
    }
}
