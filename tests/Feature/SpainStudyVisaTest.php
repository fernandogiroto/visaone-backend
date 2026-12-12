<?php

namespace Tests\Feature;

use App\Models\ImmigrationCase;
use App\Models\User;
use App\Services\CaseWorkflow;
use App\Services\ProcessCatalog;
use Database\Seeders\AgentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** Visto de estudos na Espanha: rotas, textos por país e exigências que dependem da estadia e da idade. */
class SpainStudyVisaTest extends TestCase
{
    use RefreshDatabase;

    private function makeCase(string $origin = 'BR'): ImmigrationCase
    {
        $this->seed(AgentSeeder::class);
        $client = User::create([
            'name' => 'Lia Reis', 'email' => 'lia@example.com', 'password' => '12345678',
            'role' => User::ROLE_CLIENT, 'must_change_password' => false,
        ]);
        $case = ImmigrationCase::create([
            'user_id' => $client->id, 'agent_id' => User::where('email', AgentSeeder::EMAIL)->value('id'),
            'first_name' => 'Lia', 'last_name' => 'Reis', 'visa_type' => 'es_study',
            'origin_country' => $origin, 'destination_country' => 'ES',
            'status' => ImmigrationCase::STATUS_IN_PROGRESS, 'current_step' => 1, 'accepted_at' => now(),
        ]);
        app(CaseWorkflow::class)->ensureSteps($case);

        return $case;
    }

    private function fill(ImmigrationCase $case, string $birth, string $start, string $end): void
    {
        $case->steps()->where('number', 1)->first()->update(['data' => ['birth_date' => $birth]]);
        $case->steps()->where('number', 2)->first()->update(['data' => ['stay_start' => $start, 'stay_end' => $end]]);
    }

    /** Documentos obrigatórios de uma etapa, como o cliente os vê. */
    private function requiredDocuments(ImmigrationCase $case, int $step): array
    {
        return collect(app(ProcessCatalog::class)->stepForCase($case, $step)['documents'])->where('required', true)->pluck('key')->all();
    }

    public function test_every_group_and_condition_points_to_something_that_exists(): void
    {
        $process = config('processes.es_study');
        foreach ($process['steps'] as $step) {
            $fields = array_column($step['fields'], 'key');
            $documents = array_column($step['documents'], 'key');
            $this->assertEqualsCanonicalizing($fields, array_merge(...array_column($step['groups'], 'fields')), $step['key']);
            foreach ($step['document_groups'] ?? [] as $group) {
                $this->assertEmpty(array_diff($group['documents'], $documents), $step['key']);
            }
            foreach ([...$step['fields'], ...$step['documents']] as $item) {
                $this->assertContains($item['required_when'] ?? 'minor', ['minor', 'long_stay', 'long_stay_adult'], $item['key']);
                $this->assertEmpty(array_diff(array_keys($item['by_origin'] ?? []), $process['origin_countries']), $item['key']);
            }
        }
    }

    public function test_all_four_origins_can_open_it_but_only_to_spain(): void
    {
        $open = fn (string $from, string $to) => $this->postJson('/api/intake', [
            'first_name' => 'Lia', 'last_name' => 'Reis', 'visa_type' => 'es_study', 'origin_country' => $from, 'destination_country' => $to,
        ]);

        foreach (['BR', 'AR', 'CO', 'VE'] as $origin) {
            $open($origin, 'ES')->assertCreated();
        }
        $open('BR', 'PT')->assertStatus(422);
        $open('IT', 'ES')->assertStatus(422);
    }

    public function test_logged_in_client_cannot_open_an_invalid_route(): void
    {
        $case = $this->makeCase();
        Sanctum::actingAs($case->client);

        $this->postJson('/api/client/cases', ['visa_type' => 'es_study', 'origin_country' => 'BR', 'destination_country' => 'PT'])->assertStatus(422);
    }

    public function test_requirements_depend_on_stay_length_and_age(): void
    {
        $case = $this->makeCase();

        // sem datas: só o básico
        $this->assertSame(['insurance_policy'], $this->requiredDocuments($case, 4));

        // exatamente 180 dias ainda é estadia curta; 181 já é longa
        $this->fill($case, '2000-01-10', '2027-01-01', '2027-06-30');
        $this->assertSame(['insurance_policy'], $this->requiredDocuments($case, 4));
        $this->fill($case, '2000-01-10', '2027-01-01', '2027-07-01');
        $this->assertSame(['insurance_policy', 'criminal_record', 'medical_certificate'], $this->requiredDocuments($case, 4));
        $this->assertNotContains('guardian_authorization', $this->requiredDocuments($case, 1));

        // menor de idade na viagem: autorização dos pais, sem antecedentes
        $this->fill($case, '2012-01-10', '2027-01-01', '2027-12-31');
        $this->assertSame(['insurance_policy', 'medical_certificate'], $this->requiredDocuments($case, 4));
        $this->assertContains('guardian_authorization', $this->requiredDocuments($case, 1));
    }

    public function test_labels_follow_the_origin_and_the_layout_is_sent(): void
    {
        $case = $this->makeCase('AR');
        Sanctum::actingAs($case->client);

        $json = $this->getJson("/api/cases/{$case->uuid}")->assertOk()
            ->assertJsonPath('case.layout.name', 'study')
            ->assertJsonPath('case.layout.rules.monthly_means', 600)
            ->assertJsonCount(6, 'steps')
            ->json();

        $field = collect($json['steps'][0]['fields'])->firstWhere('key', 'national_id');
        $this->assertSame('DNI', $field['label']);
        $this->assertArrayNotHasKey('by_origin', $field);
    }

    public function test_long_stay_is_not_released_without_the_criminal_record(): void
    {
        Storage::fake('local');
        $case = $this->makeCase();
        $this->fill($case, '2000-01-10', '2027-01-01', '2027-12-31');
        $case->update(['current_step' => 4]);

        $data = [
            'insurer_name' => 'Seguradora', 'insurance_start' => '2027-01-01', 'insurance_end' => '2027-12-31',
            'residence_countries' => 'Brasil', 'has_criminal_record' => false,
            'criminal_record_date' => '2026-12-01', 'medical_certificate_date' => '2026-12-01',
        ];
        $pdf = fn () => UploadedFile::fake()->create('a.pdf', 10, 'application/pdf');
        $submit = function (array $files) use ($case, $data) {
            Sanctum::actingAs($case->client);
            $this->postJson("/api/cases/{$case->uuid}/steps/4/submit", ['data' => $data, 'files' => $files])->assertOk();
            Sanctum::actingAs($case->agent);
            $this->postJson("/api/agent/cases/{$case->uuid}/steps/4/review", ['decision' => 'approve'])->assertOk();
        };

        $submit(['insurance_policy' => $pdf(), 'medical_certificate' => $pdf()]);
        $this->assertSame('partial', $case->steps()->where('number', 4)->value('status'));

        $submit(['criminal_record' => $pdf()]);
        $this->assertSame('approved', $case->steps()->where('number', 4)->value('status'));
        $this->assertSame(5, $case->fresh()->current_step);
    }
}
