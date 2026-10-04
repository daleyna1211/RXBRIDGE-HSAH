<?php

namespace App\Http\Controllers;

use App\Enums\ApplicationStatus;
use App\Enums\UserRole;
use App\Models\Application;
use App\Models\ApplicationEvent;
use App\Models\Dispensation;
use App\Models\Medicine;
use App\Models\MedicineQuota;
use App\Models\QuotaRequest;
use App\Services\ApplicationWorkflow;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ApplicationController extends Controller
{
    public function __construct(private readonly ApplicationWorkflow $workflow) {}

    public function applicant(): View
    {
        return view('dashboard-pemohon', [
            'medicines' => Medicine::query()->where('active', true)->orderBy('department')->orderBy('name')->get(),
            'applications' => Application::query()->with('medicine')->where('applicant_id', auth()->id())->latest()->get(),
            'draft' => Application::query()->where('applicant_id', auth()->id())->where('status', ApplicationStatus::Draft)->latest()->first(),
            'quotas' => MedicineQuota::query()->with('medicine')->orderBy('department')->get(),
            'quotaRequests' => QuotaRequest::query()->with('medicine')->where('requester_id', auth()->id())->latest()->get(),
        ]);
    }

    public function submit(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'draft_id' => ['nullable', 'integer'],
            'patient_name' => ['required', 'string', 'max:255'],
            'patient_identifier' => ['required', 'string', 'max:100'],
            'ward' => ['required', 'string', 'max:255'],
            'patient_age' => ['required', 'integer', 'between:0,120'],
            'diagnosis' => ['required', 'string', 'max:1000'],
            'patient_phone' => ['required', 'string', 'max:40'],
            'needed_at' => ['required', 'date', 'after_or_equal:today'],
            'medicine_id' => ['required', 'exists:medicines,id'],
            'is_retiree' => ['sometimes', 'boolean'],
            'specialist_attested' => ['required', 'accepted'],
            'department_head_attested' => ['required', 'accepted'],
            'retiree_card' => ['required_if:is_retiree,1', 'nullable', 'image', 'max:5120'],
            'duration' => ['required', 'string', 'max:255'],
            'justification' => ['required', 'string', 'max:5000'],
        ]);

        $draftId = $data['draft_id'] ?? null;
        unset($data['draft_id']);
        $data['is_retiree'] = $request->boolean('is_retiree');
        $data['specialist_attested'] = true;
        $data['department_head_attested'] = true;
        if ($request->hasFile('retiree_card')) {
            $data['retiree_card_path'] = $request->file('retiree_card')->store('retiree-cards', 'local');
        }

        $application = DB::transaction(function () use ($data, $draftId, $request) {
            if ($draftId) {
                $application = Application::query()
                    ->where('applicant_id', $request->user()->id)
                    ->lockForUpdate()
                    ->findOrFail($draftId);
                abort_unless($application->status === ApplicationStatus::Draft, 409);
                $application->fill($data)->save();

                return $this->workflow->transition(
                    $application,
                    $request->user(),
                    ApplicationStatus::Draft,
                    ApplicationStatus::PendingDis,
                    'submitted',
                    null,
                    ['submitted_at' => now()],
                    ['specialist_attested' => true, 'department_head_attested' => true],
                );
            }

            $application = Application::query()->create([
                ...$data,
                'applicant_id' => $request->user()->id,
                'status' => ApplicationStatus::PendingDis,
                'submitted_at' => now(),
            ]);
            ApplicationEvent::query()->create([
                'application_id' => $application->id,
                'actor_id' => $request->user()->id,
                'action' => 'submitted',
                'to_status' => ApplicationStatus::PendingDis->value,
                'metadata' => ['specialist_attested' => true, 'department_head_attested' => true],
            ]);

            return $application;
        });

        return redirect()->route('applicant.dashboard')->with('success', "Permohonan #{$application->id} telah dihantar ke DIS.");
    }

    public function storeDraft(Request $request)
    {
        $data = $request->validate([
            'draft_id' => ['nullable', 'integer'],
            'patient_name' => ['nullable', 'string', 'max:255'],
            'patient_identifier' => ['nullable', 'string', 'max:100'],
            'ward' => ['nullable', 'string', 'max:255'],
            'patient_age' => ['nullable', 'integer', 'between:0,120'],
            'diagnosis' => ['nullable', 'string', 'max:1000'],
            'patient_phone' => ['nullable', 'string', 'max:40'],
            'needed_at' => ['nullable', 'date'],
            'medicine_id' => ['nullable', 'exists:medicines,id'],
            'is_retiree' => ['sometimes', 'boolean'],
            'specialist_attested' => ['sometimes', 'boolean'],
            'department_head_attested' => ['sometimes', 'boolean'],
            'retiree_card' => ['nullable', 'image', 'max:5120'],
            'duration' => ['nullable', 'string', 'max:255'],
            'justification' => ['nullable', 'string', 'max:5000'],
        ]);

        $draftId = $data['draft_id'] ?? null;
        unset($data['draft_id']);
        $data['is_retiree'] = $request->boolean('is_retiree');
        $data['specialist_attested'] = $request->boolean('specialist_attested');
        $data['department_head_attested'] = $request->boolean('department_head_attested');
        if ($request->hasFile('retiree_card')) {
            $data['retiree_card_path'] = $request->file('retiree_card')->store('retiree-cards', 'local');
        }

        if ($draftId) {
            $application = Application::query()
                ->where('applicant_id', $request->user()->id)
                ->where('status', ApplicationStatus::Draft)
                ->findOrFail($draftId);
            $application->fill($data)->save();
        } else {
            $application = Application::query()->create([
                ...$data,
                'applicant_id' => $request->user()->id,
                'status' => ApplicationStatus::Draft,
            ]);
            ApplicationEvent::query()->create([
                'application_id' => $application->id,
                'actor_id' => $request->user()->id,
                'action' => 'draft_saved',
                'to_status' => ApplicationStatus::Draft->value,
            ]);
        }

        return response()->json(['draft_id' => $application->id, 'message' => 'Draf disimpan.']);
    }

    public function reviewQueue(Request $request): View
    {
        $role = $request->user()->role;
        if ($role === UserRole::Admin) {
            $role = match ($request->route()->getName()) {
                'dis.dashboard' => UserRole::Dis,
                'kpf.dashboard' => UserRole::Kpf,
                'director.dashboard' => UserRole::Director,
                default => abort(403),
            };
        }
        $status = match ($role) {
            UserRole::Dis => ApplicationStatus::PendingDis,
            UserRole::Kpf => ApplicationStatus::PendingKpf,
            UserRole::Director => ApplicationStatus::PendingDirector,
            default => abort(403),
        };

        return view($role === UserRole::Dis ? 'dashboard-dis' : 'dashboard-kpf', [
            'applications' => Application::query()->with(['medicine', 'applicant'])->where('status', $status)->oldest('submitted_at')->get(),
            'currentStatus' => $status,
            'quotas' => MedicineQuota::query()->with('medicine')->orderBy('department')->get(),
        ]);
    }

    public function decide(Request $request, Application $application): RedirectResponse
    {
        $actor = $request->user();
        $role = $actor->role;
        $current = $application->status;
        abort_unless($this->workflow->roleCanReview($role, $current), 403);

        $data = $request->validate([
            'decision' => ['required', Rule::in($role === UserRole::Dis ? ['support', 'reject'] : ['approve', 'escalate', 'reject'])],
            'comment' => ['required', 'string', 'max:5000'],
            'monthly_cost' => ['required_if:decision,support', 'nullable', 'numeric', 'min:0', 'max:99999999.99'],
        ]);

        $commentField = match ($role) {
            UserRole::Dis => 'dis_comment',
            UserRole::Kpf => 'kpf_comment',
            UserRole::Director => 'director_comment',
            default => abort(403),
        };
        $comment = $data['comment'] ?? null;
        $attributes = [$commentField => $comment];

        if ($role === UserRole::Dis && $data['decision'] === 'support') {
            $monthlyCost = (float) $data['monthly_cost'];
            $attributes += ['monthly_cost' => $monthlyCost, 'annual_cost' => round($monthlyCost * 12, 2)];
        }

        if ($data['decision'] === 'reject') {
            $next = ApplicationStatus::Rejected;
        } elseif ($data['decision'] === 'escalate') {
            $next = ApplicationStatus::PendingDirector;
        } elseif ($role === UserRole::Dis) {
            $next = ApplicationStatus::PendingKpf;
        } else {
            $next = ApplicationStatus::AwaitingPurchaseOrder;
        }

        DB::transaction(function () use ($application, $actor, $current, $next, $data, $comment, $attributes) {
            if ($next === ApplicationStatus::AwaitingPurchaseOrder && ! $application->is_retiree && $application->medicine_id) {
                $medicine = Medicine::query()->findOrFail($application->medicine_id);
                $quota = MedicineQuota::query()->where('medicine_id', $medicine->id)->where('department', $medicine->department)->lockForUpdate()->first();

                if (! $quota && $medicine->patient_limit !== null) {
                    $quota = MedicineQuota::query()->create([
                        'medicine_id' => $medicine->id,
                        'department' => $medicine->department,
                        'total_quantity' => $medicine->patient_limit,
                        'used_quantity' => 0,
                    ]);
                }

                if ($quota) {
                    abort_if($quota->used_quantity >= $quota->total_quantity, 409, 'Kuota ubat ini telah penuh.');
                    $quota->increment('used_quantity');
                }
            }

            $this->workflow->transition($application, $actor, $current, $next, $data['decision'], $comment, $attributes);
        });

        return back()->with('success', 'Keputusan permohonan telah direkodkan.');
    }

    public function status(Request $request): View
    {
        $data = $request->validate([
            'identifier' => ['required', 'string', 'max:100'],
            'phone_last4' => ['required', 'digits:4'],
        ]);

        return view('semak-status', [
            'applications' => Application::query()
                ->with(['medicine', 'events'])
                ->where('patient_identifier', $data['identifier'])
                ->where('patient_phone', 'like', '%'.$data['phone_last4'])
                ->whereNotNull('submitted_at')
                ->latest('submitted_at')
                ->get(),
            'searched' => true,
        ]);
    }

    public function storeQuotaRequest(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'medicine_id' => ['required', 'exists:medicines,id'],
            'requested_quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
            'reason' => ['required', 'string', 'max:5000'],
            'requester_attested' => ['required', 'accepted'],
        ]);
        $data['requester_id'] = $request->user()->id;
        $data['requester_attested'] = true;
        $data['department'] = $request->user()->department ?? Medicine::query()->findOrFail($data['medicine_id'])->department;
        QuotaRequest::query()->create($data);

        return back()->with('success', 'Permohonan kuota telah dihantar untuk tindakan UFL.');
    }

    public function downloadRetireeCard(Application $application)
    {
        abort_unless($application->is_retiree && $application->retiree_card_path, 404);
        abort_unless(Storage::disk('local')->exists($application->retiree_card_path), 404);

        return Storage::disk('local')->download($application->retiree_card_path);
    }

    public function quotaQueue(): View
    {
        return view('dashboard-ufl', [
            'applications' => Application::query()->with(['medicine', 'applicant'])->where('status', ApplicationStatus::AwaitingPurchaseOrder)->get(),
            'quotas' => MedicineQuota::query()->with('medicine')->get(),
            'quotaRequests' => QuotaRequest::query()->with(['medicine', 'requester'])->where('status', 'pending')->get(),
            'dispensations' => Dispensation::query()->with(['application.medicine', 'application.applicant', 'dispenser'])->latest('dispensed_at')->get(),
            'retireeApplications' => Application::query()->with('medicine')->where('is_retiree', true)->whereNotIn('status', [ApplicationStatus::Draft, ApplicationStatus::Rejected])->get(),
        ]);
    }

    public function reviewQuotaRequest(Request $request, QuotaRequest $quotaRequest): RedirectResponse
    {
        $data = $request->validate([
            'decision' => ['required', Rule::in(['approve', 'reject'])],
            'review_comment' => ['nullable', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($request, $quotaRequest, $data) {
            $locked = QuotaRequest::query()->lockForUpdate()->findOrFail($quotaRequest->id);
            abort_unless($locked->status === 'pending', 409);
            $locked->update([
                'status' => $data['decision'] === 'approve' ? 'approved' : 'rejected',
                'reviewer_id' => $request->user()->id,
                'review_comment' => $data['review_comment'] ?? null,
                'reviewed_at' => now(),
            ]);

            if ($data['decision'] === 'approve') {
                $quota = MedicineQuota::query()->firstOrCreate(
                    ['medicine_id' => $locked->medicine_id, 'department' => $locked->department],
                    ['total_quantity' => 0, 'used_quantity' => 0],
                );
                $quota->increment('total_quantity', $locked->requested_quantity);
            }
        });

        return back()->with('success', 'Keputusan permohonan kuota telah direkodkan.');
    }

    public function recordPurchaseOrder(Request $request, Application $application): RedirectResponse
    {
        abort_unless($application->status === ApplicationStatus::AwaitingPurchaseOrder, 409);
        $data = $request->validate([
            'po_number' => ['required', 'string', 'max:100', 'unique:purchase_orders,po_number'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($request, $application, $data) {
            $application = Application::query()->lockForUpdate()->findOrFail($application->id);
            abort_unless($application->status === ApplicationStatus::AwaitingPurchaseOrder, 409);
            $application->purchaseOrder()->create([
                ...$data,
                'created_by' => $request->user()->id,
                'ordered_at' => now(),
            ]);
            $this->workflow->transition($application, $request->user(), ApplicationStatus::AwaitingPurchaseOrder, ApplicationStatus::ReadyForDispensing, 'purchase_order_recorded', $data['notes'] ?? null);
        });

        return back()->with('success', 'Pesanan belian direkodkan; permohonan sedia untuk didispens.');
    }

    public function dispenseQueue(): View
    {
        return view('dashboard-op-ip', [
            'applications' => Application::query()->with(['medicine', 'applicant', 'purchaseOrder'])->where('status', ApplicationStatus::ReadyForDispensing)->get(),
            'dispensations' => Dispensation::query()->with(['application.medicine', 'application.applicant', 'dispenser'])->latest('dispensed_at')->get(),
        ]);
    }

    public function dispense(Request $request, Application $application): RedirectResponse
    {
        abort_unless($application->status === ApplicationStatus::ReadyForDispensing, 409);
        $data = $request->validate([
            'quantity' => ['required', 'string', 'max:100'],
            'patient_verified' => ['accepted'],
            'medicine_verified' => ['accepted'],
            'counselled' => ['accepted'],
            'recipient' => ['required', Rule::in(['Pesakit Sendiri', 'Waris / Penjaga', 'Kakitangan Wad (IP)'])],
            'next_supply_at' => ['nullable', 'date', 'after_or_equal:today'],
        ]);

        DB::transaction(function () use ($request, $application, $data) {
            $application = Application::query()->lockForUpdate()->findOrFail($application->id);
            abort_unless($application->status === ApplicationStatus::ReadyForDispensing, 409);
            $application->dispensation()->create([
                ...$data,
                'dispensed_by' => $request->user()->id,
                'patient_verified' => true,
                'medicine_verified' => true,
                'counselled' => true,
                'dispensed_at' => now(),
            ]);
            $this->workflow->transition($application, $request->user(), ApplicationStatus::ReadyForDispensing, ApplicationStatus::Dispensed, 'dispensed');
        });

        return back()->with('success', 'Pendispensan direkodkan dan status pesakit dikemaskini.');
    }
}
