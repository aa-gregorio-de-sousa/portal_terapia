# Portal Terapia

Sistema web em PHP 8+ com arquitetura MVC própria para gestão de atendimento terapêutico, captação de contatos, avaliação interativa **Roda da Vida** e automações de lembretes/confirmação de sessões via **E-mail (SMTP)** e **WhatsApp (Evolution API)**.

## Funcionalidades principais

- **Portal público e Blog:** exibição de artigos por categoria, busca e formulário de contato com envio simultâneo por e-mail e WhatsApp (`SiteControlador`).
- **Roda da Vida interativa:** questionário para visitantes e pacientes com geração de gráfico PNG enviado por e-mail e WhatsApp.
- **Gestão Administrativa (`Admin`):**
  - Controle de pacientes, prontuário, usuários e permissões por nível de acesso.
  - Agenda de regras recorrentes, sessões, calendário e controle financeiro anual.
  - Notificações automatizadas de sessões (24h/2h e sessões do dia) via Cron Job e confirmação automática por resposta `1` via Webhook da Evolution API (`AdminSessoes`).
- **Camada de Suporte (`sistema/Suporte/WhatsApp.php`):** cliente unificado com normalização de telefone brasileiro, timeout seguro, circuit-breaker por requisição, compatibilidade Evolution API v2/v1 e parser de webhook (`@lid` / `remoteJidAlt`).

## Tecnologias

- **Backend:** PHP 8+ (PSR-4 via Composer), PDO MySQL
- **Roteamento:** `pecee/simple-router`
- **Templates:** Twig 4
- **E-mail:** PHPMailer (SMTPS)
- **Mensageria:** Evolution API (WhatsApp Web / Baileys)

## Como executar localmente

1. Instale as dependências PHP:
   ```bash
   composer install
   ```
2. Copie o modelo de configuração e preencha suas credenciais locais/produção:
   ```bash
   cp sistema/config.example.php sistema/config.php
   ```
3. Configure o banco MySQL e aponte seu servidor web (Apache/XAMPP com `mod_rewrite` habilitado) para a raiz do projeto.

> **Segurança:** o arquivo `sistema/config.php`, uploads, logs de execução e backups locais são ignorados no `.gitignore` para evitar exposição de credenciais e dados de pacientes.
