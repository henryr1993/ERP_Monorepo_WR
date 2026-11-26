<?php

namespace App\Console\Commands;

use App\Core\Models\User;
use App\Core\Services\TotpService;
use Illuminate\Console\Command;

class ActivarMfa extends Command
{
    protected $signature = 'erp:mfa {email : Correo del usuario} {--desactivar : Quita el 2FA del usuario}';

    protected $description = 'Activa (o desactiva) la verificacion en dos pasos (TOTP) de un usuario';

    public function handle(TotpService $totp): int
    {
        $user = User::where('email', $this->argument('email'))->first();
        if (! $user) {
            $this->error('No existe un usuario con ese correo.');

            return self::FAILURE;
        }

        if ($this->option('desactivar')) {
            $user->forceFill(['two_factor_secret' => null, 'two_factor_confirmed_at' => null])->save();
            $this->info("2FA desactivado para {$user->email}.");

            return self::SUCCESS;
        }

        $secreto = $totp->generarSecreto();
        $user->forceFill(['two_factor_secret' => $secreto, 'two_factor_confirmed_at' => now()])->save();

        $this->info("2FA activado para {$user->email}.");
        $this->line('Agregue esta cuenta en su app autenticadora (Google/Microsoft Authenticator, Authy...):');
        $this->line('  Clave manual : '.trim(chunk_split($secreto, 4, ' ')));
        $this->line('  URI otpauth  : '.$totp->uri($secreto, $user->email, config('app.name', 'ERP')));
        $this->warn('Guarde la clave en un lugar seguro: no se vuelve a mostrar.');

        return self::SUCCESS;
    }
}
