<?php

namespace Tests\Feature;

use App\Models\CaseAssignment;
use App\Models\CaseStep;
use App\Models\ImmigrationCase;
use App\Models\User;
use App\Services\CaseWorkflow;
use Database\Seeders\AgentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** Aprovada a última etapa, o processo só conclui quando o cliente confirma que recebeu o documento. */
class ReceiptConfirmationTest extends TestCase
{
    use RefreshDatabase;

    private function caseAtLastStep(): array
    {
        $this->seed(AgentSeeder::class);
        $agent = User::where('email', AgentSeeder::EMAIL)->firstOrFail();
        $client = User::create([
            'name' => 'Rita Souza', 'email' => 'rita@example.com', 'password' => '12345678',
            'role' => User::ROLE_CLIENT, 'must_change_password' => false,
        ]);
        $case = ImmigrationCase::create([
            'user_id' => $client->id, 'agent_id' => $agent->id, 'first_name' => 'Rita', 'last_name' => 'Souza',
            'visa_type' => 'dupla_cidadania', 'origin_country' => 'BR', 'destination_country' => 'PT',
            'status' => ImmigrationCase::STATUS_IN_PROGRESS, 'current_step' => 6, 'accepted_at' => now(),
        ]);
        $case->assignments()->create([
            'agent_id' => $agent->id, 'status' => CaseAssignment::ACCEPTED, 'offered_at' => now(), 'responded_at' => now(),
        ]);
        app(CaseWorkflow::class)->ensureSteps($case);
        $case->steps()->where('number', '<', 6)->update(['status' => CaseStep::APPROVED]);
        $case->steps()->where('number', 6)->update([
            'status' => CaseStep::SUBMITTED,
            'submitted_at' => now(),
            'data' => ['truthfulness_declaration' => true, 'signature_name' => 'Rita Souza'],
        ]);

        return [$agent, $client, $case];
    }

    public function test_last_step_approval_waits_for_client_receipt_then_completes(): void
    {
        [$agent, $client, $case] = $this->caseAtLastStep();

        // assessor aprova a última etapa: ainda não conclui
        Sanctum::actingAs($agent);
        $this->postJson("/api/agent/cases/{$case->uuid}/steps/6/review", ['decision' => 'approve'])->assertOk();
        $this->assertSame(ImmigrationCase::STATUS_AWAITING_RECEIPT, $case->fresh()->status);
        $this->assertNull($case->fresh()->completed_at);

        // o assessor não pode confirmar no lugar do cliente
        $this->postJson("/api/cases/{$case->uuid}/receipt", ['received_at' => now()->toDateString()])->assertForbidden();

        // cliente confirma, com a foto/PDF do documento
        Sanctum::actingAs($client);
        $this->postJson("/api/cases/{$case->uuid}/receipt", ['received_at' => now()->addDay()->toDateString()])
            ->assertUnprocessable(); // data no futuro

        $response = $this->post("/api/cases/{$case->uuid}/receipt", [
            'received_at' => now()->toDateString(),
            'file' => UploadedFile::fake()->create('assento.pdf', 120, 'application/pdf'),
        ], ['Accept' => 'application/json'])->assertOk();

        $fresh = $case->fresh();
        $this->assertSame(ImmigrationCase::STATUS_COMPLETED, $fresh->status);
        $this->assertNotNull($fresh->completed_at);
        $this->assertSame(now()->toDateString(), $fresh->received_at->toDateString());
        $this->assertSame('assento.pdf', $response->json('case.final_document.name'));

        // o documento final pode ser baixado, e o assessor foi avisado
        $this->get($response->json('case.final_document.url'))->assertOk();
        $this->assertSame('case_received', $agent->notifications()->first()->data['type']);

        // não dá para confirmar duas vezes
        $this->postJson("/api/cases/{$case->uuid}/receipt", ['received_at' => now()->toDateString()])->assertUnprocessable();
    }
}
