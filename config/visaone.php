<?php

/**
 * Regras do VisaOne que podem ser ajustadas pelo .env, sem mexer no código.
 */
return [

    /*
     | Assessor que recebe a oferta de todo caso novo (pelo e-mail).
     | Se recusar (ou não existir), o caso vai para outro assessor sorteado.
     | DEFAULT_AGENT_ID (opcional) só é usado se o e-mail estiver vazio.
     | Deixe os dois vazios para voltar à distribuição só aleatória.
     */
    'default_agent_email' => env('DEFAULT_AGENT_EMAIL', 'hellyn.rosa@n2p.com'),
    'default_agent_id' => env('DEFAULT_AGENT_ID'),

    /*
     | Senha inicial de todo usuário novo (cliente que se cadastra pela triagem).
     | ATENÇÃO: com uma senha fixa, qualquer pessoa que saiba o e-mail de um cliente
     | novo consegue entrar na conta dele. Use só em desenvolvimento/testes.
     | Deixe vazio (NEW_USER_PASSWORD=) para voltar a gerar uma senha aleatória.
     */
    'new_user_password' => env('NEW_USER_PASSWORD', '12345678'),

    /*
     | Envio de e-mails aos clientes (hoje, só o da senha inicial). Desligado por enquanto.
     | Para ligar: SEND_EMAILS=true e um servidor de e-mail configurado (MAIL_*).
     | Só use senha aleatória com isto ligado: sem o e-mail, o cliente não a recebe.
     */
    'send_emails' => (bool) env('SEND_EMAILS', false),

    /*
     | Análise de documento com IA (Claude) para pré-preencher o formulário de uma etapa.
     | Por enquanto só na etapa "Dados pessoais". Precisa de ANTHROPIC_API_KEY no .env.
     */
    'document_ai' => [
        'model' => env('DOCUMENT_AI_MODEL', 'claude-opus-5-5'),
        'steps' => ['dados_pessoais'],
    ],

];
