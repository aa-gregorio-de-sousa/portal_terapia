<?php

namespace sistema\Controlador;

use sistema\Nucleo\Controlador;
use sistema\Suporte\Template;
use sistema\Suporte\WhatsApp;
use sistema\Modelo\PostModelo;
use sistema\Nucleo\Helpers;
use sistema\Modelo\CategoriaModelo;

class SiteControlador extends Controlador
{
    private ?WhatsApp $whatsapp = null;

    public function __construct()
    {
        parent::__construct("templates/site/views");
        
    }
    
    public function index(): void
    {
        $posts = (new PostModelo())->busca("status = 1");

        echo $this->template->renderizar("index.html", [
            "posts" => $posts->resultado(true),
            "categoria"=> $this->categorias(),
        ]);
    }
    public function buscar(): void
    {
        $busca = filter_input(INPUT_POST,'busca',FILTER_DEFAULT);
        
        if(isset($busca)){
            $posts = (new PostModelo())->busca("status = 1 AND status = 1 AND titulo LIKE '%{$busca}%'");
            
            foreach ($posts as $post){
                echo "<a href=".Helpers::url('post/').$post->id." class='text-white'>$post->titulo</a>";
            }
            /*
            echo $this->template->renderizar("busca.html", [
            "posts" => $posts,
            "categoria"=> (new CategoriaModelo())->busca(),
        ]);
        */
        }
    }


    public function sobre(): void
    {
        echo $this->template->renderizar("sobre.html", [
            "titulo" => "Página Sobre Nós",
            "subtitulo" => "Conheça mais sobre nós da página sobre.html",
            "categoria"=> (new CategoriaModelo())->busca(),
        ]);
    }

    public function post(int $id): void
    {
        $post = (new PostModelo())->buscaPorId($id);

        if (!$post){
            Helpers::redirecionar('404');
        }

        echo $this->template->renderizar("post.html", [
            "post" => $post,
            "categoria"=> (new CategoriaModelo())->busca(),
        ]);
    
    }
    public function categorias():array
    {
    
    $categoria = new CategoriaModelo();
    return $categoria->busca()->resultado(true) ?? [];

    }

    public function categoria(int $id): void
    {
        $posts = (new CategoriaModelo())->posts($id);

        echo $this->template->renderizar("categoria.html", [
        "posts" => $posts,
        "categoria"=> (new CategoriaModelo())->busca(),
    ]);
    }

    public function erro404(): void
    {
        echo $this->template->renderizar("404.html", [
            "titulo" => "Página Não Encontrada",
            "categoria"=> (new CategoriaModelo())->busca(),
        ]);
    }
    
    public function rodaDaVidaAberta(): void
    {
        echo $this->template->renderizar('roda_da_vida_visitante.html', [
            'titulo' => 'Roda da Vida - Teste Gratuito'
        ]);
    }
    //enviarContato() v3 com telefone, log de erro SMTP e notificação WhatsApp com timeout seguro.
    public function enviarContato(): void
    {
        $post = filter_input_array(INPUT_POST, FILTER_SANITIZE_SPECIAL_CHARS);

        if (isset($post)) {
            $nome     = trim((string)($post['nome'] ?? ''));
            $email    = trim((string)($post['email'] ?? ''));
            $telefone = trim((string)($post['telefone'] ?? ''));
            $mensagem = trim((string)($post['mensagem'] ?? ''));

            if ($nome === '' || $email === '' || $mensagem === '') {
                $this->mensagem->erro('Preencha Nome, E-mail e Mensagem antes de enviar.')->flash();
                Helpers::redirecionar('');
                return;
            }

            $assunto = "Novo Contato via Site - " . $nome;
            $corpo   = "
                <h3>Novo contato recebido pelo portal:</h3>
                <p><strong>Nome:</strong> {$nome}</p>
                <p><strong>E-mail:</strong> {$email}</p>
                <p><strong>Telefone/WhatsApp:</strong> {$telefone}</p>
                <p><strong>Mensagem:</strong><br>" . nl2br($mensagem) . "</p>
            ";

            $mailer = new \sistema\Nucleo\Email();
            $replyTo = filter_var($email, FILTER_VALIDATE_EMAIL) ?: null;
            $emailOk = $mailer->enviar(EMAIL_USUARIO, $assunto, $corpo, $replyTo);
            if (!$emailOk) {
                error_log('[SiteControlador::enviarContato] Falha SMTP: ' . $mailer->mensagem()->texto);
            }

            // Notifica também no WhatsApp com timeout curto (sem risco de travar o site com Erro 524)
            $telWa = WhatsApp::normalizarTelefoneBR($telefone);
            $linkWa = $telWa !== '' ? "👉 *Falar agora:* https://wa.me/{$telWa}\n" : '';
            $msgZap = "📩 *NOVO CONTATO VIA SITE*\n\n" .
                      "👤 *Nome:* {$nome}\n" .
                      "📧 *E-mail:* {$email}\n" .
                      "📱 *Telefone:* " . ($telefone !== '' ? $telefone : 'Não informado') . "\n\n" .
                      "💬 *Mensagem:*\n{$mensagem}\n\n" .
                      $linkWa;

            $zapOk = $this->notificarTerapeutasZap($msgZap);

            if ($emailOk) {
                $this->mensagem->sucesso('Sua mensagem foi enviada com sucesso! Em breve, o Gwy entrará em contato.')->flash();
            } elseif ($zapOk) {
                $this->mensagem->informa('Sua mensagem foi encaminhada via WhatsApp! O e-mail está temporariamente indisponível.')->flash();
            } else {
                $this->mensagem->erro('Falha ao enviar mensagem. Tente novamente ou use o botão direto do WhatsApp.')->flash();
            }

            Helpers::redirecionar('');
        }
    }
    
    // processarRodaVisitante() v7 com imagem URL no e-mail, erro SMTP logado e timeout seguro no WhatsApp.
    public function processarRodaVisitante(): void
    {
        $post = filter_input_array(INPUT_POST, FILTER_DEFAULT);

        if (isset($post)) {
            $mailer = new \sistema\Nucleo\Email();
            
            $nome     = htmlspecialchars(trim((string)($post['nome_visitante'] ?? 'Não informado')), ENT_QUOTES, 'UTF-8');
            $emailRaw = trim((string)($post['email_visitante'] ?? ''));
            $email    = $emailRaw !== '' ? htmlspecialchars($emailRaw, ENT_QUOTES, 'UTF-8') : 'Não informado';
            $telefone = htmlspecialchars(trim((string)($post['telefone_visitante'] ?? 'Não informado')), ENT_QUOTES, 'UTF-8');
            $graficoBase64 = (string)($post['grafico_base64'] ?? '');

            // --- 🛡️ PASSO 1: PROCESSAMENTO DA IMAGEM PARA E-MAIL E WHATSAPP ---
            $urlImagemPublica = "";
            if ($graficoBase64 !== '') {
                $imgLimpa = preg_replace('/^data:image\/\w+;base64,/', '', $graficoBase64);
                $dadosImg = base64_decode((string)$imgLimpa, true);

                if ($dadosImg !== false && $dadosImg !== '') {
                    $nomeArquivo = 'roda_' . time() . '_' . uniqid() . '.png';
                    $caminhoPasta = 'uploads/rodas_temporarias/';

                    if (!is_dir($caminhoPasta)) {
                        mkdir($caminhoPasta, 0755, true);
                    }

                    $caminhoCompleto = $caminhoPasta . $nomeArquivo;

                    if (file_put_contents($caminhoCompleto, $dadosImg) !== false) {
                        $urlImagemPublica = Helpers::url($caminhoCompleto);
                    }
                }
            }

            // Prefere URL HTTPS pública para renderizar no Gmail/webmail (Base64 é bloqueado por vários clientes)
            $srcImagemEmail = $urlImagemPublica !== '' ? $urlImagemPublica : $graficoBase64;
            $blocoImagemHtml = $srcImagemEmail !== ''
                ? "<img src='{$srcImagemEmail}' alt='Roda da Vida' style='width: 100%; max-width: 480px; border-radius: 8px;'>"
                : "<p style='color: #6c757d;'>Gráfico indisponível.</p>";

            // --- 🛰️ FASE 1: CONSTRUÇÃO DO CORPO DO E-MAIL ---
            $corpo = "
            <div style='background-color: #f4f7f9; padding: 30px; font-family: sans-serif;'>
                <div style='max-width: 600px; margin: 0 auto; background-color: #ffffff; border-radius: 12px; overflow: hidden; border-top: 6px solid #0d6efd; box-shadow: 0 10px 25px rgba(0,0,0,0.1);'>
                    <div style='padding: 25px; text-align: center;'>
                        <h2 style='color: #0d6efd; margin-bottom: 5px;'>Relatório de Equilíbrio</h2>
                        <p style='color: #6c757d; margin-top: 0;'>Ferramenta Roda da Vida</p>
                    </div>
                    <div style='padding: 30px; background-color: #fcfcfc; border-top: 1px solid #f0f0f0; border-bottom: 1px solid #f0f0f0;'>
                        <p><strong>Olá {$nome}, aqui está o resultado da sua análise:</strong></p>
                        <table style='width: 100%; font-size: 14px;'>
                            <tr><td><strong>Nome:</strong></td><td style='text-align: right;'>{$nome}</td></tr>
                            <tr><td><strong>E-mail:</strong></td><td style='text-align: right;'>{$email}</td></tr>
                            <tr><td><strong>WhatsApp:</strong></td><td style='text-align: right; color: #25d366;'>{$telefone}</td></tr>
                        </table>
                    </div>
                    <div style='padding: 30px; text-align: center;'>
                        <p style='margin-bottom: 20px; color: #495057;'>Confira o gráfico do seu estado atual:</p>
                        {$blocoImagemHtml}
                    </div>
                    <div style='padding: 20px; background-color: #f8f9fa; text-align: center;'>
                        <small style='color: #6c757d;'>Relatório gerado por Gwy Psicólogo - Inteligência e Equilíbrio</small>
                    </div>
                </div>
            </div>";

            $assunto = "Resultado da Roda da Vida - " . $nome;
            $replyTo = filter_var($emailRaw, FILTER_VALIDATE_EMAIL) ?: null;

            // --- 🛰️ FASE 2: DISPARO DOS E-MAILS ---
            $enviadoEmailContato = $mailer->enviar(EMAIL_USUARIO, "CÓPIA: " . $assunto, $corpo, $replyTo);
            if (!$enviadoEmailContato) {
                error_log('[SiteControlador::processarRodaVisitante] Falha EMAIL_USUARIO: ' . $mailer->mensagem()->texto);
            }

            $enviadoEmailGwy = $mailer->enviar(EMAIL_USUARIO_GWY, "CÓPIA: " . $assunto, $corpo, $replyTo);
            if (!$enviadoEmailGwy) {
                error_log('[SiteControlador::processarRodaVisitante] Falha EMAIL_USUARIO_GWY: ' . $mailer->mensagem()->texto);
            }

            $enviadoParaTerapeuta = ($enviadoEmailContato || $enviadoEmailGwy);

            if ($replyTo !== null) {
                if (!$mailer->enviar($replyTo, $assunto, $corpo)) {
                    error_log('[SiteControlador::processarRodaVisitante] Falha visitante (' . $replyTo . '): ' . $mailer->mensagem()->texto);
                }
            }

            // --- 🛰️ FASE 3: DISPARO WHATSAPP (OPERAÇÃO DUPLA COM TIMEOUT SEGURO) ---
            $telWa = WhatsApp::normalizarTelefoneBR($telefone);
            $linhaFalar = $telWa !== '' ? "👉 *Falar agora:* https://wa.me/{$telWa}\n\n" : "";
            $msgZap = "🎡 *NOVA RODA DA VIDA RECEBIDA* 🚀\n\n" .
                      "👤 *Visitante:* {$nome}\n" .
                      "📧 *E-mail:* {$email}\n" .
                      "📱 *WhatsApp:* {$telefone}\n\n" .
                      $linhaFalar .
                      "_O gráfico completo foi enviado para o seu e-mail._";

            $legenda = $urlImagemPublica !== '' ? "📊 Gráfico de Equilíbrio: {$nome}" : '';
            $zapOk = $this->notificarTerapeutasZap($msgZap, $urlImagemPublica, $legenda);

            // Feedback Visual honesto conforme resultado real
            if ($enviadoParaTerapeuta && $zapOk) {
                $this->mensagem->sucesso('Relatório encaminhado com sucesso para e-mail e WhatsApp!')->flash();
            } elseif ($enviadoParaTerapeuta) {
                $this->mensagem->informa('Relatório enviado para o e-mail! (Notificação via WhatsApp indisponível no momento.)')->flash();
            } elseif ($zapOk) {
                $this->mensagem->informa('WhatsApp enviado! Houve uma instabilidade temporária no servidor de e-mail.')->flash();
            } else {
                $this->mensagem->erro('Não foi possível encaminhar o relatório no momento. Tente novamente ou chame pelo botão do WhatsApp.')->flash();
            }

            Helpers::redirecionar('roda-da-vida-aberta');
        }
    }

    /**
     * Retorna instância reutilizável de WhatsApp para manter o circuit-breaker na requisição.
     */
    private function whatsapp(): WhatsApp
    {
        return $this->whatsapp ??= new WhatsApp();
    }

    /**
     * Notifica os destinatários configurados (ZAP_NUMBER e ZAP_NUMBER_GWY) com texto e imagem opcional.
     */
    private function notificarTerapeutasZap(string $mensagem, string $urlImagem = '', string $legendaImagem = ''): bool
    {
        $zap = $this->whatsapp();
        $alvos = array_unique(array_filter([ZAP_NUMBER, ZAP_NUMBER_GWY]));
        $enviado = false;

        foreach ($alvos as $destino) {
            if ($zap->enviarTexto($destino, $mensagem)) {
                $enviado = true;
            }
        }

        if ($urlImagem !== '') {
            foreach ($alvos as $destino) {
                if ($zap->enviarImagem($destino, $urlImagem, $legendaImagem)) {
                    $enviado = true;
                }
            }
        }

        return $enviado;
    }

}
