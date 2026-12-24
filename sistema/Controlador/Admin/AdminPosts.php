<?php

namespace sistema\Controlador\Admin;

use sistema\Modelo\PostModelo;

use sistema\Modelo\CategoriaModelo;

use sistema\Nucleo\Helpers;
 

/** 
 * Classe AdminPosts
 * 
 * @autor Gregorio
 * 
*/
class AdminPosts extends AdminControlador
{
    /*
    //Antigo Listar()
    public function listar():void
    {
        $post = new PostModelo();

        echo $this->template->renderizar("posts/listar.html",[
            'posts' => $post->busca()->ordem('status ASC, id DESC')->resultado(true),
            'total' => [
                'posts' => $post->total(),
                'postsAtivo' => $post->busca('status = 1')->total(),
                'postInativo' => $post->busca('status = 0')->total()
            ]
        ]);
    }
    */
    //Novo Listar() para exibir as categorias associadas a cada post.
    public function listar(): void
    {
        $postModelo = new PostModelo();
        $posts = $postModelo->busca()->ordem('status ASC, id DESC')->resultado(true);

        if ($posts) {
            foreach ($posts as $key => $post) {
                // Transformamos o stdClass em um objeto PostModelo completo
                $postObjeto = $postModelo->buscaPorId($post->id);
                
                // Agora o método categoria() estará disponível
                $posts[$key]->categoria = $postObjeto->categoria();
            }
        }

        echo $this->template->renderizar("posts/listar.html", [
            'posts' => $posts,
            'total' => [
                'posts' => $postModelo->total(),
                'postsAtivo' => $postModelo->busca('status = 1')->total(),
                'postInativo' => $postModelo->busca('status = 0')->total()
            ]
        ]);
    }
    public function cadastrar():void
    {
        $dados = filter_input_array(INPUT_POST,FILTER_DEFAULT);
        
        if(isset($dados)){
        $this->verificarPermissaoEscrita();
         //ação para armazenar na tabela Posts do Banco

        $post = new PostModelo();

        $post->titulo = $dados['titulo'];
        $post->categoria_id = $dados['categoria_id'];
        $post->texto = $dados['texto'];
        $post->status = $dados['status'];

        if($post->salvar()){
            $this->mensagem->sucesso('Post cadastrado com sucesso')->flash();
            Helpers::redirecionar('admin/posts/listar');
        }
        };

        echo $this->template->renderizar('posts/formulario.html',[
            "categorias" => (new CategoriaModelo())->busca()->resultado(true)
        ]);
    }
    public function editar(int $id):void
    {
        $post = (new PostModelo())->buscaPorId($id);
        
        $dados = filter_input_array(INPUT_POST,FILTER_DEFAULT);
        if(isset($dados)){
        $this->verificarPermissaoEscrita();
            //ação para atualizar na tabela Posts do Banco
            $post = (new PostModelo())->buscaPorId($id);

            $post->titulo = $dados['titulo'];
            $post->categoria_id = $dados['categoria_id'];
            $post->texto = $dados['texto'];
            $post->status = $dados['status'];

            if($post->salvar()){
                $this->mensagem->sucesso('Post atualizado com sucesso')->flash();
                Helpers::redirecionar('admin/posts/listar');
            }
        }

        echo $this->template->renderizar('posts/formulario.html',[
            "post" => $post,
            "categorias" => (new CategoriaModelo())->busca()->resultado(true)
        ]);

    }
    public function deletar(int $id):void
    {
        //$id = filter_var($id, FILTER_VALIDATE_INT);
        if(is_int($id)){
        $this->verificarPermissaoEscrita();
            $post = (new PostModelo())->buscaPorId($id);
            
            if(!$post){
                $this->mensagem->alerta('O Post que está tentando deletar não existe')->flash();
                Helpers::redirecionar('admin/posts/listar');
                }else{
                //ação para delatar na tabela Posts do Banco
                if($post->deletar()){
                    $this->mensagem->sucesso('O Post deletado com sucesso')->flash();
                    Helpers::redirecionar('admin/posts/listar');
                }else{
                    $this->mensagem->erro($post->erro())->flash();
                    Helpers::redirecionar('admin/posts/listar');
                }
            }  
        }
    }
}
?>