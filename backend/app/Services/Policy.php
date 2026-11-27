<?php

namespace App\Services;

use App\Models\LibrarySetting;

class Policy
{
    public const DEFAULTS = [
        'library_name' => 'BookNest Library', 'contact' => 'halo@booknest.local', 'address' => 'Jl. Literasi No. 12, Jakarta',
        'timezone' => 'Asia/Jakarta', 'date_format' => 'd/m/Y', 'self_registration' => true, 'registration_approval' => true,
        'self_loan' => true, 'loan_approval' => true, 'reservation_approval' => false,
        'max_loans' => 5, 'loan_days' => 14, 'max_renewals' => 2, 'renewal_days' => 7, 'renewal_approval' => true,
        'max_reservations' => 3, 'pickup_hours' => 48, 'fine_per_day' => 1000, 'count_weekends' => true, 'holidays' => [],
        'fine_rounding' => 1, 'block_unpaid' => true, 'partial_payments' => true,
        'notifications_enabled' => true, 'reminder_days' => 2, 'reminder_frequency_days' => 1,
        'damage_fee' => 25000, 'lost_fee' => 100000,
    ];

    public static function get(): array
    {
        return array_replace(self::DEFAULTS, LibrarySetting::find(1)?->data ?? []);
    }

    public static function today()
    {
        return now(self::get()['timezone'])->startOfDay();
    }
}
