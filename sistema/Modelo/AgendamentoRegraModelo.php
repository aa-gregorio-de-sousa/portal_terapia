<?php

namespace sistema\Modelo;

use sistema\Nucleo\Modelo;
use sistema\Nucleo\Conexao; 
use PDOException; 

class AgendamentoRegraModelo extends Modelo
{
    protected string $tabela = 'agendamentos_regras'; 

    protected array $permitidos = [
        'paciente_id',
        'frequencia',
        'dia_da_semana',
        'dia_do_mes',
        'data_inicio',
        'horario_referencia',
        'data_fim',
        'titulo'
    ];

    // Colunas necessárias para a Regra Mestre
    public int $paciente_id;
    public string $frequencia; 
    public ?int $dia_da_semana; 
    public ?int $dia_do_mes; 
    public string $horario_referencia; 
    public string $data_inicio; 
    public ?string $data_fim; 
    public string $titulo;

    

    public function __construct()
    {
        parent::__construct('agendamentos_regras'); 
    }
    
    public function salvarRegra(): bool 
    {
        /**
         * 1. SINCRONIZAÇÃO TÁTICA
         * O Framework só salva o que está no array interno 'dados'.
         * Movemos as propriedades públicas para lá para que o salvar() as veja.
         */
        foreach ($this->permitidos as $chave) {
            if (isset($this->$chave)) {
                if (is_object($this->dados)) {
                    $this->dados->$chave = $this->$chave;
                } else {
                    $this->dados[$chave] = $this->$chave;
                }
            }
        }

        /**
         * 2. PERSISTÊNCIA PELO NÚCLEO (VIA OFICIAL)
         * Chamamos o salvar() do pai. 
         * - Se tem ID interno (Editar), ele faz UPDATE.
         * - Se não tem ID interno (Cadastrar), ele faz INSERT.
         * Isso evita tocar na linha 62 do Modelo.php.
         */
        try {
            if ($this->salvar()) {
                // Sincroniza o ID para que o controlador possa gerar as sessões após o cadastro
                $novoId = is_object($this->dados) ? ($this->dados->id ?? null) : ($this->dados['id'] ?? null);
                
                if (!$novoId) {
                    $novoId = (int)Conexao::getInstancia()->lastInsertId();
                }

                // Usamos a atribuição direta para a propriedade do objeto
                $this->id = $novoId;
                
                return true;
            }
            return false;
        } catch (\Exception $ex) {
            $this->erro = $ex;
            return false;
        }
    }
    
}