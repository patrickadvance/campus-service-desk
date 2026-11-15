<?php

namespace Database\Seeders;

use App\Models\RequestCategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class RequestCategorySeeder extends Seeder
{
    /**
     * The categories of maintenance work the university handles.
     *
     * @var array<string, string>
     */
    public const CATEGORIES = [
        'Electrical Fault' => 'Power outages, faulty sockets, switches, lighting and wiring problems.',
        'Furniture Damage' => 'Broken chairs, tables, beds, wardrobes, doors and fittings.',
        'Plumbing & Water' => 'Leaking pipes, blocked drains, faulty taps, toilets and water supply.',
        'Internet & Network' => 'Wi-Fi outages, slow internet, faulty network ports and access points.',
        'Classroom Equipment' => 'Projectors, smart boards, public address systems and lecture hall equipment.',
        'Hostel Maintenance' => 'General repairs in student hostels, including locks, windows and ceilings.',
        'Air Conditioning' => 'Air conditioners and ceiling fans that are faulty, noisy or leaking.',
    ];

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach (self::CATEGORIES as $name => $description) {
            RequestCategory::updateOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name, 'description' => $description, 'is_active' => true],
            );
        }
    }
}
