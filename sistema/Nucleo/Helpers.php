<?php

namespace sistema\Nucleo;

use Exception;

use sistema\Nucleo\Sessao;

class Helpers

{
//Arquivo de Funções

//Esta função retorna a saudação conforme a hora do dia. O fuso horário foi setado no arquivo php.ini
public static function validarSenha(string $senha):bool
{
    if(mb_strlen($senha) >= 6 && mb_strlen($senha)<=50){
        return true;
    }
    return false;
}
public static function gerarSenha(string $senha):string 
{
    return md5($senha);
}

public static function flash(): ?string
{
    $sessao = new Sessao();

    if($flash = $sessao->flash()){
        echo $flash;
    }
    return null;
}


public static function redirecionar(string $url = null):void{
    header("HTTP/1.1 302 Found");

    $local = ($url ? self::url($url) : self::url());

    header("Location: {$local} ");

    exit();
}

public static function saudacao(): string
{
    echo "Hoje é: ".self::dataAtual();
    echo ", agora são: ";
    echo $hora = date("H");
    echo "h:";
    echo date ("i")."m:";
    echo date ("s")."s";
    echo "<hr>";
    if ($hora >=0 AND $hora <=5){
        $saudacao = "Boa madrugrada!";
    }
    elseif ($hora >=6 AND $hora<=12){
        $saudacao = "Bom dia!";    
    }
    elseif ($hora >=13 AND $hora<=18){   
        $saudacao = "Boa tarde!";
    }
    else {
        $saudacao = "Boa noite!";
    }
    
    return $saudacao;
}

//Funcão para contar o tempo decorrido a partir de uma data de entrada
public static function contarTempo(string $data): string
{
    echo "Desde ";
    echo $data." ";
    $agora = strtotime(date("Y-m-d H:i:s"));
    $tempo = strtotime($data);
    $tempoDecorrido = $agora - $tempo;
    $segundos = $tempoDecorrido;
    $minutos = round($tempoDecorrido/60);
    $horas = round($tempoDecorrido/3600);
    $dias = round($tempoDecorrido/86400);
    $semanas = round($tempoDecorrido/604800);
    $meses = round($tempoDecorrido/2592000);
    $anos = round($tempoDecorrido/31536000);
    echo "até hoje, ";
    if ($segundos <= 60){
        return "passaram-se menos de 60 segundos";
    }
    elseif ($minutos <= 60){
        return $minutos == 1 ? "passou-se 1 minuto": "passaram-se ".$minutos." minutos";
    }
    elseif ($horas <= 24){
        return $horas == 1 ? "passou-se 1 hora": "passaram-se ".$horas."horas";
    }
    elseif ($dias <= 7){
        return $dias == 1 ? "passou-se 1 dia":"passaram-se ".$dias." dias";
    }
    elseif ($semanas <= 4){
        return $semanas == 1 ? "passou-se 1 semana ":"passaram-se ".$semanas." semanas";
    }
    elseif ($meses <= 12){
        return $meses == 1 ? "passou-se 1 mês":"passaram-se ".$meses." meses";
    }
    else
        return $anos == 1 ? "passou-se 1 ano":"passaram-se: ".$anos." anos ";
        
    echo "<hr>";
}
public static function contarIdade(string $data): int
{
    // Verifica se a data é válida antes de tentar criar o objeto DateTime
    if (empty($data)) {
        return 0;
    }
    
    try {
        $agora = new \DateTime();
        $data_alvo = new \DateTime($data);
        $diferenca = $data_alvo->diff($agora);

        // Retorna a diferença em anos
        return $diferenca->y;
    } catch (\Exception $e) {
        // Em caso de erro (formato de data inválido, etc.), retorna 0 ou lança a exceção
        return 0;
    }
}
/*
* Resume um texto
* @param string $texto para resumir
* @param int $limite
* @param string $continue opcional - o que deve ser exibido ao final do resumo 
* @return string texto resumido
*/
public static function resumirTexto(string $texto,int $limite,string $continue = "..."): string
{
 //
    $textoLimpo = trim(strip_tags($texto));
    if(mb_strlen($textoLimpo <= $limite)){
        return $textoLimpo;
    }
 
    $resumirTexto = mb_substr($textoLimpo, 0, mb_strrpos(mb_substr($textoLimpo,0,$limite),""));
 
    return $resumirTexto.$continue;
}

//Estas funcões formatam os valores para obter uma vírgula e um "." a cada três casas decimais
public static function formatarValor(float $valor = null):string {

    return number_format(($valor ? $valor: 0),2,",",".");
}
public static function formatarNumero(string $numero = null):string
{
    return number_format(($numero ? $numero: 0),0,",",".");
}
//Esta função valida um endereço de e-mail
public static function validarEmail(string $email): bool
{
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}
//Esta função valida um endereço de URL
public static function validarURL(string $url): bool
{
    return filter_var($url, FILTER_VALIDATE_URL);
}
//Esta função valida um endereço de URL
public static function validarURLComFiltro(string $url): bool
{
    if(mb_strlen($url)<10){
        return false;
    }
    if(!str_contains($url, ".")){
        return false;
    }
    if(str_contains($url, "http://") or str_contains($url, "https://")){
        return true;
    }
    return false;
    return filter_var($url, FILTER_VALIDATE_URL);
}
//Esta funcão busca informações no servidor e retorna para o usuário
public static function url(string $url = null): string
{
    $servidor = filter_input(INPUT_SERVER,'SERVER_NAME', FILTER_DEFAULT);
    // Abaixo temos um exemplo de um Se simplificado ($vairavel CONDIÇÃO ? CONDIÇÃO VERDADEIRA : CONDIÇÃO FALSA)
    $ambiente = ($servidor == "localhost" ? URL_DESENVOLVIMENTO : URL_PRODUCAO);

    return $ambiente.$url;
}

/*
 * Gera uma URL completa baseada na constante URL_BASE.
 * * @param string|null $url O complemento da rota (ex: 'post/123').
 * @return string A URL completa (ex: 'http://localhost/portal_terapia/post/123').

public static function url(string $url = null): string
{
    // A constante URL_BASE agora tem o caminho completo: "http://localhost/portal_terapia/"
    // Isso garante que os links sejam gerados corretamente, independentemente do subdiretório.
    $link = URL_BASE . $url;
    
    // Remove barras duplas, caso o $url comece com uma
    $link = str_replace('//', '/', $link);
    
    // Garante que o http:// ou https:// não seja afetado
    $link = str_replace('http:/', 'http://', $link);
    $link = str_replace('https:/', 'https://', $link);

    return $link;
}
*/
public static function localhost(): bool
{
    $servidor = filter_input(INPUT_SERVER,'SERVER_NAME', FILTER_DEFAULT);
    
    if($servidor == "localhost"){
        return true;
    }
    return false;
}
//Esta função retorna uma apresentação de data como aparece na barra de tarefas do Windows
public static function dataAtual():string
{
    $diaMes = date("d");
    $diaSemana = date("w");
    $mes = date("n") - 1;
    $ano = date("Y");

    $nomeDiasdaSemana = ["Domingo","Segunda-Feira","Terça-Feira","Quarta-Feira","Quinta-Feira","Sexta-Feira","Sabado"];

    $nomeMesesdoAno = ["JAN","FEV","MAR","ABR","MAI","JUN","JUL","AGO","SET","OUT","NOV","DEZ"];

    $dataFormatada = $nomeDiasdaSemana[$diaSemana].", ".$diaMes.$nomeMesesdoAno[$mes].$ano;

    return $dataFormatada;
}
//Esta função recebe em um Array todos letras acentuadas e as cornverte em um Array contendo a mesma sem acento 
public static function slug(string $string): string
{
    $mapa ["a"] = "ÅÁÃÀÂÄáãàâªäåÉÊÈĘĖĒËéêèęėēëÍÎÎÌÏĮĪíîìïįīÓÕÔÒºÖÖØŌóõôòºöœøōÚÜÙÛŪúüùûū˜ç!@#$%ˆ&*()_+≠–ºª•¶§∞¢£™¡<>}{?:≤≥÷//|.,/";
    $mapa ["b"] = "aaaaaaaaaaaaaeeeeeeeeeeeeeeiiiiiiiiiiiiioooooooooooooooooouuuuuuuuuuuc                                       ";
    $slug = strtr(utf8_decode($string), utf8_decode($mapa ["a"]),$mapa["b"]);
    //retirando os espaços..
    $slug = strip_tags(trim($slug));
    //substituindo os espaços por underline
    $slug = str_replace(" ","_",$slug);
    //substituindo múltiplos underlines por um só hífem
    $slug = str_replace(["_____","____","___","__","_"],"-",$slug);

    return utf8_decode($slug); 
}
public static function saudacaoSwitch(): string
{
    echo "DATA: ".self::dataAtual();
    echo ", HORA: ";
    echo $hora = date("H");
    echo "h:";
    echo date ("i")."m:";
    echo date ("s")."s";
    echo "<hr>";
    switch ($hora){
        case $hora >=0 AND $hora <=5;
            $saudacaoSwitch = "Boa Madrugada";
            break;
        case $hora >=6 AND $hora<=12;
            $saudacaoSwitch = "Boa Madrugada";
            break;
        case $hora >=13 AND $hora<=18;
            $saudacaoSwitch = "Boa Madrugada";
            break;
        default:
            $saudacaoSwitch = "Boa noite";
    }
    return $saudacaoSwitch;
}
public static function saudacaoMatch(): string
{
    echo "DATA: ".self::dataAtual();
    echo ", HORA: ";
    echo $hora = date("H");
    echo "h:";
    echo date ("i")."m:";
    echo date ("s")."s";
    echo "<hr>";
    $saudacaoMach = match($hora){
        "0","1","2","3","4","5" => "Boa madrugada",
        "6","7","8","9","10","11","12" => "Bom dia",
        "13","14","15","16","17","18" => "Boa tarde",
        default => "Boa noite"
    };
    return $saudacaoMach;
} 
public static function saudacaoMatch2(): string
{
    echo "DATA: ".self::dataAtual();
    echo ", HORA: ";
    echo $hora = date("H");
    echo "h:";
    echo date ("i")."m:";
    echo date ("s")."s";
    echo "<hr>";
    $saudacaoMach2 = match(true){
        $hora >= 0 AND $hora <= 5 => "Boa madrugada",
        $hora >= 6 AND $hora <= 12 => "Bom dia",
        $hora >= 13 AND $hora <= 18 => "Boa tarde",
        default => "Boa noite"
    };
    return $saudacaoMach2;
}
//Função completa para validar CPF
public static function limparNumero(string $numero):string 
{
return preg_replace( '/[^0-9]/is', '', $numero);
}
public static function validarCpf(string $cpf): bool
{   //Extrai somente números do CPF se digitado com pontos e -
    $cpf = self::limparNumero($cpf);
    //Verifica se foi informado o número de dígitos corretamente ou se é uma sequência de dígitos repetidos
    if (mb_strlen($cpf) != 11 or preg_match("/(\d)\1{10}/",$cpf)){
        throw new Exception("O CPF precisa ter 11 dígitos");    
    }
    //Faz o calculo para validar o CPF
    for ($t = 9; $t < 11; $t++){
        for ($d = 0, $c = 0; $c < $t; $c++) {
            $d += $cpf[$c] * (($t + 1) - $c);
        }
        $d = ((10 * $d) % 11) % 10;
        if ($cpf[$c] != $d){
            
            throw new Exception("CPF inválido");
        }
    }
    return true;
}

}