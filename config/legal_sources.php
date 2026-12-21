<?php

// JEU DE DÉMONSTRATION (voir config/referentials.php).
// `domains` vide : toutes les matières. `environments` : environnements d'application où la source est utilisable.
// `hosts` : seuls hôtes que le provider a le droit d'appeler.

return [
    'SRC001' => [
        'name' => 'Légifrance',
        'document_types' => ['legislation'],
        'jurisdiction' => 'FR',
        'language' => 'fr',
        'domains' => [],
        'hosts' => ['sandbox-api.piste.gouv.fr', 'api.piste.gouv.fr'],
        'environments' => ['local', 'staging', 'production'],
    ],
    'SRC002' => [
        'name' => 'Judilibre (Cour de cassation et juridictions judiciaires)',
        'document_types' => ['case_law'],
        'jurisdiction' => 'FR',
        'language' => 'fr',
        'domains' => [],
        'hosts' => ['sandbox-api.piste.gouv.fr', 'api.piste.gouv.fr'],
        'environments' => ['local', 'staging', 'production'],
    ],
    'SRC900' => [
        'name' => 'Sources de test (références fictives)',
        'document_types' => ['legislation', 'case_law', 'institutional'],
        'jurisdiction' => 'FR',
        'language' => 'fr',
        'domains' => [],
        'hosts' => [],
        'environments' => ['local', 'testing'],
    ],
];
