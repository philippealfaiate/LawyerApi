<?php

use App\Models\Lawyer;
use App\Models\User;
use Illuminate\Support\Facades\Schema;

it('creates the tables that trace an article workflow', function (string $table, array $columns) {
    expect(Schema::hasTable($table))->toBeTrue()
        ->and(Schema::hasColumns($table, $columns))->toBeTrue();
})->with([
    'workflows' => ['article_workflows', ['firm_id', 'lawyer_id', 'state', 'blocked_reason', 'technical_attempts', 'revision_rounds', 'input_tokens', 'output_tokens', 'token_budget']],
    'étapes' => ['article_workflow_steps', ['article_workflow_id', 'step', 'round', 'attempt', 'input', 'output', 'model', 'prompt_version', 'prompt_hash', 'duration_ms', 'error']],
    'documents juridiques' => ['legal_documents', ['article_workflow_id', 'document_id', 'source', 'temporal_status', 'retrieved_at', 'content_hash', 'text']],
    'versions' => ['article_versions', ['article_workflow_id', 'version', 'author_type', 'content', 'content_hash']],
    'approbations' => ['article_approvals', ['article_workflow_id', 'article_version_id', 'lawyer_id', 'content_hash', 'approved_at', 'revoked_at']],
]);

it('links a lawyer to a user account', function () {
    $user = User::factory()->create();
    $lawyer = Lawyer::factory()->create(['user_id' => $user->id]);

    expect($lawyer->user->is($user))->toBeTrue()
        ->and($user->lawyer->is($lawyer))->toBeTrue();
});
