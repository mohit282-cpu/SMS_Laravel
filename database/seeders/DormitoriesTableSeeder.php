<?php
namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DormitoriesTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $data = [
            ['name' => 'Faith Hostel', 'description' => 'Junior Boarding Hostel'],
            ['name' => 'Peace Hostel', 'description' => 'Girls Dormitory Block'],
            ['name' => 'Grace Hostel', 'description' => 'Senior Boarding Hostel'],
            ['name' => 'Success Hostel', 'description' => 'Boys Dormitory Block'],
            ['name' => 'Trust Hostel', 'description' => 'International / Guest Hostel'],
        ];
        foreach ($data as $row) {
            DB::table('dorms')->updateOrInsert(['name' => $row['name']], $row);
        }
    }
}
