<?php
$editando = $cliente !== null;
$val = static fn (string $campo, string $padrao = ''): string => e(old($campo, $cliente[$campo] ?? $padrao));
$check = static fn (string $campo, int $padrao = 0): string => (int) old($campo, (string) ($cliente[$campo] ?? $padrao)) === 1 ? 'checked' : '';
$action = $editando ? url('admin/clientes/' . $cliente['id']) : url('admin/clientes');
?>
<div class="page-head d-flex flex-wrap justify-content-between align-items-end gap-2">
    <div>
        <h1><?= $editando ? 'Editar cliente' : 'Novo cliente' ?></h1>
        <div class="page-sub"><?= $editando ? 'Atualize os dados cadastrais e preferencias.' : 'Cadastre uma nova cliente no sistema.' ?></div>
    </div>
    <a href="<?= url('admin/clientes') ?>" class="btn btn-outline-primary"><i class="bi bi-arrow-left me-1"></i> Voltar</a>
</div>

<form method="post" action="<?= $action ?>">
    <?= csrf_field() ?>
    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card-soft mb-3">
                <div class="card-header"><i class="bi bi-person me-2"></i>Dados pessoais</div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-8">
                            <label class="form-label" for="nome">Nome completo *</label>
                            <input type="text" class="form-control" id="nome" name="nome" value="<?= $val('nome') ?>" required maxlength="150">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="cpf">CPF</label>
                            <input type="text" class="form-control" id="cpf" name="cpf" value="<?= $val('cpf') ?>" maxlength="14" placeholder="000.000.000-00">
                        </div>
                        <div class="col-md-5">
                            <label class="form-label" for="data_nascimento">Data de nascimento</label>
                            <input type="date" class="form-control" id="data_nascimento" name="data_nascimento" value="<?= $val('data_nascimento') ?>">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label" for="sexo">Sexo</label>
                            <select class="form-select" id="sexo" name="sexo">
                                <option value="">—</option>
                                <option value="F" <?= old('sexo', $cliente['sexo'] ?? '') === 'F' ? 'selected' : '' ?>>Feminino</option>
                                <option value="M" <?= old('sexo', $cliente['sexo'] ?? '') === 'M' ? 'selected' : '' ?>>Masculino</option>
                                <option value="O" <?= old('sexo', $cliente['sexo'] ?? '') === 'O' ? 'selected' : '' ?>>Outro</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="codigo">Codigo</label>
                            <input type="text" class="form-control" id="codigo" value="<?= e($cliente['codigo'] ?? 'Gerado automaticamente') ?>" disabled>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card-soft mb-3">
                <div class="card-header"><i class="bi bi-telephone me-2"></i>Contato</div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label" for="telefone">Telefone *</label>
                            <input type="tel" class="form-control" id="telefone" name="telefone" value="<?= $val('telefone') ?>" required maxlength="30">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="whatsapp">WhatsApp</label>
                            <input type="tel" class="form-control" id="whatsapp" name="whatsapp" value="<?= $val('whatsapp') ?>" maxlength="30">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="email">E-mail</label>
                            <input type="email" class="form-control" id="email" name="email" value="<?= $val('email') ?>" maxlength="150">
                        </div>
                    </div>
                </div>
            </div>

            <div class="card-soft mb-3">
                <div class="card-header"><i class="bi bi-geo-alt me-2"></i>Endereco</div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-3">
                            <label class="form-label" for="cep">CEP</label>
                            <input type="text" class="form-control" id="cep" name="cep" value="<?= $val('cep') ?>" maxlength="10">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="endereco">Endereco</label>
                            <input type="text" class="form-control" id="endereco" name="endereco" value="<?= $val('endereco') ?>" maxlength="180">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label" for="numero">Numero</label>
                            <input type="text" class="form-control" id="numero" name="numero" value="<?= $val('numero') ?>" maxlength="20">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="complemento">Complemento</label>
                            <input type="text" class="form-control" id="complemento" name="complemento" value="<?= $val('complemento') ?>" maxlength="80">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="bairro">Bairro</label>
                            <input type="text" class="form-control" id="bairro" name="bairro" value="<?= $val('bairro') ?>" maxlength="80">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label" for="cidade">Cidade</label>
                            <input type="text" class="form-control" id="cidade" name="cidade" value="<?= $val('cidade') ?>" maxlength="80">
                        </div>
                        <div class="col-md-1">
                            <label class="form-label" for="estado">UF</label>
                            <input type="text" class="form-control" id="estado" name="estado" value="<?= $val('estado') ?>" maxlength="2">
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card-soft mb-3">
                <div class="card-header"><i class="bi bi-sliders me-2"></i>Preferencias e status</div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label" for="preferencias">Preferencias</label>
                        <textarea class="form-control" id="preferencias" name="preferencias" rows="3" placeholder="Produtos, profissionais, horarios..."><?= $val('preferencias') ?></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="observacoes">Observacoes internas</label>
                        <textarea class="form-control" id="observacoes" name="observacoes" rows="3"><?= $val('observacoes') ?></textarea>
                    </div>
                    <div class="form-check form-switch mb-2">
                        <input class="form-check-input" type="checkbox" role="switch" id="vip" name="vip" value="1" <?= $check('vip') ?>>
                        <label class="form-check-label" for="vip">Cliente VIP</label>
                    </div>
                    <div class="form-check form-switch mb-2">
                        <input class="form-check-input" type="checkbox" role="switch" id="ativo" name="ativo" value="1" <?= $editando ? ($check('ativo', 1)) : 'checked' ?>>
                        <label class="form-check-label" for="ativo">Cadastro ativo</label>
                    </div>
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" role="switch" id="consentimento_lgpd" name="consentimento_lgpd" value="1" <?= $check('consentimento_lgpd') ?>>
                        <label class="form-check-label" for="consentimento_lgpd">Consentimento LGPD</label>
                    </div>
                    <div class="form-text mt-2">O consentimento autoriza o uso dos dados para agendamentos e comunicacoes.</div>
                </div>
            </div>

            <?php if ($editando): ?>
                <div class="card-soft">
                    <div class="card-header"><i class="bi bi-person-badge me-2"></i>Fidelidade</div>
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="text-muted-2">Pontos acumulados</span>
                            <span class="badge badge-soft-primary px-3 py-2"><?= (int) $cliente['pontos_fidelidade'] ?> pts</span>
                        </div>
                        <a href="<?= url('admin/fidelidade?cliente=' . $cliente['id']) ?>" class="btn btn-sm btn-outline-primary w-100">Gerenciar fidelidade</a>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="d-flex justify-content-end gap-2 mt-2">
        <a href="<?= url('admin/clientes') ?>" class="btn btn-outline-primary">Cancelar</a>
        <button type="submit" class="btn btn-primary"><i class="bi bi-check2 me-1"></i> <?= $editando ? 'Salvar alteracoes' : 'Cadastrar cliente' ?></button>
    </div>
</form>
