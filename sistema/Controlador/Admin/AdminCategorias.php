<?php

namespace sistema\Controlador\Admin;

use sistema\Modelo\CategoriaModelo;

use sistema\Nucleo\Helpers;

/** 
 * Classe AdminCategorias
 * 
 * @autor Gregorio
 * 
*/
class AdminCategorias extends AdminControlador
{
    public function listar():void
    {
        $categoria = new CategoriaModelo();
        /*
        echo $this->template->renderizar("categorias/listar.html",[
            'categorias' => (new CategoriaModelo())->busca(),
        ]);
        */
        echo $this->template->renderizar("categorias/listar.html",[
            'categorias' => $categoria->busca()->ordem('status ASC, id DESC')->resultado(true),
            'total' => [
                'categorias' => $categoria->total(),
                'postsAtivo' => $categoria->total('status = 1'),
                'postInativo' => $categoria->total('status = 0')
            ]
        ]);


    }
    
    public function cadastrar():void
    {

        $dados = filter_input_array(INPUT_POST,FILTER_DEFAULT);
        if(isset($dados)){
            $this->verificarPermissaoEscrita();
            //ação para armazenar na tabela Categoria do Banco

            $categoria = new CategoriaModelo();

            $categoria->titulo = $dados['titulo'];
            $categoria->texto = $dados['texto'];
            $categoria->status = $dados['status'];

            if($categoria->salvar()){
            $this->mensagem->sucesso('Categoria cadastrada com sucesso')->flash();
            Helpers::redirecionar('admin/categorias/listar');
            }
        };
        echo $this->template->renderizar('categorias/formulario.html',[]);

    }

    public function editar(int $id):void
    {
        $categoria = (new CategoriaModelo())->buscaPorId($id);

        $dados = filter_input_array(INPUT_POST,FILTER_DEFAULT);
        if(isset($dados)){
            $this->verificarPermissaoEscrita();
            //ação para atualizar na tabela Categoria do Banco
            $categoria = (new CategoriaModelo())->buscaPorId($id);
            
            $categoria->titulo = $dados['titulo'];
            //$post->categoria_id = $dados['categoria_id'];
            $categoria->texto = $dados['texto'];
            $categoria->status = $dados['status'];

            if($categoria->salvar()){
                $this->mensagem->sucesso('Categoria atualizada com sucesso')->flash();
                Helpers::redirecionar('admin/categorias/listar');
            }

            /*
            (new CategoriaModelo())->atualizar($dados, $id);
            $this->mensagem->sucesso('Categoria editada com sucesso')->flash();
            Helpers::redirecionar('admin/categorias/listar');
            */
        }
        echo $this->template->renderizar('categorias/formulario.html',[
            "categoria" => $categoria
        ]);
        /*
        echo $this->template->renderizar('categorias/formulario.html',[]);
        */
    }
    public function deletar(int $id):void
    {
        //ação para delatar na tabela Categoria do Banco
        /*
        (new CategoriaModelo())->deletar($id);
        $this->mensagem->sucesso('Categoria deletada com sucesso')->flash();
        Helpers::redirecionar('admin/categorias/listar');
        */
        if(is_int($id)){
            $categoria = (new CategoriaModelo())->buscaPorId($id);
            if(!$categoria){
            $this->verificarPermissaoEscrita();
            $this->mensagem->alerta('A Categoria que está tentando deletar não existe')->flash();
            Helpers::redirecionar('admin/categorias/listar');
            }else{
            //ação para delatar na tabela Posts do Banco
                if($categoria->apagar("id = {$id}")){
                    $this->mensagem->sucesso('Categoria deletada com sucesso')->flash();
                    Helpers::redirecionar('admin/categorias/listar');
                }else{
                    $this->mensagem->erro($categoria->erro())->flash();
                    Helpers::redirecionar('admin/categorias/listar');
                }
            }  
        }
    }
}
?>