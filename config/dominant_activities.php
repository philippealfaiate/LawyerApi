<?php

// JEU DE DÉMONSTRATION, non validé par un avocat (voir config/referentials.php).
// Une activité dominante regroupe des matières ; une matière peut figurer dans plusieurs regroupements.
// L'appartenance à un regroupement n'établit jamais que l'avocat exerce la matière.

return [
    'ACT001' => ['name' => 'Droit du travail et de la protection sociale', 'domains' => ['DOM001', 'DOM002', 'DOM003']],
    'ACT002' => ['name' => 'Droit de la famille', 'domains' => ['DOM005']],
    'ACT003' => ['name' => 'Droit pénal', 'domains' => ['DOM006']],
    'ACT004' => ['name' => 'Contentieux', 'domains' => ['DOM004', 'DOM006']],
];
