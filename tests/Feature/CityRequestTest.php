<?php

namespace Tests\Feature;

use App\Models\Audit;
use App\Reports\CityRequest;
use App\Support\Checklist;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CityRequestTest extends TestCase
{
    use RefreshDatabase;

    private Checklist $checklist;

    protected function setUp(): void
    {
        parent::setUp();
        $this->checklist = new Checklist(
            ['lighting' => ['name' => 'Iluminação pública', 'channel' => '1746'],
                'parks' => ['name' => 'Poda de árvores', 'channel' => '1746'],
                'transport' => ['name' => 'Transportes', 'channel' => '1746']],
            ['lighting' => ['name' => 'Iluminação', 'question' => '?', 'body' => 'lighting'],
                'visibility' => ['name' => 'Visibilidade', 'question' => '?', 'body' => 'parks'],
                'transport' => ['name' => 'Transporte', 'question' => '?', 'body' => 'transport']],
        );
    }

    public function test_one_request_per_body_with_problems(): void
    {
        [$audit] = Audit::start(['area_name' => 'Rua Exemplo', 'participants' => 4] + AuditModelTest::attributes());
        $audit->addPoint(['category' => 'lighting', 'severity' => 3, 'latitude' => -22.903512, 'longitude' => -43.209634,
            'reference' => 'nº 120', 'note' => 'Dois postes apagados']);
        $audit->addPoint(['category' => 'visibility', 'severity' => 2, 'reference' => 'Esquina com a Rua Flor']);
        $audit->addPoint(['category' => 'lighting', 'severity' => 1, 'reference' => 'nº 200']);

        $requests = CityRequest::of($audit->load('points'), $this->checklist);

        $this->assertSame(['lighting', 'parks'], array_map(fn ($r) => $r->bodyId, $requests));
        $text = $requests[0]->text;
        $this->assertStringContainsString('Para: Iluminação pública', $text);
        $this->assertStringContainsString('Em 18/12/2026 às 20h00, um grupo de 4 pessoas', $text);
        $this->assertStringContainsString('Encontramos 2 problemas', $text);
        $this->assertStringContainsString('1. Iluminação (evito passar): nº 120, coordenadas -22.90351, -43.20963. Dois postes apagados.', $text);
        $this->assertStringContainsString('2. Iluminação (incomoda): nº 200.', $text);
        $this->assertStringNotContainsString('Esquina com a Rua Flor', $text);
        $this->assertStringContainsString('Encontramos 1 problema que', $requests[1]->text);
        $this->assertStringContainsString('Pedimos que esse problema seja avaliado', $requests[1]->text);
    }

    public function test_no_problems_means_no_requests(): void
    {
        [$audit] = Audit::start(AuditModelTest::attributes());

        $this->assertSame([], CityRequest::of($audit->load('points'), $this->checklist));
    }

    public function test_route_request_says_it_was_one_persons_daily_route(): void
    {
        [$audit] = Audit::start(['walk_type' => Audit::ROUTE] + AuditModelTest::attributes());
        $audit->addPoint(['category' => 'lighting', 'severity' => 2, 'reference' => 'nº 120']);

        $this->assertStringContainsString('uma pessoa que faz esse trajeto no dia a dia registrou problemas',
            CityRequest::of($audit->load('points'), $this->checklist)[0]->text);
    }

    public function test_items_found_bad_without_a_mark_also_go_in_the_request(): void
    {
        $checklist = app(\App\Support\Checklist::class);
        [$audit] = Audit::start(AuditModelTest::attributes());
        $audit->addPoint(['category' => 'maintenance', 'severity' => 1, 'reference' => 'nº 10']);
        $audit->finish(['lighting' => 3, 'people' => 1, 'help' => 1, 'signs' => 1, 'transport' => 1,
            'sidewalk' => 2, 'harassment' => 1]);

        $requests = CityRequest::of($audit->load('points'), $checklist);

        $this->assertSame(['lighting', 'works'], array_map(fn ($r) => $r->bodyId, $requests));
        $this->assertSame(['lighting'], $requests[0]->rated);
        $this->assertStringContainsString('Encontramos 1 problema', $requests[0]->text);
        $this->assertStringContainsString('1. Iluminação e visibilidade, no trecho todo: à pergunta "', $requests[0]->text);
        $this->assertStringContainsString('o grupo respondeu "Escuro".', $requests[0]->text);
        $this->assertStringContainsString('Encontramos 2 problemas', $requests[1]->text);
        $this->assertStringContainsString('2. Calçada e acessibilidade, no trecho todo', $requests[1]->text);
    }

    public function test_each_request_links_to_its_1746_services(): void
    {
        $checklist = app(\App\Support\Checklist::class);
        [$audit] = Audit::start(AuditModelTest::attributes());
        $audit->addPoint(['category' => 'sidewalk', 'severity' => 2, 'reference' => 'nº 10']);
        $audit->addPoint(['category' => 'maintenance', 'severity' => 1, 'reference' => 'nº 12']);
        $audit->addPoint(['category' => 'sidewalk', 'severity' => 1, 'reference' => 'nº 14']);
        $audit->addPoint(['category' => 'people', 'severity' => 2, 'reference' => 'nº 16']);

        $requests = collect(CityRequest::of($audit->load('points'), $checklist))->keyBy('bodyId');

        $this->assertSame(
            ['https://carioca.rio/servicos/fiscalizacao-de-buraco-na-calcada/', 'https://carioca.rio/servicos/remocao-de-residuos-no-logradouro/'],
            array_column($requests['works']->services($checklist), 'url'));
        // No service page of its own: the 1746 home page.
        $this->assertSame([['name' => null, 'url' => CityRequest::HOME_1746]], $requests['district']->services($checklist));
    }

    public function test_the_1746_is_only_an_optional_part_at_the_end_of_the_report(): void
    {
        [$audit] = Audit::start(AuditModelTest::attributes());
        $audit->addPoint(['category' => 'lighting', 'severity' => 2, 'reference' => 'nº 10']);
        $audit->finish();

        // The project sends the requests; each one no longer has its own 1746 buttons.
        $this->get(route('audits.report', $audit))->assertOk()
            ->assertDontSee('data-copy-open', false)
            ->assertDontSee('Abrir no 1746: Reparo de luminária')
            ->assertSeeInOrder(['Pedidos à prefeitura', 'Marcações', 'Quer abrir também no 1746?', 'Ligar para o 1746'])
            ->assertSee('href="'.CityRequest::HOME_1746.'"', false);
    }
}
