<?php

namespace Tests\Feature;

use App\Models\CaseAssignment;
use App\Models\CaseStep;
use App\Models\ImmigrationCase;
use App\Models\User;
use Database\Seeders\AgentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** O assessor cadastra o cliente com os dados pessoais; o processo já fica com ele. */
class AgentCreatesClientTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $extra = []): array
    {
        return $extra + [
            'first_name' => 'Joana',
            'last_name' => 'Pereira',
            'email' => 'joana@example.com',
            'visa_type' => 'dupla_cidadania',
            'origin_country' => 'BR',
            'destination_country' => 'PT',
            'data' => ['birth_date' => '1992-03-04', 'cpf' => '000.000.002-00', 'gender' => 'Feminino'],
        ];
    }

    public function test_agent_creates_client_and_case_is_assigned_to_them(): void
    {
        $this->seed(AgentSeeder::class);
        $agent = User::where('email', AgentSeeder::EMAIL)->firstOrFail();
        Sanctum::actingAs($agent);

        $this->getJson('/api/agent/clients/form?visa_type=dupla_cidadania')
            ->assertOk()
            ->assertJsonPath('step.title', 'Dados pessoais');

        $uuid = $this->postJson('/api/agent/clients', $this->payload())
            ->assertCreated()
            ->assertJsonPath('case.agent.id', $agent->id)
            ->json('case.uuid');

        $case = ImmigrationCase::where('uuid', $uuid)->firstOrFail();
        $this->assertSame(ImmigrationCase::STATUS_IN_PROGRESS, $case->status);
        $this->assertSame($agent->id, $case->agent_id);
        $this->assertSame(0, $case->assignments()->where('status', CaseAssignment::OFFERED)->count());
        $this->assertSame(6, $case->steps()->count());

        $step = $case->steps()->where('number', 1)->first();
        $this->assertSame(CaseStep::PENDING, $step->status);
        $this->assertSame('1992-03-04', $step->data['birth_date']);
        $this->assertSame('Joana Pereira', $step->data['full_name']);
        $this->assertSame(0, $case->documents()->count());

        // cliente entra com a senha padrão e vê o processo com o assessor
        $this->postJson('/api/auth/login', ['email' => 'joana@example.com', 'password' => '12345678'])->assertOk();
        Sanctum::actingAs(User::where('email', 'joana@example.com')->firstOrFail());
        $this->getJson("/api/cases/{$uuid}")->assertOk()->assertJsonPath('case.agent.id', $agent->id);

        // nenhum e-mail sai enquanto SEND_EMAILS estiver desligado
        $this->assertCount(0, app('mailer')->getSymfonyTransport()->messages());

        // o caso aparece na lista do assessor
        Sanctum::actingAs($agent);
        $this->getJson('/api/agent/cases')->assertOk()->assertJsonPath('items.0.uuid', $uuid);
    }

    public function test_agent_cannot_send_documents_and_email_must_be_new(): void
    {
        $this->seed(AgentSeeder::class);
        Sanctum::actingAs(User::where('email', AgentSeeder::EMAIL)->firstOrFail());

        $this->post('/api/agent/clients', $this->payload(['files' => ['rg_copy' => UploadedFile::fake()->create('rg.pdf', 10, 'application/pdf')]]), ['Accept' => 'application/json'])
            ->assertStatus(422);

        $this->postJson('/api/agent/clients', $this->payload(['email' => AgentSeeder::EMAIL]))->assertUnprocessable();
        $this->assertSame(0, ImmigrationCase::count());
    }

    public function test_client_cannot_create_clients(): void
    {
        $client = User::create(['name' => 'C', 'email' => 'c@example.com', 'password' => 'x', 'role' => User::ROLE_CLIENT]);
        Sanctum::actingAs($client);

        $this->postJson('/api/agent/clients', $this->payload())->assertForbidden();
    }
}
