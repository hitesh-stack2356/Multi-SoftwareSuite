<?php
$status = (int) ($code ?? 500);
[$heading, $explanation] = match ($status) {
    401 => ['Sign-in required', 'Sign in and try opening the page again.'],
    403 => ['Request blocked', 'The request was denied. If you were submitting a form, reload it and try again.'],
    405 => ['Request method not allowed', 'Open the page from its original link and submit the form again.'],
    413 => ['Upload too large', 'Choose a smaller file and try again.'],
    422 => ['Invalid form data', 'Check the fields and submit the form again.'],
    429 => ['Too many requests', 'Wait a moment and try again.'],
    503 => ['Service unavailable', 'The service is temporarily unavailable. Try again shortly.'],
    default => ['Request failed', 'The server could not complete this request. If it persists, share the error code and the page you were using with your administrator.'],
};
?>
<!doctype html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="robots" content="noindex">

    <title><?= esc($heading) ?> (<?= $status ?>)</title>

    <style>
        <?= preg_replace('#[\r\n\t ]+#', ' ', file_get_contents(__DIR__ . DIRECTORY_SEPARATOR . 'debug.css')) ?>
    </style>
</head>
<body>

    <div class="container text-center">

        <h1 class="headline"><?= esc($heading) ?></h1>

        <p>Error code <?= $status ?></p>
        <p class="lead"><?= esc($explanation) ?></p>

    </div>

</body>

</html>
