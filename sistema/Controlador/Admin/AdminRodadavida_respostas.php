<?php

namespace sistema\Controlador\Admin;

use sistema\Nucleo\Helpers;
use sistema\Modelo\RodadavidaRespostasModelo;
use sistema\Modelo\PacienteModelo;
use sistema\Modelo\UsuarioModelo;
use sistema\Modelo\EstadoCivilModelo;
use sistema\Modelo\OrientacaoSexualModelo;
use sistema\Modelo\EscolaridadeModelo;
use sistema\Modelo\FrequenciaModelo;

/**
 * Classe AdminRodadavida_respostas
 *
 * Controlador para gerenciar as 92 respostas da Roda da Vida (Modelo Eric Augusto).
 * * @autor Gregorio / Adaptado para Estrutura v92
 */
class AdminRodadavida_respostas extends AdminControlador
{
    private RodadavidaRespostasModelo $respostaModelo;

    public function __construct()
    {
        parent::__construct();
        $this->respostaModelo = new RodadavidaRespostasModelo();
    }

    /**
     * Listagem de todas as respostas com JOIN para pegar o nome do paciente
     */
    public function listar(): void
    {
        // Filtro tático por paciente (opcional)
        $filtroPacienteId = filter_input(INPUT_GET, 'paciente_id', FILTER_VALIDATE_INT);
        
        $clausula = null;
        if ($filtroPacienteId) {
            $clausula = "r.paciente_id = {$filtroPacienteId}";
        }

        $respostas = $this->respostaModelo->buscarComPaciente($clausula);
        $pacientes = (new PacienteModelo())->busca()->resultado(true);

        echo $this->template->renderizar('rodadavida_respostas/listar.html', [
            'respostas' => $respostas,
            'pacientes_lista' => $pacientes,
            'filtro_selecionado' => $filtroPacienteId
        ]);
    }

    /**
     * Cadastrar uma nova Roda da Vida com as 92 respostas
     */
    public function cadastrar(): void
    {
        $dados = filter_input_array(INPUT_POST, FILTER_DEFAULT);

        if (isset($dados)) {
            $respostas = new RodadavidaRespostasModelo();
            
            // 1. Identificação do Alvo (Paciente)
            $respostas->paciente_id = $dados['paciente_id'];
            
            // 2. Infiltração das 92 Respostas (Loop de p1 até p92)
            // Este loop varre o POST e joga os valores nas colunas numeradas
            for ($i = 1; $i <= 92; $i++) {
                $campo = "p{$i}";
                // Se o campo vier do formulário, salva. Senão, fica NULL.
                $respostas->$campo = (isset($dados[$campo]) && $dados[$campo] !== '') ? $dados[$campo] : null;
            }

            // 3. Persistência no Banco de Dados
            if ($respostas->salvar()) {
                $this->mensagem->sucesso('✅ Roda da Vida (92 pontos) registrada com sucesso!')->flash();
                Helpers::redirecionar('admin/rodadavida_respostas/listar');
            } else {
                $this->mensagem->erro('❌ Falha ao salvar: ' . ($respostas->erro() ?? 'Erro no banco.'))->flash();
            }
        }

        // Carrega pacientes para o select do formulário
        $dados_formulario = [
            "pacientes" => (new PacienteModelo())->busca()->resultado(true),
            "data_atual" => date('Y-m-d H:i:s')
        ];

        echo $this->template->renderizar('rodadavida_respostas/formulario.html', $dados_formulario);
    }

    /**
     * Visualizar o gráfico e as notas individuais
     */
    public function visualizar(int $id): void
    {
        $resposta = $this->respostaModelo->buscarComPaciente("r.id = :id", "id={$id}");
        
        if (!$resposta) {
            $this->mensagem->erro('⚠️ Registro não encontrado.')->flash();
            Helpers::redirecionar('admin/rodadavida_respostas/listar');
        }

        echo $this->template->renderizar('rodadavida_respostas/roda_da_vida_pacientes.html', [
            'resposta' => $resposta[0]
        ]);
    }

    /**
     * Eliminar registro do perímetro
     */
    public function deletar(int $id): void
    {
        if (is_int($id)) {
            $resposta = $this->respostaModelo->buscaPorId($id);
            
            if ($resposta && $resposta->deletar()) {
                $this->mensagem->sucesso('✅ Registro eliminado com sucesso.')->flash();
            } else {
                $this->mensagem->erro('❌ Falha ao eliminar o registro.')->flash();
            }
        }
        Helpers::redirecionar('admin/rodadavida_respostas/listar');
    }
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
            /*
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
            */
            $paciente->queixa_principal = $dados['queixa_principal'] ?? null;
            /*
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
            */
            $paciente->observacoes = $dados['observacoes'] ?? null;
            
            if ($paciente->salvar()) {
                $this->mensagem->sucesso('✅ Registro realizado com sucesso.')->flash();
                Helpers::redirecionar('admin/rodadavida_respostas/listar');
            } else {
                $this->mensagem->erro($paciente->erro() ?? '❌ Não foi possível registrar no prontuário do paciente.')->flash();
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
        
        //echo $this->template->renderizar('pacientes/formulario.html', $dados_formulario);
        echo $this->template->renderizar('rodadavida_respostas/formulario.html', $dados_formulario);

    }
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
}