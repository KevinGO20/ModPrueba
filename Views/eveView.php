<?php

$h = static fn (string|int $value): string => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$periodoVisible = substr($periodo, 0, 4) . '-' . substr($periodo, 4);
$parametros = http_build_query(['facultad' => $facultad, 'periodo' => $periodo]);
$totalAsignados = array_sum(array_column($grupos, 'asignados'));
$totalMatriculados = array_sum(array_column($grupos, 'matriculados'));
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Grupos de matrícula</title>
    <link rel="stylesheet" href="Views/styles.css">
    <script src="Scripts/ce.js" defer></script>
</head>
<body>
    <div class="shell ruta">Matrícula / Gestión de grupos</div>
    <main class="shell espacio-trabajo">
        <header class="titulo-modulo">
            <h1>Grupo de Matrícula</h1>
            <span class="demo-label">Datos ficticios</span>
        </header>

        <section class="widget widget-filtros" aria-labelledby="titulo-filtros">
            <h2 class="widget-titulo" id="titulo-filtros">Filtros</h2>
            <form class="filtros" id="filtros" method="get" action="eveGM.php">
                <label class="solo-lector" for="cb-facultades">Facultad</label>
                <select id="cb-facultades" name="codfac">
                    <?php foreach ($facultades as $codigo => $nombre): ?>
                        <option value="<?= $h($codigo) ?>" <?= $codigo === $facultad ? 'selected' : '' ?>><?= $h($codigo . ' · ' . $nombre) ?></option>
                    <?php endforeach ?>
                </select>
                <label class="solo-lector" for="cb-periodos">Periodo</label>
                <select id="cb-periodos" name="codper">
                    <option value="<?= $h($periodo) ?>"><?= $h($periodoVisible) ?></option>
                </select>
                <div class="filtros-acciones">
                    <a class="button warning" id="btn-borrar-filtros" href="eveGM.php">Restablecer filtros</a>
                    <noscript><button class="button">Ver grupos</button></noscript>
                </div>
            </form>
        </section>

        <?php if ($aviso !== null): ?>
            <p class="aviso <?= $aviso['ok'] ? 'exito' : 'error' ?>" role="<?= $aviso['ok'] ? 'status' : 'alert' ?>"><?= $h($aviso['mensaje']) ?></p>
        <?php endif ?>

        <section class="widget widget-resultados" aria-labelledby="titulo-lista">
            <h2 class="widget-titulo" id="titulo-lista">Resultados <span class="solo-lector">· Grupos de <?= $h($facultad) ?></span></h2>
            <div class="widget-contenido">
                <div class="barra-resultados">
                    <div class="busqueda">
                        <label class="solo-lector" for="buscar-grupo">Buscar grupo</label>
                        <input type="search" id="buscar-grupo" placeholder="Buscar grupo">
                    </div>
                    <div class="reportes">
                        <button type="button" class="button" id="nuevo-grupo">Agregar nuevo grupo</button>
                        <a class="button success" href="Excel/NoMatriculadosExcel.php?<?= $h($parametros) ?>">Reporte no matriculados</a>
                        <a class="button primary" href="Excel/ReporteGeneralExcel.php?<?= $h($parametros) ?>">Reporte general</a>
                    </div>
                </div>
                <div class="table-scroll" tabindex="0" aria-label="Tabla de grupos">
                    <table id="tablaGrupos">
                        <thead>
                            <tr>
                                <th scope="col">Descripción</th>
                                <th scope="col">Fecha inicio</th>
                                <th scope="col">Fecha final</th>
                                <th scope="col">Activo</th>
                                <th scope="col">N.º alumnos</th>
                                <th scope="col">N.º por matricularse</th>
                                <th scope="col">Tipo</th>
                                <th scope="col">Opciones</th>
                            </tr>
                        </thead>
                        <tbody id="grupos">
                            <?php foreach ($grupos as $grupo): ?>
                                <?php
                                $tipo = $tipos[$grupo['tipo']];
                                $nombre = $grupo['descripcion'];
                                $id = $grupo['id'];
                                $json = json_encode($grupo, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
                                ?>
                                <tr data-buscar="<?= $h($nombre . ' ' . $tipo . ' ' . $id) ?>">
                                    <td class="grupo"><?= $h($nombre) ?></td>
                                    <td class="fecha"><?= $h(EveBiz::fechaVisible($grupo['inicio'])) ?></td>
                                    <td class="fecha"><?= $h(EveBiz::fechaVisible($grupo['fin'])) ?></td>
                                    <td><span class="estado <?= $grupo['activo'] ? 'activo' : '' ?>"><span class="solo-lector"><?= $grupo['activo'] ? 'Activo' : 'Inactivo' ?></span></span></td>
                                    <td class="numero"><?= $h($grupo['asignados']) ?></td>
                                    <td class="numero"><?= $h($grupo['pendientes']) ?></td>
                                    <td><?= $h($tipo) ?></td>
                                    <td>
                                        <div class="acciones">
                                            <button class="button warning" type="button" data-editar="<?= $h($json) ?>" aria-label="<?= $h('Editar ' . $nombre) ?>">Editar</button>
                                            <a class="button primary" href="Excel/GrupoExcel.php?<?= $h($parametros . '&codgrupo=' . $id) ?>" aria-label="<?= $h('Descargar Excel de ' . $nombre) ?>">Excel</a>
                                            <button class="button danger" type="button" data-eliminar="<?= $h($json) ?>" aria-label="<?= $h('Eliminar ' . $nombre) ?>">Eliminar</button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach ?>
                            <tr id="sin-resultados" <?= count($grupos) > 0 ? 'hidden' : '' ?>><td colspan="8">No hay datos en la tabla</td></tr>
                        </tbody>
                    </table>
                </div>
                <div class="pie-resultados">
                    <?php $cantidadGrupos = count($grupos); ?>
                    <p id="conteo-grupos" aria-live="polite">Mostrando <?= $cantidadGrupos ?> de <?= $cantidadGrupos ?> grupos</p>
                    <p>Asignados <strong><?= $totalAsignados ?></strong> · Matriculados <strong><?= $totalMatriculados ?></strong> · Por matricularse <strong><?= $totalAsignados - $totalMatriculados ?></strong></p>
                </div>
            </div>
        </section>
    </main>

    <dialog id="grupo-dialog" aria-labelledby="grupo-titulo">
        <form method="post" action="eveGM.php" id="grupo-form">
            <div class="dialog-heading"><h2 id="grupo-titulo">Nuevo grupo</h2><button class="cerrar" type="button" data-cerrar aria-label="Cerrar">×</button></div>
            <div class="dialog-body">
                <input type="hidden" name="evento" value="CrearGrupo">
                <input type="hidden" name="codfac" value="<?= $h($facultad) ?>">
                <input type="hidden" name="codper" value="<?= $h($periodo) ?>">
                <input type="hidden" name="codgru" value="">
                <input type="hidden" name="csrf" value="<?= $h($token) ?>">
                <input type="hidden" name="retorno" value="1">

                <label for="descripcion">Descripción
                    <input type="text" id="descripcion" name="descripcion" maxlength="100" required autofocus>
                </label>
                <div class="form-grid">
                    <label for="tipo-grupo">Tipo
                        <select id="tipo-grupo" name="tipo" required>
                            <?php foreach ($tipos as $codigo => $tipo): ?>
                                <option value="<?= $h($codigo) ?>"><?= $h($tipo) ?></option>
                            <?php endforeach ?>
                        </select>
                    </label>
                    <label for="apertura">Apertura
                        <input type="datetime-local" id="apertura" name="horini" min="2000-01-01T00:00" max="2099-12-31T23:59" value="<?= $h((new DateTimeImmutable('tomorrow 09:00'))->format('Y-m-d\TH:i')) ?>" required>
                    </label>
                    <label for="cierre" id="cierre-campo" hidden>Cierre
                        <input type="datetime-local" id="cierre" name="horfin" min="2000-01-01T00:00" max="2099-12-31T23:59" disabled required>
                    </label>
                    <label for="duracion" id="duracion-campo">Duración (minutos)
                        <input type="number" id="duracion" name="duracion" min="1" max="43200" value="60" required>
                    </label>
                </div>
                <label class="checkbox" for="estado-grupo"><input type="checkbox" id="estado-grupo" name="flgact" value="1"> Grupo activo</label>
                <div id="lote">
                    <label class="checkbox" for="multiple"><input type="checkbox" id="multiple" name="multiple" value="1"> Crear varios grupos</label>
                    <fieldset id="lote-campos" class="form-grid lote-campos" disabled hidden>
                        <legend>Numeración y horarios</legend>
                        <label for="cantidad">Cantidad
                            <input type="number" id="cantidad" name="cantidad" min="1" max="100" value="3" required>
                        </label>
                        <label for="indice">Número inicial
                            <input type="number" id="indice" name="indice" min="0" max="9999" value="1" required>
                        </label>
                        <label for="intervalo">Entre aperturas (min)
                            <input type="number" id="intervalo" name="intervalo" min="1" max="43200" value="60" required>
                        </label>
                    </fieldset>
                    <p id="preview-grupos" class="preview" aria-live="polite" hidden></p>
                </div>
            </div>
            <div class="dialog-footer"><button type="button" class="button" data-cerrar>Cancelar</button><button type="submit" class="button primary" id="guardar-grupo">Crear grupo</button></div>
        </form>
    </dialog>

    <dialog id="eliminar-dialog" aria-labelledby="eliminar-titulo">
        <form method="post" action="eveGM.php" id="eliminar-form">
            <div class="dialog-heading"><h2 id="eliminar-titulo">Eliminar grupo</h2><button class="cerrar" type="button" data-cerrar aria-label="Cerrar">×</button></div>
            <div class="dialog-body">
                <input type="hidden" name="evento" value="EliminarGrupo">
                <input type="hidden" name="codfac" value="<?= $h($facultad) ?>">
                <input type="hidden" name="codper" value="<?= $h($periodo) ?>">
                <input type="hidden" name="codgru" value="">
                <input type="hidden" name="csrf" value="<?= $h($token) ?>">
                <input type="hidden" name="retorno" value="1">
                <p id="eliminar-mensaje"></p>
            </div>
            <div class="dialog-footer"><button type="button" class="button" data-cerrar>Cancelar</button><button type="submit" class="button danger" id="confirmar-baja">Eliminar grupo</button></div>
        </form>
    </dialog>
</body>
</html>

