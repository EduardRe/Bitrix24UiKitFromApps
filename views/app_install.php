<?php

declare(strict_types=1);
?>
<?php /** @var string $appName */ ?>
<?php /** @var string $pageTitle */ ?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
    <script src="//api.bitrix24.tech/api/v1/"></script>
</head>
<body>
<script>
    BX24.init(function(){
        BX24.installFinish();
    });
</script>
</body>
</html>