<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Log Masuk - RxBridge HSAH</title>
    <style>
        body { font-family: 'Segoe UI', Arial, sans-serif; background: #f4f6f8; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; }
        .login-box { background: white; padding: 40px; border-radius: 8px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); width: 100%; max-width: 350px; text-align: center; border-top: 5px solid #4A0E1C; }
        .login-box h2 { color: #4A0E1C; margin-bottom: 5px; }
        .login-box p { color: #6A7A30; font-size: 14px; margin-top: 0; margin-bottom: 30px; font-weight: bold; }
        input { width: 100%; padding: 12px; margin-bottom: 15px; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box; }
        .btn-login { width: 100%; background: #6A7A30; color: white; padding: 12px; border: none; border-radius: 4px; cursor: pointer; font-weight: bold; transition: 0.3s; }
        .btn-login:hover { background: #556B2F; }
    </style>
</head>
<body>
    <div class="login-box">
        <h2>RxBridge</h2>
        <p>Sistem Pengurusan Ubat Terkawal HSAH</p>
        <form action="{{ route('login.store') }}" method="POST">
            @csrf
            @if ($errors->any())
                <p role="alert" style="color:#b91c1c;">{{ $errors->first() }}</p>
            @endif
            <input type="text" name="identifier" value="{{ old('identifier') }}" placeholder="ID Pengguna / Emel" autocomplete="username" required>
            <input type="password" name="password" placeholder="Kata Laluan" autocomplete="current-password" required>
            <button type="submit" class="btn-login">Log Masuk</button>
        </form>
    </div>
</body>
</html>