/**
 * Lógica de Salvamento de Tickers (AGORA)
 * Captura o evento de submissão do formulário #tickerForm e envia os dados via AJAX (Fetch API)
 * para o endpoint do controlador PHP, atualizando a tabela user_tickers.
 */

document.addEventListener('DOMContentLoaded', function() {
    const tickerForm = document.getElementById('tickerForm');

    if (tickerForm) {
        tickerForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const form = e.target;
            const submitButton = form.querySelector('button[type="submit"]');
            const feedback = document.getElementById('feedbackMessage');
            const messageText = document.getElementById('messageText');
            
            // Desabilita o botão e mostra um loading
            submitButton.disabled = true;
            submitButton.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span> Salvando...';
            
            feedback.classList.add('d-none'); // Esconde mensagens antigas

            // Coleta os dados do formulário
            const formData = new FormData(form);
            // URL de destino para o método salvar() do controlador
            // Assume que 'URL_ADMIN' é uma variável global definida no seu template PHP.
            const url = typeof URL_ADMIN !== 'undefined' ? `${URL_ADMIN}cotacoes/salvar` : '../cotacoes/salvar';

            // Envia a requisição via AJAX (Fetch API)
            fetch(url, {
                method: 'POST',
                body: formData 
            })
            .then(response => {
                // Verifica se a resposta HTTP é OK (200)
                if (!response.ok) {
                    return response.json().then(err => { throw err; });
                }
                return response.json();
            })
            .then(data => {
                // Trata sucesso
                messageText.textContent = data.message;
                feedback.classList.remove('alert-danger', 'd-none');
                feedback.classList.add('alert-success');

                // Atualiza os valores dos campos (limpeza de espaços/uppercase)
                form.querySelectorAll('input[name="tickers[]"]').forEach(input => {
                    input.value = input.value.toUpperCase().trim();
                });
            })
            .catch(error => {
                // Trata erro
                console.error('Erro na submissão:', error);
                const errorMessage = error.message || "Ocorreu um erro desconhecido ao tentar salvar a lista.";
                
                messageText.textContent = errorMessage;
                feedback.classList.remove('alert-success', 'd-none');
                feedback.classList.add('alert-danger');
            })
            .finally(() => {
                // Restaura o botão
                submitButton.disabled = false;
                submitButton.innerHTML = '<i class="fas fa-save me-2"></i> Salvar Lista de Tickers';
            });
        });
    }
});