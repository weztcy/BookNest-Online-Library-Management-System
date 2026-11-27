<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\BookCopy;
use App\Models\Fine;
use App\Models\Loan;
use App\Models\LoanItem;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\MassiveDummySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MassiveDummySeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_dataset_preserves_originals_is_repeatable_and_supports_business_queries(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-22 07:00:00', 'UTC'));
        try {
            config(['app.demo_password' => 'BookNestTest123', 'dummy.books' => 90, 'dummy.members' => 120,
                'dummy.history_days' => 65, 'dummy.daily_loans' => 3, 'dummy.current_members' => 16, 'dummy.incidents' => 24]);
            $this->seed();
            $tables = ['users', 'roles', 'books', 'book_copies', 'loans', 'loan_items', 'reservations', 'library_settings', 'audit_logs'];
            $originals = [];
            foreach ($tables as $table) {
                $originals[$table] = DB::table($table)->get()->keyBy('id')->toArray();
            }
            $this->seed(MassiveDummySeeder::class);
            foreach ($originals as $table => $rows) {
                foreach ($rows as $id => $row) {
                    $this->assertEquals($row, DB::table($table)->find($id), 'Original row changed: '.$table.':'.$id);
                }
            }
            $this->assertSame(450, BookCopy::where('inventory_code', 'like', 'DUMMY-BN-%')->count());
            $this->assertGreaterThan(180, Loan::count());
            $this->assertGreaterThan(0, Fine::count());
            $this->assertSame(0, DB::table('loan_items as i')->join('book_copies as c', 'c.id', '=', 'i.active_copy_id')
                ->where('c.inventory_code', 'like', 'DUMMY-BN-%')->whereNotNull('i.returned_at')->count());
            foreach (Fine::with('payments')->get() as $fine) {
                $this->assertSame((int) $fine->paid, (int) $fine->payments->sum('amount'));
                $this->assertLessThanOrEqual($fine->amount, $fine->paid);
            }
            foreach (LoanItem::whereNotNull('returned_at')->get() as $item) {
                $this->assertTrue($item->returned_at->gte($item->borrowed_at));
                $this->assertNull($item->active_copy_id);
            }
            $admin = User::where('email', 'admin@booknest.local')->firstOrFail();
            $this->actingAs($admin);
            foreach (['collection', 'loans', 'members', 'fines', 'payments'] as $type) {
                $response = $this->getJson('/api/reports?type='.$type.'&from=2025-01-01&to=2026-11-22')->assertSuccessful();
                $this->assertGreaterThan(0, $response->json('total'), 'Empty report: '.$type);
            }
            foreach (['Active', 'Overdue', 'Pending', 'Returned', 'Cancelled'] as $status) {
                $this->assertGreaterThan(0, $this->getJson('/api/loans?status='.$status)->assertSuccessful()->json('total'));
            }
            foreach (['Pending', 'Queued', 'Ready', 'Fulfilled', 'Cancelled', 'Expired'] as $status) {
                $this->assertGreaterThan(0, $this->getJson('/api/reservations?status='.$status)->assertSuccessful()->json('total'), $status);
            }
            $this->getJson('/api/books?page=2')->assertSuccessful()->assertJsonPath('current_page', 2);
            $this->getJson('/api/dashboard')->assertSuccessful();
            $counts = collect($tables)->mapWithKeys(fn ($table) => [$table => DB::table($table)->count()]);
            $this->seed(MassiveDummySeeder::class);
            foreach ($counts as $table => $count) {
                $this->assertSame($count, DB::table($table)->count(), 'Repeated seed changed '.$table);
            }
            $this->assertSame(1, AuditLog::where('action', MassiveDummySeeder::VERSION.'.completed')->count());
        } finally {
            Carbon::setTestNow();
        }
    }
}
