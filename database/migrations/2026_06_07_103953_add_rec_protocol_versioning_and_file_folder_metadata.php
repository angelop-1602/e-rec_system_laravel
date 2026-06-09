<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('protocol_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('protocol_id')->constrained()->cascadeOnDelete();
            $table->foreignId('protocol_submission_id')->nullable()->constrained('protocol_submissions')->nullOnDelete();
            $table->unsignedInteger('version_number');
            $table->foreignId('previous_protocol_version_id')->nullable()->constrained('protocol_versions')->nullOnDelete();
            $table->foreignId('next_protocol_version_id')->nullable()->constrained('protocol_versions')->nullOnDelete();
            $table->string('status')->default('pending')->index();
            $table->timestamp('approved_at')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->unique(['protocol_id', 'version_number']);
            $table->index('protocol_submission_id');
        });

        Schema::table('protocols', function (Blueprint $table) {
            $table->foreignId('current_protocol_version_id')->nullable()->after('current_submission_id')->constrained('protocol_versions')->nullOnDelete();
            $table->foreignId('current_approved_protocol_version_id')->nullable()->after('current_protocol_version_id')->constrained('protocol_versions')->nullOnDelete();
        });

        Schema::table('protocol_submissions', function (Blueprint $table) {
            $table->foreignId('previous_protocol_submission_id')->nullable()->after('protocol_id')->constrained('protocol_submissions')->nullOnDelete();
            $table->foreignId('protocol_version_id')->nullable()->after('previous_protocol_submission_id')->constrained('protocol_versions')->nullOnDelete();
            $table->unsignedInteger('protocol_version_number')->default(1)->after('submission_number');
            $table->string('status')->default('open')->index()->after('protocol_version_number');
            $table->timestamp('closed_at')->nullable()->after('submitted_at');
        });

        Schema::table('protocol_files', function (Blueprint $table) {
            $table->foreignId('protocol_version_id')->nullable()->after('protocol_submission_id')->constrained('protocol_versions')->nullOnDelete();
            $table->string('folder_type')->default('submitted_files')->index()->after('category');
            $table->string('document_type')->nullable()->index()->after('slot_key');
            $table->string('version_label', 40)->nullable()->after('document_type');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('protocol_files', function (Blueprint $table) {
            $table->dropConstrainedForeignId('protocol_version_id');
            $table->dropColumn(['folder_type', 'document_type', 'version_label']);
        });

        Schema::table('protocol_submissions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('previous_protocol_submission_id');
            $table->dropConstrainedForeignId('protocol_version_id');
            $table->dropColumn(['protocol_version_number', 'status', 'closed_at']);
        });

        Schema::table('protocols', function (Blueprint $table) {
            $table->dropConstrainedForeignId('current_protocol_version_id');
            $table->dropConstrainedForeignId('current_approved_protocol_version_id');
        });

        Schema::dropIfExists('protocol_versions');
    }
};
