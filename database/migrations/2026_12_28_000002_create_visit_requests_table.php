<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('visit_requests', function (Blueprint $table) {
            $table->id();
            $table->uuid('submission_key')->unique();
            $table->string('service', 80);
            $table->date('visit_date')->nullable();
            $table->string('time_slot', 20)->nullable();
            $table->string('name', 120);
            $table->string('phone', 20)->index();
            $table->string('email')->nullable();
            $table->text('notes')->nullable();
            $table->string('status', 20)->default('requested');
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('handled_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'visit_date']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('visit_requests');
    }
};
