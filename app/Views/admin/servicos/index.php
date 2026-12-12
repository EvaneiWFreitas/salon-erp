<?php
?>
<div class="page-head d-flex flex-wrap justify-content-between align-items-end gap-2">
    <div>
        <h1>Servicos</h1>
        <div class="page-sub">Catalogo de servicos, precos, duracao e categorias.</div>
    </div>
    <?php if (can('servicos.gerenciar')): ?>
        <a href="<?= url('admin/servicos/novo') ?>" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i> Novo servico</a>
    <?php endif; ?>
</div>

<div class="row g-3">
    <div class="col-lg-9">
        <div class="card-soft">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" data-table>
                    <thead>
                        <tr>
                            <th>Servico</th>
                            <th>Categoria</th>
                            <th class="text-end">Preco</th>
                            <th class="text-center">Duracao</th>
                            <th class="text-center">Profissionais</th>
                            <th class="text-center">Agendamentos</th>
                            <th>Situacao</th>
                            <th class="text-end">Acoes</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($servicos as $s): ?>
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <?php if (!empty($s['foto'])): ?>
                                        <img src="<?= e(upload_url($s['foto'])) ?>" alt="" class="avatar-sm" style="border-radius:10px">
                                    <?php else: ?>
                                        <span class="avatar-initials" style="border-radius:10px"><i class="bi bi-stars"></i></span>
                                    <?php endif; ?>
                                    <div>
                                        <span class="fw-semibold d-block"><?= e($s['nome']) ?></span>
                                        <span class="text-muted-2" style="font-size:.75rem"><?= e(mb_strimwidth((string) $s['descricao'], 0, 60, '...')) ?></span>
                                    </div>
                                </div>
                            </td>
                            <td class="text-muted-2" style="font-size:.85rem"><?= e($s['categoria_nome'] ?: 'Sem categoria') ?></td>
                            <td class="text-end fw-semibold"><?= money($s['preco']) ?></td>
                            <td class="text-center"><?= (int) $s['duracao_minutos'] ?> min</td>
                            <td class="text-center"><?= (int) $s['total_profissionais'] ?></td>
                            <td class="text-center text-muted-2"><?= (int) $s['total_agendamentos'] ?></td>
                            <td><?= (int) $s['ativo'] === 1 ? '<span class="badge badge-soft-success">Ativo</span>' : '<span class="badge badge-soft-secondary">Inativo</span>' ?></td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-1">
                                    <?php if (can('servicos.gerenciar')): ?>
                                        <a href="<?= url('admin/servicos/' . $s['id'] . '/editar') ?>" class="btn btn-sm btn-outline-primary btn-icon"><i class="bi bi-pencil"></i></a>
                                        <?php if ((int) $s['ativo'] === 1): ?>
                                            <form method="post" action="<?= url('admin/servicos/' . $s['id'] . '/excluir') ?>" class="d-inline" data-confirm="Desativar este servico?">
                                                <?= csrf_field() ?>
                                                <button type="submit" class="btn btn-sm btn-outline-danger btn-icon"><i class="bi bi-x-lg"></i></button>
                                            </form>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php if (!$servicos): ?><div class="empty-state"><i class="bi bi-stars"></i>Nenhum servico cadastrado.</div><?php endif; ?>
        </div>
    </div>

    <div class="col-lg-3">
        <div class="card-soft">
            <div class="card-header"><i class="bi bi-tags me-2"></i>Categorias</div>
            <div class="card-body">
                <?php foreach ($categorias as $c): ?>
                    <div class="py-2 border-bottom">
                        <div class="d-flex justify-content-between align-items-center gap-2">
                            <span class="fw-semibold" style="font-size:.88rem"><?= e($c['nome']) ?></span>
                            <?php if (can('servicos.gerenciar')): ?>
                                <span class="d-flex gap-1">
                                    <button class="btn btn-sm btn-outline-primary btn-icon" type="button" data-bs-toggle="collapse" data-bs-target="#catEdit<?= (int) $c['id'] ?>"><i class="bi bi-pencil"></i></button>
                                    <form method="post" action="<?= url('admin/servicos/categorias/' . $c['id'] . '/excluir') ?>" data-confirm="Excluir esta categoria? Os servicos ficarao sem categoria.">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-sm btn-outline-danger btn-icon"><i class="bi bi-trash"></i></button>
                                    </form>
                                </span>
                            <?php endif; ?>
                        </div>
                        <?php if (!empty($c['descricao'])): ?><div class="text-muted-2" style="font-size:.75rem"><?= e($c['descricao']) ?></div><?php endif; ?>
                        <?php if (can('servicos.gerenciar')): ?>
                            <div class="collapse mt-2" id="catEdit<?= (int) $c['id'] ?>">
                                <form method="post" action="<?= url('admin/servicos/categorias/' . $c['id']) ?>" class="vstack gap-2">
                                    <?= csrf_field() ?>
                                    <input type="text" class="form-control form-control-sm" name="nome" value="<?= e($c['nome']) ?>" required>
                                    <input type="text" class="form-control form-control-sm" name="descricao" value="<?= e($c['descricao'] ?? '') ?>" placeholder="Descricao">
                                    <button type="submit" class="btn btn-sm btn-primary">Salvar</button>
                                </form>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
                <?php if (!$categorias): ?><div class="text-muted-2 py-2" style="font-size:.85rem">Nenhuma categoria cadastrada.</div><?php endif; ?>

                <?php if (can('servicos.gerenciar')): ?>
                    <form method="post" action="<?= url('admin/servicos/categorias') ?>" class="vstack gap-2 mt-3">
                        <?= csrf_field() ?>
                        <div class="fw-semibold" style="font-size:.82rem">Nova categoria</div>
                        <input type="text" class="form-control form-control-sm" name="nome" placeholder="Nome da categoria" required>
                        <input type="text" class="form-control form-control-sm" name="descricao" placeholder="Descricao (opcional)">
                        <button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-plus-lg me-1"></i> Adicionar</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
