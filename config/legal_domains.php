<?php

// JEU DE DÉMONSTRATION, non validé par un avocat (voir config/referentials.php).
// `parent` : matière englobante. `related` : matières connexes utiles à la recherche documentaire.
// Une matière connexe n'est jamais une compétence de l'avocat.

return [
    'DOM001' => ['name' => 'Droit du travail', 'parent' => null, 'related' => ['DOM003']],
    'DOM002' => ['name' => 'Rupture du contrat de travail', 'parent' => 'DOM001', 'related' => ['DOM003', 'DOM004']],
    'DOM003' => ['name' => 'Droit de la sécurité sociale', 'parent' => null, 'related' => []],
    'DOM004' => ['name' => 'Procédure prud’homale', 'parent' => null, 'related' => ['DOM001']],
    'DOM005' => ['name' => 'Droit de la famille', 'parent' => null, 'related' => []],
    'DOM006' => ['name' => 'Droit pénal', 'parent' => null, 'related' => []],
];
