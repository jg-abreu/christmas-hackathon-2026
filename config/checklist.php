<?php

/*
 * Audit checklist, adapted from the women's safety audit criteria
 * (METRAC / UN-Habitat / UN Women). Each category points to the body
 * that can fix it. Edit this file to adapt the app to another city or
 * group; no other code changes are needed. Names and questions are
 * shown to the groups, so they are in Portuguese.
 *
 * "rating" is asked once per category when the walk ends, so every item gets an
 * answer even when nobody marked a problem in it. Answers go from 1 (fine) to
 * 3 (bad), worded for each category.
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
            'question' => 'Dá para reconhecer o rosto de quem vem a 25 metros?',
            'body' => 'lighting',
            'rating' => [
                'question' => 'Como estava a iluminação?',
                'answers' => [1 => 'Bem iluminado', 2 => 'Escuro em alguns trechos', 3 => 'Escuro'],
            ],
        ],
        'people' => [
            'name' => 'Movimento de pessoas',
            'question' => 'Há pessoas ou comércio aberto por perto à noite?',
            'body' => 'order',
            'rating' => [
                'question' => 'Tinha gente por perto?',
                'answers' => [1 => 'Movimentado', 2 => 'Pouca gente', 3 => 'Vazio'],
            ],
        ],
        'help' => [
            'name' => 'Pedir ajuda',
            'question' => 'Daria para pedir ajuda e ser ouvida, ou achar um lugar seguro?',
            'body' => 'order',
            'rating' => [
                'question' => 'Se precisasse, daria para pedir ajuda?',
                'answers' => [1 => 'Daria, sim', 2 => 'Com dificuldade', 3 => 'Não daria'],
            ],
        ],
        'signs' => [
            'name' => 'Placas e orientação',
            'question' => 'Dá para saber onde você está e como sair dali?',
            'body' => 'works',
            'rating' => [
                'question' => 'Dava para saber onde você estava?',
                'answers' => [1 => 'Sim, com facilidade', 2 => 'Mais ou menos', 3 => 'Não'],
            ],
        ],
        'transport' => [
            'name' => 'Transporte',
            'question' => 'Dá para chegar ao ponto ou à estação e esperar ali sem medo?',
            'body' => 'transport',
            'rating' => [
                'question' => 'Como seria esperar o ônibus ou o trem ali?',
                'answers' => [1 => 'Tranquilo', 2 => 'Com receio', 3 => 'Com medo'],
            ],
        ],
        'maintenance' => [
            'name' => 'Conservação',
            'question' => 'O lugar parece cuidado?',
            'body' => 'works',
            'rating' => [
                'question' => 'O lugar parece cuidado?',
                'answers' => [1 => 'Bem cuidado', 2 => 'Mais ou menos', 3 => 'Abandonado'],
            ],
        ],
    ],
];
