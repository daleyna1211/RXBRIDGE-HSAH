<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Papan Pemuka Umum - RxBridge</title>
    <style>
        /* Tema Slate (Kelabu Profesional) untuk Paparan Maklumat */
        :root { --slate: #334155; --dark-slate: #0f172a; --light-slate: #f8fafc; --burgundy: #4A0E1C; --olive: #6A7A30; }
        body { font-family: 'Segoe UI', Arial, sans-serif; background: #e2e8f0; margin: 0; }
        
        .header { background: var(--dark-slate); color: white; padding: 15px 20px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 4px 10px rgba(0,0,0,0.15); }
        .header h2 { margin: 0; font-size: 18px; display: flex; align-items: center; gap: 10px; }
        .live-indicator { width: 10px; height: 10px; background-color: #22c55e; border-radius: 50%; display: inline-block; animation: blink 1.5s infinite; }
        @keyframes blink { 0% { opacity: 1; } 50% { opacity: 0.3; } 100% { opacity: 1; } }
        
        .btn-login { color: white; text-decoration: none; border: 1px solid white; padding: 5px 12px; border-radius: 4px; font-size: 13px; transition: 0.3s; }
        .btn-login:hover { background: white; color: var(--dark-slate); }
        
        .container { max-width: 1200px; margin: 20px auto; padding: 0 15px; }
        
        .alert-info { background: #e0f2fe; border-left: 4px solid #0284c7; color: #0369a1; padding: 12px 15px; border-radius: 4px; margin-bottom: 20px; font-size: 13px; display: flex; justify-content: space-between; }
        
        /* Layout Grid */
        .grid-layout { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; align-items: start; }
        @media (max-width: 768px) { .grid-layout { grid-template-columns: 1fr; } }
        
        .card { background: white; padding: 25px; border-radius: 8px; box-shadow: 0 4px 6px rgba(0,0,0,0.05); }
        .card-header { border-bottom: 2px solid #eee; padding-bottom: 10px; margin-bottom: 15px; }
        .card-header h3 { margin: 0; color: var(--slate); font-size: 16px; text-transform: uppercase; letter-spacing: 0.5px; }
        
        /* Table Styles */
        table { width: 100%; border-collapse: collapse; font-size: 13px; text-align: left; }
        th, td { padding: 12px; border-bottom: 1px solid #f1f5f9; }
        th { background: var(--light-slate); color: var(--slate); font-weight: bold; }
        tr:hover { background-color: #f8fafc; }
        
        /* Grouping Headers */
        .group-header { background: #e2e8f0 !important; color: var(--dark-slate) !important; font-weight: bold; text-align: left; }
        
        .status-badge { padding: 5px 10px; border-radius: 4px; color: white; font-size: 11px; font-weight: bold; display: inline-block; text-align: center; }
        .baki-ok { background: var(--olive); }
        .baki-warning { background: #f59e0b; }
        .baki-kritikal { background: #dc2626; }
        
        /* List Ubat LP */
        .lp-list { list-style: none; padding: 0; margin: 0; }
        .lp-list li { padding: 10px 0; border-bottom: 1px dashed #cbd5e1; display: flex; justify-content: space-between; align-items: center; }
        .lp-list li:last-child { border-bottom: none; }
        .lp-nama { font-weight: bold; color: var(--dark-slate); font-size: 14px; }
        .lp-kategori { font-size: 11px; color: #64748b; background: #f1f5f9; padding: 3px 8px; border-radius: 10px; }

    </style>
</head>
<body>

    <div class="header">
        <h2><span class="live-indicator"></span> RxBridge | Papan Maklumat Umum</h2>
        <a href="/login" class="btn-login">Log Masuk Kakitangan</a>
    </div>

    <div class="container">
        
        <div class="alert-info">
            <span>ℹ️ Paparan ini adalah untuk rujukan umum (Read-Only). Data dikemaskini secara automatik (Real-Time).</span>
            <strong id="datetime_display"></strong>
        </div>

        <div class="grid-layout">
            
            <!-- BAHAGIAN 1: SENARAI UBAT LP MENGIKUT JABATAN -->
            <div class="card" style="border-top: 4px solid var(--slate);">
                <div class="card-header">
                    <h3>Senarai Semasa Ubat Kelulusan Khas (LP)</h3>
                </div>
                
                <table style="margin-top: 0;">
                    @forelse ($medicines as $medicine)
                        <tr><td><span class="lp-nama">{{ $medicine->name }}</span></td><td style="text-align:right"><span class="lp-kategori">{{ $medicine->department }}</span></td></tr>
                    @empty
                        <tr><td colspan="2">Tiada ubat aktif didaftarkan.</td></tr>
                    @endforelse
                </table>
            </div>

            <!-- BAHAGIAN 2: STATISTIK KUOTA PESAKIT -->
            <div class="card" style="border-top: 4px solid var(--olive);">
                <div class="card-header">
                    <h3>Status Semasa Kuota Ubat Khas (Pesakit)</h3>
                </div>
                
                <table>
                    <tr>
                        <th>Jabatan</th>
                        <th>Nama Ubat</th>
                        <th style="text-align: center;">Had Kuota</th>
                        <th style="text-align: center;">Didaftar</th>
                        <th style="text-align: center;">Status Baki</th>
                    </tr>
                    
                    @forelse ($quotas as $quota)
                        <tr><td>{{ $quota->department }}</td><td>{{ $quota->medicine->name }}</td><td style="text-align:center">{{ $quota->total_quantity }}</td><td style="text-align:center;font-weight:bold">{{ $quota->used_quantity }}</td><td style="text-align:center"><span class="status-badge">Baki: {{ max(0, $quota->total_quantity - $quota->used_quantity) }}</span></td></tr>
                    @empty
                        <tr><td colspan="5">Tiada rekod kuota untuk dipaparkan.</td></tr>
                    @endforelse
                </table>
                <p style="font-size: 11px; color: #64748b; margin-top: 15px; text-align: center;">
                    *Peringatan kepada Preskriber: Sila majukan permohonan penambahan kuota berserta justifikasi sekiranya status baki ubat telah "Penuh".
                </p>
            </div>

        </div>
    </div>

    <script>
        // Papar Tarikh dan Masa Semasa (Real-time effect)
        function updateDateTime() {
            const now = new Date();
            const options = { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit', second: '2-digit' };
            document.getElementById('datetime_display').innerText = now.toLocaleDateString('ms-MY', options);
        }
        setInterval(updateDateTime, 1000);
        updateDateTime();
    </script>
</body>
</html>