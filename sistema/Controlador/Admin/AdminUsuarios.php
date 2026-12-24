<?php

namespace sistema\Controlador\Admin;

use sistema\Modelo\UsuarioModelo;
use sistema\Nucleo\Helpers;
use sistema\Nucleo\Sessao;

class AdminUsuarios extends AdminControlador
{
    public function listar(): void
    {
        $usuario = new UsuarioModelo();

        echo $this->template->renderizar("usuarios/listar.html", [
            'usuarios' => $usuario->busca()->ordem('status DESC, status ASC')->resultado(true),
            'total' => [
                'usuarios' => $usuario->busca('level != 3')->total(),
                'usuariosAtivo' => $usuario->busca('status = 1 AND level != 3')->total(),
                'usuariosInativo' => $usuario->busca('status = 0 AND level != 3')->total(),
                'admin' => $usuario->busca('level = 3')->total(),
                'adminAtivo' => $usuario->busca('status = 1 AND level = 3')->total(),
                'adiminInativo' => $usuario->busca('status = 0 AND level = 3')->total()
            ]
        ]);
    }
    /*
    //Método que aceita senha fraca.
    public function cadastrar(): void
    {
        $dados = filter_input_array(INPUT_POST, FILTER_DEFAULT);

        if ($dados) {

            $usuario = new UsuarioModelo();

            // ⚠️ Verifica se o e-mail já existe
            $emailExiste = $usuario->busca("email = :email", "email={$dados['email']}")->resultado();

            if ($emailExiste) {
                // 💬 Mensagem Flash
                $this->mensagem->erro('⚠️ O e-mail informado já está cadastrado no sistema.')->flash();
                Helpers::redirecionar('admin/usuarios/cadastrar');
                return;
            }

            // 🧾 Preenche os dados do novo usuário
            $usuario->level  = $dados['level'] ?? 1;
            $usuario->nome   = $dados['nome'] ?? '';
            $usuario->email  = $dados['email'] ?? '';
            $usuario->senha  = !empty($dados['senha']) ? password_hash($dados['senha'], PASSWORD_DEFAULT) : '';
            $usuario->status = $dados['status'] ?? 0;

            // 💾 Tenta salvar
            if ($usuario->salvar()) {
                $this->mensagem->sucesso('✅ Usuário cadastrado com sucesso.')->flash();
                Helpers::redirecionar('admin/usuarios/listar');
            } else {
                
                //$this->mensagem->erro
                
                $this->mensagem->erro($usuario->erro() ?? '❌ Não foi possível salvar o usuário.')->flash();

                
                //$usuario->mensagem()->flash();
            }
        }

        echo $this->template->renderizar('usuarios/formulario.html', []);
    }
    */
    //Só aceita senha Forte.
    //Comprimento: Possui mais de 8 caracteres (tem 13).
    //Letras Maiúsculas: Contém o "B".
    //Letras Minúsculas: Contém "abasaw".
    //Números: Contém "2025".
    //Símbolos: Contém "@".
    public function cadastrar(): void
    {
        $dados = filter_input_array(INPUT_POST, FILTER_DEFAULT);

        if ($dados) {
        $this->verificarPermissaoEscrita();
            $usuario = new UsuarioModelo();

            /* --- CÓDIGO ANTIGO ---
            $usuario->senha  = !empty($dados['senha']) ? password_hash($dados['senha'], PASSWORD_DEFAULT) : '';
            ----------------------- */

            // 🛡️ NOVA LÓGICA: Validação de Senha Forte
            $senha = $dados['senha'] ?? '';
            
            // Critérios: Mínimo 8 caracteres, 1 Maiúscula, 1 Número e 1 Caractere Especial
            if (strlen($senha) < 8 || 
                !preg_match('/[A-Z]/', $senha) || 
                !preg_match('/[0-9]/', $senha) || 
                !preg_match('/[\W]/', $senha)) {
                
                $this->mensagem->erro('⚠️ SENHA FRACA: A senha deve ter no mínimo 8 caracteres, incluindo letra maiúscula, número e símbolo (ex: @, #, $).')->flash();
                Helpers::redirecionar('admin/usuarios/cadastrar');
                return;
            }

            // Verifica se o e-mail já existe
            $emailExiste = $usuario->busca("email = :email", "email={$dados['email']}")->resultado();

            if ($emailExiste) {
                $this->mensagem->erro('⚠️ O e-mail informado já está cadastrado no sistema.')->flash();
                Helpers::redirecionar('admin/usuarios/cadastrar');
                return;
            }

            $usuario->level  = $dados['level'] ?? 1;
            $usuario->nome   = $dados['nome'] ?? '';
            $usuario->email  = $dados['email'] ?? '';
            $usuario->senha  = password_hash($senha, PASSWORD_DEFAULT); // Criptografia segura
            $usuario->status = $dados['status'] ?? 0;

            if ($usuario->salvar()) {
            $this->verificarPermissaoEscrita();
                $this->mensagem->sucesso('✅ Usuário cadastrado com sucesso.')->flash();
                Helpers::redirecionar('admin/usuarios/listar');
            } else {
                $this->mensagem->erro($usuario->erro() ?? '❌ Não foi possível salvar o usuário.')->flash();
            }
        }

        echo $this->template->renderizar('usuarios/formulario.html', []);
    }
    //Senha fraca
    /*
    public function editar(int $id): void
    {
        $usuario = (new UsuarioModelo())->buscaPorId($id);

        if (!$usuario) {
            $this->mensagem->alerta('⚠️ Usuário não encontrado.')->flash();
            Helpers::redirecionar('admin/usuarios/listar');
            return;
        }

        $dados = filter_input_array(INPUT_POST, FILTER_DEFAULT);

        if ($dados) {
            // ⚠️ Verifica se o novo e-mail já pertence a outro usuário
            $usuarioExiste = (new UsuarioModelo())->busca(
                "email = :email AND id != :id",
                "email={$dados['email']}&id={$id}"
            )->resultado();

            if ($usuarioExiste) {
                $this->mensagem->erro('⚠️ Este e-mail já está sendo usado por outro usuário.')->flash();
                Helpers::redirecionar("admin/usuarios/editar/{$id}");
                return;
            }

            // Atualiza os dados
            $usuario->level = $dados['level'];
            $usuario->nome  = $dados['nome'];
            $usuario->email = $dados['email'];

            if (!empty($dados['senha'])) {
                $usuario->senha = password_hash($dados['senha'], PASSWORD_DEFAULT);
            }

            $usuario->status = $dados['status'];

            if ($usuario->salvar()) {
                $this->mensagem->sucesso('✅ Usuário atualizado com sucesso.')->flash();
                Helpers::redirecionar('admin/usuarios/listar');
            } else {
                $this->mensagem->erro($usuario->erro() ?? '❌ Não foi possível atualizar o usuário.')->flash();
            }
        }

        echo $this->template->renderizar('usuarios/formulario.html', [
            "usuario" => $usuario
        ]);
    }
    */
    public function editar(int $id): void
    {
        $usuario = (new UsuarioModelo())->buscaPorId($id);

        if (!$usuario) {
        $this->verificarPermissaoEscrita();
            $this->mensagem->alerta('⚠️ Usuário não encontrado.')->flash();
            Helpers::redirecionar('admin/usuarios/listar');
            return;
        }

        $dados = filter_input_array(INPUT_POST, FILTER_DEFAULT);

        if ($dados) {
            $usuarioExiste = (new UsuarioModelo())->busca(
                "email = :email AND id != :id",
                "email={$dados['email']}&id={$id}"
            )->resultado();

            if ($usuarioExiste) {
                $this->mensagem->erro('⚠️ Este e-mail já está sendo usado por outro usuário.')->flash();
                Helpers::redirecionar("admin/usuarios/editar/{$id}");
                return;
            }

            $usuario->level = $dados['level'];
            $usuario->nome  = $dados['nome'];
            $usuario->email = $dados['email'];

            /* --- CÓDIGO ANTIGO ---
            if (!empty($dados['senha'])) {
                $usuario->senha = password_hash($dados['senha'], PASSWORD_DEFAULT);
            }
            ----------------------- */

            // 🛡️ NOVA LÓGICA: Validação na troca de senha
            if (!empty($dados['senha'])) {
                $novaSenha = $dados['senha'];
                if (strlen($novaSenha) < 8 || !preg_match('/[A-Z]/', $novaSenha) || !preg_match('/[0-9]/', $novaSenha) || !preg_match('/[\W]/', $novaSenha)) {
                    $this->mensagem->erro('⚠️ A nova senha não cumpre os requisitos de segurança e não foi alterada.')->flash();
                    Helpers::redirecionar("admin/usuarios/editar/{$id}");
                    return;
                }
                $usuario->senha = password_hash($novaSenha, PASSWORD_DEFAULT);
            }

            $usuario->status = $dados['status'];

            if ($usuario->salvar()) {
            $this->verificarPermissaoEscrita();
                $this->mensagem->sucesso('✅ Usuário atualizado com sucesso.')->flash();
                Helpers::redirecionar('admin/usuarios/listar');
            } else {
                $this->mensagem->erro($usuario->erro() ?? '❌ Não foi possível atualizar o usuário.')->flash();
            }
        }

        echo $this->template->renderizar('usuarios/formulario.html', [
            "usuario" => $usuario
        ]);
    }
    public function deletar(int $id): void
    {
        if (is_int($id)) {
        $this->verificarPermissaoEscrita();
            $usuario = (new UsuarioModelo())->buscaPorId($id);

            if (!$usuario) {
                $this->mensagem->alerta('⚠️ O usuário que está tentando deletar não existe.')->flash();
                Helpers::redirecionar('admin/usuarios/listar');
                return;
            }

            if ($usuario->deletar()) {
            $this->verificarPermissaoEscrita();
                $this->mensagem->sucesso('✅ Usuário deletado com sucesso.')->flash();
            } else {
                $this->mensagem->erro($usuario->erro())->flash();
            }

            Helpers::redirecionar('admin/usuarios/listar');
        }
    }
    //Métodos importados de UsuarioControlador.php ((chamados em AdminLogin))
    public function __construct()
    {
        parent::__construct("templates/site/views");
    }
    public static function usuario(): ?UsuarioModelo
    {
        $sessao = new Sessao();
        if(!$sessao->checar('usuarioId')){
            return null;
        }
        return (new UsuarioModelo())->buscaPorId($sessao->usuarioId);

    }
}
