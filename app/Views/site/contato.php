<?php
$whatsapp = (string) setting('salon_whatsapp', '');
$telefone = (string) setting('salon_telefone', '');
$email = (string) setting('salon_email', '');
$endereco = trim((string) setting('salon_endereco', ''));
$numero = (string) setting('salon_numero', '');
$bairro = (string) setting('salon_bairro', '');
$cidade = (string) setting('salon_cidade', '');
$estado = (string) setting('salon_estado', '');
$cep = (string) setting('salon_cep', '');
$mapa = (string) setting('salon_mapa', '');
$mapaDias = [0 => 'Domingo', 1 => 'Segunda-feira', 2 => 'Terca-feira', 3 => 'Quarta-feira', 4 => 'Quinta-feira', 5 => 'Sexta-feira', 6 => 'Sabado'];
?>
<section class="page-hero">
    <div class="container">
        <div class="breadcrumb-mini mb-2"><a href="<?= url('/') ?>">Inicio</a> / Contato</div>
        <h1>Fale conosco</h1>
        <p>Estamos prontos para atender voce. Tire duvidas, agende ou venha nos visitar.</p>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-5">
                <div class="card-soft mb-3"><div class="card-body">
                    <h5 class="mb-3">Informacoes de contato</h5>
                    <ul class="list-unstyled mb-0 footer-contact" style="color:var(--ink)">
                        <?php if ($endereco !== ''): ?>
                            <li class="d-flex gap-2 mb-3"><i class="bi bi-geo-alt text-primary mt-1"></i><span><?= e($endereco) ?><?= $numero !== '' ? ', ' . e($numero) : '' ?><?= $bairro !== '' ? ' - ' . e($bairro) : '' ?><?= $cidade !== '' ? ', ' . e($cidade) : '' ?><?= $estado !== '' ? '/' . e($estado) : '' ?><?= $cep !== '' ? ' - CEP ' . e($cep) : '' ?></span></li>
                        <?php endif; ?>
                        <?php if ($telefone !== ''): ?>
                            <li class="d-flex gap-2 mb-3"><i class="bi bi-telephone text-primary mt-1"></i><span><?= e($telefone) ?></span></li>
                        <?php endif; ?>
                        <?php if ($whatsapp !== ''): ?>
                            <li class="d-flex gap-2 mb-3"><i class="bi bi-whatsapp text-primary mt-1"></i><span><?= e($whatsapp) ?></span></li>
                        <?php endif; ?>
                        <?php if ($email !== ''): ?>
                            <li class="d-flex gap-2 mb-0"><i class="bi bi-envelope text-primary mt-1"></i><span><?= e($email) ?></span></li>
                        <?php endif; ?>
                    </ul>
                </div></div>

                <?php if ($whatsapp !== ''): ?>
                    <a href="<?= e(whatsapp_link($whatsapp, 'Ola! Vim pelo site e gostaria de mais informacoes.')) ?>" target="_blank" rel="noopener" class="btn btn-primary w-100 btn-pill btn-lg">
                        <i class="bi bi-whatsapp me-1"></i> Conversar no WhatsApp
                    </a>
                <?php endif; ?>
                <a href="<?= url('agendamento') ?>" class="btn btn-outline-primary w-100 btn-pill mt-2">Agendar horario online</a>
            </div>

            <div class="col-lg-7">
                <div class="card-soft mb-3"><div class="card-body">
                    <h5 class="mb-3">Horario de funcionamento</h5>
                    <table class="table mb-0">
                        <tbody>
                        <?php foreach ($horarios as $h): ?>
                            <tr>
                                <td class="fw-semibold"><?= e($mapaDias[(int) $h['dia_semana']] ?? (string) $h['dia_semana']) ?></td>
                                <td class="text-end text-muted-2"><?= (int) $h['ativo'] === 1 ? hora_br($h['abre']) . ' as ' . hora_br($h['fecha']) : 'Fechado' ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (!$horarios): ?>
                            <tr><td class="text-muted-2">Consulte horarios pelo WhatsApp.</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div></div>

                <?php if ($mapa !== ''): ?>
                    <div class="card-soft overflow-hidden">
                        <?php if (str_contains($mapa, '<iframe')): ?>
                            <?= $mapa ?>
                        <?php else: ?>
                            <iframe src="<?= e($mapa) ?>" width="100%" height="320" style="border:0" loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="Localizacao"></iframe>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <div class="card-soft"><div class="card-body text-center py-5">
                        <i class="bi bi-map text-primary" style="font-size:2.4rem"></i>
                        <p class="text-muted-2 mb-0 mt-2">Mapa indisponivel. Entre em contato para obter a localizacao.</p>
                    </div></div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>
