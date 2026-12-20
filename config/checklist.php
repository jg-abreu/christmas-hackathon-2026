<?php

/*
 * Audit checklist, adapted from the women's safety audit criteria
 * (METRAC / UN-Habitat / UN Women). Each category points to the body
 * that can fix it. Edit this file to adapt the app to another city or
 * group; no other code changes are needed. Names and questions are
 * shown to the groups, so they are in Portuguese.
 */

return [
    'bodies' => [
        'lighting' => [
            'name' => 'Iluminação pública',
            'channel' => 'Central 1746 (Rio de Janeiro), serviço "iluminação pública"',
        ],
        'works' => [
            'name' => 'Conservação e obras',
            'channel' => 'Central 1746 (Rio de Janeiro), serviço "conservação de vias e calçadas"',
        ],
        'transport' => [
            'name' => 'Transportes',
            'channel' => 'Central 1746 (Rio de Janeiro), serviço "ponto de ônibus"',
        ],
        'order' => [
            'name' => 'Ordem pública',
            'channel' => 'Central 1746 (Rio de Janeiro), serviço "ordem pública"',
        ],
    ],

    'categories' => [
        // Lighting and visibility were two items until 2026-12-20; old
        // "visibility" points were moved here by a migration.
        'lighting' => [
            'name' => 'Iluminação e visibilidade',
            'question' => 'Dá para ver o rosto de alguém a 25 metros e enxergar o que vem pela frente?',
            'body' => 'lighting',
        ],
        'people' => [
            'name' => 'Movimento de pessoas',
            'question' => 'Há pessoas ou comércio aberto por perto à noite?',
            'body' => 'order',
        ],
        'help' => [
            'name' => 'Pedir ajuda',
            'question' => 'Daria para pedir ajuda e ser ouvida, ou achar um lugar seguro?',
            'body' => 'order',
        ],
        'signs' => [
            'name' => 'Sinalização e orientação',
            'question' => 'Dá para saber onde você está e como sair dali?',
            'body' => 'works',
        ],
        'transport' => [
            'name' => 'Transporte',
            'question' => 'Dá para chegar ao ponto ou à estação e esperar ali sem medo?',
            'body' => 'transport',
        ],
        'maintenance' => [
            'name' => 'Conservação',
            'question' => 'O lugar parece cuidado?',
            'body' => 'works',
        ],
    ],
];
