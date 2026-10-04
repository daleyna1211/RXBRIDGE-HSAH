<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Papan Pemuka KPF - RxBridge</title>
    <style>
        :root { --navy: #1A365D; --blue: #2B6CB0; --light-bg: #f4f7f6; --burgundy: #4A0E1C; --olive: #6A7A30; --purple: #8e44ad; }
        body { font-family: 'Segoe UI', Arial, sans-serif; background: var(--light-bg); margin: 0; }
        
        .header { background: var(--navy); color: white; padding: 15px 20px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 2px 10px rgba(0,0,0,0.2); }
        .header h2 { margin: 0; font-size: 18px; }
        .btn-logout { color: white; text-decoration: none; border: 1px solid white; padding: 5px 12px; border-radius: 4px; font-size: 13px; }
        
        .container { max-width: 900px; margin: 20px auto; padding: 0 15px; }
        .card { background: white; padding: 25px; border-radius: 8px; box-shadow: 0 4px 10px rgba(0,0,0,0.05); border-top: 5px solid var(--navy); margin-bottom: 20px; }
        
        .card-header { display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #eee; padding-bottom: 10px; margin-bottom: 15px; }
        .card-header h3 { color: var(--navy); margin: 0; border: none; padding: 0; }
        
        table { width: 100%; border-collapse: collapse; margin-top: 10px; font-size: 13px; text-align: left; }
        th, td { padding: 12px; border-bottom: 1px solid #ddd; }
        th { background: #f0f4f8; color: var(--navy); }
        .table-hover tr:hover { background-color: #f9f9f9; cursor: pointer; }
        
        .status-badge { padding: 5px 10px; border-radius: 4px; color: white; font-size: 11px; font-weight: bold; display: inline-block; }
        .bg-dis { background: var(--olive); }
        .bg-pesara { background: var(--purple); }
        
        #keputusan-panel { display: none; }
        .info-section { background: #f8fafc; border-left: 4px solid var(--blue); padding: 15px; margin-bottom: 20px; border-radius: 4px; }
        .info-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; }
        .info-item span { display: block; font-size: 12px; color: #666; }
        .info-item strong { display: block; font-size: 14px; color: #222; }
        
        .ulasan-box { background: #eef2f6; padding: 15px; border-radius: 5px; margin-bottom: 20px; }
        .form-group { margin-bottom: 20px; }
        label { font-weight: bold; font-size: 13px; display: block; margin-bottom: 8px; color: #444; }
        textarea { width: 100%; padding: 12px; border: 1px solid #ccc; border-radius: 5px; font-size: 14px; box-sizing: border-box; }
        
        .action-buttons { display: flex; gap: 10px; margin-top: 20px; flex-wrap: wrap; }
        .btn { padding: 12px 15px; border: none; border-radius: 5px; font-weight: bold; cursor: pointer; color: white; transition: 0.3s; font-size: 14px; flex: 1; text-align: center; }
        .btn-lulus { background: #28a745; }
        .btn-pengarah { background: var(--navy); }
        .btn-tolak { background: var(--burgundy); }
        .btn-back { background: #888; flex: none; width: 100px; }
    </style>
</head>
<body>

    <div class="header">
        <h2>RxBridge | Papan Pemuka KPF (Kelulusan)</h2>
        <form action="{{ route('logout') }}" method="POST">@csrf<button class="btn-logout" type="submit">Log Keluar</button></form>
    </div>

    <div class="container">
        
        <div id="senarai-panel" class="card">
            <div class="card-header">
                <h3>Permohonan Menunggu Kelulusan (Disokong DIS)</h3>
            </div>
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
                        <td>{{ $application->medicine?->name }}<br><small>{{ $application->ward }} — {{ $application->justification }}<br>Anggaran setahun: RM {{ number_format($application->annual_cost ?? 0, 2) }}</small></td>
                        <td>
                            <p>{{ $application->dis_comment }}</p>
                            @if (auth()->user()->role->value !== 'admin')
                            <form method="POST" action="{{ $currentStatus->value === 'pending_director' ? route('director.applications.decide', $application) : route('kpf.applications.decide', $application) }}">
                                @csrf
                                @if ($application->retiree_card_path)
                                    <a href="{{ $currentStatus->value === 'pending_director' ? route('director.applications.retiree-card', $application) : route('kpf.applications.retiree-card', $application) }}">Lihat kad pesara</a>
                                @endif
                                <textarea name="comment" placeholder="Ulasan keputusan" required></textarea>
                                @if ($currentStatus->value === 'pending_director')
                                    <button class="btn btn-lulus" name="decision" value="approve">Lulus</button>
                                @else
                                    <button class="btn btn-lulus" name="decision" value="approve">Lulus ke UFL</button>
                                    <button class="btn btn-pengarah" name="decision" value="escalate">Angkat ke Pengarah</button>
                                @endif
                                <button class="btn btn-tolak" name="decision" value="reject">Tolak</button>
                            </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5">Tiada permohonan menunggu keputusan.</td></tr>
                @endforelse
            </table>
        </div>

    </div>
</body>
</html>