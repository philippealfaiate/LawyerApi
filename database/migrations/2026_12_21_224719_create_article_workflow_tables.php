<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('article_workflows', function (Blueprint $table) {
            $table->id();
            $table->foreignId('firm_id')->constrained()->cascadeOnDelete();
            $table->foreignId('lawyer_id')->constrained()->cascadeOnDelete();
            $table->json('request');
            $table->json('context')->nullable();
            $table->json('referential_versions')->nullable();
            $table->string('state', 40)->default('pending')->index();
            $table->string('blocked_reason', 40)->nullable();
            $table->unsignedSmallInteger('technical_attempts')->default(0);
            $table->unsignedSmallInteger('revision_rounds')->default(0);
            $table->unsignedInteger('input_tokens')->default(0);
            $table->unsignedInteger('output_tokens')->default(0);
            $table->unsignedInteger('token_budget')->nullable();
            $table->decimal('cost', 10, 4)->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();

            $table->index(['firm_id', 'state']);
        });

        Schema::create('article_workflow_steps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('article_workflow_id')->constrained()->cascadeOnDelete();
            $table->string('step', 40);
            $table->unsignedSmallInteger('round')->default(0); // tour de correction
            $table->unsignedSmallInteger('attempt')->default(1); // tentative technique
            $table->string('status', 20)->default('running');
            $table->json('input')->nullable();
            $table->json('output')->nullable();
            $table->string('provider', 40)->nullable();
            $table->string('model')->nullable(); // modèle réellement utilisé (failover)
            $table->string('prompt_version', 20)->nullable();
            $table->string('prompt_hash', 64)->nullable();
            $table->unsignedInteger('input_tokens')->default(0);
            $table->unsignedInteger('output_tokens')->default(0);
            $table->unsignedInteger('duration_ms')->nullable();
            $table->text('error')->nullable();
            $table->timestamps();

            $table->unique(['article_workflow_id', 'step', 'round', 'attempt']);
        });

        Schema::create('legal_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('article_workflow_id')->constrained()->cascadeOnDelete();
            $table->string('document_id', 20); // DOC000125, propre au workflow
            $table->string('jurisdiction', 2);
            $table->string('source', 20); // SRC###
            $table->json('domains');
            $table->string('document_type', 30);
            $table->string('authority')->nullable();
            $table->string('title');
            $table->string('reference');
            $table->string('url')->nullable();
            $table->string('language', 2);
            $table->date('publication_date')->nullable();
            $table->date('effective_from')->nullable();
            $table->date('effective_until')->nullable();
            $table->string('temporal_status', 20)->default('unknown'); // in_force | not_in_force | unknown
            $table->timestamp('retrieved_at');
            $table->string('content_hash', 64);
            $table->longText('text');
            $table->timestamps();

            $table->unique(['article_workflow_id', 'document_id']);
        });

        Schema::create('article_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('article_workflow_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('version');
            $table->string('author_type', 10); // agent | human
            $table->foreignId('author_lawyer_id')->nullable()->constrained('lawyers')->nullOnDelete();
            $table->json('content');
            $table->string('content_hash', 64);
            $table->timestamps();

            $table->unique(['article_workflow_id', 'version']);
        });

        Schema::create('article_approvals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('article_workflow_id')->constrained()->cascadeOnDelete();
            $table->foreignId('article_version_id')->constrained()->cascadeOnDelete();
            $table->foreignId('lawyer_id')->constrained()->cascadeOnDelete();
            $table->string('content_hash', 64); // empreinte de la version approuvée
            $table->boolean('responsibility_declared')->default(false);
            $table->boolean('ai_mention_enabled')->default(false);
            $table->timestamp('approved_at');
            $table->timestamp('revoked_at')->nullable(); // toute modification annule l'approbation
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('article_approvals');
        Schema::dropIfExists('article_versions');
        Schema::dropIfExists('legal_documents');
        Schema::dropIfExists('article_workflow_steps');
        Schema::dropIfExists('article_workflows');
    }
};
