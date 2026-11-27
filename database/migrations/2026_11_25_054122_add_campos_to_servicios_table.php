<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('servicios', function (Blueprint $table) {
            $table->text('descripcion')->nullable()->after('precio');
            $table->unsignedSmallInteger('duracion')->default(60)->after('descripcion'); // minutos
            $table->boolean('activo')->default(true)->after('duracion');
        });
    }

    public function down(): void
    {
        Schema::table('servicios', function (Blueprint $table) {
            $table->dropColumn(['descripcion', 'duracion', 'activo']);
        });
    }
};
