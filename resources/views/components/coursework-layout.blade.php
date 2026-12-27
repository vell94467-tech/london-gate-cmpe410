<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} | London Gate</title>
    <style>
        body { margin: 0; font: 1rem/1.55 system-ui, sans-serif; background: #f4f6fa; color: #17243d; }
        header { background: #17243d; padding: 1rem max(1rem, calc((100% - 44rem) / 2)); }
        header a { color: white; }
        main { margin: 2rem auto; max-width: 44rem; padding: 0 1rem; }
        form, article { padding: clamp(1rem, 4vw, 1.75rem); margin: 1rem 0; background: white; border-radius: .75rem; }
        label { display: block; font-weight: 650; }
        select, button { box-sizing: border-box; width: 100%; font: inherit; padding: .65rem; margin: .25rem 0 1rem; }
        button { background: #17243d; color: white; border: 0; border-radius: .4rem; cursor: pointer; }
        .error { color: #9e1c23; }
        .draft { white-space: pre-wrap; overflow-wrap: anywhere; }
    </style>
</head>
<body>
    <header><a href="{{ url('/admin/books') }}">Back to London Gate workspace</a></header>
    <main>{{ $slot }}</main>
</body>
</html>
