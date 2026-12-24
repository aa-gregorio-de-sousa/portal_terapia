<?php

namespace sistema\Nucleo;

//Esta é a represetação de um objeto da vida real no código

class Mensagem
 
{
 //Este atributo por estar setados como Public pode ser alterado pelo código Index
    public $texto = "Mensagem de teste";
 //Este atributo por estem setados como Private não pode ser alterado pelo código Index  
    private $css;

   public function renderizar(): string
   {
      return "<div class='{$this->css}'>{$this->texto}</div>"; 
   }
//Somente dentro da classe podemos acessar Metodos Provados
   private function filtrar(string $mensagem):string 
   {
      return filter_var($mensagem, FILTER_DEFAULT);
   }
//Métodos utilizados para aplicar estilos:   
   //Método Sucesso. Dada uma variável $mensagem o método retorna uma mensagem de sucesso;
   public function sucesso(string $mensagem): Mensagem
   {
      $this->css = "alert alert-success";
      $this->texto = $this->filtrar($mensagem);
      return $this;
   }
   //Método Erro. Dada uma variável $mensagem o método retorna uma mensagem de erro;
   public function erro(string $mensagem): Mensagem
   {
   $this->css = "alert alert-danger";
   $this->texto = $this->filtrar($mensagem);
   return $this;
   }
   //Método Alerta. Dada uma variável $mensagem o método retorna uma mensagem de alerta;
   public function alerta(string $mensagem): Mensagem
   {
   $this->css = "alert alert-warming";
   $this->texto = $this->filtrar($mensagem);
   return $this;
   }
   //Método Informa. Dada uma variável $mensagem o método retorna uma mensagem de informação;
   public function informa(string $mensagem): Mensagem
   {
   $this->css = "alert alert-primary";
   $this->texto = $this->filtrar($mensagem);
   return $this;
   }
   //Método mágico 
   public function __toString()
   {
    return $this->renderizar();  
   }
   public function flash():void
   {
      (new Sessao())->criar('flash', $this);  
   }
}

