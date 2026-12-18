<?php
namespace App\Console\Commands;

use App\Models\Customer;
use App\Models\Employee;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

use function Laravel\Prompts\password;

class SetSeedPasswords extends Command
{
    protected $signature = 'veygo:set-seed-passwords {--password= : Avoid this option, it can end up in shell history}';
    protected $description = 'Replace the default seeded password "password" on every account that still uses it';

    public function handle(): int
    {
        $new = $this->option('password') ?: password('New password (12+ characters)', required: true, validate: fn ($v) => strlen($v) < 12 ? 'Use at least 12 characters.' : null);
        if (strlen($new) < 12) { $this->error('Use at least 12 characters.'); return self::FAILURE; }
        if (! $this->option('password') && $new !== password('Repeat the password', required: true)) { $this->error('The passwords do not match.'); return self::FAILURE; }
        $hash = Hash::make($new);
        $count = 0;
        foreach ([Employee::class, Customer::class] as $model) {
            // The seeder used one hash for every account, so one check finds the untouched ones.
            $sample = $model::first();
            if ($sample && Hash::check('password', $sample->password)) $count += $model::where('password', $sample->password)->update(['password'=>$hash]);
        }
        $this->info("Updated $count accounts that still used the default password.");
        return self::SUCCESS;
    }
}
