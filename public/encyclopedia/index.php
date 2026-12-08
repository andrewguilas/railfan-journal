<?php
$rootDirectory = dirname(dirname(__DIR__));

$pageTitle = 'Encyclopedia - Railfan Journal';
$encyclopediaSection = 'index';
require $rootDirectory . DIRECTORY_SEPARATOR
    . 'includes' . DIRECTORY_SEPARATOR . 'header.php';
?>
<section>
    <h1>Railroad Encyclopedia</h1>
    <p>Browse railroads, manufacturers, equipment models, and individual equipment.</p>
</section>
<?php
require $rootDirectory . DIRECTORY_SEPARATOR
    . 'includes' . DIRECTORY_SEPARATOR . 'footer.php';
