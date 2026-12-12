# 💇‍♀️ Studio Bella — Sistema ERP de Gestão de Salão de Beleza

**Sistema profissional de gerenciamento de salão de beleza, desenvolvido para otimizar atendimentos, agendamentos, controle financeiro, estoque, clientes e administração do negócio.**

---

## 🌸 Sobre o Projeto

O **Studio Bella** é um sistema ERP desenvolvido para oferecer uma solução completa de gerenciamento de salões de beleza e studios de estética.

O sistema possui uma página pública moderna, onde os clientes podem conhecer os serviços oferecidos, consultar datas e horários disponíveis e realizar agendamentos online.

Além disso, conta com um painel administrativo completo, permitindo que o proprietário gerencie todas as operações do estabelecimento em um único ambiente.

O objetivo é proporcionar organização, praticidade, controle financeiro e uma experiência profissional tanto para os clientes quanto para os administradores.

## 🚀 Funcionalidades do Sistema

### 🌐 Página Principal — Área Pública
- Página inicial moderna e responsiva.
- Apresentação do Studio Bella.
- Catálogo de serviços oferecidos.
- Tabela de preços dos procedimentos.
- Apresentação dos profissionais.
- Galeria de fotos.
- Consulta de datas disponíveis.
- Consulta de horários livres.
- Agendamento online.
- Integração com WhatsApp.
- Informações de contato e localização.
- Links para redes sociais.

### 📅 Módulo de Agendamentos
- Cadastro de agendamentos.
- Agendamento realizado pelo cliente.
- Aprovação e confirmação pelo administrador.
- Reagendamento e cancelamento.
- Controle de horários disponíveis.
- Bloqueio de horários ocupados.
- Controle de duração dos procedimentos.
- Histórico de atendimentos.
- Notificações de novos agendamentos.

### 👩 Módulo de Clientes
- Cadastro completo de clientes.
- Nome, telefone, e-mail e endereço.
- Histórico de atendimentos.
- Histórico de agendamentos.
- Preferências de serviços.
- Observações particulares.
- Pesquisa e filtros.

### 💅 Módulo de Serviços
- Cadastro de serviços.
- Categorias de procedimentos.
- Descrição dos serviços.
- Preços.
- Tempo estimado de execução.
- Ativação e desativação de serviços.

### 👩‍🎨 Módulo de Funcionários e Profissionais
- Cadastro de profissionais.
- Especialidades.
- Serviços realizados por profissional.
- Horários de trabalho.
- Controle de disponibilidade.
- Comissões.
- Histórico de atendimentos.

### 📦 Módulo de Produtos e Estoque
- Cadastro de produtos.
- Categorias.
- Fornecedores.
- Controle de estoque.
- Entrada e saída de produtos.
- Estoque mínimo.
- Alertas de reposição.
- Histórico de movimentações.

### 🏢 Módulo de Fornecedores
- Cadastro de fornecedores.
- Dados comerciais.
- Telefones e contatos.
- Endereços.
- Histórico de compras.
- Produtos fornecidos.

### 💰 Módulo Financeiro
- Controle de receitas.
- Controle de despesas.
- Fluxo de caixa.
- Contas a pagar.
- Contas a receber.
- Controle de pagamentos.
- Formas de pagamento.
- Relatórios financeiros.
- Fechamento diário e mensal.

### 📊 Dashboard Administrativo
- Total de clientes cadastrados.
- Agendamentos do dia.
- Próximos atendimentos.
- Faturamento mensal.
- Receitas e despesas.
- Serviços mais procurados.
- Desempenho dos profissionais.
- Situação do estoque.
- Gráficos e indicadores gerenciais.

### ⚙️ Painel Administrativo
- Gerenciamento completo do sistema.
- Cadastro de usuários.
- Controle de permissões.
- Gerenciamento de clientes.
- Gerenciamento de agendamentos.
- Gerenciamento de serviços.
- Gerenciamento de profissionais.
- Controle financeiro.
- Controle de estoque.
- Configurações gerais.
- Personalização da página principal.
- Gerenciamento de informações institucionais.

### 📱 Integração com WhatsApp
- Recebimento de solicitações de agendamento.
- Encaminhamento dos dados do agendamento ao WhatsApp do proprietário.
- Atalho para conversar com o salão.
- Confirmação de atendimento.
- Comunicação com os clientes.

---

## 🛠️ Tecnologias Utilizadas

| Tecnologia | Finalidade |
|---|---|
| PHP 8+ | Backend e regras de negócio |
| MySQL | Banco de dados |
| PDO | Conexão segura com o banco |
| Bootstrap 5 | Interface responsiva |
| HTML5 | Estrutura das páginas |
| CSS3 | Estilização |
| JavaScript | Interatividade |
| jQuery | Manipulação de elementos |
| AJAX | Requisições assíncronas |
| MVC | Organização da aplicação |

---

## 🎨 Identidade Visual

O projeto utiliza a identidade visual **Studio Bella**, com uma proposta sofisticada, feminina e elegante.

- Nome: Studio Bella.
- Segmento: Salão de Beleza.
- Identidade visual: Preto e dourado.
- Estilo: Moderno, elegante e profissional.
- Interface: Responsiva para computadores, tablets e celulares.

---

## 🔐 Segurança do Sistema

O sistema deverá contar com:

- Autenticação de usuários.
- Senhas protegidas com `password_hash()`.
- Validação de formulários.
- Proteção contra SQL Injection utilizando PDO.
- Proteção contra XSS.
- Controle de permissões.
- Proteção das páginas administrativas.
- Sessões seguras.
- Registro de atividades administrativas.

---

## 💻 Instalação e Configuração

### 1. Requisitos

Para executar o sistema localmente, será necessário:

- Windows 10 ou Windows 11.
- XAMPP.
- PHP 8 ou superior.
- MySQL.
- Navegador atualizado.

### 2. Instalação

1. Instale o XAMPP.
2. Inicie os serviços Apache e MySQL.
3. Copie a pasta do projeto para:

`C:\xampp\htdocs\`

4. Abra o phpMyAdmin:

`http://localhost/phpmyadmin`

5. Crie o banco de dados do projeto.
6. Importe o arquivo SQL disponibilizado no projeto.
7. Configure as credenciais de conexão com o banco de dados.
8. Acesse o sistema pelo navegador:

`http://localhost/nome-da-pasta-publica`

**Observação:** Os nomes do banco de dados, arquivo SQL e configurações devem corresponder aos arquivos efetivamente disponibilizados no projeto.

---

## 📂 Organização do Projeto

Estrutura sugerida para a aplicação MVC:

```text
studio-bella/
│
├── app/
│   ├── Controllers/
│   ├── Models/
│   ├── Views/
│   ├── Config/
│   └── Helpers/
│
├── public/
│   ├── assets/
│   │   ├── css/
│   │   ├── js/
│   │   ├── img/
│   │   └── fonts/
│   │
│   ├── index.php
│   └── .htaccess
│
├── database/
│   └── studio_bella.sql
│
├── storage/
│   ├── uploads/
│   └── logs/
│
├── README.md
└── .gitignore
```

---

## 🎯 Objetivos do Projeto

- Modernizar a administração de salões de beleza.
- Facilitar o agendamento online.
- Melhorar o relacionamento com os clientes.
- Automatizar processos administrativos.
- Organizar o controle financeiro.
- Gerenciar produtos e fornecedores.
- Acompanhar o desempenho dos profissionais.
- Disponibilizar informações gerenciais em tempo real.

---

## 📌 Projeto

**Nome:** Studio Bella  
**Categoria:** Sistema ERP  
**Segmento:** Gestão de Salão de Beleza  
**Arquitetura:** MVC  
**Backend:** PHP 8+  
**Banco de Dados:** MySQL  
**Frontend:** Bootstrap 5, HTML5, CSS3 e JavaScript

---

## 👨‍💻 Desenvolvimento

Projeto desenvolvido para oferecer uma solução completa de gerenciamento de salão de beleza, reunindo tecnologia, organização e praticidade em uma única plataforma.

**Studio Bella — Beleza, elegância e tecnologia!** 💖
** Desenvolvido por: Dev Evanei Freitas - William Nascimento **
---

*© 2026 Studio Bella. Todos os direitos reservados.*
