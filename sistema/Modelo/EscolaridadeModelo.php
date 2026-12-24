<?php 

namespace sistema\Modelo;

use sistema\Nucleo\Modelo;

/**
 * Classe EscolaridadeModelo
 * * Responsável por gerenciar os dados da tabela 'escolaridades'.
 * */
class EscolaridadeModelo extends Modelo
{
    /**
     * Construtor da classe.
     * Define o nome da tabela 'escolaridades' para o Modelo.
     */
    public function __construct()
    {
        parent::__construct('escolaridades');
    }
}