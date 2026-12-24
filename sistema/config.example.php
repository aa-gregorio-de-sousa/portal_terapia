<?php

/**
 * Modelo de Configuração do Banco de Dados e Integrações.
 *
 * Copie este arquivo para `sistema/config.php` e preencha com suas credenciais reais.
 * Nunca versione o arquivo `sistema/config.php` no Git.
 */

define("SITE_NOME", "Portal Terapia");

define("SITE_NOME_2", "Portal Terapia");

define("SITE_DESCRICAO", "Ferramenta de divulgação e apoio ao terapeuta");

define("URL_PRODUCAO", "https://seu-dominio.com.br/");

define("URL_DESENVOLVIMENTO", "http://localhost/portal_terapia/");

define("URL_SITE", URL_DESENVOLVIMENTO);

// Constante para a Rota Admin
define("URL_ADMIN", URL_SITE . "admin/");

// Banco de Dados (MySQL)
define('DB_HOST', 'localhost');
define('DB_NOME', 'nome_do_banco');
define('DB_USUARIO', 'usuario_do_banco');
define('DB_SENHA', 'senha_do_banco');
define('DB_PORTA', '3306');
define('DB_CHARSET', 'utf8mb4');

// Configurações de E-mail (SMTP)
define('EMAIL_SMTP', 'smtp.seu-provedor.com');
define('EMAIL_PORTA', 465);
define('EMAIL_USUARIO', 'contato@seu-dominio.com.br');
define('EMAIL_USUARIO_GWY', 'terapeuta@seu-dominio.com.br');
define('EMAIL_SENHA', 'senha_email');
define('EMAIL_REMETENTE', 'Portal Terapia');

// Integração WhatsApp (Evolution API)
define('ZAP_URL', 'https://sua-evolution-api.onrender.com');
define('ZAP_INSTANCE', 'sua_instancia');
define('ZAP_API_KEY', 'sua_api_key');
define('ZAP_NUMBER', '5500999999999');
define('ZAP_NUMBER_GWY', '5500999999999');

// Token de execução automatizada via Cron Job
define('CRON_TOKEN', 'defina_um_token_secreto');

/**
 * Inicia a conexão MySQLi legada quando necessária.
 *
 * @return mysqli|false Objeto de conexão ou false em caso de erro
 */
function conectar_db()
{
    $conn = new mysqli(DB_HOST, DB_USUARIO, DB_SENHA, DB_NOME);

    if ($conn->connect_error) {
        die("Falha na conexão com o MySQL: " . $conn->connect_error);
    }

    $conn->set_charset(DB_CHARSET);
    return $conn;
}
