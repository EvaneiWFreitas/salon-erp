<?php
$emailOld = old('email');
?>
<div class="mb-4">
    <h2 class="h4 mb-1">Bem-vindo(a) de volta</h2>
    <p class="text-muted-2 mb-0">Informe suas credenciais para acessar o painel de gestao.</p>
</div>

<form method="post" action="<?= url('admin/login') ?>" novalidate>
    <?= csrf_field() ?>
    <div class="mb-3">
        <label class="form-label" for="email">E-mail</label>
        <div class="input-group">
            <span class="input-group-text bg-white"><i class="bi bi-envelope"></i></span>
            <input type="email" class="form-control" id="email" name="email" value="<?= e($emailOld) ?>" placeholder="voce@salao.com.br" required autofocus>
        </div>
    </div>
    <div class="mb-3">
        <label class="form-label" for="senha">Senha</label>
        <div class="input-group">
            <span class="input-group-text bg-white"><i class="bi bi-lock"></i></span>
            <input type="password" class="form-control" id="senha" name="senha" placeholder="Sua senha" required minlength="6">
            <button class="btn btn-outline-primary" type="button" id="toggleSenha" tabindex="-1" aria-label="Mostrar senha"><i class="bi bi-eye"></i></button>
        </div>
    </div>
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div class="form-check">
            <input class="form-check-input" type="checkbox" id="lembrar" checked disabled>
            <label class="form-check-label text-muted-2" for="lembrar" style="font-size:.85rem">Manter conectado</label>
        </div>
        <span class="text-muted-2" style="font-size:.8rem" data-bs-toggle="tooltip" title="Solicite a redefinicao ao administrador">Esqueceu a senha?</span>
    </div>
    <button type="submit" class="btn btn-primary w-100 py-2">
        <i class="bi bi-box-arrow-in-right me-1"></i> Entrar no painel
    </button>
</form>

<div class="text-center text-muted-2 mt-4" style="font-size:.78rem">
    Acesso restrito a equipe autorizada. Tentativas invalidas sao registradas.
</div>

<script>
document.getElementById('toggleSenha').addEventListener('click', function () {
    const input = document.getElementById('senha');
    const icon = this.querySelector('i');
    const isPassword = input.type === 'password';
    input.type = isPassword ? 'text' : 'password';
    icon.className = isPassword ? 'bi bi-eye-slash' : 'bi bi-eye';
});
</script>
