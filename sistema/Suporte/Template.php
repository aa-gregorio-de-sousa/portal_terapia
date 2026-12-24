<?php 

namespace sistema\Suporte;

use Twig\Lexer;
use sistema\Nucleo\Helpers;
use sistema\Controlador\Usuario\UsuarioControlador;
//use sistema\Controlador\UsuarioControlador;

class Template 
{
    private \Twig\Environment $twig;

    Public function __construct(string $diretorio)
    {
        $loader = new \Twig\Loader\FilesystemLoader($diretorio);
        
        // Caminho secundário: Crucial para o Site e Usuário encontrarem os layouts do Admin
        $loader->addPath(__DIR__ . '/../../templates/admin/views');
        
        $this->twig =new \Twig\Environment($loader);

        $lexer = new Lexer($this->twig, array
        ($this->helpers()));

        $this->twig->setLexer($lexer);

    }

    Public function renderizar(string $view, array $dados)
    {
        return $this->twig->render($view, $dados);
    }
    
    private function helpers():void
    {
        array
        (
            $this->twig->addFunction(
                new \Twig\TwigFunction("url",function(string $url = null)
                {
                   return Helpers::url($url); 
                })
            ),
            $this->twig->addFunction(
                new \Twig\TwigFunction("saudacao",function()
                {
                   return Helpers::saudacao(); 
                })
            ),
            $this->twig->addFunction(
                new \Twig\TwigFunction("resumirTexto", function (string $texto,int $limite)
                {
                   return Helpers::resumirTexto($texto, $limite); 
                })
            ),
            $this->twig->addFunction(
                new \Twig\TwigFunction("contarTempo", function (string $data)
                {
                   return Helpers::contarTempo($data); 
                })
            ),
            $this->twig->addFunction(
                new \Twig\TwigFunction("formatarValor", function (float $valor = null)
                {
                   return Helpers::formatarValor($valor); 
                })
            ),
            $this->twig->addFunction(
                new \Twig\TwigFunction("formatarNumero", function (string $numero = null)
                {
                   return Helpers::formatarNumero($numero); 
                })
            ),
            $this->twig->addFunction(
                new \Twig\TwigFunction("validarEmail", function (string $email)
                {
                   return Helpers::validarEmail($email); 
                })
            ),
            $this->twig->addFunction(
                new \Twig\TwigFunction("validarURL", function (string $url)
                {
                   return Helpers::validarURL($url); 
                })
            ),
            $this->twig->addFunction(
                new \Twig\TwigFunction('flash', function ()
                {
                   return Helpers::flash(); 
                })
            ),
           
            $this->twig->addFunction(
                new \Twig\TwigFunction('usuario', function ()
                {
                   return UsuarioControlador::usuario(); 
                })
            )
        
        );
    }
}
?>