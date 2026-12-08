<?php
$rootDirectory = dirname(dirname(__DIR__));

$pdo = require $rootDirectory . DIRECTORY_SEPARATOR
    . 'includes' . DIRECTORY_SEPARATOR . 'database-connection.php';

$statement = $pdo->query(
    'SELECT railroad_id, name, abbreviation, wikipedia_url
     FROM Railroad
     ORDER BY name'
);
$railroads = $statement->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = 'Railroads - Railfan Journal';
$encyclopediaSection = 'railroads';
require $rootDirectory . DIRECTORY_SEPARATOR
    . 'includes' . DIRECTORY_SEPARATOR . 'header.php';
?>
<section>
    <h1>Railroads</h1>

    <?php if (count($railroads) === 0): ?>
        <p>No railroads have been added yet.</p>
    <?php else: ?>
        <div class="record-table">
            <table>
                <thead>
                    <tr>
                        <th scope="col">Railroad</th>
                        <th scope="col">Abbreviation</th>
                        <th scope="col">Wikipedia</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($railroads as $railroad): ?>
                        <tr>
                            <td><?= htmlspecialchars($railroad['name'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($railroad['abbreviation'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td>
                                <?php if ($railroad['wikipedia_url'] !== null && $railroad['wikipedia_url'] !== ''): ?>
                                    <a
                                        href="<?= htmlspecialchars($railroad['wikipedia_url'], ENT_QUOTES, 'UTF-8') ?>"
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
