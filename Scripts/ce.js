"use strict";

const filtros = document.querySelector("#filtros");
const buscador = document.querySelector("#buscar-grupo");
const filas = [...document.querySelectorAll("#grupos tr[data-buscar]")];
const sinResultados = document.querySelector("#sin-resultados");
const conteoGrupos = document.querySelector("#conteo-grupos");
const grupoDialog = document.querySelector("#grupo-dialog");
const grupoForm = document.querySelector("#grupo-form");
const grupoCampos = grupoForm.elements;
const bajaDialog = document.querySelector("#eliminar-dialog");
const bajaForm = document.querySelector("#eliminar-form");
const camposLote = document.querySelector("#lote-campos");
const preview = document.querySelector("#preview-grupos");
const confirmarBaja = document.querySelector("#confirmar-baja");

filtros.addEventListener("change", () => filtros.requestSubmit());

function normalizar(texto) {
  return texto.normalize("NFD").replace(/\p{Diacritic}/gu, "").toLowerCase();
}

buscador.addEventListener("input", () => {
  const filtro = normalizar(buscador.value.trim());
  let visibles = 0;
  for (const fila of filas) {
    fila.hidden = !normalizar(fila.dataset.buscar).includes(filtro);
    if (!fila.hidden) visibles++;
  }
  sinResultados.hidden = visibles > 0;
  conteoGrupos.textContent = "Mostrando " + visibles + " de " + filas.length + " grupos";
});

function actualizarLote() {
  const activo = grupoCampos.evento.value === "CrearGrupo" && grupoCampos.multiple.checked;
  camposLote.disabled = !activo;
  camposLote.hidden = !activo;
  preview.hidden = true;

  const nombre = grupoCampos.descripcion.value.trim();
  const cantidad = grupoCampos.cantidad.valueAsNumber;
  const inicio = grupoCampos.indice.valueAsNumber;
  if (!activo || !nombre || !grupoCampos.cantidad.checkValidity() || !grupoCampos.indice.checkValidity()) return;

  const nombres = Array.from({ length: Math.min(cantidad, 3) }, (_, indice) => nombre + " " + (inicio + indice));
  const ultimo = cantidad > 3 ? " … hasta " + nombre + " " + (inicio + cantidad - 1) : "";
  preview.textContent = "Se crearán: " + nombres.join(", ") + ultimo;
  preview.hidden = false;
}

function validarFechas() {
  const cierre = grupoCampos.horfin;
  const fueraDeOrden = !cierre.disabled && cierre.value && cierre.value <= grupoCampos.horini.value;
  cierre.setCustomValidity(fueraDeOrden ? "El cierre debe ser posterior a la apertura." : "");
}

function abrirGrupo(grupo = null) {
  grupoForm.reset();
  const editando = grupo !== null;
  document.querySelector("#grupo-titulo").textContent = editando ? "Editar grupo" : "Nuevo grupo";
  document.querySelector("#guardar-grupo").textContent = editando ? "Guardar cambios" : "Crear grupo";
  grupoCampos.evento.value = editando ? "ModificarGrupo" : "CrearGrupo";
  grupoCampos.horfin.disabled = !editando;
  grupoCampos.duracion.disabled = editando;
  document.querySelector("#duracion-campo").hidden = editando;
  document.querySelector("#cierre-campo").hidden = !editando;
  document.querySelector("#lote").hidden = editando;
  grupoCampos.multiple.disabled = editando;

  if (editando) {
    grupoCampos.codgru.value = grupo.id;
    grupoCampos.descripcion.value = grupo.descripcion;
    grupoCampos.tipo.value = grupo.tipo;
    grupoCampos.horini.value = grupo.inicio;
    grupoCampos.horfin.value = grupo.fin;
    grupoCampos.flgact.checked = Boolean(grupo.activo);
  }
  grupoCampos.descripcion.setCustomValidity("");
  validarFechas();
  actualizarLote();
  grupoDialog.showModal();
}

document.querySelector("#nuevo-grupo").addEventListener("click", () => abrirGrupo());
for (const boton of document.querySelectorAll("[data-editar]")) {
  boton.addEventListener("click", () => abrirGrupo(JSON.parse(boton.dataset.editar)));
}

for (const boton of document.querySelectorAll("[data-eliminar]")) {
  boton.addEventListener("click", () => {
    const grupo = JSON.parse(boton.dataset.eliminar);
    const mensaje = document.querySelector("#eliminar-mensaje");
    bajaForm.elements.codgru.value = grupo.id;
    if (grupo.asignados > 0) {
      mensaje.textContent = "«" + grupo.descripcion + "» tiene " + grupo.asignados + " alumnos asignados. Solo se pueden eliminar grupos vacíos.";
      confirmarBaja.hidden = true;
      confirmarBaja.disabled = true;
    } else {
      mensaje.textContent = "¿Deseas eliminar «" + grupo.descripcion + "»?";
      confirmarBaja.hidden = false;
      confirmarBaja.disabled = false;
    }
    bajaDialog.showModal();
  });
}

grupoForm.addEventListener("input", ({ target }) => {
  if (target === grupoCampos.descripcion) {
    target.setCustomValidity(target.value.trim() ? "" : "Escribe una descripción.");
  }
  validarFechas();
  actualizarLote();
});

for (const boton of document.querySelectorAll("[data-cerrar]")) {
  boton.addEventListener("click", () => boton.closest("dialog").close());
}

for (const formulario of [grupoForm, bajaForm]) {
  formulario.addEventListener("submit", () => {
    formulario.querySelector("button[type=submit]").disabled = true;
  });
}
window.addEventListener("pageshow", ({ persisted }) => {
  if (persisted) {
    document.querySelector("#guardar-grupo").disabled = false;
    confirmarBaja.disabled = confirmarBaja.hidden;
  }
});

