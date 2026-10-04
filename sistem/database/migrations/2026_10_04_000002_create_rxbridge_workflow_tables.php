<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('medicines', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('department');
            $table->decimal('monthly_cost', 10, 2)->default(0);
            $table->unsignedInteger('patient_limit')->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('applicant_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('medicine_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('patient_name')->nullable();
            $table->string('patient_identifier')->nullable()->index();
            $table->string('ward')->nullable();
            $table->unsignedTinyInteger('patient_age')->nullable();
            $table->string('diagnosis')->nullable();
            $table->string('patient_phone', 40)->nullable();
            $table->date('needed_at')->nullable();
            $table->boolean('is_retiree')->default(false);
            $table->string('retiree_card_path')->nullable();
            $table->string('duration')->nullable();
            $table->text('justification')->nullable();
            $table->text('supply_notes')->nullable();
            $table->decimal('monthly_cost', 10, 2)->nullable();
            $table->decimal('annual_cost', 12, 2)->nullable();
            $table->text('dis_comment')->nullable();
            $table->text('kpf_comment')->nullable();
            $table->text('director_comment')->nullable();
            $table->string('status')->default('draft')->index();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamps();
        });

        Schema::create('medicine_quotas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('medicine_id')->constrained()->cascadeOnDelete();
            $table->string('department');
            $table->unsignedInteger('total_quantity')->default(0);
            $table->unsignedInteger('used_quantity')->default(0);
            $table->timestamps();
            $table->unique(['medicine_id', 'department']);
        });

        Schema::create('quota_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('medicine_id')->constrained()->restrictOnDelete();
            $table->foreignId('requester_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('reviewer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('department');
            $table->unsignedInteger('requested_quantity');
            $table->text('reason');
            $table->text('review_comment')->nullable();
            $table->string('status')->default('pending')->index();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('purchase_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->string('po_number')->unique();
            $table->text('notes')->nullable();
            $table->timestamp('ordered_at');
            $table->timestamps();
        });

        Schema::create('dispensations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('dispensed_by')->constrained('users')->restrictOnDelete();
            $table->string('quantity');
            $table->boolean('patient_verified');
            $table->boolean('medicine_verified');
            $table->boolean('counselled');
            $table->string('recipient');
            $table->date('next_supply_at')->nullable();
            $table->timestamp('dispensed_at');
            $table->timestamps();
        });

        Schema::create('application_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_id')->constrained()->cascadeOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action');
            $table->string('from_status')->nullable();
            $table->string('to_status');
            $table->text('comment')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['application_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('application_events');
        Schema::dropIfExists('dispensations');
        Schema::dropIfExists('purchase_orders');
        Schema::dropIfExists('quota_requests');
        Schema::dropIfExists('medicine_quotas');
        Schema::dropIfExists('applications');
        Schema::dropIfExists('medicines');
    }
};
