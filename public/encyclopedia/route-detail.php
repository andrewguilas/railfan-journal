<?php
$rootDirectory = dirname(dirname(__DIR__));

$serviceId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$serviceId = ($serviceId !== false && $serviceId !== null && $serviceId > 0)
    ? $serviceId
    : null;
$service = null;
$stations = [];

$pdo = require $rootDirectory . DIRECTORY_SEPARATOR
    . 'includes' . DIRECTORY_SEPARATOR . 'database-connection.php';

if ($serviceId !== null) {
    $statement = $pdo->prepare(
        'SELECT service_id, name, wikipedia_url
         FROM Service
         WHERE service_id = :service_id'
    );
    $statement->execute(['service_id' => $serviceId]);
    $service = $statement->fetch(PDO::FETCH_ASSOC);

    if ($service !== false) {
        $statement = $pdo->prepare(
            'SELECT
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
             FROM ServiceSegment
             INNER JOIN RouteSegment
                ON ServiceSegment.segment_id = RouteSegment.segment_id
             INNER JOIN Station AS StationA
                ON RouteSegment.station_a = StationA.station_code
             INNER JOIN Station AS StationB
                ON RouteSegment.station_b = StationB.station_code
             WHERE ServiceSegment.service_id = :service_id
             ORDER BY ServiceSegment.segment_order'
        );
        $statement->execute(['service_id' => $serviceId]);
        $segments = $statement->fetchAll(PDO::FETCH_ASSOC);

        foreach ($segments as $segment) {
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

            if (count($stations) === 0) {
                $stations = [$stationA, $stationB];
                continue;
            }

            $lastStation = $stations[count($stations) - 1];
            if ($lastStation['code'] === $stationA['code']) {
                $stations[] = $stationB;
            } elseif ($lastStation['code'] === $stationB['code']) {
                $stations[] = $stationA;
            } else {
                $stations[] = $stationA;
                $stations[] = $stationB;
            }
        }
    } else {
        $service = null;
    }
}

if ($service === null) {
    http_response_code(404);
}

$pageTitle = $service === null
    ? 'Route Not Found - Railfan Journal'
    : $service['name'] . ' Route - Railfan Journal';
$encyclopediaSection = 'routes';
require $rootDirectory . DIRECTORY_SEPARATOR
    . 'includes' . DIRECTORY_SEPARATOR . 'header.php';
?>
<section>
    <?php if ($service === null): ?>
        <h1>Route Not Found</h1>
        <p>The requested service route does not exist.</p>
        <p><a href="/encyclopedia/routes.php">Back to routes</a></p>
    <?php else: ?>
        <h1><?= htmlspecialchars($service['name'], ENT_QUOTES, 'UTF-8') ?></h1>
        <?php if ($service['wikipedia_url'] !== null && $service['wikipedia_url'] !== ''): ?>
            <p>
                <a
                    href="<?= htmlspecialchars($service['wikipedia_url'], ENT_QUOTES, 'UTF-8') ?>"
                    target="_blank"
                    rel="noopener noreferrer"
                >Wikipedia</a>
            </p>
        <?php endif; ?>

        <h2>Stations on this route</h2>
        <?php if (count($stations) === 0): ?>
            <p>No stations have been recorded for this route yet.</p>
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
                        <?php foreach ($stations as $station): ?>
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

        <p><a href="/encyclopedia/routes.php">Back to routes</a></p>
    <?php endif; ?>
</section>
<?php
require $rootDirectory . DIRECTORY_SEPARATOR
    . 'includes' . DIRECTORY_SEPARATOR . 'footer.php';
