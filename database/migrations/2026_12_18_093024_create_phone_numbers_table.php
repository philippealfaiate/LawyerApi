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
        Schema::create('phone_numbers', function (Blueprint $table): void {
            $table->id();
            $table->string('phoneable_type', 50); // Firm ou Office ou Lawyer ou OfficeLawyer
            $table->unsignedBigInteger('phoneable_id');

            $table->string('phone_e164', 16); // Numéro canonique E.164 : + suivi de 1 à 15 chiffres, sans espaces (ex. +33612345678).
            $table->char('iso_country', 2)->nullable(); // Code ISO 3166-1 alpha-2 du territoire du numéro, lorsqu’il est identifiable (ex. FR).
            $table->string('phone_type', 30)->nullable(); // Catégorie technique du numéro, déterminée si possible par libphonenumber (mobile, landline, etc.). Enum App/Enums/PhoneType

            $table->boolean('is_primary')->default(false);
            $table->boolean('is_public')->default(true); // Indique si le numéro est public ou non.

            $table->timestamps(); // created_at : création ; updated_at : dernière modification.

            // $table->index(['phoneable_type', 'phoneable_id'], 'phone_numbers_owner_index');
            // $table->index('phone_e164', 'phone_numbers_e164_index');
            // $table->index('iso_country', 'phone_numbers_iso_country_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('phones');
    }
};
