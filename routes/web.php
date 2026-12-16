<?php
/**
 * Definicao de todas as rotas da aplicacao.
 * Formato: Router::get(caminho, 'Controller@metodo', [middlewares]).
 */
declare(strict_types=1);

use App\Core\Router;

// ============================ SITE PUBLICO ============================
Router::get('/', 'SiteController@home');
Router::get('/servicos', 'SiteController@servicos');
Router::get('/profissionais', 'SiteController@profissionais');
Router::get('/galeria', 'SiteController@galeria');
Router::get('/contato', 'SiteController@contato');
Router::get('/politica-de-privacidade', 'SiteController@privacidade');
Router::get('/agendamento', 'SiteController@agendamento');
Router::get('/agendamento/confirmacao/{codigo}', 'SiteController@confirmacao');
Router::get('/consultar', 'SiteController@consultar');

// APIs publicas (AJAX) e acoes de agendamento
Router::get('/api/categorias', 'BookingController@categorias');
Router::get('/api/servicos', 'BookingController@servicos');
Router::get('/api/profissionais', 'BookingController@profissionais');
Router::post('/api/horarios', 'BookingController@horarios');
Router::post('/agendamento', 'BookingController@store');
Router::post('/consultar/cancelar', 'BookingController@cancelar');
Router::post('/consultar/alterar', 'BookingController@alterar');

// ============================ AUTENTICACAO ============================
Router::get('/admin/login', 'AuthController@form', ['guest']);
Router::post('/admin/login', 'AuthController@login', ['guest']);
Router::post('/admin/logout', 'AuthController@logout', ['auth']);

// ============================ DASHBOARD ============================
Router::get('/admin', 'DashboardController@index', ['auth', 'permission:dashboard.ver']);
Router::get('/admin/dashboard/dados', 'DashboardController@dados', ['auth', 'permission:dashboard.ver']);

// ============================ CLIENTES ============================
Router::get('/admin/clientes', 'ClienteController@index', ['auth', 'permission:clientes.ver']);
Router::get('/admin/clientes/buscar', 'ClienteController@buscar', ['auth', 'permission:clientes.ver']);
Router::get('/admin/clientes/novo', 'ClienteController@create', ['auth', 'permission:clientes.gerenciar']);
Router::post('/admin/clientes', 'ClienteController@store', ['auth', 'permission:clientes.gerenciar']);
Router::get('/admin/clientes/{id}', 'ClienteController@show', ['auth', 'permission:clientes.ver']);
Router::get('/admin/clientes/{id}/editar', 'ClienteController@edit', ['auth', 'permission:clientes.gerenciar']);
Router::post('/admin/clientes/{id}', 'ClienteController@update', ['auth', 'permission:clientes.gerenciar']);
Router::post('/admin/clientes/{id}/excluir', 'ClienteController@delete', ['auth', 'permission:clientes.gerenciar']);
Router::post('/admin/clientes/{id}/anonimizar', 'ClienteController@anonimizar', ['auth', 'permission:clientes.gerenciar']);

// ============================ PROFISSIONAIS ============================
Router::get('/admin/profissionais', 'ProfissionalController@index', ['auth', 'permission:profissionais.ver']);
Router::get('/admin/profissionais/novo', 'ProfissionalController@create', ['auth', 'permission:profissionais.gerenciar']);
Router::post('/admin/profissionais', 'ProfissionalController@store', ['auth', 'permission:profissionais.gerenciar']);
Router::get('/admin/profissionais/{id}/editar', 'ProfissionalController@edit', ['auth', 'permission:profissionais.gerenciar']);
Router::get('/admin/profissionais/{id}/agenda', 'ProfissionalController@agenda', ['auth', 'permission:profissionais.ver']);
Router::post('/admin/profissionais/{id}', 'ProfissionalController@update', ['auth', 'permission:profissionais.gerenciar']);
Router::post('/admin/profissionais/{id}/excluir', 'ProfissionalController@delete', ['auth', 'permission:profissionais.gerenciar']);
Router::post('/admin/profissionais/{id}/disponibilidade', 'ProfissionalController@salvarDisponibilidade', ['auth', 'permission:profissionais.gerenciar']);
Router::post('/admin/profissionais/{id}/bloqueios', 'ProfissionalController@storeBloqueio', ['auth', 'permission:profissionais.gerenciar']);
Router::post('/admin/bloqueios/{id}/excluir', 'ProfissionalController@removerBloqueio', ['auth', 'permission:profissionais.gerenciar']);

// ============================ SERVICOS ============================
Router::get('/admin/servicos', 'ServicoController@index', ['auth', 'permission:servicos.ver']);
Router::get('/admin/servicos/novo', 'ServicoController@create', ['auth', 'permission:servicos.gerenciar']);
Router::post('/admin/servicos', 'ServicoController@store', ['auth', 'permission:servicos.gerenciar']);
Router::post('/admin/servicos/categorias', 'ServicoController@storeCategoria', ['auth', 'permission:servicos.gerenciar']);
Router::post('/admin/servicos/categorias/{id}', 'ServicoController@updateCategoria', ['auth', 'permission:servicos.gerenciar']);
Router::post('/admin/servicos/categorias/{id}/excluir', 'ServicoController@deleteCategoria', ['auth', 'permission:servicos.gerenciar']);
Router::get('/admin/servicos/{id}/editar', 'ServicoController@edit', ['auth', 'permission:servicos.gerenciar']);
Router::post('/admin/servicos/{id}', 'ServicoController@update', ['auth', 'permission:servicos.gerenciar']);
Router::post('/admin/servicos/{id}/excluir', 'ServicoController@delete', ['auth', 'permission:servicos.gerenciar']);

// ============================ AGENDAMENTOS ============================
Router::get('/admin/agendamentos', 'AgendamentoController@index', ['auth', 'permission:agendamentos.ver']);
Router::get('/admin/agendamentos/eventos', 'AgendamentoController@eventos', ['auth', 'permission:agendamentos.ver']);
Router::get('/admin/agendamentos/novo', 'AgendamentoController@create', ['auth', 'permission:agendamentos.gerenciar']);
Router::post('/admin/agendamentos', 'AgendamentoController@store', ['auth', 'permission:agendamentos.gerenciar']);
Router::get('/admin/agendamentos/{id}/editar', 'AgendamentoController@edit', ['auth', 'permission:agendamentos.gerenciar']);
Router::get('/admin/agendamentos/{id}/concluir', 'AgendamentoController@formConcluir', ['auth', 'permission:agendamentos.gerenciar']);
Router::get('/admin/agendamentos/{id}', 'AgendamentoController@show', ['auth', 'permission:agendamentos.ver']);
Router::post('/admin/agendamentos/{id}', 'AgendamentoController@update', ['auth', 'permission:agendamentos.gerenciar']);
Router::post('/admin/agendamentos/{id}/status', 'AgendamentoController@status', ['auth', 'permission:agendamentos.gerenciar']);
Router::post('/admin/agendamentos/{id}/excluir', 'AgendamentoController@delete', ['auth', 'permission:agendamentos.gerenciar']);
Router::post('/admin/agendamentos/{id}/mover', 'AgendamentoController@mover', ['auth', 'permission:agendamentos.gerenciar']);
Router::post('/admin/agendamentos/{id}/concluir', 'AgendamentoController@concluir', ['auth', 'permission:agendamentos.gerenciar']);
Router::post('/admin/agendamentos/{id}/lembrete', 'AgendamentoController@lembrete', ['auth', 'permission:agendamentos.gerenciar']);

// ============================ PRODUTOS / ESTOQUE / VENDAS ============================
Router::get('/admin/produtos', 'ProdutoController@index', ['auth', 'permission:produtos.ver']);
Router::get('/admin/produtos/novo', 'ProdutoController@create', ['auth', 'permission:produtos.gerenciar']);
Router::post('/admin/produtos', 'ProdutoController@store', ['auth', 'permission:produtos.gerenciar']);
Router::post('/admin/produtos/categorias', 'ProdutoController@storeCategoria', ['auth', 'permission:produtos.gerenciar']);
Router::post('/admin/produtos/categorias/{id}', 'ProdutoController@updateCategoria', ['auth', 'permission:produtos.gerenciar']);
Router::post('/admin/produtos/categorias/{id}/excluir', 'ProdutoController@deleteCategoria', ['auth', 'permission:produtos.gerenciar']);
Router::get('/admin/produtos/vendas', 'ProdutoController@vendas', ['auth', 'permission:produtos.ver']);
Router::get('/admin/produtos/vendas/nova', 'ProdutoController@novaVenda', ['auth', 'permission:produtos.gerenciar']);
Router::post('/admin/produtos/vendas', 'ProdutoController@storeVenda', ['auth', 'permission:produtos.gerenciar']);
Router::post('/admin/produtos/vendas/{id}/cancelar', 'ProdutoController@cancelarVenda', ['auth', 'permission:produtos.gerenciar']);
Router::get('/admin/produtos/vendas/{id}', 'ProdutoController@showVenda', ['auth', 'permission:produtos.ver']);
Router::get('/admin/produtos/{id}/movimentacoes', 'ProdutoController@movimentacoes', ['auth', 'permission:produtos.ver']);
Router::post('/admin/produtos/{id}/movimentar', 'ProdutoController@movimentar', ['auth', 'permission:produtos.gerenciar']);
Router::post('/admin/produtos/{id}/movimentacoes/{movId}/editar', 'ProdutoController@atualizarMovimentacao', ['auth', 'permission:produtos.gerenciar']);
Router::post('/admin/produtos/{id}/movimentacoes/{movId}/excluir', 'ProdutoController@excluirMovimentacao', ['auth', 'permission:produtos.gerenciar']);
Router::get('/admin/produtos/{id}/editar', 'ProdutoController@edit', ['auth', 'permission:produtos.gerenciar']);
Router::post('/admin/produtos/{id}', 'ProdutoController@update', ['auth', 'permission:produtos.gerenciar']);
Router::post('/admin/produtos/{id}/excluir', 'ProdutoController@delete', ['auth', 'permission:produtos.gerenciar']);

// ============================ FORNECEDORES ============================
Router::get('/admin/fornecedores', 'FornecedorController@index', ['auth', 'permission:fornecedores.ver']);
Router::get('/admin/fornecedores/novo', 'FornecedorController@create', ['auth', 'permission:fornecedores.gerenciar']);
Router::post('/admin/fornecedores', 'FornecedorController@store', ['auth', 'permission:fornecedores.gerenciar']);
Router::get('/admin/fornecedores/{id}/editar', 'FornecedorController@edit', ['auth', 'permission:fornecedores.gerenciar']);
Router::post('/admin/fornecedores/{id}', 'FornecedorController@update', ['auth', 'permission:fornecedores.gerenciar']);
Router::post('/admin/fornecedores/{id}/excluir', 'FornecedorController@delete', ['auth', 'permission:fornecedores.gerenciar']);

// ============================ COMPRAS DE FORNECEDORES ============================
Router::get('/admin/compras', 'CompraController@index', ['auth', 'permission:produtos.ver']);
Router::get('/admin/compras/nova', 'CompraController@create', ['auth', 'permission:produtos.gerenciar']);
Router::post('/admin/compras', 'CompraController@store', ['auth', 'permission:produtos.gerenciar']);
Router::post('/admin/compras/{id}/receber', 'CompraController@receber', ['auth', 'permission:produtos.gerenciar']);
Router::post('/admin/compras/{id}/cancelar', 'CompraController@cancelar', ['auth', 'permission:produtos.gerenciar']);
Router::post('/admin/compras/{id}/excluir', 'CompraController@delete', ['auth', 'permission:produtos.gerenciar']);
Router::get('/admin/compras/{id}', 'CompraController@show', ['auth', 'permission:produtos.ver']);

// ============================ FINANCEIRO ============================
Router::get('/admin/financeiro', 'FinanceiroController@index', ['auth', 'permission:financeiro.ver']);
Router::get('/admin/financeiro/receber', 'FinanceiroController@receber', ['auth', 'permission:financeiro.ver']);
Router::post('/admin/financeiro/receber/{id}/pagar', 'FinanceiroController@pagarReceber', ['auth', 'permission:financeiro.gerenciar']);
Router::get('/admin/financeiro/receber/{id}/detalhes', 'FinanceiroController@receberDetalhes', ['auth', 'permission:financeiro.ver']);
Router::post('/admin/financeiro/receber/{id}/excluir', 'FinanceiroController@excluirReceber', ['auth', 'permission:financeiro.gerenciar']);
Router::get('/admin/financeiro/pagar', 'FinanceiroController@pagar', ['auth', 'permission:financeiro.ver']);
Router::get('/admin/financeiro/pagar/nova', 'FinanceiroController@novaConta', ['auth', 'permission:financeiro.gerenciar']);
Router::post('/admin/financeiro/pagar', 'FinanceiroController@storeConta', ['auth', 'permission:financeiro.gerenciar']);
Router::post('/admin/financeiro/pagar/{id}/quitar', 'FinanceiroController@quitarConta', ['auth', 'permission:financeiro.gerenciar']);
Router::post('/admin/financeiro/pagar/{id}/excluir', 'FinanceiroController@excluirConta', ['auth', 'permission:financeiro.gerenciar']);
Router::get('/admin/financeiro/despesas', 'FinanceiroController@despesas', ['auth', 'permission:financeiro.ver']);
Router::post('/admin/financeiro/despesas', 'FinanceiroController@storeDespesa', ['auth', 'permission:financeiro.gerenciar']);
Router::post('/admin/financeiro/despesas/{id}/excluir', 'FinanceiroController@excluirDespesa', ['auth', 'permission:financeiro.gerenciar']);
Router::get('/admin/financeiro/caixa', 'FinanceiroController@caixa', ['auth', 'permission:financeiro.ver']);
Router::post('/admin/financeiro/caixa/abrir', 'FinanceiroController@abrirCaixa', ['auth', 'permission:financeiro.gerenciar']);
Router::post('/admin/financeiro/caixa/fechar', 'FinanceiroController@fecharCaixa', ['auth', 'permission:financeiro.gerenciar']);
Router::get('/admin/financeiro/caixa/{id}/detalhes', 'FinanceiroController@caixaDetalhes', ['auth', 'permission:financeiro.ver']);
Router::post('/admin/financeiro/caixa/{id}/excluir', 'FinanceiroController@excluirCaixa', ['auth', 'permission:financeiro.gerenciar']);
Router::get('/admin/financeiro/fluxo', 'FinanceiroController@fluxo', ['auth', 'permission:financeiro.ver']);
Router::get('/admin/financeiro/fluxo/pagamento/{id}/detalhes', 'FinanceiroController@pagamentoDetalhes', ['auth', 'permission:financeiro.ver']);
Router::post('/admin/financeiro/fluxo/pagamento/{id}/excluir', 'FinanceiroController@excluirPagamento', ['auth', 'permission:financeiro.gerenciar']);

// ============================ COMISSOES ============================
Router::get('/admin/comissoes', 'ComissaoController@index', ['auth', 'permission:comissoes.ver']);
Router::post('/admin/comissoes/pagar-periodo', 'ComissaoController@pagarPeriodo', ['auth', 'permission:comissoes.gerenciar']);
Router::post('/admin/comissoes/{id}/pagar', 'ComissaoController@pagar', ['auth', 'permission:comissoes.gerenciar']);

// ============================ FIDELIDADE ============================
Router::get('/admin/fidelidade', 'FidelidadeController@index', ['auth', 'permission:fidelidade.ver']);
Router::post('/admin/fidelidade/pontos', 'FidelidadeController@adicionarPontos', ['auth', 'permission:fidelidade.gerenciar']);
Router::post('/admin/fidelidade/resgatar', 'FidelidadeController@resgatar', ['auth', 'permission:fidelidade.gerenciar']);
Router::get('/admin/fidelidade/cupons', 'FidelidadeController@cupons', ['auth', 'permission:fidelidade.ver']);
Router::post('/admin/fidelidade/cupons', 'FidelidadeController@storeCupom', ['auth', 'permission:fidelidade.gerenciar']);
Router::post('/admin/fidelidade/cupons/{id}/alternar', 'FidelidadeController@alternarCupom', ['auth', 'permission:fidelidade.gerenciar']);
Router::post('/admin/fidelidade/cupons/{id}/excluir', 'FidelidadeController@excluirCupom', ['auth', 'permission:fidelidade.gerenciar']);

// ============================ RELATORIOS ============================
Router::get('/admin/relatorios', 'RelatorioController@index', ['auth', 'permission:relatorios.ver']);
Router::get('/admin/relatorios/gerar', 'RelatorioController@gerar', ['auth', 'permission:relatorios.ver']);
Router::get('/admin/relatorios/exportar', 'RelatorioController@exportar', ['auth', 'permission:relatorios.ver']);

// ============================ USUARIOS E PERFIS ============================
Router::get('/admin/usuarios', 'UsuarioController@index', ['auth', 'permission:usuarios.ver']);
Router::get('/admin/usuarios/novo', 'UsuarioController@create', ['auth', 'permission:usuarios.gerenciar']);
Router::post('/admin/usuarios', 'UsuarioController@store', ['auth', 'permission:usuarios.gerenciar']);
Router::get('/admin/usuarios/perfis', 'UsuarioController@perfis', ['auth', 'permission:usuarios.ver']);
Router::post('/admin/usuarios/perfis/{id}', 'UsuarioController@salvarPerfil', ['auth', 'permission:usuarios.gerenciar']);
Router::get('/admin/usuarios/{id}/editar', 'UsuarioController@edit', ['auth', 'permission:usuarios.gerenciar']);
Router::post('/admin/usuarios/{id}', 'UsuarioController@update', ['auth', 'permission:usuarios.gerenciar']);
Router::post('/admin/usuarios/{id}/excluir', 'UsuarioController@delete', ['auth', 'permission:usuarios.gerenciar']);

// ============================ CONFIGURACOES / SISTEMA ============================
Router::get('/admin/configuracoes', 'ConfiguracaoController@index', ['auth', 'permission:configuracoes.ver']);
Router::post('/admin/configuracoes/salvar', 'ConfiguracaoController@salvar', ['auth', 'permission:configuracoes.gerenciar']);
Router::post('/admin/configuracoes/senha', 'ConfiguracaoController@alterarSenha', ['auth']);
Router::get('/admin/configuracoes/identidade', 'ConfiguracaoController@identidade', ['auth', 'permission:configuracoes.ver']);
Router::post('/admin/configuracoes/identidade', 'ConfiguracaoController@salvarIdentidade', ['auth', 'permission:configuracoes.gerenciar']);
Router::post('/admin/configuracoes/identidade/remover', 'ConfiguracaoController@removerIdentidade', ['auth', 'permission:configuracoes.gerenciar']);
Router::get('/admin/configuracoes/whatsapp', 'ConfiguracaoController@whatsapp', ['auth', 'permission:configuracoes.ver']);
Router::post('/admin/configuracoes/whatsapp/salvar', 'ConfiguracaoController@salvarWhatsapp', ['auth', 'permission:configuracoes.gerenciar']);
Router::post('/admin/configuracoes/whatsapp/testar', 'ConfiguracaoController@testarWhatsapp', ['auth', 'permission:configuracoes.gerenciar']);
Router::get('/admin/configuracoes/notificacoes', 'ConfiguracaoController@notificacoes', ['auth', 'permission:configuracoes.ver']);
Router::get('/admin/configuracoes/horarios', 'ConfiguracaoController@horarios', ['auth', 'permission:configuracoes.ver']);
Router::post('/admin/configuracoes/horarios', 'ConfiguracaoController@salvarHorarios', ['auth', 'permission:configuracoes.gerenciar']);
Router::get('/admin/configuracoes/logs', 'ConfiguracaoController@logs', ['auth', 'permission:logs.ver']);
Router::post('/admin/configuracoes/backup', 'ConfiguracaoController@backup', ['auth', 'permission:configuracoes.gerenciar']);
Router::get('/admin/configuracoes/backup/download/{file}', 'ConfiguracaoController@downloadBackup', ['auth', 'permission:configuracoes.ver']);
Router::post('/admin/configuracoes/backup/{file}/excluir', 'ConfiguracaoController@excluirBackup', ['auth', 'permission:configuracoes.gerenciar']);

// ============================ CONTEUDO DO SITE ============================
Router::get('/admin/site', 'ConteudoController@index', ['auth', 'permission:site.gerenciar']);
Router::post('/admin/site/depoimentos', 'ConteudoController@storeDepoimento', ['auth', 'permission:site.gerenciar']);
Router::post('/admin/site/depoimentos/{id}/excluir', 'ConteudoController@deleteDepoimento', ['auth', 'permission:site.gerenciar']);
Router::post('/admin/site/galeria', 'ConteudoController@uploadGaleria', ['auth', 'permission:site.gerenciar']);
Router::get('/admin/site/galeria', 'ConteudoController@galeria', ['auth', 'permission:site.gerenciar']);
Router::post('/admin/site/galeria/{id}', 'ConteudoController@updateGaleria', ['auth', 'permission:site.gerenciar']);
Router::post('/admin/site/galeria/{id}/excluir', 'ConteudoController@deleteGaleria', ['auth', 'permission:site.gerenciar']);
Router::get('/admin/site/carrossel', 'ConteudoController@carrossel', ['auth', 'permission:site.gerenciar']);
Router::post('/admin/site/carrossel', 'ConteudoController@storeCarrossel', ['auth', 'permission:site.gerenciar']);
Router::post('/admin/site/carrossel/{id}', 'ConteudoController@updateCarrossel', ['auth', 'permission:site.gerenciar']);
Router::post('/admin/site/carrossel/{id}/excluir', 'ConteudoController@deleteCarrossel', ['auth', 'permission:site.gerenciar']);
Router::get('/admin/site/fundos', 'ConteudoController@fundos', ['auth', 'permission:site.gerenciar']);
Router::post('/admin/site/fundos', 'ConteudoController@storeFundo', ['auth', 'permission:site.gerenciar']);
Router::post('/admin/site/fundos/{id}', 'ConteudoController@updateFundo', ['auth', 'permission:site.gerenciar']);
Router::post('/admin/site/fundos/{id}/excluir', 'ConteudoController@deleteFundo', ['auth', 'permission:site.gerenciar']);
