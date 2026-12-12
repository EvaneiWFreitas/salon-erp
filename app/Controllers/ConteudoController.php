<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Controller;
use App\Core\Database;
use App\Core\Request;

/**
 * Gestao de conteudo do site publico: depoimentos e galeria.
 */
class ConteudoController extends Controller
{
    public function index(): void
    {
        $this->view('admin/site/index', [
            'titulo' => 'Conteudo do Site',
            'depoimentos' => Database::fetchAll('SELECT * FROM depoimentos ORDER BY id DESC'),
            'galeria' => Database::fetchAll('SELECT * FROM galeria ORDER BY ordem, id'),
        ], 'admin');
    }

    public function storeDepoimento(): void
    {
        $nome = trim((string) Request::input('nome', ''));
        $texto = trim((string) Request::input('texto', ''));
        $nota = (int) Request::input('nota', 5);

        $this->validate(['nome' => $nome, 'texto' => $texto, 'nota' => $nota], [
            'nome' => 'required|min:3|max:100',
            'texto' => 'required|min:10',
            'nota' => 'required|numeric',
        ]);

        $nota = max(1, min(5, $nota));
        $foto = null;
        $arquivo = Request::file('foto');
        if ($arquivo && ($arquivo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            try {
                $foto = upload_file($arquivo, 'galeria');
            } catch (\Throwable $e) {
                flash('danger', 'Falha no upload da foto: ' . $e->getMessage());
                $this->redirect('admin/site');
            }
        }

        $id = Database::insert('depoimentos', [
            'nome' => $nome,
            'texto' => $texto,
            'nota' => $nota,
            'foto' => $foto,
            'aprovado' => Request::input('aprovado') ? 1 : 0,
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        Audit::log('criar', 'site', 'Depoimento #' . $id . ' adicionado');
        flash('success', 'Depoimento cadastrado.');
        $this->redirect('admin/site#tab-depoimentos');
    }

    public function deleteDepoimento(string $id): void
    {
        $depoimento = Database::fetch('SELECT * FROM depoimentos WHERE id = ?', [(int) $id]);
        if (!$depoimento) {
            flash('danger', 'Depoimento nao encontrado.');
            $this->redirect('admin/site');
        }

        if (!empty($depoimento['foto'])) {
            delete_upload((string) $depoimento['foto']);
        }
        Database::delete('depoimentos', 'id = ?', [(int) $id]);
        Audit::log('excluir', 'site', 'Depoimento #' . $id . ' removido');
        flash('success', 'Depoimento removido.');
        $this->redirect('admin/site#tab-depoimentos');
    }

    public function uploadGaleria(): void
    {
        $arquivo = Request::file('imagem');
        if (!$arquivo || ($arquivo['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            flash('danger', 'Selecione uma imagem para enviar.');
            $this->redirect('admin/site#tab-galeria');
        }

        try {
            $path = upload_file($arquivo, 'galeria');
        } catch (\Throwable $e) {
            flash('danger', 'Falha no upload: ' . $e->getMessage());
            $this->redirect('admin/site#tab-galeria');
        }

        if ($path === null) {
            flash('danger', 'Nao foi possivel salvar a imagem.');
            $this->redirect('admin/site#tab-galeria');
        }

        $id = Database::insert('galeria', [
            'titulo' => trim((string) Request::input('titulo', '')) ?: null,
            'imagem' => $path,
            'ordem' => (int) Request::input('ordem', 0),
            'ativo' => Request::input('ativo') ? 1 : 0,
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        Audit::log('criar', 'site', 'Imagem #' . $id . ' adicionada a galeria');
        flash('success', 'Imagem adicionada a galeria.');
        $this->redirect('admin/site#tab-galeria');
    }

    public function deleteGaleria(string $id): void
    {
        $imagem = Database::fetch('SELECT * FROM galeria WHERE id = ?', [(int) $id]);
        if (!$imagem) {
            flash('danger', 'Imagem nao encontrada.');
            $this->redirect('admin/site');
        }

        if (!empty($imagem['imagem'])) {
            delete_upload((string) $imagem['imagem']);
        }
        Database::delete('galeria', 'id = ?', [(int) $id]);
        Audit::log('excluir', 'site', 'Imagem #' . $id . ' removida da galeria');
        flash('success', 'Imagem removida da galeria.');
        $this->redirect('admin/site#tab-galeria');
    }
}
