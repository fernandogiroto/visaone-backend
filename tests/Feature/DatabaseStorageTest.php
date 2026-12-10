<?php

namespace Tests\Feature;

use App\Models\ImmigrationCase;
use App\Models\User;
use Database\Seeders\AgentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** Fotos e documentos ficam no banco (disco "database") e continuam acessíveis. */
class DatabaseStorageTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_photo_is_saved_in_database_and_served(): void
    {
        $this->seed(AgentSeeder::class);
        $agent = User::where('email', AgentSeeder::EMAIL)->firstOrFail();
        Sanctum::actingAs($agent);

        $this->post('/api/auth/photo', ['photo' => UploadedFile::fake()->image('eu.jpg', 120, 120)])->assertOk();
        $path = $agent->fresh()->photo_path;

        $this->assertDatabaseHas('stored_files', ['disk' => 'public', 'path' => $path]);

        $this->get('/storage/'.$path)
            ->assertOk()
            ->assertHeader('Content-Type', 'image/jpeg');

        $this->get('/storage/users/nao-existe.jpg')->assertNotFound();
    }

    public function test_step_document_is_saved_in_database_and_downloadable(): void
    {
        $this->seed(AgentSeeder::class);

        $uuid = $this->postJson('/api/intake', [
            'first_name' => 'Doc', 'last_name' => 'Banco', 'visa_type' => 'dupla_cidadania',
            'origin_country' => 'BR', 'destination_country' => 'PT',
        ])->json('uuid');
        $this->postJson("/api/intake/{$uuid}/register", ['email' => 'doc.banco@example.com'])->assertCreated();
        Sanctum::actingAs(User::where('email', 'doc.banco@example.com')->firstOrFail());

        $pdf = UploadedFile::fake()->createWithContent('rg.pdf', '%PDF-1.4 conteudo de teste');
        $this->post("/api/cases/{$uuid}/steps/1/save", ['files' => ['rg_copy' => $pdf]])->assertOk();

        $document = ImmigrationCase::where('uuid', $uuid)->firstOrFail()->documents()->firstOrFail();
        $this->assertSame(1, DB::table('stored_files')->where('disk', 'local')->where('path', $document->path)->count());

        $response = $this->get("/api/cases/{$uuid}/documents/{$document->id}")->assertOk();
        $this->assertSame('%PDF-1.4 conteudo de teste', $response->streamedContent());
    }
}
