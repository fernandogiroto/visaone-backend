<?php

namespace Tests\Feature;

use App\Models\CaseAssignment;
use App\Models\CaseStep;
use App\Models\ImmigrationCase;
use App\Models\User;
use Database\Seeders\AgentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CitizenshipFlowTest extends TestCase
{
    use RefreshDatabase;

    private function stepOneData(): array
    {
        return [
            'full_name' => 'Maria da Silva',
            'birth_date' => '1990-05-10',
            'birth_city' => 'Porto Alegre',
            'birth_state' => 'RS',
            'gender' => 'Feminino',
            'marital_status' => 'Solteiro(a)',
            'father_name' => 'José da Silva',
            'mother_name' => 'Ana da Silva',
            'cpf' => '000.000.000-00',
            'passport_number' => 'AB123456',
            'passport_expiry' => '2030-01-01',
            'phone' => '+55 51 99999-0000',
            'address_street' => 'Rua A, 100',
            'address_city' => 'Porto Alegre',
            'address_state' => 'RS',
            'address_zip' => '90000-000',
        ];
    }

    public function test_full_flow_from_intake_to_step_approval(): void
    {
        $this->seed(AgentSeeder::class);
        // segundo assessor, para testar a recusa e a redistribuição
        $other = User::create([
            'name' => 'Outro Assessor', 'email' => 'outro@n2p.test', 'password' => 'x',
            'role' => User::ROLE_AGENT, 'must_change_password' => false,
        ]);
        $other->agentProfile()->create(['job_title' => 'Assessor de imigração']);
        Storage::fake('local');

        // 1. Triagem pública
        $intake = $this->postJson('/api/intake', [
            'first_name' => 'Maria',
            'last_name' => 'da Silva',
            'visa_type' => 'dupla_cidadania',
            'origin_country' => 'BR',
            'destination_country' => 'PT',
        ])->assertCreated();

        $uuid = $intake->json('uuid');

        // Visto ainda não disponível deve ser recusado
        $this->postJson('/api/intake', [
            'first_name' => 'X', 'last_name' => 'Y', 'visa_type' => 'trabalho',
            'origin_country' => 'BR', 'destination_country' => 'PT',
        ])->assertUnprocessable();

        // 2. Registro com e-mail -> senha temporária gerada
        $this->postJson("/api/intake/{$uuid}/register", ['email' => 'maria@example.com'])
            ->assertCreated()
            ->assertJsonStructure(['token', 'user' => ['id', 'role', 'must_change_password', 'case_uuid']])
            ->assertJsonPath('user.must_change_password', false);

        $client = User::where('email', 'maria@example.com')->firstOrFail();
        $this->assertFalse($client->must_change_password);
        $this->assertSame(User::ROLE_CLIENT, $client->role);

        $case = ImmigrationCase::where('uuid', $uuid)->firstOrFail();
        $this->assertSame(ImmigrationCase::STATUS_WAITING_AGENT, $case->status);
        $this->assertSame(6, $case->steps()->count());

        // 3. Oferta enviada à assessora padrão (Hellyn)
        $assignment = $case->assignments()->firstOrFail();
        $this->assertSame(CaseAssignment::OFFERED, $assignment->status);
        $agent = $assignment->agent;
        $this->assertSame(AgentSeeder::EMAIL, $agent->email);

        // pré-visualização antes de aceitar: só a 1ª etapa (dados pessoais)
        Sanctum::actingAs($agent);
        $this->getJson("/api/agent/offers/{$assignment->id}")
            ->assertOk()
            ->assertJsonCount(1, 'steps')
            ->assertJsonPath('steps.0.number', 1);

        // 4. Agente recusa -> vai para outro agente
        Sanctum::actingAs($agent);
        $this->postJson("/api/agent/offers/{$assignment->id}/decline")->assertOk();
        $this->assertDatabaseHas('case_assignments', ['id' => $assignment->id, 'status' => CaseAssignment::DECLINED]);

        $second = $case->assignments()->where('status', CaseAssignment::OFFERED)->firstOrFail();
        $this->assertNotSame($agent->id, $second->agent_id);

        // 5. Segundo agente aceita
        Sanctum::actingAs($second->agent);
        $this->postJson("/api/agent/offers/{$second->id}/accept")->assertOk();

        $case->refresh();
        $this->assertSame(ImmigrationCase::STATUS_IN_PROGRESS, $case->status);
        $this->assertSame($second->agent_id, $case->agent_id);

        // Cliente vê o perfil do agente
        Sanctum::actingAs($client);
        $this->getJson('/api/client/case')
            ->assertOk()
            ->assertJsonPath('case.agent.id', $second->agent_id)
            ->assertJsonPath('steps.0.is_current', true)
            ->assertJsonPath('steps.1.is_locked', true);

        // 6. Cliente envia etapa 2 antes da 1 -> bloqueado
        $this->postJson("/api/cases/{$uuid}/steps/2/submit", ['data' => []])->assertUnprocessable();

        // 7. Salva rascunho incompleto: grava os dados, etapa continua aberta
        $this->postJson("/api/cases/{$uuid}/steps/1/save", ['data' => ['full_name' => 'Rascunho']])
            ->assertOk()
            ->assertJsonPath('steps.0.status', CaseStep::PENDING);

        // envia incompleta e o assessor aprova: fica parcial, a etapa 2 continua bloqueada
        $this->postJson("/api/cases/{$uuid}/steps/1/submit", ['data' => ['full_name' => 'Rascunho']])->assertOk();
        Sanctum::actingAs($second->agent);
        $this->postJson("/api/agent/cases/{$uuid}/steps/1/review", ['decision' => 'approve'])
            ->assertOk()
            ->assertJsonPath('steps.0.status', CaseStep::PARTIAL)
            ->assertJsonPath('steps.0.is_current', true)
            ->assertJsonPath('steps.1.is_locked', true);
        $this->assertSame(1, $case->fresh()->current_step);
        Sanctum::actingAs($client);

        // formato inválido continua sendo recusado
        $this->postJson("/api/cases/{$uuid}/steps/1/save", ['data' => ['birth_date' => 'ontem']])
            ->assertUnprocessable();

        // 8. Envia etapa 1 completa com documentos
        $files = [
            'passport_copy' => UploadedFile::fake()->create('passaporte.pdf', 120, 'application/pdf'),
            'rg_copy' => UploadedFile::fake()->create('rg.jpg', 80, 'image/jpeg'),
            'cpf_copy' => UploadedFile::fake()->create('cpf.png', 80, 'image/png'),
            'proof_address' => UploadedFile::fake()->create('endereco.pdf', 90, 'application/pdf'),
        ];

        $this->post("/api/cases/{$uuid}/steps/1/submit", ['data' => $this->stepOneData(), 'files' => $files])
            ->assertOk()
            ->assertJsonPath('steps.0.status', CaseStep::SUBMITTED);

        $this->assertCount(4, $case->documents()->get());

        // 9. Agente recusa com motivo
        Sanctum::actingAs($second->agent);
        $this->postJson("/api/agent/cases/{$uuid}/steps/1/review", ['decision' => 'reject'])
            ->assertUnprocessable();

        $this->postJson("/api/agent/cases/{$uuid}/steps/1/review", [
            'decision' => 'reject',
            'reason' => 'Comprovante de endereço está ilegível, envie uma foto nítida.',
        ])->assertOk();

        $this->assertDatabaseHas('case_steps', [
            'immigration_case_id' => $case->id,
            'number' => 1,
            'status' => CaseStep::REJECTED,
        ]);

        // 10. Cliente vê o motivo e reenvia somente o documento corrigido
        Sanctum::actingAs($client);
        $this->getJson("/api/cases/{$uuid}")
            ->assertJsonPath('steps.0.rejection_reason', 'Comprovante de endereço está ilegível, envie uma foto nítida.');

        $this->post("/api/cases/{$uuid}/steps/1/submit", [
            'data' => $this->stepOneData(),
            'files' => ['proof_address' => UploadedFile::fake()->create('endereco2.pdf', 90, 'application/pdf')],
        ])->assertOk();

        // 11. Agente aprova -> etapa 2 liberada
        Sanctum::actingAs($second->agent);
        $this->postJson("/api/agent/cases/{$uuid}/steps/1/review", ['decision' => 'approve'])->assertOk();

        $case->refresh();
        $this->assertSame(2, $case->current_step);

        // Mensagem do painel
        Sanctum::actingAs($client);
        $this->postJson("/api/cases/{$uuid}/messages", ['body' => 'Olá, enviei o comprovante corrigido.'])
            ->assertCreated();

        // Assessor arquiva e desarquiva o caso; outro assessor não pode
        Sanctum::actingAs($second->agent);
        $this->postJson("/api/agent/cases/{$uuid}/archive")->assertOk()->assertJsonPath('case.uuid', $uuid);
        $this->assertNotNull($case->fresh()->archived_at);
        $this->deleteJson("/api/agent/cases/{$uuid}/archive")->assertOk();
        $this->assertNull($case->fresh()->archived_at);
        Sanctum::actingAs($agent);
        $this->postJson("/api/agent/cases/{$uuid}/archive")->assertForbidden();

        // Outro cliente/agente não acessa o caso
        Sanctum::actingAs($agent);
        $this->getJson("/api/cases/{$uuid}")->assertForbidden();
    }

    public function test_client_sees_the_photo_the_advisor_uploads(): void
    {
        Storage::fake('public');
        $this->seed(AgentSeeder::class);
        $agent = User::where('email', AgentSeeder::EMAIL)->firstOrFail();

        $uuid = $this->postJson('/api/intake', [
            'first_name' => 'Ana', 'last_name' => 'Foto', 'visa_type' => 'dupla_cidadania',
            'origin_country' => 'BR', 'destination_country' => 'PT',
        ])->json('uuid');
        $this->postJson("/api/intake/{$uuid}/register", ['email' => 'ana.foto@example.com'])->assertCreated();
        $case = ImmigrationCase::where('uuid', $uuid)->firstOrFail();
        Sanctum::actingAs($agent);
        $this->postJson('/api/agent/offers/'.$case->assignments()->first()->id.'/accept')->assertOk();

        // assessor troca a foto no perfil
        $this->post('/api/auth/photo', ['photo' => UploadedFile::fake()->image('eu.jpg', 200, 200)])->assertOk();
        $path = $agent->fresh()->photo_path;

        // e nas mensagens do processo também aparece a foto real do assessor
        $this->postJson("/api/cases/{$uuid}/messages", ['body' => 'Olá, já estou com o seu caso.'])->assertCreated();

        // o cliente vê a foto nova no card do assessor e nas mensagens
        Sanctum::actingAs(User::where('email', 'ana.foto@example.com')->firstOrFail());
        $this->getJson("/api/cases/{$uuid}")
            ->assertOk()
            ->assertJsonPath('case.agent.photo_url', asset('storage/'.$path))
            ->assertJsonPath('messages.0.author.photo_url', asset('storage/'.$path));
    }

    public function test_seeder_creates_only_hellyn_and_keeps_her_password(): void
    {
        $this->seed(AgentSeeder::class);
        $this->seed(AgentSeeder::class); // roda em todo deploy: não duplica

        $this->assertSame(1, User::count());
        $hellyn = User::where('email', AgentSeeder::EMAIL)->firstOrFail();
        $this->assertSame(User::ROLE_AGENT, $hellyn->role);
        $this->assertNotNull($hellyn->agentProfile);

        $this->postJson('/api/auth/login', ['email' => AgentSeeder::EMAIL, 'password' => '12345678'])->assertOk();
    }
}
