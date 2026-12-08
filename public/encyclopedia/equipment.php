<?php
$rootDirectory = dirname(dirname(__DIR__));

$pdo = require $rootDirectory . DIRECTORY_SEPARATOR
    . 'includes' . DIRECTORY_SEPARATOR . 'database-connection.php';

$statement = $pdo->query(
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
     ORDER BY Railroad.name, Equipment.unit_number'
);
$equipment = $statement->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = 'Equipment - Railfan Journal';
$encyclopediaSection = 'equipment';
require $rootDirectory . DIRECTORY_SEPARATOR
    . 'includes' . DIRECTORY_SEPARATOR . 'header.php';
?>
<section>
    <h1>Equipment</h1>

    <?php if (count($equipment) === 0): ?>
        <p>No individual equipment has been added yet.</p>
    <?php else: ?>
        <div class="record-table">
            <table>
                <thead>
                    <tr>
                        <th scope="col">Railroad</th>
                        <th scope="col">Unit</th>
                        <th scope="col">Manufacturer</th>
                        <th scope="col">Model</th>
                        <th scope="col">Type</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($equipment as $unit): ?>
                        <tr>
                            <td>
                                <?= htmlspecialchars($unit['railroad_name'], ENT_QUOTES, 'UTF-8') ?>
                                (<?= htmlspecialchars($unit['railroad_abbreviation'], ENT_QUOTES, 'UTF-8') ?>)
                            </td>
                            <td>
                                <a href="/encyclopedia/equipment-detail.php?id=<?= (int) $unit['equipment_id'] ?>">
                                    <?= htmlspecialchars($unit['unit_number'], ENT_QUOTES, 'UTF-8') ?>
                                </a>
                            </td>
                            <td><?= htmlspecialchars($unit['manufacturer_name'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($unit['model_name'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($unit['model_type'], ENT_QUOTES, 'UTF-8') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php
require $rootDirectory . DIRECTORY_SEPARATOR
    . 'includes' . DIRECTORY_SEPARATOR . 'footer.php';
