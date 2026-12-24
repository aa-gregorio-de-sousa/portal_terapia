<?php
use Pecee\SimpleRouter\SimpleRouter;
use sistema\Nucleo\Helpers;

try {
    SimpleRouter::setDefaultNamespace("sistema\Controlador");

    // Rotas Públicas
    SimpleRouter::get("/", "SiteControlador@index");
    SimpleRouter::get("/sobre", "SiteControlador@sobre");
    SimpleRouter::get("/categoria/{id}", "SiteControlador@categoria");
    SimpleRouter::post("/buscar", "SiteControlador@buscar");
    SimpleRouter::get("/404", "SiteControlador@erro404");

    // Rotas de Contato e Ferramentas
    SimpleRouter::get("/roda-da-vida-aberta", 'SiteControlador@rodaDaVidaAberta');
    SimpleRouter::post('/contato/enviar', 'SiteControlador@enviarContato');
    SimpleRouter::post('/processar-roda-visitante', 'SiteControlador@processarRodaVisitante');

    // Grupo de Rotas para a Área do Usuário/Paciente
    SimpleRouter::group(['namespace' => 'Usuario', 'prefix' => 'usuarios'], function () {
        SimpleRouter::get("/area_do_usuario", 'UsuarioControlador@index'); 
        SimpleRouter::get("/minhas-sessoes", 'UsuarioControlador@listarSessoesUsuario'); 
        SimpleRouter::match(['get', 'post'], "/alterar-email", 'UsuarioControlador@alterarEmail');
        SimpleRouter::match(['get', 'post'], "/alterar-senha", 'UsuarioControlador@alterarSenha');
        SimpleRouter::get("/roda-da-vida", 'RodadaVidaControlador@questionario');
        SimpleRouter::post("/roda-da-vida/salvar", 'RodadaVidaControlador@salvar');
        SimpleRouter::get("/minha-roda-da-vida", 'UsuarioControlador@listarRodadaVidaUsuario');
        SimpleRouter::get("/roda-da-vida/visualizar/{id}", 'UsuarioControlador@visualizarRodaVida');
        SimpleRouter::match(['get', 'post'], "/cadastrar", 'UsuarioControlador@criarConta');
        SimpleRouter::match(['get', 'post'], "/esqueceu-senha", 'UsuarioControlador@esqueceuSenha');
        SimpleRouter::match(['get', 'post'], "/cadastrar-meu-prontuario", 'UsuarioControlador@cadastrarMeuProntuario');
        SimpleRouter::match(['get', 'post'], "/editar-meu-prontuario", 'UsuarioControlador@editarMeuProntuario');
        SimpleRouter::match(['get', 'post'], "/meu-prontuario", 'UsuarioControlador@meuProntuario');
    });

    // Grupo de Rotas para o Dashboard Admin
    SimpleRouter::group(['namespace' => 'Admin', 'prefix' => 'admin'], function () {
        SimpleRouter::match(['get','post'], '/login','AdminLogin@login');
        SimpleRouter::get("/dashboard", "AdminDashboard@dashboard");
        SimpleRouter::get("/sair", "AdminDashboard@sair");
        
        // Admin Posts
        SimpleRouter::get("/posts/listar", "AdminPosts@listar");
        SimpleRouter::match(['get','post'], '/posts/cadastrar','AdminPosts@cadastrar');
        SimpleRouter::match(['get','post'], '/posts/editar/{id}','AdminPosts@editar');
        SimpleRouter::get('/posts/deletar/{id}','AdminPosts@deletar');

        // Admin Categorias
        SimpleRouter::get("/categorias/listar", "AdminCategorias@listar");
        SimpleRouter::match(['get','post'], '/categorias/cadastrar','AdminCategorias@cadastrar');
        SimpleRouter::match(['get','post'], '/categorias/editar/{id}','AdminCategorias@editar');
        SimpleRouter::get('/categorias/deletar/{id}','AdminCategorias@deletar');

        // Admin Usuarios
        SimpleRouter::get("/usuarios/listar", "AdminUsuarios@listar");
        SimpleRouter::match(['get','post'], '/usuarios/cadastrar','AdminUsuarios@cadastrar');
        SimpleRouter::match(['get','post'], '/usuarios/editar/{id}','AdminUsuarios@editar');
        SimpleRouter::get('/usuarios/deletar/{id}','AdminUsuarios@deletar');
        SimpleRouter::get('/area-do-usuario', 'AdminSessoes@listarSessoesUsuario');

        // Admin Pacientes
        SimpleRouter::get("/pacientes/listar", "AdminPacientes@listar");
        SimpleRouter::match(['get','post'], '/pacientes/cadastrar','AdminPacientes@cadastrar');
        SimpleRouter::match(['get','post'], '/pacientes/editar/{id}','AdminPacientes@editar');
        SimpleRouter::get('/pacientes/deletar/{id}','AdminPacientes@deletar');

        // Admin Roda da Vida
        SimpleRouter::get("/rodadavida_respostas/listar", "AdminRodadavida_respostas@listar");
        SimpleRouter::match(['get','post'], '/rodadavida_respostas/visualizar/{id}','AdminRodadavida_respostas@visualizar');
        SimpleRouter::match(['get','post'], '/rodadavida_respostas/editar/{id}','AdminRodadavida_respostas@editar');
        SimpleRouter::get('/rodadavida_respostas/deletar/{id}','AdminRodadavida_respostas@deletar');

        // Admin Sessões
        SimpleRouter::get("/sessoes/listar", "AdminSessoes@listar");
        SimpleRouter::get("/sessoes/agenda", "AdminSessoes@listarSessoes");
        SimpleRouter::get("/sessoes/agenda-dia", "AdminSessoes@listarSessoesDia");
        SimpleRouter::get("/sessoes/api", "AdminSessoes@api");
        SimpleRouter::get("/sessoes/calendario", "AdminSessoes@exibirCalendario"); 
        SimpleRouter::match(['get','post'], '/sessoes/cadastrar','AdminSessoes@cadastrar');
        SimpleRouter::match(['get','post'], '/sessoes/editar_regra/{id}','AdminSessoes@editarRegra');
        SimpleRouter::get('/sessoes/deletar_regra/{id}','AdminSessoes@deletarRegra'); 
        SimpleRouter::match(['get','post'], '/sessoes/editar_sessao/{id}','AdminSessoes@editarSessao');
        SimpleRouter::get('/sessoes/deletar_sessao/{id}','AdminSessoes@deletarSessao');
        // --- Comandos de WhatsApp (Missões Automatizadas) ---
        SimpleRouter::get("/sessoes/notificarZap", "AdminSessoes@notificarZap");
        SimpleRouter::get("/sessoes/testeDisparo", "AdminSessoes@testeDisparo");
        SimpleRouter::post("/sessoes/confirmarViaWebhook", "AdminSessoes@confirmarViaWebhook");
        SimpleRouter::get('/sessoes/disparar-dia', 'AdminSessoes@dispararNotificacoesDoDia');
        SimpleRouter::get('/sessoes/reativarWebhook', 'AdminSessoes@reativarWebhook');
       
        // Admin Financeiro
        SimpleRouter::get("/financeiro/listar", "AdminFinanceiro@listar");
        SimpleRouter::match(['get','post'], '/financeiro/cadastrar','AdminFinanceiro@cadastrar');
        SimpleRouter::match(['get','post'], '/financeiro/editar/{id}','AdminFinanceiro@editar');
        SimpleRouter::get('/financeiro/deletar/{id}','AdminFinanceiro@deletar');
        SimpleRouter::get('/financeiro/fluxo-anual/{ano?}', 'AdminFinanceiro@fluxoAnual');
        
    });

    SimpleRouter::start();

} catch (\Exception $ex) {
    echo "Erro detectado: " . $ex->getMessage();
    exit;
}