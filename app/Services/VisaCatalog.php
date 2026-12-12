<?php

namespace App\Services;

use Illuminate\Support\Arr;

/** Lê config/visas.php: quais vistos existem de um país para outro e o que cada um pede. */
class VisaCatalog
{
    /** Vistos de uma rota, do mais fácil ao mais difícil; os suspensos ficam no fim. */
    public function forRoute(?string $origin = null, ?string $destination = null): array
    {
        $origins = $origin ? [$origin] : array_keys(config('visas.origins'));

        return collect($origins)
            ->flatMap(fn (string $o) => array_map(fn (string $key) => $this->find($key, $o), array_keys(config('visas.visas'))))
            ->filter()
            ->when($destination, fn ($visas) => $visas->where('destination', $destination))
            ->sortBy(fn (array $visa) => ($visa['status'] === 'suspended' ? 10 : 0) + $visa['ease'])
            ->values()
            ->all();
    }

    /** Um visto já ajustado ao país de origem, ou null se ele não aceita essa origem. */
    public function find(string $key, string $origin): ?array
    {
        $visa = config("visas.visas.$key");

        if (! $visa || ! array_key_exists($origin, $visa['origins'])) {
            return null;
        }

        $route = $visa['origins'][$origin];
        $country = config("visas.origins.$origin");
        $documents = $visa['steps'];
        if ($visa['status'] !== 'suspended') {
            $documents['identity'] = $country['identity'];
        }

        return [
            ...Arr::except($visa, ['origins']),
            'key' => $key,
            'origin' => $origin,
            'ease' => $route['ease'] ?? $visa['ease'],
            'advantages' => [...($visa['advantages'] ?? []), ...($route['advantages'] ?? [])],
            'warnings' => [...($visa['warnings'] ?? []), ...($route['warnings'] ?? [])],
            'steps' => collect(config('visas.steps'))
                ->filter(fn (string $title, string $step) => ! empty($documents[$step]))
                ->map(fn (string $title, string $step) => [
                    'key' => $step,
                    'title' => $title,
                    'documents' => $documents[$step],
                    // qual certidão de antecedentes pedir no país de origem
                    'hint' => $step === 'clearance' ? $country['criminal_record'] : null,
                ])
                ->values()
                ->all(),
        ];
    }
}
