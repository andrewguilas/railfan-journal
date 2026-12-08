<?php
$rootDirectory = dirname(dirname(__DIR__));

$pdo = require $rootDirectory . DIRECTORY_SEPARATOR
    . 'includes' . DIRECTORY_SEPARATOR . 'database-connection.php';

$statement = $pdo->query(
    'SELECT station_code, name, city, state, latitude, longitude, wikipedia_url
     FROM Station
     ORDER BY state, city, name'
);
$stations = $statement->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = 'Stations - Railfan Journal';
$encyclopediaSection = 'stations';
require $rootDirectory . DIRECTORY_SEPARATOR
    . 'includes' . DIRECTORY_SEPARATOR . 'header.php';
?>
<section>
    <h1>Stations</h1>

    <?php if (count($stations) === 0): ?>
        <p>No stations have been added yet.</p>
    <?php else: ?>
        <div class="record-table">
            <table>
                <thead>
                    <tr>
                        <th scope="col">Code</th>
                        <th scope="col">Station</th>
                        <th scope="col">City</th>
                        <th scope="col">State</th>
                        <th scope="col">Wikipedia</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($stations as $station): ?>
                        <tr>
                            <td>
                                <a href="/encyclopedia/station-detail.php?code=<?= urlencode($station['station_code']) ?>">
                                    <?= htmlspecialchars($station['station_code'], ENT_QUOTES, 'UTF-8') ?>
                                </a>
                            </td>
                            <td><?= htmlspecialchars($station['name'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($station['city'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($station['state'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td>
                                <?php if ($station['wikipedia_url'] !== null && $station['wikipedia_url'] !== ''): ?>
                                    <a
                                        href="<?= htmlspecialchars($station['wikipedia_url'], ENT_QUOTES, 'UTF-8') ?>"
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
