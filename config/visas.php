<?php

/*
|--------------------------------------------------------------------------
| Base de vistos: América do Sul -> Europa
|--------------------------------------------------------------------------
|
| Só vistos de longa duração (sem cidadania). É uma base de consulta: nenhum
| destes vistos pode ser contratado até ter um processo em config/processes.php.
|
| Cada visto:
|   layout      qual modelo de tela usar (study, work, remote, income, business, family)
|   status      open | quota (vagas limitadas) | suspended
|   ease        1 (mais fácil) a 5 (mais difícil). É AVALIAÇÃO NOSSA, não dado oficial.
|   work        o titular pode trabalhar? true | false | null (não confirmado)
|   income      valor mínimo exigido; null = não há valor fixo ou não foi confirmado
|   fee         taxa em euros; null = não confirmada
|   decision    prazo legal de decisão; null = não confirmado
|   origins     países aceitos; o valor sobrepõe campos só para aquela origem
|   steps       documentos por etapa; a etapa "identity" vem da origem
|   confidence  official = lido na página oficial
|               partial = parte veio de resumo de busca ou de fonte não oficial
|
| ATENÇÃO: requisitos mudam. Validar com advogado antes de vender qualquer rota.
|
*/

$euro = fn (float $amount, string $period, string $note = '') => ['amount' => $amount, 'currency' => 'EUR', 'period' => $period, 'note' => $note];
$official = fn (string $url) => ['url' => $url, 'official' => true];
$unofficial = fn (string $url) => ['url' => $url, 'official' => false];

$all = ['BR' => [], 'AR' => [], 'CO' => [], 'VE' => []];
$base = ['status' => 'open', 'work' => null, 'income' => null, 'fee' => null, 'decision' => null, 'origins' => $all, 'confidence' => 'official'];

// Portugal
$ptDocs = 'https://vistos.mne.gov.pt/pt/vistos-nacionais/documentacao-instrutoria/';
$ptSources = [$official($ptDocs.'residencia'), $official($ptDocs.'meios-de-subsistencia'), $official($ptDocs.'cplp')];
$ptMeans = ['Comprovativo de meios de subsistência (referência de 2026: 920 € por mês para o primeiro adulto)'];
$ptCommon = [
    'insurance' => ['Seguro de viagem com despesas médicas, urgência e repatriamento'],
    'clearance' => ['Certidão de antecedentes criminais apostilada'],
    'submission' => ['Formulário de visto nacional assinado', 'Duas fotos tipo passe'],
];
$pt = [
    'destination' => 'PT',
    'fee' => 110,
    'decision' => '60 dias',
    'arrival' => 'Visto válido por 4 meses e duas entradas. Nesse prazo, pedir a autorização de residência à AIMA.',
    'origins' => ['BR' => ['advantages' => [
        'Acordo CPLP: um termo de responsabilidade de quem acolhe em Portugal pode substituir a prova de meios.',
        'O PB4 pode substituir o seguro de viagem.',
    ]]] + $all,
] + $base;

// Espanha
$esPage = fn (string $page) => $official("https://www.exteriores.gob.es/Consulados/saopaulo/pt/ServiciosConsulares/Paginas/Consular/$page.aspx");
$esIprem = $unofficial('https://www.costaluzlawyers.com/resources/iprem-non-lucrative-visa-2026/');
$esInsurance = ['Seguro de saúde de seguradora autorizada na Espanha, com a mesma cobertura do sistema público'];
$esCriminal = 'Antecedentes criminais dos países onde morou nos últimos 5 anos, apostilados';
$esClearance = [$esCriminal, 'Atestado médico'];
$esSubmission = ['Formulário de visto nacional', 'Foto recente', 'Prova de residência na área do consulado'];
$es = [
    'destination' => 'ES',
    'fee' => 80,
    'arrival' => 'Pedir o Cartão de Identidade de Estrangeiro em até 1 mês da entrada na Espanha.',
] + $base;

// Itália
$itFaq = $official('https://conssanpaolo.esteri.it/it/servizi-consolari-e-visti/servizi-per-il-cittadino-straniero/visti/faqs/');
$itQuota = $official('https://www.gazzettaufficiale.it/eli/id/2025/10/15/25A05656/sg');
$itSubmission = ['Formulário de visto nacional', 'Foto 35 x 40 mm', 'Reserva de voo'];
$itReserved = ['advantages' => ['Parte de 40 vagas por ano é reservada a quem tem origem italiana até o terceiro grau.']];
$it = [
    'destination' => 'IT',
    'arrival' => 'Pedir o permesso di soggiorno em até 8 dias úteis da chegada.',
] + $base;

// Irlanda: Brasil e Argentina entram sem visto; Colômbia e Venezuela precisam dele antes de viajar
$ieEntry = $official('https://www.ireland.ie/3386/List_of_Visa_Required_Non_Visa_Required_Nationalities_-_May_2025.pdf');
$ieStudent = [$official('https://www.citizensinformation.ie/en/moving-country/moving-to-ireland/studying-in-ireland/immigration-nonEEA-students/'), $unofficial('https://gostudy.ie/blog/proof-of-funds-stamp-2-english-ireland'), $ieEntry];
$iePermit = 'https://enterprise.gov.ie/en/what-we-do/workplace-and-skills/employment-permits/permit-types/';
$ie = function (int $ease) use ($base) {
    $exempt = ['advantages' => ['Não precisa de visto para entrar: a permissão é registrada depois da chegada.']];
    $required = ['ease' => min(5, $ease + 1), 'warnings' => ['Precisa de visto de entrada aprovado antes de viajar (lista oficial de maio de 2025).']];

    return [
        'destination' => 'IE',
        'ease' => $ease,
        'arrival' => 'Registrar a permissão de imigração depois da chegada.',
        'origins' => ['BR' => $exempt, 'AR' => $exempt, 'CO' => $required, 'VE' => $required],
        'confidence' => 'partial',
    ] + $base;
};

return [

    'verified_at' => '2026-12-12',

    // os documentos de identidade mudam conforme o país de origem
    'origins' => [
        'BR' => ['label' => 'Brasil', 'identity' => ['Passaporte', 'RG ou CNH', 'CPF'], 'criminal_record' => 'Certidão de Antecedentes Criminais da Polícia Federal'],
        'AR' => ['label' => 'Argentina', 'identity' => ['Passaporte', 'DNI'], 'criminal_record' => 'Certificado de Antecedentes Penales do Registro Nacional de Reincidencia'],
        'CO' => ['label' => 'Colômbia', 'identity' => ['Passaporte', 'Cédula de ciudadanía'], 'criminal_record' => 'Certificado de antecedentes judiciales da Policía Nacional'],
        'VE' => ['label' => 'Venezuela', 'identity' => ['Passaporte', 'Cédula de identidad'], 'criminal_record' => 'Certificación de antecedentes penales'],
    ],

    'destinations' => [
        'PT' => ['label' => 'Portugal'],
        'ES' => ['label' => 'Espanha'],
        'IT' => ['label' => 'Itália'],
        'IE' => ['label' => 'Irlanda'],
    ],

    // ordem e títulos das etapas; as que não têm documento no visto não aparecem
    'steps' => [
        'identity' => 'Identidade',
        'purpose' => 'Motivo da viagem',
        'means' => 'Dinheiro e renda',
        'insurance' => 'Seguro',
        'clearance' => 'Antecedentes e saúde',
        'submission' => 'Pedido do visto',
    ],

    'visas' => [

        /* ---------------- Portugal ---------------- */

        'pt_study' => [
            'layout' => 'study', 'label' => 'Estudo no ensino superior', 'ease' => 1,
            'audience' => 'Quem foi aceito em licenciatura, mestrado ou doutorado em Portugal.',
            'advantages' => ['Quem foi admitido no ensino superior fica dispensado da prova de meios e do seguro.'],
            'origins' => $all,
            'steps' => [
                'purpose' => ['Carta de admissão ou aceitação da instituição'],
                'clearance' => $ptCommon['clearance'],
                'submission' => $ptCommon['submission'],
            ],
            'sources' => $ptSources,
        ] + $pt,

        'pt_income' => [
            'layout' => 'income', 'label' => 'Aposentados e renda própria (D7)', 'ease' => 2,
            'audience' => 'Aposentados e quem vive de aluguéis, investimentos ou propriedade intelectual.',
            'income' => $euro(920, 'month', 'Salário mínimo português de 2026, referência para o primeiro adulto. Outros adultos: +50%. Filhos: +30%.'),
            'steps' => [
                'purpose' => ['Comprovativo da aposentadoria ou da origem da renda'],
                'means' => ['Comprovativo do valor da renda e de que ela está disponível em Portugal'],
            ] + $ptCommon,
            'sources' => $ptSources,
        ] + $pt,

        'pt_remote' => [
            'layout' => 'remote', 'label' => 'Trabalho remoto / nômade digital (D8)', 'ease' => 3, 'work' => true,
            'audience' => 'Quem trabalha à distância para empresas ou clientes de fora de Portugal.',
            'income' => $euro(3680, 'month', 'Média dos últimos 3 meses de 4 salários mínimos (4 x 920 €).'),
            'steps' => [
                'purpose' => ['Contrato de trabalho, declaração do empregador ou contratos com clientes', 'Comprovativo de residência fiscal'],
                'means' => ['Comprovativos da renda média dos últimos 3 meses'],
            ] + $ptCommon,
            'sources' => $ptSources,
        ] + $pt,

        'pt_work' => [
            'layout' => 'work', 'label' => 'Trabalho com contrato (D1)', 'ease' => 3, 'work' => true,
            'audience' => 'Quem já tem contrato ou promessa de contrato com empresa em Portugal.',
            'steps' => [
                'purpose' => ['Contrato, promessa de contrato ou manifestação de interesse do empregador', 'Habilitação profissional, se a profissão for regulamentada'],
                'means' => $ptMeans,
            ] + $ptCommon,
            'sources' => $ptSources,
        ] + $pt,

        'pt_skilled' => [
            'layout' => 'work', 'label' => 'Atividade altamente qualificada (D3)', 'ease' => 3, 'work' => true,
            'audience' => 'Profissionais qualificados, professores e pesquisadores com contrato ou convite.',
            'warnings' => ['Para empregados: contrato de pelo menos 6 meses, com salário de 1,5 vez a média nacional ou 3 vezes o IAS (menor em algumas profissões).'],
            'steps' => [
                'purpose' => ['Contrato de trabalho ou de serviços, ou convite da instituição', 'Comprovativo das qualificações'],
                'means' => $ptMeans,
            ] + $ptCommon,
            'sources' => $ptSources,
        ] + $pt,

        'pt_business' => [
            'layout' => 'business', 'label' => 'Trabalho independente e empreendedor (D2)', 'ease' => 3, 'work' => true,
            'audience' => 'Autônomos com contrato de serviços e quem vai investir ou abrir empresa.',
            'steps' => [
                'purpose' => ['Autônomos: contrato de sociedade ou de prestação de serviços', 'Empreendedores: declaração do investimento e prova dos recursos, ou declaração do IAPMEI (Startup Visa)'],
                'means' => $ptMeans,
            ] + $ptCommon,
            'sources' => $ptSources,
        ] + $pt,

        'pt_family' => [
            'layout' => 'family', 'label' => 'Reagrupamento familiar (D6)', 'ease' => 3,
            'audience' => 'Família de quem já mora legalmente em Portugal.',
            'warnings' => ['Pedir o visto em até 90 dias da aprovação da AIMA, senão ela perde o efeito.'],
            'steps' => [
                'purpose' => ['Notificação de aprovação da AIMA', 'Documentos que provam o parentesco'],
            ] + $ptCommon,
            'sources' => [$ptSources[0]],
        ] + $pt,

        'pt_job_seeker' => [
            'layout' => 'work', 'label' => 'Procura de trabalho qualificado', 'status' => 'suspended', 'ease' => 5,
            'audience' => 'Profissionais qualificados sem contrato.',
            'warnings' => ['Ainda não disponível nos consulados: falta a regulamentação.'],
            'origins' => $all,
            'steps' => [],
            'sources' => [$official($ptDocs.'procura-de-trabalho')],
        ] + $pt,

        /* ---------------- Espanha ---------------- */

        'es_study' => [
            'layout' => 'study', 'label' => 'Estudos', 'ease' => 2, 'decision' => '1 mês',
            'audience' => 'Cursos em tempo integral, formação, intercâmbio, estágio, voluntariado e au pair por mais de 90 dias.',
            'income' => $euro(600, 'month', '100% do IPREM. Primeiro familiar: +75%. Cada um dos demais: +50%. Hospedagem já paga é descontada.'),
            'warnings' => ['Antecedentes criminais e atestado médico só são pedidos para mais de 180 dias.'],
            'steps' => [
                'purpose' => ['Carta de admissão em centro de ensino autorizado'],
                'means' => ['Prova de dinheiro para a estadia e a volta'],
                'insurance' => $esInsurance, 'clearance' => $esClearance, 'submission' => $esSubmission,
            ],
            'sources' => [$esPage('Visado-de-estudios'), $esIprem],
        ] + $es,

        'es_income' => [
            'layout' => 'income', 'label' => 'Residência não lucrativa', 'ease' => 3, 'work' => false, 'decision' => '3 meses',
            'audience' => 'Quem tem renda ou reservas e não vai trabalhar, nem à distância.',
            'income' => $euro(28800, 'year', '400% do IPREM. Cada familiar: +100% (7.200 € por ano).'),
            'steps' => [
                'purpose' => ['Formulário EX-01'],
                'means' => ['Prova de renda periódica ou de reservas para o primeiro ano'],
                'insurance' => $esInsurance, 'clearance' => $esClearance, 'submission' => [...$esSubmission, 'Taxa de residência (modelo 790-052)'],
            ],
            'sources' => [$esPage('Visado-de-residencia-no-lucrativa'), $esIprem],
        ] + $es,

        'es_remote' => [
            'layout' => 'remote', 'label' => 'Teletrabalho / nômade digital', 'ease' => 3, 'work' => true, 'confidence' => 'partial',
            'audience' => 'Quem trabalha à distância para empresas ou clientes de fora da Espanha.',
            'income' => $euro(2442, 'month', '200% do salário mínimo, segundo o consulado em Houston. Outra fonte calcula 2.849 € (14 salários divididos em 12 meses): confirmar com o consulado.'),
            'warnings' => ['A lista de documentos ainda precisa ser conferida na página oficial.'],
            'steps' => [
                'purpose' => ['Contrato de trabalho ou com clientes e autorização para trabalhar à distância'],
                'means' => ['Comprovativos de renda'],
                'insurance' => $esInsurance, 'clearance' => [$esCriminal], 'submission' => $esSubmission,
            ],
            'sources' => [
                $official('https://www.exteriores.gob.es/Consulados/houston/en/ServiciosConsulares/Paginas/Consular/TELEWORK-Visa-(Digital-Nomad-Visa)-.aspx'),
                $unofficial('https://immigrantinvest.com/es/insider/spain-minimum-wage-rules/'),
            ],
        ] + $es,

        'es_work' => [
            'layout' => 'work', 'label' => 'Trabalho por conta de outrem', 'ease' => 4, 'work' => true, 'decision' => '1 mês',
            'audience' => 'Quem tem empregador na Espanha com autorização de trabalho já aprovada.',
            'warnings' => ['O empregador precisa obter antes a autorização de residência e trabalho.', 'Pedir o visto em até 1 mês da aprovação.'],
            'steps' => [
                'purpose' => ['Autorização inicial de residência e trabalho', 'Contrato carimbado pelo Serviço de Estrangeiros'],
                'clearance' => $esClearance, 'submission' => $esSubmission,
            ],
            'sources' => [$esPage('Visado-de-trabajo-por-cuenta-ajena')],
        ] + $es,

        'es_self_employed' => [
            'layout' => 'business', 'label' => 'Trabalho por conta própria', 'ease' => 4, 'work' => true, 'decision' => '3 meses para a autorização; o visto é pedido depois',
            'audience' => 'Autônomos e quem vai abrir um negócio na Espanha.',
            'advantages' => ['Cidadãos de países ibero-americanos são isentos da taxa de trabalho por conta própria.'],
            'steps' => [
                'purpose' => ['Formulário EX-07', 'Projeto do negócio com investimento e retorno previstos', 'Formação profissional exigida', 'Lista de licenças necessárias'],
                'means' => ['Prova de recursos para o investimento'],
                'clearance' => $esClearance, 'submission' => $esSubmission,
            ],
            'sources' => [$esPage('Visado-de-trabajo-por-cuenta-propia')],
        ] + $es,

        'es_entrepreneur' => [
            'layout' => 'business', 'label' => 'Empreendedor (projeto inovador)', 'ease' => 4, 'work' => true, 'decision' => '10 dias', 'fee' => null,
            'audience' => 'Quem tem um projeto inovador de interesse econômico para a Espanha.',
            'warnings' => ['Exige antes a autorização da Unidad de Grandes Empresas.'],
            'arrival' => 'O visto vale 1 ano e já comprova a residência.',
            'steps' => [
                'purpose' => ['Autorização da Unidad de Grandes Empresas y Colectivos Estratégicos'],
                'clearance' => [$esCriminal], 'submission' => $esSubmission,
            ],
            'sources' => [$esPage('Visado-para-emprendedor')],
        ] + $es,

        'es_family' => [
            'layout' => 'family', 'label' => 'Reagrupamento familiar', 'ease' => 3,
            'audience' => 'Cônjuge, filhos menores e pais dependentes de quem já mora legalmente na Espanha.',
            'warnings' => ['Quem mora na Espanha precisa obter antes a autorização de reagrupamento.', 'Pais: em regra, a partir de 65 anos.'],
            'steps' => [
                'purpose' => ['Autorização inicial de reagrupamento familiar', 'Cópia autenticada do cartão de residência do familiar', 'Certidão de casamento, união ou nascimento'],
                'clearance' => $esClearance, 'submission' => $esSubmission,
            ],
            'sources' => [$esPage('Visado-de-reagrupacion-familiar-en-regimen-general')],
        ] + $es,

        /* ---------------- Itália ---------------- */

        'it_study' => [
            'layout' => 'study', 'label' => 'Estudo universitário', 'ease' => 3, 'confidence' => 'partial',
            'audience' => 'Quem fez a pré-inscrição no Universitaly, validada pela universidade.',
            'income' => $euro(10179.85, 'year', 'Ano letivo 2026/2027.'),
            'warnings' => ['Para 2026/2027, o prazo do pedido de visto era 30/11/2026.', 'Fiança bancária não serve como prova de dinheiro.'],
            'steps' => [
                'purpose' => ['Pré-inscrição no Universitaly ou aceitação da universidade', 'Comprovativo de hospedagem'],
                'means' => ['Bolsa de estudos ou extratos dos últimos 3 meses assinados pelo banco'],
                'insurance' => ['Seguro de pelo menos 30.000 €'],
                'submission' => $itSubmission,
            ],
            'origins' => ['BR' => ['advantages' => ['O certificado IB2 (acordo de saúde) pode substituir o seguro.']]] + $all,
            'sources' => [$itFaq, $official('https://ambpodgorica.esteri.it/wp-content/uploads/2026/06/info-visti-2026-27-it-mne.pdf')],
        ] + $it,

        'it_descent_work' => [
            'layout' => 'work', 'label' => 'Trabalho para descendentes de italianos (fora das cotas)', 'ease' => 3, 'work' => true,
            'audience' => 'Descendentes de italianos com oferta de emprego na Itália.',
            'advantages' => ['Não depende das vagas anuais do decreto flussi.'],
            'warnings' => ['O empregador ainda precisa obter o nulla osta.'],
            'steps' => [
                'purpose' => ['Nulla osta ao trabalho', 'Certidões que provam a descendência italiana'],
                'submission' => $itSubmission,
            ],
            // a Colômbia não está na lista do decreto de 17/11/2025
            'origins' => ['BR' => [], 'AR' => [], 'VE' => []],
            'sources' => [$official('https://lavoro.gov.it/notizie/pagine/discendenti-di-italiani-ingressi-lavoro-fuori-quota-da-alcuni-paesi'), $itFaq],
        ] + $it,

        'it_work' => [
            'layout' => 'work', 'label' => 'Trabalho subordinado (cotas)', 'status' => 'quota', 'ease' => 5, 'work' => true,
            'audience' => 'Quem tem empregador na Itália disposto a disputar uma vaga da cota anual.',
            'warnings' => ['São 76.200 vagas não sazonais por ano para o mundo todo, com datas fixas para pedir.', 'Brasil, Argentina, Colômbia e Venezuela não estão na lista de países com vagas reservadas por acordo.'],
            'steps' => [
                'purpose' => ['Nulla osta emitido pelo Sportello Unico per l’Immigrazione'],
                'submission' => $itSubmission,
            ],
            'sources' => [$itQuota, $itFaq],
        ] + $it,

        'it_self_employed' => [
            'layout' => 'business', 'label' => 'Trabalho autônomo (cotas)', 'status' => 'quota', 'ease' => 5, 'work' => true, 'confidence' => 'partial',
            'audience' => 'Autônomos que se encaixam na cota anual.',
            'warnings' => ['São só 650 vagas por ano para o mundo todo.', 'A lista de documentos ainda não foi confirmada em fonte oficial.'],
            'steps' => ['submission' => $itSubmission],
            'origins' => [
                'BR' => $itReserved,
                'AR' => $itReserved,
                'CO' => [],
                'VE' => ['advantages' => ['Há 10 vagas por ano reservadas a moradores da Venezuela com origem italiana até o terceiro grau.']],
            ],
            'sources' => [$itQuota],
        ] + $it,

        'it_remote' => [
            'layout' => 'remote', 'label' => 'Nômade digital e trabalho remoto', 'ease' => 4, 'work' => true,
            'audience' => 'Profissionais altamente qualificados que trabalham à distância.',
            'income' => $euro(27000, 'year', 'Valor aproximado, indicado por um consulado em 2026. Outras fontes citam 28.000 €.'),
            'warnings' => ['Exige curso superior de pelo menos 3 anos ou experiência profissional qualificada.', 'Passaporte com mais de 15 meses de validade.'],
            'steps' => [
                'purpose' => ['Diploma ou prova de experiência qualificada', 'Prova de 6 meses de trabalho na mesma atividade', 'Empregados: contrato de trabalho e declaração do empregador', 'Comprovativo de moradia na Itália'],
                'means' => ['Prova de renda anual'],
                'insurance' => ['Seguro de saúde válido na Itália por toda a estadia'],
                'submission' => $itSubmission,
            ],
            'sources' => [$official('https://consmosca.esteri.it/wp-content/uploads/2026/07/Nomadi-digitali.pdf')],
        ] + $it,

        'it_income' => [
            'layout' => 'income', 'label' => 'Residência eletiva', 'ease' => 4, 'work' => false,
            'audience' => 'Quem vive de aposentadoria, aluguéis ou investimentos e não vai trabalhar.',
            'income' => $euro(31000, 'year', 'Valor típico por pessoa, segundo o consulado em Nova York. Não pode vir de salário.'),
            'steps' => [
                'purpose' => ['Carta explicando a mudança', 'Escritura ou aluguel registrado na Itália por todo o período'],
                'means' => ['Prova de renda passiva e duas últimas declarações de imposto de renda'],
                'submission' => $itSubmission,
            ],
            'sources' => [$official('https://consnewyork.esteri.it/en/?p=667')],
        ] + $it,

        'it_family' => [
            'layout' => 'family', 'label' => 'Reagrupamento familiar', 'ease' => 3,
            'audience' => 'Cônjuge e filhos menores de quem mora legalmente na Itália.',
            'steps' => [
                'purpose' => ['Nulla osta de reagrupamento familiar', 'Certidões da família, apostiladas e com tradução juramentada'],
                'submission' => $itSubmission,
            ],
            'sources' => [$itFaq],
        ] + $it,

        /* ---------------- Irlanda ---------------- */

        'ie_english' => [
            'layout' => 'study', 'label' => 'Curso de inglês (Stamp 2)', 'work' => true,
            'audience' => 'Quem vai fazer curso de inglês de pelo menos 25 semanas em escola da lista oficial.',
            'income' => $euro(6665, 'total', '833 € por mês, para 8 meses.'),
            'advantages' => ['Permite trabalhar 20 horas por semana nas aulas e 40 nas férias.'],
            'warnings' => ['Permissão de até 8 meses por curso, no máximo 3 cursos.', 'Mínimo de 15 horas de aula por semana e 85% de presença.'],
            'steps' => [
                'purpose' => ['Carta de matrícula em curso da lista oficial (ILEP)', 'Comprovativo de pagamento do curso'],
                'means' => ['Extratos bancários'],
                'insurance' => ['Seguro médico privado'],
            ],
            'sources' => $ieStudent,
        ] + $ie(2),

        'ie_study' => [
            'layout' => 'study', 'label' => 'Ensino superior (Stamp 2)', 'work' => true,
            'audience' => 'Quem foi aceito em curso superior em tempo integral da lista oficial.',
            'income' => $euro(10000, 'year', 'Para cursos de mais de 8 meses.'),
            'advantages' => ['Permite trabalhar 20 horas por semana nas aulas e 40 nas férias.'],
            'steps' => [
                'purpose' => ['Carta de aceitação da instituição', 'Comprovativo de pagamento do curso'],
                'means' => ['Extratos bancários'],
                'insurance' => ['Seguro médico privado'],
            ],
            'sources' => $ieStudent,
        ] + $ie(3),

        'ie_critical_skills' => [
            'layout' => 'work', 'label' => 'Profissões em falta (Critical Skills)', 'work' => true, 'fee' => 1000, 'confidence' => 'official',
            'audience' => 'Profissionais de áreas em falta, como TI e engenharia, com oferta de pelo menos 2 anos.',
            'income' => $euro(40904, 'year', 'Salário mínimo da vaga, com diploma na área. Recém-formados: 36.848 €. Outras profissões: 68.911 €.'),
            'advantages' => ['O reagrupamento da família pode ser pedido logo no início.'],
            'warnings' => ['Pedir pelo menos 12 semanas antes do início do trabalho.'],
            'steps' => [
                'purpose' => ['Oferta de emprego de pelo menos 2 anos', 'Diploma e comprovação de experiência'],
                'submission' => ['Pedido do Employment Permit'],
            ],
            'sources' => [$official($iePermit.'critical-skills-employment-permit/'), $ieEntry],
        ] + $ie(3),

        'ie_work' => [
            'layout' => 'work', 'label' => 'Trabalho geral (General Employment Permit)', 'work' => true, 'fee' => 1000, 'confidence' => 'official',
            'audience' => 'Quem tem oferta em profissão fora da lista de ocupações não aceitas.',
            'income' => $euro(36605, 'year', 'Salário mínimo da vaga. Cuidadores, frigoríficos e horticultura: 32.691 €.'),
            'warnings' => ['Na maioria dos casos, o empregador precisa fazer antes um teste do mercado de trabalho.', 'Pedir pelo menos 12 semanas antes do início do trabalho.'],
            'steps' => [
                'purpose' => ['Oferta de emprego de empresa registrada', 'Teste do mercado de trabalho (feito pelo empregador)', 'Qualificações e experiência'],
                'submission' => ['Pedido do Employment Permit'],
            ],
            'sources' => [$official($iePermit.'general-employment-permit/'), $ieEntry],
        ] + $ie(4),

        'ie_income' => [
            'layout' => 'income', 'label' => 'Renda própria e aposentados (Stamp 0)', 'work' => false,
            'audience' => 'Quem tem aposentadoria ou renda alta e não vai trabalhar.',
            'income' => $euro(50000, 'year', 'Por pessoa, além de uma reserva para despesas inesperadas.'),
            'warnings' => ['Pedir antes de chegar à Irlanda.', 'As finanças precisam ser certificadas por um escritório contábil irlandês.'],
            'steps' => [
                'purpose' => ['Formulário do Stamp 0', 'Certidões de nascimento e casamento'],
                'means' => ['Renda certificada por escritório contábil irlandês'],
                'insurance' => ['Seguro médico privado com cobertura hospitalar completa'],
                'clearance' => ['Antecedentes criminais', 'Declaração de saúde'],
            ],
            // aqui a permissão é pedida antes da viagem por todos: a isenção vale só para o visto de entrada
            'origins' => ['BR' => [], 'AR' => []] + $ie(5)['origins'],
            'sources' => [$official('https://www.irishimmigration.ie/coming-to-live-in-ireland/i-want-to-retire-to-ireland/'), $ieEntry],
        ] + $ie(5),
    ],
];
