<?php

namespace Database\Seeders;

use App\Models\Lead;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $salesRep = User::query()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
        ]);

        $lead = Lead::query()->create([
            'name' => 'Green Earth Market',
            'assigned_user_id' => $salesRep->id,
        ]);

        $lead->notes()->createMany([
            [
                'user_id' => $salesRep->id,
                'note' => 'Called buyer, interested in organic line.',
            ],
            [
                'user_id' => $salesRep->id,
                'note' => 'Wants wholesale pricing sheet.',
            ],
        ]);
    }
}
