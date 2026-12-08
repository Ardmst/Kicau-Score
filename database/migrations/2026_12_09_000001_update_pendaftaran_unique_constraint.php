<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pendaftaran', function (Blueprint $table) {
            $table->dropUnique(['burung_id']);
            $table->unique(['kategori_lomba_id', 'burung_id']);
        });
    }

    public function down(): void
    {
        Schema::table('pendaftaran', function (Blueprint $table) {
            $table->dropUnique(['kategori_lomba_id', 'burung_id']);
            $table->unique('burung_id');
        });
    }
};
