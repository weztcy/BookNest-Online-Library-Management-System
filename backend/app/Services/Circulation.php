<?php

namespace App\Services;

use App\Models\Book;
use App\Models\BookCopy;
use App\Models\BookIncident;
use App\Models\Fine;
use App\Models\FinePayment;
use App\Models\LibrarySetting;
use App\Models\Loan;
use App\Models\LoanItem;
use App\Models\Renewal;
use App\Models\Reservation;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class Circulation
{
    public static function fail(bool $invalid, string $message): void
    {
        if ($invalid) {
            throw ValidationException::withMessages(['transaction' => $message]);
        }
    }

    // All inventory-changing workflows take this same first lock. Deterministic ordering avoids allocation races/deadlocks.
    public function atomic(callable $work)
    {
        return DB::transaction(function () use ($work) {
            LibrarySetting::whereKey(1)->lockForUpdate()->firstOrFail();

            return $work();
        }, 3);
    }

    public function eligible(User $user, array $p): void
    {
        self::fail($user->status !== 'Active' || $user->role->name !== 'Member', 'Hanya anggota aktif yang dapat bertransaksi.');
        self::fail($p['block_unpaid'] && Fine::where('user_id', $user->id)->whereIn('status', ['Unpaid', 'Partially Paid'])->exists(), 'Selesaikan denda sebelum membuat transaksi baru.');
    }

    public function owned($model, string $permission = 'loans.manage'): void
    {
        if (Auth::user()->isStaff()) {
            abort_unless(Auth::user()->status === 'Active' && Auth::user()->hasPermission($permission), 403);
        } else {
            abort_unless($model->user_id === Auth::id(), 403);
        }
    }

    public function number(string $prefix): string
    {
        return $prefix.'-'.now()->format('ymd').'-'.strtoupper(Str::random(8));
    }

    public function activeCount(int $user): int
    {
        return LoanItem::whereNotNull('active_copy_id')->whereHas('loan', fn ($q) => $q->where('user_id', $user))->count();
    }

    public function reserve(User $user, Book $book): Reservation
    {
        return $this->atomic(function () use ($user, $book) {
            $p = Policy::get();
            $this->eligible($user, $p);
            self::fail($book->archived, 'Buku telah diarsipkan.');
            self::fail($this->activeCount($user->id) >= $p['max_loans'], 'Batas pinjaman anggota telah tercapai.');
            $q = Reservation::where('user_id', $user->id)->whereIn('status', ['Pending', 'Queued', 'Ready']);
            self::fail((clone $q)->count() >= $p['max_reservations'], 'Batas reservasi aktif tercapai.');
            self::fail((clone $q)->where('book_id', $book->id)->exists(), 'Reservasi aktif untuk buku ini sudah ada.');
            self::fail(LoanItem::whereNotNull('active_copy_id')->whereHas('loan', fn ($q) => $q->where('user_id', $user->id))->whereHas('copy', fn ($q) => $q->where('book_id', $book->id))->exists(), 'Buku ini sedang Anda pinjam atau ajukan.');
            $r = Reservation::create(['number' => $this->number('RSV'), 'user_id' => $user->id, 'book_id' => $book->id, 'status' => $p['reservation_approval'] ? 'Pending' : 'Queued']);
            Activity::log('reservation.created', $r);
            Activity::notify($user->id, 'Reservasi diterima', $r->number.' masuk antrean pemrosesan.');
            $this->allocate($book->id);

            return $r->refresh();
        });
    }

    public function allocate(int $bookId): void
    {
        $p = Policy::get();
        if (Book::findOrFail($bookId)->archived) {
            return;
        }
        foreach (Reservation::where('book_id', $bookId)->where('status', 'Queued')->orderBy('created_at')->orderBy('id')->get() as $r) {
            try {
                $this->eligible($r->user, $p);
                self::fail($this->activeCount($r->user_id) >= $p['max_loans'], 'Batas pinjaman tercapai.');
            } catch (ValidationException) {
                continue;
            }
            $copy = BookCopy::where('book_id', $bookId)->where('status', 'Available')->orderBy('id')->lockForUpdate()->first();
            if (! $copy) {
                break;
            }
            Activity::copy($copy, ['status' => 'Reserved'], 'Alokasi '.$r->number);
            $r->update(['status' => 'Ready', 'book_copy_id' => $copy->id, 'expires_at' => now()->addHours($p['pickup_hours'])]);
            Activity::log('reservation.ready', $r);
            Activity::notify($r->user_id, 'Buku siap diambil', $r->number.' siap diambil dalam '.$p['pickup_hours'].' jam.');
        }
    }

    public function reservationAction(Reservation $r, string $action, ?string $reason): Reservation
    {
        return $this->atomic(function () use ($r, $action, $reason) {
            $r->refresh();
            $this->owned($r, 'reservations.manage');
            self::fail(! in_array($r->status, ['Pending', 'Queued', 'Ready']), 'Reservasi sudah selesai.');
            if ($action === 'approve') {
                abort_unless(Auth::user()->isStaff(), 403);
                self::fail($r->status !== 'Pending', 'Hanya reservasi Pending dapat disetujui.');
                $r->update(['status' => 'Queued']);
            } else {
                self::fail(Auth::user()->isStaff() && ! $reason, 'Alasan pembatalan wajib diisi.');
                self::fail($r->book_copy_id && LoanItem::where('active_copy_id', $r->book_copy_id)->exists(), 'Batalkan pengajuan peminjaman yang terkait terlebih dahulu.');
                if ($r->book_copy_id) {
                    Activity::copy($r->copy, ['status' => 'Available'], 'Pembatalan '.$r->number);
                }
                $r->update(['status' => 'Cancelled', 'reason' => $reason]);
            }
            Activity::log('reservation.'.$action, $r, null, $reason);
            Activity::notify($r->user_id, 'Status reservasi diperbarui', $r->number.': '.$r->status);
            $this->allocate($r->book_id);

            return $r->refresh();
        });
    }

    public function createLoan(User $user, array $copyIds, bool $self = false): Loan
    {
        return $this->atomic(function () use ($user, $copyIds, $self) {
            $p = Policy::get();
            $this->eligible($user, $p);
            self::fail($self && ! $p['self_loan'], 'Pengajuan mandiri dinonaktifkan.');
            self::fail($this->activeCount($user->id) + count($copyIds) > $p['max_loans'], 'Jumlah eksemplar melampaui batas pinjaman.');
            $pending = $self && $p['loan_approval'];
            $loan = Loan::create(['number' => $this->number('PJM'), 'user_id' => $user->id, 'actor_id' => $pending ? null : Auth::id(), 'status' => $pending ? 'Pending' : 'Active', 'policy' => $p]);
            foreach ($copyIds as $id) {
                $copy = BookCopy::lockForUpdate()->findOrFail($id);
                self::fail($copy->book->archived, 'Judul buku telah diarsipkan.');
                $this->allocate($copy->book_id);
                $copy->refresh();
                $r = Reservation::where('book_copy_id', $id)->where('user_id', $user->id)->where('status', 'Ready')->first();
                self::fail(! ($copy->status === 'Available' || ($copy->status === 'Reserved' && $r)) || LoanItem::where('active_copy_id', $id)->exists(), 'Eksemplar '.$copy->inventory_code.' tidak tersedia atau sudah dialokasikan.');
                LoanItem::create(['loan_id' => $loan->id, 'book_copy_id' => $id, 'active_copy_id' => $id, 'reservation_id' => $r?->id,
                    'borrowed_at' => $pending ? null : now(), 'due_date' => $pending ? null : Policy::today()->addDays($p['loan_days'])->toDateString()]);
                Activity::copy($copy, ['status' => $pending ? 'Reserved' : 'Borrowed'], $loan->number);
                // Reservasi tetap Ready hingga petugas benar-benar menyerahkan buku.
                if ($r && ! $pending) {
                    $r->update(['status' => 'Fulfilled']);
                    Activity::log('reservation.fulfilled', $r);
                }
            }
            Activity::log('loan.created', $loan);
            Activity::notify($user->id, $pending ? 'Pengajuan diterima' : 'Peminjaman berhasil', $loan->number.' — '.$loan->status);

            return $loan->load('items.copy.book', 'user');
        });
    }

    public function loanAction(Loan $loan, string $action, ?string $reason): Loan
    {
        return $this->atomic(function () use ($loan, $action, $reason) {
            $loan->refresh();
            $this->owned($loan);
            self::fail($loan->status !== 'Pending', 'Hanya pengajuan Pending dapat diproses.');
            if ($action === 'approve') {
                abort_unless(Auth::user()->isStaff(), 403);
                $p = $loan->policy;
                $this->eligible($loan->user, Policy::get());
                self::fail($this->activeCount($loan->user_id) > Policy::get()['max_loans'], 'Batas pinjaman saat ini terlampaui.');
                foreach ($loan->items as $item) {
                    self::fail($item->copy->status !== 'Reserved' || ! $item->active_copy_id, 'Alokasi pengajuan tidak lagi tersedia.');
                    $item->update(['borrowed_at' => now(), 'due_date' => Policy::today()->addDays($p['loan_days'])->toDateString()]);
                    Activity::copy($item->copy, ['status' => 'Borrowed'], 'Persetujuan '.$loan->number);
                    if ($item->reservation_id) {
                        Reservation::find($item->reservation_id)->update(['status' => 'Fulfilled']);
                    }
                }
                $loan->update(['status' => 'Active', 'actor_id' => Auth::id()]);
            } else {
                self::fail(Auth::user()->isStaff() && ! $reason, 'Alasan pembatalan wajib diisi.');
                $loan->update(['status' => 'Cancelled', 'reason' => $reason]);
                foreach ($loan->items as $item) {
                    $item->update(['active_copy_id' => null]);
                    $r = $item->reservation_id ? Reservation::find($item->reservation_id) : null;
                    Activity::copy($item->copy, ['status' => $r?->status === 'Ready' ? 'Reserved' : 'Available'], 'Pembatalan '.$loan->number);
                    $this->allocate($item->copy->book_id);
                }
            }
            Activity::log('loan.'.$action, $loan, null, $reason);
            Activity::notify($loan->user_id, 'Pengajuan diproses', $loan->number.': '.$loan->status);

            return $loan->load('items.copy.book', 'user');
        });
    }

    public function lateFee(LoanItem $item): array
    {
        $p = $item->loan->policy;
        $days = 0;
        $due = Carbon::parse($item->due_date->toDateString(), $p['timezone']);
        $end = now($p['timezone'])->startOfDay();
        for ($d = $due->copy()->addDay(); $d->lte($end); $d->addDay()) {
            if (! $p['count_weekends'] && $d->isWeekend()) {
                continue;
            }
            if (! $p['count_weekends'] && in_array($d->toDateString(), $p['holidays'])) {
                continue;
            }
            $days++;
        }
        $round = max(1, $p['fine_rounding']);

        return ['days' => $days, 'rate' => $p['fine_per_day'], 'amount' => (int) (ceil($days * $p['fine_per_day'] / $round) * $round),
            'due_date' => $due->toDateString(), 'returned_date' => $end->toDateString(), 'count_weekends' => $p['count_weekends'], 'holidays' => $p['holidays'], 'rounding' => $round];
    }

    public function returnItems(Loan $loan, array $returns): Loan
    {
        return $this->atomic(function () use ($loan, $returns) {
            $loan->refresh();
            self::fail(! in_array($loan->status, ['Active', 'Overdue']), 'Pinjaman tidak aktif.');
            foreach ($returns as $r) {
                $item = $loan->items()->findOrFail($r['item_id']);
                self::fail($item->returned_at !== null, 'Item sudah dikembalikan.');
                $calc = $this->lateFee($item);
                $item->update(['returned_at' => now(), 'returned_by' => Auth::id(), 'return_condition' => $r['condition'], 'active_copy_id' => null]);
                if ($calc['amount'] > 0) {
                    $this->fine($loan->user_id, $item->id, 'Late', $calc['amount'], 'Keterlambatan '.$calc['days'].' hari', $calc);
                }
                $status = match ($r['condition']) {
                    'Damaged' => 'Damaged','Lost' => 'Lost','Maintenance' => 'Maintenance',default => 'Available'
                };
                Activity::copy($item->copy, ['status' => $status, 'condition' => $r['condition']], 'Pengembalian '.$loan->number);
                if ($status !== 'Available') {
                    self::fail(empty($r['reason']), 'Alasan kondisi buku wajib diisi.');
                    BookIncident::create(['book_copy_id' => $item->book_copy_id, 'user_id' => $loan->user_id, 'actor_id' => Auth::id(), 'type' => $status, 'description' => $r['reason'], 'occurred_at' => Policy::today()->toDateString()]);
                    if (($r['fee'] ?? 0) > 0) {
                        $this->fine($loan->user_id, $item->id, $status, $r['fee'], $r['reason']);
                    }
                }
                Renewal::where('loan_item_id', $item->id)->where('status', 'Pending')->update(['status' => 'Rejected', 'reason' => 'Item telah dikembalikan.', 'actor_id' => Auth::id()]);
                Activity::log('loan.item_returned', $item);
                $this->allocate($item->copy->book_id);
            }
            if (! $loan->items()->whereNull('returned_at')->exists()) {
                $loan->update(['status' => 'Returned']);
            }
            Activity::log('loan.returned', $loan);
            Activity::notify($loan->user_id, 'Pengembalian tercatat', $loan->number.' telah diperbarui.');

            return $loan->load('items.copy.book', 'user');
        });
    }

    private function renewalEligible(LoanItem $item): void
    {
        $p = $item->loan->policy;
        $this->eligible($item->loan->user, Policy::get());
        self::fail($item->returned_at || ! $item->borrowed_at || ! $item->active_copy_id, 'Item tidak sedang dipinjam.');
        self::fail($item->due_date->toDateString() < Policy::today()->toDateString(), 'Pinjaman terlambat tidak dapat diperpanjang.');
        self::fail($item->renewal_count >= $p['max_renewals'], 'Batas perpanjangan tercapai.');
        self::fail(Reservation::where('book_id', $item->copy->book_id)->where('user_id', '!=', $item->loan->user_id)->whereIn('status', ['Pending', 'Queued', 'Ready'])->whereHas('user', fn ($q) => $q->where('status', 'Active'))->exists(), 'Buku sedang dipesan anggota lain.');
    }

    public function requestRenewal(LoanItem $item): Renewal
    {
        return $this->atomic(function () use ($item) {
            $item->refresh();
            $this->owned($item->loan);
            $this->renewalEligible($item);
            self::fail($item->renewals()->where('status', 'Pending')->exists(), 'Permintaan perpanjangan masih menunggu.');
            $r = Renewal::create(['loan_item_id' => $item->id, 'old_due_date' => $item->due_date->toDateString(), 'status' => 'Pending']);
            Activity::log('renewal.requested', $r);
            if (! Policy::get()['renewal_approval']) {
                return $this->decideRenewal($r, 'approve', null);
            }

            return $r;
        });
    }

    public function decideRenewal(Renewal $r, string $action, ?string $reason): Renewal
    {
        return $this->atomic(function () use ($r, $action, $reason) {
            $r->refresh();
            self::fail($r->status !== 'Pending', 'Permintaan sudah diproses.');
            $item = $r->item;
            if ($action === 'approve') {
                $this->renewalEligible($item);
                $new = $item->due_date->copy()->addDays($item->loan->policy['renewal_days'])->toDateString();
                $r->update(['status' => 'Approved', 'new_due_date' => $new, 'actor_id' => Auth::id()]);
                $item->update(['due_date' => $new, 'renewal_count' => $item->renewal_count + 1]);
            } else {
                self::fail(! $reason, 'Alasan penolakan wajib diisi.');
                $r->update(['status' => 'Rejected', 'actor_id' => Auth::id(), 'reason' => $reason]);
            }
            Activity::log('renewal.'.$action, $r, null, $reason);
            Activity::notify($item->loan->user_id, 'Perpanjangan diproses', 'Perpanjangan '.$item->copy->inventory_code.': '.$r->status);

            return $r;
        });
    }

    public function fine(int $user, ?int $item, string $type, int $amount, string $reason, ?array $calculation = null): Fine
    {
        $f = Fine::create(['user_id' => $user, 'loan_item_id' => $item, 'type' => $type, 'amount' => $amount, 'reason' => $reason, 'calculation' => $calculation]);
        Activity::log('fine.created', $f);
        Activity::notify($user, 'Denda tercatat', 'Rp '.number_format($amount, 0, ',', '.').' — '.$reason);

        return $f;
    }

    public function pay(Fine $f, array $data): Fine
    {
        return $this->atomic(function () use ($f, $data) {
            $f->refresh();
            self::fail(in_array($f->status, ['Paid', 'Waived']), 'Denda sudah diselesaikan.');
            $balance = $f->amount - $f->paid;
            self::fail($data['amount'] > $balance, 'Pembayaran melebihi saldo.');
            self::fail(! Policy::get()['partial_payments'] && $data['amount'] !== $balance, 'Pembayaran harus penuh.');
            FinePayment::create($data + ['fine_id' => $f->id, 'actor_id' => Auth::id()]);
            $paid = $f->paid + $data['amount'];
            $f->update(['paid' => $paid, 'status' => $paid === $f->amount ? 'Paid' : 'Partially Paid']);
            Activity::log('fine.payment', $f);
            Activity::notify($f->user_id, 'Pembayaran tercatat', 'Pembayaran Rp '.number_format($data['amount'], 0, ',', '.').' diterima.');
            $this->allocateForUser($f->user_id);

            return $f->load('payments');
        });
    }

    public function allocateForUser(int $user): void
    {
        foreach (Reservation::where('user_id', $user)->where('status', 'Queued')->pluck('book_id')->unique() as $id) {
            $this->allocate($id);
        }
    }

    public function tick(): void
    {
        $this->atomic(function () {
            foreach (Reservation::where('status', 'Ready')->where('expires_at', '<', now())->get() as $r) {
                // Pending loan holds must be cancelled as part of expiration, not leave an orphan Reserved copy.
                $pending = LoanItem::where('reservation_id', $r->id)->whereNotNull('active_copy_id')->first();
                if ($pending && $pending->loan->status === 'Pending') {
                    $l = $pending->loan;
                    $l->update(['status' => 'Cancelled', 'reason' => 'Masa pengambilan reservasi berakhir.']);
                    foreach ($l->items as $i) {
                        $i->update(['active_copy_id' => null]);
                        $held = $i->reservation_id && $i->reservation_id !== $r->id && Reservation::whereKey($i->reservation_id)->where('status', 'Ready')->exists();
                        Activity::copy($i->copy, ['status' => $held ? 'Reserved' : 'Available'], 'Pengajuan kedaluwarsa');
                        if (! $held && $i->book_copy_id !== $r->book_copy_id) {
                            $this->allocate($i->copy->book_id);
                        }
                    }
                    Activity::log('loan.expired', $l);
                }
                $r->update(['status' => 'Expired']);
                Activity::copy($r->copy, ['status' => 'Available'], 'Reservasi kedaluwarsa');
                Activity::log('reservation.expired', $r);
                Activity::notify($r->user_id, 'Reservasi kedaluwarsa', $r->number.' melewati masa pengambilan.');
                $this->allocate($r->book_id);
            }
            $today = Policy::today()->toDateString();
            $p = Policy::get();
            foreach (LoanItem::whereNotNull('borrowed_at')->whereNull('returned_at')->get() as $item) {
                if ($item->due_date->toDateString() < $today) {
                    $item->loan->update(['status' => 'Overdue']);
                }
                $days = (int) Policy::today()->diffInDays(Carbon::parse($item->due_date->toDateString(),$p['timezone']),false);
                if ($days <= $p['reminder_days']) {
                    $bucket = (int) floor(Policy::today()->timestamp / (86400 * $p['reminder_frequency_days']));
                    Activity::notify($item->loan->user_id,$days < 0 ? 'Pinjaman terlambat' : 'Pengingat jatuh tempo',$item->copy->inventory_code.' jatuh tempo '.$item->due_date->toDateString(),'due-'.$item->id.'-'.$item->due_date->toDateString().'-'.$bucket);
                }
            }
            foreach (Reservation::where('status','Queued')->pluck('book_id')->unique() as $id) {
                $this->allocate($id);
            }
        });
    }
}
