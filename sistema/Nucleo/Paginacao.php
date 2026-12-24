<?php

namespace sistema\Nucleo;

/**
 * Classe de Paginação Tática
 * Responsável por gerir limites, offsets e gerar links inteligentes que preservam filtros.
 */
class Paginacao
{
    private $link;
    private $pagina;
    private $limite;
    private $offset;
    private $registros;
    private $paginas;

    public function __construct(string $link, int $registros, int $limite, ?int $paginaAtual = null)
    {
        $this->link = $link;
        $this->registros = $registros;
        $this->limite = $limite;
        $this->paginas = (int) ceil($this->registros / $this->limite);
        
        if ($this->paginas < 1) {
            $this->paginas = 1;
        }

        // Define a página atual (Prioridade para o parâmetro, Fallback para GET)
        $this->pagina = $paginaAtual ?? (filter_input(INPUT_GET, 'pagina', FILTER_VALIDATE_INT) ?? 1);
        
        if ($this->pagina > $this->paginas) { $this->pagina = $this->paginas; }
        if ($this->pagina < 1) { $this->pagina = 1; }

        $this->offset = ($this->pagina - 1) * $this->limite;
    }

    public function getLimite(): int { return $this->limite; }
    public function getOffset(): int { return $this->offset; }

    /**
     * Gera os links HTML da paginação preservando todos os parâmetros da URL (GET)
     */
    public function getLinks(): string
    {
        if ($this->paginas <= 1) {
            return '';
        }

        // 🎯 INTELIGÊNCIA DE URL: Captura filtros como mes, ano, paciente_id, etc.
        $query = $_GET;
        unset($query['pagina']); // Remove apenas a página para evitar duplicados
        
        $queryString = http_build_query($query);
        $prefixo = $queryString ? '?' . $queryString . '&' : '?';
        $urlFinal = $this->link . $prefixo;

        $html = '<ul class="pagination pagination-sm justify-content-center m-0">';
        
        // Link Primeira
        $html .= $this->renderItem('Primeira', $urlFinal . 'pagina=1', $this->pagina == 1);

        // Link Anterior
        $html .= $this->renderItem('<i class="fas fa-chevron-left"></i>', $urlFinal . 'pagina=' . ($this->pagina - 1), $this->pagina == 1);

        // Links Numéricos (Range de 2 links para cada lado)
        $range = 2;
        for ($i = ($this->pagina - $range); $i <= ($this->pagina + $range); $i++) {
            if ($i >= 1 && $i <= $this->paginas) {
                $html .= $this->renderItem($i, $urlFinal . 'pagina=' . $i, false, $this->pagina == $i);
            }
        }

        // Link Próximo
        $html .= $this->renderItem('<i class="fas fa-chevron-right"></i>', $urlFinal . 'pagina=' . ($this->pagina + 1), $this->pagina == $this->paginas);

        // Link Última
        $html .= $this->renderItem('Última', $urlFinal . 'pagina=' . $this->paginas, $this->pagina == $this->paginas);

        $html .= '</ul>';
        return $html;
    }

    /**
     * Auxiliar para renderizar os itens da lista HTML
     */
    private function renderItem($texto, $url, $disabled = false, $active = false): string
    {
        $class = 'page-item' . ($disabled ? ' disabled' : '') . ($active ? ' active' : '');
        return '<li class="' . $class . '"><a class="page-link shadow-sm" href="' . ($disabled ? '#' : $url) . '">' . $texto . '</a></li>';
    }
}