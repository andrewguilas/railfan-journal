<?php
$rootDirectory = dirname(dirname(__DIR__));

$stationCode = filter_input(INPUT_GET, 'code', FILTER_UNSAFE_RAW);
$stationCode = is_string($stationCode) ? trim($stationCode) : '';
$station = null;
$services = [];

$pdo = require $rootDirectory . DIRECTORY_SEPARATOR
    . 'includes' . DIRECTORY_SEPARATOR . 'database-connection.php';

if ($stationCode !== '' && strlen($stationCode) <= 10) {
    $statement = $pdo->prepare(
        'SELECT station_code, name, city, state, latitude, longitude, wikipedia_url
         FROM Station
         WHERE station_code = :station_code'
    );
    $statement->execute(['station_code' => $stationCode]);
    $station = $statement->fetch(PDO::FETCH_ASSOC);

    if ($station !== false) {
        $statement = $pdo->prepare(
            'SELECT DISTINCT Service.service_id, Service.name
             FROM Service
             INNER JOIN ServiceSegment
                ON Service.service_id = ServiceSegment.service_id
             INNER JOIN RouteSegment
                ON ServiceSegment.segment_id = RouteSegment.segment_id
             WHERE RouteSegment.station_a = :station_a
                OR RouteSegment.station_b = :station_b
             ORDER BY Service.name'
        );
        $statement->execute([
            'station_a' => $stationCode,
            'station_b' => $stationCode,
        ]);
        $services = $statement->fetchAll(PDO::FETCH_ASSOC);
    } else {
        $station = null;
    }
}

if ($station === null) {
    http_response_code(404);
}

$pageTitle = $station === null
    ? 'Station Not Found - Railfan Journal'
    : $station['name'] . ' - Railfan Journal';
$encyclopediaSection = 'stations';
require $rootDirectory . DIRECTORY_SEPARATOR
    . 'includes' . DIRECTORY_SEPARATOR . 'header.php';
?>
<section>
    <?php if ($station === null): ?>
        <h1>Station Not Found</h1>
        <p>The requested station does not exist.</p>
        <p><a href="/encyclopedia/stations.php">Back to stations</a></p>
    <?php else: ?>
        <h1><?= htmlspecialchars($station['name'], ENT_QUOTES, 'UTF-8') ?></h1>

        <dl class="record-details">
            <div>
                <dt>Station code</dt>
                <dd><?= htmlspecialchars($station['station_code'], ENT_QUOTES, 'UTF-8') ?></dd>
            </div>
            <div>
                <dt>City and state</dt>
                <dd>
                    <?= htmlspecialchars($station['city'], ENT_QUOTES, 'UTF-8') ?>,
                    <?= htmlspecialchars($station['state'], ENT_QUOTES, 'UTF-8') ?>
                </dd>
            </div>
            <div>
                <dt>Coordinates</dt>
                <dd>
                    <?= htmlspecialchars($station['latitude'], ENT_QUOTES, 'UTF-8') ?>,
                    <?= htmlspecialchars($station['longitude'], ENT_QUOTES, 'UTF-8') ?>
                </dd>
            </div>
            <?php if ($station['wikipedia_url'] !== null && $station['wikipedia_url'] !== ''): ?>
                <div>
                    <dt>Wikipedia</dt>
                    <dd>
                        <a
                            href="<?= htmlspecialchars($station['wikipedia_url'], ENT_QUOTES, 'UTF-8') ?>"
                            target="_blank"
                            rel="noopener noreferrer"
                        >View station article</a>
                    </dd>
                </div>
            <?php endif; ?>
        </dl>

        <h2>Routes that include this station</h2>
        <?php if (count($services) === 0): ?>
            <p>No routes include this station in their recorded segments.</p>
        <?php else: ?>
            <ul>
                <?php foreach ($services as $service): ?>
                    <li>
                        <a href="/encyclopedia/route-detail.php?id=<?= (int) $service['service_id'] ?>">
                            <?= htmlspecialchars($service['name'], ENT_QUOTES, 'UTF-8') ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <p><a href="/encyclopedia/stations.php">Back to stations</a></p>
    <?php endif; ?>
</section>
<?php
require $rootDirectory . DIRECTORY_SEPARATOR
    . 'includes' . DIRECTORY_SEPARATOR . 'footer.php';
