<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Controller;
use App\Core\Database;
use App\Core\Request;

/**
 * Gestao de conteudo do site publico: depoimentos, galeria e carrossel.
 */
class ConteudoController extends Controller
{
    public function index(): void
    {
        $this->view('admin/site/index', [
            'titulo' => 'Conteudo do Site',
            'depoimentos' => Database::fetchAll('SELECT * FROM depoimentos ORDER BY id DESC'),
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
            $this->redirect('admin/site/galeria');
        }

        try {
            $path = upload_file($arquivo, 'galeria');
        } catch (\Throwable $e) {
            flash('danger', 'Falha no upload: ' . $e->getMessage());
            $this->redirect('admin/site/galeria');
        }

        if ($path === null) {
            flash('danger', 'Nao foi possivel salvar a imagem.');
            $this->redirect('admin/site/galeria');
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
        $this->redirect('admin/site/galeria');
    }

    public function updateGaleria(string $id): void
    {
        $imagem = Database::fetch('SELECT * FROM galeria WHERE id = ?', [(int) $id]);
        if (!$imagem) {
            flash('danger', 'Imagem nao encontrada.');
            $this->redirect('admin/site/galeria');
        }

        $dados = [
            'titulo' => trim((string) Request::input('titulo', '')) ?: null,
            'ordem' => (int) Request::input('ordem', 0),
            'ativo' => Request::input('ativo') ? 1 : 0,
        ];

        $arquivo = Request::file('imagem');
        if ($arquivo && ($arquivo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            try {
                $path = upload_file($arquivo, 'galeria');
            } catch (\Throwable $e) {
                flash('danger', 'Falha no upload: ' . $e->getMessage());
                $this->redirect('admin/site/galeria');
            }
            if ($path !== null) {
                delete_upload((string) $imagem['imagem']);
                $dados['imagem'] = $path;
            }
        }

        Database::update('galeria', $dados, 'id = :id', ['id' => (int) $id]);
        Audit::log('editar', 'site', 'Imagem #' . $id . ' da galeria atualizada');
        flash('success', 'Imagem da galeria atualizada.');
        $this->redirect('admin/site/galeria');
    }

    public function deleteGaleria(string $id): void
    {
        $imagem = Database::fetch('SELECT * FROM galeria WHERE id = ?', [(int) $id]);
        if (!$imagem) {
            flash('danger', 'Imagem nao encontrada.');
            $this->redirect('admin/site/galeria');
        }

        if (!empty($imagem['imagem'])) {
            delete_upload((string) $imagem['imagem']);
        }
        Database::delete('galeria', 'id = ?', [(int) $id]);
        Audit::log('excluir', 'site', 'Imagem #' . $id . ' removida da galeria');
        flash('success', 'Imagem removida da galeria.');
        $this->redirect('admin/site/galeria');
    }

    public function galeria(): void
    {
        $this->view('admin/site/galeria', [
            'titulo' => 'Galeria',
            'imagens' => Database::fetchAll('SELECT * FROM galeria ORDER BY ordem, id'),
        ], 'admin');
    }

    public function carrossel(): void
    {
        $this->view('admin/site/carrossel', [
            'titulo' => 'Carrossel',
            'imagens' => Database::fetchAll('SELECT * FROM carrossel ORDER BY ordem, id'),
        ], 'admin');
    }

    public function storeCarrossel(): void
    {
        $arquivo = Request::file('imagem');
        if (!$arquivo || ($arquivo['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            flash('danger', 'Selecione uma imagem para enviar.');
            $this->redirect('admin/site/carrossel');
        }

        try {
            $path = upload_file($arquivo, 'carrossel');
        } catch (\Throwable $e) {
            flash('danger', 'Falha no upload: ' . $e->getMessage());
            $this->redirect('admin/site/carrossel');
        }

        if ($path === null) {
            flash('danger', 'Nao foi possivel salvar a imagem.');
            $this->redirect('admin/site/carrossel');
        }

        $id = Database::insert('carrossel', [
            'titulo' => trim((string) Request::input('titulo', '')) ?: null,
            'imagem' => $path,
            'ordem' => (int) Request::input('ordem', 0),
            'ativo' => Request::input('ativo') ? 1 : 0,
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        Audit::log('criar', 'site', 'Imagem #' . $id . ' adicionada ao carrossel');
        flash('success', 'Imagem adicionada ao carrossel.');
        $this->redirect('admin/site/carrossel');
    }

    public function updateCarrossel(string $id): void
    {
        $imagem = Database::fetch('SELECT * FROM carrossel WHERE id = ?', [(int) $id]);
        if (!$imagem) {
            flash('danger', 'Imagem nao encontrada.');
            $this->redirect('admin/site/carrossel');
        }

        $dados = [
            'titulo' => trim((string) Request::input('titulo', '')) ?: null,
            'ordem' => (int) Request::input('ordem', 0),
            'ativo' => Request::input('ativo') ? 1 : 0,
        ];

        $arquivo = Request::file('imagem');
        if ($arquivo && ($arquivo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            try {
                $path = upload_file($arquivo, 'carrossel');
            } catch (\Throwable $e) {
                flash('danger', 'Falha no upload: ' . $e->getMessage());
                $this->redirect('admin/site/carrossel');
            }
            if ($path !== null) {
                delete_upload((string) $imagem['imagem']);
                $dados['imagem'] = $path;
            }
        }

        Database::update('carrossel', $dados, 'id = :id', ['id' => (int) $id]);
        Audit::log('editar', 'site', 'Imagem #' . $id . ' do carrossel atualizada');
        flash('success', 'Imagem do carrossel atualizada.');
        $this->redirect('admin/site/carrossel');
    }

    public function deleteCarrossel(string $id): void
    {
        $imagem = Database::fetch('SELECT * FROM carrossel WHERE id = ?', [(int) $id]);
        if (!$imagem) {
            flash('danger', 'Imagem nao encontrada.');
            $this->redirect('admin/site/carrossel');
        }

        if (!empty($imagem['imagem'])) {
            delete_upload((string) $imagem['imagem']);
        }
        Database::delete('carrossel', 'id = ?', [(int) $id]);
        Audit::log('excluir', 'site', 'Imagem #' . $id . ' removida do carrossel');
        flash('success', 'Imagem removida do carrossel.');
        $this->redirect('admin/site/carrossel');
    }

    public function fundos(): void
    {
        $this->view('admin/site/fundos', [
            'titulo' => 'Imagens de Fundo',
            'imagens' => Database::fetchAll('SELECT * FROM hero_backgrounds ORDER BY ordem, id'),
        ], 'admin');
    }

    public function storeFundo(): void
    {
        $arquivo = Request::file('imagem');
        if (!$arquivo || ($arquivo['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            flash('danger', 'Selecione uma imagem para enviar.');
            $this->redirect('admin/site/fundos');
        }

        try {
            $path = upload_file($arquivo, 'hero');
        } catch (\Throwable $e) {
            flash('danger', 'Falha no upload: ' . $e->getMessage());
            $this->redirect('admin/site/fundos');
        }

        if ($path === null) {
            flash('danger', 'Nao foi possivel salvar a imagem.');
            $this->redirect('admin/site/fundos');
        }

        $id = Database::insert('hero_backgrounds', [
            'titulo' => trim((string) Request::input('titulo', '')) ?: null,
            'imagem' => $path,
            'ordem' => (int) Request::input('ordem', 0),
            'ativo' => Request::input('ativo') ? 1 : 0,
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        Audit::log('criar', 'site', 'Imagem de fundo #' . $id . ' adicionada ao banner principal');
        flash('success', 'Imagem de fundo adicionada.');
        $this->redirect('admin/site/fundos');
    }

    public function updateFundo(string $id): void
    {
        $imagem = Database::fetch('SELECT * FROM hero_backgrounds WHERE id = ?', [(int) $id]);
        if (!$imagem) {
            flash('danger', 'Imagem nao encontrada.');
            $this->redirect('admin/site/fundos');
        }

        $dados = [
            'titulo' => trim((string) Request::input('titulo', '')) ?: null,
            'ordem' => (int) Request::input('ordem', 0),
            'ativo' => Request::input('ativo') ? 1 : 0,
        ];

        $arquivo = Request::file('imagem');
        if ($arquivo && ($arquivo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            try {
                $path = upload_file($arquivo, 'hero');
            } catch (\Throwable $e) {
                flash('danger', 'Falha no upload: ' . $e->getMessage());
                $this->redirect('admin/site/fundos');
            }
            if ($path !== null) {
                delete_upload((string) $imagem['imagem']);
                $dados['imagem'] = $path;
            }
        }

        Database::update('hero_backgrounds', $dados, 'id = :id', ['id' => (int) $id]);
        Audit::log('editar', 'site', 'Imagem de fundo #' . $id . ' atualizada');
        flash('success', 'Imagem de fundo atualizada.');
        $this->redirect('admin/site/fundos');
    }

    public function deleteFundo(string $id): void
    {
        $imagem = Database::fetch('SELECT * FROM hero_backgrounds WHERE id = ?', [(int) $id]);
        if (!$imagem) {
            flash('danger', 'Imagem nao encontrada.');
            $this->redirect('admin/site/fundos');
        }

        if (!empty($imagem['imagem'])) {
            delete_upload((string) $imagem['imagem']);
        }
        Database::delete('hero_backgrounds', 'id = ?', [(int) $id]);
        Audit::log('excluir', 'site', 'Imagem de fundo #' . $id . ' removida do banner principal');
        flash('success', 'Imagem de fundo removida.');
        $this->redirect('admin/site/fundos');
    }
}
