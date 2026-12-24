<?php 

namespace sistema\Modelo;

use sistema\Nucleo\Conexao;
use sistema\Nucleo\Modelo;
use sistema\Nucleo\Sessao;

class UsuarioModelo extends Modelo
{
    public function __construct()
    {
        parent::__construct('usuarios');
    }
    public function buscaPorEmail(string $email): ? UsuarioModelo
    {
        $busca = $this->busca("email = :e","e={$email}");
        return $busca->resultado();
    }
    public function login(array $dados, int $level = 1)
    {
        $usuario = (new UsuarioModelo())->buscaPorEmail($dados['email']);
        //Checagem de E-mail
        if(!$usuario){
            $this->mensagem->alerta("Dados incorretos")->flash();

            return false;
        }
        /*
        //Checagem de Senha
        if($dados['senha'] != $usuario->senha){
            $this->mensagem->alerta("Dados incorretos")->flash();
            
            return false;
        }
        */
        //Novo métodod e checagem de Senha
        if (!password_verify($dados['senha'], $usuario->senha)) {
            // Fallback: Caso a senha no banco ainda seja texto puro (antiga)
            if ($dados['senha'] != $usuario->senha) {
                $this->mensagem->alerta("Dados incorretos")->flash();
                
                return false;
            }
        }
        //Checagem de Status de Usuário
        if($usuario->status !=1){
            $this->mensagem->alerta("Conta desativada")->flash();
            
            return false;
        }
        //Checagem de Level
        if($usuario->level < $level){
            $this->mensagem->alerta("Usuario sem permissão")->flash();
            
            return false;
        }
        $usuario->ultimo_login = date('Y-m-d H:i:s');
        $usuario->salvar();

        (new Sessao())->criar('usuarioId',$usuario->id);
        
        $this->mensagem->sucesso("{$usuario->nome}, seja bem vindo a área do usuario")->flash();
        return true;
    }
    public function salvar():bool
    {
    //CADASTRAR DADOS
    if(empty($this->id)){

        if($this->buscaPorEmail($this->email)){
            $this->mensagem->alerta("O e-mail ".$this->dados->email."já exitente");
            return false;
        }

        $id = $this->cadastrar($this->armazenar());
            if($this->erro){
            $this->mensagem->erro('Erro de sistema ao tentar cadastrar os dados');
            return false;
            }
    }
    //ATUALIZAR
    if(!empty($this->id)){
        $id = $this->id;
        
        if($this->busca("email = :e AND id != :id", "e={$this->email}&id={$this->id}")->resultado()){
            $this->mensagem->alerta("O e-mail ".$this->dados->email."já exitente");
            return false;
        }
        
        $this->atualizar($this->armazenar(), "id = {$id}");
        if($this->erro){
            $this->mensagem->erro('Erro de sistema ao tentar atualizar os dados');
            return false;
        }
    }
    $this->dados = $this->buscaPorId($id)->dados();
    return true;
    }
}

?>