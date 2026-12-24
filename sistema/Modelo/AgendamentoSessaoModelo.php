<?php

namespace sistema\Modelo;

use sistema\Nucleo\Modelo;
use sistema\Nucleo\Conexao;

class AgendamentoSessaoModelo extends Modelo {
    
    // Propriedades explícitas para evitar o erro de "assign property on null"
    public $regra_id;
    public $paciente_id;
    public $data_hora;
    public $status;
    //
    protected array $permitidos = ['paciente_id', 'data_hora', 'status', 'regra_id'];

    public function __construct() 
    {
        parent::__construct('agendamentos_sessoes');
    }
    //s
    public function salvar(): bool 
    {
        // SINCRONIZAÇÃO TÁTICA: Move as propriedades para o local que o Framework enxerga
        foreach ($this->permitidos as $chave) {
            if (isset($this->$chave)) {
                if (is_object($this->dados)) {
                    $this->dados->$chave = $this->$chave;
                } else {
                    $this->dados[$chave] = $this->$chave;
                }
            }
        }
        // Chama o salvar original do Modelo.php
        return parent::salvar();
    }
    public function salvarSessao(): bool 
    {
        try {
            $db = Conexao::getInstancia();
            
            // Query bruta e direta
            $sql = "INSERT INTO agendamentos_sessoes 
                    (regra_id, paciente_id, data_hora, status, criado_em, atualizado_em) 
                    VALUES 
                    (:regra_id, :paciente_id, :data_hora, :status, NOW(), NOW())";
            
            $stmt = $db->prepare($sql);

            // Forçamos a tipagem no Bind
            $stmt->bindValue(':regra_id', (int)$this->regra_id, \PDO::PARAM_INT);
            $stmt->bindValue(':paciente_id', (int)$this->paciente_id, \PDO::PARAM_INT);
            $stmt->bindValue(':data_hora', $this->data_hora, \PDO::PARAM_STR);
            $stmt->bindValue(':status', $this->status ?? 'agendada', \PDO::PARAM_STR);

            return $stmt->execute();
        } catch (\PDOException $ex) {
            // Se falhar aqui, o Plus vai nos mostrar o motivo real
            error_log("Erro ao salvar sessão: " . $ex->getMessage());
            return false;
        }
    }
    /**
    * Deleta todas as sessões vinculadas a uma regra específica.
    * Método estanque para garantir a limpeza total sem erros do Framework.
    */
    public function deletarPorRegraId(int $regraId): bool
    {
        try {
            $db = Conexao::getInstancia();
            
            // SQL Direto: Rapidez e precisão na exclusão
            $sql = "DELETE FROM agendamentos_sessoes WHERE regra_id = :regra_id";
            
            $stmt = $db->prepare($sql);
            $stmt->bindValue(':regra_id', $regraId, \PDO::PARAM_INT);
            
            return $stmt->execute();

        } catch (\PDOException $ex) {
            $this->erro = $ex->getMessage();
            error_log("Erro ao deletar sessões da regra {$regraId}: " . $ex->getMessage());
            return false;
        }
    }
    /*
    // buscarParaNotificar() v4
    public function buscarParaNotificar(int $horas): array 
    {
        // AQUI ESTAVA O ERRO: Não use 'new', use o método estático getInstancia()
        $db = \sistema\Nucleo\Conexao::getInstancia(); 
        
        $sql = "SELECT s.*, p.nome, p.telefone 
                FROM agendamentos_sessoes s
                INNER JOIN pacientes p ON p.id = s.paciente_id
                WHERE s.data_hora BETWEEN NOW() AND DATE_ADD(NOW(), INTERVAL :horas HOUR)
                AND s.status = 'agendada'";
                
        $stmt = $db->prepare($sql);
        $stmt->execute([':horas' => $horas]);
        
        return $stmt->fetchAll(\PDO::FETCH_OBJ);
    }
    */
    // buscarParaNotificar() v5
    public function buscarParaNotificar(int $janela): array 
    {
        $db = \sistema\Nucleo\Conexao::getInstancia();
        
        // Define qual coluna de controle checar baseada na janela (24h ou 2h)
        $colunaNotificacao = ($janela == 24) ? 's.notificado_24h' : 's.notificado_2h';
        
        // Filtro Temporal: 
        // Para 24h: Busca sessões entre 23h e 25h de antecedência
        // Para 2h: Busca sessões entre 1h e 3h de antecedência
        $margemInicio = $janela - 1;
        $margemFim = $janela + 1;
    
        $sql = "SELECT s.*, p.nome, p.telefone 
                FROM agendamentos_sessoes s
                INNER JOIN pacientes p ON p.id = s.paciente_id
                WHERE s.data_hora BETWEEN DATE_ADD(NOW(), INTERVAL :inicio HOUR) AND DATE_ADD(NOW(), INTERVAL :fim HOUR)
                AND (s.status = 'agendada' OR s.status = '' OR s.status IS NULL)
                AND {$colunaNotificacao} = 0"; // 🎯 SÓ PEGA QUEM NÃO FOI NOTIFICADO
                
        $stmt = $db->prepare($sql);
        $stmt->execute([
            ':inicio' => $margemInicio,
            ':fim'    => $margemFim
        ]);
        
        return $stmt->fetchAll(\PDO::FETCH_OBJ);
    }
    
    // Método buscarSessoesDoDia() v3
    public function buscarSessoesDoDia()
    {
        // Voltando ao modo automático: busca sessões de hoje que ainda não foram notificadas
        $hoje = date('Y-m-d');
    
        $sql = "SELECT a.*, p.nome, p.telefone 
                FROM agendamentos_sessoes a 
                JOIN pacientes p ON a.paciente_id = p.id 
                WHERE a.status = 'agendada' 
                AND a.notificado_24h = 0
                AND a.data_hora LIKE '{$hoje}%'";
    
        $db = \sistema\Nucleo\Conexao::getInstancia();
        $stmt = $db->prepare($sql);
        $stmt->execute();
    
        return $stmt->fetchAll(\PDO::FETCH_OBJ);
    }
}