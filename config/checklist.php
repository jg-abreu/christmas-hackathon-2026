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
        'parks' => [
            'name' => 'Parques e jardins (poda de árvores)',
            'channel' => 'Central 1746 (Rio de Janeiro), serviço "poda de árvore"',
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
        'lighting' => [
            'name' => 'Iluminação',
            'question' => 'Dá para ver o rosto de alguém a 25 metros?',
            'body' => 'lighting',
        ],
        'visibility' => [
            'name' => 'Visibilidade',
            'question' => 'Dá para ver o que vem pela frente, e os outros conseguem te ver?',
            'body' => 'parks',
        ],
        'people' => [
            'name' => 'Movimento de pessoas',
            'question' => 'Há pessoas, comércio ou janelas abertas por perto à noite?',
            'body' => 'order',
        ],
        'help' => [
            'name' => 'Pedir ajuda',
            'question' => 'Daria para pedir ajuda e ser ouvida, ou achar um lugar para ir?',
            'body' => 'order',
        ],
        'signs' => [
            'name' => 'Sinalização e orientação',
            'question' => 'Dá para saber onde você está e como sair dali?',
            'body' => 'works',
        ],
        'transport' => [
            'name' => 'Transporte',
            'question' => 'O ponto ou a estação é seguro para esperar e para chegar?',
            'body' => 'transport',
        ],
        'maintenance' => [
            'name' => 'Conservação',
            'question' => 'O lugar parece cuidado?',
            'body' => 'works',
        ],
    ],
];
