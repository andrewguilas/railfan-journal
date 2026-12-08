<?php
$rootDirectory = dirname(dirname(__DIR__));
require $rootDirectory . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'require-login.php';

$pdo = require $rootDirectory . DIRECTORY_SEPARATOR
    . 'includes' . DIRECTORY_SEPARATOR . 'database-connection.php';

$allowedEntities = ['railroad', 'manufacturer', 'model', 'equipment'];
$entity = filter_input(INPUT_GET, 'entity', FILTER_UNSAFE_RAW) ?: 'railroad';
$entity = is_string($entity) ? trim($entity) : 'railroad';
if (!in_array($entity, $allowedEntities, true)) {
    $entity = 'railroad';
}

$errors = [];
$successMessage = '';
$editId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$editId = ($editId !== false && $editId !== null && $editId > 0) ? $editId : null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submittedToken = $_POST['csrf_token'] ?? '';
    $postedEntity = $_POST['entity'] ?? '';
    $action = $_POST['action'] ?? '';

    if (!is_string($submittedToken) || !hash_equals($_SESSION['csrf_token'], $submittedToken)) {
        $errors[] = 'Your form session expired. Please try again.';
    } elseif (!is_string($postedEntity) || !in_array($postedEntity, $allowedEntities, true)) {
        $errors[] = 'Invalid record type.';
    } else {
        $entity = $postedEntity;

        $text = function ($key, $maximum) {
            $value = $_POST[$key] ?? '';
            $value = is_string($value) ? trim($value) : '';
            return strlen($value) <= $maximum ? $value : '';
        };

        if ($action === 'delete') {
            $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
            if ($id === false || $id === null || $id < 1) {
                $errors[] = 'Invalid record ID.';
            } else {
                try {
                    $tableAndColumn = [
                        'railroad' => ['Railroad', 'railroad_id'],
                        'manufacturer' => ['Manufacturer', 'manufacturer_id'],
                        'model' => ['EquipmentModel', 'model_id'],
                        'equipment' => ['Equipment', 'equipment_id'],
                    ];
                    [$table, $column] = $tableAndColumn[$entity];
                    $statement = $pdo->prepare("DELETE FROM {$table} WHERE {$column} = :id");
                    $statement->execute(['id' => $id]);

                    if ($statement->rowCount() === 1) {
                        $successMessage = 'Record deleted.';
                    } else {
                        $errors[] = 'The record no longer exists.';
                    }
                } catch (PDOException $exception) {
                    if ($exception->getCode() === '23000') {
                        $errors[] = 'This record cannot be deleted because another record depends on it.';
                    } else {
                        error_log('Encyclopedia deletion failed: ' . $exception->getMessage());
                        $errors[] = 'We could not delete the record right now.';
                    }
                }
            }
        } elseif ($action === 'add' || $action === 'update') {
            $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);

            try {
                if ($entity === 'railroad') {
                    $name = $text('name', 100);
                    $abbreviation = $text('abbreviation', 20);
                    $wikipediaUrl = $text('wikipedia_url', 255);
                    if ($name === '' || $abbreviation === '') {
                        $errors[] = 'Name and abbreviation are required.';
                    } elseif ($action === 'update' && ($id === false || $id === null)) {
                        $errors[] = 'Invalid record ID.';
                    } else {
                        if ($action === 'add') {
                            $statement = $pdo->prepare(
                                'INSERT INTO Railroad (name, abbreviation, wikipedia_url)
                                 VALUES (:name, :abbreviation, :wikipedia_url)'
                            );
                        } else {
                            $statement = $pdo->prepare(
                                'UPDATE Railroad
                                 SET name = :name, abbreviation = :abbreviation, wikipedia_url = :wikipedia_url
                                 WHERE railroad_id = :id'
                            );
                        }
                        $values = [
                            'name' => $name,
                            'abbreviation' => $abbreviation,
                            'wikipedia_url' => $wikipediaUrl === '' ? null : $wikipediaUrl,
                        ];
                        if ($action === 'update') {
                            $values['id'] = $id;
                        }
                        $statement->execute($values);
                        $successMessage = $action === 'add' ? 'Railroad added.' : 'Railroad updated.';
                    }
                } elseif ($entity === 'manufacturer') {
                    $name = $text('name', 100);
                    $wikipediaUrl = $text('wikipedia_url', 255);
                    if ($name === '') {
                        $errors[] = 'Name is required.';
                    } elseif ($action === 'update' && ($id === false || $id === null)) {
                        $errors[] = 'Invalid record ID.';
                    } else {
                        if ($action === 'add') {
                            $statement = $pdo->prepare(
                                'INSERT INTO Manufacturer (name, wikipedia_url)
                                 VALUES (:name, :wikipedia_url)'
                            );
                        } else {
                            $statement = $pdo->prepare(
                                'UPDATE Manufacturer
                                 SET name = :name, wikipedia_url = :wikipedia_url
                                 WHERE manufacturer_id = :id'
                            );
                        }
                        $values = [
                            'name' => $name,
                            'wikipedia_url' => $wikipediaUrl === '' ? null : $wikipediaUrl,
                        ];
                        if ($action === 'update') {
                            $values['id'] = $id;
                        }
                        $statement->execute($values);
                        $successMessage = $action === 'add' ? 'Manufacturer added.' : 'Manufacturer updated.';
                    }
                } elseif ($entity === 'model') {
                    $name = $text('name', 100);
                    $type = $text('type', 50);
                    $wikipediaUrl = $text('wikipedia_url', 255);
                    $manufacturerId = filter_var($_POST['manufacturer_id'] ?? null, FILTER_VALIDATE_INT);
                    if ($name === '' || $type === '' || $manufacturerId === false || $manufacturerId === null) {
                        $errors[] = 'Manufacturer, name, and type are required.';
                    } elseif ($action === 'update' && ($id === false || $id === null)) {
                        $errors[] = 'Invalid record ID.';
                    } else {
                        if ($action === 'add') {
                            $statement = $pdo->prepare(
                                'INSERT INTO EquipmentModel (manufacturer_id, name, type, wikipedia_url)
                                 VALUES (:manufacturer_id, :name, :type, :wikipedia_url)'
                            );
                        } else {
                            $statement = $pdo->prepare(
                                'UPDATE EquipmentModel
                                 SET manufacturer_id = :manufacturer_id,
                                     name = :name,
                                     type = :type,
                                     wikipedia_url = :wikipedia_url
                                 WHERE model_id = :id'
                            );
                        }
                        $values = [
                            'manufacturer_id' => $manufacturerId,
                            'name' => $name,
                            'type' => $type,
                            'wikipedia_url' => $wikipediaUrl === '' ? null : $wikipediaUrl,
                        ];
                        if ($action === 'update') {
                            $values['id'] = $id;
                        }
                        $statement->execute($values);
                        $successMessage = $action === 'add' ? 'Equipment model added.' : 'Equipment model updated.';
                    }
                } elseif ($entity === 'equipment') {
                    $unitNumber = $text('unit_number', 20);
                    $modelId = filter_var($_POST['model_id'] ?? null, FILTER_VALIDATE_INT);
                    $railroadId = filter_var($_POST['railroad_id'] ?? null, FILTER_VALIDATE_INT);
                    if ($unitNumber === '' || $modelId === false || $modelId === null || $railroadId === false || $railroadId === null) {
                        $errors[] = 'Railroad, model, and unit number are required.';
                    } elseif ($action === 'update' && ($id === false || $id === null)) {
                        $errors[] = 'Invalid record ID.';
                    } else {
                        if ($action === 'add') {
                            $statement = $pdo->prepare(
                                'INSERT INTO Equipment (model_id, railroad_id, unit_number)
                                 VALUES (:model_id, :railroad_id, :unit_number)'
                            );
                        } else {
                            $statement = $pdo->prepare(
                                'UPDATE Equipment
                                 SET model_id = :model_id,
                                     railroad_id = :railroad_id,
                                     unit_number = :unit_number
                                 WHERE equipment_id = :id'
                            );
                        }
                        $values = [
                            'model_id' => $modelId,
                            'railroad_id' => $railroadId,
                            'unit_number' => $unitNumber,
                        ];
                        if ($action === 'update') {
                            $values['id'] = $id;
                        }
                        $statement->execute($values);
                        $successMessage = $action === 'add' ? 'Equipment added.' : 'Equipment updated.';
                    }
                }
            } catch (PDOException $exception) {
                if ($exception->getCode() === '23000') {
                    $errors[] = 'The record could not be saved because of duplicate or invalid related data.';
                } else {
                    error_log('Encyclopedia save failed: ' . $exception->getMessage());
                    $errors[] = 'We could not save the record right now.';
                }
            }
        } else {
            $errors[] = 'Invalid action.';
        }
    }
}

$manufacturers = $pdo->query(
    'SELECT manufacturer_id, name FROM Manufacturer ORDER BY name'
)->fetchAll(PDO::FETCH_ASSOC);
$railroads = $pdo->query(
    'SELECT railroad_id, name, abbreviation FROM Railroad ORDER BY name'
)->fetchAll(PDO::FETCH_ASSOC);
$models = $pdo->query(
    'SELECT EquipmentModel.model_id,
            EquipmentModel.name,
            Manufacturer.name AS manufacturer_name
     FROM EquipmentModel
     INNER JOIN Manufacturer ON EquipmentModel.manufacturer_id = Manufacturer.manufacturer_id
     ORDER BY Manufacturer.name, EquipmentModel.name'
)->fetchAll(PDO::FETCH_ASSOC);

if ($entity === 'railroad') {
    $records = $pdo->query(
        'SELECT railroad_id AS id, name, abbreviation, wikipedia_url
         FROM Railroad ORDER BY name'
    )->fetchAll(PDO::FETCH_ASSOC);
} elseif ($entity === 'manufacturer') {
    $records = $pdo->query(
        'SELECT manufacturer_id AS id, name, wikipedia_url
         FROM Manufacturer ORDER BY name'
    )->fetchAll(PDO::FETCH_ASSOC);
} elseif ($entity === 'model') {
    $records = $pdo->query(
        'SELECT EquipmentModel.model_id AS id,
                EquipmentModel.manufacturer_id,
                EquipmentModel.name,
                EquipmentModel.type,
                EquipmentModel.wikipedia_url,
                Manufacturer.name AS manufacturer_name
         FROM EquipmentModel
         INNER JOIN Manufacturer ON EquipmentModel.manufacturer_id = Manufacturer.manufacturer_id
         ORDER BY Manufacturer.name, EquipmentModel.name'
    )->fetchAll(PDO::FETCH_ASSOC);
} else {
    $records = $pdo->query(
        'SELECT Equipment.equipment_id AS id,
                Equipment.model_id,
                Equipment.railroad_id,
                Equipment.unit_number,
                EquipmentModel.name AS model_name,
                Railroad.name AS railroad_name,
                Railroad.abbreviation AS railroad_abbreviation
         FROM Equipment
         INNER JOIN EquipmentModel ON Equipment.model_id = EquipmentModel.model_id
         INNER JOIN Railroad ON Equipment.railroad_id = Railroad.railroad_id
         ORDER BY Railroad.name, Equipment.unit_number'
    )->fetchAll(PDO::FETCH_ASSOC);
}

$editingRecord = null;
if ($editId !== null) {
    foreach ($records as $record) {
        if ((int) $record['id'] === $editId) {
            $editingRecord = $record;
            break;
        }
    }
}

$entityLabels = [
    'railroad' => 'Railroads',
    'manufacturer' => 'Manufacturers',
    'model' => 'Equipment Models',
    'equipment' => 'Equipment',
];

$pageTitle = 'Manage Encyclopedia - Railfan Journal';
$encyclopediaSection = 'manage';
require $rootDirectory . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'header.php';
?>
<section>
    <h1>Manage Encyclopedia Records</h1>

    <?php if ($successMessage !== ''): ?>
        <p class="form-message form-message--success" role="status"><?= htmlspecialchars($successMessage, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>

    <?php if ($errors): ?>
        <div class="form-message form-message--error" role="alert">
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <nav class="management-types" aria-label="Reference record type">
        <?php foreach ($allowedEntities as $allowedEntity): ?>
            <a href="/encyclopedia/manage.php?entity=<?= urlencode($allowedEntity) ?>"<?php if ($entity === $allowedEntity): ?> aria-current="page"<?php endif; ?>>
                <?= htmlspecialchars($entityLabels[$allowedEntity], ENT_QUOTES, 'UTF-8') ?>
            </a>
        <?php endforeach; ?>
    </nav>

    <h2><?= htmlspecialchars($entityLabels[$entity], ENT_QUOTES, 'UTF-8') ?></h2>

    <form class="management-form" method="post" action="/encyclopedia/manage.php?entity=<?= urlencode($entity) ?>">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="entity" value="<?= htmlspecialchars($entity, ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="action" value="<?= $editingRecord ? 'update' : 'add' ?>">
        <?php if ($editingRecord): ?>
            <input type="hidden" name="id" value="<?= (int) $editingRecord['id'] ?>">
        <?php endif; ?>

        <?php if ($entity === 'railroad'): ?>
            <label for="name">Name</label>
            <input id="name" name="name" maxlength="100" value="<?= htmlspecialchars($editingRecord['name'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required>
            <label for="abbreviation">Abbreviation</label>
            <input id="abbreviation" name="abbreviation" maxlength="20" value="<?= htmlspecialchars($editingRecord['abbreviation'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required>
            <label for="wikipedia_url">Wikipedia URL</label>
            <input id="wikipedia_url" name="wikipedia_url" type="url" maxlength="255" value="<?= htmlspecialchars($editingRecord['wikipedia_url'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
        <?php elseif ($entity === 'manufacturer'): ?>
            <label for="name">Name</label>
            <input id="name" name="name" maxlength="100" value="<?= htmlspecialchars($editingRecord['name'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required>
            <label for="wikipedia_url">Wikipedia URL</label>
            <input id="wikipedia_url" name="wikipedia_url" type="url" maxlength="255" value="<?= htmlspecialchars($editingRecord['wikipedia_url'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
        <?php elseif ($entity === 'model'): ?>
            <label for="manufacturer_id">Manufacturer</label>
            <select id="manufacturer_id" name="manufacturer_id" required>
                <option value="">Select a manufacturer</option>
                <?php foreach ($manufacturers as $manufacturer): ?>
                    <option value="<?= (int) $manufacturer['manufacturer_id'] ?>"<?php if ((int) ($editingRecord['manufacturer_id'] ?? 0) === (int) $manufacturer['manufacturer_id']): ?> selected<?php endif; ?>>
                        <?= htmlspecialchars($manufacturer['name'], ENT_QUOTES, 'UTF-8') ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <label for="name">Model name</label>
            <input id="name" name="name" maxlength="100" value="<?= htmlspecialchars($editingRecord['name'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required>
            <label for="type">Type</label>
            <input id="type" name="type" maxlength="50" value="<?= htmlspecialchars($editingRecord['type'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required>
            <label for="wikipedia_url">Wikipedia URL</label>
            <input id="wikipedia_url" name="wikipedia_url" type="url" maxlength="255" value="<?= htmlspecialchars($editingRecord['wikipedia_url'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
        <?php else: ?>
            <label for="railroad_id">Railroad</label>
            <select id="railroad_id" name="railroad_id" required>
                <option value="">Select a railroad</option>
                <?php foreach ($railroads as $railroad): ?>
                    <option value="<?= (int) $railroad['railroad_id'] ?>"<?php if ((int) ($editingRecord['railroad_id'] ?? 0) === (int) $railroad['railroad_id']): ?> selected<?php endif; ?>>
                        <?= htmlspecialchars($railroad['name'], ENT_QUOTES, 'UTF-8') ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <label for="model_id">Model</label>
            <select id="model_id" name="model_id" required>
                <option value="">Select a model</option>
                <?php foreach ($models as $model): ?>
                    <option value="<?= (int) $model['model_id'] ?>"<?php if ((int) ($editingRecord['model_id'] ?? 0) === (int) $model['model_id']): ?> selected<?php endif; ?>>
                        <?= htmlspecialchars($model['manufacturer_name'] . ' ' . $model['name'], ENT_QUOTES, 'UTF-8') ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <label for="unit_number">Unit number</label>
            <input id="unit_number" name="unit_number" maxlength="20" value="<?= htmlspecialchars($editingRecord['unit_number'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required>
        <?php endif; ?>

        <button type="submit"><?= $editingRecord ? 'Update record' : 'Add record' ?></button>
        <?php if ($editingRecord): ?>
            <a href="/encyclopedia/manage.php?entity=<?= urlencode($entity) ?>">Cancel edit</a>
        <?php endif; ?>
    </form>

    <div class="record-table">
        <table>
            <thead>
                <tr>
                    <?php if ($entity === 'railroad'): ?>
                        <th scope="col">Railroad</th><th scope="col">Abbreviation</th>
                    <?php elseif ($entity === 'manufacturer'): ?>
                        <th scope="col">Manufacturer</th>
                    <?php elseif ($entity === 'model'): ?>
                        <th scope="col">Manufacturer</th><th scope="col">Model</th><th scope="col">Type</th>
                    <?php else: ?>
                        <th scope="col">Railroad</th><th scope="col">Unit</th><th scope="col">Model</th>
                    <?php endif; ?>
                    <th scope="col">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($records as $record): ?>
                    <tr>
                        <?php if ($entity === 'railroad'): ?>
                            <td><?= htmlspecialchars($record['name'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($record['abbreviation'], ENT_QUOTES, 'UTF-8') ?></td>
                        <?php elseif ($entity === 'manufacturer'): ?>
                            <td><?= htmlspecialchars($record['name'], ENT_QUOTES, 'UTF-8') ?></td>
                        <?php elseif ($entity === 'model'): ?>
                            <td><?= htmlspecialchars($record['manufacturer_name'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($record['name'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($record['type'], ENT_QUOTES, 'UTF-8') ?></td>
                        <?php else: ?>
                            <td><?= htmlspecialchars($record['railroad_name'] . ' (' . $record['railroad_abbreviation'] . ')', ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($record['unit_number'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($record['model_name'], ENT_QUOTES, 'UTF-8') ?></td>
                        <?php endif; ?>
                        <td class="management-actions">
                            <a href="/encyclopedia/manage.php?entity=<?= urlencode($entity) ?>&amp;id=<?= (int) $record['id'] ?>">Edit</a>
                            <form method="post" action="/encyclopedia/manage.php?entity=<?= urlencode($entity) ?>">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                                <input type="hidden" name="entity" value="<?= htmlspecialchars($entity, ENT_QUOTES, 'UTF-8') ?>">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int) $record['id'] ?>">
                                <button type="submit">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php
require $rootDirectory . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'footer.php';
