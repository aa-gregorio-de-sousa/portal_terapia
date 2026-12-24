//POP-UP descomentar para ativar
//alert ("TEXTO A SER EXIBIDO NO POO-UP");

// A $( document ).ready() block.
$(document).ready(function() {
  $("#busca").keyup(function () {
    var busca = $(this).val();
    if (busca !=="") {
        $.ajax({
            url: $('form').attr('data-url-busca'),
            method: 'POST',
            data: {
                busca: busca
            },
            success: function (data){
                $('#buscaResultado').html(data);
            }
        });
    } else {
        $('#buscaRsultado').css('display','nome');
    }
  });
});