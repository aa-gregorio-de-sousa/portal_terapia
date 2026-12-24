<?php

namespace sistema\Controlador\Admin;

use sistema\Modelo\PacienteModelo;
use sistema\Modelo\UsuarioModelo;
// Importação dos novos modelos de lookup
use sistema\Modelo\EstadoCivilModelo;
use sistema\Modelo\OrientacaoSexualModelo;
use sistema\Modelo\EscolaridadeModelo;
use sistema\Modelo\FrequenciaModelo;
use sistema\Nucleo\Helpers;

/** * Classe AdminPacientes
 * * Controlador para gerenciar o CRUD de pacientes no Painel Admin.
 * * @autor Gregorio
 * */
class AdminPacientes extends AdminControlador
{
    /**
     * Helper para buscar os dados das tabelas auxiliares (lookup tables).
     * @return array
     */
    private function buscarDadosAuxiliares(): array
    {
        // Esta é a linha 28, que causa o erro se o 'use' estiver faltando ou o Composer não carregar.
        return [
            'estados_civis' => (new EstadoCivilModelo())->busca()->resultado(true),
            'orientacoes_sexuais' => (new OrientacaoSexualModelo())->busca()->resultado(true),
            'escolaridades' => (new EscolaridadeModelo())->busca()->resultado(true),
            'frequencias' => (new FrequenciaModelo())->busca()->resultado(true),
        ];
    }
    
    public function listar(): void
    {
        $dados = filter_input_array(INPUT_POST, FILTER_DEFAULT);
        //$this->verificarPermissaoEscrita();// Descomentar para bloquear o acesso a Usuários level 2
        $paciente = new PacienteModelo();

        echo $this->template->renderizar("pacientes/listar.html",[
            'pacientes' => $paciente->buscarComRelacionamentos()->ordem('id DESC')->resultado(true),
            'total' => $paciente->total()// Total de Pacientes
            
        ]);
    }
    
    /**
     * Exibe o formulário de cadastro ou processa a submissão.
     */
    public function cadastrar(): void
    {
        $dados = filter_input_array(INPUT_POST, FILTER_DEFAULT);

        if ($dados) {
        $this->verificarPermissaoEscrita();
            $paciente = new PacienteModelo();
            
            $paciente->usuario_id = $dados['usuario_id'] ?? null;
            //Busca Nome e Email do usuário associado
            if ($paciente->usuario_id) {
                // Buscamos o usuário selecionado para extrair o nome e email
                $usuario = (new UsuarioModelo())->buscaPorId($paciente->usuario_id);
                
                // Define nome e email na tabela pacientes com base no usuário selecionado
                $paciente->nome = $usuario->nome ?? null;
                $paciente->email = $usuario->email ?? null;
            } else {
                //$paciente->nome = null;
                //$paciente->email = null;
                $paciente->nome = $dados['nome'] ?? null;
                $paciente->email = $dados['email'] ?? null;
            }
            //$paciente->nome = $dados['nome'] ?? null;
            //$paciente->email = $dados['email'] ?? null;
            $paciente->data_nascimento = $dados['data_nascimento'] ?? null;

            // 🆕 LÓGICA DE CÁLCULO DE IDADE
            if (!empty($paciente->data_nascimento)) {
                $paciente->idade = Helpers::contarIdade($paciente->data_nascimento);
            } else {
                //$paciente->idade = null;
                $paciente->idade = $dados['idade'] ?? null;
            }
            // FIM DA LÓGICA DE IDADE
            //$paciente->idade = $dados['idade'] ?? null;
            $paciente->religiao = $dados['religiao'] ?? null;
            
            // NOVOS CAMPOS ID
            $paciente->estado_civil_id = $dados['estado_civil_id'] ?? null;
            $paciente->orientacao_sexual_id = $dados['orientacao_sexual_id'] ?? null;
            $paciente->escolaridade_id = $dados['escolaridade_id'] ?? null;
            
            $paciente->profissao = $dados['profissao'] ?? null;
            $paciente->cargo_ocupacao = $dados['cargo_ocupacao'] ?? null;
            $paciente->tem_filhos = $dados['tem_filhos'] ?? null;
            $paciente->quantos_filhos = $dados['quantos_filhos'] ?? null;
            $paciente->ja_fez_psicoterapia = $dados['ja_fez_psicoterapia'] ?? null;
            $paciente->psicoterapia_periodo = $dados['psicoterapia_periodo'] ?? null;
            $paciente->consultou_psiquiatra_neurologista = $dados['consultou_psiquiatra_neurologista'] ?? null;
            $paciente->queixa_principal = $dados['queixa_principal'] ?? null;
            $paciente->uso_medicacao = $dados['uso_medicacao'] ?? null;
            $paciente->quais_medicacoes = $dados['quais_medicacoes'] ?? null;
            $paciente->doenca_problema_fisico = $dados['doenca_problema_fisico'] ?? null;
            
            // NOVOS CAMPOS ID DE FREQUÊNCIA
            $paciente->bebida_alcoolica_freq_id = $dados['bebida_alcoolica_freq_id'] ?? null;
            $paciente->cigarro_freq_id = $dados['cigarro_freq_id'] ?? null;
            $paciente->droga_ilicita_freq_id = $dados['droga_ilicita_freq_id'] ?? null;
            
            $paciente->endereco = $dados['endereco'] ?? null;
            $paciente->telefone = $dados['telefone'] ?? null;
            $paciente->nome_contato_emergencia = $dados['nome_contato_emergencia'] ?? null;
            $paciente->telefone_contato_emergencia = $dados['telefone_contato_emergencia'] ?? null;
            $paciente->grau_parentesco_emergencia = $dados['grau_parentesco_emergencia'] ?? null;
            $paciente->onde_encontrou_indicacao = $dados['onde_encontrou_indicacao'] ?? null;
            $paciente->observacoes = $dados['observacoes'] ?? null;
            
            if ($paciente->salvar()) {
            $this->verificarPermissaoEscrita();
                $this->mensagem->sucesso('✅ Paciente cadastrado com sucesso.')->flash();
                Helpers::redirecionar('admin/pacientes/listar');
            } else {
                $this->mensagem->erro($paciente->erro() ?? '❌ Não foi possível cadastrar o paciente.')->flash();
            }
        }
        
        // Mescla os dados auxiliares com os dados do usuário para a view
        $dados_formulario = array_merge(
            $this->buscarDadosAuxiliares(),
            [
                "usuarios" => (new UsuarioModelo())->busca()->resultado(true)
            ]
        );

        echo $this->template->renderizar('pacientes/formulario.html', $dados_formulario);
    }

    /**
     * Exibe o formulário de edição ou processa a submissão.
     * @param int $id ID do paciente a ser editado.
     */
    public function editar(int $id): void
    {
        $paciente = (new PacienteModelo())->buscaPorId($id);

        $dados = filter_input_array(INPUT_POST, FILTER_DEFAULT);
        
        if ($dados) {
        $this->verificarPermissaoEscrita();
            // NOTE: Mantém o ID original se não for fornecido no POST
            $paciente->usuario_id = $dados['usuario_id'] ?? $paciente->usuario_id; 
            // 🎯 APRIMORAMENTO: Busca Nome e Email do usuário associado
            if ($paciente->usuario_id) {
                // Buscamos o usuário selecionado para extrair o nome e email
                $usuario = (new UsuarioModelo())->buscaPorId($paciente->usuario_id);
                
                // Define nome e email na tabela pacientes com base no usuário selecionado
                $paciente->nome = $usuario->nome ?? null;
                $paciente->email = $usuario->email ?? null;
            } else {
                //$paciente->nome = null;
                //$paciente->email = null;
                $paciente->nome = $dados['nome'] ?? null;
                $paciente->email = $dados['email'] ?? null;
            }
            //$paciente->nome = $dados['nome'] ?? null;
            //$paciente->email = $dados['email'] ?? null;
            $paciente->data_nascimento = $dados['data_nascimento'] ?? null;
            // 🆕 LÓGICA DE CÁLCULO DE IDADE
            if (!empty($paciente->data_nascimento)) {
                $paciente->idade = Helpers::contarIdade($paciente->data_nascimento);
            } else {
                //$paciente->idade = null;
                $paciente->idade = $dados['idade'] ?? null;
            }
            // FIM DA LÓGICA DE IDADE
            //$paciente->idade = $dados['idade'] ?? null;
            $paciente->religiao = $dados['religiao'] ?? null;
            
            // NOVOS CAMPOS ID
            $paciente->estado_civil_id = $dados['estado_civil_id'] ?? null;
            $paciente->orientacao_sexual_id = $dados['orientacao_sexual_id'] ?? null;
            $paciente->escolaridade_id = $dados['escolaridade_id'] ?? null;
            
            $paciente->profissao = $dados['profissao'] ?? null;
            $paciente->cargo_ocupacao = $dados['cargo_ocupacao'] ?? null;
            $paciente->tem_filhos = $dados['tem_filhos'] ?? null;
            $paciente->quantos_filhos = $dados['quantos_filhos'] ?? null;
            $paciente->ja_fez_psicoterapia = $dados['ja_fez_psicoterapia'] ?? null;
            $paciente->psicoterapia_periodo = $dados['psicoterapia_periodo'] ?? null;
            $paciente->consultou_psiquiatra_neurologista = $dados['consultou_psiquiatra_neurologista'] ?? null;
            $paciente->queixa_principal = $dados['queixa_principal'] ?? null;
            $paciente->uso_medicacao = $dados['uso_medicacao'] ?? null;
            $paciente->quais_medicacoes = $dados['quais_medicacoes'] ?? null;
            $paciente->doenca_problema_fisico = $dados['doenca_problema_fisico'] ?? null;
            
            // NOVOS CAMPOS ID DE FREQUÊNCIA
            $paciente->bebida_alcoolica_freq_id = $dados['bebida_alcoolica_freq_id'] ?? null;
            $paciente->cigarro_freq_id = $dados['cigarro_freq_id'] ?? null;
            $paciente->droga_ilicita_freq_id = $dados['droga_ilicita_freq_id'] ?? null;

            $paciente->endereco = $dados['endereco'] ?? null;
            $paciente->telefone = $dados['telefone'] ?? null;
            $paciente->nome_contato_emergencia = $dados['nome_contato_emergencia'] ?? null;
            $paciente->telefone_contato_emergencia = $dados['telefone_contato_emergencia'] ?? null;
            $paciente->grau_parentesco_emergencia = $dados['grau_parentesco_emergencia'] ?? null;
            $paciente->onde_encontrou_indicacao = $dados['onde_encontrou_indicacao'] ?? null;
            $paciente->observacoes = $dados['observacoes'] ?? null;
            
            if ($paciente->salvar()) {
            $this->verificarPermissaoEscrita();
                $this->mensagem->sucesso('✅ Paciente atualizado com sucesso.')->flash();
                Helpers::redirecionar('admin/pacientes/listar');
            } else {
                $this->mensagem->erro($paciente->erro() ?? '❌ Não foi possível atualizar o paciente.')->flash();
            }
        }
        
        // Mescla os dados auxiliares com os dados do paciente e usuário para a view
        $dados_formulario = array_merge(
            $this->buscarDadosAuxiliares(),
            [
                "paciente" => $paciente,
                "usuarios" => (new UsuarioModelo())->busca()->resultado(true)
            ]
        );

        echo $this->template->renderizar('pacientes/formulario.html', $dados_formulario);
    }

    /**
     * Processa a exclusão de um paciente.
     * @param int $id ID do paciente a ser deletado.
     */
    public function deletar(int $id): void
    {
        if (is_int($id)) {
        $this->verificarPermissaoEscrita();
            $paciente = (new PacienteModelo())->buscaPorId($id);
            if(!$paciente){
                $this->mensagem->alerta('O Paciente que está tentando deletar não existe')->flash();
                Helpers::redirecionar('admin/pacientes/listar');
                }else{
                //ação para delatar na tabela Posts do Banco
                if($paciente->deletar()){
                    $this->mensagem->sucesso('Paciente deletado com sucesso')->flash();
                    Helpers::redirecionar('admin/pacientes/listar');
                }else{
                    $this->mensagem->erro($paciente->erro())->flash();
                    Helpers::redirecionar('admin/pacientes/listar');
                }
            }
        }
    }
}