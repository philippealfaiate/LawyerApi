<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Informations rattachées à la personne physique (l'avocat), jamais au cabinet.
     */
    public function up(): void
    {
        Schema::create('lawyer_certifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lawyer_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20); // specialisation | qualification
            $table->string('code', 20); // SPE### ou QUA###
            $table->string('specialisation_code', 20)->nullable(); // SPE### dont relève une qualification
            $table->string('status', 20)->default('valid');
            $table->date('valid_from')->nullable();
            $table->date('valid_until')->nullable();
            $table->timestamps();

            $table->unique(['lawyer_id', 'type', 'code']);
        });

        Schema::create('lawyer_dominant_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lawyer_id')->constrained()->cascadeOnDelete();
            $table->string('code', 20); // ACT###
            $table->timestamps();

            $table->unique(['lawyer_id', 'code']);
        });

        Schema::create('lawyer_confirmed_domains', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lawyer_id')->constrained()->cascadeOnDelete();
            $table->string('code', 20); // DOM###
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamps();

            $table->unique(['lawyer_id', 'code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lawyer_confirmed_domains');
        Schema::dropIfExists('lawyer_dominant_activities');
        Schema::dropIfExists('lawyer_certifications');
    }
};
