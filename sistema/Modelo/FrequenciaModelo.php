<?php 

namespace sistema\Modelo;

use sistema\Nucleo\Modelo;

/**
 * Classe FrequenciaModelo
 * * Responsável por gerenciar os dados da tabela 'frequencias'.
 * */
class FrequenciaModelo extends Modelo
{
    /**
     * Construtor da classe.
     * Define o nome da tabela 'frequencias' para o Modelo.
     */
    public function __construct()
    {
        parent::__construct('frequencias');
    }
}