<?php

/*
|--------------------------------------------------------------------------
| Base de vistos entre as Américas e a Europa, em todos os sentidos
|--------------------------------------------------------------------------
|
| Só vistos de longa duração (sem cidadania). É uma base de consulta: nenhum
| destes vistos pode ser contratado até ter um processo em config/processes.php.
|
| A regra depende da NACIONALIDADE (origins), não do país onde a pessoa mora:
|   de fora da Europa -> Europa      vistos nacionais de cada país
|   europeu -> Europa                livre circulação: não há visto, só registro
|   sul-americano -> América do Sul  residência do Mercosul, mais os vistos gerais
|   europeu -> América do Sul        vistos gerais; portugueses também têm a residência CPLP
|   mexicano e americano             sem acordo de residência: vistos gerais em todos os destinos
|   qualquer um -> Estados Unidos    não há visto de renda própria nem de nômade digital
|
| A Venezuela é só origem: os requisitos para morar lá não foram confirmados em fonte oficial.
|
| Cada visto:
|   layout      qual modelo de tela usar (residence, study, work, remote, income, business, family)
|   status      open | quota (vagas limitadas) | suspended
|   ease        1 (mais fácil) a 5 (mais difícil). É AVALIAÇÃO NOSSA, não dado oficial.
|   work        o titular pode trabalhar? true | false | null (não confirmado)
|   income      valor mínimo exigido; null = não há valor fixo ou não foi confirmado
|   fee         taxa em euros; null = não confirmada ou cobrada em outra moeda
|   decision    prazo legal de decisão; null = não confirmado
|   origins     países aceitos; o valor sobrepõe campos só para aquela origem
|   steps       documentos por etapa; a etapa "identity" vem da origem
|   confidence  official = lido na página oficial
|               partial = parte veio de resumo de busca ou de fonte não oficial
|
| ATENÇÃO: requisitos mudam. Validar com advogado antes de vender qualquer rota.
|
*/

$money = fn (string $currency) => fn (float $amount, string $period, string $note = '') => ['amount' => $amount, 'currency' => $currency, 'period' => $period, 'note' => $note];
[$euro, $dollar, $argentinePeso, $colombianPeso] = [$money('EUR'), $money('USD'), $money('ARS'), $money('COP')];
$official = fn (string $url) => ['url' => $url, 'official' => true];
$unofficial = fn (string $url) => ['url' => $url, 'official' => false];

// quem não é europeu
$all = ['BR' => [], 'AR' => [], 'CO' => [], 'VE' => [], 'MX' => [], 'US' => []];
$europeans = ['PT' => [], 'ES' => [], 'IT' => [], 'IE' => []];
// todos menos quem já é do país de destino
$everyoneBut = fn (string $destination) => array_diff_key($all + $europeans, [$destination => []]);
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
    'origins' => ['US' => ['warnings' => ['A taxa do visto pode ser diferente para americanos: conferir no consulado.']]] + $all,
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

// Irlanda: só colombianos e venezuelanos precisam de visto antes de viajar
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
        'origins' => ['BR' => $exempt, 'AR' => $exempt, 'CO' => $required, 'VE' => $required, 'MX' => $exempt, 'US' => $exempt],
        'confidence' => 'partial',
    ] + $base;
};

// Europeu em outro país da União Europeia: livre circulação, sem visto
$euCitizen = fn (string $destination) => [
    'layout' => 'residence', 'destination' => $destination, 'ease' => 1, 'work' => true,
    'label' => 'Residência de cidadão europeu (trabalho, estudo ou renda própria)',
    'audience' => 'Quem tem nacionalidade de um país da União Europeia e vai morar mais de 3 meses.',
    'advantages' => ['Não precisa de visto e pode trabalhar desde o primeiro dia.'],
    'steps' => [
        'purpose' => ['Empregados: contrato ou declaração do empregador', 'Autônomos: prova da atividade', 'Estudantes: comprovativo de matrícula'],
        'means' => ['Estudantes e quem não trabalha: prova ou declaração de recursos suficientes'],
        'insurance' => ['Estudantes e quem não trabalha: seguro de saúde'],
    ],
    'origins' => array_diff_key($europeans, [$destination => []]),
] + $base;
$euSource = $official('https://europa.eu/youreurope/citizens/residence/documents-formalities/registering-residence/index_en.htm');

// Brasil
$brDocs = $official('https://www.gov.br/pf/pt-br/assuntos/imigracao/pt/nacionalidade/objetivo/servico/documentos');
$brCplp = $official('https://www.gov.br/mj/pt-br/assuntos/seus-direitos/refugio/legislacao/portaria-interministerial-mjsp_mre-no-40-de-1o-de-setembro-de-2023-portaria-interministerial-mjsp_mre-no-40-de-1o-de-setembro-de-2023-dou-imprensa-nacional-3.pdf');
$brClearance = ['Certidões de antecedentes criminais dos países onde morou nos últimos 5 anos', 'Declaração de ausência de antecedentes criminais'];
$brCriminal = ['Atestado de antecedentes criminais do país de origem'];
$brConsular = ['Formulário de solicitação de visto', 'Comprovante da taxa consular', 'Comprovante do transporte de entrada no Brasil'];
$brInsurance = ['Seguro de saúde válido no Brasil'];
$brPolice = ['Requerimento no site da Polícia Federal', 'Certidão de nascimento ou casamento com o nome dos pais', 'Taxas de residência (R$ 168,13) e da carteira (R$ 204,77)'];
$br = [
    'destination' => 'BR',
    'arrival' => 'Com visto temporário, fazer o registro na Polícia Federal em até 90 dias da entrada.',
    'origins' => $everyoneBut('BR'),
] + $base;
$brResidence = [
    'layout' => 'residence', 'ease' => 1, 'work' => true,
    'arrival' => 'O pedido é feito já no Brasil, na Polícia Federal. A residência vale 2 anos e depois pode passar a prazo indeterminado.',
] + $br;

// Argentina
$arPage = fn (string $page) => $official("https://www.argentina.gob.ar/servicio/obtener-una-residencia-$page");
$arClearance = ['Certificado de antecedentes penais argentino (incluído no pedido online)', 'Antecedentes dos países onde morou mais de 1 ano nos últimos 3 anos, apostilados'];
$arSubmission = ['Pedido online no sistema RaDEX', 'Comprovante de domicílio na Argentina', 'Prova de entrada regular no país'];
$arWage = 'Equivale a 5 salários mínimos argentinos de dezembro de 2026 (5 x 406.400 ARS). O valor muda quase todo mês.';
$arWagePage = $official('https://www.argentina.gob.ar/trabajo/consejodelsalario');
$ar = [
    'destination' => 'AR',
    'arrival' => 'O pedido é feito já na Argentina. Depois da aprovação, sai o DNI de estrangeiro.',
    'origins' => $everyoneBut('AR'),
] + $base;

// Colômbia (as páginas da Cancillería são numeradas)
$coPage = fn (int $node) => $official("https://cancilleria.gov.co/node/$node");
$coWage = $unofficial('https://mivisacolombia.com/guia/visa-nomada-digital-colombia-requisitos');
$coWages = fn (int $times, string $note = '') => $colombianPeso($times * 1750905, 'month', trim("Equivale a $times salários mínimos colombianos de 2026 (1.750.905 COP cada). $note"));
$coClearance = ['Antecedentes dos países onde morou nos últimos 3 anos, apostilados'];
$coInsurance = ['Seguro de saúde válido na Colômbia por toda a estadia, com repatriação'];
$coSubmission = ['Pedido de visto online na Cancillería'];
$co = [
    'destination' => 'CO',
    'arrival' => 'Registrar o visto em Migración Colombia e pedir a cédula de extranjería.',
    'origins' => $everyoneBut('CO'),
] + $base;

// México: cada consulado converte os valores em UMA para a sua moeda; os daqui são os de San Diego em 2026
$mxDocs = fn (string $path) => $official("https://consulmex.sre.gob.mx/$path");
$mxSolvency = $mxDocs('sandiego/images/visas/espanol/5a_Temporal_-_Solvencia_economica.pdf');
$mxOrlando = $mxDocs('orlando/images/pdfs/2026/Residencia_Temporal.pdf');
$mxVaries = 'O valor muda conforme o consulado.';
$mxSubmission = ['Formulário de visto com foto', 'Prova de residência legal, se pedir fora do seu país', 'Taxa consular (56 US$ nos consulados consultados)'];
$mx = [
    'destination' => 'MX', 'decision' => '1 a 10 dias úteis',
    'arrival' => 'Trocar o visto pelo cartão de residente no Instituto Nacional de Migración em até 30 dias da entrada.',
    'origins' => $everyoneBut('MX'),
] + $base;

// Estados Unidos: as páginas do Departamento de Estado não puderam ser lidas; a base é o USCIS
$usPage = fn (string $page) => $official("https://www.uscis.gov/$page");
$usWorker = fn (string $page) => $usPage("working-in-the-united-states/temporary-workers/$page");
$usBan = $official('https://www.whitehouse.gov/presidential-actions/2025/06/restricting-the-entry-of-foreign-nationals-to-protect-the-united-states-from-foreign-terrorists-and-other-national-security-and-public-safety-threats/');
$usPetition = ['Formulário DS-160 e entrevista no consulado'];
$usVenezuela = ['warnings' => ['Para venezuelanos, o visto sai com validade reduzida.']];
$usPaused = ['warnings' => ['A pausa de vistos de imigrante para este país foi anulada pela Justiça em agosto de 2026, mas há relatos de atraso: confirmar antes de começar.']];
$us = [
    'destination' => 'US', 'confidence' => 'partial',
    'arrival' => 'A entrada e o prazo de estadia são decididos na fronteira.',
    'origins' => ['VE' => $usVenezuela] + $everyoneBut('US'),
] + $base;

return [

    'verified_at' => '2026-12-13',

    // os documentos de identidade mudam conforme o país de origem
    'origins' => [
        'BR' => ['label' => 'Brasil', 'identity' => ['Passaporte', 'RG ou CNH', 'CPF'], 'criminal_record' => 'Certidão de Antecedentes Criminais da Polícia Federal'],
        'AR' => ['label' => 'Argentina', 'identity' => ['Passaporte', 'DNI'], 'criminal_record' => 'Certificado de Antecedentes Penales do Registro Nacional de Reincidencia'],
        'CO' => ['label' => 'Colômbia', 'identity' => ['Passaporte', 'Cédula de ciudadanía'], 'criminal_record' => 'Certificado de antecedentes judiciales da Policía Nacional'],
        'VE' => ['label' => 'Venezuela', 'identity' => ['Passaporte', 'Cédula de identidad'], 'criminal_record' => 'Certificación de antecedentes penales'],
        'PT' => ['label' => 'Portugal', 'identity' => ['Passaporte ou Cartão de Cidadão'], 'criminal_record' => 'Certificado do registo criminal'],
        'ES' => ['label' => 'Espanha', 'identity' => ['Passaporte ou DNI'], 'criminal_record' => 'Certificado de antecedentes penales do Ministério da Justiça'],
        'IT' => ['label' => 'Itália', 'identity' => ['Passaporte ou carta d’identità'], 'criminal_record' => 'Certificato del casellario giudiziale'],
        'IE' => ['label' => 'Irlanda', 'identity' => ['Passaporte ou Passport Card'], 'criminal_record' => 'Police Certificate da Garda Síochána'],
        'US' => ['label' => 'Estados Unidos', 'identity' => ['Passaporte', 'Carteira de motorista ou State ID'], 'criminal_record' => 'Identity History Summary do FBI'],
        'MX' => ['label' => 'México', 'identity' => ['Passaporte', 'Credencial do INE', 'CURP'], 'criminal_record' => 'Constancia de Datos Registrales da Fiscalía General de la República'],
    ],

    'destinations' => [
        'PT' => ['label' => 'Portugal'],
        'ES' => ['label' => 'Espanha'],
        'IT' => ['label' => 'Itália'],
        'IE' => ['label' => 'Irlanda'],
        'BR' => ['label' => 'Brasil'],
        'AR' => ['label' => 'Argentina'],
        'CO' => ['label' => 'Colômbia'],
        'US' => ['label' => 'Estados Unidos'],
        'MX' => ['label' => 'México'],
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
            'origins' => array_fill_keys(['BR', 'AR', 'CO', 'VE', 'MX'], ['advantages' => ['Cidadãos de países ibero-americanos são isentos da taxa de trabalho por conta própria.']]) + $es['origins'],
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
            // a Colômbia e o México não estão na lista do decreto de 17/11/2025
            'origins' => ['BR' => [], 'AR' => [], 'VE' => [], 'US' => []],
            'sources' => [$official('https://lavoro.gov.it/notizie/pagine/discendenti-di-italiani-ingressi-lavoro-fuori-quota-da-alcuni-paesi'), $itFaq],
        ] + $it,

        'it_work' => [
            'layout' => 'work', 'label' => 'Trabalho subordinado (cotas)', 'status' => 'quota', 'ease' => 5, 'work' => true,
            'audience' => 'Quem tem empregador na Itália disposto a disputar uma vaga da cota anual.',
            'warnings' => ['São 76.200 vagas não sazonais por ano para o mundo todo, com datas fixas para pedir.', 'O seu país não está na lista dos que têm vagas reservadas por acordo.'],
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
                'MX' => [],
                'US' => $itReserved,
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
            'origins' => ['BR' => [], 'AR' => [], 'MX' => [], 'US' => []] + $ie(5)['origins'],
            'sources' => [$official('https://www.irishimmigration.ie/coming-to-live-in-ireland/i-want-to-retire-to-ireland/'), $ieEntry],
        ] + $ie(5),

        /* ---------------- Europeu em outro país da União Europeia ---------------- */

        'pt_eu_citizen' => [
            'arrival' => 'Pedir o certificado de registo na Câmara Municipal, em até 30 dias depois de completar 3 meses em Portugal.',
            'sources' => [$official('https://aima.gov.pt/pt/nacionais-ue-e-familiares/nacionais-ue/certificado-de-registo-para-nacionais-ue'), $euSource],
        ] + $euCitizen('PT'),

        'es_eu_citizen' => [
            'arrival' => 'Pedir o certificado de registro (formulário EX-18) em até 3 meses da entrada. Ele sai na hora e traz o número de estrangeiro (NIE).',
            'sources' => [$official('https://sede.policia.gob.es/portalCiudadano/_es/tramites_extranjeria_tramite_certificadoregistro_ciudadanoue.php'), $euSource],
        ] + $euCitizen('ES'),

        'it_eu_citizen' => [
            'confidence' => 'partial',
            'arrival' => 'Depois de 3 meses, pedir a inscrição na anagrafe do Comune onde mora.',
            'income' => $euro(7101.12, 'year', 'Só para quem não trabalha: assegno sociale de 2026, usado como referência pelos Comuni.'),
            'sources' => [$euSource, $official('https://www.comune.trieste.it/media/files/md/032006/Allegato_B_2026.pdf')],
        ] + $euCitizen('IT'),

        // a página oficial irlandesa não pôde ser lida: só a regra geral europeia foi conferida
        'ie_eu_citizen' => [
            'confidence' => 'partial',
            'arrival' => 'Confirmar com a imigração irlandesa se há algum registro a fazer.',
            'sources' => [$euSource],
        ] + $euCitizen('IE'),

        /* ---------------- Brasil ---------------- */

        'br_mercosur' => [
            'label' => 'Residência pelo acordo do Mercosul',
            'audience' => 'Argentinos e colombianos que querem morar no Brasil, por qualquer motivo.',
            'advantages' => ['Não exige emprego, matrícula nem renda mínima no primeiro pedido.'],
            'steps' => ['clearance' => $brClearance, 'submission' => $brPolice],
            'origins' => ['AR' => ['advantages' => ['Argentinos também têm um acordo próprio com o Brasil (Decreto 6.736/2009).']], 'CO' => []],
            'sources' => [$brDocs],
        ] + $brResidence,

        'br_venezuelan' => [
            'label' => 'Residência para venezuelanos',
            'audience' => 'Venezuelanos que querem morar no Brasil, por qualquer motivo.',
            'advantages' => ['Aceita passaporte ou cédula vencidos.', 'O primeiro pedido exige só a declaração de antecedentes, sem certidão.'],
            'steps' => ['clearance' => ['Declaração de ausência de antecedentes criminais'], 'submission' => $brPolice],
            'origins' => ['VE' => []],
            'sources' => [$brDocs],
        ] + $brResidence,

        'br_cplp' => [
            'label' => 'Residência CPLP para portugueses',
            'audience' => 'Portugueses que querem morar no Brasil, por qualquer motivo.',
            'advantages' => ['Pode ser pedida já no Brasil, qualquer que seja a forma de entrada.', 'Não exige renda mínima no primeiro pedido.'],
            'warnings' => ['Para sair de Portugal já com o visto CPLP, é preciso ser docente ou pesquisador, técnico altamente qualificado, empresário, agente cultural ou estudante de intercâmbio.'],
            'steps' => [
                'clearance' => $brClearance,
                'submission' => ['Requerimento no site da Polícia Federal', 'Certidão de nascimento ou casamento com o nome dos pais', 'Declaração de endereço no Brasil', 'Taxa da carteira (R$ 204,77)'],
            ],
            'origins' => ['PT' => []],
            'sources' => [$brDocs, $brCplp],
        ] + $brResidence,

        'br_family' => [
            'layout' => 'family', 'label' => 'Reunião familiar', 'ease' => 2,
            'audience' => 'Família de brasileiro ou de imigrante com residência no Brasil.',
            'arrival' => 'O pedido pode ser feito já no Brasil, na Polícia Federal.',
            'steps' => [
                'purpose' => ['Certidão que prova o parentesco ou a união estável', 'Documento de identidade do familiar', 'Declaração de que o familiar mora no Brasil'],
                'clearance' => $brClearance, 'submission' => $brPolice,
            ],
            'sources' => [$brDocs],
        ] + $br,

        'br_remote' => [
            'layout' => 'remote', 'label' => 'Nômade digital', 'ease' => 2, 'work' => true, 'confidence' => 'partial',
            'audience' => 'Quem trabalha à distância para empregador de fora do Brasil.',
            'income' => $dollar(1500, 'month', 'Ou pelo menos 18.000 US$ disponíveis no banco.'),
            'warnings' => ['Não permite trabalhar para empregador no Brasil.', 'Primeiro prazo de até 1 ano.'],
            'steps' => [
                'purpose' => ['Contrato ou prova do vínculo com empresa estrangeira'],
                'means' => ['Comprovantes de renda do exterior ou extratos bancários'],
                'insurance' => $brInsurance, 'clearance' => $brCriminal, 'submission' => $brConsular,
            ],
            'sources' => [$unofficial('https://www.normasbrasil.com.br/norma/resolucao-45-2021_426628.html'), $unofficial('https://smargiassi.com.br/en/digital-nomad-visa-brazil/')],
        ] + $br,

        'br_income' => [
            'layout' => 'income', 'label' => 'Aposentados e pensionistas', 'ease' => 2,
            'audience' => 'Quem recebe aposentadoria ou pensão por morte no exterior.',
            'income' => $dollar(2000, 'month', 'Precisa ser transferido todo mês ao Brasil. Outras rendas regulares podem completar o valor.'),
            'warnings' => ['Primeiro prazo de até 2 anos.'],
            'steps' => [
                'purpose' => ['Comprovante da aposentadoria ou pensão'],
                'means' => ['Prova de que consegue transferir o valor mensal ao Brasil'],
                'insurance' => $brInsurance, 'clearance' => $brCriminal, 'submission' => $brConsular,
            ],
            'sources' => [$official('https://www.gov.br/mj/resolveuid/cb43938e02ba4e7f87a9551e702568c7')],
        ] + $br,

        'br_study' => [
            'layout' => 'study', 'label' => 'Estudos (VITEM IV)', 'ease' => 2, 'confidence' => 'partial',
            'audience' => 'Quem vai estudar no Brasil por mais de 90 dias.',
            'warnings' => ['A lista de documentos vem de um manual consular antigo: conferir no consulado.'],
            'steps' => [
                'purpose' => ['Comprovante de matrícula ou de vaga na instituição'],
                'means' => ['Prova de meios de subsistência no Brasil'],
                'clearance' => $brCriminal, 'submission' => $brConsular,
            ],
            'sources' => [$unofficial('https://silo.tips/download/manual-de-servio-consular-e-juridico-4')],
        ] + $br,

        'br_work' => [
            'layout' => 'work', 'label' => 'Trabalho com contrato (VITEM V)', 'ease' => 3, 'work' => true, 'confidence' => 'partial',
            'audience' => 'Quem tem contrato com empresa no Brasil.',
            'warnings' => ['A empresa precisa obter antes a autorização do governo brasileiro.', 'A formação e a experiência precisam combinar com a vaga.'],
            'steps' => [
                'purpose' => ['Autorização prévia de residência para trabalho', 'Contrato de trabalho', 'Diploma e comprovação de experiência'],
                'clearance' => $brCriminal, 'submission' => $brConsular,
            ],
            'sources' => [
                $official('https://www.gov.br/mre/pt-br/embaixada-doha/english/vitem-v-work-visa'),
                $unofficial('https://jus.com.br/artigos/83657/sistematica-da-autorizacao-de-residencia-para-fins-de-trabalho-ao-cidadao-estrangeiro-que-pretenda-se-estabelecer-no-brasil'),
            ],
        ] + $br,

        'br_business' => [
            'layout' => 'business', 'label' => 'Investidor (empresa ou imóvel)', 'ease' => 4, 'confidence' => 'partial',
            'audience' => 'Quem vai investir em empresa brasileira ou comprar imóvel urbano com dinheiro do exterior.',
            'warnings' => ['Empresa: a partir de R$ 500 mil.', 'Imóvel: a partir de R$ 1 milhão, ou R$ 700 mil no Norte e Nordeste.'],
            'steps' => [
                'purpose' => ['Empresa: plano de investimento ou de negócios', 'Imóvel: registro ou contrato de compra e venda registrado'],
                'means' => ['Declaração do banco sobre a transferência internacional'],
                'clearance' => $brClearance,
            ],
            'sources' => [
                $official('https://portaldeimigracao.mj.gov.br/pt/nav-guiada/rn-13'),
                $unofficial('https://www.legisweb.com.br/legislacao/?id=369540'),
            ],
        ] + $br,

        /* ---------------- Argentina ---------------- */

        'ar_mercosur' => [
            'layout' => 'residence', 'label' => 'Residência pelo acordo do Mercosul', 'ease' => 1, 'work' => true,
            'audience' => 'Brasileiros, colombianos e venezuelanos que querem morar na Argentina, por qualquer motivo.',
            'advantages' => ['Não exige emprego, matrícula nem renda mínima.', 'Vale 2 anos e pode ser prorrogada.', 'A taxa é a metade da cobrada de quem não é do Mercosul.'],
            'steps' => ['clearance' => $arClearance, 'submission' => $arSubmission],
            'origins' => ['BR' => [], 'CO' => [], 'VE' => []],
            'sources' => [$arPage('temporaria-por-nacionalidad-mercosur'), $official('https://www.argentina.gob.ar/migraciones/cuadro-tasas-migratorias')],
        ] + $ar,

        'ar_study' => [
            'layout' => 'study', 'label' => 'Estudos', 'ease' => 2,
            'audience' => 'Quem está inscrito em escola, instituto ou universidade reconhecidos.',
            'steps' => ['purpose' => ['Constancia de Inscripción Electrónica, emitida pela instituição'], 'clearance' => $arClearance, 'submission' => $arSubmission],
            'sources' => [$arPage('temporaria-como-estudiante')],
        ] + $ar,

        'ar_family' => [
            'layout' => 'family', 'label' => 'Reunificação familiar', 'ease' => 2,
            'audience' => 'Cônjuge, pais e filhos de argentino ou de quem tem residência na Argentina.',
            'warnings' => ['Filhos de residente: só solteiros menores de 18 anos ou com deficiência.'],
            'steps' => ['purpose' => ['Certidão de nascimento ou casamento apostilada', 'Documento do familiar'], 'clearance' => $arClearance, 'submission' => $arSubmission],
            'sources' => [$arPage('temporaria-por-reunificacion-familiar')],
        ] + $ar,

        'ar_remote' => [
            'layout' => 'remote', 'label' => 'Nômade digital', 'ease' => 2, 'work' => true,
            'audience' => 'Quem trabalha à distância para pessoas ou empresas de fora da Argentina.',
            'warnings' => ['Vale 180 dias, com prorrogação pelo mesmo prazo.', 'Não dá direito ao DNI.'],
            'arrival' => 'O pedido é feito já na Argentina, direto em Migraciones, e não pelo sistema RaDEX.',
            'steps' => [
                'purpose' => ['Pedido assinado com a descrição da atividade', 'Currículo', 'Contrato, carta da empresa ou comprovantes de honorários'],
                'clearance' => ['Certificado de antecedentes penais argentino'],
                'submission' => ['Comprovante de domicílio na Argentina', 'Prova de entrada regular no país'],
            ],
            // só para quem entra sem visto de turista: a Venezuela não foi confirmada
            'origins' => array_diff_key($ar['origins'], ['VE' => []]),
            'sources' => [$arPage('transitoria-como-nomada-digital')],
        ] + $ar,

        'ar_pension' => [
            'layout' => 'income', 'label' => 'Aposentados e pensionistas', 'ease' => 2,
            'audience' => 'Quem recebe aposentadoria ou pensão por serviços prestados fora da Argentina.',
            'income' => $argentinePeso(2032000, 'month', $arWage),
            'steps' => ['means' => ['Certificado da aposentadoria ou pensão com o valor, apostilado'], 'clearance' => $arClearance, 'submission' => $arSubmission],
            'sources' => [$arPage('temporaria-como-pensionado'), $arWagePage],
        ] + $ar,

        'ar_income' => [
            'layout' => 'income', 'label' => 'Renda própria (rentista)', 'ease' => 3,
            'audience' => 'Quem vive de aluguéis, investimentos ou participação em empresas no exterior.',
            'income' => $argentinePeso(2032000, 'month', $arWage.' Salário não conta.'),
            'steps' => ['means' => ['Prova da origem da renda', 'Prova de que o dinheiro entra por banco autorizado na Argentina'], 'clearance' => $arClearance, 'submission' => $arSubmission],
            'sources' => [$arPage('temporaria-como-rentista'), $arWagePage],
        ] + $ar,

        'ar_work' => [
            'layout' => 'work', 'label' => 'Trabalho com contrato', 'ease' => 3, 'work' => true,
            'audience' => 'Quem foi contratado por empregador na Argentina.',
            'warnings' => ['O empregador precisa estar no registro de contratantes de estrangeiros (RENURE).', 'Vale 1 ano e pode ser prorrogada.'],
            'steps' => ['purpose' => ['Pré-contrato de trabalho com assinaturas reconhecidas', 'Inscrição do empregador na ARCA e no RENURE'], 'clearance' => $arClearance, 'submission' => $arSubmission],
            'sources' => [$arPage('temporaria-como-trabajador-migrante')],
        ] + $ar,

        /* ---------------- Colômbia ---------------- */

        'co_mercosur' => [
            'layout' => 'residence', 'label' => 'Residência pelo acordo do Mercosul (visto M)', 'ease' => 1, 'work' => true,
            'audience' => 'Brasileiros e argentinos que querem morar na Colômbia, por qualquer motivo.',
            'advantages' => ['Permite qualquer trabalho lícito.', 'Depois de 2 anos, pode pedir o visto de residente.'],
            'warnings' => ['Vale 2 anos e é dado uma única vez.'],
            'steps' => [
                'purpose' => ['Carta explicando a atividade na Colômbia e os meios de subsistência'],
                'clearance' => $coClearance,
                'submission' => [...$coSubmission, 'Imagem do carimbo de entrada no país'],
            ],
            // só para os países que fazem parte do acordo de residência: a Venezuela fica de fora
            'origins' => ['BR' => [], 'AR' => []],
            'sources' => [$coPage(26970)],
        ] + $co,

        'co_remote' => [
            'layout' => 'remote', 'label' => 'Nômade digital (visto V)', 'ease' => 2, 'work' => true,
            'audience' => 'Quem trabalha à distância só para empresas de fora da Colômbia.',
            'income' => $coWages(3, 'Comprovado nos últimos 3 meses.'),
            'warnings' => ['Não permite receber de pessoa ou empresa na Colômbia.', 'Vale até 2 anos.'],
            'steps' => ['purpose' => ['Carta da empresa estrangeira com o vínculo e a remuneração'], 'means' => ['Extratos bancários dos últimos 3 meses'], 'insurance' => $coInsurance, 'submission' => $coSubmission],
            'sources' => [$coPage(26950), $coWage],
        ] + $co,

        'co_pension' => [
            'layout' => 'income', 'label' => 'Aposentados (visto M)', 'ease' => 2, 'work' => false,
            'audience' => 'Quem recebe aposentadoria de governo ou de fundo privado.',
            'income' => $coWages(3),
            'warnings' => ['Vale até 3 anos.'],
            'steps' => ['means' => ['Certificado da aposentadoria, apostilado'], 'insurance' => $coInsurance, 'clearance' => [...$coClearance, 'Atestado médico'], 'submission' => $coSubmission],
            'sources' => [$coPage(26976), $coWage],
        ] + $co,

        'co_family' => [
            'layout' => 'family', 'label' => 'Cônjuge de colombiano (visto M)', 'ease' => 2, 'work' => true,
            'audience' => 'Quem se casou com cidadão colombiano e vai morar com ele na Colômbia.',
            'warnings' => ['Vale até 3 anos.'],
            'steps' => ['purpose' => ['Registro civil do casamento na Colômbia, emitido há menos de 3 meses', 'Carta e cópia da cédula do cônjuge', 'Procuração do cônjuge', 'Certificado de movimentos migratórios dos dois'], 'submission' => $coSubmission],
            'sources' => [$coPage(26965)],
        ] + $co,

        'co_study' => [
            'layout' => 'study', 'label' => 'Estudos (visto V)', 'ease' => 3,
            'audience' => 'Quem foi admitido em instituição de ensino na Colômbia.',
            'income' => $coWages(10, 'Nos últimos 6 meses, para quem pede por conta própria. Com o apoio de uma instituição, são 3 salários mínimos.'),
            'advantages' => ['Estudantes de pós-graduação podem trabalhar até 20 horas por semana.'],
            'steps' => ['purpose' => ['Certificado de admissão ou matrícula', 'Carta explicando o curso e a estadia'], 'means' => ['Extratos bancários'], 'insurance' => $coInsurance, 'submission' => $coSubmission],
            'sources' => [$coPage(26940), $coWage],
        ] + $co,

        'co_work' => [
            'layout' => 'work', 'label' => 'Trabalho com contrato (visto M)', 'ease' => 3, 'work' => true,
            'audience' => 'Quem foi contratado por empresa na Colômbia.',
            'warnings' => ['Só permite trabalhar no cargo e na empresa do visto.', 'A empresa precisa comprovar receita média de 100 salários mínimos por mês.', 'Vale até 3 anos.'],
            'steps' => ['purpose' => ['Resumo do contrato no formato oficial', 'Carta de motivação do empregador', 'Diploma apostilado ou prova de experiência'], 'means' => ['Extratos bancários do empregador dos últimos 4 meses'], 'submission' => $coSubmission],
            'sources' => [$coPage(26973)],
        ] + $co,

        'co_income' => [
            'layout' => 'income', 'label' => 'Renda própria (visto V rentista)', 'ease' => 4, 'work' => false,
            'audience' => 'Quem recebe renda periódica de fonte lícita e comprovável.',
            'income' => $coWages(10),
            'warnings' => ['Vale até 2 anos.'],
            'steps' => ['purpose' => ['Carta declarando a origem da renda'], 'means' => ['Certificado da entidade que paga a renda'], 'insurance' => $coInsurance, 'clearance' => $coClearance, 'submission' => $coSubmission],
            'sources' => [$coPage(26959), $coWage],
        ] + $co,

        'co_business' => [
            'layout' => 'business', 'label' => 'Sócio de empresa ou investidor (visto M)', 'ease' => 4,
            'audience' => 'Quem abre empresa, compra participação ou imóvel, ou investe na Colômbia.',
            'warnings' => ['Mínimo em salários mínimos: 100 para sócio de empresa, 350 para imóvel e 650 para investimento direto.', 'Vale até 3 anos, enquanto o investimento for mantido.'],
            'steps' => ['purpose' => ['Sócio: carta e prova do capital pago na empresa', 'Investidor: registro do investimento no Banco de la República'], 'means' => ['Extratos bancários'], 'insurance' => $coInsurance, 'submission' => $coSubmission],
            'sources' => [$coPage(26972), $coPage(26979)],
        ] + $co,

        /* ---------------- Estados Unidos ---------------- */

        'us_tn' => [
            'layout' => 'work', 'label' => 'Profissional do acordo USMCA (TN)', 'ease' => 2, 'work' => true,
            'audience' => 'Mexicanos com oferta de emprego em uma das profissões da lista do acordo.',
            'advantages' => ['Não tem sorteio nem cota.', 'Vale até 3 anos e pode ser prorrogado.'],
            'warnings' => ['O cônjuge e os filhos podem acompanhar e estudar, mas não trabalhar.'],
            'steps' => [
                'purpose' => ['Carta da empresa americana com o cargo, a duração e o salário', 'Diploma ou licença exigidos para a profissão'],
                'submission' => $usPetition,
            ],
            'origins' => ['MX' => []],
            'sources' => [$usWorker('tn-usmca-professionals')],
        ] + $us,

        'us_study' => [
            'layout' => 'study', 'label' => 'Estudos (F-1)', 'ease' => 3, 'work' => true,
            'audience' => 'Quem foi aceito em escola ou universidade autorizada pelo governo americano.',
            'advantages' => ['Permite trabalhar até 20 horas por semana no campus durante as aulas.'],
            'warnings' => ['Uma lei de 2025 criou uma taxa extra de pelo menos 250 US$: confirmar se o consulado já cobra.'],
            'steps' => [
                'purpose' => ['Formulário I-20 emitido e assinado pela escola'],
                'means' => ['Prova de dinheiro para o curso e a estadia'],
                'submission' => ['Comprovante da taxa SEVIS (350 US$)', ...$usPetition, 'Taxa do visto (185 US$)'],
            ],
            // a entrada de venezuelanos com visto de estudante está suspensa desde 09/06/2025
            'origins' => array_diff_key($everyoneBut('US'), ['VE' => []]),
            'sources' => [$official('https://studyinthestates.dhs.gov/students/prepare/students-and-the-form-i-20'), $official('https://studyinthestates.dhs.gov/students/work/working-in-the-united-states'), $unofficial('https://usvisa.com/pages/f-1-student-visa'), $usBan],
        ] + $us,

        'us_family' => [
            'layout' => 'family', 'label' => 'Residência por família (green card)', 'ease' => 3, 'work' => true,
            'audience' => 'Cônjuge, filhos, pais e irmãos de americano, ou cônjuge e filhos solteiros de residente permanente.',
            'advantages' => ['Cônjuge, filhos solteiros menores de 21 anos e pais de americano não entram na fila de cotas.'],
            'warnings' => ['Os demais parentes entram em fila por categoria, que pode levar anos.', 'Em agosto de 2026 foi noticiada uma suspensão mundial das entrevistas de visto de imigrante: confirmar se já voltaram.'],
            'arrival' => 'O titular entra já como residente permanente.',
            'steps' => [
                'purpose' => ['Pedido I-130 feito pelo familiar nos Estados Unidos', 'Certidões que provam o parentesco'],
                'means' => ['Declaração de sustento do familiar (I-864)'],
                'clearance' => ['Antecedentes criminais', 'Exame médico com médico credenciado'],
                'submission' => ['Pedido de visto de imigrante e entrevista no consulado'],
            ],
            // a entrada de venezuelanos como imigrantes está suspensa desde 09/06/2025
            'origins' => ['BR' => $usPaused, 'CO' => $usPaused] + array_diff_key($everyoneBut('US'), ['VE' => []]),
            'sources' => [$usPage('family/family-of-us-citizens'), $usPage('i-130'), $usBan, $unofficial('https://immpolicytracking.org/policies/state-department-pauses-visa-applications-for-nationals-of-75-countries/')],
        ] + $us,

        'us_investor' => [
            'layout' => 'business', 'label' => 'Investidor por tratado (E-2)', 'ease' => 4, 'work' => true,
            'audience' => 'Quem vai abrir ou comprar uma empresa nos Estados Unidos e dirigir o negócio.',
            'advantages' => ['Pode ser prorrogado sem limite de vezes.', 'O cônjuge pode trabalhar.'],
            'warnings' => ['A lei fala em investimento substancial, sem valor fixo.', 'É preciso ter pelo menos 50% da empresa ou o controle dela.'],
            'steps' => [
                'purpose' => ['Prova do investimento e da origem do dinheiro', 'Plano de negócios', 'Documentos da empresa que provam o controle'],
                'submission' => $usPetition,
            ],
            // só para países com tratado: Brasil e Venezuela não têm
            'origins' => ['AR' => [], 'CO' => [], 'MX' => []] + $europeans,
            'sources' => [$usWorker('e-2-treaty-investors'), $official('https://travel.state.gov/content/travel/en/us-visas/visa-information-resources/fees/treaty.html'), $unofficial('https://www.nnuimmigration.com/e-2-treaty-countries/'), $unofficial('https://natlawreview.com/article/e-2-visa-requirements-2026')],
        ] + $us,

        'us_transfer' => [
            'layout' => 'business', 'label' => 'Transferência de executivo ou abertura de filial (L-1A)', 'ease' => 4, 'work' => true,
            'audience' => 'Diretores e gerentes transferidos pela empresa, e donos que vão abrir uma filial nos Estados Unidos.',
            'advantages' => ['Não depende de tratado entre os países.', 'O cônjuge pode trabalhar.'],
            'warnings' => ['É preciso ter trabalhado 1 ano seguido na empresa, dentro dos últimos 3.', 'Filial nova: começa com 1 ano. Nos outros casos, 3 anos, com limite de 7.'],
            'steps' => [
                'purpose' => ['Pedido I-129 feito pela empresa nos Estados Unidos', 'Prova da ligação entre as duas empresas', 'Filial nova: contrato do espaço e plano de negócios'],
                'submission' => $usPetition,
            ],
            'sources' => [$usWorker('l-1a-intracompany-transferee-executive-or-manager'), $usBan],
        ] + $us,

        'us_work' => [
            'layout' => 'work', 'label' => 'Profissional com diploma (H-1B, sorteio)', 'status' => 'quota', 'ease' => 5, 'work' => true,
            'audience' => 'Quem tem curso superior e uma empresa americana disposta a entrar no sorteio anual.',
            'warnings' => ['São 65.000 vagas por ano, mais 20.000 para quem tem mestrado nos Estados Unidos. O sorteio favorece salários mais altos.', 'A taxa de 100.000 US$ criada em 2025 está suspensa pela Justiça, mas o governo recorreu.'],
            'steps' => [
                'purpose' => ['Registro da empresa no sorteio e pedido I-129', 'Labor Condition Application aprovada', 'Diploma na área da vaga'],
                'submission' => $usPetition,
            ],
            'sources' => [$usPage('working-in-the-united-states/h-1b-specialty-occupations'), $usBan],
        ] + $us,

        'us_talent' => [
            'layout' => 'work', 'label' => 'Habilidade extraordinária (O-1)', 'ease' => 5, 'work' => true,
            'audience' => 'Quem tem reconhecimento nacional ou internacional em ciência, artes, educação, negócios ou esporte.',
            'advantages' => ['Não tem sorteio nem cota.', 'Vale até 3 anos e pode ser prorrogado.'],
            'steps' => [
                'purpose' => ['Pedido I-129 feito pela empresa ou agente nos Estados Unidos', 'Pelo menos 3 tipos de prova de reconhecimento', 'Parecer de uma entidade da área'],
                'submission' => $usPetition,
            ],
            'sources' => [$usWorker('o-1-visa-individuals-with-extraordinary-ability-or-achievement'), $usBan],
        ] + $us,

        /* ---------------- México ---------------- */

        'mx_family' => [
            'layout' => 'family', 'label' => 'Unidade familiar', 'ease' => 2,
            'audience' => 'Cônjuge, filhos menores e pais de quem tem residência no México.',
            'warnings' => ['Para família de mexicano, a lista de documentos é outra: conferir no consulado.'],
            'steps' => [
                'purpose' => ['Certidão de casamento, união ou nascimento', 'Visto ou cartão de residente do familiar'],
                'means' => ['Prova de renda ou de saldo equivalente a 220 dias de UMA por familiar'],
                'submission' => $mxSubmission,
            ],
            'sources' => [$mxOrlando],
        ] + $mx,

        'mx_study' => [
            'layout' => 'study', 'label' => 'Estudos (mais de 180 dias)', 'ease' => 2,
            'audience' => 'Quem foi aceito em instituição do sistema educativo mexicano.',
            'income' => $dollar(1310, 'month', "Nos últimos 3 meses, ou saldo médio de 13.636 US$. $mxVaries"),
            'steps' => [
                'purpose' => ['Carta de aceitação com curso, datas e custo da matrícula'],
                'means' => ['Extratos com carimbo do banco, do estudante ou dos pais, ou carta de bolsa'],
                'submission' => $mxSubmission,
            ],
            'sources' => [$mxDocs('sandiego/images/visas/espanol/6_Estudiante_mayor_180_dias.pdf')],
        ] + $mx,

        'mx_remote' => [
            'layout' => 'remote', 'label' => 'Trabalho remoto (residente temporário)', 'ease' => 2, 'work' => true,
            'audience' => 'Quem trabalha à distância para empresa de fora do México.',
            'income' => $dollar(4049, 'month', "Livre, nos últimos 6 meses. $mxVaries"),
            'warnings' => ['Não permite receber salário de empresa mexicana sem autorização.'],
            'steps' => [
                'purpose' => ['Carta da empresa com cargo, salário e autorização para trabalhar do México', 'Cópia da identidade de quem assina a carta'],
                'means' => ['Extratos dos últimos 6 meses com carimbo do banco'],
                'submission' => $mxSubmission,
            ],
            'sources' => [$mxSolvency, $mxOrlando],
        ] + $mx,

        'mx_income' => [
            'layout' => 'income', 'label' => 'Renda própria (residente temporário)', 'ease' => 2,
            'audience' => 'Quem tem reservas no banco ou renda mensal para viver no México por mais de 180 dias.',
            'income' => $dollar(4049, 'month', "Nos últimos 6 meses, ou saldo médio de 68.241 US$ nos últimos 12. $mxVaries"),
            'steps' => [
                'means' => ['Extratos de conta ou investimentos dos últimos 12 meses, ou comprovantes de renda dos últimos 6'],
                'submission' => $mxSubmission,
            ],
            'sources' => [$mxSolvency, $mxOrlando, $mxDocs('washington/images/2026/visas/esp/Residente_Temporal.pdf')],
        ] + $mx,

        'mx_pension' => [
            'layout' => 'income', 'label' => 'Aposentados (residente permanente)', 'ease' => 3, 'confidence' => 'partial',
            'audience' => 'Aposentados e pensionistas que querem morar no México de forma permanente.',
            'income' => $dollar(7560, 'month', "Nos últimos 6 meses, ou saldo médio de 303.880 US$ nos últimos 12. $mxVaries"),
            'steps' => [
                'purpose' => ['Comprovante da aposentadoria ou pensão'],
                'means' => ['Extratos da pensão dos últimos 6 meses ou das reservas dos últimos 12'],
                'submission' => $mxSubmission,
            ],
            'sources' => [$mxDocs('sandiego/images/visasespanol2026/7a_Residente_Permanente_por_jubilacion_o_pension.pdf')],
        ] + $mx,

        'mx_work' => [
            'layout' => 'work', 'label' => 'Trabalho com oferta de emprego', 'ease' => 3, 'work' => true, 'confidence' => 'partial',
            'audience' => 'Quem tem oferta de emprego de empresa no México por mais de 180 dias.',
            'warnings' => ['A empresa precisa estar registrada no Instituto Nacional de Migración e pedir antes a autorização.', 'Depois da autorização, há 30 dias úteis para marcar a entrevista no consulado.'],
            'steps' => [
                'purpose' => ['Autorização do Instituto Nacional de Migración com o número do trâmite (NUT)', 'Oferta de emprego com cargo, duração, local e salário'],
                'submission' => $mxSubmission,
            ],
            'sources' => [$official('https://www.inm.gob.mx/static/Tramites/autorizacion_visa_oferta_empleo.pdf'), $official('https://embamex.sre.gob.mx/argentina/index.php/menu-tramites/servicios-a-mexicanos?id=557')],
        ] + $mx,

        'mx_business' => [
            'layout' => 'business', 'label' => 'Investidor (residente temporário)', 'ease' => 4, 'confidence' => 'partial',
            'audience' => 'Quem é sócio de empresa mexicana ou tem negócio ativo no México.',
            'warnings' => ['Participação na empresa: a partir de cerca de 312 mil US$ (consulado de Las Vegas, 2026). O valor muda conforme o consulado.'],
            'steps' => [
                'purpose' => ['Escritura ou certificado da empresa com o valor da participação', 'Prova de atividade no México: contratos, notas, licenças ou empregados registrados'],
                'submission' => $mxSubmission,
            ],
            'sources' => [$mxDocs('lasvegas/images/2026/VISAS2026/VisadeResidenteTemporal2026'), $mxDocs('sandiego/images/visasespanol2026/5g_Temporal_-_Inversionista_solo_espaol.pdf')],
        ] + $mx,
    ],
];
