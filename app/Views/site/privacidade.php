<?php
$texto = (string) setting('lgpd_texto', '');
if (trim($texto) === '') {
    $texto = "A sua privacidade e importante para nos. Coletamos apenas os dados necessarios para realizar o seu atendimento, como nome, telefone, WhatsApp e e-mail, utilizados exclusivamente para agendamentos, confirmacoes e comunicacoes relacionadas aos servicos.\n\nSeus dados nao sao vendidos ou compartilhados com terceiros para fins de marketing sem o seu consentimento. Utilizamos medidas de seguranca para proteger as informacoes armazenadas.\n\nVoce pode, a qualquer momento, solicitar a atualizacao, correcao ou exclusao dos seus dados entrando em contato com a nossa equipe. Ao utilizar nossos servicos e fornecer seus dados, voce concorda com esta politica.";
}
$paragrafos = preg_split('/\n{2,}/', trim($texto)) ?: [];
?>
<section class="page-hero">
    <div class="container">
        <div class="breadcrumb-mini mb-2"><a href="<?= url('/') ?>">Inicio</a> / Privacidade</div>
        <h1>Politica de privacidade</h1>
        <p>Transparencia e seguranca no tratamento dos seus dados pessoais, em conformidade com a LGPD.</p>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-9">
                <div class="card-soft"><div class="card-body p-4 p-lg-5">
                    <?php foreach ($paragrafos as $paragrafo): ?>
                        <p class="text-muted-2" style="line-height:1.8"><?= nl2br(e($paragrafo)) ?></p>
                    <?php endforeach; ?>

                    <hr class="my-4">
                    <h5 class="mb-3">Seus direitos</h5>
                    <p class="text-muted-2 mb-2">Voce pode solicitar a qualquer momento:</p>
                    <ul class="text-muted-2">
                        <li>Confirmacao da existencia de tratamento dos seus dados;</li>
                        <li>Acesso, correcao ou atualizacao dos dados;</li>
                        <li>Anonimizacao, bloqueio ou eliminacao de dados desnecessarios;</li>
                        <li>Revogacao do consentimento.</li>
                    </ul>
                    <p class="text-muted-2 mb-0">Ultima atualizacao: <?= date('d/m/Y') ?>.</p>
                </div></div>

                <div class="cta-band mt-4">
                    <div class="row align-items-center g-4">
                        <div class="col-lg-8">
                            <h2 class="h3 mb-2">Duvidas sobre seus dados?</h2>
                            <p class="mb-0 opacity-75">Fale com a nossa equipe e teremos prazer em ajudar.</p>
                        </div>
                        <div class="col-lg-4 text-lg-end">
                            <a href="<?= url('contato') ?>" class="btn btn-gold btn-pill">Fale conosco</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
