<?php

namespace Database\Seeders;

use App\Models\PhaseTemplate;
use App\Models\TaskTemplate;
use App\Support\RgbHelper;
use Illuminate\Database\Seeder;

class TemplateChecklistSeeder extends Seeder
{
    public function run(): void
    {
        $phases = [
            [
                'code' => 'MEMBRETE',
                'name' => 'Membretes y Carátulas',
                'color_hex' => '#10b981',
                'tasks' => [
                    'Verificar cada viewport y bloquear',
                    'Verificar títulos',
                    'Verificar número de hoja',
                    'Verificar contenido de hoja',
                    'Añadir notas técnicas a hoja índice',
                    'Verificar datos de proyecto',
                    'Verificar norte',
                    'Agregar logo',
                ],
            ],
            [
                'code' => 'ARQUITECTONICO',
                'name' => 'Planta Arquitectónica',
                'color_hex' => '#10b981',
                'tasks' => [
                    'Textos',
                    'NPT',
                    'Hatch sólido negro',
                    'Hatch paredes tabla roca (True Color 122,122,122)',
                    'Ejes',
                    'Acotaciones de ejes',
                    'Símbolos de ejes',
                    'Símbolos de cortes',
                    'Añadir plano 1:50 (puede variar según dimensión de proyecto)',
                    'Verificar huecos en módulos de 20 en 20 cm',
                    'Título',
                ],
            ],
            [
                'code' => 'ELE SECCIONES',
                'name' => 'Elevaciones y Secciones',
                'color_hex' => '#10b981',
                'tasks' => [
                    'Textos',
                    'NPT',
                    'Hatch sólido negro',
                    'Hatch paredes tabla roca (True Color 122,122,122, 45 grados)',
                    'Ejes',
                    'Acotaciones de ejes',
                    'Símbolos de ejes',
                    'Añadir plano 1:50 (puede variar según dimensión de proyecto)',
                    'Símbolo de acabados de puertas',
                    'Símbolo de acabados de ventanas',
                    'Símbolo de acabados de paredes',
                    'Notas técnicas',
                    'Cuadro de puertas',
                    'Cuadro de ventanas',
                ],
            ],
            [
                'code' => 'FUNDACIONES',
                'name' => 'Fundaciones y Detalles',
                'color_hex' => '#10b981',
                'tasks' => [
                    'Delimitación de zapatas',
                    'Delimitación de nervios',
                    'Delimitación de soleras',
                    'Acotaciones (True Color 165,0,0)',
                    'Textos',
                    'NPT',
                    'Hatch sólido (True Color 122,122,122, transparencia 50%)',
                    'Ejes acotados',
                    'Verificar detalles de zapata Z-1 perfil y planta',
                    'Verificar detalle de nervios N-1',
                    'Verificar detalle de nervios N-2',
                    'Verificar detalle de nervios N-3',
                    'Verificar detalle de nervios N-4',
                    'Verificar detalles de SF-1',
                    'Verificar detalles de SF-2',
                    'Verificar detalles de SF-3',
                    'Añadir detalles a hoja escalas 1:20, 1:10',
                    'Añadir plano escala sugerida 1:50',
                    'Añadir detalle de refuerzo superior de puertas',
                    'Añadir detalle de pared tipo',
                    'Añadir detalle juntas de paredes',
                    'Añadir detalle de viga',
                ],
            ],
            [
                'code' => 'MODU',
                'name' => 'Modulación de Bloques',
                'color_hex' => '#10b981',
                'tasks' => [
                    'Modulación de bloques',
                    'Nervios',
                    'Añadir refuerzos verticales rojos altura de ventana o puerta (165,0,0) y azules (0,63,255) altura completa de pared',
                    'Acotaciones generales de pared a pared',
                    'Textos',
                    'NPT',
                    'Ejes acotados',
                    'Añadir plano escala sugerida 1:50',
                    'Añadir nota de identificación de refuerzos verticales y alturas',
                ],
            ],
            [
                'code' => 'ENTREPISOS',
                'name' => 'Entrepisos y Losas',
                'color_hex' => '#10b981',
                'tasks' => [
                    'Delimitación de viga',
                    'Símbolos de viga VP-1',
                    'Símbolos de viga VP-2',
                    'Símbolo de losa densa',
                    'Símbolo de vigueta VT-15',
                    'Modulación de viguetas',
                    'Acotación de viguetas (True Color 165,0,0)',
                    'Acotación general de viga a viga',
                    'Ejes acotados',
                    'Nivel de piso NPT',
                    'Añadir detalle de vigas, escala 1:20',
                    'Añadir detalle de viguetas VT-15',
                ],
            ],
            [
                'code' => 'ACABADOS',
                'name' => 'Acabados y Cuadros',
                'color_hex' => '#10b981',
                'tasks' => [
                    'Símbolo de puertas',
                    'Símbolo de ventanas',
                    'Símbolo de encielados',
                    'Símbolo de pisos',
                    'Símbolo de paredes',
                    'Actualizar cuadro de puertas',
                    'Actualizar cuadro de ventanas',
                    'Actualizar cuadro de encielados',
                    'Actualizar cuadro de pisos',
                    'Actualizar cuadro de paredes',
                    'Textos',
                    'NPT',
                    'Añadir a hoja escala 1:50',
                ],
            ],
            [
                'code' => 'ACOTACIONES',
                'name' => 'Acotaciones',
                'color_hex' => '#10b981',
                'tasks' => [
                    'Acotación general azul (True Color 0,63,255)',
                    'Acotaciones internas rojas (True Color 165,0,0)',
                    'Textos',
                    'NPT',
                    'Ejes acotados',
                    'Hatch en paredes',
                    'Añadir plano 1:50 a hoja',
                ],
            ],
            [
                'code' => 'ELECTRICO',
                'name' => 'Instalaciones Eléctricas',
                'color_hex' => '#10b981',
                'tasks' => [
                    'Añadir símbolos de luminarias',
                    'Añadir símbolos de tomacorrientes',
                    'Añadir tiras LED',
                    'Añadir tablero general',
                    'Añadir notas técnicas',
                    'Añadir altura de tomacorriente',
                    'Añadir tomacorriente en encielados',
                    'Añadir a hoja escala 1:50',
                    'Añadir cuadro de simbología',
                    'Añadir conexiones línea punteada hidden',
                ],
            ],
            [
                'code' => 'HIDRAULICA',
                'name' => 'Instalaciones Hidráulicas',
                'color_hex' => '#10b981',
                'tasks' => [
                    'Añadir símbolos de agua potable',
                    'Añadir símbolos de aguas grises',
                    'Añadir símbolos de aguas negras',
                    'Añadir respirador 2" PVC para aguas negras cerca de sanitario',
                    'Añadir respirador para ducha 1 1/2"',
                    'Añadir sifones en duchas',
                    'Añadir porcentajes de pendientes',
                    'Añadir textos de tuberías',
                    'Añadir cuadro de simbología',
                    'Añadir conexiones línea punteada hidden True Color: azul AP (0,0,255), rojo AN (165,0,0), verde AG (31,127,0), morado ALL (159,127,255)',
                    'Añadir tubería de aguas lluvias',
                ],
            ],
            [
                'code' => 'ENCIELADOS',
                'name' => 'Planta de Encielados',
                'color_hex' => '#10b981',
                'tasks' => [
                    'Añadir símbolos de luminarias',
                    'Añadir registros',
                    'Añadir canalización y registros WiFi',
                    'Añadir cámaras de seguridad',
                    'Acotar en eje X, Y luminarias en encielado, siempre intervalos de 10 cm',
                    'Textos',
                    'NPT',
                ],
            ],
            [
                'code' => 'EST TECH',
                'name' => 'Estructura de Techos',
                'color_hex' => '#10b981',
                'tasks' => [
                    'Tubos 6x2 hatch negro',
                    'Tubos 4x2 hatch gris (True Color 122,122,122)',
                    'Tubos 2x2 sin hatch',
                    'Notas sobre cada tubo',
                    'Acotaciones sobre cada tubo',
                    'Porcentaje de pendiente y dirección',
                    'NPT',
                    'Textos',
                    'Ejes en True Color 122,122,122',
                    'Añadir a hoja escala 1:50',
                ],
            ],
            [
                'code' => 'CONJUNTOS',
                'name' => 'Plano de Conjunto',
                'color_hex' => '#10b981',
                'tasks' => [
                    'Hatch vertical 0,10 separación, no asociativo (True Color 212,212,212)',
                    'Agregar canales de aluminio o concreto',
                    'Agregar porcentaje de pendiente en canales',
                    'Agregar bajadas de aguas lluvias',
                    'Porcentaje de pendiente y dirección',
                    'NPT',
                    'Textos',
                    'Añadir a hoja escala 1:50',
                ],
            ],
        ];

        foreach ($phases as $pIndex => $phaseData) {
            $phaseTemplate = PhaseTemplate::withTrashed()->updateOrCreate(
                ['code' => $phaseData['code']],
                [
                    'name' => $phaseData['name'],
                    'color_hex' => $phaseData['color_hex'],
                    'sort_order' => $pIndex,
                    'is_active' => true,
                    'deleted_at' => null,
                ]
            );

            foreach ($phaseData['tasks'] as $tIndex => $title) {
                $scale = null;
                if (preg_match('/(1:\d+(?:,\s*1:\d+)?)/', $title, $m)) {
                    $scale = $m[1];
                }

                TaskTemplate::withTrashed()->updateOrCreate(
                    [
                        'phase_template_id' => $phaseTemplate->id,
                        'sort_order' => $tIndex,
                    ],
                    [
                        'title' => $title,
                        'default_scale' => $scale,
                        'rgb_tokens' => RgbHelper::extractFromText($title),
                        'is_active' => true,
                        'deleted_at' => null,
                    ]
                );
            }
        }
    }
}
