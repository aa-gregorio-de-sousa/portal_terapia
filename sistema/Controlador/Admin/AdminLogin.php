<?php

namespace sistema\Controlador\Admin;

use sistema\Nucleo\Controlador;
use sistema\Nucleo\Helpers;
use sistema\Modelo\UsuarioModelo;
use sistema\Controlador\UsuarioControlador;

/** 
 * Classe AdminLogin
 * 
 * @autor Gregorio
 * 
 */
class AdminLogin extends Controlador
{
  public function __construct()
  {
    parent::__construct("templates/admin/views");
  }
  /*Antiga função Login
  public function login(): void
  {
    $usuario = AdminUsuarios::usuario();
    if($usuario && $usuario->level ==3){
      Helpers::redirecionar('admin/dashboard');
      return;//Garante que pare aqui
    }
    $dados = filter_input_array(INPUT_POST, FILTER_DEFAULT);

    if(isset($dados)){
      if (empty($dados['email'])) {
        $this->mensagem->alerta("campo e-mail é obrigatório")->flash();
      }elseif (empty($dados['senha'])) {
        $this->mensagem->alerta("A senha é obrigatória")->flash();
      }else{
        $usuario = (new UsuarioModelo())->login($dados, 3);
          if($usuario){
            Helpers::redirecionar('admin/login');
          }

      }
    }

    echo $this->template->renderizar("login.html", []);
  }
  */
  //Novo método Login adimitindo o Level 1, 2 e 3
  public function login(): void
  {
      // Tenta obter o usuário logado via sessão
      $usuario = AdminUsuarios::usuario(); // Assumindo que esta função busca o usuário na sessão

      // 1. Lógica de Redirecionamento (Se já logado)
      if($usuario){
          // Admin / Terapeuta (Level 2 ou superior)
          if($usuario->level >= 2){
              Helpers::redirecionar('admin/dashboard');
              return; // Garante que a execução pare aqui
          }
          // Usuário / Paciente (Level 1)
          elseif ($usuario->level == 1) {
              // NOVO REDIRECIONAMENTO para a área do usuário
              Helpers::redirecionar('usuarios/area_do_usuario'); 
              return; // Garante que a execução pare aqui
          }
      }
      
      $dados = filter_input_array(INPUT_POST, FILTER_DEFAULT);

      if(isset($dados)){
        if (empty($dados['email'])) {
          $this->mensagem->alerta("Campo e-mail é obrigatório")->flash();
        }elseif (empty($dados['senha'])) {
          $this->mensagem->alerta("A senha é obrigatória")->flash();
        }else{
          // 2. Lógica de Login (Submissão do formulário)
          // MUDANÇA CRUCIAL: Altera o nível mínimo de 3 para 1.
          // Isso permite que usuários de Nível 1 ou superior passem a autenticação.
          $loginSucesso = (new UsuarioModelo())->login($dados, 1); 

          if($loginSucesso){
              // Se o login for bem-sucedido, redireciona para a própria página de login (GET)
              // para que a lógica de redirecionamento acima (Ponto 1) seja executada.
              Helpers::redirecionar('admin/login'); 
          }
          // Se o login falhar, a mensagem de erro já está em flash() e a página é renderizada novamente.
        }
      }

      echo $this->template->renderizar("login.html", []);
  }
}
