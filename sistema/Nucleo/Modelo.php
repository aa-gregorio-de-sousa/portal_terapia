<?php

namespace sistema\Nucleo;

use Exception;
use PDOException;

use sistema\Nucleo\Conexao;
use sistema\Nucleo\Mensagem;

abstract class Modelo
{
 protected $dados;
 protected $query;
 protected $erro;
 protected $parametros;
 protected string $tabela;
 protected $ordem;
 protected $limite;
 protected $offset;
 protected $mensagem;

   public function __construct(string $tabela)
   {
      $this->tabela = $tabela;

      $this->mensagem = new Mensagem();
   }
   public function ordem(string $ordem)
   {
      $this->ordem = " ORDER BY {$ordem}";
      return $this;
   }
   public function limite(string $limite)
   {
      $this->limite = " LIMIT {$limite}";
      return $this;
   }
   public function offset(string $offset)
   {
      $this->offset = " OFFSET {$offset}";
      return $this;
   }
   public function erro()
   {
      return $this->erro;
   }
   public function mensagem()
   {
      return $this->mensagem;
   }
   public function dados()
   {
      return $this->dados;
   }
   public function __set($nome, $valor)
   {
      if(empty($this->dados)){
         $this->dados = new \stdClass();
      }

      $this->dados->$nome = $valor;
   }
   public function __isset($nome)
   {
      return isset($this->dados->$nome);
   }
   public function __get($nome)
   {
      return $this->dados->$nome ?? null;
   }
   //BUSCA
   public function busca(?string $termos = null, ?string $parametros = null, string $colunas = '*' )
   {
      if($termos){
         $this->query = "SELECT {$colunas} FROM ".$this->tabela." WHERE {$termos} ";
               parse_str($parametros, $this->parametros);
               return $this;
      }

      $this->query = "SELECT {$colunas} FROM ".$this->tabela;
      return $this;

   }
   //RESULTADO
   public function resultado(bool $todos = false)
   {
      try {
      $stmt  = Conexao::getInstancia()->prepare($this->query.$this->ordem.$this->limite.$this->offset);
      $stmt->execute($this->parametros);

      if(!$stmt->rowCount()){
         return null;
      }
      if($todos){
         return $stmt->fetchAll();
      }
         return $stmt->fetchObject(static::class);

      } catch (\PDOException $ex) {
         echo $this->erro = $ex;
         return null;
      }  
   }
   //CADASTRAR
   protected function cadastrar(array $dados){
      try {
         $colunas = implode(',',array_keys($dados));
         $valores = ':'.implode(',:', array_keys($dados));
         $query = "INSERT INTO ".$this->tabela." ({$colunas}) VALUES ({$valores})";
         $stmt = Conexao::getInstancia()->prepare($query);
         $stmt->execute($this->filtro($dados));

         return Conexao::getInstancia()->lastInsertId();
         
      } catch (\PDOException $ex) {
         $this->erro = $ex;
         return null;
      }
   }
   
   //APAGAR
   public function apagar(string $termos)
   {
      try {
         $query = "DELETE FROM ".$this->tabela." WHERE {$termos}";
         
         $stmt = Conexao::getInstancia()->prepare($query);
         $stmt->execute();

         return true;

      } catch (\PDOException $ex) {
      $this->erro = $ex;
      return null;
      }
   }
   //DELETAR
   public function deletar()
   {
         if(empty($this->id)){
            return false;    
         }
         $deletar = $this->apagar("id = ($this->id)");
         return $deletar;
   }

   //ARMAZENAR
   protected function armazenar()
   {
      $dados = (array)$this->dados;

      return $dados;
   }
   
   //BUSCA POR ID
   public function buscaPorId(int $id)
   {
      $busca = $this->busca("id = {$id}");
      return $busca->resultado();
   }
   //ATUALIZAR
   protected function atualizar(array $dados, string $termos)
   {
      try {
         $set = [];

         foreach ($dados as $chave => $valor){
               $set[] = "{$chave} = :{$chave} ";
         }
         $set = implode(', ', $set);
         
         $query = "UPDATE ".$this->tabela." SET {$set} WHERE {$termos}";
         
         $stmt = Conexao::getInstancia()->prepare($query);
         $stmt->execute($this->filtro($dados));

         return ($stmt->rowCount() ?? 1);

      } catch (\PDOException $ex) {
      $this->erro = $ex;
      return null;
      }
   }
   //FILTRO antigo
   protected function filtro(array $dados)
   {
      $filtro = [];

      foreach($dados as $chave => $valor){
         $filtro[$chave] = (is_null($valor) ? null :filter_var($valor, FILTER_DEFAULT));
      }
      return $filtro;
   }
   
   /*
   private function filtro(array $dados)
   {
      $filtro = [];

      foreach($dados as $chave => $valor){
         // CORREÇÃO: Se o valor for NULL, mantenha NULL.
         // Caso contrário, apenas aplique o filtro se for uma string, ou mantenha o valor original.
         if (is_null($valor)) {
             $filtro[$chave] = null;
         } else {
             // Aplica a sanitização se for uma string, senão mantém o valor (como int/float)
             $filtro[$chave] = is_string($valor) ? filter_var($valor, FILTER_DEFAULT) : $valor;
         }
      }
      return $filtro;
   }
   */
   //TOTAL
   public function total():int
   {
      $stmt = Conexao::getInstancia()->prepare($this->query);
      $stmt->execute();

      return $stmt->rowCount();
   }
   public function salvar():bool
   {
      //CADASTRAR DADOS
      if(empty($this->id)){
         $id = $this->cadastrar($this->armazenar());
         if($this->erro){
            $this->mensagem->erro('Erro de sistema ao tentar cadastrar os dados');
            //$this->mensagem->erro('FALHA DE INTEGRIDADE: Erro do Banco: '.$this->erro->getMessage());
            return false;
         }
      }
      //ATUALIZAR
      if(!empty($this->id)){
         $id = $this->id;
         $this->atualizar($this->armazenar(), "id = {$id}");
         if($this->erro){
            $this->mensagem->erro('Erro de sistema ao tentar atualizar os dados');
            return false;
         }
      }
      $this->dados = $this->buscaPorId($id)->dados();
      return true;
   }
   
   public function posts(int $id):array
   {
      $query = "SELECT * FROM posts WHERE categoria_id = {$id} AND status = 1 ORDER BY id DESC";

      $stmt = Conexao::getInstancia()->query($query);

      $resultado = $stmt->fetchAll();
         
      echo "<hr>";
      return $resultado;
   }
}