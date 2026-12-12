<?php
$f = $filtros;
?>
<div class="page-head d-flex flex-wrap justify-content-between align-items-end gap-2">
    <div>
        <h1>Produtos e estoque</h1>
        <div class="page-sub"><?= count($produtos) ?> produtos &middot; <?= (int) $totalBaixo ?> com estoque baixo</div>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= url('admin/compras') ?>" class="btn btn-outline-primary"><i class="bi bi-box-arrow-in-down me-1"></i> Compras</a>
        <a href="<?= url('admin/produtos/vendas') ?>" class="btn btn-outline-primary"><i class="bi bi-receipt me-1"></i> Vendas</a>
        <?php if (can('produtos.gerenciar')): ?>
            <a href="<?= url('admin/produtos/novo') ?>" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i> Novo produto</a>
        <?php endif; ?>
    </div>
</div>

<form class="filters-bar" method="get" action="<?= url('admin/produtos') ?>">
    <div class="row g-2 align-items-end">
        <div class="col-md-4">
            <label class="form-label">Buscar</label>
            <input type="text" class="form-control" name="q" value="<?= e($f['q']) ?>" placeholder="Nome, marca ou codigo de barras">
        </div>
        <div class="col-md-3">
            <label class="form-label">Categoria</label>
            <select class="form-select" name="categoria_id">
                <option value="0">Todas</option>
                <?php foreach ($categorias as $c): ?>
                    <option value="<?= (int) $c['id'] ?>" <?= (int) $f['categoria_id'] === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['nome']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <div class="form-check form-switch mt-4">
                <input class="form-check-input" type="checkbox" role="switch" id="baixo" name="baixo" value="1" <?= $f['baixo'] === '1' ? 'checked' : '' ?>>
                <label class="form-check-label" for="baixo">Somente estoque baixo</label>
            </div>
        </div>
        <div class="col-md-2 d-flex gap-2">
            <button type="submit" class="btn btn-primary flex-grow-1">Filtrar</button>
            <a href="<?= url('admin/produtos') ?>" class="btn btn-outline-primary"><i class="bi bi-x-lg"></i></a>
        </div>
    </div>
</form>

<div class="card-soft">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table align-middle" data-table>
                <thead>
                    <tr>
                        <th>Produto</th>
                        <th>Categoria</th>
                        <th class="text-center">Estoque</th>
                        <th class="text-end">Custo</th>
                        <th class="text-end">Preco</th>
                        <th>Fornecedor</th>
                        <th class="text-end">Acoes</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($produtos as $p): ?>
                    <?php $baixoEstoque = (int) $p['estoque'] <= (int) $p['estoque_minimo']; ?>
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <?php if (!empty($p['foto'])): ?>
                                    <img src="<?= e(upload_url($p['foto'])) ?>" alt="" class="rounded" style="width:40px;height:40px;object-fit:cover">
                                <?php else: ?>
                                    <span class="avatar-initials avatar-sm"><i class="bi bi-box-seam"></i></span>
                                <?php endif; ?>
                                <div>
                                    <div class="fw-semibold"><?= e($p['nome']) ?></div>
                                    <div class="text-muted-2" style="font-size:.76rem">
                                        <?= e($p['marca'] ?: 'Sem marca') ?>
                                        <?php if (!empty($p['codigo_barras'])): ?> &middot; <?= e($p['codigo_barras']) ?><?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </td>
                        <td><?= e($p['categoria_nome'] ?: '—') ?></td>
                        <td class="text-center">
                            <span class="badge <?= $baixoEstoque ? 'bg-danger' : 'bg-success' ?>"><?= (int) $p['estoque'] ?></span>
                            <div class="text-muted-2" style="font-size:.7rem">min. <?= (int) $p['estoque_minimo'] ?></div>
                        </td>
                        <td class="text-end"><?= money($p['custo']) ?></td>
                        <td class="text-end fw-semibold"><?= money($p['preco']) ?></td>
                        <td><?= e($p['fornecedor_nome'] ?: '—') ?></td>
                        <td class="text-end">
                            <div class="dropdown">
                                <button class="btn btn-sm btn-icon btn-outline-primary" data-bs-toggle="dropdown"><i class="bi bi-three-dots"></i></button>
                                <ul class="dropdown-menu dropdown-menu-end">
                                    <li><a class="dropdown-item" href="<?= url('admin/produtos/' . $p['id'] . '/movimentacoes') ?>"><i class="bi bi-arrow-left-right me-2"></i>Movimentacoes</a></li>
                                    <?php if (can('produtos.gerenciar')): ?>
                                        <li><a class="dropdown-item" href="<?= url('admin/produtos/' . $p['id'] . '/editar') ?>"><i class="bi bi-pencil me-2"></i>Editar</a></li>
                                        <li><hr class="dropdown-divider"></li>
                                        <li>
                                            <form method="post" action="<?= url('admin/produtos/' . $p['id'] . '/excluir') ?>" data-confirm="Desativar este produto?">
                                                <?= csrf_field() ?>
                                                <button type="submit" class="dropdown-item text-danger"><i class="bi bi-trash me-2"></i>Desativar</button>
                                            </form>
                                        </li>
                                    <?php endif; ?>
                                </ul>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="card-soft mt-3">
    <div class="card-header"><i class="bi bi-tags me-2"></i>Categorias de produtos</div>
    <div class="card-body">
        <div class="row g-2">
            <?php foreach ($categorias as $c): ?>
                <div class="col-md-4">
                    <div class="border rounded p-2">
                        <div class="d-flex justify-content-between align-items-center gap-2">
                            <span class="fw-semibold" style="font-size:.88rem"><?= e($c['nome']) ?></span>
                            <?php if (can('produtos.gerenciar')): ?>
                                <span class="d-flex gap-1">
                                    <button class="btn btn-sm btn-outline-primary btn-icon" type="button" data-bs-toggle="collapse" data-bs-target="#catProd<?= (int) $c['id'] ?>"><i class="bi bi-pencil"></i></button>
                                    <form method="post" action="<?= url('admin/produtos/categorias/' . $c['id'] . '/excluir') ?>" data-confirm="Excluir esta categoria? Os produtos ficarao sem categoria.">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-sm btn-outline-danger btn-icon"><i class="bi bi-trash"></i></button>
                                    </form>
                                </span>
                            <?php endif; ?>
                        </div>
                        <?php if (can('produtos.gerenciar')): ?>
                            <div class="collapse mt-2" id="catProd<?= (int) $c['id'] ?>">
                                <form method="post" action="<?= url('admin/produtos/categorias/' . $c['id']) ?>" class="d-flex gap-2">
                                    <?= csrf_field() ?>
                                    <input type="text" class="form-control form-control-sm" name="nome" value="<?= e($c['nome']) ?>" required>
                                    <button type="submit" class="btn btn-sm btn-primary">Salvar</button>
                                </form>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <?php if (!$categorias): ?><div class="text-muted-2 py-2" style="font-size:.85rem">Nenhuma categoria cadastrada.</div><?php endif; ?>

        <?php if (can('produtos.gerenciar')): ?>
            <form method="post" action="<?= url('admin/produtos/categorias') ?>" class="row g-2 align-items-end mt-3">
                <?= csrf_field() ?>
                <div class="col-md-6">
                    <label class="form-label">Nova categoria</label>
                    <input type="text" class="form-control" name="nome" placeholder="Nome da categoria" required>
                </div>
                <div class="col-md-3">
                    <button type="submit" class="btn btn-primary w-100"><i class="bi bi-plus-lg me-1"></i> Adicionar</button>
                </div>
            </form>
        <?php endif; ?>
    </div>
</div>
