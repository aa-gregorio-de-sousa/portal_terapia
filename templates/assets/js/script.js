alert ("A pessoa mais importante que existe é você");

$(document).ready(function() {
    $("#busca").keyup(function () {
      var busca = $(this).val();
      if (busca !== "") {
          $.ajax({
              // Note que o atributo data-url-busca está na tag <form> em topo.html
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
          // CORRIGIDO: O nome da div de resultado estava incorreto ('buscaRsultado') 
          // e o valor do CSS também estava incorreto ('nome' em vez de 'none').
          $('#buscaResultado').css('display', 'none');
      }
    });
  });