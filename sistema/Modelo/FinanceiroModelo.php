<?php 

namespace sistema\Modelo;

use sistema\Nucleo\Modelo;

/**
 * Classe FinanceiroModelo
 * Responsável por gerenciar os dados da tabela 'financeiro'.
 */
class FinanceiroModelo extends Modelo
{
    public function __construct()
    {
        parent::__construct('financeiro');
    }

    /**
     * Busca lançamentos incluindo o nome do paciente relacionado.
     */
    public function buscarComRelacionamentos(?string $termos = null, ?string $parametros = null): self
    {
        $colunas = "
            f.*, 
            p.nome AS paciente_nome
        ";

        $join = "
            LEFT JOIN pacientes p ON f.paciente_id = p.id
        ";
        
        $this->query = "SELECT {$colunas} FROM {$this->tabela} f {$join}";
        
        if ($termos) {
            $this->query .= " WHERE {$termos}";
        }

        return $this;
    }
}