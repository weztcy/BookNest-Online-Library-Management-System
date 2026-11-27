<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\BookCopy;
use App\Models\BookIncident;
use App\Models\Fine;
use App\Models\LibrarySetting;
use App\Models\Loan;
use App\Models\LoanItem;
use App\Models\Reservation;
use App\Models\Role;
use App\Models\User;
use App\Services\Activity;
use App\Services\Circulation;
use App\Services\Policy;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class AdminController extends Controller
{
    public const PERMISSIONS = ['catalog.manage', 'inventory.manage', 'members.manage', 'reservations.manage', 'loans.manage', 'fines.manage', 'fines.waive', 'incidents.manage', 'reports.view', 'reports.export', 'settings.manage', 'users.manage', 'roles.manage', 'audit.view'];

    public function users(Request $r)
    {
        $q = User::with('role');
        if (! $r->user()->hasPermission('users.manage') || $r->boolean('members_only')) {
            $q->whereHas('role', fn ($q) => $q->where('name', 'Member'));
        }
        if ($s = $r->query('q')) {
            $q->where(fn ($q) => $q->where('name', 'like', "%$s%")->orWhere('email', 'like', "%$s%")->orWhere('member_number', 'like', "%$s%")->orWhere('phone', 'like', "%$s%"));
        }

        return $q->when($r->filled('status'), fn ($q) => $q->where('status', $r->query('status')))->orderByDesc('id')->paginate(30);
    }

    public function userDetail(Request $r, User $user)
    {
        abort_unless($user->role->name === 'Member' || $r->user()->hasPermission('users.manage'), 403);

        return ['user' => $user->load('role'), 'loans' => Loan::with('items.copy.book')->where('user_id', $user->id)->latest()->get(),
            'reservations' => Reservation::with('book')->where('user_id', $user->id)->latest()->get(), 'fines' => Fine::with('payments')->where('user_id', $user->id)->latest()->get()];
    }

    public function saveUser(Request $r, ?User $user = null)
    {
        $admin = $r->user()->hasPermission('users.manage');
        abort_if($user && $user->role->name !== 'Member' && ! $admin, 403);
        $d = $r->validate(['name' => 'required|string|max:150', 'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user?->id)], 'phone' => 'required|string|max:30', 'address' => 'required|string|max:2000',
            'status' => ['required', Rule::in(['Pending', 'Active', 'Suspended', 'Expired', 'Rejected'])], 'role_id' => 'nullable|integer|exists:roles,id',
            'password' => [$user ? 'nullable' : 'required', Password::min(10)->letters()->numbers()], 'reason' => 'required|string|max:2000']);

        return app(Circulation::class)->atomic(function () use ($d, $user, $admin) {
            $reason = $d['reason'];
            unset($d['reason']);
            if (empty($d['password'])) {
                unset($d['password']);
            }
            if (! $admin) {
                $d['role_id'] = Role::where('name', 'Member')->firstOrFail()->id;
            }
            $d['role_id'] ??= Role::where('name', 'Member')->firstOrFail()->id;
            if ($user && $user->id === auth()->id()) {
                Circulation::fail($d['status'] !== 'Active' || $d['role_id'] !== $user->role_id, 'Anda tidak dapat menonaktifkan atau mengganti role akun sendiri.');
            }
            if ($user && $user->role->name === 'Admin' && ($d['status'] !== 'Active' || Role::find($d['role_id'])->name !== 'Admin')) {
                Circulation::fail(User::where('status', 'Active')->whereHas('role', fn ($q) => $q->where('name', 'Admin'))->count() <= 1, 'Minimal satu administrator aktif harus dipertahankan.');
            }
            if ($user && $user->role->name === 'Member' && Role::find($d['role_id'])->name !== 'Member') {
                Circulation::fail(LoanItem::whereNotNull('active_copy_id')->whereHas('loan', fn ($q) => $q->where('user_id', $user->id))->exists() || Reservation::where('user_id', $user->id)->whereIn('status', ['Pending', 'Queued', 'Ready'])->exists() || Fine::where('user_id', $user->id)->whereIn('status', ['Unpaid', 'Partially Paid'])->exists(), 'Selesaikan pinjaman, reservasi, dan denda sebelum mengganti role.');
            }
            $before = $user ? collect($user->getAttributes())->except(['password', 'remember_token'])->all() : null;
            if ($user) {
                $user->update($d + ['status_reason' => $reason]);
            } else {
                $user = User::create($d + ['member_number' => 'MBR-'.strtoupper(Str::random(10)), 'status_reason' => $reason]);
            }
            Activity::log('user.saved', $user, $before, $reason);
            Activity::notify($user->id, 'Status keanggotaan diperbarui', $user->status.' — '.$reason);
            app(Circulation::class)->allocateForUser($user->id);

            return $user->load('role');
        });
    }

    public function settings()
    {
        return Policy::get();
    }

    public function saveSettings(Request $r)
    {
        $rules = ['library_name' => 'required|string|max:150', 'contact' => 'required|string|max:255', 'address' => 'required|string|max:1000', 'timezone' => 'required|timezone', 'date_format' => ['required', Rule::in(['d/m/Y', 'd M Y', 'Y-m-d'])], 'holidays' => 'present|array|max:366', 'holidays.*' => 'date_format:Y-m-d'];
        foreach (['self_registration', 'registration_approval', 'self_loan', 'loan_approval', 'reservation_approval', 'renewal_approval', 'count_weekends', 'block_unpaid', 'partial_payments', 'notifications_enabled'] as $k) {
            $rules[$k] = 'required|boolean';
        }
        foreach (['max_loans' => 50, 'loan_days' => 365, 'max_renewals' => 20, 'renewal_days' => 365, 'max_reservations' => 50, 'pickup_hours' => 720, 'fine_per_day' => 10000000, 'fine_rounding' => 100000, 'reminder_days' => 30, 'reminder_frequency_days' => 30, 'damage_fee' => 1000000000, 'lost_fee' => 1000000000] as $k => $max) {
            $rules[$k] = 'required|integer|min:'.(in_array($k, ['max_renewals', 'fine_per_day', 'reminder_days', 'damage_fee', 'lost_fee']) ? 0 : 1).'|max:'.$max;
        }
        $d = $r->validate($rules);

        return app(Circulation::class)->atomic(function () use ($d) {
            $m = LibrarySetting::findOrFail(1);
            $before = $m->data;
            $m->update(['data' => $d]);
            Activity::log('settings.updated', $m, $before);

            return $d;
        });
    }

    public function roles()
    {
        return ['roles' => Role::all(), 'permissions' => self::PERMISSIONS];
    }

    public function roleOptions()
    {
        return Role::all(['id', 'name']);
    }

    public function saveRole(Request $r, Role $role)
    {
        $d = $r->validate(['permissions' => 'present|array', 'permissions.*' => ['string', Rule::in(self::PERMISSIONS)]]);
        Circulation::fail($role->name === 'Admin', 'Hak akses Admin dipertahankan untuk pemulihan sistem.');
        Circulation::fail($role->name === 'Member' && count($d['permissions']) > 0, 'Anggota hanya memiliki akses data pribadi.');
        $before = $role->getAttributes();
        $role->update($d);
        Activity::log('role.updated', $role, $before);

        return $role;
    }

    public function audit(Request $r)
    {
        return AuditLog::with('actor:id,name')->when($r->filled('q'), fn ($q) => $q->where('action', 'like', '%'.$r->query('q').'%'))->latest('id')->paginate(30);
    }

    public function waive(Request $r, Fine $fine)
    {
        $d = $r->validate(['reason' => 'required|string|max:2000']);

        return app(Circulation::class)->atomic(function () use ($fine, $d) {
            $fine->refresh();
            Circulation::fail(in_array($fine->status, ['Paid', 'Waived']), 'Denda sudah diselesaikan.');
            $before = $fine->getAttributes();
            $fine->update(['status' => 'Waived']);
            Activity::log('fine.waived', $fine, $before, $d['reason']);
            Activity::notify($fine->user_id, 'Denda dibebaskan', $d['reason']);
            app(Circulation::class)->allocateForUser($fine->user_id);

            return $fine;
        });
    }

    public function incidents(Request $r)
    {
        return BookIncident::with('copy.book')->orderByDesc('id')->paginate(20);
    }

    public function incident(Request $r, ?BookIncident $incident = null)
    {
        $d = $r->validate(['book_copy_id' => 'required|integer|exists:book_copies,id', 'type' => ['required', Rule::in(['Damaged', 'Lost', 'Maintenance'])],
            'description' => 'required|string|max:4000', 'occurred_at' => 'required|date|before_or_equal:'.Policy::today()->toDateString(), 'user_id' => 'nullable|integer|exists:users,id', 'documentation_url' => 'nullable|url:http,https|max:1000', 'status' => ['required', Rule::in(['Open', 'Resolved'])], 'resolution' => 'nullable|string|max:4000',
            'copy_status' => ['required', Rule::in(['Available', 'Damaged', 'Lost', 'Maintenance', 'Archived'])], 'fee' => 'nullable|integer|min:0|max:1000000000']);

        return app(Circulation::class)->atomic(function () use ($d, $incident) {
            $copy = BookCopy::findOrFail($d['book_copy_id']);
            Circulation::fail($incident && $incident->book_copy_id !== $copy->id, 'Eksemplar kasus tidak dapat diubah.');
            Circulation::fail(in_array($copy->status, ['Borrowed', 'Reserved']) || LoanItem::where('active_copy_id', $copy->id)->exists(), 'Gunakan pengembalian untuk mencatat kondisi buku yang sedang dialokasikan.');
            Circulation::fail($d['status'] === 'Resolved' && empty($d['resolution']), 'Catatan penyelesaian wajib diisi.');
            Circulation::fail($d['status'] === 'Open' && $d['copy_status'] === 'Available', 'Kasus terbuka tidak boleh menjadikan buku tersedia.');
            Circulation::fail($incident && ($d['fee'] ?? 0) > 0, 'Denda hanya dapat dibuat saat pencatatan kasus baru.');
            Circulation::fail(($d['fee'] ?? 0) > 0 && empty($d['user_id']), 'Anggota penanggung jawab wajib dipilih untuk denda.');
            $copyStatus = $d['copy_status'];
            $fee = $d['fee'] ?? 0;
            unset($d['copy_status'],$d['fee']);
            $before = $incident?->getAttributes();
            if ($incident) {
                $incident->update($d);
            } else {
                $incident = BookIncident::create($d + ['actor_id' => auth()->id()]);
            }
            Activity::copy($copy, ['status' => $copyStatus, 'condition' => $d['type']], $d['resolution'] ?: $d['description']);
            if ($fee > 0) {
                app(Circulation::class)->fine($d['user_id'], null, $d['type'], $fee, $d['description']);
            } Activity::log('incident.saved', $incident, $before);
            app(Circulation::class)->allocate($copy->book_id);

            return $incident->load('copy.book');
        });
    }
}
