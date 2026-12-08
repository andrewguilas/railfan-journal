<?php
$userId = require dirname(dirname(__DIR__)) . DIRECTORY_SEPARATOR
    . 'includes' . DIRECTORY_SEPARATOR . 'require-login.php';

$pdo = require dirname(dirname(__DIR__)) . DIRECTORY_SEPARATOR
    . 'includes' . DIRECTORY_SEPARATOR . 'database-connection.php';

$statement = $pdo->prepare(
    'SELECT
        (SELECT COUNT(*) FROM Session WHERE user_id = :session_user_id) AS session_count,
        (SELECT COUNT(*) FROM Sighting WHERE user_id = :sighting_user_id) AS sighting_count,
        (SELECT COUNT(*) FROM Journey WHERE user_id = :journey_user_id) AS journey_count,
        (
            SELECT COUNT(*)
            FROM Ride
            INNER JOIN Journey ON Ride.journey_id = Journey.journey_id
            WHERE Journey.user_id = :ride_user_id
        ) AS ride_count,
        (
            SELECT COUNT(*)
            FROM Expense
            INNER JOIN Journey ON Expense.journey_id = Journey.journey_id
            WHERE Journey.user_id = :expense_user_id
        ) AS expense_count,
        (SELECT COUNT(*) FROM Photo WHERE user_id = :photo_user_id) AS photo_count'
);
$statement->execute([
    'session_user_id' => $userId,
    'sighting_user_id' => $userId,
    'journey_user_id' => $userId,
    'ride_user_id' => $userId,
    'expense_user_id' => $userId,
    'photo_user_id' => $userId,
]);
$counts = $statement->fetch(PDO::FETCH_ASSOC);

$pageTitle = 'My Journal - Railfan Journal';
require dirname(dirname(__DIR__)) . DIRECTORY_SEPARATOR
    . 'includes' . DIRECTORY_SEPARATOR . 'header.php';
?>
<section>
    <h1>My Journal</h1>
    <p>Your private records are shown here only for your account.</p>

    <dl class="record-counts">
        <div>
            <dt>Train-watching sessions</dt>
            <dd><?= (int) $counts['session_count'] ?></dd>
        </div>
        <div>
            <dt>Train sightings</dt>
            <dd><?= (int) $counts['sighting_count'] ?></dd>
        </div>
        <div>
            <dt>Journeys</dt>
            <dd><?= (int) $counts['journey_count'] ?></dd>
        </div>
        <div>
            <dt>Train rides</dt>
            <dd><?= (int) $counts['ride_count'] ?></dd>
        </div>
        <div>
            <dt>Expenses</dt>
            <dd><?= (int) $counts['expense_count'] ?></dd>
        </div>
        <div>
            <dt>Photos</dt>
            <dd><?= (int) $counts['photo_count'] ?></dd>
        </div>
    </dl>
</section>
<?php
require dirname(dirname(__DIR__)) . DIRECTORY_SEPARATOR
    . 'includes' . DIRECTORY_SEPARATOR . 'footer.php';
