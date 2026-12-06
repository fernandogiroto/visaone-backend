<?php

namespace Database\Seeders;

use App\Models\AgentProfile;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Garante a assessora da equipe N2P (roda em todo deploy).
 * Ela recebe todos os casos novos (config visaone.default_agent_email).
 * Se ela já existe, nada é sobrescrito: senha e perfil alterados depois continuam valendo.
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

        AgentProfile::firstOrCreate(
            ['user_id' => $user->id],
            [
                'job_title' => 'Assessor de imigração',
                'specialty' => 'Dupla cidadania',
                'years_experience' => 0,
                'languages' => 'Português, Inglês',
                'bio' => 'Assessoria N2P: acompanha o seu processo do início ao fim.',
            ],
        );
    }
}
