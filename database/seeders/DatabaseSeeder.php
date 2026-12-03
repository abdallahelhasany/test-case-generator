<?php

namespace Database\Seeders;

use App\Actions\GenerateTestCases;
use App\Actions\SaveSchema;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    public function run(SaveSchema $save, GenerateTestCases $generate): void
    {
        $password = config('demo.password');
        if (! is_string($password) || $password === '') {
            throw new RuntimeException('Set DEMO_PASSWORD in .env before seeding the demo account.');
        }

        $user = User::updateOrCreate(
            ['email' => config('demo.email')],
            ['name' => 'Demo User', 'password' => Hash::make($password)],
        );

        if ($user->schemas()->exists()) {
            return;
        }

        $schemas = [
            [
                'name' => 'Create user', 'kind' => 'endpoint', 'method' => 'POST', 'path' => '/api/users', 'success_status' => 201,
                'fields' => [
                    ['name' => 'name', 'type' => 'string', 'required' => true, 'min_length' => 2, 'max_length' => 20],
                    ['name' => 'email', 'type' => 'email', 'required' => true, 'unique' => true, 'max_length' => 60],
                    ['name' => 'age', 'type' => 'integer', 'required' => true, 'min' => '18', 'max' => '99'],
                    ['name' => 'role', 'type' => 'enum', 'required' => true, 'enum_values' => ['admin', 'editor', 'viewer']],
                    ['name' => 'birthday', 'type' => 'date', 'min' => '1950-01-01', 'max' => '2008-12-31'],
                    ['name' => 'phone', 'type' => 'phone'],
                    ['name' => 'newsletter', 'type' => 'boolean'],
                ],
            ],
            [
                'name' => 'Checkout form', 'kind' => 'form', 'method' => 'POST', 'path' => '/checkout', 'success_status' => 200,
                'fields' => [
                    ['name' => 'coupon', 'type' => 'string', 'pattern' => '/^[A-Z]{3}-[0-9]{4}$/', 'sample' => 'SAV-2026'],
                    ['name' => 'amount', 'type' => 'decimal', 'required' => true, 'min' => '5.00', 'max' => '5000.00'],
                    ['name' => 'quantity', 'type' => 'integer', 'required' => true, 'min' => '1'],
                    ['name' => 'delivery_date', 'type' => 'date', 'required' => true, 'min' => '2026-06-01', 'max' => '2026-12-31'],
                ],
            ],
        ];

        foreach ($schemas as $data) {
            $schema = $save->handle($user, null, $data);
            $generate->handle($schema);
        }
    }
}
