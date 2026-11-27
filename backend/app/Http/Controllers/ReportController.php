<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use App\Models\AuditLog;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Fine;
use App\Models\FinePayment;
use App\Models\Loan;
use App\Models\LoanItem;
use App\Models\Reservation;
use App\Models\User;
use App\Services\Activity;
use App\Services\Policy;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ReportController extends Controller
{
    private function dates(Request $r): array
    {
        $d = $r->validate(['from' => 'nullable|date_format:Y-m-d', 'to' => 'nullable|date_format:Y-m-d|after_or_equal:from', 'group' => ['nullable', Rule::in(['day', 'month', 'year'])]]);

        return [$d['from'] ?? Policy::today()->subDays(29)->toDateString(), $d['to'] ?? Policy::today()->toDateString(), $d['group'] ?? 'day'];
    }

    private function range($q, string $column, array $dates)
    {
        if (in_array($column, ['acquired_at', 'paid_at'])) {
            return $q->whereBetween($column, [$dates[0], $dates[1]]);
        }
        $timezone = Policy::get()['timezone'];

        return $q->whereBetween($column, [Carbon::parse($dates[0], $timezone)->startOfDay()->utc(), Carbon::parse($dates[1], $timezone)->endOfDay()->utc()]);
    }

    public function dashboard(Request $r)
    {
        $dates = $this->dates($r);
        $staff = $r->user()->isStaff();
        abort_if($staff && $r->user()->status !== 'Active',403,'Akun petugas tidak aktif.');
        $uid = $r->user()->id;
        $loans = Loan::when(! $staff, fn ($q) => $q->where('user_id', $uid));
        $fines = Fine::when(! $staff, fn ($q) => $q->where('user_id', $uid));
        $reserved = Reservation::when(! $staff, fn ($q) => $q->where('user_id', $uid));
        $counts = ['active_loans' => (clone $loans)->whereIn('status', ['Active', 'Overdue'])->count(), 'pending_loans' => (clone $loans)->where('status', 'Pending')->count(), 'overdue_loans' => (clone $loans)->where('status', 'Overdue')->count(), 'reservations' => (clone $reserved)->whereIn('status', ['Pending', 'Queued', 'Ready'])->count(),
            'fine_balance' => (clone $fines)->whereIn('status', ['Unpaid', 'Partially Paid'])->selectRaw('COALESCE(SUM(amount-paid),0) as balance')->value('balance'), 'unread' => AppNotification::where('user_id', $uid)->whereNull('read_at')->count()];
        if ($staff) {
            $counts += ['books' => Book::where('archived', false)->count(), 'copies' => BookCopy::count(), 'active_members' => User::where('status', 'Active')->whereHas('role', fn ($q) => $q->where('name', 'Member'))->count(), 'returned_today' => $this->range(LoanItem::query(), 'returned_at', [Policy::today()->toDateString(), Policy::today()->toDateString()])->count(), 'copy_statuses' => BookCopy::selectRaw('status, COUNT(*) as count')->groupBy('status')->get()];
        }
        $items = LoanItem::with('copy.book', 'loan')->whereNotNull('borrowed_at')->whereNull('returned_at')->when(! $staff, fn ($q) => $q->whereHas('loan', fn ($q) => $q->where('user_id', $uid)))->orderBy('due_date')->limit(6)->get();
        $period = $this->range(LoanItem::with('copy.book')->whereNotNull('borrowed_at')->when(! $staff, fn ($q) => $q->whereHas('loan', fn ($q) => $q->where('user_id', $uid))), 'borrowed_at', $dates)->get();
        $format = match ($dates[2]) {
            'year' => 'Y','month' => 'Y-m',default => 'Y-m-d'
        };
        $trend = $period->groupBy(fn ($i) => $i->borrowed_at->timezone(Policy::get()['timezone'])->format($format))->map(fn ($g) => $g->count())->sortKeys();
        $popular = $period->groupBy(fn ($i) => $i->copy->book_id)->map(fn ($g) => ['title' => $g->first()->copy->book->title, 'count' => $g->count()])->sortByDesc('count')->values()->take(5);
        $activeReservations = $staff ? collect() : (clone $reserved)->with('book')->whereIn('status',['Pending','Queued','Ready'])->oldest('id')->limit(5)->get();
        foreach ($activeReservations as $reservation) {
            $reservation->setAttribute('queue_position',$reservation->status==='Queued' ? Reservation::where('book_id',$reservation->book_id)->where('status','Queued')->where('id','<=',$reservation->id)->count() : null);
        }

        return ['counts' => $counts, 'due_items' => $items, 'active_reservations'=>$activeReservations, 'trend' => $trend, 'popular' => $popular, 'period' => ['from' => $dates[0], 'to' => $dates[1], 'group' => $dates[2]], 'activity' => $staff ? AuditLog::with('actor:id,name')->latest('id')->limit(6)->get() : AppNotification::where('user_id', $uid)->latest('id')->limit(6)->get()];
    }

    public function report(Request $r)
    {
        $dates = $this->dates($r);
        $r->validate(['type' => ['required', Rule::in(['collection', 'loans', 'members', 'fines', 'payments'])], 'category' => 'nullable|integer', 'publisher' => 'nullable|integer']);
        $type = $r->query('type');
        $rows = match ($type) {
            'collection' => $this->range(BookCopy::with('book.publisher', 'book.categories')->when($r->filled('category'), fn ($q) => $q->whereHas('book.categories', fn ($q) => $q->where('categories.id', $r->query('category'))))->when($r->filled('publisher'), fn ($q) => $q->whereHas('book', fn ($q) => $q->where('publisher_id', $r->query('publisher')))), 'acquired_at', $dates)->get()->map(fn ($c) => ['Kode' => $c->inventory_code, 'Judul' => $c->book->title, 'Penerbit' => $c->book->publisher->name, 'Kategori' => $c->book->categories->pluck('name')->join(', '), 'Status' => $c->status, 'Kondisi' => $c->condition, 'Perolehan' => $c->acquired_at]),
            'loans' => $this->range(LoanItem::with('loan.user', 'copy.book'), 'created_at', $dates)->get()->map(fn ($i) => ['Transaksi' => $i->loan->number, 'Anggota' => $i->loan->user->name, 'Judul' => $i->copy->book->title, 'Kode' => $i->copy->inventory_code, 'Status' => $i->returned_at ? 'Returned' : $i->loan->status, 'Pinjam' => $i->borrowed_at?->toIso8601String(), 'Jatuh tempo' => $i->due_date?->toDateString(), 'Kembali' => $i->returned_at?->toIso8601String()]),
            'members' => $this->range(User::whereHas('role', fn ($q) => $q->where('name', 'Member')), 'created_at', $dates)->get()->map(fn ($u) => ['Nomor' => $u->member_number, 'Nama' => $u->name, 'Email' => $u->email, 'Status' => $u->status, 'Bergabung' => $u->created_at->toDateString(), 'Jumlah peminjaman' => $this->range(LoanItem::whereHas('loan', fn ($q) => $q->where('user_id', $u->id))->whereNotNull('borrowed_at'), 'borrowed_at', $dates)->count()]),
            'fines' => $this->range(Fine::with('user'), 'created_at', $dates)->get()->map(fn ($f) => ['ID' => $f->id, 'Anggota' => $f->user->name, 'Jenis' => $f->type, 'Nominal' => $f->amount, 'Dibayar' => $f->paid, 'Saldo' => $f->status === 'Waived' ? 0 : $f->amount - $f->paid, 'Status' => $f->status, 'Alasan' => $f->reason]),
            'payments' => $this->range(FinePayment::with('fine.user'), 'paid_at', $dates)->get()->map(fn ($p) => ['ID' => $p->id, 'Denda' => $p->fine_id, 'Anggota' => $p->fine->user->name, 'Nominal' => $p->amount, 'Metode' => $p->method, 'Tanggal' => $p->paid_at, 'Petugas' => $p->actor_id, 'Referensi' => $p->reference]),
        };
        if ($type === 'members') {
            $rows = $rows->sortByDesc('Jumlah peminjaman')->values();
        }
        if ($r->filled('status')) {
            $rows = $rows->filter(fn ($row) => ($row['Status'] ?? '') === $r->query('status'))->values();
        }
        if ($r->boolean('export')) {
            abort_unless($r->user()->hasPermission('reports.export'), 403);
            Activity::log('report.exported', $r->user(), null, json_encode($r->query()));

            return response()->streamDownload(function () use ($rows) {
                $out = fopen('php://output', 'w');
                fwrite($out, "\xEF\xBB\xBF");
                if ($rows->isNotEmpty()) {
                    fputcsv($out, array_keys($rows->first()), ',', '"', '');
                    foreach ($rows as $row) {
                        fputcsv($out, array_map(function ($v) {
                            $s = (string) ($v ?? '');

                            return preg_match('/^[=+@\-\t\r]/', $s) ? "'".$s : $s;
                        }, array_values($row)), ',', '"', '');
                    }
                } fclose($out);
            }, 'booknest-'.$type.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
        }

        return ['rows' => $rows->values(), 'total' => $rows->count(), 'period' => ['from' => $dates[0], 'to' => $dates[1]]];
    }
}
