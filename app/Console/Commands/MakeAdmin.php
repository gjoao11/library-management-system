<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

/**
 * Dá (ou, com --revoke, tira) o papel de administrador de uma conta que já
 * existe. É o caminho para o primeiro admin num banco que não veio do seeder.
 */
class MakeAdmin extends Command
{
    protected $signature = 'app:make-admin {username : Usuário da conta} {--revoke : Tira o papel em vez de dar}';

    protected $description = 'Dá ou tira o papel de administrador de uma conta de bibliotecário';

    public function handle(): int
    {
        $user = User::where('username', $this->argument('username'))->first();
        if ($user === null) {
            $this->error("User {$this->argument('username')} not found.");

            return self::FAILURE;
        }

        $user->is_admin = ! $this->option('revoke');
        $user->save();

        $this->info($user->is_admin
            ? "{$user->username} is now an administrator."
            : "{$user->username} is no longer an administrator.");

        return self::SUCCESS;
    }
}
