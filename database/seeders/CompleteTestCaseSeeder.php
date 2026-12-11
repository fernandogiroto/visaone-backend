<?php

namespace Database\Seeders;

use App\Models\CaseAssignment;
use App\Models\CaseDocument;
use App\Models\CaseMessage;
use App\Models\CaseStep;
use App\Models\ImmigrationCase;
use App\Models\User;
use App\Services\ProcessCatalog;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Caso de teste COMPLETO (do início ao fim), para demonstração:
 * cliente test.complete@n2p.com (senha 12345678), assessora Hellyn Rosa,
 * as 6 etapas aprovadas, todos os campos preenchidos, todos os documentos enviados
 * (PDFs fictícios) e uma conversa com um anexo pedido pelas mensagens.
 *
 * Não apaga nada: se o cliente já existir, não faz nada.
 */
class CompleteTestCaseSeeder extends Seeder
{
    public const EMAIL = 'test.complete@n2p.com';

    private const AGENT_EMAIL = 'hellyn.rosa@n2p.com';

    public function run(): void
    {
        if (User::where('email', self::EMAIL)->exists()) {
            return;
        }

        $agent = User::where('email', self::AGENT_EMAIL)->first();
        if (! $agent) {
            return; // sem a assessora não há a quem atribuir
        }

        $catalog = app(ProcessCatalog::class);
        $visa = 'dupla_cidadania';
        $steps = $catalog->steps($visa);
        $total = count($steps);

        // linha do tempo: começou há ~60 dias, cada etapa levou cerca de 9 dias
        $start = now()->subDays(60)->setTime(10, 0);

        DB::transaction(function () use ($agent, $steps, $total, $start, $visa) {
            $client = User::create([
                'name' => 'Beatriz Almeida Rocha',
                'email' => self::EMAIL,
                'phone' => '+55 11 98888-7777',
                'password' => '12345678',
                'role' => User::ROLE_CLIENT,
                'must_change_password' => false,
            ]);

            // foto de perfil da cliente
            $photo = database_path('seeders/assets/beatriz.jpg');
            if (is_file($photo)) {
                $photoPath = 'users/beatriz-almeida-rocha.jpg';
                Storage::disk('public')->put($photoPath, file_get_contents($photo));
                $client->forceFill(['photo_path' => $photoPath])->save();
            }

            $case = ImmigrationCase::create([
                'user_id' => $client->id,
                'agent_id' => $agent->id,
                'first_name' => 'Beatriz',
                'last_name' => 'Almeida Rocha',
                'visa_type' => $visa,
                'origin_country' => 'BR',
                'destination_country' => 'PT',
                'status' => ImmigrationCase::STATUS_COMPLETED,
                'current_step' => $total,
                'accepted_at' => $start,
                'completed_at' => $start->copy()->addDays(9 * $total + 5),
                // a cliente confirmou que recebeu o documento em mãos
                'received_at' => $start->copy()->addDays(9 * $total + 5)->toDateString(),
            ]);
            $this->stamp($case, $start->copy()->subHour());

            $case->assignments()->create([
                'agent_id' => $agent->id,
                'status' => CaseAssignment::ACCEPTED,
                'offered_at' => $start->copy()->subHour(),
                'responded_at' => $start,
            ]);

            $data = $this->stepData();

            foreach ($steps as $index => $definition) {
                $number = $index + 1;
                $submitted = $start->copy()->addDays(9 * $index + 6);
                $reviewed = $submitted->copy()->addDays(2)->setTime(15, 30);
                $values = $data[$definition['key']] ?? [];

                $step = CaseStep::create([
                    'immigration_case_id' => $case->id,
                    'number' => $number,
                    'step_key' => $definition['key'],
                    'status' => CaseStep::APPROVED,
                    'data' => $values,
                    'reviewed_data' => $values,
                    'submitted_at' => $submitted,
                    'reviewed_at' => $reviewed,
                    'reviewed_by' => $agent->id,
                ]);

                foreach ($definition['documents'] ?? [] as $doc) {
                    $name = $this->fileName($doc['key']);
                    $path = "cases/{$case->uuid}/steps/{$number}/".$submitted->format('YmdHis').'_'.bin2hex(random_bytes(4)).'.pdf';
                    $pdf = $this->pdf($doc['label'], [
                        'Titular: Beatriz Almeida Rocha',
                        'CPF: 000.000.002-72',
                        'Processo: Dupla Cidadania Portuguesa (BR > PT)',
                        "Etapa {$number}: {$definition['title']}",
                        'Emitido em: '.$submitted->format('d/m/Y'),
                    ]);
                    Storage::disk('local')->put($path, $pdf);

                    $document = CaseDocument::create([
                        'immigration_case_id' => $case->id,
                        'case_step_id' => $step->id,
                        'document_key' => $doc['key'],
                        'original_name' => $name,
                        'path' => $path,
                        'mime_type' => 'application/pdf',
                        'size' => strlen($pdf),
                        'uploaded_by' => $client->id,
                    ]);
                    $this->stamp($document, $submitted->copy()->subMinutes(20));
                }
            }

            // foto/PDF do documento final, anexado pela cliente ao confirmar o recebimento
            $received = $start->copy()->addDays(9 * $total + 5)->setTime(18, 0);
            $lastStep = CaseStep::where('immigration_case_id', $case->id)->where('number', $total)->first();
            $pdf = $this->pdf('Assento de nascimento português', [
                'Titular: Beatriz Almeida Rocha',
                'Nacionalidade portuguesa atribuída',
                'Conservatória dos Registos Centrais - Lisboa',
                'Recebido em mãos em: '.$received->format('d/m/Y'),
            ]);
            $path = "cases/{$case->uuid}/steps/{$total}/".$received->format('YmdHis').'_'.bin2hex(random_bytes(4)).'.pdf';
            Storage::disk('local')->put($path, $pdf);
            $final = CaseDocument::create([
                'immigration_case_id' => $case->id,
                'case_step_id' => $lastStep->id,
                'document_key' => 'final_document',
                'original_name' => 'assento-nascimento-portugues.pdf',
                'path' => $path,
                'mime_type' => 'application/pdf',
                'size' => strlen($pdf),
                'uploaded_by' => $client->id,
            ]);
            $this->stamp($final, $received);

            $this->messages($case, $client, $agent, $start);
        });
    }

    /** Todos os campos de todas as etapas, preenchidos com dados fictícios coerentes. */
    private function stepData(): array
    {
        return [
            'dados_pessoais' => [
                'full_name' => 'Beatriz Almeida Rocha',
                'birth_date' => '1990-04-15',
                'birth_city' => 'Campinas',
                'birth_state' => 'SP',
                'gender' => 'Feminino',
                'marital_status' => 'Casado(a)',
                'father_name' => 'Antônio Carlos Almeida',
                'mother_name' => 'Helena Costa Almeida',
                'cpf' => '000.000.002-72',
                'rg_number' => '00.000.002-7',
                'passport_number' => 'TT000002',
                'passport_expiry' => '2031-08-20',
                'phone' => '+55 11 98888-7777',
                'address_street' => 'Rua dos Testes, 456, apto 12',
                'address_city' => 'Campinas',
                'address_state' => 'SP',
                'address_zip' => '13000-000',
            ],
            'vinculo_portugal' => [
                'route' => 'Descendência (pai, mãe ou avós portugueses)',
                'has_portuguese_ancestor' => true,
                'ancestor_relation' => 'Avô paterno',
                'ancestor_full_name' => 'Manuel Joaquim Almeida',
                'ancestor_birth_date' => '1932-02-10',
                'ancestor_birth_place' => 'Viseu, Portugal',
                'ancestor_never_renounced' => true,
                'legal_residence_years' => 0,
                'residence_permit_number' => 'Não se aplica',
                'spouse_name' => 'Rafael Rocha Mendes',
            ],
            'documentos_civis' => [
                'birth_certificate_apostilled' => true,
                'birth_certificate_date' => '2026-09-02',
                'criminal_record_date' => '2026-09-05',
                'criminal_record_apostilled' => true,
                'has_criminal_record' => false,
                'civil_notes' => 'Certidões emitidas em inteiro teor e apostiladas no cartório de Campinas.',
            ],
            'lingua_cultura' => [
                'language_proof' => 'Certificado CIPLE/DEPLE',
                'language_certificate_number' => 'CIPLE-2026-000002',
                'language_certificate_date' => '2026-07-18',
                'culture_test_status' => 'Realizado e aprovado',
                'culture_test_date' => '2026-08-22',
            ],
            'subsistencia_nif' => [
                'nif_pt' => '200000002',
                'income_source' => 'Emprego (CLT)',
                'monthly_income_brl' => 12500,
                'fee_paid' => true,
                'fee_payment_date' => '2026-10-10',
            ],
            'revisao_final' => [
                'observations' => 'Todos os documentos conferidos com a assessora. Pronta para a entrega.',
                'truthfulness_declaration' => true,
                'signature_name' => 'Beatriz Almeida Rocha',
            ],
        ];
    }

    /** Nome do arquivo como o cliente teria enviado. */
    private function fileName(string $key): string
    {
        return [
            'passport_copy' => 'passaporte-beatriz.pdf',
            'rg_copy' => 'rg-frente-e-verso.pdf',
            'cpf_copy' => 'cpf.pdf',
            'proof_address' => 'conta-de-luz-setembro.pdf',
            'ancestor_birth_certificate' => 'certidao-nascimento-avo-manuel.pdf',
            'ancestor_nationality_proof' => 'assento-nascimento-viseu.pdf',
            'residence_permit_copy' => 'titulo-residencia-nao-se-aplica.pdf',
            'marriage_certificate_pt' => 'certidao-casamento-transcrita.pdf',
            'birth_certificate' => 'certidao-nascimento-apostilada.pdf',
            'marriage_certificate' => 'certidao-casamento.pdf',
            'criminal_record' => 'antecedentes-criminais-apostilado.pdf',
            'name_change_proof' => 'averbacao-nome-casada.pdf',
            'language_certificate' => 'certificado-ciple.pdf',
            'culture_test_proof' => 'comprovativo-teste-cultura.pdf',
            'bank_statement' => 'extratos-jul-ago-set.pdf',
            'income_proof' => 'holerites-e-irpf-2026.pdf',
            'fee_receipt' => 'comprovativo-taxa-irn.pdf',
            'nif_proof' => 'comprovativo-nif.pdf',
        ][$key] ?? "{$key}.pdf";
    }

    /** Conversa curta, com um anexo pedido e respondido pelas mensagens. */
    private function messages(ImmigrationCase $case, User $client, User $agent, Carbon $start): void
    {
        $add = function (User $by, string $body, Carbon $at, string $kind = CaseMessage::KIND_TEXT, ?array $meta = null) use ($case) {
            $m = CaseMessage::create([
                'immigration_case_id' => $case->id,
                'user_id' => $by->id,
                'body' => $body,
                'kind' => $kind,
                'meta' => $meta,
            ]);
            $this->stamp($m, $at);

            return $m;
        };

        $add($agent, 'Olá! Sou a Hellyn e vou acompanhar seu processo de dupla cidadania. Pode começar pelos dados pessoais.', $start->copy()->addMinutes(30));
        $add($client, 'Oi, Hellyn! Já estou separando os documentos. Obrigada!', $start->copy()->addHours(2));

        // pedido de arquivo pelas mensagens, já respondido com um PDF
        $requestAt = $start->copy()->addDays(20)->setTime(11, 0);
        $request = $add($agent, 'Pode me enviar o comprovante de endereço mais recente? O que veio na etapa 1 já tem mais de 3 meses.', $requestAt, CaseMessage::KIND_REQUEST, [
            'label' => 'Comprovante de endereço atualizado',
            'field' => 'proof_address_updated',
            'input' => 'file',
            'answer' => null,
            'answered_at' => null,
        ]);
        $pdf = $this->pdf('Comprovante de endereço atualizado', [
            'Titular: Beatriz Almeida Rocha',
            'Rua dos Testes, 456, apto 12 - Campinas/SP',
            'Referência: novembro de 2026',
        ]);
        $path = "cases/{$case->uuid}/messages/{$request->id}/".$requestAt->format('YmdHis').'_'.bin2hex(random_bytes(4)).'.pdf';
        Storage::disk('local')->put($path, $pdf);
        $request->update(['meta' => array_merge($request->meta, [
            'answer' => 'conta-de-agua-novembro.pdf',
            'answered_at' => $requestAt->copy()->addHours(3)->toIso8601String(),
            'file' => ['path' => $path, 'name' => 'conta-de-agua-novembro.pdf', 'size' => strlen($pdf), 'mime' => 'application/pdf'],
        ])]);
        $this->stamp($request, $requestAt);

        $add($client, 'Enviei agora pelo pedido acima.', $requestAt->copy()->addHours(3)->addMinutes(2));
        $add($agent, 'Parabéns! Todas as etapas foram aprovadas e o seu processo está concluído. 🎉', Carbon::parse($case->completed_at)->addMinutes(10));
    }

    /** Ajusta created_at/updated_at sem disparar eventos. */
    private function stamp($model, Carbon $at): void
    {
        $model->timestamps = false;
        $model->forceFill(['created_at' => $at, 'updated_at' => $at])->saveQuietly();
        $model->timestamps = true;
    }

    /** PDF mínimo (1 página) com o título, as linhas e o aviso de documento fictício. */
    private function pdf(string $title, array $lines): string
    {
        $enc = fn (string $s) => str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], mb_convert_encoding($s, 'Windows-1252', 'UTF-8'));

        $content = "BT /F1 9 Tf 1 0 0 rg 56 800 Td (".$enc('DOCUMENTO FICTÍCIO · SEM VALIDADE · APENAS PARA TESTES').") Tj ET\n";
        $content .= "BT /F2 18 Tf 0 0 0 rg 56 760 Td (".$enc($title).") Tj ET\n";
        $y = 720;
        foreach ($lines as $line) {
            $content .= "BT /F1 12 Tf 0.2 0.2 0.2 rg 56 {$y} Td (".$enc($line).") Tj ET\n";
            $y -= 22;
        }
        $content .= "0.85 0.85 0.85 RG 2 w 56 {$y} m 539 {$y} l S\n";
        $content .= "BT /F1 10 Tf 0.5 0.5 0.5 rg 56 ".($y - 24)." Td (".$enc('Gerado automaticamente pela plataforma N2P para o caso de teste completo.').") Tj ET\n";

        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Contents 4 0 R /Resources << /Font << /F1 5 0 R /F2 6 0 R >> >> >>',
            '<< /Length '.strlen($content)." >>\nstream\n{$content}endstream",
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>',
        ];

        $out = "%PDF-1.4\n";
        $offsets = [];
        foreach ($objects as $i => $body) {
            $offsets[] = strlen($out);
            $out .= ($i + 1)." 0 obj\n{$body}\nendobj\n";
        }
        $xref = strlen($out);
        $out .= "xref\n0 ".(count($objects) + 1)."\n0000000000 65535 f \n";
        foreach ($offsets as $o) {
            $out .= sprintf("%010d 00000 n \n", $o);
        }
        $out .= 'trailer << /Size '.(count($objects) + 1)." /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF\n";

        return $out;
    }
}
