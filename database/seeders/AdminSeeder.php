<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use RuntimeException;
use Throwable;

/**
 * Creates or updates the admin account from ADMIN_NAME, ADMIN_EMAIL, and ADMIN_PASSWORD in .env.
 * Run it again after changing ADMIN_PASSWORD: php artisan db:seed --class=AdminSeeder
 */
class AdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $admin = [
            'name' => config('admin.name'),
            'email' => Str::lower(trim((string) config('admin.email'))),
            'password' => config('admin.password'),
        ];

        // The password check against known data breaches (uncompromised) passes silently
        // when the service cannot be reached, so say so instead of hiding it.
        if (! $this->breachCheckReachable()) {
            $this->command?->warn('Could not reach api.pwnedpasswords.com, so the password was not checked against known breaches.');
        }

        // 16 to 128 characters with no composition rules, and not in a known breach
        // (NIST SP 800-63B-4). The messages never include the password itself.
        $validator = Validator::make($admin, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email:rfc', 'max:254'],
            'password' => ['required', 'string', Password::min(16)->max(128)->uncompromised()],
        ], [], [
            'name' => 'ADMIN_NAME',
            'email' => 'ADMIN_EMAIL',
            'password' => 'ADMIN_PASSWORD',
        ]);

        if ($validator->fails()) {
            throw new RuntimeException('Admin account not created: '.implode(' ', $validator->errors()->all()));
        }

        // The password is hashed by the model's "hashed" cast (Argon2id when HASH_DRIVER=argon2id).
        $user = User::updateOrCreate(
            ['email' => $admin['email']],
            ['name' => $admin['name'], 'password' => $admin['password']],
        );

        $user->forceFill(['is_admin' => true])->save();

        $this->command?->info("Admin account ready: {$admin['email']}");
    }

    /**
     * Whether the breach-check service answers. The request uses a fixed prefix that is
     * unrelated to the admin password.
     */
    private function breachCheckReachable(): bool
    {
        try {
            return Http::timeout(15)->get('https://api.pwnedpasswords.com/range/21BD1')->successful();
        } catch (Throwable) {
            return false;
        }
    }
}
