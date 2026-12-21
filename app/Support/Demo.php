<?php

namespace App\Support;

use App\Models\Audit;
use Illuminate\Support\Facades\DB;

/**
 * A fictitious example: an audit of an invented street and its re-audit a few
 * weeks later, so people can see a finished report without walking first.
 *
 * The street, the numbers and the points are made up, and every demo page says
 * so. The points have no coordinates, so nothing lands on a real place. Nobody
 * can edit them: the edit keys are thrown away.
 */
final class Demo
{
    public const AREA = 'Rua Exemplo (fictícia), do ponto de ônibus até a praça';

    public const NEIGHBORHOOD = 'Bairro Exemplo (fictício)';

    public static function enabled(): bool
    {
        return (bool) config('app.demo');
    }

    /** The re-audit, whose report shows the before and after. */
    public static function entry(): ?Audit
    {
        return Audit::where('is_demo', true)->whereNotNull('previous_id')->latest('walked_at')->first();
    }

    /** Replaces any demo audits with a fresh pair. */
    public static function load(): Audit
    {
        return DB::transaction(function () {
            $demoIds = Audit::where('is_demo', true)->pluck('id');
            Audit::whereIn('previous_id', $demoIds)->where('is_demo', false)->update(['previous_id' => null]);
            // Re-audits first, so the link to the first audit never points nowhere.
            Audit::where('is_demo', true)->orderByDesc('walked_at')->get()->each->delete();

            $first = self::audit('2026-11-12 20:30', 4, null, [
                ['lighting', 3, 'Poste apagado em frente ao nº 10 (fictício)'],
                ['lighting', 2, 'Trecho escuro entre os nº 30 e 50 (fictícios)'],
                ['maintenance', 2, 'Muro alto sem janelas no nº 40 (fictício)'],
                ['help', 2, 'Nenhum comércio aberto depois das 20h'],
                ['transport', 2, 'Ponto de ônibus sem cobertura nem luz'],
                ['maintenance', 1, 'Calçada quebrada no nº 60 (fictício)'],
            ], ['lighting' => 3, 'people' => 3, 'help' => 2, 'signs' => 1, 'transport' => 3, 'sidewalk' => 2, 'harassment' => 2, 'maintenance' => 2]);

            return self::audit('2026-12-17 20:30', 3, $first, [
                ['lighting', 1, 'Trecho escuro entre os nº 30 e 50 (fictícios)'],
                ['maintenance', 2, 'Muro alto sem janelas no nº 40 (fictício)'],
                ['help', 2, 'Nenhum comércio aberto depois das 20h'],
            ], ['lighting' => 2, 'people' => 3, 'help' => 2, 'signs' => 1, 'transport' => 1, 'sidewalk' => 2, 'harassment' => 1, 'maintenance' => 1]);
        });
    }

    /**
     * @param  list<array{0: string, 1: int, 2: string}>  $points
     * @param  array<string, int>  $ratings
     */
    private static function audit(string $walkedAt, int $participants, ?Audit $previous, array $points, array $ratings): Audit
    {
        [$audit] = Audit::start([
            'area_name' => self::AREA,
            'neighborhood' => self::NEIGHBORHOOD,
            'walked_at' => $walkedAt,
            'walk_type' => Audit::GROUP,
            'participants' => $participants,
            'previous_id' => $previous?->id,
        ]);
        $audit->is_demo = true;
        $audit->save();
        foreach ($points as [$category, $severity, $reference]) {
            $audit->addPoint(['category' => $category, 'severity' => $severity, 'reference' => $reference]);
        }
        $audit->finish($ratings);

        return $audit;
    }
}
