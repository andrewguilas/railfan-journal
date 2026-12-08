<?php
$rootDirectory = dirname(dirname(__DIR__));

$equipmentId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

$pdo = require $rootDirectory . DIRECTORY_SEPARATOR
    . 'includes' . DIRECTORY_SEPARATOR . 'database-connection.php';

if ($equipmentId === false || $equipmentId === null || $equipmentId < 1) {
    http_response_code(404);
    $equipment = null;
} else {
    $statement = $pdo->prepare(
        'SELECT
            Equipment.equipment_id,
            Equipment.unit_number,
            EquipmentModel.name AS model_name,
            EquipmentModel.type AS model_type,
            Manufacturer.name AS manufacturer_name,
            Railroad.name AS railroad_name,
            Railroad.abbreviation AS railroad_abbreviation
         FROM Equipment
         INNER JOIN EquipmentModel
            ON Equipment.model_id = EquipmentModel.model_id
         INNER JOIN Manufacturer
            ON EquipmentModel.manufacturer_id = Manufacturer.manufacturer_id
         INNER JOIN Railroad
            ON Equipment.railroad_id = Railroad.railroad_id
         WHERE Equipment.equipment_id = :equipment_id'
    );
    $statement->execute(['equipment_id' => $equipmentId]);
    $equipment = $statement->fetch(PDO::FETCH_ASSOC);

    if ($equipment === false) {
        http_response_code(404);
        $equipment = null;
    }
}

$pageTitle = $equipment === null
    ? 'Equipment Not Found - Railfan Journal'
    : $equipment['railroad_name'] . ' ' . $equipment['unit_number'] . ' - Railfan Journal';
$encyclopediaSection = 'equipment';
require $rootDirectory . DIRECTORY_SEPARATOR
    . 'includes' . DIRECTORY_SEPARATOR . 'header.php';
?>
<section>
    <?php if ($equipment === null): ?>
        <h1>Equipment Not Found</h1>
        <p>The requested equipment record does not exist.</p>
        <p><a href="/encyclopedia/equipment.php">Back to equipment</a></p>
    <?php else: ?>
        <h1>
            <?= htmlspecialchars($equipment['railroad_name'], ENT_QUOTES, 'UTF-8') ?>
            Unit <?= htmlspecialchars($equipment['unit_number'], ENT_QUOTES, 'UTF-8') ?>
        </h1>

        <dl class="record-details">
            <div>
                <dt>Railroad</dt>
                <dd>
                    <?= htmlspecialchars($equipment['railroad_name'], ENT_QUOTES, 'UTF-8') ?>
                    (<?= htmlspecialchars($equipment['railroad_abbreviation'], ENT_QUOTES, 'UTF-8') ?>)
                </dd>
            </div>
            <div>
                <dt>Manufacturer</dt>
                <dd><?= htmlspecialchars($equipment['manufacturer_name'], ENT_QUOTES, 'UTF-8') ?></dd>
            </div>
            <div>
                <dt>Model</dt>
                <dd><?= htmlspecialchars($equipment['model_name'], ENT_QUOTES, 'UTF-8') ?></dd>
            </div>
            <div>
                <dt>Type</dt>
                <dd><?= htmlspecialchars($equipment['model_type'], ENT_QUOTES, 'UTF-8') ?></dd>
            </div>
        </dl>

        <p><a href="/encyclopedia/equipment.php">Back to equipment</a></p>
    <?php endif; ?>
</section>
<?php
require $rootDirectory . DIRECTORY_SEPARATOR
    . 'includes' . DIRECTORY_SEPARATOR . 'footer.php';
