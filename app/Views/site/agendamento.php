<?php
$whatsapp = (string) setting('salon_whatsapp', '');
?>
<section class="page-hero">
    <div class="container">
        <div class="breadcrumb-mini mb-2"><a href="<?= url('/') ?>">Inicio</a> / Agendamento</div>
        <h1>Agende seu horario</h1>
        <p>Escolha o servico, a profissional e o melhor horario para voce. Rapido, facil e seguro.</p>
    </div>
</section>

<section class="section pt-4">
    <div class="container">
        <div class="booking-shell" id="booking-app"
             data-categorias="<?= url('api/categorias') ?>"
             data-servicos="<?= url('api/servicos') ?>"
             data-profissionais="<?= url('api/profissionais') ?>"
             data-horarios="<?= url('api/horarios') ?>"
             data-store="<?= url('agendamento') ?>">

            <div class="booking-steps">
                <div class="step active" data-step="1"><span class="num">1</span><span class="label">Servico</span></div>
                <div class="step" data-step="2"><span class="num">2</span><span class="label">Profissional</span></div>
                <div class="step" data-step="3"><span class="num">3</span><span class="label">Data e hora</span></div>
                <div class="step" data-step="4"><span class="num">4</span><span class="label">Seus dados</span></div>
            </div>

            <div class="row g-4">
                <div class="col-lg-8">
                    <div class="booking-card">
                        <form data-booking-form method="post" action="<?= url('agendamento') ?>">
                            <?= csrf_field() ?>
                            <div class="booking-body">

                            <div class="booking-pane active" data-pane="1">
                                <h2 class="h5 mb-1 text-center">Qual servico voce deseja?</h2>
                                <p class="text-muted-2 mb-3 text-center">Selecione uma categoria para filtrar ou escolha direto da lista.</p>
                                <div class="mb-3">
                                    <label class="form-label" for="categoria_id">Categoria</label>
                                    <select class="form-select" id="categoria_id" name="categoria_id">
                                        <option value="">Todas as categorias</option>
                                    </select>
                                </div>
                                <div class="choice-grid" data-servicos-grid>
                                    <div class="text-muted-2">Carregando servicos...</div>
                                </div>
                            </div>

                            <div class="booking-pane" data-pane="2">
                                <h2 class="h5 mb-1 text-center">Com quem voce quer ser atendida?</h2>
                                <p class="text-muted-2 mb-3 text-center">Mostramos apenas profissionais habilitadas para o servico escolhido.</p>
                                <div class="choice-grid" data-profissionais-grid>
                                    <div class="text-muted-2">Selecione um servico na etapa anterior.</div>
                                </div>
                            </div>

                            <div class="booking-pane" data-pane="3">
                                <h2 class="h5 mb-1">Escolha a data e o horario</h2>
                                <p class="text-muted-2 mb-3">Os horarios indisponiveis ja aparecem bloqueados.</p>
                                <div class="row g-3 align-items-end mb-3">
                                    <div class="col-sm-6">
                                        <label class="form-label" for="data">Data</label>
                                        <input type="date" class="form-control" id="data" name="data">
                                    </div>
                                    <div class="col-sm-6">
                                        <div class="form-text mt-0">Atendimento de acordo com a disponibilidade da profissional.</div>
                                    </div>
                                </div>
                                <div class="slots-head">
                                    <span class="form-label mb-0">Horarios disponiveis</span>
                                    <span class="slots-legend" data-slot-legend></span>
                                </div>
                                <div class="slots-panel" data-slots>
                                    <div class="slots-empty"><i class="bi bi-calendar3"></i><span>Selecione a data para ver os horarios.</span></div>
                                </div>
                            </div>

                            <div class="booking-pane" data-pane="4">
                                <h2 class="h5 mb-1">Seus dados</h2>
                                <p class="text-muted-2 mb-3">Usaremos o WhatsApp para confirmar e lembrar do seu horario.</p>
                                <div class="row g-3">
                                    <div class="col-12">
                                        <label class="form-label" for="nome">Nome completo *</label>
                                        <input type="text" class="form-control" id="nome" name="nome" required minlength="3" maxlength="150" value="<?= e(old('nome')) ?>">
                                    </div>
                                    <div class="col-sm-6">
                                        <label class="form-label" for="telefone">Telefone *</label>
                                        <input type="tel" class="form-control" id="telefone" name="telefone" required placeholder="(11) 99999-9999" value="<?= e(old('telefone')) ?>">
                                    </div>
                                    <div class="col-sm-6">
                                        <label class="form-label" for="whatsapp">WhatsApp *</label>
                                        <input type="tel" class="form-control" id="whatsapp" name="whatsapp" required placeholder="(11) 99999-9999" value="<?= e(old('whatsapp')) ?>">
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label" for="email">E-mail</label>
                                        <input type="email" class="form-control" id="email" name="email" placeholder="opcional" value="<?= e(old('email')) ?>">
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label" for="observacoes">Observacoes</label>
                                        <textarea class="form-control" id="observacoes" name="observacoes" rows="2" placeholder="Alguma preferencia ou informacao importante?"><?= e(old('observacoes')) ?></textarea>
                                    </div>
                                    <div class="col-12">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" id="consentimento" name="consentimento" value="1" required>
                                            <label class="form-check-label text-muted-2" for="consentimento" style="font-size:.86rem">
                                                Concordo com o tratamento dos meus dados conforme a
                                                <a href="<?= url('politica-de-privacidade') ?>" target="_blank">politica de privacidade</a>.
                                            </label>
                                        </div>
                                    </div>
                                    <div class="col-12">
                                        <div class="alert alert-info mb-0" data-review></div>
                                    </div>
                                </div>
                            </div>

                            <div class="booking-nav">
                                <button type="button" class="btn btn-outline-primary btn-pill" data-back><i class="bi bi-arrow-left me-1"></i> Voltar</button>
                                <button type="button" class="btn btn-primary btn-pill" data-next>Continuar <i class="bi bi-arrow-right ms-1"></i></button>
                                <button type="submit" class="btn btn-primary btn-pill" data-submit><i class="bi bi-check2-circle me-1"></i> Confirmar agendamento</button>
                            </div>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="col-lg-4">
                    <div class="booking-summary mb-3">
                        <h5 class="mb-3">Resumo do agendamento</h5>
                        <div data-summary></div>
                    </div>
                    <div class="card-soft mb-3"><div class="card-body">
                        <h6 class="mb-2"><i class="bi bi-info-circle text-primary me-1"></i> Bom saber</h6>
                        <ul class="text-muted-2 mb-0 ps-3" style="font-size:.85rem">
                            <li>Chegue com 10 minutos de antecedencia.</li>
                            <li>Cancelamentos com ate <?= (int) setting('politica_cancelamento_horas', 24) ?>h de antecedencia.</li>
                            <li>Voce recebera confirmacao pelo WhatsApp.</li>
                        </ul>
                    </div></div>
                    <?php if ($whatsapp !== ''): ?>
                        <div class="card-soft"><div class="card-body text-center">
                            <p class="text-muted-2 mb-2" style="font-size:.85rem">Prefere falar com a gente?</p>
                            <a href="<?= e(whatsapp_link($whatsapp, 'Ola! Gostaria de agendar um horario.')) ?>" target="_blank" rel="noopener" class="btn btn-outline-primary btn-pill w-100">
                                <i class="bi bi-whatsapp me-1"></i> WhatsApp
                            </a>
                        </div></div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>
