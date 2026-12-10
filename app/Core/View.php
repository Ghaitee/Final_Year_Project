<?php

declare(strict_types=1);

namespace App\Core;

final class View
{
    public static function render(string $view, array $data = [], string $layout = 'app'): void
    {
        $viewPath = BASE_PATH . '/resources/views/' . $view . '.php';

        if (!is_file($viewPath)) {
            throw new \RuntimeException('View not found: ' . $view);
        }

        $title = $data['title'] ?? config('app.name');
        $user = Auth::user();
        $csrfToken = Csrf::token();
        $flashes = flashes();
        $currentPath = Request::path();

        extract($data, EXTR_SKIP);

        ob_start();
        require $viewPath;
        $content = (string) ob_get_clean();

        if ($layout === '') {
            echo $content;
            return;
        }

        $layoutPath = BASE_PATH . '/resources/views/layouts/' . $layout . '.php';

        if (!is_file($layoutPath)) {
            throw new \RuntimeException('Layout not found: ' . $layout);
        }

        require $layoutPath;
    }

    public static function error(int $status): void
    {
        http_response_code($status);
        self::render('errors/' . $status, ['title' => 'Error ' . $status], 'app');
        exit;
    }
}
