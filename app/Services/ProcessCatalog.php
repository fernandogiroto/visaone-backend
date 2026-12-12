<?php

namespace App\Services;

use App\Models\ImmigrationCase;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

/**
 * Lê config/processes.php e expõe as etapas, campos e regras de validação.
 */
class ProcessCatalog
{
    public function visaTypes(): array
    {
        return collect(config('processes.visa_types'))
            ->map(fn (array $v, string $key) => [
                'key' => $key,
                'label' => $v['label'],
                'enabled' => $v['enabled'],
                // de onde e para onde o processo vale (vazio = ainda não definido)
                'origin_countries' => config("processes.{$key}.origin_countries", []),
                'destination_countries' => config("processes.{$key}.destination_countries", []),
            ])
            ->values()
            ->all();
    }

    public function countries(): array
    {
        return collect(config('processes.countries'))
            ->map(fn (array $c) => ['code' => $c['code'], 'label' => $c['label'], 'enabled' => $c['enabled']])
            ->values()
            ->all();
    }

    public function isVisaTypeEnabled(string $visaType): bool
    {
        return (bool) config("processes.visa_types.{$visaType}.enabled");
    }

    /** O processo vale para quem sai de $origin e vai para $destination? */
    public function supportsRoute(string $visaType, string $origin, string $destination): bool
    {
        return in_array($origin, config("processes.{$visaType}.origin_countries", []), true)
            && in_array($destination, config("processes.{$visaType}.destination_countries", []), true);
    }

    /** Modelo de tela do processo e os números que ela usa (null = tela padrão). */
    public function layout(string $visaType): ?array
    {
        $name = config("processes.{$visaType}.layout");

        return $name ? ['name' => $name, 'rules' => config("processes.{$visaType}.rules", [])] : null;
    }

    /**
     * Etapas ajustadas a um caso: rótulos do país de origem (by_origin) e
     * obrigatórios que dependem da situação do cliente (required_when).
     */
    public function stepsForCase(ImmigrationCase $case): array
    {
        $conditions = $this->conditions($case);

        $resolve = function (array $item) use ($case, $conditions): array {
            $item = array_merge($item, $item['by_origin'][$case->origin_country] ?? []);
            if (isset($item['required_when'])) {
                $item['required'] = $conditions[$item['required_when']];
            }

            return Arr::except($item, ['by_origin', 'required_when']);
        };

        return array_map(fn (array $step) => [
            ...$step,
            'fields' => array_map($resolve, $step['fields'] ?? []),
            'documents' => array_map($resolve, $step['documents'] ?? []),
        ], $this->steps($case->visa_type));
    }

    public function stepForCase(ImmigrationCase $case, int $number): ?array
    {
        $step = $this->stepsForCase($case)[$number - 1] ?? null;

        return $step ? $step + ['number' => $number] : null;
    }

    /**
     * Situações usadas em required_when, calculadas com o que o cliente já salvou.
     * Sem as datas preenchidas, a situação é falsa (nada extra é exigido).
     *
     * @return array<string,bool>
     */
    private function conditions(ImmigrationCase $case): array
    {
        $data = $case->steps()->get()->reduce(fn (array $all, $step) => [...$all, ...(array) ($step->data ?? [])], []);
        $date = fn (string $key) => empty($data[$key]) ? null : Carbon::parse($data[$key])->startOfDay();

        [$birth, $start, $end] = [$date('birth_date'), $date('stay_start'), $date('stay_end')];
        $limit = config("processes.{$case->visa_type}.rules.long_stay_days", 180);

        $longStay = $start && $end && $start->diffInDays($end) > $limit;
        // a idade que conta é a do dia da viagem; sem a data, a de hoje
        $minor = $birth && $birth->copy()->addYears(18)->gt($start ?? now());

        return [
            'minor' => $minor,
            'long_stay' => $longStay,
            'long_stay_adult' => $longStay && ! $minor,
        ];
    }

    /** Etapas de um processo (visa_type). */
    public function steps(string $visaType): array
    {
        return config("processes.{$visaType}.steps", []);
    }

    public function stepCount(string $visaType): int
    {
        return count($this->steps($visaType));
    }

    public function step(string $visaType, int $number): ?array
    {
        $step = Arr::get($this->steps($visaType), $number - 1);

        return $step ? $step + ['number' => $number] : null;
    }

    /** Regras de validação para os campos (data) de uma etapa. */
    /**
     * Regras de validação dos campos de uma etapa.
     * $requireFilled = false: nenhum campo é obrigatório (o cliente pode salvar ou enviar
     * a etapa incompleta); só o formato dos valores preenchidos é conferido.
     */
    public function fieldRules(array $step, bool $requireFilled = true): array
    {
        $rules = [];

        foreach ($step['fields'] ?? [] as $field) {
            $base = ($requireFilled && $field['required']) ? ['required'] : ['nullable'];

            $rules[$field['key']] = match ($field['type']) {
                'date' => [...$base, 'date'],
                'number' => [...$base, 'numeric', 'min:0'],
                'boolean' => [...$base, 'boolean'],
                'email' => [...$base, 'email', 'max:255'],
                'textarea' => [...$base, 'string', 'max:5000'],
                'select' => [...$base, 'string', Rule::in($field['options'] ?? [])],
                default => [...$base, 'string', 'max:255'],
            };
        }

        return $rules;
    }

    /** Regras para os arquivos enviados em uma etapa (por chave do documento). */
    public function documentRules(array $step): array
    {
        $rules = [];

        foreach ($step['documents'] ?? [] as $doc) {
            $rules["files.{$doc['key']}"] = ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'];
        }

        return $rules;
    }

    /**
     * Rótulos dos campos e documentos obrigatórios que ainda faltam na etapa.
     *
     * @param  array<string,mixed>  $data  respostas enviadas
     * @param  array<int,string>  $uploadedKeys  chaves dos documentos já enviados
     * @return array<int,string>
     */
    public function missing(array $step, array $data, array $uploadedKeys): array
    {
        $missing = [];

        foreach ($step['fields'] ?? [] as $field) {
            $value = $data[$field['key']] ?? null;
            if (($field['required'] ?? false) && ($value === null || $value === '')) {
                $missing[] = $field['label'];
            }
        }

        foreach ($step['documents'] ?? [] as $doc) {
            if (($doc['required'] ?? false) && ! in_array($doc['key'], $uploadedKeys, true)) {
                $missing[] = $doc['label'];
            }
        }

        return $missing;
    }

    public function documentDefinition(array $step, string $key): ?array
    {
        return collect($step['documents'] ?? [])->firstWhere('key', $key);
    }
}
