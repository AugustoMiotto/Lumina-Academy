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
        Schema::table('courses', function (Blueprint $table): void {
            $table->boolean('is_synchronous')->default(false)->after('category')->index();
            $table->unsignedInteger('max_students')->nullable()->default(null)->change();
        });

        DB::table('courses')
            ->whereNotNull('max_students')
            ->update(['is_synchronous' => true]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('courses')
            ->whereNull('max_students')
            ->update(['max_students' => 30]);

        Schema::table('courses', function (Blueprint $table): void {
            $table->dropIndex(['is_synchronous']);
            $table->dropColumn('is_synchronous');
            $table->unsignedInteger('max_students')->nullable(false)->default(30)->change();
        });
    }
};
