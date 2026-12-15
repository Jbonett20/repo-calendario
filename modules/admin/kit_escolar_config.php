<?php
/**
 * Configuración de Kit Escolar (solo superadmin).
 */
require_once __DIR__ . '/../../includes/auth_middleware.php';
require_admin();

$pdo = Database::connection();
$pdo->exec(
    "INSERT IGNORE INTO kit_escolar_config
        (id, texto_informativo, fecha_inicio, fecha_fin, grado_minimo, grado_maximo)
     VALUES (1, '', NULL, NULL, 0, 11)"
);
$stmt = $pdo->prepare('SELECT * FROM kit_escolar_config WHERE id = 1 LIMIT 1');
$stmt->execute();
$config = $stmt->fetch();
if (!$config) {
    throw new RuntimeException('No existe la configuración inicial de Kit Escolar en la base de datos.');
}

$form = [
    'texto_informativo' => $config['texto_informativo'],
    'fecha_inicio' => $config['fecha_inicio'] ?? '',
    'fecha_fin' => $config['fecha_fin'] ?? '',
    'grado_minimo' => (string) $config['grado_minimo'],
    'grado_maximo' => (string) $config['grado_maximo'],
];
$errors = [];
$saved = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_request()) {
        $errors[] = 'Token de seguridad inválido. Recarga la página e inténtalo de nuevo.';
    } else {
        foreach (array_keys($form) as $field) {
            $value = $_POST[$field] ?? '';
            if (!is_string($value)) {
                $errors[] = 'Los datos enviados no tienen un formato válido.';
                continue;
            }
            $form[$field] = trim($value);
        }

        if ($form['texto_informativo'] === '') {
            $errors[] = 'El contenido informativo es obligatorio.';
        }

        $validDate = static function (string $value): bool {
            $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
            $issues = DateTimeImmutable::getLastErrors();
            return $date !== false
                && ($issues === false || ($issues['warning_count'] === 0 && $issues['error_count'] === 0))
                && $date->format('Y-m-d') === $value;
        };

        foreach (['fecha_inicio', 'fecha_fin'] as $dateField) {
            if ($form[$dateField] !== '' && !$validDate($form[$dateField])) {
                $errors[] = 'Las fechas deben tener un formato válido.';
                break;
            }
        }
        if (($form['fecha_inicio'] === '') !== ($form['fecha_fin'] === '')) {
            $errors[] = 'Ingresa ambas fechas o deja las dos vacías.';
        }
        if ($form['fecha_inicio'] !== '' && $form['fecha_fin'] !== ''
            && $form['fecha_fin'] < $form['fecha_inicio']) {
            $errors[] = 'La fecha de cierre no puede ser anterior a la fecha de apertura.';
        }

        $gradesValid = true;
        foreach (['grado_minimo', 'grado_maximo'] as $gradeField) {
            if (!ctype_digit($form[$gradeField])) {
                $gradesValid = false;
                break;
            }
            $grade = (int) $form[$gradeField];
            if ($grade < 0 || $grade > 11) {
                $gradesValid = false;
                break;
            }
        }
        if (!$gradesValid || (int) $form['grado_minimo'] > (int) $form['grado_maximo']) {
            $errors[] = 'Selecciona un rango válido entre Transición y grado 11.';
        }

        if (!$errors) {
            $update = $pdo->prepare(
                'UPDATE kit_escolar_config
                    SET texto_informativo = ?, fecha_inicio = ?, fecha_fin = ?,
                        grado_minimo = ?, grado_maximo = ?
                  WHERE id = 1'
            );
            $update->execute([
                $form['texto_informativo'],
                $form['fecha_inicio'] !== '' ? $form['fecha_inicio'] : null,
                $form['fecha_fin'] !== '' ? $form['fecha_fin'] : null,
                (int) $form['grado_minimo'],
                (int) $form['grado_maximo'],
            ]);
            $saved = true;
        }
    }
}

$stmt = $pdo->prepare(
    'SELECT COALESCE(pm.visible, 0)
       FROM modulos m
       LEFT JOIN permisos_modulos pm ON pm.id_modulo = m.id AND pm.id_rol = 2
      WHERE m.clave_modulo = ?
      LIMIT 1'
);
$stmt->execute(['kit-escolar']);
$visibleForUsers = (int) $stmt->fetchColumn() === 1;

$pageTitle = 'Configuración de Kit Escolar';
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/navbar.php';
?>

<div class="container py-4">
    <?= back_button('modules/calendar/index.php') ?>
    <h1 class="h3 mb-2">🎒 Configuración de Kit Escolar</h1>
    <p class="text-muted mb-4">
        Define las instrucciones, el periodo de inscripción y los grados disponibles.
        El acceso de usuarios se controla desde
        <a href="<?= base_url('modules/admin/modules_config.php') ?>">Configuración de Módulos</a>.
    </p>

    <?php if ($saved): ?>
        <div class="alert alert-success" data-auto-dismiss>Configuración guardada correctamente.</div>
    <?php endif; ?>
    <?php if ($errors): ?>
        <div class="alert alert-danger">
            <ul class="mb-0 ps-3">
                <?php foreach ($errors as $error): ?>
                    <li><?= e($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <div class="alert alert-info">
        Kit Escolar está actualmente <strong><?= $visibleForUsers ? 'visible' : 'oculto' ?></strong>
        para los usuarios. Si las fechas están vacías, no se aceptarán inscripciones.
    </div>

    <div class="card mm-card shadow-sm">
        <div class="card-body">
            <form method="post" action="">
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label class="form-label" for="texto_informativo">Instrucciones para los usuarios *</label>
                    <textarea id="texto_informativo" name="texto_informativo" class="form-control"
                              rows="6" required><?= e($form['texto_informativo']) ?></textarea>
                </div>

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="fecha_inicio">Inicio de inscripciones</label>
                        <input type="date" id="fecha_inicio" name="fecha_inicio" class="form-control"
                               value="<?= e($form['fecha_inicio']) ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="fecha_fin">Cierre de inscripciones</label>
                        <input type="date" id="fecha_fin" name="fecha_fin" class="form-control"
                               value="<?= e($form['fecha_fin']) ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="grado_minimo">Desde el grado</label>
                        <select id="grado_minimo" name="grado_minimo" class="form-select" required>
                            <?php for ($grade = 0; $grade <= 11; $grade++): ?>
                                <?php $label = $grade === 0 ? 'Transición' : $grade . '°'; ?>
                                <option value="<?= $grade ?>" <?= (int) $form['grado_minimo'] === $grade ? 'selected' : '' ?>>
                                    <?= e($label) ?>
                                </option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="grado_maximo">Hasta el grado</label>
                        <select id="grado_maximo" name="grado_maximo" class="form-select" required>
                            <?php for ($grade = 0; $grade <= 11; $grade++): ?>
                                <?php $label = $grade === 0 ? 'Transición' : $grade . '°'; ?>
                                <option value="<?= $grade ?>" <?= (int) $form['grado_maximo'] === $grade ? 'selected' : '' ?>>
                                    <?= e($label) ?>
                                </option>
                            <?php endfor; ?>
                        </select>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary mt-4">Guardar configuración</button>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
