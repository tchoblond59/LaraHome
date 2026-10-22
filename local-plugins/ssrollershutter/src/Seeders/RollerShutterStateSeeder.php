<?php
namespace Tchoblond59\SSRollerShutter\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RollerShutterStateSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        foreach ([30 => 'Volet fermé', 29 => 'Volet ouvert', 31 => 'Etat inconnu'] as $type => $name) {
            if (!DB::table('roller_shutter_states')->where('message_type', $type)->exists()) {
                DB::table('roller_shutter_states')->insert([
                    'name' => $name,
                    'image' => 'https://cdn2.iconfinder.com/data/icons/window-blinds-shades-glyph/64/04_blinds-roller-garage-shutters-512.png',
                    'message_type' => $type,
                ]);
            }
        }
    }
}
