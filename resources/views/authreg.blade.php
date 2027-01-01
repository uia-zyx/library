<!doctype html>
<html lang="ru">
<head><meta charset="utf-8"><title>Library</title></head>
<body style="font-family: sans-serif; color: #172f2c; padding: 24px;">
    <h1>Library</h1>
    <h2>Здравствуйте, {{ $user->first_name }}!</h2>
    <p>Чтобы {{ $registration ? 'подтвердить учётную запись' : 'войти в библиотеку' }}, нажмите на ссылку:</p>
    <p><a style="display: inline-block; padding: 12px 20px; background: #1e5945; color: white; text-decoration: none;" href="{{ $url }}">{{ $registration ? 'Подтвердить' : 'Войти' }}</a></p>
    <p>Ссылка действует 20 минут и только один раз. Если это были не вы, просто проигнорируйте письмо.</p>
</body>
</html>
