<?php 

namespace sistema\Modelo;

use sistema\Nucleo\Conexao;
use sistema\Nucleo\Modelo;

class CategoriaModelo extends Modelo
{
    public function __construct()
    {
        parent::__construct('categoria');
    }
    /*
    public function busca():array
    {
        $query = "SELECT * FROM categoria WHERE status = 1 ORDER BY titulo ASC";

        $stmt = Conexao::getInstancia()->query($query);

        $resultado = $stmt->fetchAll();
        
        echo "<hr>";
        return $resultado;

    }
    
    public function buscaPorId(int $id):bool|object
    {
        $query = "SELECT * FROM categoria WHERE id = {$id}";

        $stmt = Conexao::getInstancia()->query($query);

        $resultado = $stmt->fetch();
        
        echo "<hr>";

        return $resultado;

    }
    public function posts(int $id):array
    {
        $query = "SELECT * FROM posts WHERE categoria_id = {$id} AND status = 1 ORDER BY id DESC";

        $stmt = Conexao::getInstancia()->query($query);

        $resultado = $stmt->fetchAll();
        
        echo "<hr>";
        return $resultado;

    }
    /*
    public function armazenar(array $dados):void
    {
     $query = "INSERT INTO `categoria` (`titulo`, `texto`, `status`) VALUES (?, ?, ?);";
     $stmt = Conexao::getInstancia()->prepare($query);
     $stmt->execute([$dados['titulo'],$dados['texto'],$dados['status']]);

    }
    
    public function atualizar(array $dados, int $id):void
    {
     $query = "UPDATE categoria SET titulo=?, texto=?, status=? WHERE id = {$id}";
     $stmt = Conexao::getInstancia()->prepare($query);
     $stmt->execute([$dados['titulo'],$dados['texto'],$dados['status']]);

    }
    public function deletar(int $id):void
    {
     $query = "DELETE FROM categoria WHERE id = {$id}";
     $stmt = Conexao::getInstancia()->prepare($query);
     $stmt->execute();

    }
    */

}

?>