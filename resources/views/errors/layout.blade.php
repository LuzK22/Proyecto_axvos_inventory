<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('code') · AXVOS INVENTORY</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        html, body {
            height: 100%;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            background: #0d1b2a;
            color: #ffffff;
        }
        body {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.5rem;
            text-align: center;
        }
        .wrap {
            max-width: 540px;
            width: 100%;
        }
        .brand {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.75rem;
            margin-bottom: 2.5rem;
        }
        .logo {
            width: 48px;
            height: 54px;
            background: linear-gradient(135deg, #00b4d8 0%, #0077b6 100%);
            clip-path: polygon(50% 0, 100% 25%, 100% 75%, 50% 100%, 0 75%, 0 25%);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            font-size: 1.1rem;
            letter-spacing: 0.5px;
            color: #fff;
        }
        .brand-name {
            font-size: 1.15rem;
            font-weight: 700;
            letter-spacing: 1.5px;
        }
        .code {
            font-size: clamp(5rem, 18vw, 8rem);
            font-weight: 800;
            color: #00b4d8;
            line-height: 1;
            margin-bottom: 0.5rem;
        }
        .title {
            font-size: 1.5rem;
            font-weight: 600;
            margin-bottom: 0.75rem;
        }
        .message {
            font-size: 1rem;
            color: #cbd5e1;
            margin-bottom: 2rem;
            line-height: 1.5;
        }
        .btn {
            display: inline-block;
            padding: 0.75rem 1.75rem;
            background: #00b4d8;
            color: #0d1b2a;
            border-radius: 6px;
            text-decoration: none;
            font-weight: 600;
            font-size: 0.95rem;
            transition: background 0.2s;
        }
        .btn:hover { background: #48cae4; }
        .slogan {
            margin-top: 3rem;
            font-size: 0.8rem;
            color: #64748b;
            letter-spacing: 1px;
        }
    </style>
</head>
<body>
    <div class="wrap">
        <div class="brand">
            <div class="logo">AX</div>
            <div class="brand-name">AXVOS INVENTORY</div>
        </div>
        <div class="code">@yield('code')</div>
        <div class="title">@yield('title')</div>
        <div class="message">@yield('message')</div>
        <div>@yield('action')</div>
        <div class="slogan">Conecta. Controla. Traza.</div>
    </div>
</body>
</html>
