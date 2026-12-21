<?php

/*
 * Audit checklist, adapted from the women's safety audit criteria
 * (METRAC / UN-Habitat / UN Women). Each category points to the body
 * that can fix it. Edit this file to adapt the app to another city or
 * group; no other code changes are needed. Names and questions are
 * shown to the groups, so they are in Portuguese.
 *
 * "service" is the page of the 1746 service for the category, opened by the
 * report's optional 1746 part. Categories without one open the
 * 1746 home page.
 *
 * "rating" is asked once per category when the walk ends, so every item gets an
 * answer even when nobody marked a problem in it. Answers go from 1 (fine) to
 * 3 (bad), worded for each category.
 */

return [
    'bodies' => [
        'lighting' => [
            'name' => 'Rioluz (iluminação pública)',
            'channel' => 'Central 1746 (Rio de Janeiro), serviço "iluminação pública"; se uma árvore cobre a luz, peça também "poda de árvore"',
        ],
        'works' => [
            'name' => 'Secretaria Municipal de Conservação',
            'channel' => 'Central 1746 (Rio de Janeiro), serviço "conservação de vias e calçadas"',
        ],
        'transport' => [
            'name' => 'Secretaria Municipal de Transportes (SMTR)',
            'channel' => 'Central 1746 (Rio de Janeiro), serviço "ponto de ônibus"',
        ],
        // Shops closed at night and nowhere to ask for help aren't a repair: the
        // regional administration is who can talk to businesses and plan the area.
        'district' => [
            'name' => 'Subprefeitura da região',
            'channel' => 'Central 1746 (Rio de Janeiro), pedindo encaminhamento à subprefeitura do bairro, ou a própria subprefeitura',
        ],
        'order' => [
            'name' => 'Ordem Pública (Seop) e Guarda Municipal',
            'channel' => 'Central 1746 (Rio de Janeiro), serviço "ordem pública"; para patrulha da Guarda Municipal, peça ronda no local',
        ],
    ],

    'categories' => [
        // Lighting and visibility were two items until 2026-12-20; old
        // "visibility" points were moved here by a migration.
        'lighting' => [
            'name' => 'Iluminação e visibilidade',
            'problem' => 'Pouca luz ou pouca visibilidade',
            'question' => 'Dá para ver o caminho e reconhecer o rosto de quem vem a 25 metros, sem cantos escondidos?',
            'body' => 'lighting',
            // The service page in the city's catalog (carioca.rio, the 1746 site).
            'service' => ['name' => 'Reparo de luminária', 'url' => 'https://carioca.rio/servicos/reparo-de-lampada-apagada/'],
            'rating' => [
                'question' => 'Como estava a iluminação?',
                'answers' => [1 => 'Bem iluminado', 2 => 'Escuro em alguns trechos', 3 => 'Escuro'],
            ],
        ],
        'people' => [
            'name' => 'Movimento de pessoas',
            'problem' => 'Pouco movimento de pessoas',
            'question' => 'Há pessoas ou comércio aberto por perto à noite?',
            'body' => 'district',
            'rating' => [
                'question' => 'Tinha gente por perto?',
                'answers' => [1 => 'Movimentado', 2 => 'Pouca gente', 3 => 'Vazio'],
            ],
        ],
        'help' => [
            'name' => 'Pedir ajuda',
            'problem' => 'Difícil pedir ajuda',
            'question' => 'Daria para pedir ajuda e ser ouvida, ou achar um lugar seguro?',
            'body' => 'district',
            'rating' => [
                'question' => 'Se precisasse, daria para pedir ajuda?',
                'answers' => [1 => 'Daria, sim', 2 => 'Com dificuldade', 3 => 'Não daria'],
            ],
        ],
        'signs' => [
            'name' => 'Placas e orientação',
            'problem' => 'Sem placa ou orientação',
            'question' => 'Dá para saber onde você está e como sair dali?',
            'body' => 'works',
            // The service page in the city's catalog (carioca.rio, the 1746 site).
            'service' => ['name' => 'Placa de identificação de rua', 'url' => 'https://carioca.rio/servicos/instalacao-e-manutencao-de-placa-de-identificacao-de-rua/'],
            'rating' => [
                'question' => 'Dava para saber onde você estava?',
                'answers' => [1 => 'Sim, com facilidade', 2 => 'Mais ou menos', 3 => 'Não'],
            ],
        ],
        'transport' => [
            'name' => 'Transporte',
            'problem' => 'Ponto ou estação com medo de esperar',
            'question' => 'Dá para chegar ao ponto ou à estação e esperar ali sem medo?',
            'body' => 'transport',
            // The service page in the city's catalog (carioca.rio, the 1746 site).
            'service' => ['name' => 'Abrigo de ônibus', 'url' => 'https://carioca.rio/servicos/manutencao-e-remocao-de-abrigo-de-onibus-com-ou-sem-publicidade/'],
            'rating' => [
                'question' => 'Como seria esperar o ônibus ou o trem ali?',
                'answers' => [1 => 'Tranquilo', 2 => 'Com receio', 3 => 'Com medo'],
            ],
        ],
        'sidewalk' => [
            'name' => 'Calçada e acessibilidade',
            'problem' => 'Calçada ruim ou sem acessibilidade',
            'question' => 'Dá para andar na calçada, também de cadeira de rodas, com carrinho ou bengala?',
            'body' => 'works',
            // The service page in the city's catalog (carioca.rio, the 1746 site).
            'service' => ['name' => 'Buraco na calçada', 'url' => 'https://carioca.rio/servicos/fiscalizacao-de-buraco-na-calcada/'],
            'rating' => [
                'question' => 'Como estava a calçada?',
                'answers' => [1 => 'Boa para andar', 2 => 'Com buracos ou obstáculos', 3 => 'Não dava para andar nela'],
            ],
        ],
        'harassment' => [
            'name' => 'Assédio e intimidação',
            'problem' => 'Assédio ou intimidação',
            'question' => 'Há um lugar onde costumam mexer, seguir ou intimidar quem passa?',
            'body' => 'order',
            // The service page in the city's catalog (carioca.rio, the 1746 site).
            'service' => ['name' => 'Guarda Municipal', 'url' => 'https://carioca.rio/orgao/guarda-municipal-do-rio-de-janeiro-gm-rio/'],
            'rating' => [
                'question' => 'Houve risco de assédio no caminho?',
                'answers' => [1 => 'Não', 2 => 'Um pouco', 3 => 'Sim, bastante'],
            ],
        ],
        'maintenance' => [
            'name' => 'Conservação',
            'problem' => 'Lugar abandonado ou sujo',
            'question' => 'O lugar parece cuidado?',
            'body' => 'works',
            // The service page in the city's catalog (carioca.rio, the 1746 site).
            'service' => ['name' => 'Remoção de resíduos em vias públicas', 'url' => 'https://carioca.rio/servicos/remocao-de-residuos-no-logradouro/'],
            'rating' => [
                'question' => 'O lugar parece cuidado?',
                'answers' => [1 => 'Bem cuidado', 2 => 'Mais ou menos', 3 => 'Abandonado'],
            ],
        ],
    ],
];
