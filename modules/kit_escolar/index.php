<?php
require_once __DIR__ . '/../../includes/auth_middleware.php';
require_once __DIR__ . '/helpers.php';

$pdo = Database::connection();
$config = kit_escolar_config();
if (!kit_escolar_is_available($config)) {
    flash('error', 'Kit Escolar no está disponible actualmente.');
    redirect('modules/calendar/index.php');
}

$existingEnrollmentStatement = $pdo->prepare(
    'SELECT id FROM kit_escolar_inscripciones WHERE id_usuario = ? LIMIT 1'
);
$existingEnrollmentStatement->execute([(int) $user['id']]);
$existingEnrollment = $existingEnrollmentStatement->fetch() ?: null;
$existingChildren = [];
if ($existingEnrollment) {
    $existingChildrenStatement = $pdo->prepare(
        'SELECT nombre, apellidos, grado
           FROM kit_escolar_menores
          WHERE id_inscripcion = ?
          ORDER BY id'
    );
    $existingChildrenStatement->execute([(int) $existingEnrollment['id']]);
    $existingChildren = $existingChildrenStatement->fetchAll();
}

$errors = [];
$form = [
    'documento_responsable' => '',
    'es_responsable' => false,
    'cantidad_menores' => '1',
    'menores' => [],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_request()) {
        $errors[] = 'Token de seguridad inválido. Recarga la página e inténtalo de nuevo.';
    } elseif ($existingEnrollment) {
        $errors[] = 'Ya realizaste una inscripción de Kit Escolar; no puedes enviarla de nuevo.';
    } else {
        $adultDocument = $_POST['documento_responsable'] ?? '';
        $form['documento_responsable'] = is_string($adultDocument) ? trim($adultDocument) : '';
        $form['es_responsable'] = ($_POST['es_responsable'] ?? '') === '1';

        if (!$form['es_responsable']) {
            $errors[] = 'Debes confirmar que eres padre, madre o responsable de los menores.';
        }
        if ($form['documento_responsable'] === '') {
            $errors[] = 'El número de identificación del responsable es obligatorio.';
        } elseif (mb_strlen($form['documento_responsable'], 'UTF-8') > 40) {
            $errors[] = 'La identificación del responsable no puede superar 40 caracteres.';
        }

        $countInput = $_POST['cantidad_menores'] ?? '';
        $form['cantidad_menores'] = is_string($countInput) ? trim($countInput) : '';
        $childCount = filter_var($form['cantidad_menores'], FILTER_VALIDATE_INT);
        $submittedChildren = $_POST['menores'] ?? null;
        $childrenInputValid = $childCount !== false
            && $childCount > 0
            && is_array($submittedChildren)
            && count($submittedChildren) === $childCount;
        if (!$childrenInputValid) {
            $errors[] = 'Indica una cantidad válida y completa los datos de cada menor.';
        }

        $validatedChildren = [];
        $submittedDocuments = [];
        $existingDocument = $pdo->prepare(
            'SELECT 1 FROM kit_escolar_menores WHERE documento_identidad = ? LIMIT 1'
        );
        $validDate = static function (string $value): bool {
            $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
            $issues = DateTimeImmutable::getLastErrors();
            return $date !== false
                && ($issues === false || ($issues['warning_count'] === 0 && $issues['error_count'] === 0))
                && $date->format('Y-m-d') === $value
                && $date->format('Y-m-d') <= date('Y-m-d');
        };
        $gradeMin = (int) $config['grado_minimo'];
        $gradeMax = (int) $config['grado_maximo'];

        if ($childrenInputValid) {
            for ($index = 0; $index < $childCount; $index++) {
                $childInput = $submittedChildren[$index] ?? null;
                if (!is_array($childInput)) {
                    $errors[] = 'Faltan datos de uno o más menores.';
                    continue;
                }

                $child = [];
                foreach (['documento_identidad', 'nombre', 'apellidos', 'fecha_nacimiento', 'grado'] as $field) {
                    $value = $childInput[$field] ?? '';
                    $child[$field] = is_string($value) ? trim($value) : '';
                }
                $form['menores'][$index] = $child;

                if ($child['documento_identidad'] === '') {
                    $errors[] = 'La identificación de cada menor es obligatoria.';
                } elseif (mb_strlen($child['documento_identidad'], 'UTF-8') > 40) {
                    $errors[] = 'La identificación de cada menor no puede superar 40 caracteres.';
                } else {
                    $documentKey = strtoupper($child['documento_identidad']);
                    if (isset($submittedDocuments[$documentKey])) {
                        $errors[] = 'La misma identificación infantil no puede aparecer más de una vez en la inscripción.';
                    } else {
                        $submittedDocuments[$documentKey] = true;
                        $existingDocument->execute([$child['documento_identidad']]);
                        if ($existingDocument->fetchColumn() !== false) {
                            $errors[] = 'Uno de los menores ya está registrado con esa identificación.';
                        }
                    }
                }

                foreach (['nombre' => 80, 'apellidos' => 120] as $field => $maxLength) {
                    if ($child[$field] === '') {
                        $errors[] = 'El nombre y los apellidos de cada menor son obligatorios.';
                    } elseif (mb_strlen($child[$field], 'UTF-8') > $maxLength) {
                        $errors[] = 'El nombre o los apellidos de un menor superan la longitud permitida.';
                    }
                }
                if (!$validDate($child['fecha_nacimiento'])) {
                    $errors[] = 'Cada fecha de nacimiento debe ser válida y no futura.';
                }
                if (!ctype_digit($child['grado'])
                    || (int) $child['grado'] < $gradeMin
                    || (int) $child['grado'] > $gradeMax) {
                    $errors[] = 'Selecciona un grado permitido para cada menor.';
                } else {
                    $child['grado'] = (int) $child['grado'];
                }

                $validatedChildren[] = $child;
            }
        }

        if (!$errors) {
            try {
                $pdo->beginTransaction();
                $insertEnrollment = $pdo->prepare(
                    'INSERT INTO kit_escolar_inscripciones
                        (id_usuario, documento_identidad, es_responsable)
                     VALUES (?, ?, 1)'
                );
                $insertEnrollment->execute([(int) $user['id'], $form['documento_responsable']]);
                $enrollmentId = (int) $pdo->lastInsertId();

                $insertChild = $pdo->prepare(
                    'INSERT INTO kit_escolar_menores
                        (id_inscripcion, documento_identidad, nombre, apellidos, fecha_nacimiento, grado)
                     VALUES (?, ?, ?, ?, ?, ?)'
                );
                foreach ($validatedChildren as $child) {
                    $insertChild->execute([
                        $enrollmentId,
                        $child['documento_identidad'],
                        $child['nombre'],
                        $child['apellidos'],
                        $child['fecha_nacimiento'],
                        $child['grado'],
                    ]);
                }
                $pdo->commit();
                flash('success', 'La inscripción de Kit Escolar se guardó correctamente.');
                redirect('modules/kit_escolar/index.php');
            } catch (PDOException $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $databaseMessage = (string) ($e->errorInfo[2] ?? '');
                if (strpos($databaseMessage, 'uq_Kit_escolar_inscripciones_usuario') !== false) {
                    $errors[] = 'Ya realizaste una inscripción de Kit Escolar; no puedes enviarla de nuevo.';
                } elseif ((int) ($e->errorInfo[1] ?? 0) === 1062) {
                    $errors[] = 'Uno de los menores ya está registrado con esa identificación.';
                } else {
                    throw $e;
                }
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $e;
            }
        }
    }
}

$oldChildrenJson = json_encode(
    $form['menores'],
    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT
);
if ($oldChildrenJson === false) {
    throw new RuntimeException('No se pudieron preparar los datos del formulario.');
}

$pageTitle = 'Kit Escolar';
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/navbar.php';
?>

<div class="container py-4">
    <?= back_button('modules/calendar/index.php') ?>
    <h1 class="h3 mb-3">🎒 Kit Escolar</h1>
    <div class="card mm-card shadow-sm">
        <div class="card-body">
            <div class="mb-4"><?= nl2br(e($config['texto_informativo'])) ?></div>

            <?php if (flash_has('success')): ?>
                <div class="alert alert-success" data-auto-dismiss><?= e(flash('success')) ?></div>
            <?php endif; ?>
            <?php if ($errors): ?>
                <div class="alert alert-danger">
                    <ul class="mb-0 ps-3">
                        <?php foreach (array_unique($errors) as $error): ?>
                            <li><?= e($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <?php if ($existingEnrollment): ?>
                <div class="alert alert-success">
                    Ya completaste tu inscripción de Kit Escolar. No puedes enviarla de nuevo.
                </div>
                <h2 class="h5">Menores inscritos</h2>
                <ul class="mb-0">
                    <?php foreach ($existingChildren as $child): ?>
                        <li>
                            <?= e($child['nombre'] . ' ' . $child['apellidos']) ?> —
                            <?= e((int) $child['grado'] === 0 ? 'Transición' : $child['grado'] . '°') ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
            <form method="post" action="">
                <?= csrf_field() ?>

                <h2 class="h5">Datos del padre, madre o responsable</h2>
                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <label class="form-label" for="nombre_responsable">Nombre</label>
                        <input type="text" id="nombre_responsable" class="form-control"
                               value="<?= e(trim($user['nombre'] . ' ' . $user['apellidos'])) ?>" readonly>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="documento_responsable">Número de identificación *</label>
                        <input type="text" id="documento_responsable" name="documento_responsable"
                               class="form-control" maxlength="40" required
                               value="<?= e($form['documento_responsable']) ?>">
                    </div>
                    <div class="col-12">
                        <div class="form-check">
                            <input type="checkbox" id="es_responsable" name="es_responsable"
                                   value="1" class="form-check-input" required
                                   <?= $form['es_responsable'] ? 'checked' : '' ?>>
                            <label class="form-check-label" for="es_responsable">
                                Confirmo que soy padre, madre o responsable de los menores que voy a registrar.
                            </label>
                        </div>
                    </div>
                </div>

                <h2 class="h5">Datos de los menores</h2>
                <div class="mb-3">
                    <label class="form-label" for="cantidad_menores">¿Cuántos menores vas a registrar? *</label>
                    <input type="number" id="cantidad_menores" name="cantidad_menores"
                           class="form-control" min="1" step="1"
                           value="<?= e($form['cantidad_menores']) ?>" required>
                </div>

                <div id="menores-container"></div>
                <script type="application/json" id="menores-anteriores"><?= $oldChildrenJson ?></script>
                <template id="menor-template">
                    <fieldset class="border rounded p-3 mb-3">
                        <legend class="float-none w-auto px-2 fs-6">
                            Menor <span data-numero-menor></span>
                        </legend>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label" data-label="documento_identidad">Número de identificación *</label>
                                <input type="text" class="form-control" data-field="documento_identidad"
                                       maxlength="40" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" data-label="nombre">Nombre *</label>
                                <input type="text" class="form-control" data-field="nombre"
                                       maxlength="80" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" data-label="apellidos">Apellidos *</label>
                                <input type="text" class="form-control" data-field="apellidos"
                                       maxlength="120" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" data-label="fecha_nacimiento">Fecha de nacimiento *</label>
                                <input type="date" class="form-control" data-field="fecha_nacimiento" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" data-label="grado">Grado *</label>
                                <select class="form-select" data-field="grado" required>
                                    <?php for ($grade = (int) $config['grado_minimo']; $grade <= (int) $config['grado_maximo']; $grade++): ?>
                                        <option value="<?= $grade ?>">
                                            <?= e($grade === 0 ? 'Transición' : $grade . '°') ?>
                                        </option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                        </div>
                    </fieldset>
                </template>

                <button type="submit" class="btn btn-primary mt-3">Enviar inscripción</button>
            </form>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php if (!$existingEnrollment): ?>
<script>
(() => {
    const countInput = document.getElementById('cantidad_menores');
    const container = document.getElementById('menores-container');
    const template = document.getElementById('menor-template');
    const previousChildrenElement = document.getElementById('menores-anteriores');
    const oldChildren = previousChildrenElement
        ? JSON.parse(previousChildrenElement.textContent)
        : [];

    function renderChildren() {
        const count = Number.parseInt(countInput.value, 10);
        container.replaceChildren();
        if (!Number.isSafeInteger(count) || count < 1) {
            return;
        }

        const fragment = document.createDocumentFragment();
        for (let index = 0; index < count; index++) {
            const child = template.content.cloneNode(true);
            child.querySelector('[data-numero-menor]').textContent = String(index + 1);
            child.querySelectorAll('[data-field]').forEach((input) => {
                const field = input.dataset.field;
                const name = `menores[${index}][${field}]`;
                const id = `menor-${index}-${field}`;
                input.name = name;
                input.id = id;
                if (oldChildren[index] && typeof oldChildren[index][field] === 'string') {
                    input.value = oldChildren[index][field];
                }
                child.querySelector(`[data-label="${field}"]`).htmlFor = id;
            });
            fragment.appendChild(child);
        }
        container.appendChild(fragment);
    }

    countInput.addEventListener('input', renderChildren);
    renderChildren();
})();
</script>
<?php endif; ?>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
