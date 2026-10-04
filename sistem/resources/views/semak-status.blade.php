<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Semakan Status Pesakit - RxBridge</title>
    <style>
        /* Tema Biru Perubatan untuk Pesakit (Tenang & Dipercayai) */
        :root { --med-blue: #0284c7; --dark-blue: #0369a1; --light-bg: #f0f9ff; --success: #16a34a; --warning: #d97706; --danger: #dc2626; }
        body { font-family: 'Segoe UI', Arial, sans-serif; background: var(--light-bg); margin: 0; display: flex; flex-direction: column; align-items: center; min-height: 100vh; }
        
        .header { background: var(--med-blue); color: white; width: 100%; padding: 15px 0; text-align: center; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .header h1 { margin: 0; font-size: 20px; }
        .header p { margin: 5px 0 0; font-size: 12px; opacity: 0.9; }
        
        .container { width: 100%; max-width: 500px; padding: 20px; box-sizing: border-box; }
        
        /* Kad Carian */
        .search-card { background: white; padding: 25px; border-radius: 10px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); text-align: center; }
        .search-card h3 { margin-top: 0; color: var(--dark-blue); font-size: 18px; }
        .search-card p { color: #666; font-size: 13px; margin-bottom: 20px; }
        
        input[type="text"] { width: 100%; padding: 12px 15px; border: 2px solid #e0f2fe; border-radius: 8px; font-size: 16px; text-align: center; box-sizing: border-box; margin-bottom: 15px; transition: 0.3s; }
        input[type="text"]:focus { outline: none; border-color: var(--med-blue); }
        
        .btn-semak { background: var(--med-blue); color: white; border: none; padding: 12px; width: 100%; border-radius: 8px; font-size: 16px; font-weight: bold; cursor: pointer; transition: 0.3s; }
        .btn-semak:hover { background: var(--dark-blue); }
        
        /* Kad Keputusan */
        #result-card { display: none; background: white; padding: 25px; border-radius: 10px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); margin-top: 20px; }
        .patient-info { border-bottom: 1px dashed #ccc; padding-bottom: 15px; margin-bottom: 20px; }
        .patient-info h4 { margin: 0; color: var(--dark-blue); font-size: 18px; }
        .patient-info p { margin: 5px 0 0; font-size: 13px; color: #555; }
        
        /* Stepper (Garis Masa Status) */
        .stepper { position: relative; margin: 0; padding: 0; list-style: none; }
        .stepper::before { content: ''; position: absolute; top: 0; left: 15px; height: 100%; width: 2px; background: #e2e8f0; }
        
        .step { position: relative; padding-left: 45px; margin-bottom: 25px; min-height: 30px; }
        .step:last-child { margin-bottom: 0; }
        
        /* Bulatan Ikon */
        .step::before { content: ''; position: absolute; left: 0; top: 0; width: 32px; height: 32px; background: #e2e8f0; border-radius: 50%; z-index: 1; display: flex; justify-content: center; align-items: center; color: white; font-weight: bold; font-size: 14px; }
        
        /* Teks dalam Timeline */
        .step-title { font-weight: bold; font-size: 14px; color: #94a3b8; display: block; margin-bottom: 3px; }
        .step-desc { font-size: 12px; color: #94a3b8; margin: 0; }
        
        /* Status: Completed (Hijau) */
        .step.completed::before { content: '✓'; background: var(--success); }
        .step.completed .step-title { color: var(--success); }
        .step.completed .step-desc { color: #555; }
        
        /* Status: Active/Current (Biru) */
        .step.active::before { content: '⏳'; background: var(--med-blue); box-shadow: 0 0 0 4px #e0f2fe; }
        .step.active .step-title { color: var(--med-blue); }
        .step.active .step-desc { color: #333; font-weight: bold; }
        
        /* Status: Rejected (Merah) */
        .step.rejected::before { content: '✗'; background: var(--danger); }
        .step.rejected .step-title { color: var(--danger); }
        
        .alert-box { padding: 12px; background: #fef2f2; border-left: 4px solid var(--danger); color: var(--danger); font-size: 13px; margin-top: 20px; border-radius: 4px; display: none; }
    </style>
</head>
<body>

    <div class="header">
        <h1>Portal Pesakit HSAH</h1>
        <p>Semakan Status Permohonan Ubat</p>
    </div>

    <div class="container">
        
        <div class="search-card" @if(isset($searched)) style="display:none" @endif>
            <h3>Jejak Permohonan Anda</h3>
            <p>Sila masukkan Nombor Kad Pengenalan atau Nombor RN Pesakit.</p>
            <form method="POST" action="{{ route('status.search') }}">
                @csrf
                <input type="text" name="identifier" value="{{ old('identifier') }}" placeholder="Nombor Kad Pengenalan atau RN" required>
                <input type="text" name="phone_last4" inputmode="numeric" pattern="[0-9]{4}" maxlength="4" placeholder="4 digit terakhir nombor telefon pesakit" required>
                <button class="btn-semak" type="submit">Semak Status</button>
            </form>
        </div>

        @if(isset($searched))
            @forelse ($applications as $application)
                <div id="result-card" style="display:block">
                    <div class="patient-info">
                        <h4>{{ $application->patient_name }}</h4>
                        <p>Ubat: <strong style="color:var(--med-blue)">{{ $application->medicine?->name ?? '—' }}</strong></p>
                        <p>Status: <strong>{{ $application->status->label() }}</strong></p>
                        <p>Tarikh dihantar: {{ $application->submitted_at?->format('d M Y') }}</p>
                    </div>
                    <ul class="stepper">
                        @foreach ($application->events as $event)
                            <li class="step {{ $loop->last ? 'active' : 'completed' }}">
                                <span class="step-title">{{ \App\Enums\ApplicationStatus::from($event->to_status)->label() }}</span>
                                <p class="step-desc">{{ $event->created_at->format('d M Y H:i') }}</p>
                            </li>
                        @endforeach
                    </ul>
                    @if($application->status === \App\Enums\ApplicationStatus::Rejected)
                        <div class="alert-box" style="display:block">Permohonan tidak diluluskan. Sila hubungi doktor yang merawat untuk maklumat lanjut.</div>
                    @endif
                </div>
            @empty
                <p role="status">Tiada rekod dijumpai. Sila semak nombor yang dimasukkan.</p>
            @endforelse
            <a href="{{ route('status.form') }}">Buat semakan lain</a>
        @endif
    </div>
</body>
</html>