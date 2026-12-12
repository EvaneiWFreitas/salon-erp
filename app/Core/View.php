<?php
declare(strict_types=1);

namespace App\Core;

use RuntimeException;

/**
 * Renderizacao de views com suporte a layouts.
 */
class View
{
    public static function render(string $view, array $data = [], ?string $layout = 'site'): void
    {
        $viewFile = BASE_PATH . '/app/Views/' . str_replace('.', '/', $view) . '.php';
        if (!is_file($viewFile)) {
            throw new RuntimeException('View nao encontrada: ' . $view);
        }

        extract($data, EXTR_SKIP);

        ob_start();
        require $viewFile;
        $content = ob_get_clean();

        if ($layout === null) {
            echo $content;
        } else {
            $layoutFile = BASE_PATH . '/app/Views/layouts/' . $layout . '.php';
            if (!is_file($layoutFile)) {
                throw new RuntimeException('Layout nao encontrado: ' . $layout);
            }
            extract($data, EXTR_SKIP);
            require $layoutFile;
        }

        // Dados "old" valem apenas para uma renderizacao.
        unset($_SESSION['_old']);
    }
}
