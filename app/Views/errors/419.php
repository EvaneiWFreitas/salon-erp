<?php
$mensagem = $mensagem ?? 'Sua sessao expirou por seguranca. Atualize a pagina e tente novamente.';
?>
<div class="text-center py-4">
    <i class="bi bi-hourglass-split text-primary" style="font-size:3rem"></i>
    <h4 class="mt-3">Sessao expirada</h4>
    <p class="text-muted-2">O formulario ficou aberto por muito tempo ou a pagina foi recarregada. Reenvie os dados.</p>
    <a href="javascript:history.back()" class="btn btn-primary btn-pill"><i class="bi bi-arrow-counterclockwise me-1"></i> Voltar e tentar novamente</a>
</div>
