<?php

namespace App\Http\Controllers;

use App\Enums\ApplicationStatus;
use App\Enums\UserRole;
use App\Models\Application;
use App\Models\Dispensation;
use App\Models\MedicineQuota;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminController extends Controller
{
    public function index(): View
    {
        return view('admin', [
            'activeApplications' => Application::query()->whereNotIn('status', [ApplicationStatus::Draft, ApplicationStatus::Rejected, ApplicationStatus::Dispensed])->count(),
            'criticalQuotas' => MedicineQuota::query()->whereColumn('used_quantity', '>=', 'total_quantity')->count(),
            'retireeCount' => Application::query()->where('is_retiree', true)->distinct('patient_identifier')->count('patient_identifier'),
            'retireeCost' => Application::query()->where('is_retiree', true)->whereNotIn('status', [ApplicationStatus::Draft, ApplicationStatus::Rejected])->sum('annual_cost'),
            'dispensedToday' => Dispensation::query()->whereDate('dispensed_at', today())->count(),
            'users' => User::query()->orderBy('role')->orderBy('name')->get(),
            'roles' => UserRole::cases(),
        ]);
    }

    public function storeUser(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'login_id' => ['required', 'alpha_dash', 'max:100', 'unique:users,login_id'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'role' => ['required', Rule::enum(UserRole::class)],
            'department' => ['nullable', 'string', 'max:255'],
            'password' => ['required', 'string', 'min:12', 'confirmed'],
        ]);

        User::query()->create($data);

        return back()->with('success', 'Akaun pengguna berjaya diwujudkan.');
    }
}
