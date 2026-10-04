<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Papan Pemuka DIS - RxBridge</title>
    <style>
        :root { --burgundy: #4A0E1C; --olive: #6A7A30; --light-bg: #f4f6f8; --blue: #2B6CB0; --purple: #8e44ad; }
        body { font-family: 'Segoe UI', Arial, sans-serif; background: var(--light-bg); margin: 0; }
        
        .header { background: var(--olive); color: white; padding: 15px 20px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 2px 10px rgba(0,0,0,0.2); }
        .header h2 { margin: 0; font-size: 18px; }
        .btn-logout { color: white; text-decoration: none; border: 1px solid white; padding: 5px 12px; border-radius: 4px; font-size: 13px; }
        .container { max-width: 1000px; margin: 20px auto; padding: 0 15px; }
        
        .menu-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 15px; margin-bottom: 20px; }
        .menu-card { background: white; border-radius: 8px; padding: 15px; text-align: center; cursor: pointer; border-bottom: 4px solid var(--olive); box-shadow: 0 4px 6px rgba(0,0,0,0.05); transition: 0.3s; }
        .menu-card:hover { transform: translateY(-3px); box-shadow: 0 6px 12px rgba(0,0,0,0.1); }
        .menu-card h3 { color: var(--olive); margin: 5px 0; font-size: 15px; }
        .menu-card p { color: #666; font-size: 12px; margin: 0; }

        .section-view { display: none; }
        .active-section { display: block; }
        
        .card { background: white; padding: 20px; border-radius: 8px; box-shadow: 0 4px 10px rgba(0,0,0,0.05); border-top: 5px solid var(--olive); margin-bottom: 20px; }
        h3.card-title { color: var(--burgundy); margin-top: 0; border-bottom: 2px solid #eee; padding-bottom: 10px; }
        
        table { width: 100%; border-collapse: collapse; margin-top: 15px; font-size: 13px; text-align: left; }
        th, td { padding: 12px; border-bottom: 1px solid #ddd; }
        th { background: #f9f9f9; color: var(--burgundy); }
        .table-hover tr:hover { background-color: #f1f1f1; cursor: pointer; }
        
        .status-badge { padding: 5px 10px; border-radius: 4px; color: white; font-size: 11px; font-weight: bold; display: inline-block; }
        .bg-baru { background: #f0ad4e; }
        .bg-pesara { background: var(--purple); }
        
        .jabatan-header { background: #eef2eb; padding: 10px 15px; font-weight: bold; color: var(--olive); margin-top: 20px; border-radius: 5px 5px 0 0; border: 1px solid #ddd; border-bottom: none; display: flex; justify-content: space-between; }
        .kuota-table { margin-top: 0; border: 1px solid #ddd; }
        .kuota-table th { background: #fafafa; font-size: 12px; }
        .btn-lihat { background: var(--olive); color: white; border: none; padding: 6px 12px; border-radius: 4px; cursor: pointer; font-size: 12px; font-weight: bold; }
        
        .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 15px; }
        .form-group { margin-bottom: 15px; }
        label { font-weight: 600; font-size: 13px; display: block; margin-bottom: 5px; color: #444; }
        textarea, input { width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 5px; font-size: 14px; box-sizing: border-box; }
        
        .action-buttons { display: flex; gap: 10px; margin-top: 20px; }
        .btn { padding: 12px; border: none; border-radius: 5px; font-weight: bold; cursor: pointer; flex: 1; color: white; font-size: 14px; }
        .btn-terima { background: var(--olive); }
        .btn-back { background: #666; flex: 0.3; }

        .finance-card { background: #f8fafc; border-left: 4px solid var(--blue); padding: 15px; border-radius: 4px; margin-bottom: 15px; }
        .finance-pesara { background: #f9f4fa; border-left: 4px solid var(--purple); }
    </style>
</head>
<body>

    <div class="header">
        <h2>RxBridge | Papan Pemuka DIS (Farmasi)</h2>
        <form action="{{ route('logout') }}" method="POST">@csrf<button class="btn-logout" type="submit">Log Keluar</button></form>
    </div>

    <div class="container">
        
        <div class="menu-grid">
            <div class="menu-card" onclick="tukarTab('seksyen-saringan')">
                <h3>🔍 Saringan (BK/018)</h3><p>Lulus/Sokong Permohonan</p>
            </div>
            <div class="menu-card" onclick="tukarTab('seksyen-kuota')">
                <h3>📋 Daftar Kuota Pesakit</h3><p>Jejak Had Pesakit & Kos</p>
            </div>
            <div class="menu-card" onclick="tukarTab('seksyen-kewangan')" style="border-bottom-color: var(--blue);">
                <h3 style="color: var(--blue);">📈 Laporan Peruntukan</h3><p>Unjuran Belanjawan & Vot</p>
            </div>
        </div>

        <!-- TAB 1: SARINGAN -->
        <div id="seksyen-saringan" class="section-view active-section">
            <div id="senarai-panel" class="card">
                <h3 class="card-title">Senarai Permohonan Menunggu Saringan</h3>
                <table class="table-hover">
                    <tr>
                        <th>Tarikh</th>
                        <th>Nama Pesakit</th>
                        <th>Kategori</th>
                        <th>Ubat Dimohon</th>
                        <th>Status</th>
                    </tr>
                    @forelse ($applications as $application)
                        <tr>
                            <td>{{ $application->submitted_at?->format('d M Y') }}</td>
                            <td>{{ $application->patient_name }}<br><small>{{ $application->patient_age }} tahun — {{ $application->diagnosis }}</small></td>
                            <td>{{ $application->is_retiree ? 'Pesara (Vot 080499)' : 'Awam' }}</td>
                            <td>{{ $application->medicine?->name }}<br><small>{{ $application->ward }} — {{ $application->justification }}</small></td>
                            <td>
                                @if (auth()->user()->role->value === 'dis')
                                <form method="POST" action="{{ route('dis.applications.decide', $application) }}">
                                    @csrf
                                    <input type="number" name="monthly_cost" min="0" step="0.01" value="{{ $application->medicine?->monthly_cost }}" required aria-label="Kos sebulan">
                                    @if ($application->retiree_card_path)
                                        <a href="{{ route('dis.applications.retiree-card', $application) }}">Lihat kad pesara</a>
                                    @endif
                                    <textarea name="comment" placeholder="Ulasan DIS" required></textarea>
                                    <button class="btn btn-terima" name="decision" value="support">Sokong ke KPF</button>
                                    <button class="btn btn-tolak" name="decision" value="reject">Tolak</button>
                                </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5">Tiada permohonan menunggu saringan.</td></tr>
                    @endforelse
                </table>
            </div>

        </div>

        <!-- TAB 2: KUOTA (Kekal Sama) -->
        <div id="seksyen-kuota" class="section-view">
            <div class="card" style="border-top-color: var(--olive);">
                <h3 class="card-title">Daftar Kuota & Kos Ubat Terkawal</h3>
                <table>
                    <tr><th>Jabatan</th><th>Ubat</th><th>Had</th><th>Digunakan</th><th>Baki</th></tr>
                    @forelse ($quotas as $quota)
                        <tr><td>{{ $quota->department }}</td><td>{{ $quota->medicine->name }}</td><td>{{ $quota->total_quantity }}</td><td>{{ $quota->used_quantity }}</td><td>{{ max(0, $quota->total_quantity - $quota->used_quantity) }}</td></tr>
                    @empty
                        <tr><td colspan="5">Tiada kuota didaftarkan.</td></tr>
                    @endforelse
                </table>
            </div>
        </div>

        <!-- TAB 3: LAPORAN PERUNTUKAN TAHUNAN (DIKEMASKINI) -->
        <div id="seksyen-kewangan" class="section-view">
            <div class="card" style="border-top-color: var(--blue);">
                <h3 class="card-title" style="color: var(--blue);">Laporan Unjuran Peruntukan (Tahun 2026)</h3>
                
                <div class="grid-2">
                    <div class="finance-card">
                        <span style="display:block; font-size:13px; color:#666;">Unjuran Peruntukan Biasa (Awam)</span>
                        <strong style="font-size:24px; color:var(--blue);">RM 185,200.00</strong>
                        <div style="margin-top:5px; font-size:12px; color:green;">▲ 5.2% berbanding tahun lepas</div>
                    </div>
                    <div class="finance-card finance-pesara">
                        <span style="display:block; font-size:13px; color:#666;">Unjuran Pesara (Vot 080499/27401)</span>
                        <strong style="font-size:24px; color:var(--purple);">RM 35,400.00</strong>
                        <div style="margin-top:5px; font-size:12px; color:red;">▲ 12.4% (Kenaikan permohonan pesara)</div>
                    </div>
                </div>

                <h4 style="margin-top: 15px; color: var(--purple); border-bottom: 1px solid #eee; padding-bottom: 5px;">Pecahan Kos Individu (Kategori Pesara Vot 080499)</h4>
                <table>
                    <tr>
                        <th>Nama Pesara</th>
                        <th>Jabatan</th>
                        <th>Ubat Terlibat</th>
                        <th style="text-align: right;">Jumlah Kos Setahun</th>
                    </tr>
                    <tr>
                        <td><b>Hj. Othman bin Ali</b></td>
                        <td>Perubatan</td>
                        <td>Apixaban 2.5mg, Empagliflozin</td>
                        <td style="text-align: right; font-weight: bold; color: var(--burgundy);">RM 3,600.00</td>
                    </tr>
                    <tr>
                        <td><b>Mejar (B) Kassim</b></td>
                        <td>Ortopedik</td>
                        <td>Denosumab 60mg</td>
                        <td style="text-align: right; font-weight: bold; color: var(--burgundy);">RM 3,600.00</td>
                    </tr>
                </table>
            </div>
        </div>

    </div>

    <script>
        function tukarTab(id) {
            document.querySelectorAll('.section-view').forEach(el => el.classList.remove('active-section'));
            document.getElementById(id).classList.add('active-section');
        }

    </script>
</body>
</html>