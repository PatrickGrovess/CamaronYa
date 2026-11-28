<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Contract;
use App\Models\JobOffer;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local') || ! filter_var(env('SEED_DEMO', 'true'), FILTER_VALIDATE_BOOL)) return;

        $categoryNames = [
            ['Construcción y Oficios', 'hammer', 'Plomería, electricidad, pintura y reparaciones.'],
            ['Servicios Generales y Domésticos', 'house', 'Limpieza, jardinería y mantenimiento del hogar.'],
            ['Motorizados y Repartidores', 'bike', 'Entregas, mandados y mensajería local.'],
            ['Hostelería y Fondas', 'utensils', 'Cocina, atención al cliente y eventos.'],
            ['Transporte y Conductores', 'car', 'Traslados, mudanzas y conducción profesional.'],
            ['Seguridad y Custodia', 'shield', 'Vigilancia y apoyo para eventos.'],
            ['Tecnología y Soporte', 'laptop', 'Soporte técnico, redes y reparación de equipos.'],
        ];
        $categories = [];
        foreach ($categoryNames as [$name, $icon, $description]) {
            $category = Category::firstOrCreate(['slug' => Str::slug($name)], ['name' => $name, 'icon' => $icon, 'description' => $description, 'is_active' => true]);
            $categories[] = $category;
        }

        $user = function (string $email, string $name, string $role, string $password = 'Demo2026!') {
            $item = User::firstOrNew(['email' => $email], ['name' => $name, 'phone' => '+507 6000-0000', 'password' => Hash::make($password)]);
            if (! $item->exists) $item->forceFill(['role' => $role, 'status' => 'active', 'email_verified_at' => now()])->save();
            return $item;
        };
        $demoAdmin = $user('admin@camaronya.test', 'Administración Camarón Ya', 'admin');
        $demoClient = $user('cliente@camaronya.test', 'María González', 'client');
        $demoWorker = $user('trabajador@camaronya.test', 'Carlos Rodríguez', 'worker');

        $workerNames = ['Ana Castillo', 'Luis Herrera', 'Sofía Méndez', 'José Batista', 'Camila Ortega', 'Miguel Paredes', 'Valeria Gómez', 'Andrés Ríos', 'Daniela Ávila'];
        $workers = [$demoWorker];
        foreach ($workerNames as $index => $name) $workers[] = $user('trabajador'.($index + 2).'@camaronya.test', $name, 'worker');
        foreach ($workers as $index => $worker) {
            $profile = $worker->workerProfile()->firstOrCreate([], ['category_id' => $categories[$index % count($categories)]->id,
                'biography' => ['Soy plomero y electricista con experiencia en hogares y comercios.', 'Realizo limpieza y mantenimiento con atención al detalle.',
                    'Técnico responsable, puntual y enfocado en resolver cada trabajo.', 'Me especializo en reparaciones y servicio al cliente.'][$index % 4],
                'experience_years' => 2 + ($index % 9), 'province' => ['Panamá', 'Panamá Oeste', 'Colón', 'Chiriquí'][$index % 4],
                'location' => ['Bella Vista', 'San Miguelito', 'Arraiján', 'David'][$index % 4], 'hourly_rate' => number_format(9 + $index * 1.25, 2, '.', ''),
                'availability' => true]);
            if ($profile->wasRecentlyCreated) $profile->forceFill(['is_verified' => $index % 3 !== 2])->save();
        }
        $clientNames = ['Carlos Mendoza', 'Isabel Navarro', 'Roberto Salas', 'Elena Quintero', 'Gabriel Vega'];
        $clients = [$demoClient];
        foreach ($clientNames as $index => $name) $clients[] = $user('cliente'.($index + 2).'@camaronya.test', $name, 'client');

        $titles = ['Reparación de fuga en cocina', 'Pintura de apartamento', 'Instalación de luminarias', 'Limpieza profunda de casa', 'Jardinería para patio familiar',
            'Entrega de documentos en Obarrio', 'Apoyo de cocina para evento', 'Mudanza de oficina pequeña', 'Mantenimiento de aire acondicionado',
            'Reparación de computadora portátil', 'Instalación de cámara de seguridad', 'Conductor para traslado ejecutivo', 'Pintura de local comercial',
            'Revisión de cableado eléctrico', 'Mantenimiento de jardín'];
        $offerStates = ['open', 'open', 'open', 'open', 'open', 'open', 'open', 'open', 'assigned', 'in_progress', 'in_progress', 'completed', 'cancelled', 'open', 'open'];
        foreach ($titles as $index => $title) {
            $client = $clients[$index % count($clients)]; $worker = $workers[($index + 1) % count($workers)];
            $offer = $client->jobOffers()->firstOrCreate(['title' => $title], ['category_id' => $categories[$index % count($categories)]->id,
                'description' => "Buscamos una persona calificada para realizar {$title}. El lugar está listo y coordinaremos los detalles directamente con el profesional.",
                'province' => ['Panamá', 'Panamá Oeste', 'Colón', 'Chiriquí'][$index % 4], 'location' => ['Bella Vista', 'San Francisco', 'Arraiján', 'David'][$index % 4],
                'budget' => number_format(25 + $index * 7.5, 2, '.', ''), 'scheduled_date' => now()->addDays(5 + $index)->toDateString(),
                'requirements' => 'Experiencia demostrable y puntualidad.', 'status' => $offerStates[$index]]);

            $contractStatus = match ($index) { 8 => 'assigned', 9 => 'in_progress', 10 => 'awaiting_confirmation', 11 => 'completed', default => null };
            if ($contractStatus) {
                $application = $offer->applications()->firstOrCreate(['worker_id' => $worker->id], ['message' => 'Tengo experiencia en este tipo de servicio y disponibilidad para la fecha indicada.', 'status' => 'accepted']);
                $contract = Contract::firstOrCreate(['job_offer_id' => $offer->id], ['application_id' => $application->id, 'client_id' => $client->id, 'worker_id' => $worker->id,
                    'agreed_amount' => $offer->budget, 'status' => $contractStatus, 'completed_at' => $contractStatus === 'completed' ? now()->subDay() : null]);
                $cents = (int) round(((float) $offer->budget) * 100); $clientFee = intdiv($cents * 8 + 50, 100); $workerFee = intdiv($cents * 4 + 50, 100);
                $contract->payment()->firstOrCreate([], ['amount' => number_format($cents / 100, 2, '.', ''), 'client_fee' => number_format($clientFee / 100, 2, '.', ''),
                    'worker_fee' => number_format($workerFee / 100, 2, '.', ''), 'platform_commission' => number_format(($clientFee + $workerFee) / 100, 2, '.', ''),
                    'worker_amount' => number_format(($cents - $workerFee) / 100, 2, '.', ''), 'status' => 'simulated', 'mode' => 'demo']);
                if ($contractStatus === 'completed') $contract->review()->firstOrCreate(['reviewer_id' => $client->id],
                    ['reviewed_user_id' => $worker->id, 'rating' => 5, 'comment' => 'Trabajo puntual y de excelente calidad.']);
                $other = $workers[($index + 2) % count($workers)];
                $offer->applications()->firstOrCreate(['worker_id' => $other->id], ['message' => 'Estoy disponible y cuento con experiencia relacionada.', 'status' => 'rejected']);
            } elseif ($offer->status === 'open') {
                foreach ([$worker, $workers[($index + 2) % count($workers)]] as $candidate) $offer->applications()->firstOrCreate(['worker_id' => $candidate->id],
                    ['message' => 'Me interesa el servicio y puedo realizarlo en la fecha propuesta.', 'status' => 'pending']);
            }
        }
    }
}
