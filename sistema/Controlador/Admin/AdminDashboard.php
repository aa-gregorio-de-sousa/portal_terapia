<?php

namespace sistema\Controlador\Admin;

use sistema\Nucleo\Sessao;
use sistema\Nucleo\Helpers;
use sistema\Modelo\PostModelo;
use sistema\Modelo\UsuarioModelo;
use sistema\Modelo\CategoriaModelo;
use sistema\Modelo\PacienteModelo;
use sistema\Modelo\RodadavidaRespostasModelo;
use sistema\Modelo\AgendamentoRegraModelo;
use sistema\Modelo\AgendamentoSessaoModelo;
use sistema\Modelo\FinanceiroModelo;



/** 
 * Classe AdminDashboard
 * 
 * @autor Gregorio
 * 
*/
class AdminDashboard extends AdminControlador
{
    public function dashboard():void
    {
        $posts = new PostModelo();
        $usuarios = new UsuarioModelo();
        $categorias = new CategoriaModelo();
        $pacientes = new PacienteModelo();
        $respostasRodadaVida = new RodadavidaRespostasModelo();
        $totalSessoesAgendadas = new AgendamentoSessaoModelo();
        $financeiro = new FinanceiroModelo();
        
        // 💰 CÁLCULO DO SALDO ANUAL (INTELIGÊNCIA FINANCEIRA)
        $anoAtual = date('Y');
        $lancamentos = $financeiro->busca("YEAR(data_vencimento) = {$anoAtual}")->resultado(true);
        
        $saldoAnual = 0;
        if ($lancamentos) {
            foreach ($lancamentos as $item) {
                $valor = (float)$item->valor;
                $saldoAnual += ($item->tipo === 'receita') ? $valor : -$valor;
            }
        }

        // ðŸŽ¯ Foco apenas nos totais necessÃ¡rios para os cards
        $dados = [
            'cards' => [
                'posts' => [
                    'label' => 'Posts',
                    'total' => $posts->busca()->total(),
                    'link' => Helpers::url('admin/posts/listar')
                ],
                'categorias' => [
                    'label' => 'Categorias',
                    'total' => $categorias->busca()->total(), 
                    'link' => Helpers::url('admin/categorias/listar')
                ],
                'usuarios' => [
                    'label' => 'UsuÃ¡rios',
                    'total' => $usuarios->busca()->total(),
                    'link' => Helpers::url('admin/usuarios/listar')
                ],
                'pacientes' => [ // Novo Card
                    'label' => 'ProntuÃ¡rios de Pacientes',
                    'total' => $pacientes->busca()->total(),
                    'link' => Helpers::url('admin/pacientes/listar')
                ],
                // << NOVO CARD: Total de Respostas da Roda da Vida
                'respostasRodadaVida' => [
                    'label' => 'Respostas da Roda da Vida',
                    'total' => $respostasRodadaVida->busca()->total(),
                    'link' => Helpers::url('admin/rodadavida_respostas/listar')
                ],
                'agendamentos' => [ 
                'label' => 'SessÃµes Agendadas',
                'total' => $totalSessoesAgendadas->busca()->total(),
                'link' => Helpers::url('admin/sessoes/listar')
                ],
                // AQUI ESTÁ O ALVO: Saldo formatado para o card
                'financeiro_saldo' => number_format($saldoAnual, 2, ',', '.')
            ],
            // VocÃª pode manter os dados detalhados se ainda os usa em algum lugar:
            'postsDetalhe'=> [
                'total'=>$posts->busca()->total(),
                'ativo'=>$posts->busca('status = 1')->total(),'inativo'=>$posts->busca('status=0')->total()
            ],
            'usuariosDetalhe'=>[
                'total'=>$usuarios->busca()->total(),
                'ativo'=>$usuarios->busca('status = 1')->total(),'inativo'=>$usuarios->busca('status=0')->total()
            ]
        ];

        echo $this->template->renderizar('dashboard.html', $dados);
    }
    
    public function sair():void
    {
        $sessao = new Sessao();
        $sessao->limpar('usuarioId');

        $this->mensagem->informa('Logout realizado com sucesso')->flash();
        Helpers::redirecionar('admin/login');
    }
}
?>