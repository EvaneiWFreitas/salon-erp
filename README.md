# Studio Bella - ERP para Salao de Beleza

Sistema completo de gestao para salao de beleza em PHP 8.2+ e MySQL, com site publico, agendamento online, integracao real com a API oficial do WhatsApp (Cloud API) e painel administrativo completo.

## Requisitos

- PHP 8.2+ (extensoes: pdo_mysql, curl, mbstring, fileinfo)
- MySQL 8 / MariaDB 10.4+
- Apache com mod_rewrite (ou Nginx equivalente)
- Composer (opcional, apenas para autoload PSR-4 proprio)

## Instalacao

1. Copie o projeto para o servidor web (ex.: `C:\xampp\htdocs\salon-erp`).
2. Crie o banco e importe a estrutura com dados iniciais:
   ```
   C:\xampp\mysql\bin\mysql.exe -u root -e "source C:/xampp/htdocs/salon-erp/database/salon_erp.sql"
   ```
3. Ajuste as credenciais em `.env` (baseado em `.env.example`):
   ```
   APP_URL=http://localhost/salon-erp/public
   DB_HOST=127.0.0.1
   DB_NAME=salon_erp
   DB_USER=root
   DB_PASS=
   ```
4. Acesse `http://localhost/salon-erp/public/`.

### Acesso inicial

- Painel: `http://localhost/salon-erp/public/admin/login`
- E-mail: `admin@studiobella.com.br`
- Senha: `admin123`

Altere a senha em Configuracoes > Seguranca apos o primeiro acesso.

## Funcionalidades

### Site publico
- Home com hero, servicos em destaque, profissionais, galeria, depoimentos e CTA de agendamento.
- Agendamento online em 4 etapas (servico -> profissional -> data/hora -> dados), com verificacao de disponibilidade em tempo real.
- Consulta de agendamento por codigo, com alteracao e cancelamento.
- Paginas de servicos, profissionais, galeria, contato e politica de privacidade (LGPD).

### Painel administrativo
- Dashboard com indicadores, graficos (Chart.js) e listas de apoio.
- Agenda com calendario (FullCalendar), arrastar-e-soltar, filtros e conclusao de atendimento.
- Clientes, profissionais (horarios, disponibilidade, bloqueios), servicos e categorias.
- Produtos, estoque com movimentacoes, fornecedores e PDV de vendas.
- Compras de fornecedores (entrada de mercadoria, custo medio, recebimento e estorno de estoque).
- Financeiro: contas a receber, contas a pagar, despesas, caixa (abertura/fechamento) e fluxo de caixa.
- Comissoes individuais e por periodo.
- Fidelidade: pontos, resgates e cupons; aniversariantes do mes.
- Relatorios gerenciais com exportacao CSV e PDF.
- Usuarios, perfis e matriz de permissoes.
- Configuracoes gerais, agendamento, fidelidade, LGPD, backup e logs de auditoria.
- Gestao de conteudo do site: depoimentos e galeria.

### Integracao WhatsApp
- Envio pela API oficial (Meta Cloud API) via cURL.
- Mensagens de novo agendamento, confirmacao, cancelamento, alteracao e lembrete.
- Todos os envios sao registrados em `notificacoes` com status (`enviado`, `erro`, `nao_configurado`).
- Configure Phone Number ID e token em Configuracoes > WhatsApp e use o botao de teste.

## Estrutura

```
app/
  Controllers/   Regras de negocio por modulo
  Core/          Router, Database, View, Auth, Csrf, Validator, etc.
  Helpers/       Funcoes globais (url, money, settings, ...)
  Services/      Disponibilidade, WhatsApp, Comissoes, Backup
  Views/         Layouts, parciais, site, admin e erros
config/          Configuracao carregada do .env
database/        Schema e seeds (salon_erp.sql)
public/          Document root (index.php, assets, uploads)
routes/          Tabela de rotas
storage/         Logs e backups (fora do document root)
```

## Seguranca

- CSRF global em todas as requisicoes POST.
- Senhas com `password_hash` (bcrypt) e bloqueio apos 5 tentativas de login.
- Permissoes por perfil (`permission:chave`) e auditoria em `logs_sistema`.
- Uploads validados por tipo/tamanho e servidos de `public/assets/uploads` sem execucao de scripts.
- Views escapam saida com `e()`; SQL sempre preparado via PDO.

## Backup

Configuracoes > Backup gera um dump `.sql` completo em `storage/backups` sem depender de `mysqldump`, com download e exclusao pela interface.

## Tarefas agendadas (lembretes automaticos)

O script `scripts/enviar_lembretes.php` envia, via WhatsApp, lembretes para os agendamentos pendentes/confirmados do dia seguinte (ou de `--dias=N`), sem reenviar duplicados:

```
php scripts/enviar_lembretes.php
php scripts/enviar_lembretes.php --dias=2
```

No Windows, crie uma tarefa no Task Scheduler apontando para:

```
C:\xampp\php\php.exe C:\xampp\htdocs\salon-erp\scripts\enviar_lembretes.php
```

Todos os envios ficam registrados em Configuracoes > Notificacoes.
# salon-erp
