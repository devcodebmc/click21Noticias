<?php

namespace Database\Seeders;

use App\Models\Contest;
use App\Models\ContestEntry;
use Illuminate\Database\Seeder;
use RuntimeException;

class LocalContestSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production')) {
            throw new RuntimeException('El contenido ficticio de concursos no se puede insertar en producción.');
        }

        $contests = [
            [
                'title' => 'Un desayuno para compartir en Café Lumbre',
                'slug' => 'concurso-desayuno-cafe-lumbre',
                'sponsor_name' => 'Café Lumbre',
                'prize' => 'Desayuno completo para dos personas con café de especialidad',
                'description' => 'Participa antes del cierre de la convocatoria. El resultado se anunciará en Click 21 Noticias y la persona ganadora recibirá una notificación por correo.',
                'image_path' => 'https://images.unsplash.com/photo-1509042239860-f550ce710b93?auto=format&fit=crop&w=1200&q=85',
                'entry_count' => 10,
                'max_entries' => 30,
            ],
            [
                'title' => 'Lecturas para descubrir en Librería La Pluma',
                'slug' => 'concurso-lecturas-libreria-la-pluma',
                'sponsor_name' => 'Librería La Pluma',
                'prize' => 'Paquete de tres libros de autores independientes',
                'description' => 'Regístrate con tus datos y conserva tu folio. La participación no requiere suscribirse al boletín.',
                'image_path' => 'https://images.unsplash.com/photo-1521587760476-6c12a4b040da?auto=format&fit=crop&w=1200&q=85',
                'entry_count' => 20,
                'max_entries' => 40,
            ],
            [
                'title' => 'Una noche de tacos en Taquería El Andén',
                'slug' => 'concurso-noche-taqueria-el-anden',
                'sponsor_name' => 'Taquería El Andén',
                'prize' => 'Cena para cuatro personas con bebidas',
                'description' => 'La convocatoria estará abierta hasta la fecha de cierre indicada. El folio identifica cada participación durante el sorteo.',
                'image_path' => 'https://images.unsplash.com/photo-1565299585323-38d6b0865b47?auto=format&fit=crop&w=1200&q=85',
                'entry_count' => 30,
                'max_entries' => 50,
            ],
            [
                'title' => 'Renueva tu estilo en Estudio Norte',
                'slug' => 'concurso-estudio-norte',
                'sponsor_name' => 'Estudio Norte',
                'prize' => 'Corte, arreglo de barba y kit de cuidado personal',
                'description' => 'Completa tu registro antes del cierre y guarda tu folio. Para recibir el premio, los datos deberán coincidir con el perfil social registrado.',
                'image_path' => 'https://images.unsplash.com/photo-1585747860715-2ba37e788b70?auto=format&fit=crop&w=1200&q=85',
                'entry_count' => 40,
                'max_entries' => 60,
            ],
            [
                'title' => 'Pases dobles para una noche acústica en Foro Bruma',
                'slug' => 'concurso-noche-acustica-foro-bruma',
                'sponsor_name' => 'Foro Bruma',
                'prize' => 'Dos pases dobles para una presentación acústica',
                'description' => 'Regístrate para participar y revisa el resultado al cierre de la convocatoria. La persona ganadora será notificada por correo.',
                'image_path' => 'https://images.unsplash.com/photo-1459749411175-04bf5292ceea?auto=format&fit=crop&w=1200&q=85',
                'entry_count' => 50,
                'max_entries' => 70,
            ],
        ];

        $firstNames = [
            'Adriana', 'Alberto', 'Alejandra', 'Andrea', 'Andrés',
            'Brenda', 'Bruno', 'Camila', 'Daniela', 'Diego',
            'Elena', 'Emiliano', 'Fernanda', 'Gabriel', 'Héctor',
            'Iván', 'Javier', 'Lucía', 'Mariana', 'Mateo',
        ];
        $lastNames = [
            'Aguilar', 'Castillo', 'Cruz', 'Díaz', 'Flores',
            'García', 'Gómez', 'Herrera', 'López', 'Mendoza',
        ];

        foreach ($contests as $contestIndex => $contestData) {
            $contest = Contest::firstOrCreate(
                ['slug' => $contestData['slug']],
                [
                    'title' => $contestData['title'],
                    'sponsor_name' => $contestData['sponsor_name'],
                    'prize' => $contestData['prize'],
                    'description' => $contestData['description'],
                    'image_path' => $contestData['image_path'],
                    'max_entries' => $contestData['max_entries'],
                    'starts_at' => now()->subDay(),
                    'ends_at' => now()->addDays(30),
                    'is_active' => true,
                ],
            );

            for ($entryNumber = 1; $entryNumber <= $contestData['entry_count']; $entryNumber++) {
                $firstName = $firstNames[($entryNumber - 1) % count($firstNames)];
                $lastName = $lastNames[(int) floor(($entryNumber - 1) / count($firstNames))];
                $network = ($entryNumber + $contestIndex) % 2 === 0 ? 'instagram' : 'facebook';
                $networkPrefix = $network === 'instagram' ? 'ig' : 'fb';
                $number = str_pad((string) $entryNumber, 3, '0', STR_PAD_LEFT);
                $contestNumber = $contestIndex + 1;

                ContestEntry::firstOrCreate(
                    [
                        'contest_id' => $contest->id,
                        'email' => "participante.{$number}.concurso.{$contestNumber}@example.test",
                    ],
                    [
                        'participant_name' => "{$firstName} {$lastName}",
                        'social_network' => $network,
                        'facebook_handle' => "@click21.{$networkPrefix}.{$contestNumber}.{$number}",
                        'ticket_code' => "C21-{$contestNumber}{$number}",
                    ],
                );
            }
        }
    }
}
