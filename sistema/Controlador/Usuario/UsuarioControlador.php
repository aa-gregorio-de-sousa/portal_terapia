<?php

namespace sistema\Controlador\Usuario;

use sistema\Nucleo\Controlador;
use sistema\Nucleo\Helpers;
use sistema\Nucleo\Sessao;
use sistema\Modelo\UsuarioModelo;
use sistema\Nucleo\Conexao;
use sistema\Nucleo\Paginacao;
use sistema\Modelo\PacienteModelo;
use sistema\Modelo\RodadavidaRespostasModelo;

class UsuarioControlador extends Controlador
{
    private $usuario;

    public function __construct()
    {
        // Define o diretório das views do paciente
        parent::__construct("templates/usuarios/views"); 
        
        //$this->usuario = $this->checarAcessoUsuario();
        
        // Pega a URL atual para verificar se é uma página pública
        $uri = $_SERVER['REQUEST_URI'];

        //Checagem de acesso apenas para usuários logados.
        if (strpos($uri, 'cadastrar') === false && strpos($uri, 'esqueceu-senha') === false) {
        $this->usuario = $this->checarAcessoUsuario();
        }
    }

    public static function usuario(): ?UsuarioModelo
    {
        $sessao = new Sessao();
        return $sessao->checar('usuarioId') ? (new UsuarioModelo())->buscaPorId($sessao->usuarioId) : null;
    }
    
    private function checarAcessoUsuario(): ?UsuarioModelo
    {
        $sessao = new Sessao();
        if (!$sessao->checar('usuarioId')) {
            Helpers::redirecionar('admin/login');
            exit;
        }

        $usuario = (new UsuarioModelo())->buscaPorId($sessao->usuarioId);
        if (!$usuario || $usuario->level != 1) {
            Helpers::redirecionar('admin/login');
            exit;
        }
        return $usuario;
    }
    // Carregamento dos dados da página inicial
    // index() v5 Compatiqvel com a paginacção.
    public function index(): void
    {
    $sessaoModelo = new \sistema\Modelo\AgendamentoSessaoModelo();
    $db = \sistema\Nucleo\Conexao::getInstancia();
    
    $mesAtual = (int)date('m');
    $anoAtual = (int)date('Y');

    $stmtP = $db->prepare("SELECT * FROM pacientes WHERE usuario_id = :uid LIMIT 1");
    $stmtP->execute(['uid' => $this->usuario->id]);
    $paciente = $stmtP->fetch(\PDO::FETCH_ASSOC);

    $sessoes = [];
    $respostas = [];

        if ($paciente) {
            $pId = $paciente['id'];
            
            // Busca sessões do mês atual
            $termo = "paciente_id = {$pId} AND MONTH(data_hora) = {$mesAtual} AND YEAR(data_hora) = {$anoAtual}";
            $sessoes = $sessaoModelo->busca($termo)->ordem('data_hora ASC')->resultado(true);
    
            // 🎯 BUSCA RODA DA VIDA (O que estava faltando)
            $stmtR = $db->prepare("SELECT id, data_resposta FROM rodadavida_respostas WHERE paciente_id = :pid ORDER BY data_resposta DESC LIMIT 5");
            $stmtR->execute(['pid' => $pId]);
            $respostas = $stmtR->fetchAll(\PDO::FETCH_ASSOC);
        }
    
        $mesesNomes = [1 => 'JANEIRO', 2 => 'FEVEREIRO', 3 => 'MARÇO', 4 => 'ABRIL', 5 => 'MAIO', 6 => 'JUNHO', 7 => 'JULHO', 8 => 'AGOSTO', 9 => 'SETEMBRO', 10 => 'OUTUBRO', 11 => 'NOVEMBRO', 12 => 'DEZEMBRO'];
    
        echo $this->template->renderizar('area_do_usuario.html', [
            'titulo_agenda' => $mesesNomes[$mesAtual] . ' / ' . $anoAtual,
            'usuario' => $this->usuario,
            'paciente' => $paciente,
            'sessoes' => $sessoes,
            'respostas' => $respostas, // Alvo recuperado
            'nav' => [
                'mes_atual' => str_pad($mesAtual, 2, '0', STR_PAD_LEFT),
                'ano_atual' => $anoAtual,
                'ant_mes' => (int)date('m', strtotime("-1 month")),
                'ant_ano' => (int)date('Y', strtotime("-1 month")),
                'prox_mes' => (int)date('m', strtotime("+1 month")),
                'prox_ano' => (int)date('Y', strtotime("+1 month"))
            ]
        ]);
    }
    
    // listarSessoes() v5 Compatiqvel com a paginacção.
    public function listarSessoesUsuario(): void
    {
        $sessaoModelo = new \sistema\Modelo\AgendamentoSessaoModelo();
        $db = \sistema\Nucleo\Conexao::getInstancia();
        
        $mes = filter_input(INPUT_GET, 'mes', FILTER_VALIDATE_INT) ?: (int)date('m');
        $ano = filter_input(INPUT_GET, 'ano', FILTER_VALIDATE_INT) ?: (int)date('Y');
    
        $stmtP = $db->prepare("SELECT * FROM pacientes WHERE usuario_id = :uid LIMIT 1");
        $stmtP->execute(['uid' => $this->usuario->id]);
        $paciente = $stmtP->fetch(\PDO::FETCH_ASSOC);
    
        $sessoes = [];
        $respostas = [];
        $paginacaoLinks = '';
    
        if ($paciente) {
            $pId = $paciente['id'];
            
            // 1. Busca Sessões com Paginação
            $termo = "paciente_id = {$pId} AND MONTH(data_hora) = {$mes} AND YEAR(data_hora) = {$ano}";
            $total = $sessaoModelo->busca($termo)->total();
            $paginacao = new \sistema\Nucleo\Paginacao(Helpers::url('usuarios/minhas-sessoes'), $total, 100);
            $sessoes = $sessaoModelo->busca($termo)->ordem('data_hora ASC')->limite($paginacao->getLimite())->offset($paginacao->getOffset())->resultado(true);
            $paginacaoLinks = $paginacao->getLinks();
    
            // 🎯 2. BUSCA RODA DA VIDA (Para não sumir ao navegar na agenda)
            $stmtR = $db->prepare("SELECT id, data_resposta FROM rodadavida_respostas WHERE paciente_id = :pid ORDER BY data_resposta DESC LIMIT 5");
            $stmtR->execute(['pid' => $pId]);
            $respostas = $stmtR->fetchAll(\PDO::FETCH_ASSOC);
        }
    
        $mesesNomes = [1 => 'JANEIRO', 2 => 'FEVEREIRO', 3 => 'MARÇO', 4 => 'ABRIL', 5 => 'MAIO', 6 => 'JUNHO', 7 => 'JULHO', 8 => 'AGOSTO', 9 => 'SETEMBRO', 10 => 'OUTUBRO', 11 => 'NOVEMBRO', 12 => 'DEZEMBRO'];
    
        $dataFoco = new \DateTime("{$ano}-{$mes}-01");
        $ant = (clone $dataFoco)->modify('-1 month');
        $prox = (clone $dataFoco)->modify('+1 month');
    
        echo $this->template->renderizar('area_do_usuario.html', [
            'titulo_agenda' => $mesesNomes[$mes] . ' / ' . $ano,
            'usuario' => $this->usuario,
            'paciente' => $paciente,
            'sessoes' => $sessoes,
            'paginacao' => $paginacaoLinks,
            'respostas' => $respostas, // Essencial aqui também!
            'nav' => [
                'mes_atual' => str_pad($mes, 2, '0', STR_PAD_LEFT), 'ano_atual' => $ano,
                'ant_mes' => $ant->format('n'), 'ant_ano' => $ant->format('Y'),
                'prox_mes' => $prox->format('n'), 'prox_ano' => $prox->format('Y')
            ]
        ]);
    }
    
    public function alterarEmail(): void
    {
        $dados = filter_input_array(INPUT_POST, FILTER_DEFAULT);
        $db = Conexao::getInstancia();

        if ($dados) {
            $novoEmail = $dados['email'];
            
            // Verifica duplicidade direto no banco
            $stmtC = $db->prepare("SELECT id FROM usuarios WHERE email = :e AND id != :id");
            $stmtC->execute(['e' => $novoEmail, 'id' => $this->usuario->id]);
            
            if ($stmtC->fetch()) {
                $this->mensagem->erro('Este e-mail já está em uso.')->flash();
            } else {
                // Update direto via PDO
                $stmtU = $db->prepare("UPDATE usuarios SET email = :e WHERE id = :id");
                if ($stmtU->execute(['e' => $novoEmail, 'id' => $this->usuario->id])) {
                    $this->mensagem->sucesso('E-mail atualizado com sucesso!')->flash();
                    Helpers::redirecionar('usuarios/area_do_usuario');
                    return;
                }
            }
        }

        // Renderiza no template do usuário para não disparar o bloqueio da pasta admin
        echo $this->template->renderizar('alterar_email.html', [
            'usuario' => $this->usuario
        ]);
    }

    public function alterarSenha(): void
    {
        $dados = filter_input_array(INPUT_POST, FILTER_DEFAULT);
        
        if ($dados) {
            // 1. Verificar se a senha atual está correta
            if (!password_verify($dados['senha_atual'], $this->usuario->senha)) {
                $this->mensagem->erro('A senha atual informada está incorreta.')->flash();
            } 
            // 2. Verificar se as novas senhas coincidem
            elseif ($dados['senha_nova'] !== $dados['senha_confirma']) {
                $this->mensagem->alerta('A nova senha e a confirmação não coincidem.')->flash();
            } 
            // 3. Verificar tamanho mínimo
            elseif (strlen($dados['senha_nova']) < 6) {
                $this->mensagem->alerta('A nova senha deve ter no mínimo 6 caracteres.')->flash();
            } 
            else {
                $db = Conexao::getInstancia();
                $novoHash = password_hash($dados['senha_nova'], PASSWORD_DEFAULT);
                
                $stmt = $db->prepare("UPDATE usuarios SET senha = :s WHERE id = :id");
                if ($stmt->execute(['s' => $novoHash, 'id' => $this->usuario->id])) {
                    $this->mensagem->sucesso('Senha alterada com sucesso!')->flash();
                    Helpers::redirecionar('usuarios/area_do_usuario');
                    return;
                }
            }
        }

        echo $this->template->renderizar('alterar_senha.html', ['usuario' => $this->usuario]);
    }
    /**
    * Lista o histórico de respostas da Roda da Vida do usuário logado
    */
    public function visualizarRodaVida(int $id): void
    {
        $db = \sistema\Nucleo\Conexao::getInstancia();

        $sql = "SELECT r.*, p.nome as paciente_nome 
                FROM rodadavida_respostas r
                JOIN pacientes p ON r.paciente_id = p.id
                WHERE r.id = :id AND p.usuario_id = :uid";
                
        $stmt = $db->prepare($sql);
        $stmt->execute(['id' => $id, 'uid' => $this->usuario->id]);
        $resposta = $stmt->fetch(\PDO::FETCH_OBJ);

        if (!$resposta) {
            $this->mensagem->erro('Avaliação não encontrada ou acesso negado.')->flash();
            \sistema\Nucleo\Helpers::redirecionar('usuarios/area_do_usuario');
            return;
        }

        echo $this->template->renderizar('roda_da_vida_detalhes.html', [
            'usuario' => $this->usuario,
            'resposta' => $resposta // singular para o gráfico
        ]);
    }
    public function criarConta(): void
    {
        // Captura os dados do formulário
        $dados = filter_input_array(INPUT_POST, FILTER_DEFAULT);

        if ($dados) {
            $usuario = new UsuarioModelo();

            // 🛡️ 1. VERIFICAÇÃO DE IGUALDADE (Nova Camada)
            $senha = $dados['senha'] ?? '';
            $confirmarSenha = $dados['confirmar_senha'] ?? '';

            if ($senha !== $confirmarSenha) {
                $this->mensagem->erro('⚠️ As senhas digitadas não são iguais.')->flash();
                Helpers::redirecionar('usuarios/cadastrar');
                return;
            }

            // 🛡️ 2. VALIDAÇÃO DE SENHA FORTE
            // Critérios: Mínimo 8 caracteres, 1 Maiúscula, 1 Número e 1 Caractere Especial
            if (strlen($senha) < 8 || 
                !preg_match('/[A-Z]/', $senha) || 
                !preg_match('/[0-9]/', $senha) || 
                !preg_match('/[\W]/', $senha)) {
                
                $this->mensagem->erro('⚠️ SENHA INVÁLIDA: A senha deve ter no mínimo 8 caracteres, incluindo letra maiúscula, número e símbolo (ex: @).')->flash();
                Helpers::redirecionar('usuarios/cadastrar');
                return;
            }

            // 🛡️ 3. VERIFICAÇÃO DE E-MAIL DUPLICADO
            if ($usuario->busca("email = :email", "email={$dados['email']}")->resultado()) {
                $this->mensagem->alerta('⚠️ Este e-mail já possui uma conta ativa.')->flash();
                Helpers::redirecionar('admin/login');
                return;
            }

            // 🛡️ 4. PREPARAÇÃO DOS DADOS PARA O BANCO
            $usuario->nome   = $dados['nome'] ?? '';
            $usuario->email  = $dados['email'] ?? '';
            $usuario->senha  = password_hash($senha, PASSWORD_DEFAULT); // Criptografia de Elite
            $usuario->level  = 1; // Nível Paciente
            $usuario->status = 0; // Cria inicialmente inativo

            if ($usuario->salvar()) {
                $this->mensagem->sucesso('✅ Conta criada com sucesso! Aguarde a liberação pelo Administrador.')->flash();
                Helpers::redirecionar('admin/login');
            } else {
                $this->mensagem->erro('❌ Erro crítico ao salvar no banco. Tente novamente.')->flash();
                Helpers::redirecionar('usuarios/cadastrar');
            }
            return;
        }
        
        // Renderiza o template (ajustado para o seu caminho base do construtor)
        echo $this->template->renderizar('cadastro.html', []);
    }
    public function esqueceuSenha(): void
    {
        $dados = filter_input_array(INPUT_POST, FILTER_DEFAULT);

        if ($dados) {
            $usuario = (new UsuarioModelo())->busca("email = :email", "email={$dados['email']}")->resultado();

            if ($usuario) {
                // Aqui geraríamos o Token e enviaríamos o e-mail.
                // Por enquanto, vamos simular a aceitação do pedido.
                $this->mensagem->sucesso('📬 Se o e-mail existir em nossa base, você receberá as instruções de recuperação em breve.')->flash();
            } else {
                // Por segurança, não confirmamos se o e-mail existe ou não.
                $this->mensagem->sucesso('📬 Se o e-mail existir em nossa base, você receberá as instruções.')->flash();
            }
            Helpers::redirecionar('admin/login');
            return;
        }

        echo $this->template->renderizar('recuperar-senha.html', []);
    }
    //
    private function buscarDadosAuxiliares(): array
    {
        return [
            'estados_civis' => (new \sistema\Modelo\EstadoCivilModelo())->busca()->resultado(true),
            'escolaridades' => (new \sistema\Modelo\EscolaridadeModelo())->busca()->resultado(true),
            'orientacoes' => (new \sistema\Modelo\OrientacaoSexualModelo())->busca()->resultado(true),
            'frequencias' => (new \sistema\Modelo\FrequenciaModelo())->busca()->resultado(true),
        ];
    }
    // 
    public function meuProntuario(): void
    {
        // 1. Identificação do Soldado via Objeto de Sessão Validado
        $usuarioId = $this->usuario->id; 
        $db = \sistema\Nucleo\Conexao::getInstancia();
    
        // 2. Busca de Sigilo: Capturamos os dados EXCETO as observações
        $sqlBusca = "SELECT id, usuario_id, nome, email, data_nascimento, idade, telefone, 
                            estado_civil_id, orientacao_sexual_id, escolaridade_id, religiao, 
                            profissao, cargo_ocupacao, tem_filhos, quantos_filhos, 
                            ja_fez_psicoterapia, psicoterapia_periodo, uso_medicacao, 
                            quais_medicacoes, queixa_principal, bebida_alcoolica_freq_id, 
                            cigarro_freq_id, droga_ilicita_freq_id, endereco, 
                            nome_contato_emergencia, telefone_contato_emergencia, 
                            grau_parentesco_emergencia 
                     FROM pacientes WHERE usuario_id = :uid LIMIT 1";
                     
        $stmtBusca = $db->prepare($sqlBusca);
        $stmtBusca->bindValue(':uid', $usuarioId, \PDO::PARAM_INT);
        $stmtBusca->execute();
        $pacienteData = $stmtBusca->fetch(\PDO::FETCH_OBJ);
    
        // 3. Processamento de Inteligência (POST)
        $dados = filter_input_array(INPUT_POST, FILTER_DEFAULT);
    
        if ($dados) {
            // Cálculo tático de idade
            $idade = !empty($dados['data_nascimento']) ? Helpers::contarIdade($dados['data_nascimento']) : null;
    
            if ($pacienteData) {
                // --- OPERAÇÃO: ATUALIZAÇÃO (UPDATE) ---
                $sql = "UPDATE pacientes SET 
                    data_nascimento = :dn, idade = :idade, telefone = :tel, estado_civil_id = :ecid,
                    orientacao_sexual_id = :osid, escolaridade_id = :escid, religiao = :rel,
                    profissao = :prof, cargo_ocupacao = :cargo, tem_filhos = :filhos,
                    quantos_filhos = :qtdf, ja_fez_psicoterapia = :psico, psicoterapia_periodo = :psicop,
                    uso_medicacao = :med, quais_medicacoes = :medq, queixa_principal = :queixa,
                    bebida_alcoolica_freq_id = :bebidaf, cigarro_freq_id = :cigarrof,
                    droga_ilicita_freq_id = :drogaf, endereco = :end, nome_contato_emergencia = :emen,
                    telefone_contato_emergencia = :emet, grau_parentesco_emergencia = :emep
                    WHERE usuario_id = :uid";
            } else {
                // --- OPERAÇÃO: ALISTAMENTO (INSERT) ---
                $sql = "INSERT INTO pacientes 
                    (usuario_id, nome, email, data_nascimento, idade, telefone, estado_civil_id, orientacao_sexual_id, 
                    escolaridade_id, religiao, profissao, cargo_ocupacao, tem_filhos, quantos_filhos, ja_fez_psicoterapia, 
                    psicoterapia_periodo, uso_medicacao, quais_medicacoes, queixa_principal, bebida_alcoolica_freq_id, 
                    cigarro_freq_id, droga_ilicita_freq_id, endereco, nome_contato_emergencia, telefone_contato_emergencia, grau_parentesco_emergencia) 
                    VALUES 
                    (:uid, :nome, :email, :dn, :idade, :tel, :ecid, :osid, :escid, :rel, :prof, :cargo, :filhos, :qtdf, :psico, 
                    :psicop, :med, :medq, :queixa, :bebidaf, :cigarrof, :drogaf, :end, :emen, :emet, :emep)";
            }
    
            $stmt = $db->prepare($sql);
            $stmt->bindValue(':uid', $usuarioId, \PDO::PARAM_INT);
            
            // Se for INSERT, vinculamos os dados base do usuário logado
            if (!$pacienteData) {
                $stmt->bindValue(':nome', $this->usuario->nome);
                $stmt->bindValue(':email', $this->usuario->email);
            }
    
            // Mapeamento de Binds
            $stmt->bindValue(':dn', $dados['data_nascimento'] ?: null);
            $stmt->bindValue(':idade', $idade, \PDO::PARAM_INT);
            $stmt->bindValue(':tel', $dados['telefone']);
            $stmt->bindValue(':ecid', $dados['estado_civil_id'] ?: null, \PDO::PARAM_INT);
            $stmt->bindValue(':osid', $dados['orientacao_sexual_id'] ?: null, \PDO::PARAM_INT);
            $stmt->bindValue(':escid', $dados['escolaridade_id'] ?: null, \PDO::PARAM_INT);
            $stmt->bindValue(':rel', $dados['religiao']);
            $stmt->bindValue(':prof', $dados['profissao']);
            $stmt->bindValue(':cargo', $dados['cargo_ocupacao']);
            $stmt->bindValue(':filhos', $dados['tem_filhos'] ?? 'Não'); 
            $stmt->bindValue(':qtdf', $dados['quantos_filhos'] ?: 0, \PDO::PARAM_INT);
            $stmt->bindValue(':psico', $dados['ja_fez_psicoterapia'] ?? 'Não');
            $stmt->bindValue(':psicop', $dados['psicoterapia_periodo']);
            $stmt->bindValue(':med', $dados['uso_medicacao'] ?? 'Não');
            $stmt->bindValue(':medq', $dados['quais_medicacoes']);
            $stmt->bindValue(':queixa', $dados['queixa_principal']);
            $stmt->bindValue(':bebidaf', $dados['bebida_alcoolica_freq_id'] ?: null, \PDO::PARAM_INT);
            $stmt->bindValue(':cigarrof', $dados['cigarro_freq_id'] ?: null, \PDO::PARAM_INT);
            $stmt->bindValue(':drogaf', $dados['droga_ilicita_freq_id'] ?: null, \PDO::PARAM_INT);
            $stmt->bindValue(':end', $dados['endereco']);
            $stmt->bindValue(':emen', $dados['nome_contato_emergencia']);
            $stmt->bindValue(':emet', $dados['telefone_contato_emergencia']);
            $stmt->bindValue(':emep', $dados['grau_parentesco_emergencia']);
    
            if ($stmt->execute()) {
                $this->mensagem->sucesso('✅ Prontuário atulizado')->flash();
                Helpers::redirecionar('usuarios/meu-prontuario');
                return;
            }
        }
    
        // 4. Despacho para o Template
        echo $this->template->renderizar('formulario_usuario_paciente.html', array_merge($this->buscarDadosAuxiliares(), [
            'titulo' => $pacienteData ? 'Meu Prontuário' : 'Completar Prontuário',
            'paciente' => $pacienteData,
            'usuario' => $this->usuario
        ]));
    }
}