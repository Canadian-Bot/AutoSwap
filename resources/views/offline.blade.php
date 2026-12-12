{{-- Shown by the service worker (public/sw.js) when a page can't load. Static: no user data, no DB. --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#047843">
    <meta name="robots" content="noindex">
    <title>You're offline · AutoSwap</title>
    <style>
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; font-family: system-ui, -apple-system, "Segoe UI", sans-serif; background: #f4f4f5; color: #18181b; padding: 24px; box-sizing: border-box; }
        .card { max-width: 380px; text-align: center; background: #fff; border-radius: 24px; padding: 32px 28px; box-shadow: 0 10px 30px rgba(0,0,0,.08); }
        img { width: 64px; height: 64px; border-radius: 16px; }
        h1 { font-size: 1.35rem; margin: 18px 0 8px; }
        p { color: #52525b; line-height: 1.5; margin: 0 0 20px; }
        button { background: #047843; color: #fff; border: 0; border-radius: 12px; padding: 12px 20px; font-size: 1rem; font-weight: 600; cursor: pointer; }
        @media (prefers-color-scheme: dark) { body { background: #18181b; color: #fafafa; } .card { background: #27272a; } p { color: #a1a1aa; } }
    </style>
</head>
<body>
    <main class="card">
        <img src="/icons/icon-192.png" alt="AutoSwap">
        <h1>You're offline</h1>
        <p>Check your data or Wi-Fi connection. AutoSwap will be right here when you're back online.</p>
        <button type="button" onclick="location.reload()">Try again</button>
    </main>
</body>
</html>
