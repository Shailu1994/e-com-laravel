<?php

namespace Database\Seeders;

use App\Domain\Identity\RoleName;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoUserSeeder extends Seeder
{
    public function run(): void
    {
        $this->user('Super Admin', 'superadmin@example.com', RoleName::SuperAdmin);
        $this->user('Asha Admin', 'admin@example.com', RoleName::Admin);
        $this->user('Kabir Catalog', 'catalog@example.com', RoleName::CatalogManager);
        $this->user('Meera Agent', 'agent@example.com', RoleName::SupportAgent);
        $this->user('Riya Customer', 'customer@example.com', RoleName::Customer);
        $this->user('Arjun Customer', 'customer2@example.com', RoleName::Customer);
        $this->user('Test User', 'test@example.com', RoleName::Customer);
        $this->user('Alice Chat', 'alice@example.com', RoleName::Customer);
        $this->user('Bob Chat', 'bob@example.com', RoleName::Customer);
    }

    private function user(string $name, string $email, RoleName $roleName): void
    {
        $user = User::query()->updateOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ],
        );

        $role = Role::query()->where('name', $roleName)->firstOrFail();
        $user->roles()->sync([$role->id]);
    }
}
