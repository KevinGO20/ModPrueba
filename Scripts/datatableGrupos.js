var datatableGrupos = (function () {
  let table;
  return {
    init: function () {
      var oTable = $("#tablaGrupos").DataTable({
        sDom:
          "<'DTTT_container'Tf>" +
          "lt" +
          "<'DTTTFooter'<'DTTTInfo'i><'DTTTPag'p>>",
        autoWidth: false,
        ordering: false,
        aLengthMenu: [[-1], ["Todos"]],
        bLengthChange: false,
        processing: true,
        iDisplayLength: 0,
        ajax: {
          url: "eveGM.php",
          type: "GET",
          error: function (error) {
            displayCustomErrors(error);
          },
          beforeSend: function () {
            bloquearTabla();
          },
          data: function (d) {
            d.evento = "getGrupos";
            d.codfac = $("#cb-facultades").val();
            d.codper = $("#cb-periodos").val();
          },
          complete: function (data) {
            desbloquearTabla();
          },
          dataSrc: "data",
        },
        language: {
          search: "",
          processing: "Cargando grupos...",
          sLengthMenu: "_MENU_",
          oPaginate: {
            sPrevious: "Prev",
            sNext: "Next",
          },
        },
        oTableTools: {
          aButtons: [
            {
              sExtends: "text",
              sButtonText: "Agregar nuevo grupo",
              fnClick: function () {
                if (!$("#cb-facultades").val() || !$("#cb-periodos").val()) {
                  alert("Seleccione facultad y periodo");
                  return;
                }
                $("#m-nuevo").modal("show");
              },
              fnInit: function (nButton, oConfig) {
                $(nButton).css("margin-right", "10px");
                $(nButton).addClass("btn btn-addGrupo")

              },
            },
            {
              sExtends: "text",
              sButtonText:
                '<i class="fa fa-file-excel-o"></i> Reporte no matriculados',
              fnInit: function (nButton, oConfig) {
                $(nButton).addClass("btn btn-success btn-noMatriculados");
                $(nButton).css("margin-right", "10px");
                $(nButton).css("color", "white");
              },
            },
            {
              sExtends: "text",
              sButtonText:
                '<i class="fa fa-file-excel-o "></i> Reporte general',
              fnInit: function (nButton, oConfig) {
                $(nButton).addClass(
                  "btn btn-primary text-truncate btn-general"
                );
                $(nButton).css("margin-right", "10px");
                $(nButton).css("color", "white");
              },
            },
            {
              sExtends: "text",
              sButtonText:
                '<i class="fa fa-refresh" aria-hidden="true"></i> Actualizar tabla',

              fnClick: function (nButton, oConfig, oFlash) {
                let boton = $(nButton);
                let icono = boton.find("i");

                if (boton.hasClass("disabled")) {
                  return;
                }

                boton.addClass("disabled");
                icono.addClass("fa-spin");

                $("#tablaGrupos")
                  .DataTable()
                  .ajax.reload(function () {
                    icono.removeClass("fa-spin");
                    boton.removeClass("disabled");
                  }, false);
              },

              fnInit: function (nButton, oConfig) {
                $(nButton).addClass("btn btn-info btn-refresh");
                $(nButton).css("margin-right", "10px");
                $(nButton).css("color", "white");

              },
            },
          ],
        },
       aoColumns: [
          {
            data: "c_descri",
            name: "c_descri",

            searchable: true,
            width: "10%",
            className: "text-center",
          },
          {
            data: "f_horini_desc",
            name: "f_horini_desc",
            searchable: true,
            width: "10%",
            className: "text-center",
          },
          {
            data: "f_horfin_desc",
            name: "f_horfin_desc",
            searchable: true,
            width: "10%",
            className: "text-center",
          },
          {
            data: "c_flgact",
            name: "c_flgact",
            searchable: false,
            width: "10%",
            className: "text-center",
          },
          {
            data: "can_matriculados",
            name: "can_matriculados",
            searchable: true,
            width: "10%",
            className: "text-center",
          },
          {
            data: "can_por_matricularse",
            name: "can_por_matricularse",
            searchable: true,
            width: "10%",
            className: "text-center",
          },
          {
            data: "n_numres_desc",
            name: "n_numres_desc",
            searchable: true,
            width: "10%",
            className: "text-center",
          },
          { name: "OPCIONES", width: "10%", className: "text-center" },
        ],
        columnDefs: [
          {
            targets: 3,
            render: function (data, type, full, meta) {
              if (data == 0) {
                return ` <div class="form-check form-switch ">
                <input class="form-check-input" type="checkbox" role="switch" disabled>
                </div>`;
              } else {
                return `<div class="form-check form-switch ">
                <input class="form-check-input" type="checkbox" role="switch" checked disabled>
                </div>`;
              }
            },
          },
          {
            targets: -1,
            render: function (data, type, full, meta) {
              return `
              <div class="d-flex gap-2">
                  <button type="button" class="btn btn-warning text-white btn-modificar" title="Modificar" 
                  data-codgru="${full.n_codgru}">
                    <i class="fa fa-pencil-square-o" aria-hidden="true"></i>
                  </button>
                  <button type="button"
                          class="btn btn-primary btn-imprimir"
                          title="Imprimir"
                          data-codgru="${full.n_codgru}">
                    <i class="fa fa-print" aria-hidden="true"></i>
                  </button>
                  <button type="button" class="btn btn-danger text-white btn-eliminar" title="Eliminar"
                  data-codgru="${full.n_codgru}">
                  <i class="fa fa-trash-o" aria-hidden="true"></i>
                  </button>
                </div>
                `;
            },
          },
        ],
        footerCallback: function (row, data, start, end, display) {
          let api = this.api();
          let totalPorMatricular = 0;
        
          data.forEach(function (item) {
            totalPorMatricular += parseInt(item.can_por_matricularse) || 0;
          });
        
          let total = 0;
        
          if (data.length > 0) {
            total = parseInt(data[0].can_total) || 0;
          }
          $(api.column(2).footer()).html("Cantidad de Alumnos:");
          $(api.column(3).footer()).html(totalPorMatricular);
          $(api.column(4).footer()).html("Total de Alumnos Matriculados:")
          $(api.column(5).footer()).html(total);
        },
      });
    }
  }
  ;
})();
