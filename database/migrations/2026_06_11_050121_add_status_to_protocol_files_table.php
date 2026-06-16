<?php

use App\ProtocolFileStatus;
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
        Schema::table('protocol_files', function (Blueprint $table) {
            $table->string('status')->default(ProtocolFileStatus::Active->value)->index()->after('version_label');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('protocol_files', function (Blueprint $table) {
            $table->dropColumn('status');
        });
    }
};
