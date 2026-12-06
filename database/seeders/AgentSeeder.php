<?php

namespace Database\Seeders;

use App\Models\AgentProfile;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Garante a assessora da equipe N2P (roda em todo deploy).
 * Ela recebe todos os casos novos (config visaone.default_agent_email).
 * Se ela já existe, a conta (senha, foto) não é sobrescrita; o perfil profissional é atualizado.
 */
class AgentSeeder extends Seeder
{
    public const EMAIL = 'hellyn.rosa@n2p.com';

    public function run(): void
    {
        $user = User::firstOrCreate(
            ['email' => self::EMAIL],
            [
                'name' => 'Hellyn Rosa',
                'password' => Hash::make('12345678'),
                'role' => User::ROLE_AGENT,
                'must_change_password' => false,
            ],
        );

        // Perfil profissional que o cliente vê no card do assessor.
        // Atualizado em todo deploy (não há tela para editar); a foto não é tocada aqui.
        AgentProfile::updateOrCreate(
            ['user_id' => $user->id],
            [
                'birth_date' => '1996-03-10', // 30 anos (a idade é calculada pela data)
                'job_title' => 'Assessor de imigração',
                'specialty' => 'Dupla cidadania portuguesa',
                'years_experience' => 8,
                'languages' => 'Português, Espanhol, Inglês',
                'bio' => 'Há 8 anos acompanha brasileiros no processo de dupla cidadania portuguesa, '
                    .'da organização dos documentos à entrega final. Atendimento próximo, '
                    .'explicações claras e acompanhamento em cada etapa.',
            ],
        );
    }
}
