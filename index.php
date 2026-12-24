<?php
//<link href= "https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">-->

// Arquivo index responsável pela inicialização do sistema
// Este arquivo foi adicionado ao Composer json
//require "sistema/config.php";
//Autoload do composer

// 1. 🎯 DEFINE A BASE DE OPERAÇÕES (Corrige o erro de diretório inexistente)
// Isso garante que o sistema saiba que tudo começa na public_html
chdir(__DIR__);

/*
// 🛡️ AJUSTE DE MIRA PARA O CRON (VERSÃO REFORÇADA)
if (isset($_SERVER['argv']) && count($_SERVER['argv']) > 1) {
    // 1. Limpa a rota de barras extras
    $rotaLimpa = trim($_SERVER['argv'][1], '/');
    $_SERVER['REQUEST_URI'] = '/' . $rotaLimpa;
    
    // 2. Define o método como GET (Isso resolve o erro "method not allowed")
    $_SERVER['REQUEST_METHOD'] = 'GET';
}
*/

// 2. Carrega as dependências do sistema
require 'vendor/autoload.php';

// 3. Inicia a sessão
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Normaliza REQUEST_URI quando o sistema roda em subdiretório (ex.: XAMPP /portal_terapia)
if (PHP_SAPI !== 'cli' && isset($_SERVER['REQUEST_URI'])) {
    $basePath = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
    if ($basePath !== '' && $basePath !== '/') {
        $uriPath = (string)parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
        if ($uriPath === $basePath || strpos($uriPath, $basePath . '/') === 0) {
            $restante = substr($uriPath, strlen($basePath)) ?: '/';
            $query = parse_url($_SERVER['REQUEST_URI'], PHP_URL_QUERY);
            $_SERVER['REQUEST_URI'] = $restante . ($query !== null ? '?' . $query : '');
        }
    }
}

// 🛡️ RECONHECIMENTO DE ALIADO (CRON JOB / CLI)
$tokenMestre = defined('CRON_TOKEN') ? (string)CRON_TOKEN : '';
$tokenRecebido = $_GET['token'] ?? null;

if (isset($_SERVER['argv']) && count($_SERVER['argv']) > 1) {
    // Organiza a rota para o Roteador
    $rotaLimpa = trim($_SERVER['argv'][1], '/');
    $_SERVER['REQUEST_URI'] = '/' . $rotaLimpa;
    $_SERVER['REQUEST_METHOD'] = 'GET';

    // Captura o token nos argumentos
    if ($tokenMestre !== '') {
        foreach ($_SERVER['argv'] as $arg) {
            if (strpos($arg, $tokenMestre) !== false) {
                $tokenRecebido = $arg;
                break;
            }
        }
    }
}

// 🔑 BYPASS DE SEGURANÇA: Se o token for válido, injetamos as credenciais
if ($tokenMestre !== '' && $tokenRecebido && strpos((string)$tokenRecebido, $tokenMestre) !== false) {
    $_SESSION['usuarioId'] = 999; 
    $_SESSION['adminUsuarioId'] = 999;
}

// 4. Executa o mapa de rotas
require "rotas.php";


?>



