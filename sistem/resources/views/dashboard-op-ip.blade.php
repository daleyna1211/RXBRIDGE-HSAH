<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Papan Pemuka OP/IP - RxBridge</title>
    <style>
        /* Tema Emerald Green (Hijau Zamrud) untuk Kaunter Serahan */
        :root { --emerald: #10b981; --dark-emerald: #047857; --light-bg: #f0fdf4; --burgundy: #4A0E1C; --slate: #334155; }
        body { font-family: 'Segoe UI', Arial, sans-serif; background: var(--light-bg); margin: 0; }
        
        .header { background: var(--dark-emerald); color: white; padding: 15px 20px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 2px 10px rgba(0,0,0,0.2); }
        .header h2 { margin: 0; font-size: 18px; }
        .btn-logout { color: white; text-decoration: none; border: 1px solid white; padding: 5px 12px; border-radius: 4px; font-size: 13px; }
        
        .container { max-width: 1000px; margin: 20px auto; padding: 0 15px; }
        
        /* Menu Kad */
        .menu-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 20px; }
        .menu-card { background: white; border-radius: 8px; padding: 15px; text-align: center; cursor: pointer; border-bottom: 4px solid var(--emerald); box-shadow: 0 4px 6px rgba(0,0,0,0.05); transition: 0.3s; }
        .menu-card:hover { transform: translateY(-3px); box-shadow: 0 6px 12px rgba(0,0,0,0.1); }
        .menu-card h3 { color: var(--dark-emerald); margin: 5px 0; font-size: 16px; }
        .menu-card p { color: #666; font-size: 12px; margin: 0; }
        
        .section-view { display: none; background: white; padding: 25px; border-radius: 8px; box-shadow: 0 4px 10px rgba(0,0,0,0.05); border-top: 5px solid var(--emerald); margin-bottom: 20px; }
        .active-section { display: block; }
        
        table { width: 100%; border-collapse: collapse; margin-top: 10px; font-size: 13px; text-align: left; }
        th, td { padding: 12px; border-bottom: 1px solid #ddd; vertical-align: middle; }
        th { background: #d1fae5; color: var(--dark-emerald); }
        .table-hover tr:hover { background-color: #f9f9f9; cursor: pointer; }
        
        .status-badge { padding: 5px 10px; border-radius: 4px; color: white; font-size: 11px; font-weight: bold; }
        .bg-sedia { background: #f59e0b; }
        .bg-selesai { background: var(--emerald); }
        
        /* Panel Dispensing */
        #dispense-panel { display: none; }
        .patient-header { background: #f8fafc; border-left: 4px solid var(--emerald); padding: 15px; border-radius: 4px; margin-bottom: 20px; }
        .patient-header h3 { margin: 0 0 5px 0; color: var(--burgundy); font-size: 18px; }
        .patient-header p { margin: 0; color: #555; font-size: 13px; }
        
        /* Checklist Keselamatan */
        .checklist-box { background: #fffbeb; border: 1px dashed #f59e0b; padding: 15px; border-radius: 6px; margin-bottom: 20px; }
        .checklist-box h4 { margin: 0 0 10px 0; color: #b45309; font-size: 14px; }
        .checkbox-group { display: flex; align-items: center; gap: 10px; margin-bottom: 8px; font-size: 13px; color: #444; }
        .checkbox-group input { width: 16px; height: 16px; cursor: pointer; }
        
        .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 15px; }
        .form-group { margin-bottom: 15px; }
        label { font-weight: 600; font-size: 13px; display: block; margin-bottom: 5px; color: #444; }
        input, select { width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 5px; font-size: 14px; box-sizing: border-box; }
        
        .action-buttons { display: flex; gap: 10px; margin-top: 20px; }
        .btn { padding: 12px; border: none; border-radius: 5px; font-weight: bold; cursor: pointer; flex: 1; color: white; transition: 0.3s; font-size: 14px; text-align: center; }
        .btn-dispense { background: var(--emerald); }
        .btn-dispense:hover { background: var(--dark-emerald); }
        .btn-back { background: #64748b; flex: 0.3; }
    </style>
</head>
<body>

    <div class="header">
        <h2>RxBridge | Papan Pemuka Kaunter OP/IP (Pendispensan)</h2>
        <form action="{{ route('logout') }}" method="POST">@csrf<button class="btn-logout" type="submit">Log Keluar</button></form>
    </div>

    <div class="container">
        
        <div class="menu-grid">
            <div class="menu-card" onclick="showSection('seksyen-senarai')">
                <h3>💊 Menunggu Serahan Ubat</h3>
                <p>Senarai pesakit sedia untuk didispens</p>
            </div>
            <div class="menu-card" onclick="showSection('seksyen-rekod')">
                <h3>📋 Buku Log Pendispensan</h3>
                <p>Sejarah serahan ubat kelulusan khas</p>
            </div>
        </div>

        <!-- TAB 1: SENARAI MENUNGGU PENDISPENSAN -->
        <div id="seksyen-senarai" class="section-view active-section">
            <div id="jadual-menunggu">
                <h3 style="margin-top: 0; color: var(--dark-emerald);">Senarai Kelulusan Sedia Didispens</h3>
                <table class="table-hover">
                    <tr>
                        <th width="15%">Tarikh Kelulusan</th>
                        <th width="30%">Nama Pesakit / RN</th>
                        <th width="35%">Ubat & Dos</th>
                        <th width="20%" style="text-align: center;">Tindakan</th>
                    </tr>
                    @forelse ($applications as $application)
                        <tr>
                            <td>{{ $application->updated_at->format('d M Y') }}</td>
                            <td><strong>{{ $application->patient_name }}</strong><br><span style="font-size:11px;color:#666">RN: {{ $application->patient_identifier }}</span></td>
                            <td><strong style="color:var(--burgundy)">{{ $application->medicine?->name }}</strong><br><span style="font-size:11px;color:#666">{{ $application->duration }}</span></td>
                            <td style="text-align:center">
                                @if (auth()->user()->role->value === 'op_ip')
                                <form method="POST" action="{{ route('op-ip.dispensations.store', $application) }}">
                                    @csrf
                                    <input type="text" name="quantity" placeholder="Kuantiti" required>
                                    <label><input type="checkbox" name="patient_verified" value="1" required> Pesakit disahkan</label>
                                    <label><input type="checkbox" name="medicine_verified" value="1" required> Ubat/dos disahkan</label>
                                    <label><input type="checkbox" name="counselled" value="1" required> Kaunseling diberi</label>
                                    <select name="recipient" required><option>Pesakit Sendiri</option><option>Waris / Penjaga</option><option>Kakitangan Wad (IP)</option></select>
                                    <input type="date" name="next_supply_at" min="{{ now()->toDateString() }}">
                                    <button class="btn btn-dispense" type="submit">Sahkan Dispens</button>
                                </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4">Tiada ubat yang sedia untuk didispens.</td></tr>
                    @endforelse
                </table>
            </div>

        </div>

        <!-- TAB 2: REKOD PENDISPENSAN -->
        <div id="seksyen-rekod" class="section-view">
            <h3 style="margin-top: 0; color: var(--dark-emerald);">Buku Log Serahan Ubat (Audit Kesan Jejak)</h3>
            <input type="text" placeholder="Carian Nama Pesakit / RN / Ubat..." style="width:100%; padding:10px; margin-bottom:15px; border-radius:5px; border:1px solid #ccc; box-sizing:border-box;">
            
            <table>
                <tr>
                    <th>Tarikh Serahan</th>
                    <th>Nama / RN</th>
                    <th>Ubat & Dos</th>
                    <th>Didispens Oleh</th>
                    <th>Bekalan Seterusnya</th>
                </tr>
                @forelse ($dispensations as $dispensation)
                    <tr><td>{{ $dispensation->dispensed_at->format('d M Y') }}</td><td>{{ $dispensation->application->patient_name }}<br><small>{{ $dispensation->application->patient_identifier }}</small></td><td>{{ $dispensation->application->medicine?->name }} ({{ $dispensation->quantity }})</td><td>{{ $dispensation->dispenser->name }}</td><td>{{ $dispensation->next_supply_at?->format('d M Y') ?? '—' }}</td></tr>
                @empty
                    <tr><td colspan="5">Tiada rekod pendispensan.</td></tr>
                @endforelse
            </table>
        </div>

    </div>

    <script>
        function showSection(id) {
            document.querySelectorAll('.section-view').forEach(el => el.classList.remove('active-section'));
            document.getElementById(id).classList.add('active-section');
        }

    </script>
</body>
</html>