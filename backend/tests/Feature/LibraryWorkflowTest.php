<?php

namespace Tests\Feature;

use App\Models\AppNotification;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\BookIncident;
use App\Models\Fine;
use App\Models\LibrarySetting;
use App\Models\Loan;
use App\Models\LoanItem;
use App\Models\Renewal;
use App\Models\Reservation;
use App\Models\User;
use App\Services\Circulation;
use App\Services\Policy;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class LibraryWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $member;

    private User $other;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.demo_password' => 'BookNestTest123']);
        $this->seed();
        $this->admin = User::where('email', 'admin@booknest.local')->first();
        $this->member = User::where('email', 'anggota@booknest.local')->first();
        $this->other = User::where('email', 'sari@booknest.local')->first();
    }

    private function policy(array $p): void
    {
        $m = LibrarySetting::find(1);
        $m->update(['data' => array_replace($m->data, $p)]);
    }

    private function copy(string $code = 'BN-002-1'): BookCopy
    {
        return BookCopy::where('inventory_code', $code)->firstOrFail();
    }

    private function lend(array $ids, ?User $u = null): Loan
    {
        $this->actingAs($this->admin);
        $r = $this->postJson('/api/loans', ['user_id' => ($u ?? $this->other)->id, 'copy_ids' => $ids])->assertSuccessful();

        return Loan::findOrFail($r->json('id'));
    }

    public function test_public_catalog_combines_search_category_and_availability(): void
    {
        $b = Book::where('title', 'Laut Bercerita')->first();
        $this->getJson('/api/books?q=Leila&category='.$b->categories->first()->id.'&available=1')->assertSuccessful()->assertJsonPath('total', 2);
        $this->getJson('/api/books?q=no-such-book')->assertJsonPath('total', 0);
        $this->getJson('/api/books/'.$b->id)->assertSuccessful()->assertJsonCount(3, 'copies')->assertJsonMissingPath('copies.0.price');
    }

    public function test_registration_is_pending_hashed_and_cannot_transact_until_verified(): void
    {
        $d = ['name' => 'Anggota Baru', 'email' => 'baru@example.test', 'phone' => '0812', 'address' => 'Jakarta', 'password' => 'NewPassword123', 'password_confirmation' => 'NewPassword123'];
        $r = $this->postJson('/api/register', $d)->assertCreated()->assertJsonPath('user.status', 'Pending');
        $u = User::find($r->json('user.id'));
        $this->assertTrue(Hash::check('NewPassword123', $u->password));
        $this->postJson('/api/reservations', ['book_id' => 2])->assertUnprocessable();
        $this->actingAs($this->admin)->putJson('/api/users/'.$u->id, ['name' => $u->name, 'email' => $u->email, 'phone' => $u->phone, 'address' => $u->address, 'status' => 'Active', 'role_id' => $u->role_id, 'reason' => 'Identitas diperiksa'])->assertSuccessful();
        $this->actingAs($u->refresh())->postJson('/api/reservations', ['book_id' => 2])->assertSuccessful()->assertJsonPath('status', 'Ready');
    }

    public function test_guest_member_and_librarian_cannot_bypass_permissions(): void
    {
        $this->getJson('/api/settings')->assertUnauthorized();
        $this->actingAs($this->member)->getJson('/api/users')->assertForbidden();
        $this->putJson('/api/settings', Policy::get())->assertForbidden();
        $l = User::where('email', 'petugas@booknest.local')->first();
        $this->actingAs($l)->getJson('/api/settings')->assertForbidden();
        $this->getJson('/api/audit')->assertForbidden();
        $this->postJson('/api/loans', ['user_id' => $this->other->id, 'copy_ids' => [$this->copy()->id]])->assertSuccessful();
    }

    public function test_member_cannot_read_other_loans_notifications_or_assign_another_member_to_loan(): void
    {
        $l = $this->lend([$this->copy()->id]);
        $this->actingAs($this->member)->getJson('/api/loans/'.$l->id)->assertForbidden();
        $this->getJson('/api/loans')->assertSuccessful()->assertJsonPath('total', 1);
        $n = AppNotification::where('user_id', $this->other->id)->first();
        $this->patchJson('/api/notifications/'.$n->id)->assertForbidden();
        $r = $this->postJson('/api/loans', ['user_id' => $this->other->id, 'copy_ids' => [$this->copy('BN-004-1')->id]])->assertSuccessful();
        $this->assertSame($this->member->id, $r->json('user_id'));
    }

    public function test_multi_item_partial_returns_fine_snapshot_and_double_allocation_protection(): void
    {
        $this->policy(['fine_per_day' => 1500, 'loan_days' => 7]);
        $a = $this->copy();
        $b = $this->copy('BN-004-1');
        $l = $this->lend([$a->id, $b->id]);
        $this->assertSame(Policy::today()->addDays(7)->toDateString(), $l->items->first()->due_date->toDateString());
        $this->postJson('/api/loans', ['user_id' => $this->member->id, 'copy_ids' => [$a->id]])->assertUnprocessable();
        $this->assertSame(1, LoanItem::where('active_copy_id', $a->id)->count());
        $this->policy(['fine_per_day' => 9000]);
        $item = $l->items->first();
        $item->update(['due_date' => Policy::today()->subDays(3)->toDateString()]);
        $this->postJson('/api/loans/'.$l->id.'/returns', ['items' => [['item_id' => $item->id, 'condition' => 'Good']]])->assertSuccessful()->assertJsonPath('status', 'Active');
        $fine = Fine::where('loan_item_id', $item->id)->first();
        $this->assertSame(4500, $fine->amount);
        $this->assertSame(1500, $fine->calculation['rate']);
        $this->assertSame('Available', $a->refresh()->status);
        $this->assertSame('Borrowed', $b->refresh()->status);
        $this->postJson('/api/loans/'.$l->id.'/returns', ['items' => [['item_id' => $item->id, 'condition' => 'Good']]])->assertUnprocessable();
        $last = $l->items()->whereNull('returned_at')->first();
        $this->postJson('/api/loans/'.$l->id.'/returns', ['items' => [['item_id' => $last->id, 'condition' => 'Good']]])->assertSuccessful()->assertJsonPath('status', 'Returned');
    }

    public function test_failed_multi_item_checkout_rolls_back_all_changes(): void
    {
        $available = $this->copy();
        $borrowed = $this->copy('BN-001-1');
        $before = Loan::count();
        $this->actingAs($this->admin)->postJson('/api/loans', ['user_id' => $this->other->id, 'copy_ids' => [$available->id, $borrowed->id]])->assertUnprocessable();
        $this->assertSame($before, Loan::count());
        $this->assertSame('Available', $available->refresh()->status);
    }

    public function test_reservation_fifo_release_expiry_and_ownership(): void
    {
        $book = Book::find(6);
        BookCopy::where('book_id', $book->id)->where('inventory_code', '!=', 'BN-006-1')->update(['status' => 'Maintenance']);
        $r1 = $this->actingAs($this->member)->postJson('/api/reservations', ['book_id' => $book->id])->assertSuccessful()->assertJsonPath('status', 'Ready')->json();
        $r2 = $this->actingAs($this->other)->postJson('/api/reservations', ['book_id' => $book->id])->assertSuccessful()->assertJsonPath('status', 'Queued')->json();
        $this->getJson('/api/reservations')->assertJsonPath('data.0.queue_position', 1);
        $this->getJson('/api/dashboard')->assertSuccessful()->assertJsonCount(1,'active_reservations')->assertJsonPath('active_reservations.0.user_id',$this->other->id)->assertJsonPath('active_reservations.0.queue_position',1);
        $this->postJson('/api/reservations/'.$r1['id'].'/action', ['action' => 'cancel'])->assertForbidden();
        Reservation::find($r1['id'])->update(['expires_at' => now()->subMinute()]);
        app(Circulation::class)->tick();
        $this->assertSame('Expired', Reservation::find($r1['id'])->status);
        $this->assertSame('Ready', Reservation::find($r2['id'])->status);
        $this->postJson('/api/reservations/'.$r2['id'].'/action', ['action' => 'cancel'])->assertSuccessful();
        $this->assertSame('Available', $this->copy('BN-006-1')->status);
    }

    public function test_pending_reservation_loan_is_not_active_until_approved(): void
    {
        $c = $this->copy();
        $this->actingAs($this->other);
        $r = $this->postJson('/api/reservations', ['book_id' => $c->book_id])->assertSuccessful()->json();
        $l = $this->postJson('/api/loans', ['copy_ids' => [$r['book_copy_id']]])->assertSuccessful()->assertJsonPath('status', 'Pending')->json();
        $this->assertSame('Ready', Reservation::find($r['id'])->status);
        $this->assertNull(LoanItem::where('loan_id', $l['id'])->value('due_date'));
        $this->postJson('/api/reservations/'.$r['id'].'/action', ['action' => 'cancel'])->assertUnprocessable();
        $this->actingAs($this->admin)->postJson('/api/loans/'.$l['id'].'/action', ['action' => 'approve'])->assertSuccessful()->assertJsonPath('status', 'Active');
        $this->assertSame('Fulfilled', Reservation::find($r['id'])->status);
        $this->assertSame('Borrowed', $c->refresh()->status);
    }

    public function test_pending_loan_cancel_releases_hold_and_expiry_does_not_leave_orphans(): void
    {
        $this->actingAs($this->other);
        $r = $this->postJson('/api/reservations', ['book_id' => 2])->json();
        $l = $this->postJson('/api/loans', ['copy_ids' => [$r['book_copy_id']]])->assertSuccessful()->json();
        Reservation::find($r['id'])->update(['expires_at' => now()->subMinute()]);
        app(Circulation::class)->tick();
        $this->assertSame('Cancelled', Loan::find($l['id'])->status);
        $this->assertSame('Available', BookCopy::find($r['book_copy_id'])->status);
        $this->assertFalse(LoanItem::where('active_copy_id', $r['book_copy_id'])->exists());
    }

    public function test_renewal_rechecks_other_reservations_then_extends_and_preserves_history(): void
    {
        $c = $this->copy();
        $l = $this->lend([$c->id]);
        $item = $l->items->first();
        $old = $item->due_date->toDateString();
        $this->actingAs($this->other);
        $renew = $this->postJson('/api/loan-items/'.$item->id.'/renew')->assertSuccessful()->json();
        $r = $this->actingAs($this->member)->postJson('/api/reservations', ['book_id' => $c->book_id])->assertSuccessful()->json();
        $this->actingAs($this->admin)->postJson('/api/renewals/'.$renew['id'].'/action', ['action' => 'approve'])->assertUnprocessable();
        $this->postJson('/api/reservations/'.$r['id'].'/action', ['action' => 'cancel', 'reason' => 'Anggota membatalkan'])->assertSuccessful();
        $this->postJson('/api/renewals/'.$renew['id'].'/action', ['action' => 'approve'])->assertSuccessful();
        $this->assertSame(1, $item->refresh()->renewal_count);
        $this->assertSame($old, Renewal::find($renew['id'])->old_due_date);
        $this->assertSame(Policy::today()->addDays(21)->toDateString(), $item->due_date->toDateString());
    }

    public function test_damage_return_payments_and_waiver_are_audited_and_not_repeatable(): void
    {
        $l = $this->lend([$this->copy()->id]);
        $i = $l->items->first();
        $this->postJson('/api/loans/'.$l->id.'/returns', ['items' => [['item_id' => $i->id, 'condition' => 'Damaged', 'reason' => 'Sampul sobek', 'fee' => 25000]]])->assertSuccessful();
        $f = Fine::where('loan_item_id', $i->id)->first();
        $this->assertSame('Damaged', $i->copy->refresh()->status);
        $this->postJson('/api/fines/'.$f->id.'/payments', ['amount' => 10000, 'method' => 'Cash', 'paid_at' => now()->toDateString()])->assertSuccessful()->assertJsonPath('status', 'Partially Paid');
        $this->postJson('/api/fines/'.$f->id.'/payments', ['amount' => 16000, 'method' => 'Cash', 'paid_at' => now()->toDateString()])->assertUnprocessable();
        $staff = User::where('email', 'petugas@booknest.local')->first();
        $this->actingAs($staff)->postJson('/api/fines/'.$f->id.'/waive', ['reason' => 'Kebijakan'])->assertForbidden();
        $this->actingAs($this->admin)->postJson('/api/fines/'.$f->id.'/waive', ['reason' => 'Disetujui kepala perpustakaan'])->assertSuccessful()->assertJsonPath('status', 'Waived');
        $this->postJson('/api/fines/'.$f->id.'/payments', ['amount' => 1000, 'method' => 'Cash', 'paid_at' => now()->toDateString()])->assertUnprocessable();
        $this->assertDatabaseHas('audit_logs', ['action' => 'fine.waived', 'entity_id' => $f->id]);
    }

    public function test_membership_limits_and_unpaid_balance_are_enforced(): void
    {
        $this->policy(['max_loans' => 1]);
        $this->actingAs($this->member)->postJson('/api/loans', ['copy_ids' => [$this->copy()->id]])->assertUnprocessable();
        $this->other->update(['status' => 'Suspended']);
        $this->actingAs($this->other)->postJson('/api/reservations', ['book_id' => 2])->assertUnprocessable();
        $this->other->update(['status' => 'Active']);
        app(Circulation::class)->fine($this->other->id, null, 'Lost', 10000, 'Penggantian');
        $this->postJson('/api/reservations', ['book_id' => 2])->assertUnprocessable();
    }

    public function test_inventory_cannot_override_allocated_copy_and_duplicate_codes_are_rejected(): void
    {
        $this->actingAs($this->admin)->putJson('/api/copies/'.$this->copy('BN-001-1')->id, ['status' => 'Available', 'shelf' => 'A', 'condition' => 'Baik', 'reason' => 'Ubah'])->assertUnprocessable();
        $this->postJson('/api/copies', ['book_id' => 2, 'codes' => ['BN-002-1'], 'shelf' => 'A', 'condition' => 'Baik', 'acquired_at' => now()->toDateString(), 'price' => 1000])->assertUnprocessable();
    }

    public function test_notifications_are_deduplicated_and_overdue_is_automatic(): void
    {
        $i = LoanItem::whereNotNull('active_copy_id')->first();
        $i->update(['due_date' => Policy::today()->subDay()->toDateString()]);
        app(Circulation::class)->tick();
        $count = AppNotification::count();
        app(Circulation::class)->tick();
        $this->assertSame($count, AppNotification::count());
        $this->assertSame('Overdue', $i->loan->refresh()->status);
    }

    public function test_csv_matches_filters_and_export_is_audited(): void
    {
        $this->actingAs($this->admin);
        $url = '/api/reports?type=collection&from=2000-01-01&to=2099-01-01&status=Borrowed';
        $this->getJson($url)->assertSuccessful()->assertJsonPath('total', 2);
        $r = $this->get($url.'&export=1')->assertSuccessful();
        $csv = $r->streamedContent();
        $this->assertStringContainsString('BN-001-1', $csv);
        $this->assertStringNotContainsString('BN-002-1', $csv);
        $this->assertDatabaseHas('audit_logs', ['action' => 'report.exported']);
    }

    public function test_reset_token_expires_and_is_single_use(): void
    {
        Notification::fake();
        $token = Password::createToken($this->member);
        $d = ['email' => $this->member->email, 'token' => $token, 'password' => 'ChangedPassword123', 'password_confirmation' => 'ChangedPassword123'];
        $this->postJson('/api/reset-password', $d)->assertSuccessful();
        $this->postJson('/api/reset-password', $d)->assertUnprocessable();
        $this->assertTrue(Hash::check('ChangedPassword123', $this->member->refresh()->password));
        $token = Password::createToken($this->member);
        $this->travel(61)->minutes();
        $d['token'] = $token;
        $this->postJson('/api/reset-password', $d)->assertUnprocessable();
    }

    public function test_revoked_staff_permissions_apply_to_read_and_write_endpoints(): void
    {
        $l = User::where('email', 'petugas@booknest.local')->first();
        $role = $l->role;
        $role->update(['permissions' => array_values(array_diff($role->permissions, ['loans.manage', 'inventory.manage', 'reservations.manage', 'fines.manage']))]);
        $this->actingAs($l->fresh());
        foreach (['/api/loans', '/api/copies', '/api/reservations', '/api/fines'] as $url) {
            $this->getJson($url)->assertForbidden();
        }
        $this->getJson('/api/loans/'.Loan::first()->id)->assertForbidden();
        $this->postJson('/api/loans', ['user_id' => $this->other->id, 'copy_ids' => [$this->copy()->id]])->assertForbidden();
        $l->update(['status'=>'Suspended']);
        $this->actingAs($l->fresh())->getJson('/api/dashboard')->assertForbidden();
    }

    public function test_lost_book_case_can_be_resolved_without_erasing_history(): void
    {
        $l = $this->lend([$this->copy()->id]);
        $i = $l->items->first();
        $this->postJson('/api/loans/'.$l->id.'/returns', ['items' => [['item_id' => $i->id, 'condition' => 'Lost', 'reason' => 'Hilang dalam perjalanan', 'fee' => 100000]]])->assertSuccessful();
        $case = BookIncident::where('book_copy_id', $i->book_copy_id)->firstOrFail();
        $this->putJson('/api/incidents/'.$case->id, ['book_copy_id' => $case->book_copy_id, 'user_id' => $this->other->id, 'type' => 'Lost', 'description' => $case->description, 'occurred_at' => $case->occurred_at, 'status' => 'Resolved', 'resolution' => 'Buku ditemukan dan diperiksa petugas', 'copy_status' => 'Available'])->assertSuccessful();
        $this->assertSame('Available', $i->copy->refresh()->status);
        $this->assertDatabaseHas('book_incidents', ['id' => $case->id, 'status' => 'Resolved']);
        $this->assertDatabaseHas('fines', ['loan_item_id' => $i->id, 'amount' => 100000, 'type' => 'Lost']);
        $this->assertGreaterThanOrEqual(3, $i->copy->events()->count());
    }

    public function test_catalog_references_book_inventory_and_archiving_work_end_to_end(): void
    {
        $this->actingAs($this->admin);
        $author = $this->postJson('/api/references/authors', ['name' => 'Penulis Uji', 'archived' => false])->assertSuccessful()->json('id');
        $category = $this->postJson('/api/references/categories', ['name' => 'Kategori Uji', 'archived' => false])->assertSuccessful()->json('id');
        $publisher = $this->postJson('/api/references/publishers', ['name' => 'Penerbit Uji', 'archived' => false])->assertSuccessful()->json('id');
        $data = ['title' => 'Judul Uji', 'isbn' => '9780000000001', 'synopsis' => 'Sinopsis uji.', 'publisher_id' => $publisher, 'year' => 2026, 'pages' => 100, 'language' => 'Indonesia', 'cover_color' => '#244c43', 'author_ids' => [$author], 'category_ids' => [$category], 'archived' => false];
        $id = $this->postJson('/api/books', $data)->assertSuccessful()->json('id');
        $this->postJson('/api/books', $data)->assertUnprocessable();
        $copies = $this->postJson('/api/copies', ['book_id' => $id, 'codes' => ['BN-TEST-A', 'BN-TEST-B'], 'shelf' => 'T-01', 'condition' => 'Baik', 'acquired_at' => Policy::today()->toDateString(), 'source' => 'Donasi', 'price' => 15000])->assertSuccessful()->json();
        $this->assertCount(2, $copies);
        $this->getJson('/api/books?q=Judul%20Uji')->assertSuccessful()->assertJsonPath('data.0.available_count', 2);
        $this->putJson('/api/books/'.$id, array_replace($data, ['archived' => true]))->assertSuccessful();
        $this->actingAs($this->member)->getJson('/api/books/'.$id)->assertNotFound();
        $this->getJson('/api/books?q=Judul%20Uji')->assertJsonPath('total', 0);
        $this->postJson('/api/loans', ['copy_ids' => [$copies[0]['id']]])->assertUnprocessable();
        $this->assertDatabaseHas('audit_logs', ['action' => 'book.saved', 'entity_id' => $id]);
    }

    public function test_statistics_date_range_uses_library_timezone_not_utc_midnight(): void
    {
        $loan = $this->lend([$this->copy()->id]);
        $loan->items->first()->update(['borrowed_at' => '2026-11-09 18:00:00']);
        $this->getJson('/api/dashboard?from=2026-11-10&to=2026-11-10&group=day')->assertSuccessful()->assertJsonPath('trend.2026-11-10', 1);
        $this->getJson('/api/dashboard?from=2026-11-09&to=2026-11-09&group=day')->assertSuccessful()->assertJsonPath('trend', []);
    }

    public function test_excluded_weekends_holidays_rounding_and_full_payment_policy(): void
    {
        $this->travelTo(Carbon::parse('2026-11-10 12:00:00', 'Asia/Jakarta'));
        $this->policy(['count_weekends' => false, 'holidays' => ['2026-11-09'], 'fine_per_day' => 1200, 'fine_rounding' => 1000, 'partial_payments' => false]);
        $l = $this->lend([$this->copy()->id]);
        $i = $l->items->first();
        $i->update(['due_date' => '2026-11-06']);
        $this->postJson('/api/loans/'.$l->id.'/returns', ['items' => [['item_id' => $i->id, 'condition' => 'Good']]])->assertSuccessful();
        $f = Fine::where('loan_item_id', $i->id)->firstOrFail();
        $this->assertSame(2000, $f->amount);
        $this->assertSame(1, $f->calculation['days']);
        $this->postJson('/api/fines/'.$f->id.'/payments', ['amount' => 1000, 'method' => 'Cash', 'paid_at' => '2026-11-10'])->assertUnprocessable();
        $this->postJson('/api/fines/'.$f->id.'/payments', ['amount' => 2000, 'method' => 'Cash', 'paid_at' => '2026-11-10'])->assertSuccessful()->assertJsonPath('status','Paid');
    }
}
