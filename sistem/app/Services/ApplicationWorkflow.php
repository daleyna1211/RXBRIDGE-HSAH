<?php

namespace App\Services;

use App\Enums\ApplicationStatus;
use App\Enums\UserRole;
use App\Models\Application;
use App\Models\ApplicationEvent;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ApplicationWorkflow
{
    public function transition(
        Application $application,
        User $actor,
        ApplicationStatus $expected,
        ApplicationStatus $next,
        string $action,
        ?string $comment = null,
        array $attributes = [],
        array $metadata = [],
    ): Application {
        return DB::transaction(function () use ($application, $actor, $expected, $next, $action, $comment, $attributes, $metadata) {
            $locked = Application::query()->lockForUpdate()->findOrFail($application->id);

            if ($locked->status !== $expected) {
                throw ValidationException::withMessages([
                    'application' => 'Status permohonan telah berubah. Sila muat semula senarai.',
                ]);
            }

            $locked->fill([...$attributes, 'status' => $next]);
            $locked->save();

            ApplicationEvent::query()->create([
                'application_id' => $locked->id,
                'actor_id' => $actor->id,
                'action' => $action,
                'from_status' => $expected->value,
                'to_status' => $next->value,
                'comment' => $comment,
                'metadata' => $metadata ?: null,
            ]);

            return $locked->refresh();
        });
    }

    public function roleCanReview(UserRole $role, ApplicationStatus $status): bool
    {
        return match ($role) {
            UserRole::Dis => $status === ApplicationStatus::PendingDis,
            UserRole::Kpf => $status === ApplicationStatus::PendingKpf,
            UserRole::Director => $status === ApplicationStatus::PendingDirector,
            default => false,
        };
    }
}
