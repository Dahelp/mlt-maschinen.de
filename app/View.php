<?php

declare(strict_types=1);

namespace Mlt;

final class View
{
    public static function render(string $template, array $data = [], string $layout = "site"): void
    {
        extract($data, EXTR_SKIP);
        ob_start();
        require ROOT_PATH . "/views/" . $template . ".php";
        $content = ob_get_clean();
        require ROOT_PATH . "/views/layouts/" . $layout . ".php";
    }
}
