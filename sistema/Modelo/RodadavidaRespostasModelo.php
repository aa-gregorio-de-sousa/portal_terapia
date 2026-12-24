<?php

namespace sistema\Modelo;

use sistema\Nucleo\Modelo;

class RodadavidaRespostasModelo extends Modelo
{
    public function __construct()
    {
        // Conecta à tabela que recriamos com 92 colunas
        parent::__construct('rodadavida_respostas');
    }

    /**
     * Busca personalizada com JOIN para obter o nome do paciente
     * Mantemos este método para que a listagem no Admin continue funcionando.
     */
    public function buscarComPaciente(string $clausula = null, string $valores = null): array
    {
        $query = "SELECT r.*, p.nome AS paciente_nome 
                FROM rodadavida_respostas r
                JOIN pacientes p ON r.paciente_id = p.id";

        if ($clausula) {
            $query .= " WHERE {$clausula}";
        }

        $query .= " ORDER BY p.nome ASC";

        $stmt = \sistema\Nucleo\Conexao::getInstancia()->prepare($query);

        if ($valores) {
            parse_str($valores, $params);
            foreach ($params as $chave => $valor) {
                $stmt->bindValue(":{$chave}", $valor);
            }
        }

        $stmt->execute();
        return $stmt->fetchAll(\PDO::FETCH_OBJ);
    }
}