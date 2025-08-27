<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\MessageDelivery;

class MessageDeliverySeeder extends Seeder
{
    public function run(): void
    {
        // Örnek pending kayıtlar (DB hazırmış gibi simüle eder)
        $rows = [
            ['recipient_phone' => '+905551112233', 'content' => 'Merhaba A', 'status' => 'pending'],
            ['recipient_phone' => '+905554445566', 'content' => 'Merhaba B', 'status' => 'pending'],
            ['recipient_phone' => '+905559998877', 'content' => 'Merhaba C', 'status' => 'pending'],
             ['recipient_phone' => '+905559998878', 'content' => 'Merhaba D', 'status' => 'pending'],
              ['recipient_phone' => '+905559998879', 'content' => 'Merhaba E', 'status' => 'pending'],
               ['recipient_phone' => '+905559998870', 'content' => 'Merhaba F', 'status' => 'pending'],
        ];

        foreach ($rows as $r) {
            MessageDelivery::create($r);
        }
    }
}
