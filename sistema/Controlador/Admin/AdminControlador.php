<?php


namespace sistema\Controlador\Admin;

use sistema\Nucleo\Controlador;
use sistema\Nucleo\Helpers;
use sistema\Controlador\Usuario\UsuarioControlador;
use sistema\Nucleo\Sessao;
use sistema\Nucleo\Mensagem;

class AdminControlador extends Controlador
{
    protected $usuario;

    // __construct v5 - SEGURANÇA MÁXIMA E RESTRIÇÃO DE ALVOS
    public function __construct()
    {
        parent::__construct("templates/admin/views");

        // 🔑 1. RECONHECIMENTO DE ALIADO (Bypass via Token configurado em config.php)
        $tokenMestre = defined('CRON_TOKEN') ? (string)CRON_TOKEN : '';
        
        $tokenURL = $_GET['token'] ?? null;
        $tokenCLI = null;
        if ($tokenMestre !== '' && isset($_SERVER['argv'])) {
            foreach ($_SERVER['argv'] as $arg) {
                if (strpos($arg, $tokenMestre) !== false) {
                    $tokenCLI = $arg;
                    break;
                }
            }
        }
        $tokenFinal = $tokenURL ?? $tokenCLI;

        // Se o token for detectado, aplicamos a Restrição de Perímetro
        if ($tokenMestre !== '' && $tokenFinal && strpos((string)$tokenFinal, $tokenMestre) !== false) {
            $urlAtual = $_SERVER['REQUEST_URI'] ?? '';
            
            // 🎯 LISTA BRANCA: O token SÓ funciona nestas coordenadas
            $missoesPermitidas = [
                'disparar-dia', 
                'notificarZap', 
                'reativarWebhook',
                'confirmarViaWebhook'
            ];

            $acessoAutorizado = false;
            foreach ($missoesPermitidas as $missao) {
                if (strpos($urlAtual, $missao) !== false) {
                    $acessoAutorizado = true;
                    break;
                }
            }

            if ($acessoAutorizado) {
                return; // 🔓 Missão autorizada. Bate continência e libera.
            } else {
                // 🚫 Tentativa de invasão: Token usado em zona proibida
                $this->mensagem->erro('⚠️ ALERTA: Este token não tem autorização para esta zona!')->flash();
                Helpers::redirecionar("admin/login");
                exit;
            }
        }

        // 📡 2. EXCEÇÃO ESPECÍFICA DO WEBHOOK (Se não usar token)
        $urlAtual = $_SERVER['REQUEST_URI'] ?? '';
        if (strpos($urlAtual, 'confirmarViaWebhook') !== false) {
            return; 
        }

        // 🛡️ 3. BLOQUEIO PADRÃO PARA HUMANOS (Login Requerido)
        $this->usuario = UsuarioControlador::usuario();

        if(!$this->usuario || $this->usuario->level < 2) {
            $this->mensagem->erro('Acesso restrito: Identifique-se para acessar a área administrativa.')->flash();

            $sessao = new \sistema\Nucleo\Sessao();
            $sessao->limpar('usuarioId');

            Helpers::redirecionar("admin/login");
            exit; 
        }
    }
    
    /**
     * 🛰️ SENTINELA GLOBAL: Trava de Escrita
     * Chame este método no início de qualquer função de Cadastrar, Editar ou Deletar.
    */
    protected function verificarPermissaoEscrita(): void
    {
        if ($this->usuario->level < 3) {
            (new Mensagem())->erro('🚫 ACESSO SOMENTE LEITURA: Seu nível de acesso não permite realizar alterações.')->flash();
            
            // Tenta voltar para a página anterior, se não conseguir, vai para o dashboard
            //$destino = $_SERVER['HTTP_REFERER'] ?? 'admin/dashboard';
            Helpers::redirecionar('admin/dashboard');
            exit;
        }
    }
    
}
?>