<?php

namespace sistema\Controlador\Usuario;

use sistema\Nucleo\Controlador;
use sistema\Nucleo\Helpers;
use sistema\Nucleo\Conexao;
use sistema\Nucleo\Sessao;
use sistema\Modelo\UsuarioModelo;

class RodadaVidaControlador extends Controlador
{
    private $usuario;

    public function __construct()
    {
        // Define o caminho dos templates da área do usuário
        parent::__construct("templates/usuarios/views");
        
        $sessao = new Sessao();
        if (!$sessao->checar('usuarioId')) {
            Helpers::redirecionar('admin/login');
            exit;
        }
        $this->usuario = (new UsuarioModelo())->buscaPorId($sessao->usuarioId);
    }

    /**
     * Exibe o formulário para o paciente responder as 92 perguntas
     */
    public function questionario(): void
    {
        echo $this->template->renderizar('roda_da_vida.html', [
            'usuario' => $this->usuario
        ]);
    }

    /**
     * Processa e salva as 92 respostas no banco de dados
     */
    public function salvar(): void
    {
        // Filtra o POST para evitar injeções maliciosas
        $post = filter_input_array(INPUT_POST, FILTER_DEFAULT);

        if ($post) {
            $db = Conexao::getInstancia();
            
            // 1. Busca o ID do paciente vinculado a este usuário logado
            $stmtP = $db->prepare("SELECT id FROM pacientes WHERE usuario_id = :uid");
            $stmtP->execute(['uid' => $this->usuario->id]);
            $paciente = $stmtP->fetch(\PDO::FETCH_ASSOC);

            if ($paciente) {
                // 2. Preparação Dinâmica de Colunas (p1 até p92)
                // Removemos o paciente_id do array original caso ele venha no POST para não duplicar
                unset($post['paciente_id']); 

                $colunas = array_keys($post);
                $campos = implode(", ", $colunas);
                $valores = ":" . implode(", :", $colunas);
                
                // Monta o SQL de inserção
                $sql = "INSERT INTO rodadavida_respostas (paciente_id, {$campos}) 
                        VALUES (:paciente_id, {$valores})";
                
                $stmt = $db->prepare($sql);
                
                // Adicionamos o paciente_id no array de dados para o bind do PDO
                $post['paciente_id'] = $paciente['id'];
                
                if ($stmt->execute($post)) {
                    $this->mensagem->sucesso('✅ Sua Roda da Vida foi salva com sucesso!')->flash();
                    Helpers::redirecionar('usuarios/area_do_usuario');
                    return;
                } else {
                    $this->mensagem->erro('❌ Falha técnica ao salvar no banco.')->flash();
                }
            } else {
                $this->mensagem->erro('⚠️ Paciente não localizado no sistema.')->flash();
            }
        }
        
        $this->mensagem->erro('Erro ao processar salvamento.')->flash();
        Helpers::redirecionar('usuarios/roda-da-vida');
    }
}