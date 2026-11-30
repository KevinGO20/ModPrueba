<?php

declare(strict_types=1);

final class EveBiz
{
    public function __construct(private GrupoDao $dao)
    {
    }

    public function main(): void
    {
        $facultades = GrupoDao::FACULTADES;
        $facultad = self::campo($_GET, 'codfac');
        if (!isset($facultades[$facultad])) {
            $facultad = array_key_first($facultades);
        }

        $periodo = GrupoDao::PERIODO;
        $grupos = $this->dao->getGrupos($facultad, $periodo);
        $tipos = GrupoDao::TIPOS;
        $token = $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
        $aviso = $_SESSION['aviso'] ?? null;
        unset($_SESSION['aviso']);

        header('Content-Type: text/html; charset=UTF-8');
        require __DIR__ . '/../Views/eveView.php';
    }

    public function getPeriodos(): void
    {
        $facultad = self::campo($_GET, 'codfac');
        $data = isset(GrupoDao::FACULTADES[$facultad]) ? [['n_codper' => (int) GrupoDao::PERIODO]] : [];
        self::json(['data' => $data]);
    }

    public function getGrupos(): void
    {
        try {
            [$facultad, $periodo] = $this->ambito($_GET);
        } catch (InvalidArgumentException $error) {
            self::json(['ok' => false, 'mensaje' => $error->getMessage()], 422);
            return;
        }
        $grupos = $this->dao->getGrupos($facultad, $periodo);
        $total = array_sum(array_column($grupos, 'matriculados'));
        $data = array_map(static fn (array $grupo): array => [
            'n_codgru' => $grupo['id'],
            'c_descri' => $grupo['descripcion'],
            'f_horini' => $grupo['inicio'],
            'f_horfin' => $grupo['fin'],
            'f_horini_desc' => self::fechaVisible($grupo['inicio']),
            'f_horfin_desc' => self::fechaVisible($grupo['fin']),
            'c_flgact' => (string) $grupo['activo'],
            'n_numres' => $grupo['tipo'],
            'n_numres_desc' => GrupoDao::TIPOS[$grupo['tipo']],
            'can_asignados' => $grupo['asignados'],
            'can_matriculados' => $grupo['matriculados'],
            'can_por_matricularse' => $grupo['pendientes'],
            'can_total' => $total,
        ], $grupos);
        self::json(['data' => $data]);
    }

    public function CrearGrupo(): void
    {
        $this->mutar(function (string $facultad, string $periodo): string {
            [$nombre, $tipo, $inicio, $activo] = $this->datosGrupo();
            $duracion = $this->entero('duracion', 'La duración', 1, 43200);
            $multiple = self::campo($_POST, 'multiple') === '1';
            $cantidad = $multiple ? $this->entero('cantidad', 'La cantidad', 1, 100) : 1;
            $indice = $multiple ? $this->entero('indice', 'El índice', 0, 9999) : 0;
            $intervalo = $multiple ? $this->entero('intervalo', 'El intervalo', 1, 43200) : 0;
            $minutosHastaElUltimoCierre = ($cantidad - 1) * $intervalo + $duracion;
            if ($inicio->modify("+{$minutosHastaElUltimoCierre} minutes") >= new DateTimeImmutable('2100-01-01')) {
                throw new InvalidArgumentException('El último cierre debe ser anterior al año 2100.');
            }
            $this->dao->CrearGrupo($facultad, $periodo, $nombre, $tipo, $inicio, $duracion, $activo, $multiple, $cantidad, $indice, $intervalo);
            return $cantidad === 1 ? 'Creaste un grupo.' : "Creaste {$cantidad} grupos.";
        });
    }

    public function modificarGrupo(): void
    {
        $this->mutar(function (string $facultad, string $periodo): string {
            [$nombre, $tipo, $inicio, $activo] = $this->datosGrupo();
            $id = $this->entero('codgru', 'El código del grupo', 1, PHP_INT_MAX);
            $fin = $this->fecha('horfin', 'El cierre');
            if ($fin <= $inicio) {
                throw new InvalidArgumentException('El cierre debe ser posterior a la apertura.');
            }
            if (!$this->dao->ModificarGrupo($facultad, $periodo, $id, $nombre, $tipo, $inicio, $fin, $activo)) {
                throw new DomainException('El grupo ya no está disponible.');
            }
            return 'Guardaste los cambios.';
        });
    }

    public function eliminarGrupo(): void
    {
        $this->mutar(function (string $facultad, string $periodo): string {
            $id = $this->entero('codgru', 'El código del grupo', 1, PHP_INT_MAX);
            if ($this->dao->EliminarGrupo($facultad, $periodo, $id)) {
                return 'Eliminaste el grupo.';
            }

            $grupo = $this->dao->getGrupo($facultad, $periodo, $id);
            if ($grupo !== null) {
                throw new DomainException('El grupo tiene alumnos asignados.');
            }
            throw new DomainException('El grupo ya no está disponible.');
        });
    }

    private function mutar(Closure $operacion): void
    {
        $token = $_SESSION['csrf'] ?? '';
        if ($token === '' || !hash_equals($token, self::campo($_POST, 'csrf'))) {
            $this->resultado(false, 'La página expiró. Recárgala e inténtalo de nuevo.', 403);
            return;
        }

        try {
            [$facultad, $periodo] = $this->ambito($_POST);
            $mensaje = $operacion($facultad, $periodo);
        } catch (InvalidArgumentException $error) {
            $this->resultado(false, $error->getMessage(), 422);
            return;
        } catch (DomainException $error) {
            $this->resultado(false, $error->getMessage(), 409);
            return;
        }

        $this->resultado(true, $mensaje);
    }

    private function resultado(bool $ok, string $mensaje, int $status = 200): void
    {
        $payload = ['ok' => $ok, 'mensaje' => $mensaje];
        if (self::campo($_POST, 'retorno') === '1') {
            $_SESSION['aviso'] = $payload;
            $facultad = rawurlencode(self::campo($_POST, 'codfac'));
            header('Location: eveGM.php?codfac=' . $facultad, true, 303);
            return;
        }
        self::json($payload, $status);
    }

    private function ambito(array $datos): array
    {
        $facultad = self::campo($datos, 'codfac');
        $periodo = self::campo($datos, 'codper');
        if (!isset(GrupoDao::FACULTADES[$facultad]) || $periodo !== GrupoDao::PERIODO) {
            throw new InvalidArgumentException('Selecciona una facultad y un periodo válidos.');
        }
        return [$facultad, $periodo];
    }

    private function datosGrupo(): array
    {
        $nombre = trim(self::campo($_POST, 'descripcion'));
        if ($nombre === '' || preg_match('/^[^\p{C}]{1,100}$/uD', $nombre) !== 1) {
            throw new InvalidArgumentException('Escribe una descripción de 1 a 100 caracteres.');
        }

        $tipo = $this->entero('tipo', 'El tipo', 1, 17);
        if (!isset(GrupoDao::TIPOS[$tipo])) {
            throw new InvalidArgumentException('Selecciona un tipo de grupo válido.');
        }

        $activo = self::campo($_POST, 'flgact');
        if (!in_array($activo, ['', '0', '1'], true)) {
            throw new InvalidArgumentException('Selecciona un estado válido.');
        }

        return [$nombre, $tipo, $this->fecha('horini', 'La apertura'), $activo === '1'];
    }

    private function entero(string $campo, string $nombre, int $min, int $max): int
    {
        $valor = filter_var(self::campo($_POST, $campo), FILTER_VALIDATE_INT, [
            'options' => ['min_range' => $min, 'max_range' => $max],
        ]);
        if ($valor === false) {
            throw new InvalidArgumentException("{$nombre} debe ser un entero entre {$min} y {$max}.");
        }
        return $valor;
    }

    private function fecha(string $campo, string $nombre): DateTimeImmutable
    {
        $valor = self::campo($_POST, $campo);
        $fecha = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $valor);
        if ($fecha === false || $fecha->format('Y-m-d\TH:i') !== $valor || $valor < '2000' || $valor >= '2100') {
            throw new InvalidArgumentException("{$nombre} debe tener una fecha y hora válidas entre 2000 y 2099.");
        }
        return $fecha;
    }

    private static function campo(array $datos, string $nombre): string
    {
        return isset($datos[$nombre]) && is_string($datos[$nombre]) ? $datos[$nombre] : '';
    }

    public static function fechaVisible(string $valor): string
    {
        return (new DateTimeImmutable($valor))->format('d/m/Y H:i');
    }

    public static function json(array $payload, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }
}

