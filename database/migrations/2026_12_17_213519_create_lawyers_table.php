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
        Schema::create('lawyers', function (Blueprint $table) {
            $table->id();
            $table->string('firstname');
            $table->string('lastname');
            $table->timestamps();
        });

        Schema::create('firm_lawyer', function (Blueprint $table) {
            $table->id();
            $table->foreignIdFor(\App\Models\Firm::class)->constrained()->cascadeOnDelete();
            $table->foreignIdFor(\App\Models\Lawyer::class)->constrained()->cascadeOnDelete();
            $table->string('email')->unique();
            $table->timestamps();

            $table->unique(['firm_id', 'lawyer_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('firm_lawyer');
        Schema::dropIfExists('lawyers');
    }
};
