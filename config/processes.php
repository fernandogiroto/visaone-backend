<?php

/*
|--------------------------------------------------------------------------
| Catálogo de processos de imigração
|--------------------------------------------------------------------------
|
| Cada processo (visa_type) é composto por etapas em ordem. Cada etapa tem
| campos (inputs) que o cliente preenche e documentos que ele envia.
|
| Tipos de campo suportados (frontend renderiza automaticamente):
|   text | email | phone | date | number | textarea | select | boolean
|
| Tipos de documento: sempre enviados como arquivo (pdf, jpg, png).
|
| ATENÇÃO: requisitos legais mudam. Antes de produção, validar com o
| IRN (irn.justica.gov.pt) ou com um advogado/consultor registado.
|
*/

return [

    'visa_types' => [
        'trabalho' => ['label' => 'Visto de Trabalho', 'enabled' => false],
        'residencia' => ['label' => 'Visto de Residência', 'enabled' => false],
        'dupla_cidadania' => ['label' => 'Dupla Cidadania Portuguesa', 'enabled' => true],
        'es_study' => ['label' => 'Estudos na Espanha', 'enabled' => true],
    ],

    'countries' => [
        ['code' => 'BR', 'label' => 'Brasil', 'enabled' => true],
        ['code' => 'PT', 'label' => 'Portugal', 'enabled' => true],
        ['code' => 'ES', 'label' => 'Espanha', 'enabled' => true],
        ['code' => 'IT', 'label' => 'Itália', 'enabled' => false],
        ['code' => 'IE', 'label' => 'Irlanda', 'enabled' => false],
        ['code' => 'AR', 'label' => 'Argentina', 'enabled' => true],
        ['code' => 'CO', 'label' => 'Colômbia', 'enabled' => true],
        ['code' => 'VE', 'label' => 'Venezuela', 'enabled' => true],
        ['code' => 'US', 'label' => 'Estados Unidos', 'enabled' => false],
        ['code' => 'MX', 'label' => 'México', 'enabled' => false],
    ],

    /*
    |--------------------------------------------------------------------------
    | Processo: Dupla cidadania portuguesa (cliente brasileiro)
    |--------------------------------------------------------------------------
    */
    'dupla_cidadania' => [

        'origin_countries' => ['BR'],
        'destination_countries' => ['PT'],

        'steps' => [

            [
                'key' => 'dados_pessoais',
                'document_groups' => [
                    ['label' => 'Identidade', 'documents' => ['passport_copy', 'rg_copy', 'cpf_copy']],
                    ['label' => 'Comprovante de endereço', 'documents' => ['proof_address']],
                ],
                'groups' => [
                    ['label' => 'Dados pessoais', 'fields' => ['full_name', 'birth_date', 'gender', 'marital_status', 'birth_city', 'birth_state', 'father_name', 'mother_name', 'cpf', 'rg_number', 'passport_number', 'passport_expiry']],
                    ['label' => 'Contato e endereço', 'fields' => ['phone', 'address_city', 'address_street', 'address_state', 'address_zip']],
                ],
                'title' => 'Dados pessoais',
                'description' => 'Informe seus dados como constam nos documentos oficiais (passaporte e certidão de nascimento).',
                'fields' => [
                    ['key' => 'full_name', 'label' => 'Nome completo', 'type' => 'text', 'required' => true],
                    ['key' => 'birth_date', 'label' => 'Data de nascimento', 'type' => 'date', 'required' => true],
                    ['key' => 'birth_city', 'label' => 'Cidade de nascimento', 'type' => 'text', 'required' => true],
                    ['key' => 'birth_state', 'label' => 'Estado de nascimento (UF)', 'type' => 'text', 'required' => true],
                    ['key' => 'gender', 'label' => 'Sexo', 'type' => 'select', 'required' => true, 'options' => ['Masculino', 'Feminino', 'Outro']],
                    ['key' => 'marital_status', 'label' => 'Estado civil', 'type' => 'select', 'required' => true, 'options' => ['Solteiro(a)', 'Casado(a)', 'União estável', 'Divorciado(a)', 'Viúvo(a)']],
                    ['key' => 'father_name', 'label' => 'Nome completo do pai', 'type' => 'text', 'required' => true],
                    ['key' => 'mother_name', 'label' => 'Nome completo da mãe', 'type' => 'text', 'required' => true],
                    ['key' => 'cpf', 'label' => 'CPF', 'type' => 'text', 'required' => true],
                    ['key' => 'rg_number', 'label' => 'RG (número)', 'type' => 'text', 'required' => false],
                    ['key' => 'passport_number', 'label' => 'Número do passaporte brasileiro', 'type' => 'text', 'required' => true],
                    ['key' => 'passport_expiry', 'label' => 'Validade do passaporte', 'type' => 'date', 'required' => true],
                    ['key' => 'phone', 'label' => 'Telefone / WhatsApp', 'type' => 'phone', 'required' => true],
                    ['key' => 'address_street', 'label' => 'Endereço (rua, número, complemento)', 'type' => 'text', 'required' => true],
                    ['key' => 'address_city', 'label' => 'Cidade de residência', 'type' => 'text', 'required' => true],
                    ['key' => 'address_state', 'label' => 'Estado (UF)', 'type' => 'text', 'required' => true],
                    ['key' => 'address_zip', 'label' => 'CEP', 'type' => 'text', 'required' => true],
                ],
                'documents' => [
                    ['key' => 'passport_copy', 'label' => 'Cópia do passaporte (todas as páginas com dados)', 'required' => true],
                    ['key' => 'rg_copy', 'label' => 'Cópia do RG ou CNH', 'required' => true],
                    ['key' => 'cpf_copy', 'label' => 'Cópia do CPF', 'required' => true],
                    ['key' => 'proof_address', 'label' => 'Comprovante de endereço no Brasil', 'required' => true],
                ],
            ],

            [
                'key' => 'vinculo_portugal',
                'document_groups' => [
                    ['label' => 'Ascendente português', 'documents' => ['ancestor_birth_certificate', 'ancestor_nationality_proof']],
                    ['label' => 'Residência e casamento', 'documents' => ['residence_permit_copy', 'marriage_certificate_pt']],
                ],
                'groups' => [
                    ['label' => 'Via de acesso', 'fields' => ['route', 'has_portuguese_ancestor', 'ancestor_relation', 'ancestor_full_name', 'ancestor_birth_date', 'ancestor_birth_place', 'ancestor_never_renounced']],
                    ['label' => 'Residência e vínculo', 'fields' => ['legal_residence_years', 'residence_permit_number', 'spouse_name']],
                ],
                'title' => 'Vínculo com Portugal',
                'description' => 'Informe por qual via você pretende obter a nacionalidade. Se tiver ascendente português, a via de descendência costuma ser a mais rápida; caso contrário, a via é a naturalização por residência legal.',
                'fields' => [
                    ['key' => 'route', 'label' => 'Via de acesso', 'type' => 'select', 'required' => true, 'options' => ['Descendência (pai, mãe ou avós portugueses)', 'Naturalização por residência legal', 'Casamento ou união de facto com português']],
                    ['key' => 'has_portuguese_ancestor', 'label' => 'Tem pai, mãe, avô ou avó nascido(a) em Portugal?', 'type' => 'boolean', 'required' => true],
                    ['key' => 'ancestor_relation', 'label' => 'Parentesco do ascendente português', 'type' => 'select', 'required' => false, 'options' => ['Pai', 'Mãe', 'Avô paterno', 'Avó paterna', 'Avô materno', 'Avó materna', 'Bisavô / bisavó']],
                    ['key' => 'ancestor_full_name', 'label' => 'Nome completo do ascendente', 'type' => 'text', 'required' => false],
                    ['key' => 'ancestor_birth_date', 'label' => 'Data de nascimento do ascendente', 'type' => 'date', 'required' => false],
                    ['key' => 'ancestor_birth_place', 'label' => 'Local de nascimento do ascendente (concelho/freguesia)', 'type' => 'text', 'required' => false],
                    ['key' => 'ancestor_never_renounced', 'label' => 'O ascendente nunca renunciou à nacionalidade portuguesa?', 'type' => 'boolean', 'required' => false],
                    ['key' => 'legal_residence_years', 'label' => 'Anos de residência legal em Portugal (somados)', 'type' => 'number', 'required' => false],
                    ['key' => 'residence_permit_number', 'label' => 'Número do título de residência (se houver)', 'type' => 'text', 'required' => false],
                    ['key' => 'spouse_name', 'label' => 'Nome do cônjuge/companheiro(a) português(a)', 'type' => 'text', 'required' => false],
                ],
                'documents' => [
                    ['key' => 'ancestor_birth_certificate', 'label' => 'Certidão de nascimento do ascendente português', 'required' => false],
                    ['key' => 'ancestor_nationality_proof', 'label' => 'Certidão de nacionalidade / assento de nascimento do ascendente', 'required' => false],
                    ['key' => 'residence_permit_copy', 'label' => 'Cópia do título de residência em Portugal', 'required' => false],
                    ['key' => 'marriage_certificate_pt', 'label' => 'Certidão de casamento (se aplicável)', 'required' => false],
                ],
            ],

            [
                'key' => 'documentos_civis',
                'document_groups' => [
                    ['label' => 'Certidões de nascimento e casamento', 'documents' => ['birth_certificate', 'marriage_certificate', 'name_change_proof']],
                    ['label' => 'Antecedentes criminais', 'documents' => ['criminal_record']],
                ],
                'groups' => [
                    ['label' => 'Certidões e antecedentes', 'fields' => ['birth_certificate_date', 'birth_certificate_apostilled', 'criminal_record_date', 'criminal_record_apostilled', 'has_criminal_record']],
                    ['label' => 'Observações', 'fields' => ['civil_notes']],
                ],
                'title' => 'Certidões',
                'description' => 'Certidões brasileiras devem ser emitidas recentemente e, normalmente, apostiladas (Haia). Confirme com o agente o prazo de validade vigente.',
                'fields' => [
                    ['key' => 'birth_certificate_apostilled', 'label' => 'A certidão de nascimento é atual e está apostilada?', 'type' => 'boolean', 'required' => true],
                    ['key' => 'birth_certificate_date', 'label' => 'Data de emissão da certidão de nascimento', 'type' => 'date', 'required' => true],
                    ['key' => 'criminal_record_date', 'label' => 'Data de emissão do antecedente criminal brasileiro', 'type' => 'date', 'required' => true],
                    ['key' => 'criminal_record_apostilled', 'label' => 'O antecedente criminal brasileiro está apostilado?', 'type' => 'boolean', 'required' => true],
                    ['key' => 'has_criminal_record', 'label' => 'Você possui algum processo criminal ativo ou condenação?', 'type' => 'boolean', 'required' => true],
                    ['key' => 'civil_notes', 'label' => 'Observações sobre certidões (ex.: nome alterado, divórcio)', 'type' => 'textarea', 'required' => false],
                ],
                'documents' => [
                    ['key' => 'birth_certificate', 'label' => 'Certidão de nascimento (apostilada)', 'required' => true],
                    ['key' => 'marriage_certificate', 'label' => 'Certidão de casamento ou de divórcio (se aplicável)', 'required' => false],
                    ['key' => 'criminal_record', 'label' => 'Certidão de antecedentes criminais brasileira (apostilada)', 'required' => true],
                    ['key' => 'name_change_proof', 'label' => 'Documento de alteração de nome (se aplicável)', 'required' => false],
                ],
            ],

            [
                'key' => 'lingua_cultura',
                'document_groups' => [
                    ['label' => 'Língua portuguesa', 'documents' => ['language_certificate']],
                    ['label' => 'Teste de cultura', 'documents' => ['culture_test_proof']],
                ],
                'groups' => [
                    ['label' => 'Língua portuguesa', 'fields' => ['language_proof', 'language_certificate_number', 'language_certificate_date']],
                    ['label' => 'Teste de cultura', 'fields' => ['culture_test_status', 'culture_test_date']],
                ],
                'title' => 'Língua e teste de cultura',
                'description' => 'Informe se possui comprovação de língua portuguesa ou dispensa, e o estado do teste de cultura e valores democráticos exigido pela lei nova.',
                'fields' => [
                    ['key' => 'language_proof', 'label' => 'Comprovação de língua portuguesa', 'type' => 'select', 'required' => true, 'options' => ['Dispensa (nacional de país de língua oficial portuguesa — confirmar)', 'Certificado CIPLE/DEPLE', 'Outro certificado oficial', 'Ainda não tenho']],
                    ['key' => 'language_certificate_number', 'label' => 'Número do certificado de língua (se houver)', 'type' => 'text', 'required' => false],
                    ['key' => 'language_certificate_date', 'label' => 'Data do certificado de língua', 'type' => 'date', 'required' => false],
                    ['key' => 'culture_test_status', 'label' => 'Situação do teste de cultura', 'type' => 'select', 'required' => true, 'options' => ['Ainda não agendei', 'Agendado', 'Realizado e aprovado']],
                    ['key' => 'culture_test_date', 'label' => 'Data do teste de cultura (se agendado/realizado)', 'type' => 'date', 'required' => false],
                ],
                'documents' => [
                    ['key' => 'language_certificate', 'label' => 'Certificado de língua portuguesa (se houver)', 'required' => false],
                    ['key' => 'culture_test_proof', 'label' => 'Comprovativo do teste de cultura (se realizado)', 'required' => false],
                ],
            ],

            [
                'key' => 'subsistencia_nif',
                'document_groups' => [
                    ['label' => 'Renda', 'documents' => ['bank_statement', 'income_proof']],
                    ['label' => 'Taxa e NIF', 'documents' => ['fee_receipt', 'nif_proof']],
                ],
                'groups' => [
                    ['label' => 'NIF e renda', 'fields' => ['nif_pt', 'income_source', 'monthly_income_brl']],
                    ['label' => 'Taxa do processo', 'fields' => ['fee_paid', 'fee_payment_date']],
                ],
                'title' => 'Subsistência, NIF e taxas',
                'description' => 'Comprove meios de subsistência e informe o NIF português (pode ser obtido por representante fiscal).',
                'fields' => [
                    ['key' => 'nif_pt', 'label' => 'NIF português (se já tiver)', 'type' => 'text', 'required' => false],
                    ['key' => 'income_source', 'label' => 'Principal fonte de renda', 'type' => 'select', 'required' => true, 'options' => ['Emprego (CLT)', 'Empresa própria / PJ', 'Aposentadoria / pensão', 'Renda de investimentos', 'Outra']],
                    ['key' => 'monthly_income_brl', 'label' => 'Renda mensal média (R$)', 'type' => 'number', 'required' => true],
                    ['key' => 'fee_paid', 'label' => 'Já pagou a taxa do processo?', 'type' => 'boolean', 'required' => true],
                    ['key' => 'fee_payment_date', 'label' => 'Data do pagamento da taxa', 'type' => 'date', 'required' => false],
                ],
                'documents' => [
                    ['key' => 'bank_statement', 'label' => 'Extratos bancários (últimos 3 meses)', 'required' => true],
                    ['key' => 'income_proof', 'label' => 'Comprovante de renda (IR, holerite ou declaração)', 'required' => true],
                    ['key' => 'fee_receipt', 'label' => 'Comprovativo de pagamento da taxa', 'required' => false],
                    ['key' => 'nif_proof', 'label' => 'Comprovativo do NIF português', 'required' => false],
                ],
            ],

            [
                'key' => 'revisao_final',
                'groups' => [
                    ['label' => 'Declaração', 'fields' => ['truthfulness_declaration']],
                    ['label' => 'Assinatura', 'fields' => ['signature_name']],
                    ['label' => 'Observações', 'fields' => ['observations']],
                ],
                'title' => 'Entrega do Documento',
                'description' => 'Revise suas respostas e confirme a declaração de veracidade. Depois da aprovação, quando receber o documento em mãos, confirme o recebimento aqui para concluir o processo.',
                'fields' => [
                    ['key' => 'observations', 'label' => 'Observações para o agente', 'type' => 'textarea', 'required' => false],
                    ['key' => 'truthfulness_declaration', 'label' => 'Declaro que todas as informações são verdadeiras', 'type' => 'boolean', 'required' => true],
                    ['key' => 'signature_name', 'label' => 'Assinatura (digite seu nome completo)', 'type' => 'text', 'required' => true],
                ],
                'documents' => [],
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Processo: visto de estudos na Espanha (mais de 90 dias)
    |--------------------------------------------------------------------------
    | Fonte: página oficial do consulado da Espanha em São Paulo, lida em 2026-12-12.
    | As páginas de Bogotá, Buenos Aires e Caracas não abriram: confirmar com cada consulado.
    | O valor do IPREM (600 € por mês) vem de fonte não oficial: ver config/visas.php.
    |
    | required_when: obrigatório só naquela situação (ver ProcessCatalog::conditions):
    |   minor            estudante com menos de 18 anos
    |   long_stay        estadia de mais de 180 dias
    |   long_stay_adult  as duas coisas: mais de 180 dias e 18 anos ou mais
    | by_origin: rótulo ou ajuda diferente para cada país de origem.
    */
    'es_study' => [

        'layout' => 'study',
        'origin_countries' => ['BR', 'AR', 'CO', 'VE'],
        'destination_countries' => ['ES'],

        // números usados no resumo do estudante (frontend: useStudyVisa.js)
        'rules' => [
            'min_stay_days' => 90,
            'long_stay_days' => 180,
            'monthly_means' => 600,
            'first_relative_rate' => 0.75,
            'other_relative_rate' => 0.5,
            'passport_max_age_years' => 10,
            'visa_fee' => 80,
            'decision_months' => 1,
            'collect_months' => 2,
            'residence_card_months' => 1,
        ],

        'steps' => [

            [
                'key' => 'dados_pessoais',
                'title' => 'Dados pessoais',
                'description' => 'Informe os dados do estudante como estão no passaporte. O consulado só recebe pedidos de quem mora na região que ele atende.',
                'groups' => [
                    ['label' => 'Dados pessoais', 'fields' => ['full_name', 'birth_date', 'gender', 'marital_status', 'birth_city', 'nationality', 'father_name', 'mother_name', 'national_id']],
                    ['label' => 'Passaporte', 'fields' => ['passport_number', 'passport_issue_date', 'passport_expiry']],
                    ['label' => 'Contato e endereço', 'fields' => ['phone', 'address_city', 'address_street', 'address_state', 'address_zip']],
                    ['label' => 'Responsável (só para menores de 18 anos)', 'fields' => ['guardian_name', 'guardian_phone']],
                ],
                'document_groups' => [
                    ['label' => 'Identidade', 'documents' => ['passport_copy', 'national_id_copy', 'proof_address']],
                    ['label' => 'Menores de 18 anos', 'documents' => ['guardian_authorization', 'guardian_id', 'kinship_proof']],
                ],
                'fields' => [
                    ['key' => 'full_name', 'label' => 'Nome completo', 'type' => 'text', 'required' => true],
                    ['key' => 'birth_date', 'label' => 'Data de nascimento', 'type' => 'date', 'required' => true],
                    ['key' => 'gender', 'label' => 'Sexo', 'type' => 'select', 'required' => true, 'options' => ['Masculino', 'Feminino', 'Outro']],
                    ['key' => 'marital_status', 'label' => 'Estado civil', 'type' => 'select', 'required' => true, 'options' => ['Solteiro(a)', 'Casado(a)', 'União estável', 'Divorciado(a)', 'Viúvo(a)']],
                    ['key' => 'birth_city', 'label' => 'Cidade e país de nascimento', 'type' => 'text', 'required' => true],
                    ['key' => 'nationality', 'label' => 'Nacionalidade', 'type' => 'text', 'required' => true],
                    ['key' => 'father_name', 'label' => 'Nome completo do pai', 'type' => 'text', 'required' => false],
                    ['key' => 'mother_name', 'label' => 'Nome completo da mãe', 'type' => 'text', 'required' => false],
                    ['key' => 'national_id', 'label' => 'Documento de identidade nacional (número)', 'type' => 'text', 'required' => true, 'by_origin' => [
                        'BR' => ['label' => 'CPF'],
                        'AR' => ['label' => 'DNI'],
                        'CO' => ['label' => 'Cédula de ciudadanía'],
                        'VE' => ['label' => 'Cédula de identidad'],
                    ]],
                    ['key' => 'passport_number', 'label' => 'Número do passaporte', 'type' => 'text', 'required' => true],
                    ['key' => 'passport_issue_date', 'label' => 'Data de emissão do passaporte', 'type' => 'date', 'required' => true, 'help' => 'O consulado não aceita passaporte emitido há mais de 10 anos.'],
                    ['key' => 'passport_expiry', 'label' => 'Validade do passaporte', 'type' => 'date', 'required' => true, 'help' => 'Precisa valer durante toda a estadia.'],
                    ['key' => 'phone', 'label' => 'Telefone / WhatsApp', 'type' => 'phone', 'required' => true],
                    ['key' => 'address_street', 'label' => 'Endereço (rua, número, complemento)', 'type' => 'text', 'required' => true],
                    ['key' => 'address_city', 'label' => 'Cidade de residência', 'type' => 'text', 'required' => true],
                    ['key' => 'address_state', 'label' => 'Estado ou província', 'type' => 'text', 'required' => true, 'by_origin' => [
                        'BR' => ['label' => 'Estado'],
                        'AR' => ['label' => 'Província'],
                        'CO' => ['label' => 'Departamento'],
                        'VE' => ['label' => 'Estado'],
                    ]],
                    ['key' => 'address_zip', 'label' => 'Código postal', 'type' => 'text', 'required' => false, 'by_origin' => ['BR' => ['label' => 'CEP']]],
                    ['key' => 'guardian_name', 'label' => 'Nome completo do pai, mãe ou responsável', 'type' => 'text', 'required' => false, 'required_when' => 'minor'],
                    ['key' => 'guardian_phone', 'label' => 'Telefone do responsável', 'type' => 'phone', 'required' => false, 'required_when' => 'minor'],
                ],
                'documents' => [
                    ['key' => 'passport_copy', 'label' => 'Cópia do passaporte (páginas com dados)', 'required' => true, 'help' => 'O passaporte precisa ter duas páginas em branco.'],
                    ['key' => 'national_id_copy', 'label' => 'Cópia do documento de identidade nacional', 'required' => true, 'by_origin' => [
                        'BR' => ['label' => 'Cópia do RG ou CNH'],
                        'AR' => ['label' => 'Cópia do DNI'],
                        'CO' => ['label' => 'Cópia da cédula de ciudadanía'],
                        'VE' => ['label' => 'Cópia da cédula de identidad'],
                    ]],
                    ['key' => 'proof_address', 'label' => 'Comprovante de residência', 'required' => true, 'help' => 'Prova que você mora (ou estuda presencialmente) na região atendida pelo consulado.'],
                    ['key' => 'guardian_authorization', 'label' => 'Autorização dos pais em cartório', 'required' => false, 'required_when' => 'minor', 'help' => 'Só para menores de 18: autoriza a viagem e diz quem é o responsável na Espanha. Com apostila.'],
                    ['key' => 'guardian_id', 'label' => 'Documento do pai, mãe ou responsável', 'required' => false, 'required_when' => 'minor', 'help' => 'Só para menores de 18.'],
                    ['key' => 'kinship_proof', 'label' => 'Prova de parentesco', 'required' => false, 'required_when' => 'minor', 'help' => 'Só para menores de 18: certidão de nascimento, com apostila.'],
                ],
            ],

            [
                'key' => 'curso_espanha',
                'title' => 'Curso na Espanha',
                'description' => 'Conte o que você vai estudar e quando. As datas da estadia definem quanto dinheiro comprovar e quais documentos o consulado pede.',
                'groups' => [
                    ['label' => 'Curso', 'fields' => ['course_type', 'course_name', 'school_name', 'school_city', 'full_time', 'course_start', 'course_end']],
                    ['label' => 'Estadia na Espanha', 'fields' => ['stay_start', 'stay_end', 'address_spain']],
                ],
                'fields' => [
                    ['key' => 'course_type', 'label' => 'Tipo de atividade', 'type' => 'select', 'required' => true, 'options' => ['Graduação', 'Mestrado ou pós-graduação', 'Doutorado', 'Formação profissional', 'Curso de idioma', 'Intercâmbio', 'Estágio não remunerado', 'Voluntariado', 'Au pair', 'Auxiliar de conversação', 'Outro']],
                    ['key' => 'course_name', 'label' => 'Nome do curso ou programa', 'type' => 'text', 'required' => true],
                    ['key' => 'school_name', 'label' => 'Instituição de ensino', 'type' => 'text', 'required' => true, 'help' => 'Precisa ser um centro autorizado na Espanha.'],
                    ['key' => 'school_city', 'label' => 'Cidade na Espanha', 'type' => 'text', 'required' => true],
                    ['key' => 'full_time', 'label' => 'O curso é em tempo integral?', 'type' => 'boolean', 'required' => true],
                    ['key' => 'course_start', 'label' => 'Início do curso', 'type' => 'date', 'required' => true],
                    ['key' => 'course_end', 'label' => 'Fim do curso', 'type' => 'date', 'required' => true],
                    ['key' => 'stay_start', 'label' => 'Chegada prevista à Espanha', 'type' => 'date', 'required' => true],
                    ['key' => 'stay_end', 'label' => 'Fim previsto da estadia', 'type' => 'date', 'required' => true],
                    ['key' => 'address_spain', 'label' => 'Endereço na Espanha (se já tiver)', 'type' => 'text', 'required' => false],
                ],
                'documents' => [
                    ['key' => 'admission_letter', 'label' => 'Carta de admissão ou matrícula', 'required' => true, 'help' => 'No estágio ou voluntariado, o convênio assinado com a organização.'],
                    ['key' => 'program_commitment', 'label' => 'Compromisso do organizador e prova de acolhida', 'required' => false, 'help' => 'Só para programas de mobilidade de alunos.'],
                ],
            ],

            [
                'key' => 'meios_financeiros',
                'title' => 'Dinheiro para a estadia',
                'description' => 'Prove que há dinheiro para a estadia e para a volta. A referência é o IPREM por mês, mais 75% pelo primeiro familiar e 50% por cada um dos outros.',
                'groups' => [
                    ['label' => 'Recursos', 'fields' => ['funding_source', 'available_amount_eur', 'sponsor_name']],
                    ['label' => 'Família e hospedagem', 'fields' => ['family_members', 'prepaid_accommodation_eur']],
                ],
                'fields' => [
                    ['key' => 'funding_source', 'label' => 'Quem vai pagar a estadia?', 'type' => 'select', 'required' => true, 'options' => ['Recursos próprios', 'Pais ou responsáveis', 'Bolsa de estudos', 'Outra pessoa ou organização']],
                    ['key' => 'available_amount_eur', 'label' => 'Valor total que você consegue comprovar (€)', 'type' => 'number', 'required' => true],
                    ['key' => 'sponsor_name', 'label' => 'Nome de quem paga (se não for você)', 'type' => 'text', 'required' => false],
                    ['key' => 'family_members', 'label' => 'Quantos familiares vão com você?', 'type' => 'number', 'required' => true, 'help' => 'Cônjuge ou companheiro(a) e filhos menores. Cada um faz o próprio pedido de visto. Se for só você, coloque 0.'],
                    ['key' => 'prepaid_accommodation_eur', 'label' => 'Hospedagem já paga para toda a estadia (€)', 'type' => 'number', 'required' => false, 'help' => 'Se a hospedagem de toda a estadia já está paga, esse valor é descontado.'],
                ],
                'documents' => [
                    ['key' => 'funds_proof', 'label' => 'Prova de dinheiro (extratos, bolsa ou renda)', 'required' => true, 'help' => 'Documento emitido fora da Espanha precisa de apostila.'],
                    ['key' => 'sponsor_commitment', 'label' => 'Declaração de quem vai pagar (se não for você)', 'required' => false],
                    ['key' => 'accommodation_proof', 'label' => 'Comprovante da hospedagem paga (se houver)', 'required' => false],
                ],
            ],

            [
                'key' => 'seguro_saude',
                'title' => 'Seguro, saúde e antecedentes',
                'description' => 'O seguro é sempre obrigatório. Antecedentes criminais e atestado médico são pedidos para estadias de mais de 180 dias.',
                'groups' => [
                    ['label' => 'Seguro de saúde', 'fields' => ['insurer_name', 'policy_number', 'insurance_start', 'insurance_end']],
                    ['label' => 'Antecedentes e saúde', 'fields' => ['residence_countries', 'has_criminal_record', 'criminal_record_date', 'medical_certificate_date']],
                ],
                'fields' => [
                    ['key' => 'insurer_name', 'label' => 'Seguradora', 'type' => 'text', 'required' => true, 'help' => 'Precisa ser autorizada a operar na Espanha.'],
                    ['key' => 'policy_number', 'label' => 'Número da apólice', 'type' => 'text', 'required' => false],
                    ['key' => 'insurance_start', 'label' => 'Início da cobertura', 'type' => 'date', 'required' => true],
                    ['key' => 'insurance_end', 'label' => 'Fim da cobertura', 'type' => 'date', 'required' => true],
                    ['key' => 'residence_countries', 'label' => 'Países onde morou nos últimos 5 anos', 'type' => 'text', 'required' => false, 'required_when' => 'long_stay_adult', 'help' => 'É preciso um certificado de antecedentes de cada um deles.'],
                    ['key' => 'has_criminal_record', 'label' => 'Tem condenação ou processo criminal?', 'type' => 'boolean', 'required' => false, 'required_when' => 'long_stay_adult'],
                    ['key' => 'criminal_record_date', 'label' => 'Emissão dos antecedentes criminais', 'type' => 'date', 'required' => false, 'required_when' => 'long_stay_adult'],
                    ['key' => 'medical_certificate_date', 'label' => 'Emissão do atestado médico', 'type' => 'date', 'required' => false, 'required_when' => 'long_stay'],
                ],
                'documents' => [
                    ['key' => 'insurance_policy', 'label' => 'Apólice do seguro de saúde', 'required' => true, 'help' => 'Precisa cobrir tudo o que o sistema público espanhol cobre.'],
                    ['key' => 'criminal_record', 'label' => 'Antecedentes criminais', 'required' => false, 'required_when' => 'long_stay_adult', 'help' => 'Para mais de 180 dias, com apostila.', 'by_origin' => [
                        'BR' => ['help' => 'Para mais de 180 dias: certidão da Polícia Federal, com apostila e tradução oficial para o espanhol.'],
                        'AR' => ['help' => 'Para mais de 180 dias: certificado do Registro Nacional de Reincidencia, com apostila.'],
                        'CO' => ['help' => 'Para mais de 180 dias: certificado de antecedentes judiciales da Policía Nacional, com apostila.'],
                        'VE' => ['help' => 'Para mais de 180 dias: certificación de antecedentes penales, com apostila.'],
                    ]],
                    ['key' => 'medical_certificate', 'label' => 'Atestado médico', 'required' => false, 'required_when' => 'long_stay', 'help' => 'Para mais de 180 dias: diz que você não tem doença grave para a saúde pública, segundo o Regulamento Sanitário Internacional de 2005.'],
                    ['key' => 'liability_insurance', 'label' => 'Seguro de responsabilidade civil', 'required' => false, 'help' => 'Só para voluntariado: quem contrata é a organização.'],
                    ['key' => 'official_translations', 'label' => 'Traduções oficiais para o espanhol', 'required' => false, 'help' => 'Para documentos que não estão em espanhol.'],
                ],
            ],

            [
                'key' => 'formulario_visto',
                'title' => 'Formulário e agendamento',
                'description' => 'Preencha o formulário de visto nacional e marque a entrega no consulado. Peça com antecedência: a decisão leva até 1 mês e pode demorar mais se pedirem outros documentos.',
                'groups' => [
                    ['label' => 'Consulado', 'fields' => ['consulate_city', 'appointment_date']],
                    ['label' => 'Declaração', 'fields' => ['truthfulness_declaration', 'signature_name', 'observations']],
                ],
                'fields' => [
                    ['key' => 'consulate_city', 'label' => 'Consulado da Espanha em', 'type' => 'text', 'required' => true],
                    ['key' => 'appointment_date', 'label' => 'Data agendada no consulado', 'type' => 'date', 'required' => true],
                    ['key' => 'truthfulness_declaration', 'label' => 'Declaro que todas as informações são verdadeiras', 'type' => 'boolean', 'required' => true],
                    ['key' => 'signature_name', 'label' => 'Assinatura (digite seu nome completo)', 'type' => 'text', 'required' => true],
                    ['key' => 'observations', 'label' => 'Observações para o assessor', 'type' => 'textarea', 'required' => false],
                ],
                'documents' => [
                    ['key' => 'visa_form', 'label' => 'Formulário de visto nacional assinado', 'required' => true, 'help' => 'Todas as partes preenchidas. Para menores, quem assina é o pai, a mãe ou o representante.'],
                    ['key' => 'visa_photo', 'label' => 'Foto recente tipo passe', 'required' => true, 'help' => 'Colorida, de frente, com fundo claro.'],
                    ['key' => 'representative_proof', 'label' => 'Procuração e documento do representante', 'required' => false, 'help' => 'Só se outra pessoa for entregar o pedido por você.'],
                ],
            ],

            [
                'key' => 'entrega_consulado',
                'title' => 'Entrega no consulado',
                'description' => 'Leve os originais e as cópias no dia marcado e pague a taxa de 80 €. Depois, envie aqui o comprovante. Com o visto aprovado, você tem até 2 meses para retirar o passaporte.',
                'groups' => [
                    ['label' => 'Pedido entregue', 'fields' => ['submitted_on', 'tracking_code', 'fee_paid', 'consulate_requests']],
                ],
                'fields' => [
                    ['key' => 'submitted_on', 'label' => 'Data em que entregou o pedido', 'type' => 'date', 'required' => true],
                    ['key' => 'tracking_code', 'label' => 'Código para acompanhar o pedido', 'type' => 'text', 'required' => false, 'help' => 'Está no comprovante que o consulado entrega.'],
                    ['key' => 'fee_paid', 'label' => 'A taxa do visto foi paga?', 'type' => 'boolean', 'required' => true],
                    ['key' => 'consulate_requests', 'label' => 'O consulado pediu mais algum documento ou entrevista?', 'type' => 'textarea', 'required' => false],
                ],
                'documents' => [
                    ['key' => 'submission_receipt', 'label' => 'Comprovante de entrega do pedido', 'required' => true],
                    ['key' => 'fee_receipt', 'label' => 'Comprovante da taxa', 'required' => false],
                ],
            ],
        ],
    ],
];
