<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>接案模板庫</title>
    @viteReactRefresh
    {{-- Single entry — pages are lazy-loaded by app.jsx's resolver,
         which globs both project Pages/ and modules/*/resources/js/Pages/. --}}
    @vite('resources/js/app.jsx')
    @inertiaHead
</head>
<body>
    @inertia
</body>
</html>
