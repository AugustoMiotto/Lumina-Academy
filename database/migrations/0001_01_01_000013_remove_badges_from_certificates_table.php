<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::table('certificates')->where('type', 'badge')->delete();

        Schema::table('certificates', function (Blueprint $table): void {
            $table->dropUnique(['user_id', 'course_id', 'type']);
            $table->dropColumn('type');
            $table->unique(['user_id', 'course_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('certificates', function (Blueprint $table): void {
            $table->dropUnique(['user_id', 'course_id']);
            $table->enum('type', ['badge', 'certificate'])->default('certificate')->after('hash_code');
            $table->unique(['user_id', 'course_id', 'type']);
        });
    }
};
