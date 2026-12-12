<?php
$f = $filtros;
?>
<div class="page-head d-flex flex-wrap justify-content-between align-items-end gap-2">
    <div>
        <h1>Fornecedores</h1>
        <div class="page-sub"><?= count($fornecedores) ?> fornecedores cadastrados</div>
    </div>
    <?php if (can('produtos.gerenciar')): ?>
        <a href="<?= url('admin/fornecedores/novo') ?>" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i> Novo fornecedor</a>
    <?php endif; ?>
</div>

<form class="filters-bar" method="get" action="<?= url('admin/fornecedores') ?>">
    <div class="row g-2 align-items-end">
        <div class="col-md-6">
            <label class="form-label">Buscar</label>
            <input type="text" class="form-control" name="q" value="<?= e($f['q']) ?>" placeholder="Razao social, nome fantasia ou CNPJ">
        </div>
        <div class="col-md-2">
            <button type="submit" class="btn btn-primary w-100">Filtrar</button>
        </div>
        <div class="col-md-2">
            <a href="<?= url('admin/fornecedores') ?>" class="btn btn-outline-primary w-100">Limpar</a>
        </div>
    </div>
</form>

<div class="card-soft">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table align-middle" data-table>
                <thead>
                    <tr>
                        <th>Fornecedor</th>
                        <th>CNPJ</th>
                        <th>Contato</th>
                        <th>Cidade</th>
                        <th class="text-center">Produtos</th>
                        <th>Situacao</th>
                        <th class="text-end">Acoes</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($fornecedores as $fo): ?>
                    <tr>
                        <td>
                            <div class="fw-semibold"><?= e($fo['nome_fantasia'] ?: $fo['razao_social']) ?></div>
                            <div class="text-muted-2" style="font-size:.76rem"><?= e($fo['razao_social']) ?></div>
                        </td>
                        <td><?= e($fo['cnpj'] ?: '—') ?></td>
                        <td>
                            <div><?= e($fo['responsavel'] ?: '—') ?></div>
                            <div class="text-muted-2" style="font-size:.76rem"><?= e($fo['telefone'] ?: $fo['whatsapp'] ?: '') ?></div>
                        </td>
                        <td><?= e(trim(($fo['cidade'] ?: '') . ($fo['estado'] ? '/' . $fo['estado'] : '')) ?: '—') ?></td>
                        <td class="text-center"><span class="badge badge-soft-primary"><?= (int) $fo['total_produtos'] ?></span></td>
                        <td><span class="badge <?= (int) $fo['ativo'] === 1 ? 'bg-success' : 'bg-secondary' ?>"><?= (int) $fo['ativo'] === 1 ? 'Ativo' : 'Inativo' ?></span></td>
                        <td class="text-end">
                            <?php if (can('produtos.gerenciar')): ?>
                                <div class="dropdown">
                                    <button class="btn btn-sm btn-icon btn-outline-primary" data-bs-toggle="dropdown"><i class="bi bi-three-dots"></i></button>
                                    <ul class="dropdown-menu dropdown-menu-end">
                                        <li><a class="dropdown-item" href="<?= url('admin/fornecedores/' . $fo['id'] . '/editar') ?>"><i class="bi bi-pencil me-2"></i>Editar</a></li>
                                        <li><hr class="dropdown-divider"></li>
                                        <li>
                                            <form method="post" action="<?= url('admin/fornecedores/' . $fo['id'] . '/excluir') ?>" data-confirm="Desativar este fornecedor?">
                                                <?= csrf_field() ?>
                                                <button type="submit" class="dropdown-item text-danger"><i class="bi bi-trash me-2"></i>Desativar</button>
                                            </form>
                                        </li>
                                    </ul>
                                </div>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
