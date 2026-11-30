$(document).ready(function () {
  let dtGrupos = datatableGrupos.init();
  window.listarGrupos = () => {
    cbFacultades = $("#cb-facultades").val();
    cbPeriodo = $("#cb-periodos").val();

    dtGrupos.ajax.reload();
    
  }
});