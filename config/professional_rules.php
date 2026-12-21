<?php

/*
|--------------------------------------------------------------------------
| Règles déontologiques appliquées aux articles
|--------------------------------------------------------------------------
|
| Chaque règle : texte de référence, date de vérification, indicateur d'activation.
| Ces textes sont à faire vérifier par un humain avant tout usage réel.
|
| `reserved_terms` : radicaux comparés sans accent ni casse, en début de mot.
| `patterns` : expressions régulières (sur le texte sans accent, en minuscules).
*/

return [

    'rules' => [

        'RIN-10-2-MAX-ACTIVITIES' => [
            'text' => 'RIN, art. 10.2 : trois domaines d’activités dominantes au maximum par avocat.',
            'verified_at' => '2026-12-21',
            'enabled' => true,
            'max' => 3,
        ],

        'RIN-10-2-RESERVED-TERMS' => [
            'text' => 'RIN, art. 10.2 : « spécialiste », « spécialisé », « spécialité », « spécialisation » et les expressions prêtant à confusion sont réservés aux titulaires d’un certificat, dans la matière du certificat.',
            'verified_at' => '2026-12-21',
            'enabled' => true,
            'reserved_terms' => ['specialist', 'specialis', 'specialit', 'expert'],
        ],

        'CNB-2026-09-11-RIN-10-2' => [
            'text' => 'Décision du CNB du 11 septembre 2026 renforçant l’article 10.2 du RIN. Entrée en vigueur à vérifier par un humain : la règle la plus stricte est appliquée par défaut.',
            'verified_at' => null,
            'enabled' => true,
            'requires_human_verification' => true,
        ],

        'RIN-10-2-NATURAL-PERSON' => [
            'text' => 'RIN, art. 10.2 : ces informations se rapportent à une personne physique, jamais au cabinet dans son ensemble.',
            'verified_at' => '2026-12-21',
            'enabled' => true,
            // Formulations qui attribuent la mention au cabinet, à l'équipe ou à la structure.
            'firm_patterns' => [
                '\b(le|ce|notre|votre|du)\s+cabinet\b',
                '\bnotre\s+(equipe|etude|structure)\b',
                '\bnos\s+avocats?\b',
                '\bnous\s+(sommes|etes)\b',
            ],
        ],

        'RIN-10-2-NO-MISLEADING' => [
            'text' => 'Pas de mention mensongère, trompeuse, comparative ou dénigrante ; aucune garantie de résultat.',
            'verified_at' => '2026-12-21',
            'enabled' => true,
            'patterns' => [
                'guarantee' => ['severity' => 'major', 'regex' => '\b(resultat|succes|victoire)\s+garanti|\bgarantie?\s+(de\s+)?(resultat|succes|gagner)|\bvous\s+(allez|ferons?)\s+gagner|\bnous\s+gagnons\s+(a\s+)?(tous|chaque)'],
                'superlative' => ['severity' => 'warning', 'regex' => '\b(le|la|les)\s+(meilleur|meilleurs|meilleure|meilleures|premier|numero\s+(1|un))\b|\bn\s?(deg|o)\s?1\b|\bleader\b'],
                'comparative' => ['severity' => 'warning', 'regex' => '\b(contrairement|mieux\s+que|plus\s+(efficace|competent)s?\s+que)\b|\bles\s+autres\s+(avocats|cabinets)\b'],
            ],
        ],

    ],

    // Marqueurs désignant l'avocat ou le cabinet dans une phrase (sans accent, minuscules).
    // Un terme réservé dans une phrase qui en contient un est considéré appliqué à l'avocat.
    'lawyer_markers' => [
        '\b(notre|nos|nous|mon|ma|mes|je|j)\b',
        '\bavocat(e|es|s)?\b',
        '\bcabinet\b',
        '\bmaitre\b',
    ],

    // Champs où toute mention réservée est présumée s'adresser à l'avocat (promotion du cabinet).
    'promotional_fields' => ['title', 'slug', 'meta_title', 'meta_description'],

];
