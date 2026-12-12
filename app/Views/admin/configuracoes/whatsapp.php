<?php
$v = function (string $chave, $padrao = '') use ($cfg) {
    return (string) ($cfg[$chave] ?? $padrao);
};
$statusInfo = [
    'enviado' => ['Enviado', 'success'],
    'erro' => ['Erro', 'danger'],
    'nao_configurado' => ['Nao configurado', 'secondary'],
];
?>
<div class="page-head d-flex flex-wrap justify-content-between align-items-end gap-2">
    <div>
        <h1>Integracao WhatsApp</h1>
        <div class="page-sub">Conexao com a API oficial do WhatsApp Cloud (Meta).</div>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= url('admin/configuracoes/notificacoes') ?>" class="btn btn-outline-primary"><i class="bi bi-bell me-1"></i> Notificacoes</a>
        <a href="<?= url('admin/configuracoes') ?>" class="btn btn-outline-primary"><i class="bi bi-gear me-1"></i> Configuracoes</a>
    </div>
</div>

<div class="alert <?= $configurado ? 'alert-success' : 'alert-warning' ?>">
    <i class="bi <?= $configurado ? 'bi-check2-circle' : 'bi-exclamation-triangle' ?> me-2"></i>
    <?= $configurado ? 'Integracao configurada. As mensagens serao enviadas pela API oficial.' : 'Integracao ainda nao configurada. Preencha phone_id e token de acesso para ativar os envios.' ?>
</div>

<form method="post" action="<?= url('admin/configuracoes/whatsapp/salvar') ?>">
    <?= csrf_field() ?>
    <div class="row g-3">
        <div class="col-lg-7">
            <div class="card-soft mb-3">
                <div class="card-header">Credenciais da API</div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="whatsapp_numero_salao">Numero do salao (destino dos avisos)</label>
                            <input type="text" class="form-control" id="whatsapp_numero_salao" name="whatsapp_numero_salao" value="<?= e($v('whatsapp_numero_salao')) ?>" placeholder="5511999999999">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="whatsapp_phone_id">Phone Number ID</label>
                            <input type="text" class="form-control" id="whatsapp_phone_id" name="whatsapp_phone_id" value="<?= e($v('whatsapp_phone_id')) ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="whatsapp_api_version">Versao da API</label>
                            <input type="text" class="form-control" id="whatsapp_api_version" name="whatsapp_api_version" value="<?= e($v('whatsapp_api_version', 'v20.0')) ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="whatsapp_token">Token de acesso</label>
                            <input type="password" class="form-control" id="whatsapp_token" name="whatsapp_token" placeholder="<?= $v('whatsapp_token') !== '' ? 'Configurado - digite para substituir' : 'Token permanente ou temporario' ?>" autocomplete="off">
                        </div>
                        <div class="col-12">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" role="switch" id="whatsapp_ativo" name="whatsapp_ativo" value="1" <?= $v('whatsapp_ativo') === '1' ? 'checked' : '' ?>>
                                <label class="form-check-label" for="whatsapp_ativo">Ativar envio de mensagens pelo WhatsApp</label>
                            </div>
                            <div class="form-check form-switch mt-2">
                                <input class="form-check-input" type="checkbox" role="switch" id="whatsapp_notificar_cliente" name="whatsapp_notificar_cliente" value="1" <?= $v('whatsapp_notificar_cliente') === '1' ? 'checked' : '' ?>>
                                <label class="form-check-label" for="whatsapp_notificar_cliente">Enviar mensagens tambem para as clientes</label>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card-soft">
                <div class="card-header">Modelos de mensagem</div>
                <div class="card-body">
                    <div class="alert alert-info" style="font-size:.85rem">
                        Variaveis disponiveis: <code>{cliente}</code> <code>{servico}</code> <code>{profissional}</code> <code>{data}</code> <code>{hora}</code> <code>{codigo}</code> <code>{valor}</code> <code>{salao}</code> <code>{endereco}</code> <code>{telefone}</code> <code>{whatsapp}</code>
                    </div>
                    <?php
                    $modelos = [
                        'whatsapp_msg_novo' => 'Novo agendamento (para o salao)',
                        'whatsapp_msg_cliente' => 'Confirmacao (para a cliente)',
                        'whatsapp_msg_confirmado' => 'Agendamento confirmado',
                        'whatsapp_msg_cancelado' => 'Agendamento cancelado',
                        'whatsapp_msg_alterado' => 'Agendamento alterado',
                        'whatsapp_msg_lembrete' => 'Lembrete do agendamento',
                    ];
                    foreach ($modelos as $chave => $label): ?>
                        <div class="mb-3">
                            <label class="form-label" for="<?= e($chave) ?>"><?= e($label) ?></label>
                            <textarea class="form-control" id="<?= e($chave) ?>" name="<?= e($chave) ?>" rows="3"><?= e($v($chave)) ?></textarea>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <?php if (can('configuracoes.gerenciar')): ?>
                <div class="card-soft mb-3">
                    <div class="card-body">
                        <button type="submit" class="btn btn-primary w-100"><i class="bi bi-check2 me-1"></i> Salvar configuracoes</button>
                    </div>
                </div>
            <?php endif; ?>

            <div class="card-soft mb-3">
                <div class="card-header">Testar envio</div>
                <div class="card-body">
                    <form method="post" action="<?= url('admin/configuracoes/whatsapp/testar') ?>">
                        <?= csrf_field() ?>
                        <label class="form-label" for="numero_teste">Numero para teste</label>
                        <input type="text" class="form-control mb-2" id="numero_teste" name="numero" placeholder="<?= e($v('whatsapp_numero_salao', '5511999999999')) ?>">
                        <button type="submit" class="btn btn-outline-primary w-100"><i class="bi bi-send me-1"></i> Enviar mensagem de teste</button>
                    </form>
                </div>
            </div>

            <div class="card-soft">
                <div class="card-header">Ultimos envios</div>
                <div class="card-body py-2">
                    <?php foreach ($notificacoes as $n): ?>
                        <?php $info = $statusInfo[$n['status']] ?? [ucfirst($n['status']), 'secondary']; ?>
                        <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                            <div>
                                <div style="font-size:.84rem"><?= e($n['tipo']) ?><?= $n['agendamento_codigo'] ? ' · ' . e($n['agendamento_codigo']) : '' ?></div>
                                <div class="text-muted-2" style="font-size:.72rem"><?= datetime_br($n['created_at']) ?></div>
                            </div>
                            <span class="badge bg-<?= e($info[1]) ?>"><?= e($info[0]) ?></span>
                        </div>
                    <?php endforeach; ?>
                    <?php if (!$notificacoes): ?><div class="text-muted-2 py-2 text-center">Nenhum envio registrado.</div><?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</form>
