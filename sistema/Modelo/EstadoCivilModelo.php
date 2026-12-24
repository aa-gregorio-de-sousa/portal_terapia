<?php 

namespace sistema\Modelo;

use sistema\Nucleo\Modelo;

/**
 * Classe EstadoCivilModelo
 * * Responsável por gerenciar os dados da tabela 'estados_civis'.
 * */
class EstadoCivilModelo extends Modelo
{
    public function __construct()
    {
        parent::__construct('estados_civis');
    }
}