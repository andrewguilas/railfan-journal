<?php
$rootDirectory = dirname(dirname(__DIR__));
require $rootDirectory . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'require-login.php';

$pdo = require $rootDirectory . DIRECTORY_SEPARATOR
    . 'includes' . DIRECTORY_SEPARATOR . 'database-connection.php';

$allowedEntities = ['station', 'service', 'segment', 'route'];
$entityLabels = [
    'station' => 'Stations',
    'service' => 'Services',
    'segment' => 'Physical Segments',
    'route' => 'Service Route Order',
];
$entity = $_GET['entity'] ?? 'station';
$entity = is_string($entity) && in_array($entity, $allowedEntities, true)
    ? $entity
    : 'station';
$errors = [];
$successMessage = '';
$editId = $_GET['id'] ?? '';
$editId = is_string($editId) ? $editId : '';

$readText = function ($key, $maximum) {
    $value = $_POST[$key] ?? '';
    if (!is_string($value)) {
        return '';
    }

    $value = trim($value);
    return $value !== '' && strlen($value) <= $maximum ? $value : '';
};

$readUrl = function ($key) use (&$errors) {
    $value = $_POST[$key] ?? '';
    $value = is_string($value) ? trim($value) : '';
    if ($value === '') {
        return null;
    }

    $scheme = parse_url($value, PHP_URL_SCHEME);
    if (strlen($value) > 255 || filter_var($value, FILTER_VALIDATE_URL) === false
        || !in_array(strtolower((string) $scheme), ['http', 'https'], true)) {
        $errors[] = 'Enter a valid HTTP or HTTPS Wikipedia URL.';
        return null;
    }

    return $value;
};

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

        try {
            if ($action === 'delete') {
                if ($entity === 'station') {
                    $stationCode = $_POST['station_code'] ?? '';
                    $stationCode = is_string($stationCode) ? trim($stationCode) : '';
                    $statement = $pdo->prepare(
                        'DELETE FROM Station WHERE station_code = :station_code'
                    );
                    $statement->execute(['station_code' => $stationCode]);
                } elseif ($entity === 'route') {
                    $serviceId = filter_var($_POST['service_id'] ?? null, FILTER_VALIDATE_INT);
                    $segmentId = filter_var($_POST['segment_id'] ?? null, FILTER_VALIDATE_INT);
                    if ($serviceId === false || $serviceId === null || $serviceId < 1
                        || $segmentId === false || $segmentId === null || $segmentId < 1) {
                        $errors[] = 'Invalid service route record.';
                    } else {
                        $statement = $pdo->prepare(
                            'DELETE FROM ServiceSegment
                             WHERE service_id = :service_id AND segment_id = :segment_id'
                        );
                        $statement->execute([
                            'service_id' => $serviceId,
                            'segment_id' => $segmentId,
                        ]);
                    }
                } else {
                    $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
                    if ($id === false || $id === null || $id < 1) {
                        $errors[] = 'Invalid record ID.';
                    } else {
                        $tableAndColumn = [
                            'service' => ['Service', 'service_id'],
                            'segment' => ['RouteSegment', 'segment_id'],
                        ];
                        [$table, $column] = $tableAndColumn[$entity];
                        $statement = $pdo->prepare(
                            "DELETE FROM {$table} WHERE {$column} = :id"
                        );
                        $statement->execute(['id' => $id]);
                    }
                }

                if (!$errors) {
                    if ($statement->rowCount() === 1) {
                        $successMessage = 'Record deleted.';
                    } else {
                        $errors[] = 'The record no longer exists.';
                    }
                }
            } elseif ($action === 'add' || $action === 'update') {
                if ($entity === 'station') {
                    $stationCode = $readText('station_code', 10);
                    $originalCode = $_POST['original_station_code'] ?? '';
                    $originalCode = is_string($originalCode) ? trim($originalCode) : '';
                    $name = $readText('name', 100);
                    $city = $readText('city', 100);
                    $state = $readText('state', 50);
                    $latitudeInput = $_POST['latitude'] ?? '';
                    $longitudeInput = $_POST['longitude'] ?? '';
                    $latitude = is_string($latitudeInput) ? trim($latitudeInput) : '';
                    $longitude = is_string($longitudeInput) ? trim($longitudeInput) : '';
                    $wikipediaUrl = $readUrl('wikipedia_url');

                    if (!preg_match('/\A[A-Za-z0-9_-]{1,10}\z/', $stationCode)) {
                        $errors[] = 'Station code must use 1 to 10 letters, numbers, underscores, or hyphens.';
                    }
                    if ($name === '' || $city === '' || $state === '') {
                        $errors[] = 'Station name, city, and state are required.';
                    }
                    if (!is_numeric($latitude) || (float) $latitude < -90 || (float) $latitude > 90) {
                        $errors[] = 'Latitude must be between -90 and 90.';
                    }
                    if (!is_numeric($longitude) || (float) $longitude < -180 || (float) $longitude > 180) {
                        $errors[] = 'Longitude must be between -180 and 180.';
                    }
                    if ($action === 'update' && $originalCode === '') {
                        $errors[] = 'The original station code is missing.';
                    }

                    if (!$errors) {
                        if ($action === 'add') {
                            $statement = $pdo->prepare(
                                'INSERT INTO Station
                                    (station_code, name, city, state, latitude, longitude, wikipedia_url)
                                 VALUES
                                    (:station_code, :name, :city, :state, :latitude, :longitude, :wikipedia_url)'
                            );
                        } else {
                            $statement = $pdo->prepare(
                                'UPDATE Station
                                 SET station_code = :station_code,
                                     name = :name,
                                     city = :city,
                                     state = :state,
                                     latitude = :latitude,
                                     longitude = :longitude,
                                     wikipedia_url = :wikipedia_url
                                 WHERE station_code = :original_code'
                            );
                        }
                        $values = [
                            'station_code' => $stationCode,
                            'name' => $name,
                            'city' => $city,
                            'state' => $state,
                            'latitude' => (float) $latitude,
                            'longitude' => (float) $longitude,
                            'wikipedia_url' => $wikipediaUrl,
                        ];
                        if ($action === 'update') {
                            $values['original_code'] = $originalCode;
                        }
                        $statement->execute($values);
                    }
                } elseif ($entity === 'service') {
                    $name = $readText('name', 100);
                    $wikipediaUrl = $readUrl('wikipedia_url');
                    $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);

                    if ($name === '') {
                        $errors[] = 'Service name is required and must be 100 characters or fewer.';
                    } elseif ($action === 'update' && ($id === false || $id === null || $id < 1)) {
                        $errors[] = 'Invalid service ID.';
                    }

                    if (!$errors) {
                        if ($action === 'add') {
                            $statement = $pdo->prepare(
                                'INSERT INTO Service (name, wikipedia_url)
                                 VALUES (:name, :wikipedia_url)'
                            );
                        } else {
                            $statement = $pdo->prepare(
                                'UPDATE Service
                                 SET name = :name, wikipedia_url = :wikipedia_url
                                 WHERE service_id = :id'
                            );
                        }
                        $values = ['name' => $name, 'wikipedia_url' => $wikipediaUrl];
                        if ($action === 'update') {
                            $values['id'] = $id;
                        }
                        $statement->execute($values);
                    }
                } elseif ($entity === 'segment') {
                    $stationA = $readText('station_a', 10);
                    $stationB = $readText('station_b', 10);
                    $distanceInput = $_POST['distance'] ?? '';
                    $distance = is_string($distanceInput) ? trim($distanceInput) : '';
                    $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);

                    if ($stationA === '' || $stationB === '' || $stationA === $stationB) {
                        $errors[] = 'Choose two different stations for the segment.';
                    }
                    if (!is_numeric($distance) || (float) $distance <= 0
                        || (float) $distance > 999999.99) {
                        $errors[] = 'Segment distance must be greater than 0 and no more than 999999.99 miles.';
                    }
                    if ($action === 'update' && ($id === false || $id === null || $id < 1)) {
                        $errors[] = 'Invalid segment ID.';
                    }

                    if (!$errors) {
                        if ($action === 'add') {
                            $statement = $pdo->prepare(
                                'INSERT INTO RouteSegment (station_a, station_b, distance)
                                 VALUES (:station_a, :station_b, :distance)'
                            );
                        } else {
                            $statement = $pdo->prepare(
                                'UPDATE RouteSegment
                                 SET station_a = :station_a,
                                     station_b = :station_b,
                                     distance = :distance
                                 WHERE segment_id = :id'
                            );
                        }
                        $values = [
                            'station_a' => $stationA,
                            'station_b' => $stationB,
                            'distance' => (float) $distance,
                        ];
                        if ($action === 'update') {
                            $values['id'] = $id;
                        }
                        $statement->execute($values);
                    }
                } else {
                    $serviceId = filter_var($_POST['service_id'] ?? null, FILTER_VALIDATE_INT);
                    $segmentId = filter_var($_POST['segment_id'] ?? null, FILTER_VALIDATE_INT);
                    $orderInput = $_POST['segment_order'] ?? '';
                    $segmentOrder = filter_var($orderInput, FILTER_VALIDATE_INT);
                    $originalServiceId = filter_var(
                        $_POST['original_service_id'] ?? null,
                        FILTER_VALIDATE_INT
                    );
                    $originalSegmentId = filter_var(
                        $_POST['original_segment_id'] ?? null,
                        FILTER_VALIDATE_INT
                    );

                    if ($serviceId === false || $serviceId === null || $serviceId < 1
                        || $segmentId === false || $segmentId === null || $segmentId < 1) {
                        $errors[] = 'Choose a service and a physical segment.';
                    }
                    if ($segmentOrder === false || $segmentOrder === null || $segmentOrder < 1) {
                        $errors[] = 'Segment order must be a positive whole number.';
                    }
                    if ($action === 'update'
                        && ($originalServiceId === false || $originalServiceId === null
                            || $originalServiceId < 1
                            || $originalSegmentId === false || $originalSegmentId === null
                            || $originalSegmentId < 1)) {
                        $errors[] = 'The original route assignment is missing.';
                    }

                    if (!$errors) {
                        if ($action === 'add') {
                            $statement = $pdo->prepare(
                                'INSERT INTO ServiceSegment (service_id, segment_id, segment_order)
                                 VALUES (:service_id, :segment_id, :segment_order)'
                            );
                        } else {
                            $statement = $pdo->prepare(
                                'UPDATE ServiceSegment
                                 SET service_id = :service_id,
                                     segment_id = :segment_id,
                                     segment_order = :segment_order
                                 WHERE service_id = :original_service_id
                                   AND segment_id = :original_segment_id'
                            );
                        }
                        $values = [
                            'service_id' => $serviceId,
                            'segment_id' => $segmentId,
                            'segment_order' => $segmentOrder,
                        ];
                        if ($action === 'update') {
                            $values['original_service_id'] = $originalServiceId;
                            $values['original_segment_id'] = $originalSegmentId;
                        }
                        $statement->execute($values);
                    }
                }

                if (!$errors) {
                    $successMessage = $action === 'add' ? 'Record added.' : 'Record updated.';
                }
            } else {
                $errors[] = 'Invalid action.';
            }
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                $errors[] = 'The record could not be saved or deleted because of duplicate or related records.';
            } else {
                error_log('Station or route management failed: ' . $exception->getMessage());
                $errors[] = 'We could not complete that database operation.';
            }
        }
    }
}

$stations = $pdo->query(
    'SELECT station_code, name FROM Station ORDER BY state, city, name'
)->fetchAll(PDO::FETCH_ASSOC);
$services = $pdo->query(
    'SELECT service_id, name FROM Service ORDER BY name'
)->fetchAll(PDO::FETCH_ASSOC);
$segments = $pdo->query(
    'SELECT RouteSegment.segment_id,
            RouteSegment.station_a,
            RouteSegment.station_b,
            RouteSegment.distance,
            StationA.name AS station_a_name,
            StationB.name AS station_b_name
     FROM RouteSegment
     INNER JOIN Station AS StationA ON RouteSegment.station_a = StationA.station_code
     INNER JOIN Station AS StationB ON RouteSegment.station_b = StationB.station_code
     ORDER BY StationA.name, StationB.name'
)->fetchAll(PDO::FETCH_ASSOC);

if ($entity === 'station') {
    $records = $pdo->query(
        'SELECT station_code AS id, station_code, name, city, state, latitude, longitude, wikipedia_url
         FROM Station ORDER BY state, city, name'
    )->fetchAll(PDO::FETCH_ASSOC);
} elseif ($entity === 'service') {
    $records = $pdo->query(
        'SELECT service_id AS id, name, wikipedia_url
         FROM Service ORDER BY name'
    )->fetchAll(PDO::FETCH_ASSOC);
} elseif ($entity === 'segment') {
    $records = $pdo->query(
        'SELECT RouteSegment.segment_id AS id,
                RouteSegment.station_a,
                RouteSegment.station_b,
                RouteSegment.distance,
                StationA.name AS station_a_name,
                StationB.name AS station_b_name
         FROM RouteSegment
         INNER JOIN Station AS StationA ON RouteSegment.station_a = StationA.station_code
         INNER JOIN Station AS StationB ON RouteSegment.station_b = StationB.station_code
         ORDER BY StationA.name, StationB.name'
    )->fetchAll(PDO::FETCH_ASSOC);
} else {
    $records = $pdo->query(
        'SELECT CONCAT(ServiceSegment.service_id, \':\', ServiceSegment.segment_id) AS id,
                ServiceSegment.service_id,
                ServiceSegment.segment_id,
                ServiceSegment.segment_order,
                Service.name AS service_name,
                RouteSegment.station_a,
                RouteSegment.station_b,
                StationA.name AS station_a_name,
                StationB.name AS station_b_name
         FROM ServiceSegment
         INNER JOIN Service ON ServiceSegment.service_id = Service.service_id
         INNER JOIN RouteSegment ON ServiceSegment.segment_id = RouteSegment.segment_id
         INNER JOIN Station AS StationA ON RouteSegment.station_a = StationA.station_code
         INNER JOIN Station AS StationB ON RouteSegment.station_b = StationB.station_code
         ORDER BY Service.name, ServiceSegment.segment_order'
    )->fetchAll(PDO::FETCH_ASSOC);
}

$editingRecord = null;
if ($editId !== '') {
    foreach ($records as $record) {
        if ((string) $record['id'] === $editId) {
            $editingRecord = $record;
            break;
        }
    }
}

$pageTitle = 'Manage Stations and Routes - Railfan Journal';
$encyclopediaSection = 'manage-routes';
require $rootDirectory . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'header.php';
?>
<section>
    <h1>Manage Stations and Routes</h1>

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

    <nav class="management-types" aria-label="Station and route record type">
        <?php foreach ($allowedEntities as $allowedEntity): ?>
            <a href="/encyclopedia/manage-routes.php?entity=<?= urlencode($allowedEntity) ?>"<?php if ($entity === $allowedEntity): ?> aria-current="page"<?php endif; ?>>
                <?= htmlspecialchars($entityLabels[$allowedEntity], ENT_QUOTES, 'UTF-8') ?>
            </a>
        <?php endforeach; ?>
    </nav>

    <h2><?= htmlspecialchars($entityLabels[$entity], ENT_QUOTES, 'UTF-8') ?></h2>

    <?php if (($entity === 'segment' && count($stations) < 2)
        || ($entity === 'route' && (count($services) === 0 || count($segments) === 0))): ?>
        <p>Add the required stations, services, and physical segments before creating these route records.</p>
    <?php endif; ?>

    <form class="management-form" method="post" action="/encyclopedia/manage-routes.php?entity=<?= urlencode($entity) ?>">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="entity" value="<?= htmlspecialchars($entity, ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="action" value="<?= $editingRecord ? 'update' : 'add' ?>">

        <?php if ($entity === 'station'): ?>
            <?php if ($editingRecord): ?>
                <input type="hidden" name="original_station_code" value="<?= htmlspecialchars($editingRecord['station_code'], ENT_QUOTES, 'UTF-8') ?>">
            <?php endif; ?>
            <label for="station_code">Station code</label>
            <input id="station_code" name="station_code" maxlength="10" value="<?= htmlspecialchars($editingRecord['station_code'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required>
            <label for="name">Station name</label>
            <input id="name" name="name" maxlength="100" value="<?= htmlspecialchars($editingRecord['name'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required>
            <label for="city">City</label>
            <input id="city" name="city" maxlength="100" value="<?= htmlspecialchars($editingRecord['city'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required>
            <label for="state">State</label>
            <input id="state" name="state" maxlength="50" value="<?= htmlspecialchars($editingRecord['state'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required>
            <label for="latitude">Latitude</label>
            <input id="latitude" name="latitude" type="number" step="any" min="-90" max="90" value="<?= htmlspecialchars((string) ($editingRecord['latitude'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required>
            <label for="longitude">Longitude</label>
            <input id="longitude" name="longitude" type="number" step="any" min="-180" max="180" value="<?= htmlspecialchars((string) ($editingRecord['longitude'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required>
            <label for="wikipedia_url">Wikipedia URL</label>
            <input id="wikipedia_url" name="wikipedia_url" type="url" maxlength="255" value="<?= htmlspecialchars($editingRecord['wikipedia_url'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
        <?php elseif ($entity === 'service'): ?>
            <?php if ($editingRecord): ?>
                <input type="hidden" name="id" value="<?= (int) $editingRecord['id'] ?>">
            <?php endif; ?>
            <label for="name">Service name</label>
            <input id="name" name="name" maxlength="100" value="<?= htmlspecialchars($editingRecord['name'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required>
            <label for="wikipedia_url">Wikipedia URL</label>
            <input id="wikipedia_url" name="wikipedia_url" type="url" maxlength="255" value="<?= htmlspecialchars($editingRecord['wikipedia_url'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
        <?php elseif ($entity === 'segment'): ?>
            <?php if ($editingRecord): ?>
                <input type="hidden" name="id" value="<?= (int) $editingRecord['id'] ?>">
            <?php endif; ?>
            <label for="station_a">First station</label>
            <select id="station_a" name="station_a" required>
                <option value="">Select a station</option>
                <?php foreach ($stations as $station): ?>
                    <option value="<?= htmlspecialchars($station['station_code'], ENT_QUOTES, 'UTF-8') ?>"<?php if (($editingRecord['station_a'] ?? '') === $station['station_code']): ?> selected<?php endif; ?>>
                        <?= htmlspecialchars($station['name'] . ' (' . $station['station_code'] . ')', ENT_QUOTES, 'UTF-8') ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <label for="station_b">Second station</label>
            <select id="station_b" name="station_b" required>
                <option value="">Select a station</option>
                <?php foreach ($stations as $station): ?>
                    <option value="<?= htmlspecialchars($station['station_code'], ENT_QUOTES, 'UTF-8') ?>"<?php if (($editingRecord['station_b'] ?? '') === $station['station_code']): ?> selected<?php endif; ?>>
                        <?= htmlspecialchars($station['name'] . ' (' . $station['station_code'] . ')', ENT_QUOTES, 'UTF-8') ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <label for="distance">Distance (miles)</label>
            <input id="distance" name="distance" type="number" step="0.01" min="0.01" max="999999.99" value="<?= htmlspecialchars((string) ($editingRecord['distance'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required>
        <?php else: ?>
            <?php if ($editingRecord): ?>
                <input type="hidden" name="original_service_id" value="<?= (int) $editingRecord['service_id'] ?>">
                <input type="hidden" name="original_segment_id" value="<?= (int) $editingRecord['segment_id'] ?>">
            <?php endif; ?>
            <label for="service_id">Service</label>
            <select id="service_id" name="service_id" required>
                <option value="">Select a service</option>
                <?php foreach ($services as $service): ?>
                    <option value="<?= (int) $service['service_id'] ?>"<?php if ((int) ($editingRecord['service_id'] ?? 0) === (int) $service['service_id']): ?> selected<?php endif; ?>>
                        <?= htmlspecialchars($service['name'], ENT_QUOTES, 'UTF-8') ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <label for="segment_id">Physical segment</label>
            <select id="segment_id" name="segment_id" required>
                <option value="">Select a segment</option>
                <?php foreach ($segments as $segment): ?>
                    <option value="<?= (int) $segment['segment_id'] ?>"<?php if ((int) ($editingRecord['segment_id'] ?? 0) === (int) $segment['segment_id']): ?> selected<?php endif; ?>>
                        <?= htmlspecialchars(
                            $segment['station_a_name'] . ' (' . $segment['station_a'] . ') to '
                                . $segment['station_b_name'] . ' (' . $segment['station_b'] . ')',
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <label for="segment_order">Position in service route</label>
            <input id="segment_order" name="segment_order" type="number" step="1" min="1" value="<?= htmlspecialchars((string) ($editingRecord['segment_order'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required>
        <?php endif; ?>

        <button type="submit"><?= $editingRecord ? 'Update record' : 'Add record' ?></button>
        <?php if ($editingRecord): ?>
            <a href="/encyclopedia/manage-routes.php?entity=<?= urlencode($entity) ?>">Cancel edit</a>
        <?php endif; ?>
    </form>

    <div class="record-table">
        <table>
            <thead>
                <tr>
                    <?php if ($entity === 'station'): ?>
                        <th scope="col">Code</th><th scope="col">Station</th><th scope="col">City</th><th scope="col">State</th>
                    <?php elseif ($entity === 'service'): ?>
                        <th scope="col">Service</th>
                    <?php elseif ($entity === 'segment'): ?>
                        <th scope="col">First station</th><th scope="col">Second station</th><th scope="col">Distance (miles)</th>
                    <?php else: ?>
                        <th scope="col">Service</th><th scope="col">Order</th><th scope="col">Segment</th>
                    <?php endif; ?>
                    <th scope="col">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($records as $record): ?>
                    <tr>
                        <?php if ($entity === 'station'): ?>
                            <td><?= htmlspecialchars($record['station_code'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($record['name'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($record['city'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($record['state'], ENT_QUOTES, 'UTF-8') ?></td>
                        <?php elseif ($entity === 'service'): ?>
                            <td><?= htmlspecialchars($record['name'], ENT_QUOTES, 'UTF-8') ?></td>
                        <?php elseif ($entity === 'segment'): ?>
                            <td><?= htmlspecialchars($record['station_a_name'] . ' (' . $record['station_a'] . ')', ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($record['station_b_name'] . ' (' . $record['station_b'] . ')', ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars(number_format((float) $record['distance'], 2), ENT_QUOTES, 'UTF-8') ?></td>
                        <?php else: ?>
                            <td><?= htmlspecialchars($record['service_name'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= (int) $record['segment_order'] ?></td>
                            <td><?= htmlspecialchars($record['station_a_name'] . ' (' . $record['station_a'] . ') to ' . $record['station_b_name'] . ' (' . $record['station_b'] . ')', ENT_QUOTES, 'UTF-8') ?></td>
                        <?php endif; ?>
                        <td class="management-actions">
                            <a href="/encyclopedia/manage-routes.php?entity=<?= urlencode($entity) ?>&amp;id=<?= urlencode((string) $record['id']) ?>">Edit</a>
                            <form method="post" action="/encyclopedia/manage-routes.php?entity=<?= urlencode($entity) ?>">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                                <input type="hidden" name="entity" value="<?= htmlspecialchars($entity, ENT_QUOTES, 'UTF-8') ?>">
                                <input type="hidden" name="action" value="delete">
                                <?php if ($entity === 'station'): ?>
                                    <input type="hidden" name="station_code" value="<?= htmlspecialchars($record['station_code'], ENT_QUOTES, 'UTF-8') ?>">
                                <?php elseif ($entity === 'route'): ?>
                                    <input type="hidden" name="service_id" value="<?= (int) $record['service_id'] ?>">
                                    <input type="hidden" name="segment_id" value="<?= (int) $record['segment_id'] ?>">
                                <?php else: ?>
                                    <input type="hidden" name="id" value="<?= (int) $record['id'] ?>">
                                <?php endif; ?>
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
