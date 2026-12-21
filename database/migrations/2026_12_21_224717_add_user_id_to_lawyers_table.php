<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Lie un avocat à son compte utilisateur : sert à savoir qui peut approuver un article.
     */
    public function up(): void
    {
        Schema::table('lawyers', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->unique()->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('lawyers', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
        });
    }
};
