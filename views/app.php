<?php

declare(strict_types=1);

use Bootstrap\Core\Support\Vite;

?>
<?php /** @var string $appName */ ?>
<?php /** @var string $pageTitle */ ?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
</head>
<body data-app-name="<?= htmlspecialchars($appName, ENT_QUOTES, 'UTF-8') ?>">
<div id="app"></div>
<?php
Vite::asset(['resources/js/main.ts']);
?>
</body>
</html>
