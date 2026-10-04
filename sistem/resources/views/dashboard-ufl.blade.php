<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Papan Pemuka UFL - RxBridge</title>
    <style>
        :root { --teal: #0F766E; --dark-teal: #115E59; --light-teal: #F0FDFA; --burgundy: #4A0E1C; --olive: #6A7A30; --light-bg: #f4f6f8; --purple: #8e44ad; }
        body { font-family: 'Segoe UI', Arial, sans-serif; background: var(--light-bg); margin: 0; }
        
        .header { background: var(--dark-teal); color: white; padding: 15px 20px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 2px 10px rgba(0,0,0,0.2); }
        .header h2 { margin: 0; font-size: 18px; }
        .btn-logout { color: white; text-decoration: none; border: 1px solid white; padding: 5px 12px; border-radius: 4px; font-size: 13px; }
        
        .container { max-width: 1000px; margin: 20px auto; padding: 0 15px; }
        
        /* Menu Kad - 3 Tab */
        .menu-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 15px; margin-bottom: 20px; }
        .menu-card { background: white; border-radius: 8px; padding: 15px; text-align: center; cursor: pointer; border-bottom: 4px solid var(--teal); box-shadow: 0 4px 6px rgba(0,0,0,0.05); transition: 0.3s; }
        .menu-card:hover { transform: translateY(-3px); box-shadow: 0 6px 12px rgba(0,0,0,0.1); }
        .menu-card h3 { color: var(--dark-teal); margin: 5px 0; font-size: 15px; }
        .menu-card p { color: #666; font-size: 12px; margin: 0; }
        
        .section-view { display: none; background: white; padding: 25px; border-radius: 8px; box-shadow: 0 4px 10px rgba(0,0,0,0.05); border-top: 5px solid var(--teal); margin-bottom: 20px; }
        .active-section { display: block; }
        
        table { width: 100%; border-collapse: collapse; margin-top: 10px; font-size: 13px; text-align: left; }
        th, td { padding: 12px; border-bottom: 1px solid #ddd; vertical-align: top; }
        th { background: var(--light-teal); color: var(--dark-teal); }
        .table-hover tr:hover { background-color: #f9f9f9; }
        
        .status-badge { padding: 5px 10px; border-radius: 4px; color: white; font-size: 11px; font-weight: bold; }
        
        /* Grid 2 Column for Budget Boxes */
        .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 20px; }
        .budget-box { background: #f9f4fa; border: 1px solid var(--purple); padding: 15px; border-radius: 6px; display: flex; justify-content: space-between; align-items: center; }
        .budget-box h4 { margin: 0; color: var(--purple); font-size: 15px; }
        .budget-amount { font-size: 22px; font-weight: bold; color: var(--burgundy); }
        
        .ubat-list { margin: 0; padding-left: 15px; color: #555; }
        .ubat-list li { margin-bottom: 4px; }
    </style>
</head>
<body>

    <div class="header">
        <h2>RxBridge | Papan Pemuka UFL (Logistik & Perolehan)</h2>
        <form action="{{ route('logout') }}" method="POST">@csrf<button class="btn-logout" type="submit">Log Keluar</button></form>
    </div>

    <div class="container">
        @if (session('success')) <p role="status" style="color:#166534">{{ session('success') }}</p> @endif
        @if ($errors->any()) <p role="alert" style="color:#b91c1c">{{ $errors->first() }}</p> @endif
        
        <div class="menu-grid">
            <div class="menu-card" onclick="showSection('seksyen-perolehan')">
                <h3>🛒 Makluman Perolehan</h3><p>Urus pesanan (PO) ubat</p>
            </div>
            <div class="menu-card" onclick="showSection('seksyen-kuota')">
                <h3>📊 Pemantauan Kuota</h3><p>Status Kuota Pesakit (Ubat)</p>
            </div>
            <div class="menu-card" onclick="showSection('seksyen-pesara')" style="border-bottom-color: var(--purple);">
                <h3 style="color: var(--purple);">🎖️ Rekod Pesara</h3><p>Vot 080499/27401</p>
            </div>
        </div>

        <!-- TAB 1: PEROLEHAN -->
        <div id="seksyen-perolehan" class="section-view active-section">
            <h3>Senarai Tindakan Perolehan Ubat</h3>
            <table>
                <tr>
                    <th>Tarikh Lulus</th>
                    <th>Pesakit</th>
                    <th>Ubat Dimohon</th>
                    <th>Status Perolehan</th>
                    <th>Tindakan</th>
                </tr>
                @forelse ($applications as $application)
                    <tr>
                        <td>{{ $application->updated_at->format('d M Y') }}</td>
                        <td>{{ $application->patient_name }}</td>
                        <td>{{ $application->medicine?->name }}</td>
                        <td><span class="status-badge" style="background:var(--olive);">{{ $application->status->label() }}</span></td>
                        <td>
                            @if (auth()->user()->role->value === 'ufl')
                            <form method="POST" action="{{ route('ufl.purchase-orders.store', $application) }}">
                                @csrf
                                <input name="po_number" placeholder="Nombor PO" required>
                                <input name="notes" placeholder="Catatan (pilihan)">
                                <button type="submit" style="background:var(--teal);color:white;border:0;padding:8px 12px;border-radius:4px;">Rekod PO</button>
                            </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5">Tiada permohonan menunggu pesanan belian.</td></tr>
                @endforelse
            </table>
            <h3>Permohonan Penambahan Kuota</h3>
            <table>
                <tr><th>Jabatan</th><th>Ubat</th><th>Jumlah</th><th>Justifikasi</th><th>Tindakan</th></tr>
                @forelse ($quotaRequests as $quotaRequest)
                    <tr>
                        <td>{{ $quotaRequest->department }}</td>
                        <td>{{ $quotaRequest->medicine->name }}</td>
                        <td>{{ $quotaRequest->requested_quantity }}</td>
                        <td>{{ $quotaRequest->reason }}</td>
                        <td>
                            @if (auth()->user()->role->value === 'ufl')
                            <form method="POST" action="{{ route('ufl.quotas.decide', $quotaRequest) }}">
                                @csrf
                                <input name="review_comment" placeholder="Ulasan (pilihan)">
                                <button name="decision" value="approve">Luluskan</button>
                                <button name="decision" value="reject">Tolak</button>
                            </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5">Tiada permohonan kuota menunggu.</td></tr>
                @endforelse
            </table>
        </div>

        <!-- TAB 2: PEMANTAUAN KUOTA PESAKIT -->
        <div id="seksyen-kuota" class="section-view">
            <h3>Pemantauan Status Kuota Pesakit Semasa</h3>
            <p style="font-size: 13px; color: #666; margin-top: -10px;">Maklumat ini dipanjangkan dari Papan Pemuka DIS & KPF untuk perancangan perolehan tahunan UFL.</p>
            <table>
                <tr>
                    <th>Jabatan</th>
                    <th>Nama Ubat</th>
                    <th>Had Kuota Pesakit</th>
                    <th>Pesakit Daftar</th>
                    <th>Status Slot</th>
                </tr>
                @forelse ($quotas as $quota)
                    <tr><td>{{ $quota->department }}</td><td>{{ $quota->medicine->name }}</td><td>{{ $quota->total_quantity }}</td><td><b>{{ $quota->used_quantity }}</b></td><td><span class="status-badge">Baki: {{ max(0, $quota->total_quantity - $quota->used_quantity) }}</span></td></tr>
                @empty
                    <tr><td colspan="5">Tiada kuota berdaftar.</td></tr>
                @endforelse
            </table>
        </div>

        <!-- TAB 3: REKOD PESARA (VOT 080499/27401) -->
        <div id="seksyen-pesara" class="section-view" style="border-top-color: var(--purple);">
            <div style="display: flex; justify-content: space-between; align-items: flex-start;">
                <div>
                    <h3 style="color: var(--purple); margin-top: 0;">Profil Kos Rawatan Pesara (Vot 080499/27401)</h3>
                    <p style="font-size: 13px; color: #666; margin-top: -5px; margin-bottom: 20px;">Memantau nilai peruntukan perubatan bagi membalas jasa pesara kerajaan secara individu.</p>
                </div>
            </div>
            
            <div class="grid-2">
                <div class="budget-box">
                    <div>
                        <h4>Jumlah Pesara (Headcount)</h4>
                        <span style="font-size: 12px; color: #666;">Bilangan pesara berdaftar</span>
                    </div>
                    <div class="budget-amount" style="color: #333;">{{ $retireeApplications->count() }} <span style="font-size: 14px; font-weight: normal;">Pesakit</span></div>
                </div>
                
                <div class="budget-box">
                    <div>
                        <h4>Jumlah Kos Keseluruhan (Tahunan)</h4>
                        <span style="font-size: 12px; color: #666;">Total Vot 080499/27401</span>
                    </div>
                    <div class="budget-amount">RM {{ number_format($retireeApplications->sum('annual_cost'), 2) }}</div>
                </div>
            </div>

            <table class="table-hover" style="margin-top: 10px;">
                <tr>
                    <th width="5%">Bil</th>
                    <th width="25%">Maklumat Pesara</th>
                    <th width="35%">Senarai Ubat Terkawal Dibekalkan</th>
                    <th width="15%" style="text-align: right;">Kos Sebulan</th>
                    <th width="20%" style="text-align: right;">Jumlah Kos Setahun</th>
                </tr>
                @forelse ($retireeApplications as $application)
                <tr>
                    <td>1</td>
                    <td>
                        <strong style="color: var(--burgundy);">{{ $application->patient_name }}</strong><br>
                        <span style="font-size: 11px; color: #666;">RN: {{ $application->patient_identifier }}</span><br>
                        <span style="font-size: 11px; color: #666;">Jabatan: {{ $application->medicine?->department }}</span>
                    </td>
                    <td>
                        <ul class="ubat-list">
                            <li>{{ $application->medicine?->name }} (RM {{ number_format($application->monthly_cost ?? 0, 2) }}/bln)</li>
                        </ul>
                    </td>
                    <td style="text-align: right; color: #444;">RM {{ number_format($application->monthly_cost ?? 0, 2) }}</td>
                    <td style="text-align: right; font-weight: bold; font-size: 14px; color: var(--burgundy);">RM {{ number_format($application->annual_cost ?? 0, 2) }}</td>
                </tr>
                @empty
                    <tr><td colspan="5">Tiada profil kos pesara untuk ditunjukkan.</td></tr>
                @endforelse
            </table>
            
            <div style="margin-top: 15px; text-align: right;">
                <button style="background: var(--purple); color: white; border: none; padding: 10px 15px; border-radius: 5px; font-weight: bold; cursor: pointer;">🖨️ Cetak Profil Kos Pesara</button>
            </div>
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