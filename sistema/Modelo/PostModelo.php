<?php 

namespace sistema\Modelo;

use sistema\Nucleo\Conexao;
use sistema\Nucleo\Modelo;

class PostModelo extends Modelo
{
    
    public function __construct()
    {
        parent::__construct('posts');
    }
    /**
    * Busca a categoria associada a este post
    * @return CategoriaModelo|null
    */
    public function categoria(): ?CategoriaModelo
    {
        if ($this->categoria_id) {
            return (new CategoriaModelo())->buscaPorId($this->categoria_id);
        }
        return null;
    }
    /*
    public function buscaPorId(int $id):bool|object
    {
        $query = "SELECT * FROM posts WHERE id = {$id}";

        $stmt = Conexao::getInstancia()->query($query);

        $resultado = $stmt->fetch();
        
        echo "<hr>";

        return $resultado;
    }
    public function pesquisa(string $busca):array
    {
        $query = "SELECT * FROM posts WHERE status = 1 AND titulo LIKE '%{$busca}%' ";

        $stmt = Conexao::getInstancia()->query($query);

        $resultado = $stmt->fetchAll();
        
        echo "<hr>";
        return $resultado;

    }
    
    public function armazenar(array $dados):void
    {
        $query = "INSERT INTO `posts` ( `categoria_id`, `titulo`, `texto`, `status`) VALUES (:categoria_id, :titulo, :texto, :status);";
        $stmt = Conexao::getInstancia()->prepare($query);
        $stmt->execute($dados);

    }
    public function atualizar(array $dados, int $id):void
    {
        $query = "UPDATE posts SET categoria_id = :categoria_id, titulo =:titulo, texto =:texto, status= :status WHERE id = {$id}";
        $stmt = Conexao::getInstancia()->prepare($query);
        $stmt->execute($dados);
    
    }
    
    public function deletar(int $id):void
    {
        $query = "DELETE FROM posts WHERE id = {$id}";
        $stmt = Conexao::getInstancia()->prepare($query);
        $stmt->execute();

    }
    
    public function total(?string $filtro = null): int
    {
    $sql = "SELECT COUNT(*) as total FROM posts";

    if (!empty($filtro)) {
        $sql .= " WHERE {$filtro}";
    }

    $stmt = Conexao::getInstancia()->query($sql);
    $resultado = $stmt->fetch(\PDO::FETCH_ASSOC);

    return (int) $resultado['total'];
    }
    */
    
}

?>