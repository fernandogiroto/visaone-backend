<?php

namespace Tests\Feature;

use App\Models\CaseAssignment;
use App\Models\ImmigrationCase;
use App\Models\User;
use App\Services\CaseWorkflow;
use Database\Seeders\AgentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** Com a etapa em análise, o cliente ainda pode alterar: vale sempre o envio mais recente. */
class ResubmitWhileInReviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_client_updates_submission_and_latest_values_win(): void
    {
        $this->seed(AgentSeeder::class);
        $agent = User::where('email', AgentSeeder::EMAIL)->firstOrFail();
        $client = User::create([
            'name' => 'Paula Lima', 'email' => 'paula@example.com', 'password' => '12345678',
            'role' => User::ROLE_CLIENT, 'must_change_password' => false,
        ]);
        $case = ImmigrationCase::create([
            'user_id' => $client->id, 'agent_id' => $agent->id, 'first_name' => 'Paula', 'last_name' => 'Lima',
            'visa_type' => 'dupla_cidadania', 'origin_country' => 'BR', 'destination_country' => 'PT',
            'status' => ImmigrationCase::STATUS_IN_PROGRESS, 'current_step' => 1, 'accepted_at' => now(),
        ]);
        $case->assignments()->create([
            'agent_id' => $agent->id, 'status' => CaseAssignment::ACCEPTED, 'offered_at' => now(), 'responded_at' => now(),
        ]);
        app(CaseWorkflow::class)->ensureSteps($case);

        // 1º envio: nome antigo
        Sanctum::actingAs($client);
        $this->postJson("/api/cases/{$case->uuid}/steps/1/submit", ['data' => ['full_name' => 'Paula Lima', 'cpf' => '111']])->assertOk();
        $firstVersion = $case->steps()->where('number', 1)->value('submitted_at');

        // ainda em análise, o cliente altera o nome e acrescenta outro dado
        $this->travel(2)->minutes();
        $this->postJson("/api/cases/{$case->uuid}/steps/1/submit", ['data' => ['full_name' => 'Paula Lima Souza', 'cpf' => '111', 'birth_city' => 'Santos']])->assertOk();

        $step = $case->steps()->where('number', 1)->first();
        $this->assertSame('submitted', $step->status);
        $this->assertSame('Paula Lima Souza', $step->data['full_name']);
        $this->assertSame('Santos', $step->data['birth_city']);
        $this->assertStringContainsString('envio atualizado', $agent->notifications()->latest()->first()->data['title']);

        // o assessor tentava aprovar a versão antiga: é avisado
        Sanctum::actingAs($agent);
        $this->postJson("/api/agent/cases/{$case->uuid}/steps/1/review", [
            'decision' => 'approve',
            'version' => \Illuminate\Support\Carbon::parse($firstVersion)->toIso8601String(),
        ])->assertStatus(409)->assertJsonPath('code', 'step_updated');

        // com a versão atual, aprova — e o que fica revisado é o nome novo
        $this->postJson("/api/agent/cases/{$case->uuid}/steps/1/review", [
            'decision' => 'approve',
            'version' => $step->submitted_at->toIso8601String(),
        ])->assertOk();
        $this->assertSame('Paula Lima Souza', $case->steps()->where('number', 1)->first()->reviewed_data['full_name']);
    }
}
