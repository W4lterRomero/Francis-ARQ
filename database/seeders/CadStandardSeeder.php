<?php

namespace Database\Seeders;

use App\Models\CadColorStandard;
use Illuminate\Database\Seeder;

class CadStandardSeeder extends Seeder
{
    public function run(): void
    {
        $standards = [
            [
                'name' => 'Rojo',
                'rgb_code' => '165,0,0',
                'hex_preview' => '#A50000',
                'usage_notes' => 'Acotaciones internas/fundaciones/viguetas, aguas negras (AN), refuerzos verticales a altura de ventana o puerta.',
                'applies_to_phases' => ['FUNDACIONES', 'ACOTACIONES', 'HIDRAULICA', 'MODU', 'ENTREPISOS'],
                'sort_order' => 1,
            ],
            [
                'name' => 'Azul (Acotaciones / Modulación)',
                'rgb_code' => '0,63,255',
                'hex_preview' => '#003FFF',
                'usage_notes' => 'Acotación general y refuerzos verticales a altura completa de pared.',
                'applies_to_phases' => ['ACOTACIONES', 'MODU'],
                'sort_order' => 2,
            ],
            [
                'name' => 'Azul (Agua Potable)',
                'rgb_code' => '0,0,255',
                'hex_preview' => '#0000FF',
                'usage_notes' => 'Tubería de agua potable AP.',
                'applies_to_phases' => ['HIDRAULICA'],
                'sort_order' => 3,
            ],
            [
                'name' => 'Gris Medio',
                'rgb_code' => '122,122,122',
                'hex_preview' => '#7A7A7A',
                'usage_notes' => 'Hatch tabla roca, hatch sólido al 50% transparencia, tubos 4x2 y ejes.',
                'applies_to_phases' => ['ELE SECCIONES', 'FUNDACIONES', 'ARQUITECTONICO', 'EST TECH'],
                'sort_order' => 4,
            ],
            [
                'name' => 'Gris Claro',
                'rgb_code' => '212,212,212',
                'hex_preview' => '#D4D4D4',
                'usage_notes' => 'Hatch vertical separación 0,10 no asociativo.',
                'applies_to_phases' => ['CONJUNTOS'],
                'sort_order' => 5,
            ],
            [
                'name' => 'Verde',
                'rgb_code' => '31,127,0',
                'hex_preview' => '#1F7F00',
                'usage_notes' => 'Tubería de aguas grises AG.',
                'applies_to_phases' => ['HIDRAULICA'],
                'sort_order' => 6,
            ],
            [
                'name' => 'Morado',
                'rgb_code' => '159,127,255',
                'hex_preview' => '#9F7FFF',
                'usage_notes' => 'Tubería de aguas lluvias ALL.',
                'applies_to_phases' => ['HIDRAULICA'],
                'sort_order' => 7,
            ],
        ];

        foreach ($standards as $standard) {
            CadColorStandard::withTrashed()->updateOrCreate(
                ['rgb_code' => $standard['rgb_code']],
                [
                    'name' => $standard['name'],
                    'hex_preview' => $standard['hex_preview'],
                    'usage_notes' => $standard['usage_notes'],
                    'applies_to_phases' => $standard['applies_to_phases'],
                    'sort_order' => $standard['sort_order'],
                    'deleted_at' => null,
                ]
            );
        }
    }
}
