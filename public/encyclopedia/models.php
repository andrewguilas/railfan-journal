<?php
$rootDirectory = dirname(dirname(__DIR__));

$pdo = require $rootDirectory . DIRECTORY_SEPARATOR
    . 'includes' . DIRECTORY_SEPARATOR . 'database-connection.php';

$statement = $pdo->query(
    'SELECT
        EquipmentModel.model_id,
        EquipmentModel.name,
        EquipmentModel.type,
        EquipmentModel.wikipedia_url,
        Manufacturer.name AS manufacturer_name
     FROM EquipmentModel
     INNER JOIN Manufacturer
        ON EquipmentModel.manufacturer_id = Manufacturer.manufacturer_id
     ORDER BY Manufacturer.name, EquipmentModel.name'
);
$models = $statement->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = 'Equipment Models - Railfan Journal';
$encyclopediaSection = 'models';
require $rootDirectory . DIRECTORY_SEPARATOR
    . 'includes' . DIRECTORY_SEPARATOR . 'header.php';
?>
<section>
    <h1>Equipment Models</h1>

    <?php if (count($models) === 0): ?>
        <p>No equipment models have been added yet.</p>
    <?php else: ?>
        <div class="record-table">
            <table>
                <thead>
                    <tr>
                        <th scope="col">Manufacturer</th>
                        <th scope="col">Model</th>
                        <th scope="col">Type</th>
                        <th scope="col">Wikipedia</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($models as $model): ?>
                        <tr>
                            <td><?= htmlspecialchars($model['manufacturer_name'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($model['name'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($model['type'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td>
                                <?php if ($model['wikipedia_url'] !== null && $model['wikipedia_url'] !== ''): ?>
                                    <a
                                        href="<?= htmlspecialchars($model['wikipedia_url'], ENT_QUOTES, 'UTF-8') ?>"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                    >View</a>
                                <?php else: ?>
                                    <span>Not available</span>
                                <?php endif; ?>
                            </td>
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
