<?php

namespace App\Services;

use Anthropic\Client;
use Anthropic\Core\Exceptions\APIConnectionException;
use Anthropic\Core\Exceptions\APIStatusException;
use Anthropic\Core\Exceptions\AuthenticationException;
use Anthropic\Core\Exceptions\RateLimitException;
use Illuminate\Http\UploadedFile;

/**
 * Lê um documento (PDF ou foto) com o Claude e devolve os valores dos campos
 * de uma etapa para pré-preencher o formulário. Não grava nada: o cliente
 * confere os campos e envia a etapa normalmente.
 *
 * - O schema da resposta é montado a partir dos campos da etapa (config/processes.php),
 *   com saída estruturada (JSON garantido pelo schema).
 * - Campos que o documento não mostra voltam vazios e são descartados.
 * - Datas são aceitas só em AAAA-MM-DD; campos de lista, só com uma das opções.
 */
class DocumentAutofill
{
    /** Tipos de arquivo aceitos e como cada um vai para a API. */
    private const MEDIA = [
        'application/pdf' => 'document',
        'image/jpeg' => 'image',
        'image/png' => 'image',
    ];

    /**
     * @param  array<string,mixed>  $step  definição da etapa (com 'fields')
     * @return array<string,string> chave do campo => valor encontrado
     *
     * @throws DocumentAutofillException mensagem pronta para mostrar ao usuário
     */
    public function extract(array $step, UploadedFile $file): array
    {
        $apiKey = (string) config('services.anthropic.key');
        if ($apiKey === '') {
            throw new DocumentAutofillException('A análise de documentos com IA não está configurada no servidor.', 503);
        }

        $mime = $file->getMimeType();
        if (! isset(self::MEDIA[$mime])) {
            throw new DocumentAutofillException('Formato não aceito. Envie um PDF, JPG ou PNG.', 422);
        }

        $fields = collect($step['fields'] ?? [])->keyBy('key');
        $data = base64_encode((string) file_get_contents($file->getRealPath()));

        $source = self::MEDIA[$mime] === 'document'
            ? ['type' => 'document', 'source' => ['type' => 'base64', 'mediaType' => 'application/pdf', 'data' => $data]]
            : ['type' => 'image', 'source' => ['type' => 'base64', 'mediaType' => $mime, 'data' => $data]];

        $client = new Client(apiKey: $apiKey);

        try {
            $message = $client->messages->create(
                model: (string) config('visaone.document_ai.model'),
                maxTokens: 16000,
                system: $this->systemPrompt(),
                outputConfig: [
                    'effort' => 'low',
                    'format' => ['type' => 'json_schema', 'schema' => $this->schema($fields->all())],
                ],
                messages: [[
                    'role' => 'user',
                    'content' => [
                        $source,
                        ['type' => 'text', 'text' => 'Extraia deste documento os dados para o formulário "'.($step['title'] ?? '').'".'],
                    ],
                ]],
            );
        } catch (AuthenticationException) {
            throw new DocumentAutofillException('A chave da API de IA é inválida. Verifique a configuração do servidor.', 503);
        } catch (RateLimitException) {
            throw new DocumentAutofillException('Muitas análises ao mesmo tempo. Tente de novo em alguns segundos.', 429);
        } catch (APIStatusException $e) {
            report($e);
            throw new DocumentAutofillException('Não foi possível analisar o documento agora. Tente novamente.', 502);
        } catch (APIConnectionException $e) {
            report($e);
            throw new DocumentAutofillException('Não foi possível falar com o serviço de IA. Tente novamente.', 502);
        }

        if ($message->stopReason === 'refusal') {
            throw new DocumentAutofillException('O documento não pôde ser analisado. Preencha os campos manualmente.', 422);
        }

        $json = null;
        foreach ($message->content as $block) {
            if ($block->type === 'text') {
                $json = json_decode($block->text, true);
                break;
            }
        }
        if (! is_array($json)) {
            throw new DocumentAutofillException('Não foi possível ler os dados do documento. Tente outro arquivo.', 422);
        }

        return $this->clean($json, $fields->all());
    }

    private function systemPrompt(): string
    {
        return <<<'TXT'
        Você lê documentos pessoais do Brasil, Argentina, Colômbia e Venezuela (passaporte, RG, CNH, CPF, DNI,
        cédula, certidões, comprovantes de endereço)
        e extrai dados para pré-preencher um formulário de processo de imigração (cidadania ou visto). O cliente vai conferir
        tudo antes de enviar.

        Regras:
        - Copie os valores exatamente como aparecem no documento (nomes completos, números com a pontuação do documento).
        - Se um campo não aparece no documento, devolva string vazia "". Nunca invente nem deduza valores.
        - Datas sempre no formato AAAA-MM-DD.
        - Campos com opções: use exatamente uma das opções listadas na descrição do campo, ou "" se o documento não indicar.
        - Estado do Brasil (UF): sigla de duas letras (ex.: SP).
        TXT;
    }

    /**
     * Schema da saída: um texto por campo da etapa, todos obrigatórios ("" quando ausente).
     *
     * @param  array<string,array<string,mixed>>  $fields
     * @return array<string,mixed>
     */
    private function schema(array $fields): array
    {
        $properties = [];
        foreach ($fields as $key => $field) {
            $description = $field['label'] ?? $key;
            if (($field['type'] ?? '') === 'date') {
                $description .= ' (AAAA-MM-DD)';
            }
            if (! empty($field['options'])) {
                $description .= ' — opções: '.implode(' | ', $field['options']);
            }
            $properties[$key] = ['type' => 'string', 'description' => $description];
        }

        return [
            'type' => 'object',
            'properties' => $properties,
            'required' => array_keys($properties),
            'additionalProperties' => false,
        ];
    }

    /**
     * Mantém só valores válidos para cada tipo de campo.
     *
     * @param  array<string,mixed>  $json
     * @param  array<string,array<string,mixed>>  $fields
     * @return array<string,string>
     */
    private function clean(array $json, array $fields): array
    {
        $out = [];
        foreach ($fields as $key => $field) {
            $value = trim((string) ($json[$key] ?? ''));
            if ($value === '') {
                continue;
            }
            $type = $field['type'] ?? 'text';
            if ($type === 'date' && ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
                continue;
            }
            if ($type === 'select' && ! in_array($value, $field['options'] ?? [], true)) {
                continue;
            }
            $out[$key] = mb_substr($value, 0, 255);
        }

        return $out;
    }
}
