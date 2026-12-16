-- =========================================================
-- SALON ERP - Banco de dados completo (MySQL/MariaDB)
-- Instalacao: mysql -u root -e "source caminho/salon_erp.sql"
-- =========================================================
CREATE DATABASE IF NOT EXISTS salon_erp CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE salon_erp;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS logs_sistema;
DROP TABLE IF EXISTS notificacoes;
DROP TABLE IF EXISTS hero_backgrounds;
DROP TABLE IF EXISTS carrossel;
DROP TABLE IF EXISTS galeria;
DROP TABLE IF EXISTS depoimentos;
DROP TABLE IF EXISTS fidelidade;
DROP TABLE IF EXISTS cupons;
DROP TABLE IF EXISTS comissoes;
DROP TABLE IF EXISTS pagamentos;
DROP TABLE IF EXISTS despesas;
DROP TABLE IF EXISTS contas_pagar;
DROP TABLE IF EXISTS contas_receber;
DROP TABLE IF EXISTS caixa_movimentos;
DROP TABLE IF EXISTS caixa;
DROP TABLE IF EXISTS atendimento_produtos;
DROP TABLE IF EXISTS atendimentos;
DROP TABLE IF EXISTS itens_venda;
DROP TABLE IF EXISTS vendas;
DROP TABLE IF EXISTS itens_compra;
DROP TABLE IF EXISTS compras;
DROP TABLE IF EXISTS movimentacoes_estoque;
DROP TABLE IF EXISTS produtos;
DROP TABLE IF EXISTS categorias_produtos;
DROP TABLE IF EXISTS fornecedores;
DROP TABLE IF EXISTS historico_agendamentos;
DROP TABLE IF EXISTS agendamentos;
DROP TABLE IF EXISTS bloqueios_agenda;
DROP TABLE IF EXISTS disponibilidade_profissionais;
DROP TABLE IF EXISTS horarios_funcionamento;
DROP TABLE IF EXISTS profissional_servicos;
DROP TABLE IF EXISTS servicos;
DROP TABLE IF EXISTS categorias_servicos;
DROP TABLE IF EXISTS profissionais;
DROP TABLE IF EXISTS clientes;
DROP TABLE IF EXISTS usuarios;
DROP TABLE IF EXISTS perfil_permissoes;
DROP TABLE IF EXISTS permissoes;
DROP TABLE IF EXISTS perfis;
DROP TABLE IF EXISTS configuracoes;

-- ---------------------------------------------------------
-- USUARIOS E PERMISSOES
-- ---------------------------------------------------------
CREATE TABLE perfis (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nome VARCHAR(80) NOT NULL UNIQUE,
  descricao VARCHAR(255) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE permissoes (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  chave VARCHAR(80) NOT NULL UNIQUE,
  nome VARCHAR(120) NOT NULL,
  modulo VARCHAR(60) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE perfil_permissoes (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  perfil_id INT UNSIGNED NOT NULL,
  permissao_id INT UNSIGNED NOT NULL,
  UNIQUE KEY uq_perfil_permissao (perfil_id, permissao_id),
  CONSTRAINT fk_pp_perfil FOREIGN KEY (perfil_id) REFERENCES perfis(id) ON DELETE CASCADE,
  CONSTRAINT fk_pp_permissao FOREIGN KEY (permissao_id) REFERENCES permissoes(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE usuarios (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nome VARCHAR(150) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  senha VARCHAR(255) NOT NULL,
  perfil_id INT UNSIGNED NULL,
  profissional_id INT UNSIGNED NULL,
  telefone VARCHAR(30) NULL,
  ativo TINYINT(1) NOT NULL DEFAULT 1,
  tentativas_login INT NOT NULL DEFAULT 0,
  bloqueado_ate DATETIME NULL,
  ultimo_acesso DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL,
  CONSTRAINT fk_usuarios_perfil FOREIGN KEY (perfil_id) REFERENCES perfis(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- CLIENTES
-- ---------------------------------------------------------
CREATE TABLE clientes (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  codigo VARCHAR(20) NOT NULL UNIQUE,
  nome VARCHAR(150) NOT NULL,
  cpf VARCHAR(14) NULL UNIQUE,
  data_nascimento DATE NULL,
  sexo ENUM('F','M','O') NULL,
  telefone VARCHAR(30) NULL,
  whatsapp VARCHAR(30) NULL,
  email VARCHAR(150) NULL,
  cep VARCHAR(10) NULL,
  endereco VARCHAR(180) NULL,
  numero VARCHAR(20) NULL,
  complemento VARCHAR(80) NULL,
  bairro VARCHAR(80) NULL,
  cidade VARCHAR(80) NULL,
  estado CHAR(2) NULL,
  observacoes TEXT NULL,
  preferencias TEXT NULL,
  pontos_fidelidade INT NOT NULL DEFAULT 0,
  vip TINYINT(1) NOT NULL DEFAULT 0,
  consentimento_lgpd TINYINT(1) NOT NULL DEFAULT 0,
  ativo TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL,
  INDEX idx_clientes_nome (nome),
  INDEX idx_clientes_whatsapp (whatsapp)
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- PROFISSIONAIS E SERVICOS
-- ---------------------------------------------------------
CREATE TABLE profissionais (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nome VARCHAR(150) NOT NULL,
  cpf VARCHAR(14) NULL,
  telefone VARCHAR(30) NULL,
  email VARCHAR(150) NULL,
  endereco VARCHAR(200) NULL,
  especialidades VARCHAR(255) NULL,
  foto VARCHAR(255) NULL,
  comissao_percentual DECIMAL(5,2) NOT NULL DEFAULT 40.00,
  ativo TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL
) ENGINE=InnoDB;

CREATE TABLE categorias_servicos (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nome VARCHAR(100) NOT NULL,
  descricao VARCHAR(255) NULL,
  ativo TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE servicos (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  categoria_id INT UNSIGNED NULL,
  nome VARCHAR(150) NOT NULL,
  descricao TEXT NULL,
  preco DECIMAL(10,2) NOT NULL DEFAULT 0,
  duracao_minutos INT NOT NULL DEFAULT 30,
  comissao_percentual DECIMAL(5,2) NULL,
  foto VARCHAR(255) NULL,
  ativo TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL,
  CONSTRAINT fk_servicos_categoria FOREIGN KEY (categoria_id) REFERENCES categorias_servicos(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE profissional_servicos (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  profissional_id INT UNSIGNED NOT NULL,
  servico_id INT UNSIGNED NOT NULL,
  UNIQUE KEY uq_prof_servico (profissional_id, servico_id),
  CONSTRAINT fk_ps_prof FOREIGN KEY (profissional_id) REFERENCES profissionais(id) ON DELETE CASCADE,
  CONSTRAINT fk_ps_servico FOREIGN KEY (servico_id) REFERENCES servicos(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE horarios_funcionamento (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  dia_semana TINYINT NOT NULL UNIQUE,
  abre TIME NOT NULL DEFAULT '09:00:00',
  fecha TIME NOT NULL DEFAULT '19:00:00',
  ativo TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE disponibilidade_profissionais (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  profissional_id INT UNSIGNED NOT NULL,
  dia_semana TINYINT NOT NULL,
  hora_inicio TIME NOT NULL,
  hora_fim TIME NOT NULL,
  intervalo_inicio TIME NULL,
  intervalo_fim TIME NULL,
  ativo TINYINT(1) NOT NULL DEFAULT 1,
  UNIQUE KEY uq_disp_prof_dia (profissional_id, dia_semana),
  CONSTRAINT fk_disp_prof FOREIGN KEY (profissional_id) REFERENCES profissionais(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE bloqueios_agenda (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  profissional_id INT UNSIGNED NULL,
  data_inicio DATETIME NOT NULL,
  data_fim DATETIME NOT NULL,
  tipo ENUM('folga','ferias','feriado','outro') NOT NULL DEFAULT 'outro',
  motivo VARCHAR(255) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_bloqueio_prof FOREIGN KEY (profissional_id) REFERENCES profissionais(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- AGENDAMENTOS
-- ---------------------------------------------------------
CREATE TABLE agendamentos (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  codigo VARCHAR(20) NOT NULL UNIQUE,
  cliente_id INT UNSIGNED NOT NULL,
  profissional_id INT UNSIGNED NOT NULL,
  servico_id INT UNSIGNED NOT NULL,
  data DATE NOT NULL,
  hora_inicio TIME NOT NULL,
  hora_fim TIME NOT NULL,
  status ENUM('pendente','confirmado','concluido','cancelado','faltou') NOT NULL DEFAULT 'pendente',
  origem ENUM('online','manual') NOT NULL DEFAULT 'online',
  valor DECIMAL(10,2) NOT NULL DEFAULT 0,
  observacoes TEXT NULL,
  motivo_cancelamento VARCHAR(255) NULL,
  criado_por INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL,
  INDEX idx_ag_data (data),
  INDEX idx_ag_prof_data (profissional_id, data, status),
  INDEX idx_ag_cliente (cliente_id),
  CONSTRAINT fk_ag_cliente FOREIGN KEY (cliente_id) REFERENCES clientes(id),
  CONSTRAINT fk_ag_prof FOREIGN KEY (profissional_id) REFERENCES profissionais(id),
  CONSTRAINT fk_ag_servico FOREIGN KEY (servico_id) REFERENCES servicos(id)
) ENGINE=InnoDB;

CREATE TABLE historico_agendamentos (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  agendamento_id INT UNSIGNED NOT NULL,
  usuario_id INT UNSIGNED NULL,
  acao VARCHAR(60) NOT NULL,
  detalhes TEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_hist_ag FOREIGN KEY (agendamento_id) REFERENCES agendamentos(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- FORNECEDORES / PRODUTOS / ESTOQUE
-- ---------------------------------------------------------
CREATE TABLE fornecedores (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  razao_social VARCHAR(180) NOT NULL,
  nome_fantasia VARCHAR(180) NULL,
  cnpj VARCHAR(20) NULL,
  responsavel VARCHAR(120) NULL,
  telefone VARCHAR(30) NULL,
  whatsapp VARCHAR(30) NULL,
  email VARCHAR(150) NULL,
  cep VARCHAR(10) NULL,
  endereco VARCHAR(180) NULL,
  numero VARCHAR(20) NULL,
  bairro VARCHAR(80) NULL,
  cidade VARCHAR(80) NULL,
  estado CHAR(2) NULL,
  observacoes TEXT NULL,
  ativo TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE categorias_produtos (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nome VARCHAR(100) NOT NULL,
  ativo TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE produtos (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  codigo_barras VARCHAR(60) NULL,
  nome VARCHAR(150) NOT NULL,
  descricao TEXT NULL,
  categoria_id INT UNSIGNED NULL,
  marca VARCHAR(100) NULL,
  fornecedor_id INT UNSIGNED NULL,
  custo DECIMAL(10,2) NOT NULL DEFAULT 0,
  preco DECIMAL(10,2) NOT NULL DEFAULT 0,
  estoque INT NOT NULL DEFAULT 0,
  estoque_minimo INT NOT NULL DEFAULT 0,
  validade DATE NULL,
  lote VARCHAR(60) NULL,
  localizacao VARCHAR(120) NULL,
  foto VARCHAR(255) NULL,
  ativo TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL,
  INDEX idx_produtos_nome (nome),
  CONSTRAINT fk_produtos_categoria FOREIGN KEY (categoria_id) REFERENCES categorias_produtos(id) ON DELETE SET NULL,
  CONSTRAINT fk_produtos_fornecedor FOREIGN KEY (fornecedor_id) REFERENCES fornecedores(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE movimentacoes_estoque (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  produto_id INT UNSIGNED NOT NULL,
  tipo ENUM('entrada','saida','ajuste','consumo') NOT NULL,
  quantidade INT NOT NULL,
  custo_unitario DECIMAL(10,2) NULL,
  motivo VARCHAR(255) NULL,
  referencia_tipo VARCHAR(40) NULL,
  referencia_id INT UNSIGNED NULL,
  usuario_id INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_mov_produto FOREIGN KEY (produto_id) REFERENCES produtos(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE compras (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  fornecedor_id INT UNSIGNED NULL,
  usuario_id INT UNSIGNED NULL,
  data DATE NOT NULL,
  total DECIMAL(10,2) NOT NULL DEFAULT 0,
  status ENUM('pendente','recebida','cancelada') NOT NULL DEFAULT 'recebida',
  observacoes TEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_compras_fornecedor FOREIGN KEY (fornecedor_id) REFERENCES fornecedores(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE itens_compra (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  compra_id INT UNSIGNED NOT NULL,
  produto_id INT UNSIGNED NOT NULL,
  quantidade INT NOT NULL,
  custo_unitario DECIMAL(10,2) NOT NULL,
  total DECIMAL(10,2) NOT NULL,
  CONSTRAINT fk_ic_compra FOREIGN KEY (compra_id) REFERENCES compras(id) ON DELETE CASCADE,
  CONSTRAINT fk_ic_produto FOREIGN KEY (produto_id) REFERENCES produtos(id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- VENDAS / ATENDIMENTOS
-- ---------------------------------------------------------
CREATE TABLE cupons (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  codigo VARCHAR(40) NOT NULL UNIQUE,
  tipo ENUM('percentual','fixo') NOT NULL DEFAULT 'percentual',
  valor DECIMAL(10,2) NOT NULL,
  validade DATE NULL,
  uso_maximo INT NOT NULL DEFAULT 0,
  usos INT NOT NULL DEFAULT 0,
  ativo TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE vendas (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  cliente_id INT UNSIGNED NULL,
  profissional_id INT UNSIGNED NULL,
  usuario_id INT UNSIGNED NULL,
  cupom_id INT UNSIGNED NULL,
  data DATETIME NOT NULL,
  subtotal DECIMAL(10,2) NOT NULL DEFAULT 0,
  desconto DECIMAL(10,2) NOT NULL DEFAULT 0,
  total DECIMAL(10,2) NOT NULL DEFAULT 0,
  forma_pagamento VARCHAR(30) NOT NULL DEFAULT 'dinheiro',
  status ENUM('paga','pendente','cancelada') NOT NULL DEFAULT 'paga',
  observacoes TEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_vendas_cliente FOREIGN KEY (cliente_id) REFERENCES clientes(id) ON DELETE SET NULL,
  CONSTRAINT fk_vendas_prof FOREIGN KEY (profissional_id) REFERENCES profissionais(id) ON DELETE SET NULL,
  CONSTRAINT fk_vendas_cupom FOREIGN KEY (cupom_id) REFERENCES cupons(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE itens_venda (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  venda_id INT UNSIGNED NOT NULL,
  produto_id INT UNSIGNED NOT NULL,
  quantidade INT NOT NULL,
  preco_unitario DECIMAL(10,2) NOT NULL,
  total DECIMAL(10,2) NOT NULL,
  CONSTRAINT fk_iv_venda FOREIGN KEY (venda_id) REFERENCES vendas(id) ON DELETE CASCADE,
  CONSTRAINT fk_iv_produto FOREIGN KEY (produto_id) REFERENCES produtos(id)
) ENGINE=InnoDB;

CREATE TABLE atendimentos (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  agendamento_id INT UNSIGNED NULL,
  cliente_id INT UNSIGNED NOT NULL,
  profissional_id INT UNSIGNED NOT NULL,
  data DATETIME NOT NULL,
  valor_servicos DECIMAL(10,2) NOT NULL DEFAULT 0,
  valor_produtos DECIMAL(10,2) NOT NULL DEFAULT 0,
  desconto DECIMAL(10,2) NOT NULL DEFAULT 0,
  total DECIMAL(10,2) NOT NULL DEFAULT 0,
  observacoes TEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_at_ag FOREIGN KEY (agendamento_id) REFERENCES agendamentos(id) ON DELETE SET NULL,
  CONSTRAINT fk_at_cliente FOREIGN KEY (cliente_id) REFERENCES clientes(id),
  CONSTRAINT fk_at_prof FOREIGN KEY (profissional_id) REFERENCES profissionais(id)
) ENGINE=InnoDB;

CREATE TABLE atendimento_produtos (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  atendimento_id INT UNSIGNED NOT NULL,
  produto_id INT UNSIGNED NOT NULL,
  quantidade INT NOT NULL,
  custo_unitario DECIMAL(10,2) NOT NULL DEFAULT 0,
  CONSTRAINT fk_ap_at FOREIGN KEY (atendimento_id) REFERENCES atendimentos(id) ON DELETE CASCADE,
  CONSTRAINT fk_ap_produto FOREIGN KEY (produto_id) REFERENCES produtos(id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- FINANCEIRO
-- ---------------------------------------------------------
CREATE TABLE contas_receber (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  cliente_id INT UNSIGNED NULL,
  atendimento_id INT UNSIGNED NULL,
  venda_id INT UNSIGNED NULL,
  descricao VARCHAR(200) NOT NULL,
  valor DECIMAL(10,2) NOT NULL,
  vencimento DATE NOT NULL,
  status ENUM('pendente','paga','cancelado') NOT NULL DEFAULT 'pendente',
  pago_em DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_cr_status (status),
  CONSTRAINT fk_cr_cliente FOREIGN KEY (cliente_id) REFERENCES clientes(id) ON DELETE SET NULL,
  CONSTRAINT fk_cr_atendimento FOREIGN KEY (atendimento_id) REFERENCES atendimentos(id) ON DELETE SET NULL,
  CONSTRAINT fk_cr_venda FOREIGN KEY (venda_id) REFERENCES vendas(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE contas_pagar (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  fornecedor_id INT UNSIGNED NULL,
  descricao VARCHAR(200) NOT NULL,
  categoria VARCHAR(80) NULL,
  valor DECIMAL(10,2) NOT NULL,
  vencimento DATE NOT NULL,
  status ENUM('pendente','paga','cancelado') NOT NULL DEFAULT 'pendente',
  pago_em DATETIME NULL,
  observacoes TEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_cp_status (status),
  CONSTRAINT fk_cp_fornecedor FOREIGN KEY (fornecedor_id) REFERENCES fornecedores(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE despesas (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  descricao VARCHAR(200) NOT NULL,
  categoria VARCHAR(80) NULL,
  valor DECIMAL(10,2) NOT NULL,
  data DATE NOT NULL,
  forma_pagamento VARCHAR(30) NOT NULL DEFAULT 'dinheiro',
  observacoes TEXT NULL,
  usuario_id INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_despesas_data (data)
) ENGINE=InnoDB;

CREATE TABLE caixa (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  usuario_id INT UNSIGNED NULL,
  data_abertura DATETIME NOT NULL,
  valor_abertura DECIMAL(10,2) NOT NULL DEFAULT 0,
  data_fechamento DATETIME NULL,
  valor_fechamento DECIMAL(10,2) NULL,
  saldo_sistema DECIMAL(10,2) NULL,
  status ENUM('aberto','fechado') NOT NULL DEFAULT 'aberto',
  observacoes TEXT NULL
) ENGINE=InnoDB;

CREATE TABLE caixa_movimentos (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  caixa_id INT UNSIGNED NOT NULL,
  tipo ENUM('entrada','saida') NOT NULL,
  descricao VARCHAR(200) NOT NULL,
  valor DECIMAL(10,2) NOT NULL,
  forma_pagamento VARCHAR(30) NOT NULL DEFAULT 'dinheiro',
  referencia_tipo VARCHAR(40) NULL,
  referencia_id INT UNSIGNED NULL,
  usuario_id INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_cm_caixa FOREIGN KEY (caixa_id) REFERENCES caixa(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE pagamentos (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  atendimento_id INT UNSIGNED NULL,
  venda_id INT UNSIGNED NULL,
  conta_receber_id INT UNSIGNED NULL,
  conta_pagar_id INT UNSIGNED NULL,
  valor DECIMAL(10,2) NOT NULL,
  forma_pagamento VARCHAR(30) NOT NULL DEFAULT 'dinheiro',
  data DATETIME NOT NULL,
  observacoes VARCHAR(255) NULL,
  usuario_id INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_pag_data (data),
  CONSTRAINT fk_pag_atendimento FOREIGN KEY (atendimento_id) REFERENCES atendimentos(id) ON DELETE SET NULL,
  CONSTRAINT fk_pag_venda FOREIGN KEY (venda_id) REFERENCES vendas(id) ON DELETE SET NULL,
  CONSTRAINT fk_pag_cr FOREIGN KEY (conta_receber_id) REFERENCES contas_receber(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE comissoes (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  profissional_id INT UNSIGNED NOT NULL,
  atendimento_id INT UNSIGNED NULL,
  venda_id INT UNSIGNED NULL,
  tipo ENUM('servico','produto') NOT NULL DEFAULT 'servico',
  base_valor DECIMAL(10,2) NOT NULL DEFAULT 0,
  percentual DECIMAL(5,2) NOT NULL DEFAULT 0,
  valor DECIMAL(10,2) NOT NULL DEFAULT 0,
  status ENUM('pendente','paga') NOT NULL DEFAULT 'pendente',
  data DATE NOT NULL,
  pago_em DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_com_status (status),
  CONSTRAINT fk_com_prof FOREIGN KEY (profissional_id) REFERENCES profissionais(id),
  CONSTRAINT fk_com_atendimento FOREIGN KEY (atendimento_id) REFERENCES atendimentos(id) ON DELETE SET NULL,
  CONSTRAINT fk_com_venda FOREIGN KEY (venda_id) REFERENCES vendas(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- FIDELIDADE / CONTEUDO / NOTIFICACOES / CONFIG
-- ---------------------------------------------------------
CREATE TABLE fidelidade (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  cliente_id INT UNSIGNED NOT NULL,
  pontos INT NOT NULL,
  tipo ENUM('credito','debito','resgate') NOT NULL DEFAULT 'credito',
  descricao VARCHAR(200) NULL,
  data DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_fid_cliente FOREIGN KEY (cliente_id) REFERENCES clientes(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE depoimentos (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nome VARCHAR(100) NOT NULL,
  texto TEXT NOT NULL,
  nota TINYINT NOT NULL DEFAULT 5,
  foto VARCHAR(255) NULL,
  aprovado TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE galeria (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  titulo VARCHAR(120) NULL,
  imagem VARCHAR(255) NOT NULL,
  ordem INT NOT NULL DEFAULT 0,
  ativo TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE carrossel (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  titulo VARCHAR(160) NULL,
  imagem VARCHAR(255) NOT NULL,
  ordem INT NOT NULL DEFAULT 0,
  ativo TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE hero_backgrounds (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  titulo VARCHAR(160) NULL,
  imagem VARCHAR(255) NOT NULL,
  ordem INT NOT NULL DEFAULT 0,
  ativo TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE notificacoes (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  agendamento_id INT UNSIGNED NULL,
  tipo VARCHAR(40) NOT NULL,
  destinatario VARCHAR(30) NULL,
  mensagem TEXT NULL,
  status ENUM('enviado','erro','nao_configurado') NOT NULL,
  resposta TEXT NULL,
  tentativas INT NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_notif_status (status),
  CONSTRAINT fk_notif_ag FOREIGN KEY (agendamento_id) REFERENCES agendamentos(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE configuracoes (
  chave VARCHAR(80) PRIMARY KEY,
  valor TEXT NULL,
  grupo VARCHAR(40) NOT NULL DEFAULT 'geral',
  updated_at DATETIME NULL
) ENGINE=InnoDB;

CREATE TABLE logs_sistema (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  usuario_id INT UNSIGNED NULL,
  acao VARCHAR(60) NOT NULL,
  modulo VARCHAR(60) NOT NULL,
  detalhes TEXT NULL,
  ip VARCHAR(45) NULL,
  user_agent VARCHAR(255) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_logs_data (created_at)
) ENGINE=InnoDB;

SET FOREIGN_KEY_CHECKS = 1;

-- =========================================================
-- DADOS INICIAIS
-- =========================================================

INSERT INTO perfis (id, nome, descricao) VALUES
(1, 'Administrador', 'Acesso total ao sistema'),
(2, 'Gerente', 'Gestao operacional e financeira'),
(3, 'Recepcionista', 'Atendimento, agenda e clientes'),
(4, 'Profissional', 'Visualiza agenda e comissoes'),
(5, 'Financeiro', 'Modulo financeiro e comissoes'),
(6, 'Estoquista', 'Produtos, estoque e fornecedores');

INSERT INTO permissoes (id, chave, nome, modulo) VALUES
(1,'dashboard.ver','Visualizar dashboard','dashboard'),
(2,'clientes.ver','Visualizar clientes','clientes'),
(3,'clientes.gerenciar','Gerenciar clientes','clientes'),
(4,'profissionais.ver','Visualizar profissionais','profissionais'),
(5,'profissionais.gerenciar','Gerenciar profissionais','profissionais'),
(6,'servicos.ver','Visualizar servicos','servicos'),
(7,'servicos.gerenciar','Gerenciar servicos','servicos'),
(8,'agendamentos.ver','Visualizar agendamentos','agendamentos'),
(9,'agendamentos.gerenciar','Gerenciar agendamentos','agendamentos'),
(10,'produtos.ver','Visualizar produtos e estoque','produtos'),
(11,'produtos.gerenciar','Gerenciar produtos e estoque','produtos'),
(12,'fornecedores.ver','Visualizar fornecedores','fornecedores'),
(13,'fornecedores.gerenciar','Gerenciar fornecedores','fornecedores'),
(14,'financeiro.ver','Visualizar financeiro','financeiro'),
(15,'financeiro.gerenciar','Gerenciar financeiro','financeiro'),
(16,'comissoes.ver','Visualizar comissoes','comissoes'),
(17,'comissoes.gerenciar','Gerenciar comissoes','comissoes'),
(18,'fidelidade.ver','Visualizar fidelidade','fidelidade'),
(19,'fidelidade.gerenciar','Gerenciar fidelidade','fidelidade'),
(20,'relatorios.ver','Visualizar relatorios','relatorios'),
(21,'usuarios.ver','Visualizar usuarios','usuarios'),
(22,'usuarios.gerenciar','Gerenciar usuarios e perfis','usuarios'),
(23,'configuracoes.ver','Visualizar configuracoes','configuracoes'),
(24,'configuracoes.gerenciar','Gerenciar configuracoes','configuracoes'),
(25,'logs.ver','Visualizar logs de auditoria','logs'),
(26,'site.gerenciar','Gerenciar conteudo do site','site');

-- Administrador: todas as permissoes
INSERT INTO perfil_permissoes (perfil_id, permissao_id)
SELECT 1, id FROM permissoes;

-- Gerente
INSERT INTO perfil_permissoes (perfil_id, permissao_id) VALUES
(2,1),(2,2),(2,3),(2,4),(2,5),(2,6),(2,7),(2,8),(2,9),(2,10),(2,11),(2,12),(2,13),
(2,14),(2,15),(2,16),(2,17),(2,18),(2,19),(2,20),(2,21),(2,23),(2,25),(2,26);

-- Recepcionista
INSERT INTO perfil_permissoes (perfil_id, permissao_id) VALUES
(3,1),(3,2),(3,3),(3,4),(3,6),(3,8),(3,9),(3,10),(3,18),(3,19),(3,20);

-- Profissional
INSERT INTO perfil_permissoes (perfil_id, permissao_id) VALUES
(4,1),(4,2),(4,6),(4,8),(4,16);

-- Financeiro
INSERT INTO perfil_permissoes (perfil_id, permissao_id) VALUES
(5,1),(5,2),(5,14),(5,15),(5,16),(5,17),(5,20);

-- Estoquista
INSERT INTO perfil_permissoes (perfil_id, permissao_id) VALUES
(6,1),(6,10),(6,11),(6,12),(6,13),(6,20);

-- Senha padrao dos usuarios de exemplo: admin123
INSERT INTO usuarios (nome, email, senha, perfil_id, telefone, ativo, profissional_id) VALUES
('Administrador','admin@studiobella.com.br','$2y$12$6k1vifxE4pniZ4japXpre.3REyTgBASoAP4lzBXtEoFIVYJPXwPS2',1,'(11) 99999-0000',1,NULL),
('Marina Gerente','gerente@studiobella.com.br','$2y$12$6k1vifxE4pniZ4japXpre.3REyTgBASoAP4lzBXtEoFIVYJPXwPS2',2,'(11) 99999-0001',1,NULL),
('Renata Recepcao','recepcao@studiobella.com.br','$2y$12$6k1vifxE4pniZ4japXpre.3REyTgBASoAP4lzBXtEoFIVYJPXwPS2',3,'(11) 99999-0002',1,NULL),
('Ana Clara','ana@studiobella.com.br','$2y$12$6k1vifxE4pniZ4japXpre.3REyTgBASoAP4lzBXtEoFIVYJPXwPS2',4,'(11) 98888-1001',1,1),
('Paulo Financeiro','financeiro@studiobella.com.br','$2y$12$6k1vifxE4pniZ4japXpre.3REyTgBASoAP4lzBXtEoFIVYJPXwPS2',5,'(11) 99999-0004',1,NULL),
('Joana Estoque','estoque@studiobella.com.br','$2y$12$6k1vifxE4pniZ4japXpre.3REyTgBASoAP4lzBXtEoFIVYJPXwPS2',6,'(11) 99999-0005',1,NULL);

INSERT INTO configuracoes (chave, valor, grupo) VALUES
('salon_nome','Studio Bella','geral'),
('salon_slogan','Beleza que valoriza a sua essencia','geral'),
('salon_cnpj','12.345.678/0001-90','geral'),
('salon_telefone','(11) 3456-7890','geral'),
('salon_whatsapp','(11) 98765-4321','geral'),
('salon_email','contato@studiobella.com.br','geral'),
('salon_instagram','https://instagram.com/studiobella','geral'),
('salon_facebook','https://facebook.com/studiobella','geral'),
('salon_cep','01310-100','geral'),
('salon_endereco','Avenida Paulista','geral'),
('salon_numero','1500','geral'),
('salon_bairro','Bela Vista','geral'),
('salon_cidade','Sao Paulo','geral'),
('salon_estado','SP','geral'),
('salon_sobre','O Studio Bella e um espaco dedicado a beleza e ao bem-estar, com profissionais especializados, produtos de alta performance e atendimento personalizado. Nosso objetivo e realcar a sua beleza natural com conforto, tecnologia e sofisticacao.','geral'),
('salon_hero_titulo','Sua beleza merece um estudio exclusivo','geral'),
('salon_hero_subtitulo','Cabelos, unhas, estetica e maquiagem com profissionais apaixonados pelo que fazem. Agende seu horario online em poucos cliques.','geral'),
('salon_mapa','https://www.google.com/maps?q=Avenida+Paulista+1500+Sao+Paulo&output=embed','geral'),
('moeda','BRL','geral'),
('agendamento_online_ativo','1','agendamento'),
('agendamento_intervalo','30','agendamento'),
('agendamento_antecedencia_minima_horas','2','agendamento'),
('agendamento_antecedencia_maxima_dias','60','agendamento'),
('agendamento_confirmacao_automatica','0','agendamento'),
('politica_cancelamento_horas','24','agendamento'),
('politica_cancelamento_texto','Cancelamentos e alteracoes devem ser solicitados com no minimo 24 horas de antecedencia.','agendamento'),
('whatsapp_ativo','0','whatsapp'),
('whatsapp_numero_salao','5511987654321','whatsapp'),
('whatsapp_token','','whatsapp'),
('whatsapp_phone_id','','whatsapp'),
('whatsapp_api_version','v21.0','whatsapp'),
('whatsapp_notificar_cliente','1','whatsapp'),
('whatsapp_msg_novo','Novo agendamento #{codigo}\\nCliente: {cliente}\\nTelefone: {telefone}\\nServico: {servico}\\nProfissional: {profissional}\\nData: {data} as {hora}\\nValor: {valor}','whatsapp'),
('whatsapp_msg_cliente','Ola {cliente}! Recebemos seu agendamento #{codigo}.\\nServico: {servico}\\nProfissional: {profissional}\\nData: {data} as {hora}\\nAte breve!','whatsapp'),
('whatsapp_msg_confirmado','Ola {cliente}! Seu agendamento #{codigo} esta CONFIRMADO para {data} as {hora} com {profissional}. Ate breve!','whatsapp'),
('whatsapp_msg_cancelado','Ola {cliente}, seu agendamento #{codigo} de {data} as {hora} foi cancelado. Em caso de duvida fale com a nossa equipe.','whatsapp'),
('whatsapp_msg_alterado','Ola {cliente}! Seu agendamento #{codigo} foi alterado para {data} as {hora} com {profissional}.','whatsapp'),
('whatsapp_msg_lembrete','Lembrete: {cliente}, voce tem {servico} marcado para {data} as {hora} com {profissional}. Codigo #{codigo}.','whatsapp'),
('fidelidade_pontos_por_real','1','fidelidade'),
('fidelidade_resgate_minimo','100','fidelidade'),
('fidelidade_valor_resgate','10','fidelidade'),
('lgpd_texto','O Studio Bella respeita a sua privacidade e cumpre a Lei Geral de Protecao de Dados (Lei 13.709/2018). Coletamos apenas os dados necessarios para realizar atendimentos, agendamentos e comunicacoes. Voce pode solicitar a qualquer momento a confirmacao, correcao, portabilidade ou exclusao dos seus dados entrando em contato pelos nossos canais oficiais.','lgpd');

INSERT INTO horarios_funcionamento (dia_semana, abre, fecha, ativo) VALUES
(0,'09:00:00','18:00:00',0),
(1,'09:00:00','18:00:00',0),
(2,'09:00:00','19:00:00',1),
(3,'09:00:00','19:00:00',1),
(4,'09:00:00','19:00:00',1),
(5,'09:00:00','20:00:00',1),
(6,'09:00:00','18:00:00',1);

INSERT INTO categorias_servicos (id, nome, descricao) VALUES
(1,'Cabelo','Cortes, coloracao, tratamentos e finalizacao'),
(2,'Unhas','Manicure, pedicure e alongamentos'),
(3,'Estetica','Cuidados com a pele e sobrancelhas'),
(4,'Maquiagem','Maquiagem social e para eventos'),
(5,'Depilacao','Depilacao com cera e tecnicas modernas');

INSERT INTO servicos (id, categoria_id, nome, descricao, preco, duracao_minutos, comissao_percentual) VALUES
(1,1,'Corte Feminino','Corte personalizado com lavagem e finalizacao',120.00,60,45.00),
(2,1,'Corte Masculino','Corte masculino moderno com acabamento',80.00,40,45.00),
(3,1,'Escova','Escova modeladora com produtos de alta performance',90.00,45,40.00),
(4,1,'Progressiva','Alisamento progressivo com tratamento nutritivo',450.00,180,50.00),
(5,1,'Coloracao','Coloracao completa com diagnostico de cor',280.00,120,45.00),
(6,1,'Mechas','Luzes e mechas com tecnica personalizada',380.00,150,50.00),
(7,1,'Hidratacao','Hidratacao profunda capilar',150.00,60,40.00),
(8,1,'Reconstrucao Capilar','Reconstrucao para fios danificados',200.00,90,45.00),
(9,2,'Manicure','Cuidados completos para as maos',60.00,45,40.00),
(10,2,'Pedicure','Cuidados completos para os pes',70.00,50,40.00),
(11,2,'Alongamento de Unhas','Alongamento com fibra ou gel',200.00,120,50.00),
(12,3,'Design de Sobrancelhas','Design personalizado com mapeamento facial',60.00,30,55.00),
(13,5,'Depilacao com Cera','Depilacao de meia perna, axilas ou buço',90.00,45,50.00),
(14,4,'Maquiagem Social','Maquiagem para festas e eventos',250.00,90,45.00),
(15,3,'Limpeza de Pele','Limpeza profunda com extracao e mascara',180.00,75,45.00);

INSERT INTO profissionais (id, nome, cpf, telefone, email, endereco, especialidades, comissao_percentual, ativo) VALUES
(1,'Ana Clara','111.444.777-35','(11) 98888-1001','ana@studiobella.com.br','Rua das Flores, 100 - Sao Paulo/SP','Cortes, coloracao e tratamento capilar',45.00,1),
(2,'Beatriz Lima','222.555.888-44','(11) 98888-1002','beatriz@studiobella.com.br','Rua das Acacias, 220 - Sao Paulo/SP','Manicure, pedicure e alongamento',50.00,1),
(3,'Carla Souza','333.666.999-55','(11) 98888-1003','carla@studiobella.com.br','Rua Bela Vista, 330 - Sao Paulo/SP','Estetica, sobrancelhas e maquiagem',45.00,1),
(4,'Diego Martins','444.777.111-66','(11) 98888-1004','diego@studiobella.com.br','Rua Nova, 410 - Sao Paulo/SP','Corte masculino e tratamentos',50.00,1);

INSERT INTO profissional_servicos (profissional_id, servico_id) VALUES
(1,1),(1,3),(1,4),(1,5),(1,6),(1,7),(1,8),
(2,9),(2,10),(2,11),
(3,12),(3,13),(3,14),(3,15),
(4,2),(4,7),(4,8);

INSERT INTO disponibilidade_profissionais (profissional_id, dia_semana, hora_inicio, hora_fim, intervalo_inicio, intervalo_fim, ativo) VALUES
(1,2,'09:00:00','19:00:00','12:00:00','13:00:00',1),(1,3,'09:00:00','19:00:00','12:00:00','13:00:00',1),(1,4,'09:00:00','19:00:00','12:00:00','13:00:00',1),(1,5,'09:00:00','20:00:00','12:00:00','13:00:00',1),(1,6,'09:00:00','18:00:00','12:00:00','13:00:00',1),
(2,2,'09:00:00','18:00:00','12:00:00','13:00:00',1),(2,3,'09:00:00','18:00:00','12:00:00','13:00:00',1),(2,4,'09:00:00','18:00:00','12:00:00','13:00:00',1),(2,5,'09:00:00','19:00:00','12:00:00','13:00:00',1),(2,6,'09:00:00','18:00:00','12:00:00','13:00:00',1),
(3,2,'10:00:00','19:00:00','13:00:00','14:00:00',1),(3,3,'10:00:00','19:00:00','13:00:00','14:00:00',1),(3,4,'10:00:00','19:00:00','13:00:00','14:00:00',1),(3,5,'10:00:00','20:00:00','13:00:00','14:00:00',1),(3,6,'09:00:00','18:00:00','13:00:00','14:00:00',1),
(4,2,'09:00:00','19:00:00',NULL,NULL,1),(4,3,'09:00:00','19:00:00',NULL,NULL,1),(4,4,'09:00:00','19:00:00',NULL,NULL,1),(4,5,'09:00:00','20:00:00',NULL,NULL,1),(4,6,'09:00:00','18:00:00',NULL,NULL,1);

INSERT INTO clientes (id, codigo, nome, cpf, data_nascimento, sexo, telefone, whatsapp, email, cep, endereco, numero, bairro, cidade, estado, observacoes, preferencias, pontos_fidelidade, vip, consentimento_lgpd, ativo) VALUES
(1,'CLI0001','Juliana Almeida','555.888.222-11','1990-03-15','F','(11) 97777-1001','(11) 97777-1001','juliana@email.com','01310-200','Rua Pamplona','500','Jardim Paulista','Sao Paulo','SP','Cliente preferencial','Corte e coloracao',250,1,1,1),
(2,'CLI0002','Marcos Oliveira','666.999.333-22','1985-07-22','M','(11) 97777-1002','(11) 97777-1002','marcos@email.com','04001-000','Rua Vergueiro','120','Liberdade','Sao Paulo','SP',NULL,'Corte masculino',80,0,1,1),
(3,'CLI0003','Fernanda Costa','777.111.444-33','1993-11-08','F','(11) 97777-1003','(11) 97777-1003','fernanda@email.com','04533-000','Rua Funchal','45','Vila Olimpia','Sao Paulo','SP','Alergica a amonia','Coloracao e hidratacao',320,1,1,1),
(4,'CLI0004','Patricia Santos','888.222.555-44','1988-01-30','F','(11) 97777-1004','(11) 97777-1004','patricia@email.com','01310-300','Alameda Santos','900','Cerqueira Cesar','Sao Paulo','SP',NULL,'Maquiagem e sobrancelhas',150,0,1,1),
(5,'CLI0005','Camila Rocha','999.333.666-55','1996-09-12','F','(11) 97777-1005','(11) 97777-1005','camila@email.com','02012-000','Rua Voluntarios','700','Santana','Sao Paulo','SP',NULL,'Unhas',190,1,1,1),
(6,'CLI0006','Ricardo Mendes','123.456.789-09','1979-05-05','M','(11) 97777-1006','(11) 97777-1006','ricardo@email.com','09040-000','Rua Industrial','10','Centro','Santo Andre','SP',NULL,'Corte masculino',40,0,1,1);

INSERT INTO fornecedores (id, razao_social, nome_fantasia, cnpj, responsavel, telefone, whatsapp, email, cidade, estado, ativo) VALUES
(1,'Distribuidora Beleza Pura LTDA','Beleza Pura','11.222.333/0001-44','Sergio Ramos','(11) 3344-5566','(11) 99888-7766','vendas@belezapura.com.br','Sao Paulo','SP',1),
(2,'Cosmeticos Luxo Brasil SA','Luxo Brasil','22.333.444/0001-55','Amanda Reis','(11) 3232-4455','(11) 99777-6655','comercial@luxobrasil.com.br','Guarulhos','SP',1);

INSERT INTO categorias_produtos (id, nome) VALUES
(1,'Cabelo'),(2,'Unhas'),(3,'Estetica'),(4,'Higiene');

INSERT INTO produtos (id, codigo_barras, nome, descricao, categoria_id, marca, fornecedor_id, custo, preco, estoque, estoque_minimo, validade, lote, localizacao, ativo) VALUES
(1,'7891000100101','Shampoo Profissional 300ml','Shampoo de limpeza profunda para uso profissional',1,'Beleza Pura',1,25.00,59.90,11,5,'2027-05-10','L2601','Prateleira A1',1),
(2,'7891000100102','Condicionador Nutritivo 300ml','Condicionador com queratina e oleos vegetais',1,'Beleza Pura',1,25.00,59.90,7,5,'2027-03-15','L2602','Prateleira A2',1),
(3,'7891000100103','Mascara de Reconstrucao 500g','Tratamento intensivo para fios danificados',1,'Luxo Brasil',2,55.00,129.90,3,5,'2026-12-20','L2599','Prateleira A3',1),
(4,'7891000100104','Esmalte Vermelho Luxo 10ml','Esmalte de alta cobertura',2,'Luxo Brasil',2,8.00,19.90,20,10,'2028-01-01','L2603','Prateleira B1',1),
(5,'7891000100105','Base Liquida Matte 30ml','Base de longa duracao',3,'Luxo Brasil',2,35.00,89.90,8,4,'2027-08-11','L2604','Prateleira C1',1),
(6,'7891000100106','Acetona 500ml','Removedor de esmalte',2,'Beleza Pura',1,6.00,14.90,2,4,'2027-02-02','L2605','Prateleira B2',1),
(7,'7891000100107','Cera Depilatoria 1kg','Cera quente para depilacao',3,'Beleza Pura',1,30.00,69.90,6,3,'2027-06-30','L2606','Armario D1',1),
(8,'7891000100108','Hidratante Corporal 400ml','Hidratante com manteiga de karite',4,'Luxo Brasil',2,22.00,49.90,15,5,'2027-10-10','L2607','Prateleira E1',1);

INSERT INTO movimentacoes_estoque (produto_id, tipo, quantidade, custo_unitario, motivo, referencia_tipo, usuario_id, created_at) VALUES
(1,'entrada',12,25.00,'Carga inicial de estoque','seed',1,DATE_SUB(NOW(), INTERVAL 40 DAY)),
(2,'entrada',8,25.00,'Carga inicial de estoque','seed',1,DATE_SUB(NOW(), INTERVAL 40 DAY)),
(3,'entrada',3,55.00,'Carga inicial de estoque','seed',1,DATE_SUB(NOW(), INTERVAL 40 DAY)),
(4,'entrada',20,8.00,'Carga inicial de estoque','seed',1,DATE_SUB(NOW(), INTERVAL 40 DAY)),
(5,'entrada',8,35.00,'Carga inicial de estoque','seed',1,DATE_SUB(NOW(), INTERVAL 40 DAY)),
(6,'entrada',2,6.00,'Carga inicial de estoque','seed',1,DATE_SUB(NOW(), INTERVAL 40 DAY)),
(7,'entrada',6,30.00,'Carga inicial de estoque','seed',1,DATE_SUB(NOW(), INTERVAL 40 DAY)),
(8,'entrada',15,22.00,'Carga inicial de estoque','seed',1,DATE_SUB(NOW(), INTERVAL 40 DAY)),
(1,'saida',1,25.00,'Venda #1','venda',1,DATE_SUB(NOW(), INTERVAL 1 DAY)),
(2,'saida',1,25.00,'Venda #1','venda',1,DATE_SUB(NOW(), INTERVAL 1 DAY));

-- Venda de produtos de exemplo
INSERT INTO vendas (id, cliente_id, profissional_id, usuario_id, data, subtotal, desconto, total, forma_pagamento, status, observacoes) VALUES
(1,1,2,1,DATE_SUB(NOW(), INTERVAL 1 DAY),119.80,0,119.80,'pix','paga','Venda de produtos para home care');
INSERT INTO itens_venda (venda_id, produto_id, quantidade, preco_unitario, total) VALUES
(1,1,1,59.90,59.90),(1,2,1,59.90,59.90);

-- Agendamentos de exemplo (datas relativas para demonstracao)
INSERT INTO agendamentos (id, codigo, cliente_id, profissional_id, servico_id, data, hora_inicio, hora_fim, status, origem, valor, observacoes, created_at) VALUES
(1,'AG2601A',1,1,1,DATE_SUB(CURDATE(), INTERVAL 30 DAY),'10:00:00','11:00:00','concluido','online',120.00,NULL,DATE_SUB(NOW(), INTERVAL 32 DAY)),
(2,'AG2602B',2,2,9,DATE_SUB(CURDATE(), INTERVAL 20 DAY),'14:00:00','14:45:00','concluido','online',60.00,NULL,DATE_SUB(NOW(), INTERVAL 22 DAY)),
(3,'AG2603C',3,1,5,DATE_SUB(CURDATE(), INTERVAL 14 DAY),'11:00:00','13:00:00','concluido','manual',280.00,'Retoque de cor',DATE_SUB(NOW(), INTERVAL 16 DAY)),
(4,'AG2604D',4,3,14,DATE_SUB(CURDATE(), INTERVAL 7 DAY),'15:00:00','16:30:00','concluido','online',250.00,NULL,DATE_SUB(NOW(), INTERVAL 9 DAY)),
(5,'AG2605E',5,2,11,DATE_SUB(CURDATE(), INTERVAL 3 DAY),'16:00:00','18:00:00','concluido','online',200.00,NULL,DATE_SUB(NOW(), INTERVAL 5 DAY)),
(6,'AG2606F',1,1,3,CURDATE(),'09:00:00','09:45:00','concluido','manual',90.00,NULL,DATE_SUB(NOW(), INTERVAL 1 DAY)),
(7,'AG2607G',6,4,2,CURDATE(),'11:00:00','11:40:00','confirmado','online',80.00,NULL,DATE_SUB(NOW(), INTERVAL 2 DAY)),
(8,'AG2608H',2,2,9,CURDATE(),'14:30:00','15:15:00','pendente','online',60.00,NULL,NOW()),
(9,'AG2609I',3,1,1,DATE_ADD(CURDATE(), INTERVAL 1 DAY),'10:00:00','11:00:00','confirmado','online',120.00,NULL,NOW()),
(10,'AG2610J',4,3,12,DATE_ADD(CURDATE(), INTERVAL 2 DAY),'15:00:00','15:30:00','pendente','online',60.00,NULL,NOW()),
(11,'AG2611K',5,1,4,DATE_ADD(CURDATE(), INTERVAL 3 DAY),'16:30:00','19:30:00','confirmado','online',450.00,NULL,NOW()),
(12,'AG2612L',6,4,7,DATE_SUB(CURDATE(), INTERVAL 1 DAY),'13:00:00','14:00:00','cancelado','online',150.00,NULL,DATE_SUB(NOW(), INTERVAL 4 DAY));

INSERT INTO historico_agendamentos (agendamento_id, usuario_id, acao, detalhes, created_at) VALUES
(1,1,'criado','Agendamento criado',DATE_SUB(NOW(), INTERVAL 32 DAY)),
(1,1,'concluido','Atendimento concluido',DATE_SUB(NOW(), INTERVAL 30 DAY)),
(6,1,'concluido','Atendimento concluido',DATE_SUB(NOW(), INTERVAL 1 DAY)),
(7,1,'confirmado','Agendamento confirmado',DATE_SUB(NOW(), INTERVAL 1 DAY)),
(12,NULL,'cancelado','Cancelado pelo cliente',DATE_SUB(NOW(), INTERVAL 2 DAY));

INSERT INTO atendimentos (id, agendamento_id, cliente_id, profissional_id, data, valor_servicos, valor_produtos, desconto, total, observacoes, created_at) VALUES
(1,1,1,1,DATE_SUB(NOW(), INTERVAL 30 DAY),120.00,0,0,120.00,NULL,DATE_SUB(NOW(), INTERVAL 30 DAY)),
(2,2,2,2,DATE_SUB(NOW(), INTERVAL 20 DAY),60.00,0,0,60.00,NULL,DATE_SUB(NOW(), INTERVAL 20 DAY)),
(3,3,3,1,DATE_SUB(NOW(), INTERVAL 14 DAY),280.00,0,0,280.00,NULL,DATE_SUB(NOW(), INTERVAL 14 DAY)),
(4,4,4,3,DATE_SUB(NOW(), INTERVAL 7 DAY),250.00,0,0,250.00,NULL,DATE_SUB(NOW(), INTERVAL 7 DAY)),
(5,5,5,2,DATE_SUB(NOW(), INTERVAL 3 DAY),200.00,0,0,200.00,NULL,DATE_SUB(NOW(), INTERVAL 3 DAY)),
(6,6,1,1,DATE_SUB(NOW(), INTERVAL 1 DAY),90.00,0,0,90.00,NULL,DATE_SUB(NOW(), INTERVAL 1 DAY));

INSERT INTO contas_receber (id, cliente_id, atendimento_id, descricao, valor, vencimento, status, pago_em, created_at) VALUES
(1,1,1,'Atendimento #1 - Corte Feminino',120.00,DATE_SUB(CURDATE(), INTERVAL 30 DAY),'paga',DATE_SUB(NOW(), INTERVAL 30 DAY),DATE_SUB(NOW(), INTERVAL 30 DAY)),
(2,2,2,'Atendimento #2 - Manicure',60.00,DATE_SUB(CURDATE(), INTERVAL 20 DAY),'paga',DATE_SUB(NOW(), INTERVAL 20 DAY),DATE_SUB(NOW(), INTERVAL 20 DAY)),
(3,3,3,'Atendimento #3 - Coloracao',280.00,DATE_SUB(CURDATE(), INTERVAL 14 DAY),'paga',DATE_SUB(NOW(), INTERVAL 14 DAY),DATE_SUB(NOW(), INTERVAL 14 DAY)),
(4,4,4,'Atendimento #4 - Maquiagem Social',250.00,DATE_SUB(CURDATE(), INTERVAL 7 DAY),'paga',DATE_SUB(NOW(), INTERVAL 7 DAY),DATE_SUB(NOW(), INTERVAL 7 DAY)),
(5,5,5,'Atendimento #5 - Alongamento',200.00,DATE_SUB(CURDATE(), INTERVAL 3 DAY),'paga',DATE_SUB(NOW(), INTERVAL 3 DAY),DATE_SUB(NOW(), INTERVAL 3 DAY)),
(6,1,6,'Atendimento #6 - Escova',90.00,DATE_SUB(CURDATE(), INTERVAL 1 DAY),'paga',DATE_SUB(NOW(), INTERVAL 1 DAY),DATE_SUB(NOW(), INTERVAL 1 DAY));

INSERT INTO pagamentos (id, atendimento_id, venda_id, conta_receber_id, valor, forma_pagamento, data, usuario_id, created_at) VALUES
(1,1,NULL,1,120.00,'pix',DATE_SUB(NOW(), INTERVAL 30 DAY),1,DATE_SUB(NOW(), INTERVAL 30 DAY)),
(2,2,NULL,2,60.00,'dinheiro',DATE_SUB(NOW(), INTERVAL 20 DAY),1,DATE_SUB(NOW(), INTERVAL 20 DAY)),
(3,3,NULL,3,280.00,'credito',DATE_SUB(NOW(), INTERVAL 14 DAY),1,DATE_SUB(NOW(), INTERVAL 14 DAY)),
(4,4,NULL,4,250.00,'pix',DATE_SUB(NOW(), INTERVAL 7 DAY),1,DATE_SUB(NOW(), INTERVAL 7 DAY)),
(5,5,NULL,5,200.00,'debito',DATE_SUB(NOW(), INTERVAL 3 DAY),1,DATE_SUB(NOW(), INTERVAL 3 DAY)),
(6,6,NULL,6,90.00,'pix',DATE_SUB(NOW(), INTERVAL 1 DAY),1,DATE_SUB(NOW(), INTERVAL 1 DAY)),
(7,NULL,1,NULL,119.80,'pix',DATE_SUB(NOW(), INTERVAL 1 DAY),1,DATE_SUB(NOW(), INTERVAL 1 DAY));

INSERT INTO despesas (descricao, categoria, valor, data, forma_pagamento, usuario_id) VALUES
('Aluguel do espaco','Aluguel',2500.00,DATE_SUB(CURDATE(), INTERVAL 10 DAY),'transferencia',1),
('Conta de energia','Energia',340.00,DATE_SUB(CURDATE(), INTERVAL 8 DAY),'boleto',1),
('Conta de agua','Agua',120.00,DATE_SUB(CURDATE(), INTERVAL 8 DAY),'boleto',1),
('Internet empresarial','Internet',150.00,DATE_SUB(CURDATE(), INTERVAL 5 DAY),'boleto',1);

INSERT INTO contas_pagar (fornecedor_id, descricao, categoria, valor, vencimento, status, observacoes) VALUES
(NULL,'Aluguel do proximo mes','Aluguel',2500.00,DATE_ADD(CURDATE(), INTERVAL 20 DAY),'pendente','Pagamento mensal'),
(1,'Reposicao de shampoos e condicionadores','Fornecedor',800.00,DATE_ADD(CURDATE(), INTERVAL 5 DAY),'pendente','Pedido #1024'),
(2,'Compra de maquiagens','Fornecedor',450.00,DATE_ADD(CURDATE(), INTERVAL 12 DAY),'pendente',NULL);

INSERT INTO caixa (id, usuario_id, data_abertura, valor_abertura, data_fechamento, valor_fechamento, saldo_sistema, status) VALUES
(1,1,DATE_SUB(NOW(), INTERVAL 1 DAY),100.00,DATE_SUB(NOW(), INTERVAL 1 DAY) + INTERVAL 10 HOUR,609.80,609.80,'fechado'),
(2,1,NOW(),200.00,NULL,NULL,NULL,'aberto');

INSERT INTO caixa_movimentos (caixa_id, tipo, descricao, valor, forma_pagamento, referencia_tipo, referencia_id, usuario_id, created_at) VALUES
(1,'entrada','Recebimento atendimento #6','90.00','pix','atendimento',6,1,DATE_SUB(NOW(), INTERVAL 1 DAY)),
(1,'entrada','Venda de produtos #1','119.80','pix','venda',1,1,DATE_SUB(NOW(), INTERVAL 1 DAY)),
(1,'entrada','Recebimento atendimento #5','200.00','debito','atendimento',5,1,DATE_SUB(NOW(), INTERVAL 3 DAY));

INSERT INTO comissoes (profissional_id, atendimento_id, venda_id, tipo, base_valor, percentual, valor, status, data, pago_em) VALUES
(1,1,NULL,'servico',120.00,45.00,54.00,'paga',DATE_SUB(CURDATE(), INTERVAL 30 DAY),DATE_SUB(NOW(), INTERVAL 28 DAY)),
(2,2,NULL,'servico',60.00,40.00,24.00,'paga',DATE_SUB(CURDATE(), INTERVAL 20 DAY),DATE_SUB(NOW(), INTERVAL 18 DAY)),
(1,3,NULL,'servico',280.00,45.00,126.00,'paga',DATE_SUB(CURDATE(), INTERVAL 14 DAY),DATE_SUB(NOW(), INTERVAL 12 DAY)),
(3,4,NULL,'servico',250.00,45.00,112.50,'pendente',DATE_SUB(CURDATE(), INTERVAL 7 DAY),NULL),
(2,5,NULL,'servico',200.00,50.00,100.00,'pendente',DATE_SUB(CURDATE(), INTERVAL 3 DAY),NULL),
(1,6,NULL,'servico',90.00,40.00,36.00,'pendente',DATE_SUB(CURDATE(), INTERVAL 1 DAY),NULL),
(2,NULL,1,'produto',119.80,50.00,59.90,'pendente',DATE_SUB(CURDATE(), INTERVAL 1 DAY),NULL);

INSERT INTO cupons (codigo, tipo, valor, validade, uso_maximo, ativo) VALUES
('BELEZA10','percentual',10.00,DATE_ADD(CURDATE(), INTERVAL 30 DAY),100,1),
('VOLTEI20','fixo',20.00,DATE_ADD(CURDATE(), INTERVAL 15 DAY),50,1);

INSERT INTO fidelidade (cliente_id, pontos, tipo, descricao, data) VALUES
(1,250,'credito','Pontos acumulados em atendimentos',DATE_SUB(NOW(), INTERVAL 10 DAY)),
(3,320,'credito','Pontos acumulados em atendimentos',DATE_SUB(NOW(), INTERVAL 8 DAY)),
(5,190,'credito','Pontos acumulados em atendimentos',DATE_SUB(NOW(), INTERVAL 6 DAY)),
(1,50,'resgate','Resgate de desconto',DATE_SUB(NOW(), INTERVAL 4 DAY));

INSERT INTO depoimentos (nome, texto, nota, aprovado) VALUES
('Juliana Almeida','Atendimento impecavel! A Ana entendeu exatamente o que eu queria e meu cabelo ficou maravilhoso.',5,1),
('Fernanda Costa','Ambiente sofisticado, equipe atenciosa e resultado perfeito. Virei cliente fiel do Studio Bella.',5,1),
('Patricia Santos','A maquiagem durou a festa inteira e recebi elogios a noite toda. Super recomendo!',5,1);

INSERT INTO galeria (titulo, imagem, ordem, ativo) VALUES
('Cabelo iluminado','galeria/seed1.svg',1,1),
('Unhas elegantes','galeria/seed2.svg',2,1),
('Maquiagem sofisticada','galeria/seed3.svg',3,1),
('Espaco do estudio','galeria/seed4.svg',4,1);

INSERT INTO carrossel (titulo, imagem, ordem, ativo) VALUES
('Cabelo iluminado','galeria/seed1.svg',1,1),
('Unhas elegantes','galeria/seed2.svg',2,1),
('Maquiagem sofisticada','galeria/seed3.svg',3,1),
('Espaco do estudio','galeria/seed4.svg',4,1);

INSERT INTO logs_sistema (usuario_id, acao, modulo, detalhes, ip, user_agent) VALUES
(1,'login','auth','Login inicial do administrador','127.0.0.1','seed');

-- Fim do script
