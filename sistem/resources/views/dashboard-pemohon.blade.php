<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Papan Pemuka Preskriber - RxBridge</title>
    <style>
        :root { --burgundy: #4A0E1C; --olive: #6A7A30; --light-bg: #f4f6f8; }
        body { font-family: 'Segoe UI', Arial, sans-serif; background: var(--light-bg); margin: 0; }
        .header { background: var(--burgundy); color: white; padding: 15px 20px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 2px 10px rgba(0,0,0,0.2); }
        .header h2 { margin: 0; font-size: 18px; }
        .btn-logout { color: white; text-decoration: none; border: 1px solid white; padding: 5px 12px; border-radius: 4px; font-size: 13px; }
        .container { max-width: 900px; margin: 20px auto; padding: 0 15px; }
        .menu-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin-bottom: 30px; }
        .menu-card { background: white; border-radius: 8px; padding: 20px; text-align: center; cursor: pointer; border-bottom: 4px solid var(--olive); box-shadow: 0 4px 6px rgba(0,0,0,0.05); transition: 0.3s; }
        .menu-card:hover { transform: translateY(-3px); box-shadow: 0 6px 12px rgba(0,0,0,0.1); }
        .menu-card h3 { color: var(--burgundy); margin: 10px 0 5px; font-size: 16px; }
        .menu-card p { color: #666; font-size: 12px; margin: 0; }
        .section-view { display: none; background: white; padding: 30px; border-radius: 8px; box-shadow: 0 4px 10px rgba(0,0,0,0.05); border-top: 5px solid var(--burgundy); }
        .active-section { display: block; }
        .header-title { text-align: center; color: var(--burgundy); text-transform: uppercase; font-weight: bold; margin-bottom: 20px; }
        .section-title { background: var(--olive); color: white; padding: 8px 12px; margin-top: 25px; font-weight: bold; border-radius: 4px; font-size: 14px; display: flex; justify-content: space-between; align-items: center; }
        .form-group { margin-bottom: 15px; display: flex; flex-direction: column; text-align: left; }
        label { font-weight: 600; font-size: 13px; margin-bottom: 6px; color: #444; }
        input[type="text"], input[type="number"], input[type="date"], select, textarea { padding: 10px; border: 1px solid #ccc; border-radius: 5px; font-size: 14px; width: 100%; box-sizing: border-box; }
        .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; font-size: 13px; text-align: left; }
        th, td { padding: 10px; border-bottom: 1px solid #ddd; }
        th { background: #f9f9f9; color: var(--burgundy); }
        .status-badge { padding: 4px 8px; border-radius: 4px; color: white; font-size: 11px; font-weight: bold; }
        .btn-action { background: var(--olive); color: white; padding: 12px 15px; border: none; border-radius: 5px; width: 100%; font-weight: bold; cursor: pointer; margin-top: 15px; transition: 0.3s; font-size: 15px; }
        .btn-action:hover { background: #556B2F; }
        .btn-save { background: #f0ad4e; color: white; padding: 8px 12px; border: none; border-radius: 4px; font-size: 12px; font-weight: bold; cursor: pointer; }
        .btn-sign { background: var(--burgundy); color: white; padding: 10px; border: none; cursor: pointer; border-radius: 5px; font-weight: bold; width: 100%; margin-top: 10px; }
        .signature-box { border: 2px dashed var(--olive); padding: 15px; text-align: center; margin-top: 10px; background: #f9fcfa; display: none; color: var(--olive); border-radius: 5px; }
        .camera-upload { border: 2px dashed #999; background: #fcfcfc; padding: 15px; text-align: center; border-radius: 6px; margin-top: 10px; }
        #autosave-indicator { font-size: 11px; color: #666; text-align: right; margin-top: 5px; font-style: italic; }
        @media print {
            body { background: white; padding: 0; }
            .header, .menu-grid { display: none !important; }
            .section-view { display: none !important; border: none; box-shadow: none; padding: 0; }
            #seksyen-borang { display: block !important; }
            .section-title { background: #eee !important; color: #000 !important; -webkit-print-color-adjust: exact; }
            .btn-action, .btn-sign, .btn-save, .camera-upload, #autosave-indicator { display: none !important; }
            input, select, textarea { border: none; border-bottom: 1px solid black; border-radius: 0; padding: 5px 0; }
            .print-only { display: block !important; opacity: 1 !important; pointer-events: auto !important; margin-top: 20px; }
        }
        .print-only { display: none; }
    </style>
</head>
<body onload="loadDraft()">

    <div class="header">
        <h2>RxBridge | Preskriber</h2>
        <a href="/login" class="btn-logout">Log Keluar</a>
    </div>

    <div class="container">
        <!-- 4 Pilihan Utama -->
        <div class="menu-grid">
            <div class="menu-card" onclick="showSection('seksyen-borang')">
                <h3>📝 Isi Borang</h3><p>Permohonan Ubat</p>
            </div>
            <div class="menu-card" onclick="showSection('seksyen-status')">
                <h3>🔍 Semak Status</h3><p>Jejak kelulusan semasa</p>
            </div>
            <div class="menu-card" onclick="showSection('seksyen-kuota')">
                <h3>📦 Baki Kuota</h3><p>Semak ketersediaan ubat</p>
            </div>
            <div class="menu-card" onclick="showSection('seksyen-tambah-kuota')">
                <h3>📈 Tambah Kuota</h3><p>Mohon naik taraf</p>
            </div>
        </div>

        <!-- VIEW 1: Borang Permohonan Penuh (BK/018) -->
        <div id="seksyen-borang" class="section-view active-section">
            <div class="header-title">
                <h2 style="margin-bottom: 5px;">Borang Permohonan Ubat Terkawal</h2>
                <p style="margin-top: 0; font-size: 13px; color: #666;">HOSPITAL SULTAN ABDUL HALIM (HSAH/FAR/BK/018 pindaan 3)</p>
            </div>

            @if (auth()->user()->role->value === 'prescriber')
            <form id="borangBK018" action="{{ route('applicant.applications.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="draft_id" id="draft_id" value="{{ old('draft_id', $draft?->id) }}">
                @if ($errors->any())
                    <p role="alert" style="color:#b91c1c;">{{ $errors->first() }}</p>
                @endif
                @if (session('success'))
                    <p role="status" style="color:#166534;">{{ session('success') }}</p>
                @endif
                <!-- 1. DEMOGRAFIK PESAKIT -->
                <div class="section-title">
                    <span>1. DEMOGRAFIK PESAKIT</span>
                    <button type="button" class="btn-save" onclick="saveDraft()">💾 Simpan Draf</button>
                </div>
                <div id="autosave-indicator"></div>
                
                <div class="grid-2">
                    <div class="form-group"><label>Nama Pesakit</label><input type="text" name="patient_name" id="nama_pesakit" value="{{ old('patient_name', $draft?->patient_name) }}" oninput="triggerAutosave()" required></div>
                    <div class="form-group"><label>RN & No. Kad Pengenalan</label><input type="text" name="patient_identifier" id="rn_kp" value="{{ old('patient_identifier', $draft?->patient_identifier) }}" oninput="triggerAutosave()" required></div>
                    <div class="form-group"><label>Wad/Unit</label><input type="text" name="ward" id="wad" value="{{ old('ward', $draft?->ward) }}" oninput="triggerAutosave()" required></div>
                    <div class="form-group"><label>Umur</label><input type="number" name="patient_age" id="umur" value="{{ old('patient_age', $draft?->patient_age) }}" min="0" max="120" oninput="triggerAutosave()" required></div>
                    <div class="form-group"><label>Diagnosis</label><input type="text" name="diagnosis" id="diagnosis" value="{{ old('diagnosis', $draft?->diagnosis) }}" oninput="triggerAutosave()" required></div>
                    <div class="form-group"><label>No. Telefon Pesakit</label><input type="text" name="patient_phone" id="telefon" value="{{ old('patient_phone', $draft?->patient_phone) }}" oninput="triggerAutosave()" required></div>
                    <div class="form-group" style="grid-column: 1 / -1;"><label>Tarikh Ubat Diperlukan / TCA</label><input type="date" name="needed_at" id="tca" value="{{ old('needed_at', $draft?->needed_at?->format('Y-m-d')) }}" oninput="triggerAutosave()" required></div>
                </div>

                <!-- 2. MAKLUMAT PESARA -->
                <div class="section-title">2. MAKLUMAT PESAKIT (SEKIRANYA PESARA)</div>
                <div class="form-group">
                    <label style="display: flex; align-items: center; gap: 10px; cursor: pointer;">
                        <input type="checkbox" name="is_retiree" value="1" id="is_pesara" style="width: auto;" @checked(old('is_retiree', $draft?->is_retiree)) onchange="togglePesara(); triggerAutosave();"> 
                        Tandakan jika pesakit adalah pesara kerajaan
                    </label>
                </div>
                <div id="upload-section" class="camera-upload" style="display:none;">
                    <label style="color: var(--burgundy);">📸 Tangkap Gambar Kad Pesara</label>
                    <p style="font-size: 12px; color: #666; margin: 5px 0;">Sila gunakan kamera telefon pintar anda.</p>
                    <input type="file" name="retiree_card" accept="image/*" capture="environment">
                </div>

                <!-- 3. PERIHAL UBAT -->
                <div class="section-title">3. PERIHAL UBAT</div>
                <div class="form-group">
                    <label>Nama Ubat & Regimen Dos</label>
                    <select id="pilihan_ubat" onchange="triggerAutosave()" required>
                        <option value="">-- Sila Pilih Ubat FUKKM --</option>
                        @foreach ($medicines as $medicine)
                            <option value="{{ $medicine->id }}" @selected(old('medicine_id', $draft?->medicine_id) == $medicine->id)>{{ $medicine->department }} — {{ $medicine->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label>Jangkamasa Penggunaan</label>
                    <input type="text" name="duration" id="jangkamasa" value="{{ old('duration', $draft?->duration) }}" placeholder="Cth: 1 Bulan" oninput="triggerAutosave()" required>
                </div>
                <div class="form-group">
                    <label>Justifikasi Klinikal</label>
                    <textarea name="justification" id="justifikasi" rows="3" placeholder="Sila nyatakan justifikasi permohonan..." oninput="triggerAutosave()" required>{{ old('justification', $draft?->justification) }}</textarea>
                </div>

                <div class="grid-2">
                    <div>
                        <label>Tandatangan & Cop Pakar</label>
                        <label><input type="checkbox" name="specialist_attested" value="1" required @checked(old('specialist_attested', $draft?->specialist_attested))> Saya mengesahkan tandatangan dan cop pakar telah diperoleh.</label>
                    </div>
                    <div>
                        <label>Tandatangan & Cop Ketua Jabatan</label>
                        <label><input type="checkbox" name="department_head_attested" value="1" required @checked(old('department_head_attested', $draft?->department_head_attested))> Saya mengesahkan tandatangan dan cop Ketua Jabatan telah diperoleh.</label>
                    </div>
                </div>

                <div class="print-only">
                    <div class="section-title">4. KEGUNAAN JABATAN FARMASI</div>
                    <div class="grid-2" style="margin-top: 15px;">
                        <div class="form-group"><label>Catatan Pembekalan (Diisi oleh Farmasi)</label><textarea rows="3"></textarea></div>
                        <div class="form-group"><label>Kos Keseluruhan (RM)</label><input type="text"></div>
                    </div>
                    <div class="section-title">5. SOKONGAN & KELULUSAN</div>
                    <div class="grid-2" style="margin-top: 15px;">
                        <div class="form-group"><label>Ulasan KPF</label><textarea rows="2"></textarea></div>
                        <div class="form-group"><label>Ulasan Pengarah</label><textarea rows="2"></textarea></div>
                    </div>
                </div>

                <button type="submit" class="btn-action" style="margin-top: 30px;">Hantar Permohonan ke DIS</button>
            </form>
            @endif
        </div>

        <!-- VIEW 2: Semak Status -->
        <div id="seksyen-status" class="section-view">
            <h3 style="color: var(--burgundy); margin-top: 0;">Status Permohonan Terkini</h3>
            <table>
                <tr><th>Nama Pesakit</th><th>Ubat</th><th>Tarikh</th><th>Status</th></tr>
                @forelse ($applications as $application)
                    <tr><td>{{ $application->patient_name }}</td><td>{{ $application->medicine?->name ?? '—' }}</td><td>{{ $application->submitted_at?->format('d M Y') ?? '—' }}</td><td><span class="status-badge">{{ $application->status->label() }}</span></td></tr>
                @empty
                    <tr><td colspan="4">Tiada permohonan direkodkan.</td></tr>
                @endforelse
            </table>
        </div>

        <!-- VIEW 3: Semak Baki Kuota -->
        <div id="seksyen-kuota" class="section-view">
            <h3 style="color: var(--burgundy); margin-top: 0;">Maklumat Ketersediaan & Baki Kuota</h3>
            <input type="text" placeholder="Cari nama ubat...">
            <table>
                <tr>
                    <th>Nama Ubat</th>
                    <th>Jabatan</th>
                    <th style="text-align: center;">Total Kuantiti</th>
                    <th style="text-align: center;">Telah Digunakan</th>
                    <th style="text-align: center;">Baki Kuota</th>
                </tr>
                @forelse ($quotas as $quota)
                    <tr><td>{{ $quota->medicine->name }}</td><td>{{ $quota->department }}</td><td style="text-align:center">{{ $quota->total_quantity }}</td><td style="text-align:center">{{ $quota->used_quantity }}</td><td style="text-align:center;font-weight:bold">{{ max(0, $quota->total_quantity - $quota->used_quantity) }}</td></tr>
                @empty
                    <tr><td colspan="5">Tiada kuota didaftarkan.</td></tr>
                @endforelse
            </table>
        </div>

        <!-- VIEW 4: Mohon Tambah Kuota -->
        <div id="seksyen-tambah-kuota" class="section-view">
            <h3 style="color: var(--burgundy); margin-top: 0;">Permohonan Penambahan Kuota Jabatan</h3>
            @if (auth()->user()->role->value === 'prescriber')
            <form method="POST" action="{{ route('applicant.quotas.store') }}">
                @csrf
            <div class="form-group">
                <label>Pilih Ubat</label>
                <select name="medicine_id" required>
                    @foreach ($medicines as $medicine)
                        <option value="{{ $medicine->id }}">{{ $medicine->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="grid-2">
                <div class="form-group"><label>Jumlah Kuota Tambahan (Kotak/Unit)</label><input name="requested_quantity" type="number" min="1" max="1000000" placeholder="Cth: 50" required></div>
                <div class="form-group"><label>Jabatan Pemohon</label><input type="text" value="{{ auth()->user()->department }}" readonly></div>
            </div>
            <div class="form-group">
                <label>Justifikasi Penambahan</label>
                <textarea name="reason" rows="3" placeholder="Nyatakan sebab penambahan mendadak..." required></textarea>
            </div>
            
            <div style="margin-top: 15px;">
                <label>Pengesahan Pemohon</label>
                <label><input type="checkbox" name="requester_attested" value="1" required> Saya mengesahkan permohonan penambahan kuota ini.</label>
            </div>
            
            <button type="submit" class="btn-action">Hantar Permohonan Tambah Kuota ke UFL</button>
            </form>
            @endif
        </div>
    </div>

    <script>
        function showSection(id) {
            document.querySelectorAll('.section-view').forEach(el => el.classList.remove('active-section'));
            document.getElementById(id).classList.add('active-section');
        }
        function togglePesara() {
            document.getElementById('upload-section').style.display = document.getElementById('is_pesara').checked ? 'block' : 'none';
        }
        function signDoc(role, name) {
            const box = document.getElementById('sign-' + role);
            box.style.display = 'block';
            box.textContent = `Disahkan oleh ${@json(auth()->user()->name)} pada ${new Date().toLocaleString('ms-MY')}. Pengesahan ini direkodkan bersama penghantaran permohonan.`;
        }
        let autosaveTimer;
        function triggerAutosave() {
            clearTimeout(autosaveTimer);
            autosaveTimer = setTimeout(saveDraft, 30000);
            document.getElementById('autosave-indicator').innerText = "Menaip... menanti untuk autosimpan.";
        }
        async function saveDraft() {
            const form = document.getElementById('borangBK018');
            const response = await fetch(@json(route('applicant.drafts.store')), {
                method: 'POST',
                headers: { 'Accept': 'application/json' },
                body: new FormData(form)
            });
            const result = await response.json();
            if (!response.ok) {
                document.getElementById('autosave-indicator').innerText = result.message || "Draf gagal disimpan. Sila cuba lagi.";
                return;
            }
            document.getElementById('draft_id').value = result.draft_id;
            document.getElementById('autosave-indicator').innerText = "✔️ Draf disimpan pada " + new Date().toLocaleTimeString('ms-MY');
        }
        document.getElementById('borangBK018').addEventListener('submit', () => clearTimeout(autosaveTimer));
        togglePesara();
    </script>
</body>
</html>