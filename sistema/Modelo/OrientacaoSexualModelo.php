<?php 

namespace sistema\Modelo;

use sistema\Nucleo\Modelo;

/**
 * Classe OrientacaoSexualModelo
 * * Responsável por gerenciar os dados da tabela 'orientacoes_sexuais'.
 * */
class OrientacaoSexualModelo extends Modelo
{
    /**
     * Construtor da classe.
     * Define o nome da tabela 'orientacoes_sexuais' para o Modelo.
     */
    public function __construct()
    {
        parent::__construct('orientacoes_sexuais');
    }
}