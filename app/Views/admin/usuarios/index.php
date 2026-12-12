<?php ?>
<div class="page-head d-flex flex-wrap justify-content-between align-items-end gap-2">
    <div>
        <h1>Usuarios e acessos</h1>
        <div class="page-sub"><?= count($usuarios) ?> usuarios cadastrados</div>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= url('admin/usuarios/perfis') ?>" class="btn btn-outline-primary"><i class="bi bi-shield-lock me-1"></i> Perfis e permissoes</a>
        <?php if (can('usuarios.gerenciar')): ?>
            <a href="<?= url('admin/usuarios/novo') ?>" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i> Novo usuario</a>
        <?php endif; ?>
    </div>
</div>

<div class="card-soft">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table align-middle" data-table>
                <thead>
                    <tr>
                        <th>Usuario</th>
                        <th>Perfil</th>
                        <th>Profissional vinculado</th>
                        <th>Telefone</th>
                        <th>Ultimo acesso</th>
                        <th>Situacao</th>
                        <th class="text-end">Acoes</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($usuarios as $u): ?>
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <span class="avatar-initials avatar-sm"><?= e(mb_strtoupper(mb_substr($u['nome'], 0, 1))) ?></span>
                                <div>
                                    <div class="fw-semibold"><?= e($u['nome']) ?></div>
                                    <div class="text-muted-2" style="font-size:.76rem"><?= e($u['email']) ?></div>
                                </div>
                            </div>
                        </td>
                        <td><span class="badge badge-soft-primary"><?= e($u['perfil_nome'] ?: '—') ?></span></td>
                        <td><?= e($u['profissional_nome'] ?: '—') ?></td>
                        <td><?= e($u['telefone'] ?: '—') ?></td>
                        <td><?= !empty($u['ultimo_acesso']) ? datetime_br($u['ultimo_acesso']) : 'Nunca' ?></td>
                        <td><span class="badge <?= (int) $u['ativo'] === 1 ? 'bg-success' : 'bg-secondary' ?>"><?= (int) $u['ativo'] === 1 ? 'Ativo' : 'Inativo' ?></span></td>
                        <td class="text-end">
                            <?php if (can('usuarios.gerenciar')): ?>
                                <div class="dropdown">
                                    <button class="btn btn-sm btn-icon btn-outline-primary" data-bs-toggle="dropdown"><i class="bi bi-three-dots"></i></button>
                                    <ul class="dropdown-menu dropdown-menu-end">
                                        <li><a class="dropdown-item" href="<?= url('admin/usuarios/' . $u['id'] . '/editar') ?>"><i class="bi bi-pencil me-2"></i>Editar</a></li>
                                        <li><hr class="dropdown-divider"></li>
                                        <li>
                                            <form method="post" action="<?= url('admin/usuarios/' . $u['id'] . '/excluir') ?>" data-confirm="Desativar este usuario?">
                                                <?= csrf_field() ?>
                                                <button type="submit" class="dropdown-item text-danger"><i class="bi bi-person-x me-2"></i>Desativar</button>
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
