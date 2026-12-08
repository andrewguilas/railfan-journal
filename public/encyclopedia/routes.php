<?php
$rootDirectory = dirname(dirname(__DIR__));

$pdo = require $rootDirectory . DIRECTORY_SEPARATOR
    . 'includes' . DIRECTORY_SEPARATOR . 'database-connection.php';

$statement = $pdo->query(
    'SELECT
        Service.service_id,
        Service.name AS service_name,
        Service.wikipedia_url,
        ServiceSegment.segment_order,
        RouteSegment.segment_id,
        StationA.station_code AS station_a_code,
        StationA.name AS station_a_name,
        StationA.city AS station_a_city,
        StationA.state AS station_a_state,
        StationB.station_code AS station_b_code,
        StationB.name AS station_b_name,
        StationB.city AS station_b_city,
        StationB.state AS station_b_state
     FROM Service
     LEFT JOIN ServiceSegment
        ON Service.service_id = ServiceSegment.service_id
     LEFT JOIN RouteSegment
        ON ServiceSegment.segment_id = RouteSegment.segment_id
     LEFT JOIN Station AS StationA
        ON RouteSegment.station_a = StationA.station_code
     LEFT JOIN Station AS StationB
        ON RouteSegment.station_b = StationB.station_code
     ORDER BY Service.name, ServiceSegment.segment_order'
);
$segments = $statement->fetchAll(PDO::FETCH_ASSOC);

$services = [];
foreach ($segments as $segment) {
    $serviceId = (int) $segment['service_id'];
    if (!isset($services[$serviceId])) {
        $services[$serviceId] = [
            'id' => $serviceId,
            'name' => $segment['service_name'],
            'wikipedia_url' => $segment['wikipedia_url'],
            'segments' => [],
        ];
    }

    if ($segment['segment_id'] !== null) {
        $services[$serviceId]['segments'][] = $segment;
    }
}

foreach ($services as &$service) {
    $service['stations'] = [];
    foreach ($service['segments'] as $segment) {
        $stationA = [
            'code' => $segment['station_a_code'],
            'name' => $segment['station_a_name'],
            'city' => $segment['station_a_city'],
            'state' => $segment['station_a_state'],
        ];
        $stationB = [
            'code' => $segment['station_b_code'],
            'name' => $segment['station_b_name'],
            'city' => $segment['station_b_city'],
            'state' => $segment['station_b_state'],
        ];

        if (count($service['stations']) === 0) {
            $service['stations'] = [$stationA, $stationB];
            continue;
        }

        $lastStation = $service['stations'][count($service['stations']) - 1];
        if ($lastStation['code'] === $stationA['code']) {
            $service['stations'][] = $stationB;
        } elseif ($lastStation['code'] === $stationB['code']) {
            $service['stations'][] = $stationA;
        } else {
            $service['stations'][] = $stationA;
            $service['stations'][] = $stationB;
        }
    }
}
unset($service);

$pageTitle = 'Routes - Railfan Journal';
$encyclopediaSection = 'routes';
require $rootDirectory . DIRECTORY_SEPARATOR
    . 'includes' . DIRECTORY_SEPARATOR . 'header.php';
?>
<section>
    <h1>Amtrak Routes</h1>
    <p>Stations are listed in the order of the recorded route segments.</p>

    <?php if (count($services) === 0): ?>
        <p>No services have been added yet.</p>
    <?php else: ?>
        <?php foreach ($services as $service): ?>
            <section class="route-service">
                <h2>
                    <a href="/encyclopedia/route-detail.php?id=<?= (int) $service['id'] ?>">
                        <?= htmlspecialchars($service['name'], ENT_QUOTES, 'UTF-8') ?>
                    </a>
                </h2>
                <?php if ($service['wikipedia_url'] !== null && $service['wikipedia_url'] !== ''): ?>
                    <p>
                        <a
                            href="<?= htmlspecialchars($service['wikipedia_url'], ENT_QUOTES, 'UTF-8') ?>"
                            target="_blank"
                            rel="noopener noreferrer"
                        >Wikipedia</a>
                    </p>
                <?php endif; ?>

                <?php if (count($service['stations']) === 0): ?>
                    <p>No stations have been recorded for this service yet.</p>
                <?php else: ?>
                    <div class="record-table">
                        <table>
                            <thead>
                                <tr>
                                    <th scope="col">Station Code</th>
                                    <th scope="col">Station Name</th>
                                    <th scope="col">City</th>
                                    <th scope="col">State</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($service['stations'] as $station): ?>
                                    <tr>
                                        <td>
                                            <a href="/encyclopedia/station-detail.php?code=<?= urlencode($station['code']) ?>">
                                                <?= htmlspecialchars($station['code'], ENT_QUOTES, 'UTF-8') ?>
                                            </a>
                                        </td>
                                        <td><?= htmlspecialchars($station['name'], ENT_QUOTES, 'UTF-8') ?></td>
                                        <td><?= htmlspecialchars($station['city'], ENT_QUOTES, 'UTF-8') ?></td>
                                        <td><?= htmlspecialchars($station['state'], ENT_QUOTES, 'UTF-8') ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </section>
        <?php endforeach; ?>
    <?php endif; ?>
</section>
<?php
require $rootDirectory . DIRECTORY_SEPARATOR
    . 'includes' . DIRECTORY_SEPARATOR . 'footer.php';
