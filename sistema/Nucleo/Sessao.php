<?php 

namespace sistema\Nucleo;

class Sessao
{
    public function __construct()
    {
        if(!session_id()){
            session_start();
        }
    }
    //Criar a Sessão
    public function criar(string $chave, mixed $valor): Sessao
    {
        $_SESSION[$chave] = (is_array($valor) ? (object) $valor : $valor);

        return $this; 
    }
    //Carregar a Sessão
    public function carregar(): ?object
    {
        return (object) $_SESSION;
    }
    //Checar a Sessão
    public function checar(string $chave): bool
    {
        return isset($_SESSION[$chave]);
    }
    //Limpar a Sessão
    public function limpar(string $chave): Sessao
    {
      unset($_SESSION[$chave]);
      return $this;  
    }
    //Deletar a Sessão
    public function deletar(): Sessao
    {
        session_destroy();
        return $this;
    }
    //Método Get
    public function __get($atributo)
    {
        if(!empty($_SESSION[$atributo])){
            return $_SESSION[$atributo];
        }
    }
    //Flash
    public function flash(): ?Mensagem
    {
        if($this->checar('flash')){
            $flash = $this->flash;
            $this->limpar('flash');
            return $flash;
        }
        return null;
    }
}
?>
