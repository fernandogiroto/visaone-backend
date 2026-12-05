<?php

/**
 * Regras do VisaOne que podem ser ajustadas pelo .env, sem mexer no código.
 */
return [

    /*
     | Agente que recebe a oferta de todo caso novo.
     | Se ele recusar (ou não existir), o caso vai para outro agente sorteado.
     | Deixe vazio (DEFAULT_AGENT_ID=) para voltar à distribuição só aleatória.
     */
    'default_agent_id' => env('DEFAULT_AGENT_ID', 1),

    /*
     | Senha inicial de todo usuário novo (cliente que se cadastra pela triagem).
     | ATENÇÃO: com uma senha fixa, qualquer pessoa que saiba o e-mail de um cliente
     | novo consegue entrar na conta dele. Use só em desenvolvimento/testes.
     | Deixe vazio (NEW_USER_PASSWORD=) para voltar a gerar uma senha aleatória.
     */
    'new_user_password' => env('NEW_USER_PASSWORD', '12345678'),

    /*
     | Análise de documento com IA (Claude) para pré-preencher o formulário de uma etapa.
     | Por enquanto só na etapa "Dados pessoais". Precisa de ANTHROPIC_API_KEY no .env.
     */
    'document_ai' => [
        'model' => env('DOCUMENT_AI_MODEL', 'claude-opus-5-5'),
        'steps' => ['dados_pessoais'],
    ],

];
