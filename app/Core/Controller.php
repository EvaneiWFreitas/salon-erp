<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Controller base com helpers de resposta.
 */
abstract class Controller
{
    protected function view(string $view, array $data = [], string $layout = 'admin'): void
    {
        View::render($view, $data, $layout);
    }

    protected function json(mixed $data, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }

    protected function redirect(string $path): never
    {
        redirect($path);
    }

    protected function back(): never
    {
        back();
    }

    /**
     * Valida os dados recebidos. Em caso de erro, volta ao formulario com mensagens.
     */
    protected function validate(array $data, array $rules): array
    {
        $errors = Validator::make($data, $rules);
        if ($errors !== []) {
            if (Request::wantsJson()) {
                $this->json(['ok' => false, 'message' => implode(' ', array_values($errors)), 'errors' => $errors], 422);
            }
            set_old($data);
            flash('danger', implode(' ', array_values($errors)));
            $this->back();
        }
        return $data;
    }

    protected function requirePost(): void
    {
        if (!Request::isPost()) {
            http_response_code(405);
            exit('Metodo nao permitido.');
        }
    }
}
