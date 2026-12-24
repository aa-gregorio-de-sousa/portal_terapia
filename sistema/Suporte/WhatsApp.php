<?php

namespace sistema\Suporte;

/**
 * Cliente compartilhado da Evolution API (WhatsApp).
 *
 * Centraliza normalização de telefones, timeout seguro, circuit-breaker por
 * requisição, fallback automático entre payloads v2 e v1 e leitura de webhook,
 * sem alterar nenhuma classe de sistema/Nucleo/.
 */
class WhatsApp
{
    private string $baseUrl;
    private string $instance;
    private string $apiKey;
    private int $connectTimeout;
    private int $timeout;
    private bool $indisponivel = false;
    private string $ultimoErro = '';

    /**
     * Inicializa o cliente usando as constantes globais ou parâmetros customizados.
     */
    public function __construct(
        ?string $baseUrl = null,
        ?string $instance = null,
        ?string $apiKey = null,
        int $connectTimeout = 5,
        int $timeout = 10
    ) {
        $this->baseUrl        = rtrim((string)($baseUrl ?? ZAP_URL), '/');
        $this->instance       = (string)($instance ?? ZAP_INSTANCE);
        $this->apiKey         = (string)($apiKey ?? ZAP_API_KEY);
        $this->connectTimeout = $connectTimeout;
        $this->timeout        = $timeout;
    }

    /**
     * Normaliza números brasileiros removendo máscara/zeros à esquerda e garantindo DDI 55.
     */
    public static function normalizarTelefoneBR(?string $tel): string
    {
        $digits = ltrim((string)preg_replace('/\D/', '', (string)$tel), '0');
        if ($digits === '') {
            return '';
        }

        if (strlen($digits) <= 11) {
            return '55' . $digits;
        }

        return $digits;
    }

    /**
     * Extrai texto, telefone e sufixo de 8 dígitos de um payload de webhook (ignorando grupos).
     *
     * @return array{telefone: string, sufixo: string, texto: string}|null
     */
    public static function lerMensagemWebhook(string $jsonBruto): ?array
    {
        $dados = json_decode($jsonBruto, true);
        if (!is_array($dados)) {
            return null;
        }

        $remoteJid    = (string)($dados['data']['key']['remoteJid'] ?? '');
        $remoteJidAlt = (string)($dados['data']['key']['remoteJidAlt'] ?? '');

        if ($remoteJid === '' || strpos($remoteJid, '-') !== false || strpos($remoteJid, '@g.us') !== false) {
            return null;
        }

        $mensagem = (string)(
            $dados['data']['message']['conversation']
            ?? $dados['data']['message']['extendedTextMessage']['text']
            ?? $dados['data']['text']
            ?? ''
        );

        // Quando o WhatsApp usa @lid, o número real vem em remoteJidAlt (Baileys v7+/Evolution v2)
        $jidNumero = (str_ends_with($remoteJid, '@lid') && $remoteJidAlt !== '')
            ? $remoteJidAlt
            : $remoteJid;

        $telefone = (string)preg_replace('/\D/', '', explode('@', $jidNumero)[0]);
        if ($telefone === '') {
            return null;
        }

        return [
            'telefone' => $telefone,
            'sufixo'   => substr($telefone, -8),
            'texto'    => trim($mensagem),
        ];
    }

    /**
     * Indica se a API falhou por rede/timeout nesta requisição (circuit-breaker ativo).
     */
    public function estaIndisponivel(): bool
    {
        return $this->indisponivel;
    }

    /**
     * Retorna a descrição da última falha de comunicação, se houver.
     */
    public function ultimoErro(): string
    {
        return $this->ultimoErro;
    }

    /**
     * Envia mensagem de texto (tenta Evolution v2 primeiro e faz fallback para v1 em HTTP 400).
     */
    public function enviarTexto(?string $telefone, string $mensagem, int $delay = 1200): bool
    {
        $numero = self::normalizarTelefoneBR($telefone);
        if ($numero === '') {
            $this->ultimoErro = 'Telefone vazio ou inválido.';
            return false;
        }

        $url = "{$this->baseUrl}/message/sendText/{$this->instance}";
        $payloadV2 = [
            'number'      => $numero,
            'delay'       => $delay,
            'linkPreview' => false,
            'text'        => $mensagem,
        ];
        $payloadV1 = [
            'number'      => $numero,
            'options'     => [
                'delay'       => $delay,
                'presence'    => 'composing',
                'linkPreview' => false,
            ],
            'textMessage' => ['text' => $mensagem],
        ];

        [$ok] = $this->executarComFallback($url, $payloadV2, $payloadV1);
        return $ok;
    }

    /**
     * Envia mensagem com imagem pública HTTPS (tenta Evolution v2 primeiro e faz fallback para v1 em HTTP 400).
     */
    public function enviarImagem(?string $telefone, string $urlImagem, string $legenda = ''): bool
    {
        $numero = self::normalizarTelefoneBR($telefone);
        if ($numero === '' || trim($urlImagem) === '') {
            $this->ultimoErro = 'Telefone ou URL da imagem vazio.';
            return false;
        }

        $url = "{$this->baseUrl}/message/sendMedia/{$this->instance}";
        $payloadV2 = [
            'number'    => $numero,
            'mediatype' => 'image',
            'caption'   => $legenda,
            'media'     => $urlImagem,
        ];
        $payloadV1 = [
            'number'       => $numero,
            'mediaMessage' => [
                'mediatype' => 'image',
                'caption'   => $legenda,
                'media'     => $urlImagem,
            ],
        ];

        [$ok] = $this->executarComFallback($url, $payloadV2, $payloadV1);
        return $ok;
    }

    /**
     * Registra o webhook na Evolution API (tenta formato aninhado v2 e faz fallback para v1 em HTTP 400).
     *
     * @param string[] $eventos
     * @return array{0: bool, 1: int, 2: string} [sucesso, httpCode, resposta]
     */
    public function configurarWebhook(string $urlWebhook, array $eventos = ['MESSAGES_UPSERT']): array
    {
        $url = "{$this->baseUrl}/webhook/set/{$this->instance}";
        $payloadV2 = [
            'webhook' => [
                'enabled'  => true,
                'url'      => $urlWebhook,
                'byEvents' => false,
                'base64'   => false,
                'events'   => $eventos,
            ],
        ];
        $payloadV1 = [
            'enabled'           => true,
            'url'               => $urlWebhook,
            'webhook_by_events' => false,
            'events'            => $eventos,
        ];

        return $this->executarComFallback($url, $payloadV2, $payloadV1, false);
    }

    /**
     * Executa POST JSON com timeout seguro, fallback em HTTP 400 e circuit-breaker opcional.
     *
     * @return array{0: bool, 1: int, 2: string}
     */
    private function executarComFallback(
        string $url,
        array $payloadPrincipal,
        ?array $payloadFallback = null,
        bool $ativarCircuitBreaker = true
    ): array {
        if ($ativarCircuitBreaker && $this->indisponivel) {
            return [false, 0, $this->ultimoErro];
        }

        $this->ultimoErro = '';
        [$httpCode, $response, $errno, $curlErr] = $this->postJson($url, $payloadPrincipal);

        if ($httpCode === 400 && $payloadFallback !== null) {
            [$httpCode, $response, $errno, $curlErr] = $this->postJson($url, $payloadFallback);
        }

        $responseStr = (string)$response;

        if ($errno !== 0 || $httpCode === 0) {
            if ($ativarCircuitBreaker) {
                $this->indisponivel = true;
            }
            $this->ultimoErro = "API indisponível/timeout (cURL {$errno}): {$curlErr}";
            error_log("[WhatsApp] {$this->ultimoErro} em {$url}");
            return [false, $httpCode, $responseStr];
        }

        if ($httpCode !== 200 && $httpCode !== 201) {
            $resumo = substr($responseStr, 0, 300);
            $this->ultimoErro = "HTTP {$httpCode}: {$resumo}";
            error_log("[WhatsApp] {$this->ultimoErro} em {$url}");
            return [false, $httpCode, $responseStr];
        }

        return [true, $httpCode, $responseStr];
    }

    /**
     * Executa um POST JSON via cURL com timeouts curtos para evitar bloqueio do servidor web.
     *
     * @return array{0: int, 1: string|bool, 2: int, 3: string}
     */
    private function postJson(string $url, array $payload): array
    {
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, $this->connectTimeout);
        curl_setopt($ch, CURLOPT_TIMEOUT, $this->timeout);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'apikey: ' . $this->apiKey,
        ]);

        $response = curl_exec($ch);
        $errno    = curl_errno($ch);
        $curlErr  = curl_error($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        return [$httpCode, $response, $errno, $curlErr];
    }
}
