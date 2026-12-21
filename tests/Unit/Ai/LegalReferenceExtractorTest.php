<?php

use App\Ai\Services\LegalReferenceExtractor;

it('extracts legal references and normalizes them', function (string $text, array $expected) {
    expect(app(LegalReferenceExtractor::class)->extract($text))->toEqualCanonicalizing($expected);
})->with([
    'article du code' => ['Selon l’article L. 1234-1 du code du travail.', ['article:L1234-1']],
    'article abrégé' => ['Voir art. R 1232-1.', ['article:R1232-1']],
    'liste d’articles' => ['Les articles L. 1234-1 et L. 1234-2 s’appliquent.', ['article:L1234-1', 'article:L1234-2']],
    'article fictif' => ['Article TEST-1', ['article:TEST-1']],
    'numéro de code seul' => ['Le délai prévu à L1234-5 court.', ['article:L1234-5']],
    'loi' => ['La loi n° 2016-1088 a modifié le texte.', ['loi:2016-1088']],
    'décret daté' => ['Le décret du 8 août 2016 précise.', ['decret:du 8 aout 2016']],
    'pourvoi' => ['Cass. soc., 12 mars 2020, pourvoi n° 18-12.345', ['pourvoi:18-12345']],
    'numéro après n°' => ['Arrêt n° 18-12.345', ['pourvoi:18-12345']],
    'ecli' => ['ECLI:FR:CCASS:2020:SO00123', ['ecli:ECLI:FR:CCASS:2020:SO00123']],
    'mot article sans numéro' => ['Cet article de blog explique la procédure.', []],
    'aucune référence' => ['Le salarié peut contester la décision.', []],
]);
