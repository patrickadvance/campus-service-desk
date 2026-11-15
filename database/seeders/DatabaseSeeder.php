<?php

namespace Database\Seeders;

use App\Enums\RoleType;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * The seeders avoid model factories (and therefore Faker, a development
     * dependency) so that they also run on a production deployment.
     * Every demo account uses the password "password".
     */
    public function run(): void
    {
        foreach (RoleType::cases() as $roleType) {
            Role::for($roleType);
        }

        $this->call(RequestCategorySeeder::class);

        $this->createUser('Adaeze Okafor', 'admin@campus.test', RoleType::Administrator, 'Facilities Management', '08031234567');
        $this->createUser('Emeka Nwosu', 'officer@campus.test', RoleType::MaintenanceOfficer, 'Works and Maintenance', '08029876543');
        $this->createUser('Chidi Eze', 'student@campus.test', RoleType::Student, 'Computer Science', '08051112233');
        $this->createUser('Dr. Ngozi Adeyemi', 'staff@campus.test', RoleType::Staff, 'Accounting', '08064445566');

        $this->call(DemoServiceRequestSeeder::class);
    }

    /**
     * Create a verified demo account (or return it when it already exists).
     */
    public static function createUser(string $name, string $email, RoleType $role, ?string $department = null, ?string $phone = null): User
    {
        $user = User::firstOrNew(['email' => $email]);

        if (! $user->exists) {
            $user->fill([
                'name' => $name,
                'department' => $department,
                'phone' => $phone,
                'password' => 'password',
            ]);
            $user->email_verified_at = now();
            $user->assignRole($role)->save();
        }

        return $user;
    }
}
