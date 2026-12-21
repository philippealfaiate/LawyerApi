<?php

it('only references known codes between referentials', function () {
    $unknown = [];

    foreach (config('specialisations') as $code => $specialisation) {
        foreach ($specialisation['qualifications'] as $qualification) {
            if (! array_key_exists($qualification, config('qualifications'))) {
                $unknown[] = "{$code} -> {$qualification}";
            }
        }
    }

    foreach (config('dominant_activities') as $code => $activity) {
        foreach ($activity['domains'] as $domain) {
            if (! array_key_exists($domain, config('legal_domains'))) {
                $unknown[] = "{$code} -> {$domain}";
            }
        }
    }

    foreach (config('legal_topics') as $code => $topic) {
        if (! array_key_exists($topic['domain'], config('legal_domains'))) {
            $unknown[] = "{$code} -> {$topic['domain']}";
        }
    }

    foreach (config('legal_sources') as $code => $source) {
        foreach ($source['domains'] as $domain) {
            if (! array_key_exists($domain, config('legal_domains'))) {
                $unknown[] = "{$code} -> {$domain}";
            }
        }
    }

    expect($unknown)->toBe([]);
});

it('declares a version for every referential', function () {
    $referentials = ['specialisations', 'qualifications', 'dominant_activities', 'legal_domains', 'legal_sources', 'legal_topics', 'professional_rules'];

    expect(array_keys(config('referentials.versions')))->toEqualCanonicalizing($referentials);
});

it('documents every professional rule with a reference text, a check date and an activation flag', function () {
    foreach (config('professional_rules.rules') as $id => $rule) {
        expect($rule)->toHaveKeys(['text', 'verified_at', 'enabled'], $id);
    }
});

it('flags the CNB decision of 11 September 2026 as awaiting human verification', function () {
    $rule = config('professional_rules.rules.CNB-2026-09-11-RIN-10-2');

    expect($rule['requires_human_verification'])->toBeTrue()
        ->and($rule['verified_at'])->toBeNull()
        ->and($rule['enabled'])->toBeTrue();
});
