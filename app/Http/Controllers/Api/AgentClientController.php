<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CaseAssignment;
use App\Models\ImmigrationCase;
use App\Models\User;
use App\Notifications\TemporaryPasswordCreated;
use App\Services\CasePresenter;
use App\Services\CaseWorkflow;
use App\Services\ProcessCatalog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * O assessor cadastra um cliente: cria a conta (senha padrão), o processo já atribuído
 * a ele (sem passar pela oferta) e preenche os dados pessoais da 1ª etapa.
 * Documentos NÃO: só o cliente envia documentos.
 */
class AgentClientController extends Controller
{
    /** Campos da 1ª etapa (dados pessoais) do processo escolhido, para montar o formulário. */
    public function form(Request $request, ProcessCatalog $catalog): JsonResponse
    {
        $visaType = $request->query('visa_type', 'dupla_cidadania');
        abort_unless($catalog->isVisaTypeEnabled($visaType), 422, 'Este processo ainda não está disponível.');

        $step = $catalog->step($visaType, 1);

        return response()->json([
            'visa_type' => $visaType,
            'origin_countries' => config("processes.{$visaType}.origin_countries", []),
            'destination_countries' => config("processes.{$visaType}.destination_countries", []),
            'step' => [
                'title' => $step['title'] ?? null,
                'fields' => $step['fields'] ?? [],
                'groups' => $step['groups'] ?? [],
            ],
        ]);
    }

    public function store(Request $request, ProcessCatalog $catalog, CaseWorkflow $workflow, CasePresenter $presenter): JsonResponse
    {
        abort_if($request->hasFile('files') || $request->has('files'), 422, 'Documentos só podem ser enviados pelo cliente.');

        $base = $request->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'visa_type' => ['required', Rule::in(array_keys(config('processes.visa_types')))],
            'origin_country' => ['required', 'string', 'size:2'],
            'destination_country' => ['required', 'string', 'size:2'],
            'data' => ['nullable', 'array'],
        ]);

        if (! $catalog->isVisaTypeEnabled($base['visa_type'])) {
            throw ValidationException::withMessages(['visa_type' => ['Este processo ainda não está disponível.']]);
        }
        if (! in_array($base['origin_country'], config("processes.{$base['visa_type']}.origin_countries", []), true)
            || ! in_array($base['destination_country'], config("processes.{$base['visa_type']}.destination_countries", []), true)) {
            throw ValidationException::withMessages(['destination_country' => ['Esta rota ainda não está disponível para o processo.']]);
        }

        // dados pessoais: nenhum campo é obrigatório (o cliente completa depois); só o formato é conferido
        $step = $catalog->step($base['visa_type'], 1);
        $rules = [];
        foreach ($catalog->fieldRules($step, requireFilled: false) as $key => $fieldRules) {
            $rules["data.{$key}"] = $fieldRules;
        }
        $data = array_filter(
            $request->validate($rules)['data'] ?? [],
            fn ($v) => $v !== null && $v !== '',
        );
        $data['full_name'] ??= trim("{$base['first_name']} {$base['last_name']}");

        $agent = $request->user();
        $password = (string) config('visaone.new_user_password') ?: Str::password(12);

        $case = DB::transaction(function () use ($base, $data, $agent, $password, $workflow) {
            $client = User::create([
                'name' => trim("{$base['first_name']} {$base['last_name']}"),
                'email' => $base['email'],
                'phone' => $data['phone'] ?? null,
                'password' => $password,
                'role' => User::ROLE_CLIENT,
                'must_change_password' => false,
            ]);

            // processo já com este assessor: pula a etapa de oferta/atribuição
            $case = ImmigrationCase::create([
                'user_id' => $client->id,
                'agent_id' => $agent->id,
                'first_name' => $base['first_name'],
                'last_name' => $base['last_name'],
                'visa_type' => $base['visa_type'],
                'origin_country' => $base['origin_country'],
                'destination_country' => $base['destination_country'],
                'status' => ImmigrationCase::STATUS_IN_PROGRESS,
                'current_step' => 1,
                'accepted_at' => now(),
            ]);

            $case->assignments()->create([
                'agent_id' => $agent->id,
                'status' => CaseAssignment::ACCEPTED,
                'offered_at' => now(),
                'responded_at' => now(),
            ]);

            $workflow->ensureSteps($case);

            // dados pessoais na 1ª etapa, que continua aberta para o cliente enviar os documentos
            $case->steps()->where('number', 1)->firstOrFail()->update(['data' => $data]);

            return $case;
        });

        $case->client->notify(new TemporaryPasswordCreated($password));

        return response()->json([
            'message' => 'Cliente cadastrado e processo criado.',
            'case' => $presenter->summary($case->fresh()),
        ], 201);
    }
}
