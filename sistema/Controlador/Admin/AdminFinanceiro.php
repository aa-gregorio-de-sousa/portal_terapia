<?php

namespace sistema\Controlador\Admin;

use sistema\Modelo\FinanceiroModelo;
use sistema\Modelo\PacienteModelo;
use sistema\Nucleo\Helpers;
use sistema\Nucleo\Paginacao;
use sistema\Nucleo\Conexao;
use DateTime;
use Exception;

/**
 * Classe AdminFinanceiro
 * Controlador para gerenciar o financeiro no Painel Admin.
 */
class AdminFinanceiro extends AdminControlador
{
    // Listar() v4
    public function listar(): void
    {
        $financeiroModelo = new \sistema\Modelo\FinanceiroModelo();
    
        // 1. CAPTURA DOS PARÂMETROS (Doutrina AdminSessoes)
        $mes = filter_input(INPUT_GET, 'mes', FILTER_VALIDATE_INT) ?? (int)date('m');
        $ano = filter_input(INPUT_GET, 'ano', FILTER_VALIDATE_INT) ?? (int)date('Y');
    
        // 2. TRADUÇÃO DO MÊS PARA O TÍTULO
        $mesesNomes = [
            1 => 'Janeiro', 2 => 'Fevereiro', 3 => 'Março', 4 => 'Abril',
            5 => 'Maio', 6 => 'Junho', 7 => 'Julho', 8 => 'Agosto',
            9 => 'Setembro', 10 => 'Outubro', 11 => 'Novembro', 12 => 'Dezembro'
        ];
        $nomeMesAtual = $mesesNomes[$mes];
    
        // 3. DEFINIÇÃO DO PERÍODO TÁTICO
        $dataInicio = "{$ano}-" . str_pad($mes, 2, '0', STR_PAD_LEFT) . "-01";
        $dataFim = date("Y-m-t", strtotime($dataInicio));
    
        // 4. TERMO DE BUSCA E CÁLCULO DE TOTAIS (Balanço do Mês)
        $termoBusca = "f.data_vencimento BETWEEN '{$dataInicio}' AND '{$dataFim}'";
        
        // Buscamos a base completa do mês para o cálculo (sem limite de paginação)
        $todosRegistros = $financeiroModelo->buscarComRelacionamentos($termoBusca)->resultado(true);
        
        $totalReceitas = 0;
        $totalDespesas = 0;
    
        if ($todosRegistros) {
            foreach ($todosRegistros as $registro) {
                if ($registro->tipo == 'receita') {
                    $totalReceitas += $registro->valor;
                } else {
                    $totalDespesas += $registro->valor;
                }
            }
        }
        $saldoGeral = $totalReceitas - $totalDespesas;
    
        // 5. CONTAGEM E PAGINAÇÃO
        $totalRegistros = $financeiroModelo->buscarComRelacionamentos($termoBusca)->total();
        $linkBase = \sistema\Nucleo\Helpers::url('admin/financeiro/listar');
        $paginacao = new \sistema\Nucleo\Paginacao($linkBase, $totalRegistros, 20);
    
        // 6. NAVEGAÇÃO MENSAL (Cálculo do Foco)
        $dataFoco = new \DateTime("{$ano}-{$mes}-01");
        $ant = (clone $dataFoco)->modify('-1 month');
        $prox = (clone $dataFoco)->modify('+1 month');
    
        // 7. BUSCA DOS LANÇAMENTOS PAGINADOS
        $lancamentos = $financeiroModelo->buscarComRelacionamentos($termoBusca)
                                        ->ordem('f.data_vencimento ASC')
                                        ->limite($paginacao->getLimite())
                                        ->offset($paginacao->getOffset())
                                        ->resultado(true);
    
        // 8. ENVIO PARA O COMANDO CENTRAL (VIEW)
        echo $this->template->renderizar('financeiro/listar.html', [
            'titulo'      => $nomeMesAtual . ' / ' . $ano,
            'lancamentos' => $lancamentos,
            'paginacao'   => $paginacao->getLinks(),
            'total'       => $totalRegistros,
            'resumo'      => [
                'receitas' => $totalReceitas,
                'despesas' => $totalDespesas,
                'saldo'    => $saldoGeral
            ],
            'nav'         => [
                'ant_mes'  => $ant->format('n'),
                'ant_ano'  => $ant->format('Y'),
                'prox_mes' => $prox->format('n'),
                'prox_ano' => $prox->format('Y')
            ]
        ]);
    }
    // Cadastrar() v5
    public function cadastrar(): void
    {
        $dados = filter_input_array(INPUT_POST, FILTER_DEFAULT);
    
        if (isset($dados)) {
            $this->verificarPermissaoEscrita();
            
            $financeiro = new \sistema\Modelo\FinanceiroModelo();
            
            // 🛰️ CALIBRAGEM DE DADOS (Padrão de Vitória)
            // Tratamos o valor para o formato do banco (ponto em vez de vírgula)
            $valorFormatado = str_replace(',', '.', $dados['valor']);
            
            // Se não houver paciente (ex: despesas gerais), enviamos NULL para evitar erro de integridade
            $pacienteId = !empty($dados['paciente_id']) ? (int)$dados['paciente_id'] : null;
            
            $financeiro->paciente_id     = $pacienteId;
            $financeiro->descricao       = $dados['descricao'];
            $financeiro->valor           = $valorFormatado;
            
            // 🔥 LIBERAÇÃO DE FLANCO: Aceita 'receita' ou 'despesa' dinamicamente do formulário
            $financeiro->tipo            = $dados['tipo'] ?? 'receita'; 
            
            $financeiro->status          = $dados['status'] ?? 'pendente';
            $financeiro->data_vencimento = $dados['data_vencimento'];
            $financeiro->classe          = $dados['classe']; 
    
            if ($financeiro->salvar()) {
                
                $classeNormalizada = mb_strtolower(trim($financeiro->classe));
                
                // 🛰️ GATILHO DE PROJEÇÃO: Só dispara para mensalidades do tipo receita
                if ($classeNormalizada === 'mensalidade' && $financeiro->tipo === 'receita') {
                    
                    $db = \sistema\Nucleo\Conexao::getInstancia();
                    
                    // 🔍 BUSCA PELO HORIZONTE DE REGRAS
                    $sqlRegra = "SELECT MAX(data_fim) as data_tardia 
                                 FROM agendamentos_regras 
                                 WHERE paciente_id = :paciente_id";
                    
                    $stmtRegra = $db->prepare($sqlRegra);
                    $stmtRegra->execute([':paciente_id' => $pacienteId]);
                    $regra = $stmtRegra->fetch();
    
                    if ($regra && !empty($regra->data_tardia)) {
                        // Executa a estratégia v4 de limpeza e projeção que o Senhor validou
                        $this->gerarMensalidades((object)[
                            'paciente_id' => $pacienteId,
                            'descricao'   => $financeiro->descricao,
                            'valor'       => $financeiro->valor,
                            'data_inicio' => $financeiro->data_vencimento,
                            'data_fim'    => $regra->data_tardia 
                        ]);
                        
                        $this->mensagem->sucesso("✅ Lançamento e mensalidades projetadas com sucesso!")->flash();
                    } else {
                        $this->mensagem->alerta("⚠️ Lançamento salvo, mas nenhuma regra de agendamento encontrada para projetar o futuro.")->flash();
                    }
                } else {
                    $this->mensagem->sucesso("✅ Lançamento cadastrado com sucesso!")->flash();
                }
    
                \sistema\Nucleo\Helpers::redirecionar('admin/financeiro/listar');
                return;
            }
        }
    
        echo $this->template->renderizar('financeiro/formulario.html', [
            'titulo'    => 'Novo Lançamento',
            'pacientes' => (new \sistema\Modelo\PacienteModelo())->busca()->resultado(true),
            'hoje'      => date('Y-m-d')
        ]);
    }
    // Método editar() v5
    public function editar(int $id): void
    {
        $db = \sistema\Nucleo\Conexao::getInstancia();
        $financeiro = (new FinanceiroModelo())->buscaPorId($id);
    
        if (!$financeiro) {
            $this->mensagem->alerta('Alvo não localizado no radar.')->flash();
            \sistema\Nucleo\Helpers::redirecionar('admin/financeiro/listar');
            return;
        }
    
        $dados = filter_input_array(INPUT_POST, FILTER_DEFAULT);
        if (isset($dados)) {
            $this->verificarPermissaoEscrita();
            
            $pacienteId = (int)$dados['paciente_id'];
            $valor = str_replace(',', '.', $dados['valor']);
    
            // 🔥 GOLPE DE MISERICÓRDIA: Mata o registo antigo pelo ID IMEDIATAMENTE.
            //$db->prepare("DELETE FROM financeiro WHERE id = :id")->execute([':id' => $id]);
    
            // 🔥 INSERÇÃO DO NOVO: Criamos o novo registo (ex: de R$ 475)
            $sqlInsert = "INSERT INTO financeiro (paciente_id, classe, descricao, valor, tipo, status, data_vencimento) 
                          VALUES (:id, :classe, :desc, :valor, :tipo, :status, :venc)";
            
            $stmtInsert = $db->prepare($sqlInsert);
            $sucesso = $stmtInsert->execute([
                ':id'      => $pacienteId,
                ':classe'  => $dados['classe'],
                ':desc'    => $dados['descricao'],
                ':valor'   => $valor,
                ':tipo'    => $dados['tipo'],
                ':status'  => $dados['status'],
                ':venc'    => $dados['data_vencimento']
            ]);
    
            if ($sucesso) {
                if (mb_strtolower(trim($dados['classe'])) === 'mensalidade') {
                    $sqlRegra = "SELECT MAX(data_fim) as data_tardia FROM agendamentos_regras WHERE paciente_id = :pac_id";
                    $stmtRegra = $db->prepare($sqlRegra);
                    $stmtRegra->execute([':pac_id' => $pacienteId]);
                    $regra = $stmtRegra->fetch();
    
                    if ($regra && !empty($regra->data_tardia)) {
                        // Dispara a limpeza do futuro e a nova projeção
                        $this->gerarMensalidades((object)[
                            'paciente_id' => $pacienteId,
                            'descricao'   => $dados['descricao'],
                            'valor'       => $valor,
                            'data_inicio' => $dados['data_vencimento'],
                            'data_fim'    => $regra->data_tardia 
                        ]);
                    }
                }
                $this->mensagem->sucesso('Sincronização completa: O passado foi removido e o futuro reprojetado.')->flash();
                \sistema\Nucleo\Helpers::redirecionar('admin/financeiro/listar');
                return;
            }
            
        }
        echo $this->template->renderizar('financeiro/formulario.html', [
            'pacientes' => (new \sistema\Modelo\PacienteModelo())->busca()->resultado(true),
            'financeiro' => $financeiro
        ]);
    }
    // Método deletar v2
    public function deletar(int $id): void
    {
        if (is_int($id)) {
            $this->verificarPermissaoEscrita();
            $lancamento = (new FinanceiroModelo())->buscaPorId($id);
            
            if (!$lancamento) {
                $this->mensagem->alerta('O registro financeiro não existe')->flash();
            } else {
                $pacienteId = $lancamento->paciente_id;
                $dataDelecao = $lancamento->data_vencimento;
                $classe = $lancamento->classe;
    
                if ($lancamento->deletar()) {
                    // 🛰️ OPERAÇÃO TERRA ARRASADA: Limpa mensalidades futuras pendentes
                    if (mb_strtolower(trim($classe)) === 'mensalidade') {
                        $db = Conexao::getInstancia();
                        $sqlLimpeza = "DELETE FROM financeiro 
                                       WHERE paciente_id = :id 
                                       AND data_vencimento > :data 
                                       AND status = 'pendente' 
                                       AND classe = 'mensalidade'";
                        
                        $stmt = $db->prepare($sqlLimpeza);
                        $stmt->execute([':id' => $pacienteId, ':data' => $dataDelecao]);
                        
                        $this->mensagem->sucesso('Registro e mensalidades futuras pendentes removidas.')->flash();
                    } else {
                        $this->mensagem->sucesso('Registro deletado com sucesso')->flash();
                    }
                } else {
                    $this->mensagem->erro($lancamento->erro())->flash();
                }
            }
            Helpers::redirecionar('admin/financeiro/listar');
        }
    }
    // gerarMensalidades() v4
    private function gerarMensalidades(object $dados): void
    {
        try {
            $db = \sistema\Nucleo\Conexao::getInstancia();
    
            // 🛡️ VARREDURA DE SEGURANÇA
            // Limpamos todas as projeções futuras PENDENTES antes de gerar as novas.
            // O uso de LOWER(classe) garante que 'Mensalidade' e 'mensalidade' sejam eliminados.
            $sqlLimpeza = "DELETE FROM financeiro 
                           WHERE paciente_id = :pac_id 
                           AND data_vencimento >= :data_ref 
                           AND status = 'pendente' 
                           AND LOWER(classe) = 'mensalidade'";
            
            $db->prepare($sqlLimpeza)->execute([
                ':pac_id'   => $dados->paciente_id,
                ':data_ref' => $dados->data_inicio // Data do mês que acabamos de salvar/editar
            ]);
    
            // 🚀 PROJEÇÃO:
            $dataAtual = new \DateTime($dados->data_inicio);
            $dataLimite = new \DateTime($dados->data_fim);
            
            // Voltamos para o mês atual (Mês -1)
            $dataAtual->modify('-1 month');
            
            if ($dataAtual > $dataLimite) {
                return;
            }
    
            $sqlInsert = "INSERT INTO financeiro (paciente_id, classe, descricao, valor, tipo, status, data_vencimento) 
                          VALUES (:id, :classe, :desc, :valor, :tipo, :status, :venc)";
            
            // Saltamos para o mês seguinte (Mês +1)
            $dataAtual->modify('+1 month');
    
            if ($dataAtual > $dataLimite) {
                return;
            }
    
            $sqlInsert = "INSERT INTO financeiro (paciente_id, classe, descricao, valor, tipo, status, data_vencimento) 
                          VALUES (:id, :classe, :desc, :valor, :tipo, :status, :venc)";
            
            $stmt = $db->prepare($sqlInsert);
    
            $seguranca = 0;
            while ($dataAtual <= $dataLimite && $seguranca < 48) {
                $stmt->execute([
                    ':id'      => (int)$dados->paciente_id,
                    ':classe'  => 'mensalidade',
                    ':desc'    => $dados->descricao, 
                    ':valor'   => $dados->valor,
                    ':tipo'    => 'receita',
                    ':status'  => 'pendente',
                    ':venc'    => $dataAtual->format('Y-m-d')
                ]);
    
                $dataAtual->modify('+1 month');
                $seguranca++;
            }
    
        } catch (\Exception $ex) {
            error_log("FALHA CRÍTICA NO FINANCEIRO: " . $ex->getMessage());
        }
    }
    //Métofo fluxoAnual() v1
    public function fluxoAnual(int $ano = null): void
    {
        $ano = $ano ?? (int)date('Y');
        $db = \sistema\Nucleo\Conexao::getInstancia();
    
        // 1. Coleta de Dados
        $sql = "SELECT MONTH(data_vencimento) as mes, tipo, SUM(valor) as total 
                FROM financeiro 
                WHERE YEAR(data_vencimento) = :ano 
                GROUP BY MONTH(data_vencimento), tipo";
        
        $stmt = $db->prepare($sql);
        $stmt->execute([':ano' => $ano]);
        $resultados = $stmt->fetchAll(\PDO::FETCH_OBJ);
    
        $receitas = array_fill(1, 12, 0);
        $despesas = array_fill(1, 12, 0);
    
        foreach ($resultados as $res) {
            $mes = (int)$res->mes;
            if ($res->tipo === 'receita') $receitas[$mes] = (float)$res->total;
            else $despesas[$mes] = (float)$res->total;
        }
    
        $dadosGrafico = [
            'receitas' => array_values($receitas),
            'despesas' => array_values($despesas)
        ];
    
        // 🎯 INTERCEPTAÇÃO: Se houver ?json=1 na URL, entrega apenas os dados
        if (isset($_GET['json'])) {
            header('Content-Type: application/json');
            echo json_encode($dadosGrafico);
            exit;
        }
    
        // 2. Renderização do Painel (Fluxo Normal)
        echo $this->template->renderizar('financeiro/fluxo_anual.html', [
            'ano_atual' => $ano,
            'totais_anual' => [
                'receitas' => array_sum($receitas),
                'despesas' => array_sum($despesas),
                'saldo'    => array_sum($receitas) - array_sum($despesas)
            ],
            'dados_grafico' => $dadosGrafico
        ]);
    }
}