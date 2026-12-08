<?php
declare(strict_types=1);

namespace Tests\Integration;

use App\Core\Database;
use App\Core\I18n\Translator;
use App\Modules\Maintenance\MaintenanceService as M;

final class MaintenanceTest extends IntegrationTestCase
{
    public function testAddMonthsClampsToMonthEnd(): void
    {
        $this->assertSame('2027-02-28', M::addMonths('2027-01-31', 1));
        $this->assertSame('2028-02-28', M::addMonths('2027-02-28', 12));
        $this->assertSame('2028-02-29', M::addMonths('2028-01-31', 1));
        $this->assertSame('2027-12-15', M::addMonths('2026-12-15', 12));
        $this->assertSame('2031-12-08', M::addMonths('2026-12-08', 60));
    }

    public function testLifecycleAndReminders(): void
    {
        Translator::setLocale('es');
        $tid = (int) Database::value("SELECT id FROM tenants WHERE slug = 'principal'");
        $user = Database::insert('users', [
            'uuid' => self::uuid(), 'tenant_id' => $tid, 'role' => 'client', 'email' => 'mant@example.test',
            'first_name' => 'Marta', 'status' => 'active',
        ]);
        $client = Database::insert('client_profiles', ['tenant_id' => $tid, 'user_id' => $user]);
        $today = date('Y-m-d');

        // Preset sin título ni periodicidad: toma los del preset y la fecha se calcula desde hoy
        [$id, $errors] = M::add($tid, $client, ['preset' => 'boiler'], $today);
        $this->assertSame([], $errors);
        $row = Database::one('SELECT * FROM maintenance_tasks WHERE id = ?', [$id]);
        $this->assertSame('Revisión de la caldera', $row['title']);
        $this->assertSame(12, (int) $row['recurrence_months']);
        $this->assertSame(M::addMonths($today, 12), $row['next_due_on']);

        // Validaciones
        [, $e] = M::add($tid, $client, ['title' => 'X', 'recurrence_months' => '0']);
        $this->assertArrayHasKey('next_due_on', $e, 'Puntual sin fecha');
        [, $e] = M::add($tid, $client, ['title' => 'X', 'recurrence_months' => '500', 'next_due_on' => $today]);
        $this->assertArrayHasKey('recurrence_months', $e);
        [, $e] = M::add($tid, $client, ['title' => 'X', 'next_due_on' => $today, 'item' => self::uuid()]);
        $this->assertArrayHasKey('item', $e);

        // Periódica: al marcarla hecha se reprograma desde hoy
        $this->assertSame(M::addMonths($today, 12), M::complete($tid, $client, $id, $today));
        $this->assertSame($today, Database::value('SELECT last_done_on FROM maintenance_tasks WHERE id = ?', [$id]));

        // Puntual: al marcarla hecha se desactiva
        [$once] = M::add($tid, $client, ['title' => 'Pintar el salón', 'next_due_on' => date('Y-m-d', strtotime('+3 days'))]);
        $this->assertNull(M::complete($tid, $client, $once, $today));
        $this->assertSame(0, (int) Database::value('SELECT is_active FROM maintenance_tasks WHERE id = ?', [$once]));

        // Recordatorio: dentro de la ventana (7 días) se envía una sola vez por fecha
        [$soon] = M::add($tid, $client, ['title' => 'Filtros', 'next_due_on' => date('Y-m-d', strtotime('+5 days')), 'recurrence_months' => '6']);
        [$far] = M::add($tid, $client, ['title' => 'Canalones', 'next_due_on' => date('Y-m-d', strtotime('+40 days'))]);
        $before = (int) Database::value("SELECT COUNT(*) FROM notifications WHERE type = 'maintenance'");
        M::sendReminders($today);
        M::sendReminders($today);
        $sent = Database::all("SELECT ref_id, status FROM notifications WHERE type = 'maintenance' ORDER BY id");
        $this->assertCount($before + 1, $sent);
        $this->assertSame($soon, (int) end($sent)['ref_id']);
        $this->assertSame('sent', end($sent)['status']);
        $this->assertStringContainsString('Recordatorio: Filtros', (string) file_get_contents(storage_path('logs/mail.log')));
        $this->assertNotContains($far, array_map('intval', array_column($sent, 'ref_id')));

        // Otro cliente no puede completar ni borrar la tarea
        $other = Database::insert('client_profiles', ['tenant_id' => $tid, 'user_id' => Database::insert('users', [
            'uuid' => self::uuid(), 'tenant_id' => $tid, 'role' => 'client', 'email' => 'otro@example.test', 'first_name' => 'O', 'status' => 'active',
        ])]);
        $this->assertFalse(M::delete($tid, $other, $soon));
        $this->expectException(\App\Core\HttpException::class);
        M::complete($tid, $other, $soon, $today);
    }
}
