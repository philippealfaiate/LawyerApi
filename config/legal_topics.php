<?php

// JEU DE DÉMONSTRATION, non validé par un avocat (voir config/referentials.php).
// `mandatory_questions` : questions juridiques que la recherche doit traiter, quoi que déclare l'agent.

return [
    'TOP001' => [
        'name' => 'Licenciement pour faute grave',
        'domain' => 'DOM002',
        'mandatory_questions' => [
            'Quelle est la définition de la faute grave ?',
            'Quelle procédure l’employeur doit-il respecter ?',
            'Quelles sont les conséquences pour le salarié ?',
        ],
    ],
    'TOP002' => [
        'name' => 'Divorce par consentement mutuel',
        'domain' => 'DOM005',
        'mandatory_questions' => [],
    ],
];
