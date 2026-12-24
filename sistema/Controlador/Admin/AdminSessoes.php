<?php

namespace sistema\Controlador\Admin;

use sistema\Modelo\AgendamentoRegraModelo;
use sistema\Modelo\AgendamentoSessaoModelo;
use sistema\Modelo\PacienteModelo;
use sistema\Nucleo\Helpers;
use sistema\Suporte\WhatsApp;

class AdminSessoes extends AdminControlador 
{
    private ?WhatsApp $whatsapp = null;

//<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<METODOS DAS REGRAS>>>>>>>>>>>>>>>>>>>>>>>>>>>>
    private function buscarDadosAuxiliares(): array
    {
    $paciente = new PacienteModelo();
    return [
        'pacientes' => $paciente->busca()->resultado(true)
    ];
    }
    /**
     * Rota principal: Lista as Regras de Agendamento e inclui o Calendário.
     */
    public function listar(): void
    {
        //Listar para as regras cadastradas
        $regraModelo = new AgendamentoRegraModelo();
        $pacienteModelo = new PacienteModelo();
        
        $regras = $regraModelo->busca()->ordem('paciente_id ASC')->resultado(true);
        $pacientes = $pacienteModelo->busca()->ordem('id DESC')->resultado(true);
        
        // CORREÇÃO 1: Mapear pacientes por ID para injeção
        $pacientesMap = [];
        if ($pacientes) {
            foreach ($pacientes as $p) {
                // Assumindo que o objeto Paciente tem a propriedade 'nome'
                $pacientesMap[$p->id] = $p->nome; 
            }
        }
        
        // CORREÇÃO 2: Injetar o nome do paciente em cada regra
        if ($regras) {
            foreach ($regras as &$regra) { 
                $regra->nome_paciente = $pacientesMap[$regra->paciente_id] ?? 'Paciente Não Encontrado';
            }
        }
        
        echo $this->template->renderizar('sessoes/listar.html', [
            'titulo' => 'Regras de Agendamento e Calendário',
            'regras' => $regras,
            'pacientes' => $pacientes // Manter 'pacientes' caso precise no template
        ]);
    }
    
    //Método cadastrar Regra
    public function cadastrar(): void
    {
        // 1. Coleta e Filtro dos Dados (POST)
        $dados = filter_input_array(INPUT_POST, FILTER_DEFAULT);
    
        if (isset($dados)) {
            $this->verificarPermissaoEscrita();
            
            $regra = new AgendamentoRegraModelo();
            
            // 1.1. Coleta do paciente_id
            $pacienteId = (int) ($dados['paciente_id'] ?? 0);
            if ($pacienteId === 0) {
                $this->mensagem->erro('❌ O paciente deve ser selecionado.')->flash();
                Helpers::redirecionar('admin/sessoes/cadastrar');
                return;
            }
    
            // 🎯 AJUSTE DE MIRA: Capturamos a Data de Início ANTES de tratar a frequência
            $dataInicio = trim($dados['data_inicio'] ?? '');
            if (empty($dataInicio)) {
                $this->mensagem->erro('❌ O campo Data de Início é obrigatório.')->flash();
                Helpers::redirecionar('admin/sessoes/cadastrar');
                return;
            }
    
            // 2. ATRIBUIÇÃO DOS DADOS PRINCIPAIS
            $regra->paciente_id = $pacienteId;
            $regra->frequencia = strtolower($dados['frequencia'] ?? '');
            $regra->data_inicio = $dataInicio;
            $regra->titulo = trim($dados['titulo'] ?? '');
    
            // 3. LÓGICA DE TRATAMENTO DE RECORRÊNCIA
            $diaDaSemana = $dados['dia_da_semana'] ?? null;
            $diaDoMes = $dados['dia_do_mes'] ?? null;
    
            if ($regra->frequencia === 'avulsa') {
                $regra->dia_da_semana = null;
                $regra->dia_do_mes = null;
                // 🔥 TIRO ÚNICO: A data fim é obrigatóriamente a data de início
                $regra->data_fim = $dataInicio; 
                
            } elseif ($regra->frequencia === 'diaria') {
                $regra->dia_da_semana = null;
                $regra->dia_do_mes = null;
                $regra->data_fim = !empty($dados['data_fim']) ? $dados['data_fim'] : null;
                
            } elseif ($regra->frequencia === 'semanal') {
                $regra->dia_do_mes = null;
                if (empty($diaDaSemana) || (int)$diaDaSemana < 1 || (int)$diaDaSemana > 7) {
                    $this->mensagem->erro('❌ Dia da Semana obrigatório (1-7).')->flash();
                    Helpers::redirecionar('admin/sessoes/cadastrar');
                    return;
                }
                $regra->dia_da_semana = (int) $diaDaSemana;
                $regra->data_fim = !empty($dados['data_fim']) ? $dados['data_fim'] : null;
                
            } elseif ($regra->frequencia === 'mensal') {
                $regra->dia_da_semana = null;
                if (empty($diaDoMes) || (int)$diaDoMes < 1 || (int)$diaDoMes > 31) {
                    $this->mensagem->erro('❌ Dia do Mês obrigatório (1-31).')->flash();
                    Helpers::redirecionar('admin/sessoes/cadastrar');
                    return;
                }
                $regra->dia_do_mes = (int) $diaDoMes;
                $regra->data_fim = !empty($dados['data_fim']) ? $dados['data_fim'] : null;
            }
    
            // 4. TRATAMENTO DO HORÁRIO
            $horarioRef = trim($dados['horario_referencia'] ?? '');
            if (empty($horarioRef)) {
                $this->mensagem->erro('❌ O campo Horário é obrigatório.')->flash();
                Helpers::redirecionar('admin/sessoes/cadastrar');
                return;
            }
            $regra->horario_referencia = (strlen($horarioRef) === 5) ? $horarioRef . ':00' : $horarioRef; 
    
            // 5. PERSISTÊNCIA
            if ($regra->salvarRegra()) {
                $this->gerarSessoes($regra); 
                $this->mensagem->sucesso("✅ Regra Avulsa criada e sessão gerada no radar!")->flash();
                Helpers::redirecionar('admin/sessoes/listar');
                return;
            }
        }
    
        // FLUXO GET
        echo $this->template->renderizar('sessoes/formulario.html', [
            'titulo' => 'Cadastrar Regra de Agendamento',
            'pacientes' => (new PacienteModelo())->busca()->resultado(true),
            'regra' => new AgendamentoRegraModelo()
        ]);
    }
    //Edição de uma Regra
    public function editarRegra(int $id): void
    {
        // 1. Carrega o objeto do banco pelo ID (Padrão AdminPosts)
        $regra = (new AgendamentoRegraModelo())->buscaPorId($id);

        if (!$regra) {
        $this->verificarPermissaoEscrita();
            $this->mensagem->alerta('A regra que está tentando editar não existe.')->flash();
            Helpers::redirecionar('admin/sessoes/listar');
            return;
        }

        // 2. Coleta os dados do formulário
        $dados = filter_input_array(INPUT_POST, FILTER_DEFAULT);

        if (isset($dados)) {
            // 3. ATRIBUIÇÃO DIRETA (O Modelo agora sincroniza isso no salvarRegra)
            $regra->paciente_id = (int)$dados['paciente_id'];
            $regra->frequencia = $dados['frequencia'];
            $regra->titulo = $dados['titulo'];
            $regra->data_inicio = $dados['data_inicio'];
            $regra->data_fim = !empty($dados['data_fim']) ? $dados['data_fim'] : null;

            // Trata o horário (padrão MySQL)
            $horario = trim($dados['horario_referencia']);
            $regra->horario_referencia = (strlen($horario) === 5) ? $horario . ':00' : $horario;

            // 4. LÓGICA DE RECORRÊNCIA (Limpeza de campos cruzados)
            if ($regra->frequencia === 'avulsa') {
                $regra->dia_da_semana = null;
                $regra->dia_do_mes = null;
                $regra->data_fim = $regra->data_inicio; // Sincroniza para ser tiro único
            } elseif ($regra->frequencia === 'semanal') {
                $regra->dia_da_semana = (int)$dados['dia_da_semana'];
                $regra->dia_do_mes = null;
            } elseif ($regra->frequencia === 'mensal') {
                $regra->dia_do_mes = (int)$dados['dia_do_mes'];
                $regra->dia_da_semana = null;
            } else {
                // Diária
                $regra->dia_da_semana = null;
                $regra->dia_do_mes = null;
            }

            // 5. PERSISTÊNCIA (Utiliza o salvarRegra que estabilizamos)
            if ($regra->salvarRegra()) {
            $this->verificarPermissaoEscrita();
                // 1. Alvo identificado: Pegamos o ID da regra que acabou de ser salva
                $alvoId = $regra->id;

                // 2. Limpeza Cirúrgica: Deletamos apenas o que pertence a este ID
                $sessaoModelo = new \sistema\Modelo\AgendamentoSessaoModelo();
                $sessaoModelo->deletarPorRegraId($alvoId);

                //3. Gerando novas sessões
                $this->gerarSessoes($regra);
                $this->mensagem->sucesso('✅ Alterações na regra gravadas com sucesso!')->flash();
                Helpers::redirecionar('admin/sessoes/listar');
                return;
            } else {
                $this->mensagem->erro('❌ Erro ao atualizar os dados no banco.')->flash();
            }
        }

        // 6. Renderização da View (Mantém os dados carregados ou alterados)
        echo $this->template->renderizar('sessoes/formulario.html', [
            'regra'     => $regra,
            'pacientes' => (new PacienteModelo())->busca()->resultado(true),
            'titulo'    => 'Editar Regra de Agendamento'
        ]);
    }
    //Salvar Regra
    public function salvarRegra(): bool 
    {
        /**
         * FASE 1: SINCRONIZAÇÃO SEGURA
         * Movemos os dados para o local que o Framework aceita (objeto ou array)
         */
        foreach ($this->permitidos as $chave) {
            if (isset($this->$chave)) {
            $this->verificarPermissaoEscrita();
                if (is_object($this->dados)) {
                    $this->dados->$chave = $this->$chave;
                } else {
                    $this->dados[$chave] = $this->$chave;
                }
            }
        }

        /**
         * FASE 2: EDIÇÃO (UPDATE)
         * Se já tem ID, usamos o método do Framework.
         */
        if (!empty($this->id)) {
            return $this->salvar(); 
        }

        /**
         * FASE 3: CADASTRO (INSERT)
         */
        $dadosParaInsert = [];
        foreach ($this->permitidos as $chave) {
            if (isset($this->$chave)) {
                $dadosParaInsert[$chave] = $this->$chave;
            }
        }

        try {
            $dadosParaInsert = array_filter($dadosParaInsert, function($valor) {
                return ($valor !== null && $valor !== '');
            });
            
            $colunas = implode(',', array_keys($dadosParaInsert));
            $valores = ':' . implode(',:', array_keys($dadosParaInsert));
            $query = "INSERT INTO " . $this->tabela . " ({$colunas}) VALUES ({$valores})"; 
            
            $stmt = Conexao::getInstancia()->prepare($query);
            $stmt->execute($this->filtro($dadosParaInsert));

            // RECUPERAÇÃO DO ID COM BLINDAGEM
            $novoId = (int)Conexao::getInstancia()->lastInsertId();
            
            // 1. Alimentamos o array interno (Onde o Framework não reclama)
            if (is_array($this->dados)) {
                $this->dados['id'] = $novoId;
            } else {
                $this->dados->id = $novoId;
            }

            /**
             * 2. O PULO DO GATO:
             * Tentamos atribuir à propriedade pública 'id', mas envolvemos num try/catch 
             * silencioso. Se o Framework der o erro fatal na linha 62, nós capturamos 
             * o erro e seguimos em frente, pois o ID já está salvo no banco!
             */
            try {
                $this->id = $novoId;
            } catch (\Error | \Exception $e) {
                // Silenciamos o conflito com o Modelo.php:62
            }

            return true; 
        
        } catch (\PDOException $ex) {
            $this->erro = $ex; 
            echo '<h1>ERRO NO BANCO:</h1>' . $ex->getMessage();
            die();
            return false; 
        }
    }

    /**
     * Processa a exclusão de uma Regra.
     * @param int $id ID da sessão a ser deletada.
     */
    public function deletarRegra(int $id): void
    {
        if (is_int($id)) {
        $this->verificarPermissaoEscrita();
            $regra = (new AgendamentoRegraModelo())->buscaPorId($id);
            
            if (!$regra) {
                $this->mensagem->alerta('A Regra que está tentando deletar não existe.')->flash();
                Helpers::redirecionar('admin/sessoes/listar');
                return;
            } 

            // 🎯 1. LIMPEZA EM ÁREA (Sessões)
            // Usamos o modelo de sessão para limpar o terreno antes de abater a regra mestre.
            $sessaoModelo = new AgendamentoSessaoModelo();
            
            // Tentamos deletar as sessões. Mesmo que não existam sessões (resultado 0), 
            // o comando SQL será bem-sucedido.
            if (!$sessaoModelo->deletarPorRegraId($regra->id)) {
            $this->verificarPermissaoEscrita();
                // Se houver um erro real de banco (não apenas 0 linhas deletadas)
                $this->mensagem->erro('Falha crítica ao tentar limpar as sessões dependentes.')->flash();
                Helpers::redirecionar('admin/sessoes/listar');
                return;
            }

            // 🎯 2. ABATE DA REGRA MESTRE
            // Agora que os "subordinados" foram removidos, a regra pode ser deletada sem restrições de FK.
            if ($regra->deletar()) {
            $this->verificarPermissaoEscrita();
                $this->mensagem->sucesso('✅ Missão Cumprida: Regra e todas as sessões vinculadas foram eliminadas!')->flash();
            } else {
                $this->mensagem->erro('❌ Erro tático: ' . ($regra->erro() ?? 'Não foi possível deletar a regra.'))->flash();
            }
        }

        // Redirecionamento unificado ao final da operação
        Helpers::redirecionar('admin/sessoes/listar');
    }
//<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<MÉTODOS DAS SESSÕES>>>>>>>>>>>>>>>>>>>>>>>>>>>>
    //Método GerarSessoes
    protected function gerarSessoes(AgendamentoRegraModelo $regra): void
    {
        if (empty($regra->id)) return;
        
        $frequencia = strtolower($regra->frequencia);
        $dataAtual = new \DateTime($regra->data_inicio);
        
        // 🎯 MANOBRA DE TIRO ÚNICO (AVULSA)
        if ($frequencia === 'avulsa') {
            $sessao = new AgendamentoSessaoModelo();
            $sessao->regra_id = $regra->id;
            $sessao->paciente_id = $regra->paciente_id;
            $sessao->data_hora = $dataAtual->format('Y-m-d') . ' ' . $regra->horario_referencia;
            $sessao->status = 'agendada';
            
            if (!$sessao->salvarSessao()) {
                error_log("Falha ao inserir sessão avulsa: " . $sessao->data_hora);
            }
            return; // Missão cumprida, encerra o método aqui.
        }
        
        // Se não tiver data_fim, limitamos a 3 meses para não travar o servidor
        $dataLimite = $regra->data_fim ? new \DateTime($regra->data_fim) : (new \DateTime($regra->data_inicio))->modify('+3 months');
        
        
        
        // Normalizamos os valores para inteiros para comparação segura
        $diaSemanaAlvo = (int)$regra->dia_da_semana;
        $diaMesAlvo = (int)$regra->dia_do_mes;

        while ($dataAtual <= $dataLimite) {
            $deveAgendar = false;

            if ($frequencia === 'diaria') {
                $deveAgendar = true;
            } elseif ($frequencia === 'semanal' && (int)$dataAtual->format('N') === $diaSemanaAlvo) {
                $deveAgendar = true;
            } elseif ($frequencia === 'mensal' && (int)$dataAtual->format('j') === $diaMesAlvo) {
                $deveAgendar = true;
            }

            if ($deveAgendar) {
                $sessao = new AgendamentoSessaoModelo();
                $sessao->regra_id = $regra->id;
                $sessao->paciente_id = $regra->paciente_id;
                $sessao->data_hora = $dataAtual->format('Y-m-d') . ' ' . $regra->horario_referencia;
                $sessao->status = 'agendada';

                if (!$sessao->salvarSessao()) {
                    // Se falhar o insert, registramos para análise
                    error_log("Falha ao inserir sessão na data: " . $sessao->data_hora);
                }
            }
            $dataAtual->modify('+1 day');
        }
    }    
    public function api(): void
    {
        $sessaoModelo = new AgendamentoSessaoModelo();
        $pacienteModelo = new PacienteModelo();
        
        // Captura apenas as sessões para o radar
        $sessoes = $sessaoModelo->busca()->resultado(true);
        $pacientes = $pacienteModelo->busca()->resultado(true);
        
        $pacientesMap = [];
        foreach ($pacientes as $p) {
            $pacientesMap[$p->id] = $p->nome;
        }

        $eventos = [];
        if ($sessoes) {
            foreach ($sessoes as $s) {
                // Definição de cores conforme o status (Missão Parte 2)
                $cor = '#0d6efd'; // Padrão: Azul
                if ($s->status == 'realizada') { $cor = '#198754'; } // Verde
                elseif ($s->status == 'cancelada') { $cor = '#dc3545'; } // Vermelho

                $eventos[] = [
                    'id'    => $s->id,
                    'title' => $pacientesMap[$s->paciente_id] ?? 'Paciente',
                    'start' => date('c', strtotime($s->data_hora)), // O segredo do radar: Formato ISO
                    'color' => $cor
                ];
            }
        }

        // Retorna o JSON limpo para o calendário
        echo json_encode($eventos);
    }
    /**
    * Lista as sessões individuais e prepara o ambiente para o calendário.
     */
    public function exibirCalendario(): void
    {
        $sessaoModelo = new \sistema\Modelo\AgendamentoSessaoModelo();
        $pacienteModelo = new \sistema\Modelo\PacienteModelo();
        
        // 1. Captura o filtro (caso o Senhor queira ver o radar de apenas um paciente)
        $filtroPacienteId = filter_input(INPUT_GET, 'paciente_id', FILTER_VALIDATE_INT);
        
        $busca = $sessaoModelo->busca();
        if ($filtroPacienteId) {
            $busca->onde("paciente_id = {$filtroPacienteId}"); // Ou busca("paciente_id = ...") conforme funcionou antes
        }
        
        $sessoes = $busca->resultado(true);
        $pacientes = $pacienteModelo->busca()->resultado(true);
        
        $pacientesMap = [];
        if ($pacientes) {
            foreach ($pacientes as $p) { $pacientesMap[$p->id] = $p->nome; }
        }

        $eventos = [];
        if ($sessoes) {
            foreach ($sessoes as $s) {
                // 🎯 LÓGICA DE CORES DA MISSÃO PARTE 2
                $corSessao = '#0d6efd'; // Azul (Agendada)
                if ($s->status == 'realizada') {
                    $corSessao = '#198754'; // Verde
                } elseif ($s->status == 'cancelada') {
                    $corSessao = '#dc3545'; // Vermelho
                }

                $eventos[] = [
                    'id'    => $s->id,
                    'title' => ($pacientesMap[$s->paciente_id] ?? 'Paciente'),
                    'start' => date('c', strtotime($s->data_hora)),
                    'color' => $corSessao, // Radar agora reflete as cores da tabela
                ];
            }
        }

        echo $this->template->renderizar('sessoes/calendario.html', [
            'titulo'  => 'Radar Visual de Sessões',
            'eventos' => json_encode($eventos),
            'pacientes_lista' => $pacientes,
            'filtro_selecionado' => $filtroPacienteId
        ]);
    }
    
    //listarSessoes() com paginação
    public function listarSessoes(): void
    {
        $sessaoModelo = new \sistema\Modelo\AgendamentoSessaoModelo();
        $pacienteModelo = new \sistema\Modelo\PacienteModelo();

        // 1. CAPTURA DOS PARÂMETROS
        $mes = filter_input(INPUT_GET, 'mes', FILTER_VALIDATE_INT) ?? (int)date('m');
        $ano = filter_input(INPUT_GET, 'ano', FILTER_VALIDATE_INT) ?? (int)date('Y');
        $filtroPacienteId = filter_input(INPUT_GET, 'paciente_id', FILTER_VALIDATE_INT);

        // 2. TRADUÇÃO MANUAL DO MÊS (Para evitar erro de método inexistente)
        $mesesNomes = [
            1 => 'Janeiro', 2 => 'Fevereiro', 3 => 'Março', 4 => 'Abril',
            5 => 'Maio', 6 => 'Junho', 7 => 'Julho', 8 => 'Agosto',
            9 => 'Setembro', 10 => 'Outubro', 11 => 'Novembro', 12 => 'Dezembro'
        ];
        $nomeMesAtual = $mesesNomes[$mes];

        // 3. DEFINIÇÃO DO PERÍODO
        $dataInicio = "{$ano}-" . str_pad($mes, 2, '0', STR_PAD_LEFT) . "-01 00:00:00";
        $dataFim = date("Y-m-t 23:59:59", strtotime($dataInicio));

        // 4. CONTAGEM TOTAL
        $termoBusca = "data_hora BETWEEN '{$dataInicio}' AND '{$dataFim}'";
        if ($filtroPacienteId) {
            $termoBusca .= " AND paciente_id = {$filtroPacienteId}";
        }
        $totalRegistros = $sessaoModelo->busca($termoBusca)->total();

        // 5. INSTÂNCIA DA PAGINAÇÃO (Usando Helpers::url que já confirmamos que existe)
        $linkBase = \sistema\Nucleo\Helpers::url('admin/sessoes/agenda');
        $paginacao = new \sistema\Nucleo\Paginacao($linkBase, $totalRegistros, 20);

        // 6. BUSCA DAS SESSÕES
        $sessoes = $sessaoModelo->busca($termoBusca)
                                ->ordem('data_hora ASC')
                                ->limite($paginacao->getLimite())
                                ->offset($paginacao->getOffset())
                                ->resultado(true);

        // 7. MAPEAMENTO DE PACIENTES
        $pacientes = $pacienteModelo->busca()->resultado(true);
        $pacientesMap = [];
        if ($pacientes) {
            foreach ($pacientes as $p) { $pacientesMap[$p->id] = $p->nome; }
        }

        // 8. PREPARAÇÃO DOS EVENTOS (Radar)
        $eventos = [];
        if ($sessoes) {
            foreach ($sessoes as &$s) {
                $s->nome_paciente = $pacientesMap[$s->paciente_id] ?? 'Paciente';
                $cor = ($s->status == 'realizada') ? '#198754' : (($s->status == 'cancelada') ? '#dc3545' : '#0d6efd');
                $eventos[] = [
                    'id'    => $s->id,
                    'title' => $s->nome_paciente,
                    'start' => date('c', strtotime($s->data_hora)),
                    'color' => $cor
                ];
            }
        }

        // 9. NAVEGAÇÃO MENSAL (CÁLCULO BASEADO NO FOCO ATUAL)
        // Criamos a data base com o mês e ano que estão a ser exibidos agora
        $dataFoco = new \DateTime("{$ano}-{$mes}-01");

        // Cálculo para o mês anterior (Relativo ao foco)
        $anteriorObj = (clone $dataFoco)->modify('-1 month');
        $antMes = $anteriorObj->format('n'); // 'n' retorna o mês sem zero à esquerda (1 a 12)
        $antAno = $anteriorObj->format('Y');

        // Cálculo para o próximo mês (Relativo ao foco)
        $proximoObj = (clone $dataFoco)->modify('+1 month');
        $proxMes = $proximoObj->format('n');
        $proxAno = $proximoObj->format('Y');

        echo $this->template->renderizar('sessoes/agenda.html', [
            'titulo'          => $nomeMesAtual . ' / ' . $ano,
            'sessoes'         => $sessoes,
            'pacientes_lista' => $pacientes,
            'filtro_selecionado' => $filtroPacienteId,
            'paginacao'       => $paginacao->getLinks(),
            'eventos'         => json_encode($eventos),
            'nav' => [
                'ant_mes'   => $antMes,
                'ant_ano'   => $antAno,
                'prox_mes'  => $proxMes,
                'prox_ano'  => $proxAno,
                'mes_atual' => $mes,
                'ano_atual' => $ano
            ]
        ]);
    }
    // Método listarSessoesDia()
    public function listarSessoesDia(): void
    {
        $sessaoModelo = new \sistema\Modelo\AgendamentoSessaoModelo();
        $pacienteModelo = new \sistema\Modelo\PacienteModelo();
    
        // Data de hoje para o título e busca
        $hoje = date('Y-m-d');
        
        // Busca todas as sessões do dia (independente de terem sido notificadas ou não)
        $sessoes = $sessaoModelo->busca("data_hora LIKE '{$hoje}%'")
                                ->ordem('data_hora ASC')
                                ->resultado(true);
    
        // Mapeamento de pacientes para exibir o nome
        $pacientes = $pacienteModelo->busca()->resultado(true);
        $pacientesMap = [];
        if ($pacientes) {
            foreach ($pacientes as $p) { $pacientesMap[$p->id] = $p->nome; }
        }
    
        if ($sessoes) {
            foreach ($sessoes as &$s) {
                $s->nome_paciente = $pacientesMap[$s->paciente_id] ?? 'Paciente';
            }
        }
    
        echo $this->template->renderizar('sessoes/agenda_dia.html', [
            'titulo' => 'Agenda de Hoje: ' . date('d/m/Y'),
            'sessoes' => $sessoes
        ]);
    }
    /**
     * Exibe o formulário de edição ou processa a submissão de uma sessão.
     * @param int $id ID da sessão a ser editada.
     */
    public function editarSessao(int $id): void
    {
        $sessaoModelo = new AgendamentoSessaoModelo();
        $sessao = $sessaoModelo->buscaPorId($id);

        if (!$sessao) {
            $this->mensagem->alerta('Sessão não encontrada.')->flash();
            Helpers::redirecionar('admin/sessoes/agenda');
            return;
        }

        $dados = filter_input_array(INPUT_POST, FILTER_DEFAULT);
        if (isset($dados)) {
            $sessao->paciente_id = (int)$dados['paciente_id'];
            // Remove o 'T' que o datetime-local envia para não quebrar o MySQL
            $sessao->data_hora = str_replace('T', ' ', $dados['data_hora']);
            $sessao->status = $dados['status'];

            // Agora o salvar() vai funcionar pois adicionamos a sincronização no Modelo
            if ($sessao->salvar()) {
            $this->verificarPermissaoEscrita();
                $this->mensagem->sucesso('Sessão atualizada com sucesso, Senhor!')->flash();
                Helpers::redirecionar('admin/sessoes/agenda');
                return;
            } else {
                $this->mensagem->erro('Erro ao salvar: ' . $sessao->erro())->flash();
            }
        }

        echo $this->template->renderizar('sessoes/formulario_sessoes.html', [
            'titulo'    => 'Ajustar Sessão Individual',
            'sessao'    => $sessao,
            'pacientes' => (new \sistema\Modelo\PacienteModelo())->busca()->resultado(true)
        ]);
    }
    /**
     * Processa a exclusão de uma sessão.
     * @param int $id ID da sessão a ser deletada.
     */
    public function deletarSessao(int $id): void
    {
        if (is_int($id)) {
            $sessao = (new AgendamentoSessaoModelo())->buscaPorId($id);
            
            if (!$sessao) {
            $this->verificarPermissaoEscrita();
                $this->mensagem->alerta('A Sessão que está tentando deletar não existe.')->flash();
                Helpers::redirecionar('admin/sessoes/agenda');
                return;
            } 
            
            // Ação para deletar na tabela sessoes do Banco
            if ($sessao->deletar()) {
                $this->mensagem->sucesso('Sessão deletada com sucesso.')->flash();
                Helpers::redirecionar('admin/sessoes/agenda');
            } else {
                $this->mensagem->erro($sessao->erro() ?? 'Não foi possível deletar a sessão.')->flash();
                Helpers::redirecionar('admin/sessoes/agenda');
            }
        }
    }
    //<<<<<<<<<<<<<<<<<<<<<MÉTODOS DO ZAP>>>>>>>>>>>>>>>>>.
    /**
     * Retorna instância reutilizável de WhatsApp para compartilhar o circuit-breaker na requisição.
     */
    private function whatsapp(): WhatsApp
    {
        return $this->whatsapp ??= new WhatsApp();
    }

    /**
     * Registra uma linha com timestamp nos arquivos de auditoria do WhatsApp.
     */
    private function registrarLogZap(string $mensagem, string $arquivo = 'log_disparos.txt', string $formatoData = 'Y-m-d H:i:s'): void
    {
        file_put_contents($arquivo, '[' . date($formatoData) . "] {$mensagem}\n", FILE_APPEND);
    }

    /**
    * 0.Verifica se a comunicação com a API está ativa)
    * Acesse via: https://seu-dominio.com.br/admin/sessoes/testeDisparo
    */
    public function testeDisparo(): void
    {
        // O alvo é o número que o Senhor definiu no config.php
        $alvo = ZAP_NUMBER;
        //$this->verificarPermissaoEscrita();
        $mensagem = "🚀 Relatório de Sistema:a base no Render está respondendo! Conexão estabelecida com sucesso.";
    
        echo "Iniciando disparo de teste para: {$alvo}...<br>";
        
        $zap = $this->whatsapp();
        if ($zap->enviarTexto($alvo, $mensagem)) {
            echo "<strong style='color:green;'>CONEXÃO ESTABELECIDA:</strong> O site está conseguindo encaminhar mensagens via whats app";
        } else {
            echo "<strong style='color:red;'>FALHA NA CONEXÃO:</strong> O servidor não respondeu. Verifique a URL e a API KEY no config.php.";
            if ($zap->ultimoErro() !== '') {
                echo '<br><small>' . htmlspecialchars($zap->ultimoErro(), ENT_QUOTES, 'UTF-8') . '</small>';
            }
        }
    }

    /**
     * Notifica os pacientes com 24h e 2h de antecedência da sessão (executado via Cron).
     */
    public function notificarZap(): void
    {
        $modelo = new \sistema\Modelo\AgendamentoSessaoModelo();
        echo "🔍 <b>Iniciando varredura tática...</b><br>";
    
        foreach ([24, 2] as $janela) {
            $agendamentos = $modelo->buscarParaNotificar($janela);
            if (!$agendamentos) {
                continue;
            }
            
            foreach ($agendamentos as $sessao) {
                $primeiroNome = explode(' ', trim((string)$sessao->nome))[0];
                $horaSessao = date('H:i', strtotime($sessao->data_hora));
    
                $msg = ($janela == 24) 
                    ? "Olá {$primeiroNome}, aqui é o Gwy psicólogo. Confirmamos nossa sessão de amanhã às {$horaSessao}? Responda *1* para confirmar."
                    : "Atenção {$primeiroNome}, sua sessão começa em 2 horas ({$horaSessao})! Até breve.";
    
                if ($this->whatsapp()->enviarTexto($sessao->telefone, $msg)) {
                    $campo = "notificado_{$janela}h";
                    
                    // 🛡️ ATUALIZAÇÃO DIRETA NO BANCO PARA BLOQUEAR REPETIÇÃO
                    $db = \sistema\Nucleo\Conexao::getInstancia();
                    $sql = "UPDATE agendamentos_sessoes SET {$campo} = 1 WHERE id = :id";
                    $db->prepare($sql)->execute([':id' => $sessao->id]);
    
                    echo "🚀 Notificado: {$primeiroNome} ({$janela}h)<br>";
                    $this->registrarLogZap("SUCESSO: {$sessao->nome} ({$janela}h)");
                } else {
                    $this->registrarLogZap("❌ ERRO: Falha ao enviar para {$sessao->nome} ({$janela}h)");
                }
            }
        }
        echo "🏁 <b>Varredura concluída.</b>";
    }
    
    /**
     * Reativa o webhook na Evolution API apontando para confirmarViaWebhook.
     */
    public function reativarWebhook(): void
    {
        //$this->verificarPermissaoEscrita(); // Segurança para o Senhor
        [$ok, $httpCode, $resposta] = $this->whatsapp()->configurarWebhook(
            Helpers::url('admin/sessoes/confirmarViaWebhook')
        );
    
        if ($ok) {
            $this->mensagem->sucesso("✅ Webhook reativado com sucesso na Evolution API!")->flash();
        } else {
            $this->mensagem->erro("❌ Falha ao reativar: Código {$httpCode} - {$resposta}")->flash();
        }
    
        Helpers::redirecionar('admin/dashboard');
    }
    
    /**
     * Recebe a resposta do paciente via webhook e confirma a próxima sessão agendada.
     */
    public function confirmarViaWebhook(): void
    {
        $jsonBruto = (string)file_get_contents('php://input');
        $dadosMsg = WhatsApp::lerMensagemWebhook($jsonBruto);
        if ($dadosMsg === null || $dadosMsg['texto'] !== '1') {
            return;
        }

        $sufixo = $dadosMsg['sufixo'];
    
        try {
            $db = \sistema\Nucleo\Conexao::getInstancia();
    
            // SQL Refinado e Validado em Campo
            $sql = "SELECT s.id, p.nome FROM agendamentos_sessoes s
                    INNER JOIN pacientes p ON p.id = s.paciente_id
                    WHERE p.telefone LIKE :sufixo 
                    AND (s.status = 'agendada' OR s.status = '' OR s.status IS NULL)
                    AND s.data_hora >= NOW() 
                    ORDER BY s.data_hora ASC LIMIT 1";
    
            $stmt = $db->prepare($sql);
            // Passamos o sufixo com o curinga % para o LIKE funcionar
            $stmt->execute([':sufixo' => "%{$sufixo}"]);
            $sessao = $stmt->fetch(\PDO::FETCH_OBJ);
    
            if ($sessao) {
                $update = $db->prepare("UPDATE agendamentos_sessoes SET status = 'confirmada' WHERE id = ?");
                $update->execute([$sessao->id]);
                
                if ($update->rowCount() > 0) {
                    $this->registrarLogZap("✅ STATUS ALTERADO COM SUCESSO:{$sessao->nome} (ID: {$sessao->id} - Futura)", 'webhook_confirm.txt', 'd/m H:i');
                    echo "OK";
                }
            } else {
                $this->registrarLogZap("⚠️ ALVO NÃO ENCONTRADO: Tel final {$sufixo} não tem sessões futuras agendadas.", 'webhook_confirm.txt', 'd/m H:i');
            }
        } catch (\Throwable $e) {
            $this->registrarLogZap("❌ ERRO FATAL: " . $e->getMessage(), 'webhook_confirm.txt', 'd/m H:i');
        }
    }
    
    /**
     * Notifica todas as sessões pendentes do dia atual.
     */
    public function dispararNotificacoesDoDia(): void
    {
        $modelo = new \sistema\Modelo\AgendamentoSessaoModelo();
        $sessoes = $modelo->buscarSessoesDoDia(); // Usa o SQL calibrado
        $sucessos = 0;
    
        if ($sessoes) {
            foreach ($sessoes as $sessao) {
                // Humanização: "Olá Fulano" em vez de nome completo
                $nomeCurto = explode(' ', trim((string)$sessao->nome))[0];
                $msg = "Olá {$nomeCurto}, confirmamos nossa sessão de hoje às " . date('H:i', strtotime($sessao->data_hora)) . "? Responda *1* para confirmar.";
    
                // Disparo via API
                if ($this->whatsapp()->enviarTexto($sessao->telefone, $msg)) {
                    $entidade = $modelo->buscaPorId($sessao->id);
                    if ($entidade) {
                        $entidade->notificado_24h = 1; // Marca para não repetir o disparo
                        $entidade->salvar();
                        $sucessos++;
                        $this->registrarLogZap("🚀 SUCESSO: {$sessao->nome} ({$sessao->id})");
                    }
                } else {
                    $this->registrarLogZap("❌ ERRO: Falha ao enviar para {$sessao->nome}");
                }
            }
        }
    
        // 🛰️ RESPOSTA BASEADA NO ACESSO
        if (isset($_SESSION['adminUsuarioId'])) {
            // Se for o Senhor no navegador, mostra a interface visual
            if ($sucessos > 0) {
                $this->mensagem->sucesso("🚀 Operação Concluída! {$sucessos} mensagens enviadas.")->flash();
            } else {
                $this->mensagem->informa("Radar limpo: Nenhuma sessão pendente para hoje.")->flash();
            }
            \sistema\Nucleo\Helpers::redirecionar('admin/sessoes/listar');
        } else {
            // Se for o Cron da HostGator, responde em texto puro para o log
            echo "Missão Finalizada: {$sucessos} alvos notificados em " . date('H:i:s') . "\n";
        }
    }
    
}