<?php

/*
|--------------------------------------------------------------------------
| Référentiels de l'application : versions et périmètre
|--------------------------------------------------------------------------
|
| Les identifiants (SPE, QUA, ACT, DOM, SRC, TOP) sont propres à l'application.
| La version de chaque référentiel est enregistrée dans chaque contexte d'article.
|
| ATTENTION : les référentiels DOM, ACT, SRC et TOP sont un JEU MINIMAL DE
| DÉMONSTRATION, non validé par un avocat. Ne pas s'y fier en production.
*/

return [

    'versions' => [
        'specialisations' => 'CNB-2026-12-21',
        'qualifications' => 'CNB-2026-12-21',
        'dominant_activities' => 'demo-0.1 (a valider par un avocat)',
        'legal_domains' => 'demo-0.1 (a valider par un avocat)',
        'legal_sources' => 'demo-0.1',
        'legal_topics' => 'demo-0.1 (a valider par un avocat)',
        'professional_rules' => '2026-12-21',
    ],

    // Périmètre de la v1 : droit français, langue française.
    'supported_jurisdictions' => ['FR'],
    'supported_languages' => ['fr'],

];
