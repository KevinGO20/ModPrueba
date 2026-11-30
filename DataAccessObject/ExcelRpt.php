<?php

declare(strict_types=1);

require_once __DIR__ . '/GrupoDao.php';

final class ExcelRpt
{
    private const NOMBRES = [
        'Adriana', 'Alejandro', 'Ana Lucía', 'Andrés', 'Camila', 'Diego', 'Elena', 'Gabriel',
        'Isabel', 'Joaquín', 'Lucía', 'Mateo', 'Micaela', 'Nicolás', 'Renata', 'Sebastián',
    ];
    private const APELLIDOS = [
        'Aguilar', 'Alarcón', 'Arias', 'Benavides', 'Cabrera', 'Campos', 'Cárdenas', 'Castro',
        'Chávez', 'Delgado', 'Espinoza', 'Flores', 'Fuentes', 'García', 'Herrera', 'Huamán',
        'López', 'Mendoza', 'Morales', 'Navarro', 'Ortiz', 'Paredes', 'Quispe', 'Ramírez', 'Rojas',
    ];

    public static function servir(string $reporte): void
    {
        header('Cache-Control: no-store');
        header('X-Content-Type-Options: nosniff');
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        if (!in_array($method, ['GET', 'HEAD'], true)) {
            header('Allow: GET, HEAD');
            self::error(405, 'Método no permitido.');
            return;
        }

        $facultad = $_GET['facultad'] ?? '';
        $periodo = $_GET['periodo'] ?? '';
        if (!is_string($facultad) || !isset(GrupoDao::FACULTADES[$facultad]) || $periodo !== GrupoDao::PERIODO) {
            self::error(400, 'Selecciona una facultad y un periodo válidos.');
            return;
        }

        $archivo = null;
        try {
            $dao = new GrupoDao();
            $grupo = null;
            if ($reporte === 'grupo') {
                $id = filter_var($_GET['codgrupo'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                $grupo = $id === false ? null : $dao->getGrupo($facultad, $periodo, $id);
                if ($grupo === null) {
                    self::error(404, 'El grupo solicitado no existe en la facultad y el periodo seleccionados.');
                    return;
                }
            }

            $grupos = $grupo === null ? $dao->getGrupos($facultad, $periodo) : [$grupo];
            $titulo = match ($reporte) {
                'general' => 'Reporte general de alumnos',
                'no-matriculados' => 'Reporte de alumnos no matriculados',
                'grupo' => 'Reporte de alumnos por grupo',
            };
            $filas = self::filas($grupos, $reporte);
            $cabeceras = ['N.º', 'Código de alumno', 'Especialidad', 'Nombre completo', 'Grupo', 'Apertura', 'Cierre', 'Promedio'];
            if ($reporte === 'general') {
                $cabeceras[] = 'Créditos autorizados';
            }
            $cabeceras[] = 'Matriculado';
            if ($reporte === 'no-matriculados') {
                $cabeceras[] = 'Trica';
            }
            $metadata = [
                [$titulo],
                ['Datos ficticios de demostración'],
                ['Facultad', $facultad . ' · ' . GrupoDao::FACULTADES[$facultad], 'Periodo', substr($periodo, 0, 4) . '-' . substr($periodo, 4)],
                $grupo === null ? ['Alumnos', count($filas)] : ['Grupo', $grupo['descripcion'], 'Alumnos', count($filas)],
                $cabeceras,
            ];

            $archivo = tempnam(sys_get_temp_dir(), 'matricula-xlsx-');
            if ($archivo === false) {
                throw new RuntimeException('No se pudo crear el archivo temporal del reporte.');
            }
            self::escribirXlsx($archivo, [...$metadata, ...$filas], count($cabeceras));
            $nombre = 'muestra-' . $reporte . '-' . $facultad . '-' . $periodo;
            if ($grupo !== null) {
                $nombre .= '-' . $grupo['id'];
            }
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment; filename="' . $nombre . '.xlsx"');
            header('Content-Length: ' . filesize($archivo));
            if ($method === 'GET') {
                readfile($archivo);
            }
        } catch (Throwable $error) {
            error_log($error->__toString());
            if (!headers_sent()) {
                self::error(500, 'No se pudo generar el Excel. Comprueba que la extensión zip de PHP esté habilitada.');
            }
        } finally {
            if (is_string($archivo)) {
                unlink($archivo);
            }
        }
    }

    private static function filas(array $grupos, string $reporte): array
    {
        $filas = [];
        foreach ($grupos as $grupo) {
            if ($grupo['muestra'] === null) {
                continue;
            }
            $inicio = (new DateTimeImmutable($grupo['inicio']))->format('d/m/Y H:i');
            $fin = (new DateTimeImmutable($grupo['fin']))->format('d/m/Y H:i');
            $primero = $reporte === 'no-matriculados' ? GrupoDao::MATRICULADOS_POR_GRUPO + 1 : 1;
            for ($i = $primero; $i <= GrupoDao::ALUMNOS_POR_GRUPO; $i++) {
                $serie = ($grupo['muestra'] - 1) * GrupoDao::ALUMNOS_POR_GRUPO + $i;
                $fila = [
                    count($filas) + 1,
                    sprintf('DEMO-%05d', $serie),
                    $grupo['facultad'] . '-' . sprintf('%02d', ($i - 1) % 3 + 1),
                    self::nombre($serie - 1),
                    $grupo['descripcion'],
                    $inicio,
                    $fin,
                    (1000 + ($serie * 73) % 901) / 100,
                ];
                if ($reporte === 'general') {
                    $fila[] = 18 + ($serie % 7);
                }
                $fila[] = $i <= GrupoDao::MATRICULADOS_POR_GRUPO ? 'Sí' : 'No';
                if ($reporte === 'no-matriculados') {
                    $fila[] = $serie % 11 === 0 ? 'Sí' : 'No';
                }
                $filas[] = $fila;
            }
        }
        return $filas;
    }

    private static function nombre(int $indice): string
    {
        $nombres = count(self::NOMBRES);
        $apellidos = count(self::APELLIDOS);
        $nombre = self::NOMBRES[$indice % $nombres];
        $combinacion = intdiv($indice, $nombres);
        return $nombre . ' ' . self::APELLIDOS[$combinacion % $apellidos] . ' ' . self::APELLIDOS[intdiv($combinacion, $apellidos)];
    }

    private static function escribirXlsx(string $ruta, array $filas, int $columnas): void
    {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
        $tipos = '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . '</Types>';
        $rels = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
        $paquete = 'http://schemas.openxmlformats.org/package/2006/relationships';
        $spreadsheet = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
        $archivos = [
            '[Content_Types].xml' => $tipos,
            '_rels/.rels' => '<Relationships xmlns="' . $paquete . '">'
                . '<Relationship Id="rId1" Type="' . $rels . '/officeDocument" Target="xl/workbook.xml"/></Relationships>',
            'xl/workbook.xml' => '<workbook xmlns="' . $spreadsheet . '" xmlns:r="' . $rels . '">'
                . '<bookViews><workbookView/></bookViews><sheets><sheet name="Alumnos de muestra" sheetId="1" r:id="rId1"/></sheets></workbook>',
            'xl/_rels/workbook.xml.rels' => '<Relationships xmlns="' . $paquete . '">'
                . '<Relationship Id="rId1" Type="' . $rels . '/worksheet" Target="worksheets/sheet1.xml"/>'
                . '<Relationship Id="rId2" Type="' . $rels . '/styles" Target="styles.xml"/></Relationships>',
            'xl/worksheets/sheet1.xml' => self::hoja($spreadsheet, $filas, $columnas),
            'xl/styles.xml' => self::estilos($spreadsheet),
        ];
        $zip = new ZipArchive();
        if ($zip->open($ruta, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('No se pudo empaquetar el Excel.');
        }
        try {
            foreach ($archivos as $nombre => $contenido) {
                if (!$zip->addFromString($nombre, $xml . $contenido)) {
                    throw new RuntimeException('No se pudo escribir una parte del Excel.');
                }
            }
        } finally {
            $cerrado = $zip->close();
        }
        if (!$cerrado) {
            throw new RuntimeException('No se pudo finalizar el Excel.');
        }
    }

    private static function hoja(string $namespace, array $filas, int $columnas): string
    {
        $ultima = chr(64 + $columnas);
        $total = count($filas);
        $contenido = '<worksheet xmlns="' . $namespace . '"><dimension ref="A1:' . $ultima . $total . '"/>'
            . '<sheetViews><sheetView workbookViewId="0"><pane ySplit="5" topLeftCell="A6" activePane="bottomLeft" state="frozen"/>'
            . '<selection pane="bottomLeft" activeCell="A6" sqref="A6"/></sheetView></sheetViews><cols>';
        $anchos = [14, 25, 20, 34, 32, 21, 21, 14, 22, 16];
        for ($i = 0; $i < $columnas; $i++) {
            $columna = $i + 1;
            $contenido .= '<col min="' . $columna . '" max="' . $columna . '" width="' . $anchos[$i] . '" customWidth="1"/>';
        }
        $contenido .= '</cols><sheetData>';
        foreach ($filas as $i => $fila) {
            $numero = $i + 1;
            $contenido .= '<row r="' . $numero . '">';
            foreach ($fila as $j => $valor) {
                $ref = chr(65 + $j) . $numero;
                $estilo = match (true) {
                    $numero === 1 => 1,
                    $numero === 5 => 2,
                    $numero > 5 && $j === 7 => 3,
                    default => 0,
                };
                $contenido .= '<c r="' . $ref . '" s="' . $estilo . '"';
                if (is_int($valor) || is_float($valor)) {
                    $contenido .= '><v>' . $valor . '</v></c>';
                } else {
                    $texto = htmlspecialchars($valor, ENT_XML1 | ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                    $contenido .= ' t="inlineStr"><is><t xml:space="preserve">' . $texto . '</t></is></c>';
                }
            }
            $contenido .= '</row>';
        }
        return $contenido . '</sheetData><autoFilter ref="A5:' . $ultima . $total . '"/>'
            . '<mergeCells count="2"><mergeCell ref="A1:' . $ultima . '1"/><mergeCell ref="A2:' . $ultima . '2"/></mergeCells></worksheet>';
    }

    private static function estilos(string $namespace): string
    {
        return '<styleSheet xmlns="' . $namespace . '">
            <fonts count="3">
                <font><sz val="11"/><name val="Calibri"/></font>
                <font><b/><sz val="14"/><color rgb="FF214B9A"/><name val="Calibri"/></font>
                <font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>
            </fonts>
            <fills count="3">
                <fill><patternFill patternType="none"/></fill>
                <fill><patternFill patternType="gray125"/></fill>
                <fill><patternFill patternType="solid"><fgColor rgb="FF214B9A"/><bgColor indexed="64"/></patternFill></fill>
            </fills>
            <borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>
            <cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>
            <cellXfs count="4">
                <xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>
                <xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/>
                <xf numFmtId="0" fontId="2" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1"/>
                <xf numFmtId="2" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/>
            </cellXfs>
            <cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>
        </styleSheet>';
    }

    private static function error(int $codigo, string $mensaje): void
    {
        http_response_code($codigo);
        header('Content-Type: text/plain; charset=UTF-8');
        echo $mensaje;
    }
}

