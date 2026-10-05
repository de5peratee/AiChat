<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Ошибка сервера — Sopire</title>
    <link rel="icon" href="/img/favicon.svg" type="image/png">
    <link rel="stylesheet" href="/vendor/moonshine/assets/main.css">
    <style>
        body { display: flex; align-items: center; justify-content: center; min-height: 100vh; margin: 0; }
        .error-card { max-width: 32rem; padding: 2rem; text-align: center; }
        .error-code { font-size: 3.5rem; font-weight: 700; line-height: 1; opacity: .2; }
    </style>
</head>
<body>
<div class="box error-card space-elements">
    <div class="error-code">500</div>
    <h1 class="font-semibold text-lg">Ошибка сервера</h1>
    <p class="opacity-60">Что-то пошло не так. Мы уже записали это в журнал — попробуйте ещё раз.</p>
    <div>
        <a href="/admin" class="btn btn-primary">Вернуться на главную</a>
    </div>
</div>
</body>
</html>
