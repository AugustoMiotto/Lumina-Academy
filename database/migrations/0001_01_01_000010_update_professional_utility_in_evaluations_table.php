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
        // Converte primeiro para string para evitar conflito com CHECK constraint de boolean no SQLite
        Schema::table('evaluations', function (Blueprint $table): void {
            $table->string('professional_utility', 20)->default('sim')->change();
        });

        DB::table('evaluations')
            ->whereIn('professional_utility', ['1', 1, 'true'])
            ->update(['professional_utility' => 'sim']);

        DB::table('evaluations')
            ->whereIn('professional_utility', ['0', 0, 'false'])
            ->update(['professional_utility' => 'nao']);

        Schema::table('evaluations', function (Blueprint $table): void {
            $table->enum('professional_utility', ['sim', 'parcialmente', 'nao'])->default('sim')->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('evaluations', function (Blueprint $table): void {
            $table->string('professional_utility', 20)->default('1')->change();
        });

        DB::table('evaluations')
            ->whereIn('professional_utility', ['sim', 'parcialmente'])
            ->update(['professional_utility' => '1']);

        DB::table('evaluations')
            ->where('professional_utility', 'nao')
            ->update(['professional_utility' => '0']);

        Schema::table('evaluations', function (Blueprint $table): void {
            $table->boolean('professional_utility')->default(true)->change();
        });
    }
};
