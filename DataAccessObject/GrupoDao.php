<?php

declare(strict_types=1);

final class GrupoDao
{
    public const PERIODO = '20262';
    public const ALUMNOS_POR_GRUPO = 300;
    public const MATRICULADOS_POR_GRUPO = 240;

    public const FACULTADES = [
        'FAUA' => 'Arquitectura, Urbanismo y Artes',
        'FC' => 'Ciencias',
        'FIA' => 'Ingeniería Ambiental',
        'FIC' => 'Ingeniería Civil',
        'FIEECS' => 'Ingeniería Económica, Estadística y Ciencias Sociales',
        'FIEE' => 'Ingeniería Eléctrica y Electrónica',
        'FIGMM' => 'Ingeniería Geológica, Minera y Metalúrgica',
        'FIIS' => 'Ingeniería Industrial y de Sistemas',
        'FIM' => 'Ingeniería Mecánica',
        'FIP' => 'Ingeniería de Petróleo, Gas Natural y Petroquímica',
        'FIQT' => 'Ingeniería Química y Textil',
    ];

    public const TIPOS = [
        1 => 'Regulares',
        2 => 'Promoción',
        3 => 'Rezagados',
        4 => 'Reincorporados',
        5 => 'Cachimbos',
        6 => 'Código antiguo',
        7 => 'Riesgo académico',
        8 => 'Reincorporados tricas',
        9 => 'Segunda profesión',
        10 => 'Traslado interno',
        12 => 'Traslado externo',
        13 => 'Reincorporados por riesgo académico',
        14 => 'Grupo cero',
        17 => 'Grupo especial',
    ];

    private PDO $db;

    public function __construct()
    {
        $path = getenv('MATRICULA_DEMO_DB');
        if ($path === false || $path === '') {
            $localData = getenv('LOCALAPPDATA') ?: sys_get_temp_dir();
            $folder = $localData . DIRECTORY_SEPARATOR . 'CuGrupoMatriculaDemo';
            if (!is_dir($folder) && !@mkdir($folder, 0700, true) && !is_dir($folder)) {
                throw new RuntimeException('No se pudo crear la carpeta de datos local.');
            }
            $installation = hash('sha256', dirname(__DIR__));
            $path = $folder . DIRECTORY_SEPARATOR . $installation . '.sqlite';
        }

        $this->db = new PDO('sqlite:' . $path, null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $this->db->exec('PRAGMA busy_timeout = 5000');
        $this->inicializar();
    }

    private function inicializar(): void
    {
        if ((int) $this->db->query('PRAGMA user_version')->fetchColumn() === 1) {
            return;
        }

        $this->db->exec('BEGIN IMMEDIATE');
        try {
            if ((int) $this->db->query('PRAGMA user_version')->fetchColumn() === 0) {
                $this->db->exec('
                    CREATE TABLE grupos (
                        id INTEGER PRIMARY KEY AUTOINCREMENT,
                        facultad TEXT NOT NULL,
                        periodo TEXT NOT NULL,
                        descripcion TEXT NOT NULL,
                        tipo INTEGER NOT NULL,
                        inicio TEXT NOT NULL,
                        fin TEXT NOT NULL,
                        activo INTEGER NOT NULL CHECK (activo IN (0, 1)),
                        muestra INTEGER UNIQUE CHECK (muestra IS NULL OR muestra > 0),
                        CHECK (inicio < fin)
                    );
                    CREATE INDEX grupos_facultad_periodo ON grupos (facultad, periodo, id);
                ');

                $insertar = $this->db->prepare('
                    INSERT INTO grupos (facultad, periodo, descripcion, tipo, inicio, fin, activo, muestra)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                ');
                $tiposMuestra = [1, 5, 3];
                $muestra = 0;
                foreach (array_keys(self::FACULTADES) as $codigo) {
                    foreach ($tiposMuestra as $indice => $tipo) {
                        $inicio = new DateTimeImmutable('2026-12-' . (1 + $indice) . ' 09:00');
                        $insertar->execute([
                            $codigo,
                            self::PERIODO,
                            'Grupo ' . ($indice + 1) . ' · ' . self::TIPOS[$tipo],
                            $tipo,
                            $inicio->format('Y-m-d\TH:i'),
                            $inicio->modify('+60 minutes')->format('Y-m-d\TH:i'),
                            (int) ($indice !== 2),
                            ++$muestra,
                        ]);
                    }
                }
                $this->db->exec('PRAGMA user_version = 1');
            }
            $this->db->exec('COMMIT');
        } catch (Throwable $error) {
            $this->db->exec('ROLLBACK');
            throw $error;
        }
    }

    public function getGrupos(string $facultad, string $periodo): array
    {
        $consulta = $this->db->prepare('SELECT * FROM grupos WHERE facultad = ? AND periodo = ? ORDER BY id');
        $consulta->execute([$facultad, $periodo]);
        return array_map([$this, 'presentarGrupo'], $consulta->fetchAll());
    }

    public function getGrupo(string $facultad, string $periodo, int $id): ?array
    {
        $consulta = $this->db->prepare('SELECT * FROM grupos WHERE facultad = ? AND periodo = ? AND id = ?');
        $consulta->execute([$facultad, $periodo, $id]);
        $fila = $consulta->fetch();
        return $fila === false ? null : $this->presentarGrupo($fila);
    }

    private function presentarGrupo(array $fila): array
    {
        $muestra = $fila['muestra'] !== null;
        $fila['asignados'] = $muestra ? self::ALUMNOS_POR_GRUPO : 0;
        $fila['matriculados'] = $muestra ? self::MATRICULADOS_POR_GRUPO : 0;
        $fila['pendientes'] = $fila['asignados'] - $fila['matriculados'];
        return $fila;
    }

    public function CrearGrupo(
        string $facultad,
        string $periodo,
        string $descripcion,
        int $tipo,
        DateTimeImmutable $inicio,
        int $duracion,
        bool $activo,
        bool $multiple,
        int $cantidad,
        int $indice,
        int $intervalo
    ): void {
        $insertar = $this->db->prepare('
            INSERT INTO grupos (facultad, periodo, descripcion, tipo, inicio, fin, activo)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ');
        $this->db->beginTransaction();
        try {
            for ($i = 0; $i < $cantidad; $i++) {
                $apertura = $inicio->modify('+' . ($i * $intervalo) . ' minutes');
                $cierre = $apertura->modify('+' . $duracion . ' minutes');
                $nombre = $multiple ? $descripcion . ' ' . ($indice + $i) : $descripcion;
                $insertar->execute([
                    $facultad, $periodo, $nombre, $tipo, $apertura->format('Y-m-d\TH:i'),
                    $cierre->format('Y-m-d\TH:i'), (int) $activo,
                ]);
            }
            $this->db->commit();
        } catch (Throwable $error) {
            $this->db->rollBack();
            throw $error;
        }
    }

    public function ModificarGrupo(
        string $facultad,
        string $periodo,
        int $id,
        string $descripcion,
        int $tipo,
        DateTimeImmutable $inicio,
        DateTimeImmutable $fin,
        bool $activo
    ): bool {
        $actualizar = $this->db->prepare('
            UPDATE grupos SET descripcion = ?, tipo = ?, inicio = ?, fin = ?, activo = ?
            WHERE facultad = ? AND periodo = ? AND id = ?
        ');
        $actualizar->execute([
            $descripcion, $tipo, $inicio->format('Y-m-d\TH:i'), $fin->format('Y-m-d\TH:i'),
            (int) $activo, $facultad, $periodo, $id,
        ]);
        return $actualizar->rowCount() === 1;
    }

    public function EliminarGrupo(string $facultad, string $periodo, int $id): bool
    {
        $eliminar = $this->db->prepare('DELETE FROM grupos WHERE facultad = ? AND periodo = ? AND id = ? AND muestra IS NULL');
        $eliminar->execute([$facultad, $periodo, $id]);
        return $eliminar->rowCount() === 1;
    }
}

