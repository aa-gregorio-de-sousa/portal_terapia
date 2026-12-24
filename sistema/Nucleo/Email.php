<?php

namespace sistema\Nucleo;

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

/**
 * Classe de Envio de E-mails de Elite
 * Integrada com as constantes globais do sistema.
 */
class Email
{
    private $mail;
    private $mensagem;
    
    public function __construct()
    {
        $this->mail = new PHPMailer(true);
        $this->mensagem = new Mensagem();

        // Configurações de Elite
        $this->mail->isSMTP();
        $this->mail->Host       = EMAIL_SMTP; // Certifique-se que é smtp.titan.email
        $this->mail->SMTPAuth   = true;
        $this->mail->Username   = EMAIL_USUARIO;
        $this->mail->Password   = EMAIL_SENHA;
        
        // Calibragem para Porta 465 (Titan usa SMTPS)
        $this->mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS; 
        $this->mail->Port       = EMAIL_PORTA; // Deve ser 465

        // Tática de Bypass: Ignora falhas de certificado autoassinado
        $this->mail->SMTPOptions = array(
            'ssl' => array(
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true
            )
        );
        
        $this->mail->CharSet = 'UTF-8';
    }

    /**
     * Envia um e-mail formatado
     */
    public function enviar(string $destinatario, string $assunto, string $corpo, string $responderPara = null): bool
    {
        try {
            // 🛡️ MANOBRA DE LIMPEZA: Vital para múltiplos envios no mesmo script
            $this->mail->clearAddresses();
            $this->mail->clearReplyTos();
            $this->mail->clearAttachments(); // Limpa se houver anexos de envios anteriores

            // Remetente (Puxa das constantes)
            $this->mail->setFrom(EMAIL_USUARIO, EMAIL_REMETENTE);
            
            // Destinatário
            $this->mail->addAddress($destinatario);

            // Caso queira que, ao clicar em "Responder", vá para o e-mail do cliente
            if ($responderPara) {
                $this->mail->addReplyTo($responderPara);
            }

            // Conteúdo da Mensagem
            $this->mail->isHTML(true);
            $this->mail->Subject = $assunto;
            $this->mail->Body    = $corpo;

            // Envia a ordem de disparo
            return $this->mail->send();
            
        } catch (Exception $e) {
            $this->mensagem->erro("Falha na transmissão: {$this->mail->ErrorInfo}");
            return false;
        }
    }

    /**
     * Retorna o objeto de mensagem para exibir alertas no site
     */
    public function mensagem(): Mensagem
    {
        return $this->mensagem;
    }
}