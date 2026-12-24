alert ("Este pop-up está no arquivo templates/assets/js/script.js chamado no arquivo templates/site/views/base.html");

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