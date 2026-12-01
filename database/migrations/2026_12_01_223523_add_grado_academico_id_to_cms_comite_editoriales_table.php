<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cms_comite_editoriales', function (Blueprint $table) {
            if (! Schema::hasColumn('cms_comite_editoriales', 'grado_academico_id')) {
                $table->foreignId('grado_academico_id')
                    ->nullable()
                    ->after('institucion_id')
                    ->constrained('grado_academicos')
                    ->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('cms_comite_editoriales', function (Blueprint $table) {
            if (Schema::hasColumn('cms_comite_editoriales', 'grado_academico_id')) {
                $table->dropConstrainedForeignId('grado_academico_id');
            }
        });
    }
};
