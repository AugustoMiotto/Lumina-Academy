<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Adiciona datas/horários específicos de início, término e conclusão do curso.
     */
    public function up(): void
    {
        Schema::table('courses', function (Blueprint $table): void {
            $table->timestamp('starts_at')->nullable()->after('meeting_link');
            $table->timestamp('ends_at')->nullable()->after('starts_at')->index();
            $table->timestamp('finished_at')->nullable()->after('ends_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('courses', function (Blueprint $table): void {
            $table->dropColumn(['starts_at', 'ends_at', 'finished_at']);
        });
    }
};
