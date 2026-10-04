<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pusat Kawalan Admin - RxBridge HSAH</title>
    <style>
        :root { --dark: #0f172a; --primary: #2563eb; --light-bg: #f8fafc; --burgundy: #4A0E1C; --olive: #6A7A30; --navy: #1A365D; --teal: #0F766E; --purple: #8e44ad; }
        body { font-family: 'Segoe UI', Arial, sans-serif; background: var(--light-bg); margin: 0; color: #333; }
        
        .header { background: var(--dark); color: white; padding: 15px 25px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 4px 12px rgba(0,0,0,0.15); }
        .header h2 { margin: 0; font-size: 20px; display: flex; align-items: center; gap: 10px; }
        .admin-badge { background: #ef4444; color: white; font-size: 11px; padding: 3px 8px; border-radius: 12px; text-transform: uppercase; font-weight: bold; }
        .btn-logout { color: white; text-decoration: none; border: 1px solid rgba(255,255,255,0.3); padding: 6px 14px; border-radius: 6px; font-size: 13px; transition: 0.3s; }
        .btn-logout:hover { background: rgba(255,255,255,0.1); }
        
        .container { max-width: 1200px; margin: 25px auto; padding: 0 20px; }
        
        /* Statutory Stat Cards */
        .stats-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 15px; margin-bottom: 30px; }
        .stat-card { background: white; padding: 18px; border-radius: 10px; box-shadow: 0 2px 8px rgba(0,0,0,0.04); border-left: 4px solid var(--primary); }
        .stat-card span { display: block; font-size: 12px; color: #64748b; font-weight: 600; text-transform: uppercase; }
        .stat-card strong { display: block; font-size: 22px; color: var(--dark); margin-top: 5px; }

        /* Grid Papan Pemuka */
        .section-title { font-size: 16px; font-weight: bold; color: var(--dark); margin-bottom: 15px; border-left: 4px solid var(--primary); padding-left: 10px; }
        .portal-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 18px; margin-bottom: 30px; }
        
        .portal-card { background: white; border-radius: 10px; padding: 20px; box-shadow: 0 4px 10px rgba(0,0,0,0.03); border: 1px solid #e2e8f0; transition: all 0.3s ease; display: flex; flex-direction: column; justify-content: space-between; }
        .portal-card:hover { transform: translateY(-4px); box-shadow: 0 8px 20px rgba(0,0,0,0.08); }
        
        .portal-card .icon { font-size: 28px; margin-bottom: 10px; }
        .portal-card h3 { margin: 0 0 6px 0; font-size: 16px; color: var(--dark); }
        .portal-card p { margin: 0 0 15px 0; font-size: 12px; color: #64748b; line-height: 1.4; flex-grow: 1; }
        
        .btn-launch { display: block; text-align: center; background: #f1f5f9; color: var(--dark); text-decoration: none; padding: 8px 12px; border-radius: 6px; font-size: 12px; font-weight: bold; transition: 0.2s; }
        .portal-card:hover .btn-launch { background: var(--primary); color: white; }

        /* Color Coding Themes for Portal Cards */
        .card-pemohon { border-top: 4px solid var(--burgundy); }
        .card-dis { border-top: 4px solid var(--olive); }
        .card-kpf { border-top: 4px solid var(--navy); }
        .card-ufl { border-top: 4px solid var(--teal); }
        .card-opip { border-top: 4px solid #10b981; }
        .card-pesakit { border-top: 4px solid #0284c7; }
        .card-umum { border-top: 4px solid #334155; }
        .card-login { border-top: 4px solid #64748b; }

        /* Quick Switcher Bar */
        .quick-bar { background: white; padding: 15px 20px; border-radius: 10px; box-shadow: 0 2px 8px rgba(0,0,0,0.04); display: flex; align-items: center; justify-content: space-between; }
        .quick-bar select { padding: 8px 12px; border-radius: 6px; border: 1px solid #cbd5e1; font-size: 13px; width: 250px; }
    </style>
</head>
<body>

    <div class="header">
        <h2>🛡️ RxBridge <span class="admin-badge">Super Admin Hub</span></h2>
        <div>
            <span style="font-size: 13px; margin-right: 15px; opacity: 0.8;">Pentadbir Sistem: {{ auth()->user()->name }}</span>
            <form action="{{ route('logout') }}" method="POST">@csrf<button class="btn-logout" type="submit">Log Keluar</button></form>
        </div>
    </div>

    <div class="container">
        @if (session('success')) <p role="status" style="color:#166534">{{ session('success') }}</p> @endif
        @if ($errors->any()) <p role="alert" style="color:#b91c1c">{{ $errors->first() }}</p> @endif

        <!-- RINGKASAN METRIK EXECUTIVE -->
        <div class="stats-grid">
            <div class="stat-card" style="border-left-color: var(--burgundy);">
                <span>Permohonan Aktif</span>
                <strong>{{ $activeApplications }} Borang</strong>
            </div>
            <div class="stat-card" style="border-left-color: var(--olive);">
                <span>Kuota Pesakit Kritikal</span>
                <strong style="color: red;">{{ $criticalQuotas }} Ubat (0 Baki)</strong>
            </div>
            <div class="stat-card" style="border-left-color: var(--purple);">
                <span>Pesara Vot 080499</span>
                <strong>{{ $retireeCount }} Pesakit (RM{{ number_format($retireeCost / 1000, 1) }}k)</strong>
            </div>
            <div class="stat-card" style="border-left-color: #10b981;">
                <span>Dispens Hari Ini</span>
                <strong>{{ $dispensedToday }} Pesakit</strong>
            </div>
        </div>

        <!-- PINTASAN PANTASE KESELURUHAN 8 PORTAL -->
        <div class="section-title">Akses Portal Modul Sistem (1-Click Access)</div>
        
        <div class="portal-grid">
            
            <!-- 1. Pemohon -->
            <div class="portal-card card-pemohon">
                <div>
                    <div class="icon">👨‍⚕️</div>
                    <h3>Doktor / Preskriber</h3>
                    <p>Borang permohonan ubat baharu, semak baki kuota jabatan, dan tandatangan digital.</p>
                </div>
                <a href="/dashboard-pemohon" target="_blank" class="btn-launch">Buka Dashboard ➔</a>
            </div>

            <!-- 2. DIS -->
            <div class="portal-card card-dis">
                <div>
                    <div class="icon">💊</div>
                    <h3>Farmasi DIS</h3>
                    <p>Saringan permohonan BK/018, pengurusan daftar kuota pesakit & unjuran kos.</p>
                </div>
                <a href="/dashboard-dis" target="_blank" class="btn-launch">Buka Dashboard ➔</a>
            </div>

            <!-- 3. KPF -->
            <div class="portal-card card-kpf">
                <div>
                    <div class="icon">✍️</div>
                    <h3>Ketua Pegawai Farmasi</h3>
                    <p>Panel kelulusan muktamad KPF, ulasan justifikasi, dan status bajet/kuota.</p>
                </div>
                <a href="/dashboard-kpf" target="_blank" class="btn-launch">Buka Dashboard ➔</a>
            </div>

            <!-- 4. UFL -->
            <div class="portal-card card-ufl">
                <div>
                    <div class="icon">📦</div>
                    <h3>Logistik (UFL)</h3>
                    <p>Makluman PO perolehan, pemantauan stok & rekod Vot 080499/27401 (Pesara).</p>
                </div>
                <a href="/dashboard-ufl" target="_blank" class="btn-launch">Buka Dashboard ➔</a>
            </div>

            <!-- 5. OP/IP -->
            <div class="portal-card card-opip">
                <div>
                    <div class="icon">🏥</div>
                    <h3>Kaunter OP / IP</h3>
                    <p>Pendispensan ubat kelulusan khas, senarai semak keselamatan & TCA pesakit.</p>
                </div>
                <a href="/dashboard-op-ip" target="_blank" class="btn-launch">Buka Dashboard ➔</a>
            </div>

            <!-- 6. Portal Pesakit -->
            <div class="portal-card card-pesakit">
                <div>
                    <div class="icon">📱</div>
                    <h3>Portal Pesakit</h3>
                    <p>Semakan status permohonan ubat secara awam mengikut IC/RN pesakit.</p>
                </div>
                <a href="/semak-status" target="_blank" class="btn-launch">Buka Portal ➔</a>
            </div>

            <!-- 7. Dashboard Umum -->
            <div class="portal-card card-umum">
                <div>
                    <div class="icon">📺</div>
                    <h3>Paparan Awam (Live)</h3>
                    <p>Papan maklumat read-only senarai ubat LP dan status kuota secara real-time.</p>
                </div>
                <a href="/dashboard-umum" target="_blank" class="btn-launch">Buka Paparan ➔</a>
            </div>

            <!-- 8. Skrin Log Masuk -->
            <div class="portal-card card-login">
                <div>
                    <div class="icon">🔐</div>
                    <h3>Halaman Log Masuk</h3>
                    <p>Gerbang laluan keselamatan pengguna mengikut peranan (Role Authentication).</p>
                </div>
                <a href="/login" target="_blank" class="btn-launch">Buka Log Masuk ➔</a>
            </div>

            <div class="section-title">Pengurusan Akaun Kakitangan</div>
            <form method="POST" action="{{ route('admin.users.store') }}" class="quick-bar">
                @csrf
                <input name="name" value="{{ old('name') }}" placeholder="Nama penuh" required>
                <input name="login_id" value="{{ old('login_id') }}" placeholder="ID log masuk" required>
                <input type="email" name="email" value="{{ old('email') }}" placeholder="Emel" required>
                <select name="role" required>
                    @foreach ($roles as $role)
                        <option value="{{ $role->value }}" @selected(old('role') === $role->value)>{{ $role->name }}</option>
                    @endforeach
                </select>
                <input name="department" value="{{ old('department') }}" placeholder="Jabatan">
                <input type="password" name="password" placeholder="Kata laluan (min. 12 aksara)" required>
                <input type="password" name="password_confirmation" placeholder="Sahkan kata laluan" required>
                <button type="submit" style="background:var(--primary);color:white;border:0;padding:8px 16px;border-radius:6px;font-weight:bold;">Cipta akaun</button>
            </form>
            <table>
                <tr><th>Nama</th><th>ID log masuk</th><th>Emel</th><th>Peranan</th><th>Jabatan</th></tr>
                @foreach ($users as $user)
                    <tr><td>{{ $user->name }}</td><td>{{ $user->login_id }}</td><td>{{ $user->email }}</td><td>{{ $user->role->name }}</td><td>{{ $user->department ?? '—' }}</td></tr>
                @endforeach
            </table>

        </div>

    </div>
</body>
</html>