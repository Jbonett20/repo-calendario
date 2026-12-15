<?php
require_once __DIR__ . '/../../includes/auth_middleware.php';
require_admin();

$pdo = Database::connection();
$exportFormat = $_GET['export'] ?? null;
if ($exportFormat === 'excel') {
    $exportStatement = $pdo->query(
        'SELECT m.documento_identidad AS documento_menor,
                m.nombre AS nombre_menor,
                m.apellidos AS apellidos_menor,
                m.fecha_nacimiento,
                m.grado,
                u.usuario,
                u.nombre AS nombre_responsable,
                u.apellidos AS apellidos_responsable,
                i.documento_identidad AS documento_responsable,
                i.fecha_creacion
           FROM kit_escolar_menores m
           JOIN kit_escolar_inscripciones i ON i.id = m.id_inscripcion
           JOIN usuarios u ON u.id = i.id_usuario
          ORDER BY i.fecha_creacion DESC, i.id DESC, m.id ASC'
    );

    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="kit-escolar-menores-' . date('Ymd') . '.csv"');
    header('Cache-Control: no-store, private');
    header('X-Content-Type-Options: nosniff');

    $output = fopen('php://output', 'wb');
    if ($output === false) {
        throw new RuntimeException('No se pudo iniciar la exportación de Kit Escolar.');
    }

    if (fwrite($output, "\xEF\xBB\xBF") !== 3) {
        throw new RuntimeException('No se pudo escribir el archivo de exportación de Kit Escolar.');
    }

    $writeCsvRow = static function ($stream, array $fields): void {
        $safeFields = array_map(static function ($value): string {
            $value = (string) $value;
            if (preg_match('/^[\x00-\x20]*[=+\-@]/', $value) === 1) {
                return "'" . $value;
            }

            return $value;
        }, $fields);

        if (fputcsv($stream, $safeFields, ';', '"', '\\') === false) {
            throw new RuntimeException('No se pudo escribir una fila de la exportación de Kit Escolar.');
        }
    };

    $writeCsvRow($output, [
        'Identificación del menor',
        'Nombre del menor',
        'Apellidos del menor',
        'Fecha de nacimiento',
        'Grado',
        'Usuario que registró',
        'Nombre del responsable',
        'Apellidos del responsable',
        'Identificación del responsable',
        'Fecha de inscripción',
    ]);

    while ($row = $exportStatement->fetch()) {
        $writeCsvRow($output, [
            $row['documento_menor'],
            $row['nombre_menor'],
            $row['apellidos_menor'],
            date('d/m/Y', strtotime($row['fecha_nacimiento'])),
            (int) $row['grado'] === 0 ? 'Transición' : $row['grado'] . '°',
            $row['usuario'],
            $row['nombre_responsable'],
            $row['apellidos_responsable'],
            $row['documento_responsable'],
            date('d/m/Y H:i', strtotime($row['fecha_creacion'])),
        ]);
    }

    fclose($output);
    exit;
}

$registrationId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$registration = null;
$children = [];
$gradeCounts = $pdo->query(
    'SELECT grado, COUNT(*) AS cantidad
       FROM kit_escolar_menores
      GROUP BY grado
      ORDER BY grado'
)->fetchAll();

if ($registrationId !== null) {
    if ($registrationId === false || $registrationId < 1) {
        http_response_code(404);
    } else {
        $stmt = $pdo->prepare(
            'SELECT i.id, i.documento_identidad, i.es_responsable, i.fecha_creacion,
                    u.nombre, u.apellidos, u.usuario
               FROM kit_escolar_inscripciones i
               JOIN usuarios u ON u.id = i.id_usuario
              WHERE i.id = ?
              LIMIT 1'
        );
        $stmt->execute([$registrationId]);
        $registration = $stmt->fetch();
        if ($registration) {
            $stmt = $pdo->prepare(
                'SELECT documento_identidad, nombre, apellidos, fecha_nacimiento, grado
                   FROM kit_escolar_menores
                  WHERE id_inscripcion = ?
                  ORDER BY id'
            );
            $stmt->execute([$registrationId]);
            $children = $stmt->fetchAll();
        } else {
            http_response_code(404);
        }
    }
}

$registrations = [];
if ($registrationId === null) {
    $registrations = $pdo->query(
        'SELECT i.id, i.documento_identidad, i.fecha_creacion,
                u.nombre, u.apellidos, u.usuario, COUNT(m.id) AS cantidad_menores
           FROM kit_escolar_inscripciones i
           JOIN usuarios u ON u.id = i.id_usuario
           LEFT JOIN kit_escolar_menores m ON m.id_inscripcion = i.id
          GROUP BY i.id, i.documento_identidad, i.fecha_creacion,
                   u.nombre, u.apellidos, u.usuario
          ORDER BY i.fecha_creacion DESC, i.id DESC'
    )->fetchAll();
}

$pageTitle = 'Registros de Kit Escolar';
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/navbar.php';
?>

<div class="container py-4">
    <?= back_button('modules/calendar/index.php') ?>
    <h1 class="h3 mb-4">🎒 Registros de Kit Escolar</h1>

    <?php if ($registrationId !== null && !$registration): ?>
        <div class="alert alert-warning">No se encontró la inscripción solicitada.</div>
        <a class="btn btn-outline-primary" href="<?= base_url('modules/admin/kit_escolar_registros.php') ?>">
            Volver a los registros
        </a>
    <?php elseif ($registration): ?>
        <a class="btn btn-outline-secondary mb-3" href="<?= base_url('modules/admin/kit_escolar_registros.php') ?>">
            ← Volver a los registros
        </a>
        <div class="card mm-card shadow-sm mb-4">
            <div class="card-body">
                <h2 class="h5">Datos del responsable</h2>
                <dl class="row mb-0">
                    <dt class="col-sm-4">Nombre</dt>
                    <dd class="col-sm-8"><?= e($registration['nombre'] . ' ' . $registration['apellidos']) ?></dd>
                    <dt class="col-sm-4">Usuario</dt>
                    <dd class="col-sm-8"><?= e($registration['usuario']) ?></dd>
                    <dt class="col-sm-4">Identificación</dt>
                    <dd class="col-sm-8"><?= e($registration['documento_identidad']) ?></dd>
                    <dt class="col-sm-4">Fecha de inscripción</dt>
                    <dd class="col-sm-8"><?= e(date('d/m/Y H:i', strtotime($registration['fecha_creacion']))) ?></dd>
                </dl>
            </div>
        </div>

        <h2 class="h5">Menores registrados</h2>
        <div class="table-responsive">
            <table class="table table-hover align-middle mm-table">
                <thead class="table-light">
                    <tr>
                        <th>Identificación</th>
                        <th>Nombre</th>
                        <th>Fecha de nacimiento</th>
                        <th>Grado</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($children as $child): ?>
                        <tr>
                            <td><?= e($child['documento_identidad']) ?></td>
                            <td><?= e($child['nombre'] . ' ' . $child['apellidos']) ?></td>
                            <td><?= e(date('d/m/Y', strtotime($child['fecha_nacimiento']))) ?></td>
                            <td><?= e((int) $child['grado'] === 0 ? 'Transición' : $child['grado'] . '°') ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$children): ?>
                        <tr><td colspan="4" class="text-center text-muted py-4">No hay menores en esta inscripción.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
            <h2 class="h5 mb-0">Menores por grado</h2>
            <a class="btn btn-outline-success"
               href="<?= base_url('modules/admin/kit_escolar_registros.php?export=excel') ?>">
                Descargar Excel compatible (.csv)
            </a>
        </div>
        <div class="d-flex flex-wrap gap-2 mb-4">
            <?php foreach ($gradeCounts as $gradeCount): ?>
                <?php $grade = (int) $gradeCount['grado']; ?>
                <span class="badge text-bg-primary">
                    <?= e($grade === 0 ? 'Transición' : $grade . '°') ?>:
                    <?= (int) $gradeCount['cantidad'] ?>
                </span>
            <?php endforeach; ?>
            <?php if (!$gradeCounts): ?>
                <span class="text-muted">Todavía no hay menores inscritos.</span>
            <?php endif; ?>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mm-table">
                <thead class="table-light">
                    <tr>
                        <th>Responsable</th>
                        <th>Usuario</th>
                        <th>Identificación del responsable</th>
                        <th>Menores</th>
                        <th>Inscrita el</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($registrations as $row): ?>
                        <tr>
                            <td><?= e($row['nombre'] . ' ' . $row['apellidos']) ?></td>
                            <td><?= e($row['usuario']) ?></td>
                            <td><?= e($row['documento_identidad']) ?></td>
                            <td><?= (int) $row['cantidad_menores'] ?></td>
                            <td><?= e(date('d/m/Y H:i', strtotime($row['fecha_creacion']))) ?></td>
                            <td>
                                <a class="btn btn-sm btn-outline-primary"
                                   href="<?= base_url('modules/admin/kit_escolar_registros.php?id=' . (int) $row['id']) ?>">
                                    Ver detalle
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$registrations): ?>
                        <tr><td colspan="6" class="text-center text-muted py-4">Todavía no hay inscripciones.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
