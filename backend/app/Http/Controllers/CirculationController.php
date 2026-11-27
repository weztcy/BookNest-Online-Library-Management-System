<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use App\Models\Book;
use App\Models\Fine;
use App\Models\Loan;
use App\Models\LoanItem;
use App\Models\Renewal;
use App\Models\Reservation;
use App\Models\User;
use App\Services\Circulation;
use App\Services\Policy;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CirculationController extends Controller
{
    public function __construct(private Circulation $service) {}

    private function scope($q, Request $r, string $permission)
    {
        if ($r->user()->isStaff()) {
            abort_unless($r->user()->status === 'Active' && $r->user()->hasPermission($permission), 403);

            return $q;
        }

        return $q->where('user_id', $r->user()->id);
    }

    public function reservations(Request $r)
    {
        $page = $this->scope(Reservation::with(['book', 'copy', 'user:id,name,member_number']), $r, 'reservations.manage')->when($r->filled('status'), fn ($q) => $q->where('status', $r->query('status')))->orderByDesc('id')->paginate(20);
        foreach ($page as $row) {
            $row->setAttribute('queue_position', $row->status === 'Queued' ? Reservation::where('book_id', $row->book_id)->where('status', 'Queued')->where('id', '<=', $row->id)->count() : null);
        }

        return $page;
    }

    public function reserve(Request $r)
    {
        $d = $r->validate(['book_id' => 'required|exists:books,id']);

        return $this->service->reserve($r->user(), Book::findOrFail($d['book_id']));
    }

    public function reservation(Request $r, Reservation $reservation)
    {
        $d = $r->validate(['action' => ['required', Rule::in(['approve', 'cancel'])], 'reason' => 'nullable|string|max:2000']);
        if ($r->user()->isStaff()) {
            abort_unless($r->user()->status === 'Active' && $r->user()->hasPermission('reservations.manage'), 403);
        }

        return $this->service->reservationAction($reservation, $d['action'], $d['reason'] ?? null);
    }

    public function loans(Request $r)
    {
        return $this->scope(Loan::with(['user:id,name,member_number', 'items.copy.book', 'items.renewals']), $r, 'loans.manage')->when($r->filled('status'), fn ($q) => $q->where('status', $r->query('status')))->when($r->filled('q'), fn ($q) => $q->where(fn ($q) => $q->where('number', 'like', '%'.$r->query('q').'%')->orWhereHas('items.copy', fn ($q) => $q->where('inventory_code', 'like', '%'.$r->query('q').'%'))))->orderByDesc('id')->paginate(20);
    }

    public function loanDetail(Request $r, Loan $loan)
    {
        $this->service->owned($loan);

        return $loan->load(['user:id,name,member_number', 'items.copy.book', 'items.renewals']);
    }

    public function createLoan(Request $r)
    {
        $staff = $r->user()->isStaff();
        if ($staff) {
            abort_unless($r->user()->status === 'Active' && $r->user()->hasPermission('loans.manage'), 403);
        }
        $d = $r->validate(['user_id' => ($staff ? 'required' : 'nullable').'|integer|exists:users,id', 'copy_ids' => 'required|array|min:1|max:50', 'copy_ids.*' => 'required|integer|distinct|exists:book_copies,id']);

        return $this->service->createLoan($staff ? User::findOrFail($d['user_id']) : $r->user(), $d['copy_ids'], ! $staff);
    }

    public function loanAction(Request $r, Loan $loan)
    {
        $d = $r->validate(['action' => ['required', Rule::in(['approve', 'cancel'])], 'reason' => 'nullable|string|max:2000']);
        if ($r->user()->isStaff()) {
            abort_unless($r->user()->status === 'Active' && $r->user()->hasPermission('loans.manage'), 403);
        }

        return $this->service->loanAction($loan, $d['action'], $d['reason'] ?? null);
    }

    public function returns(Request $r, Loan $loan)
    {
        $d = $r->validate(['items' => 'required|array|min:1', 'items.*.item_id' => 'required|integer|distinct|exists:loan_items,id', 'items.*.condition' => ['required', Rule::in(['Good', 'Damaged', 'Lost', 'Maintenance'])], 'items.*.reason' => 'nullable|string|max:2000', 'items.*.fee' => 'nullable|integer|min:0|max:1000000000']);

        return $this->service->returnItems($loan, $d['items']);
    }

    public function renew(Request $r, LoanItem $item)
    {
        return $this->service->requestRenewal($item);
    }

    public function renewals(Request $r)
    {
        return Renewal::with('item.copy.book', 'item.loan.user:id,name')->orderByDesc('id')->paginate(20);
    }

    public function decideRenewal(Request $r, Renewal $renewal)
    {
        $d = $r->validate(['action' => ['required', Rule::in(['approve', 'reject'])], 'reason' => 'nullable|string|max:2000']);

        return $this->service->decideRenewal($renewal, $d['action'], $d['reason'] ?? null);
    }

    public function fines(Request $r)
    {
        return $this->scope(Fine::with('payments', 'user:id,name,member_number'), $r, 'fines.manage')->when($r->filled('status'), fn ($q) => $q->where('status', $r->query('status')))->orderByDesc('id')->paginate(20);
    }

    public function pay(Request $r, Fine $fine)
    {
        $d = $r->validate(['amount' => 'required|integer|min:1|max:1000000000', 'method' => ['required', Rule::in(['Cash', 'Transfer', 'Other'])], 'paid_at' => 'required|date|before_or_equal:'.Policy::today()->toDateString(), 'reference' => 'nullable|string|max:255']);

        return $this->service->pay($fine, $d);
    }

    public function notifications(Request $r)
    {
        return AppNotification::where('user_id', $r->user()->id)->orderByDesc('id')->paginate(20);
    }

    public function read(Request $r, AppNotification $notification)
    {
        abort_unless($notification->user_id === $r->user()->id, 403);
        $notification->update(['read_at' => now()]);

        return $notification;
    }
}
