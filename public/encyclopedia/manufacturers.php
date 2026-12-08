<?php
$rootDirectory = dirname(dirname(__DIR__));

$pdo = require $rootDirectory . DIRECTORY_SEPARATOR
    . 'includes' . DIRECTORY_SEPARATOR . 'database-connection.php';

$statement = $pdo->query(
    'SELECT manufacturer_id, name, wikipedia_url
     FROM Manufacturer
     ORDER BY name'
);
$manufacturers = $statement->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = 'Manufacturers - Railfan Journal';
$encyclopediaSection = 'manufacturers';
require $rootDirectory . DIRECTORY_SEPARATOR
    . 'includes' . DIRECTORY_SEPARATOR . 'header.php';
?>
<section>
    <h1>Manufacturers</h1>

    <?php if (count($manufacturers) === 0): ?>
        <p>No manufacturers have been added yet.</p>
    <?php else: ?>
        <div class="record-table">
            <table>
                <thead>
                    <tr>
                        <th scope="col">Manufacturer</th>
                        <th scope="col">Wikipedia</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($manufacturers as $manufacturer): ?>
                        <tr>
                            <td><?= htmlspecialchars($manufacturer['name'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td>
                                <?php if ($manufacturer['wikipedia_url'] !== null && $manufacturer['wikipedia_url'] !== ''): ?>
                                    <a
                                        href="<?= htmlspecialchars($manufacturer['wikipedia_url'], ENT_QUOTES, 'UTF-8') ?>"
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
