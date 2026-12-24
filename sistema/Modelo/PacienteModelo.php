<?php 

namespace sistema\Modelo;

use sistema\Nucleo\Modelo;
use sistema\Nucleo\Modelo\UsuarioModelo;

/**
 * Classe PacienteModelo
 * * Responsável por gerenciar os dados da tabela 'pacientes'.
 * * @autor Gregorio
 * */
class PacienteModelo extends Modelo
{
    /**
     * Construtor da classe PacienteModelo.
     * Define o nome da tabela 'pacientes' para o Modelo.
     */
    public function __construct()
    {
        parent::__construct('pacientes');
    }

    /**
     * Busca pacientes incluindo nomes relacionados de tabelas auxiliares (JOINs).
     * @param string $termos Termos de busca.
     * @param string $parametros Parâmetros para a busca.
     * @return PacienteModelo
     */
    public function buscarComRelacionamentos(?string $termos = null, ?string $parametros = null): self
    {
        $colunas = "
            p.*, 
            u.nome AS usuario,
            ec.nome AS estado_civil_nome,
            os.nome AS orientacao_sexual_nome,
            esc.nome AS escolaridade_nome,
            ba.nome AS bebida_alcoolica_nome,
            c.nome AS cigarro_nome,
            di.nome AS droga_ilicita_nome
        ";

        $join = "
            LEFT JOIN usuarios u ON p.usuario_id = u.id
            LEFT JOIN estados_civis ec ON p.estado_civil_id = ec.id
            LEFT JOIN orientacoes_sexuais os ON p.orientacao_sexual_id = os.id
            LEFT JOIN escolaridades esc ON p.escolaridade_id = esc.id
            LEFT JOIN frequencias ba ON p.bebida_alcoolica_freq_id = ba.id
            LEFT JOIN frequencias c ON p.cigarro_freq_id = c.id
            LEFT JOIN frequencias di ON p.droga_ilicita_freq_id = di.id
        ";
        
        $this->query = "SELECT {$colunas} FROM {$this->tabela} p {$join}";
        
        if ($termos) {
            $this->query .= " WHERE {$termos}";
            parse_str($parametros, $this->parametros);
        }

        return $this;
    }
}