<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class MakeAdmin extends Command
{
    protected $signature = 'altoque:make-admin {email : Email of the existing account} {--revoke : Remove admin access}';

    protected $description = 'Grant or revoke admin dashboard access for an existing account';

    public function handle(): int
    {
        $user = User::where('email', $this->argument('email'))->first();

        if (! $user) {
            $this->error('No user found with that email.');

            return self::FAILURE;
        }

        $user->forceFill(['is_admin' => ! $this->option('revoke')])->save();

        $this->info(($user->is_admin ? 'Admin access granted to ' : 'Admin access revoked from ').$user->email.'.');

        return self::SUCCESS;
    }
}
