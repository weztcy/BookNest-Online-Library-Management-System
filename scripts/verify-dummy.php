<?php

// Read-only relational checks against the persisted MariaDB dataset.
require '/app/vendor/autoload.php';
$app = require '/app/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\DB;

$sql = [
    'active_copy_mismatch' => "SELECT COUNT(*) n FROM loan_items i JOIN book_copies c ON c.id=i.book_copy_id JOIN loans l ON l.id=i.loan_id WHERE c.inventory_code LIKE 'DUMMY-BN-%' AND ((i.active_copy_id IS NOT NULL AND (i.active_copy_id<>i.book_copy_id OR i.returned_at IS NOT NULL OR (l.status='Pending' AND c.status<>'Reserved') OR (l.status IN ('Active','Overdue') AND c.status<>'Borrowed'))) OR (l.status IN ('Returned','Cancelled') AND i.active_copy_id IS NOT NULL))",
    'returned_before_borrowed' => "SELECT COUNT(*) n FROM loan_items i JOIN book_copies c ON c.id=i.book_copy_id WHERE c.inventory_code LIKE 'DUMMY-BN-%' AND i.returned_at<i.borrowed_at",
    'borrowed_before_acquisition' => "SELECT COUNT(*) n FROM loan_items i JOIN book_copies c ON c.id=i.book_copy_id WHERE c.inventory_code LIKE 'DUMMY-BN-%' AND DATE(i.borrowed_at)<c.acquired_at",
    'overlapping_copy_loans' => "SELECT COUNT(*) n FROM loan_items a JOIN loan_items b ON a.book_copy_id=b.book_copy_id AND a.id<b.id JOIN book_copies c ON c.id=a.book_copy_id WHERE c.inventory_code LIKE 'DUMMY-BN-%' AND a.borrowed_at IS NOT NULL AND b.borrowed_at IS NOT NULL AND a.borrowed_at<COALESCE(b.returned_at,'9999-12-31') AND b.borrowed_at<COALESCE(a.returned_at,'9999-12-31')",
    'payment_total_mismatch' => "SELECT COUNT(*) n FROM fines f LEFT JOIN (SELECT fine_id,SUM(amount) total FROM fine_payments GROUP BY fine_id) p ON p.fine_id=f.id WHERE f.paid<>COALESCE(p.total,0) OR f.paid>f.amount OR (f.status='Paid' AND f.paid<>f.amount) OR (f.status='Partially Paid' AND (f.paid=0 OR f.paid>=f.amount))",
    'ready_reservation_mismatch' => "SELECT COUNT(*) n FROM reservations r JOIN books b ON b.id=r.book_id LEFT JOIN book_copies c ON c.id=r.book_copy_id WHERE EXISTS (SELECT 1 FROM book_copies d WHERE d.book_id=b.id AND d.inventory_code LIKE 'DUMMY-BN-%') AND r.status='Ready' AND (c.id IS NULL OR c.status<>'Reserved' OR c.book_id<>r.book_id OR r.expires_at IS NULL)",
    'orphan_borrowed_copies' => "SELECT COUNT(*) n FROM book_copies c WHERE c.inventory_code LIKE 'DUMMY-BN-%' AND c.status='Borrowed' AND NOT EXISTS (SELECT 1 FROM loan_items i WHERE i.active_copy_id=c.id AND i.borrowed_at IS NOT NULL)",
    'orphan_reserved_copies' => "SELECT COUNT(*) n FROM book_copies c WHERE c.inventory_code LIKE 'DUMMY-BN-%' AND c.status='Reserved' AND NOT EXISTS (SELECT 1 FROM loan_items i JOIN loans l ON l.id=i.loan_id WHERE i.active_copy_id=c.id AND l.status='Pending') AND NOT EXISTS (SELECT 1 FROM reservations r WHERE r.book_copy_id=c.id AND r.status='Ready')",
    'missing_book_metadata' => "SELECT COUNT(*) n FROM books b WHERE EXISTS (SELECT 1 FROM book_copies c WHERE c.book_id=b.id AND c.inventory_code LIKE 'DUMMY-BN-%') AND (b.synopsis='' OR b.isbn IS NULL OR b.pages=0 OR NOT EXISTS(SELECT 1 FROM book_author a WHERE a.book_id=b.id) OR NOT EXISTS(SELECT 1 FROM book_category g WHERE g.book_id=b.id))",
    'loan_member_mismatch' => "SELECT COUNT(*) n FROM loans l JOIN users u ON u.id=l.user_id JOIN roles r ON r.id=u.role_id WHERE r.name<>'Member'",
    'fine_item_member_mismatch' => "SELECT COUNT(*) n FROM fines f JOIN loan_items i ON i.id=f.loan_item_id JOIN loans l ON l.id=i.loan_id WHERE f.user_id<>l.user_id",
    'pending_renewal_mismatch' => "SELECT COUNT(*) n FROM renewals r JOIN loan_items i ON i.id=r.loan_item_id WHERE r.status='Pending' AND (i.returned_at IS NOT NULL OR i.active_copy_id IS NULL OR i.borrowed_at IS NULL OR r.old_due_date<>i.due_date)",
    'returned_loan_incomplete' => "SELECT COUNT(*) n FROM loans l JOIN loan_items i ON i.loan_id=l.id WHERE l.status='Returned' AND i.returned_at IS NULL",
    'active_reservation_on_archived_book' => "SELECT COUNT(*) n FROM reservations r JOIN books b ON b.id=r.book_id WHERE b.archived=1 AND r.status IN ('Pending','Queued','Ready')",
    'due_before_borrowed' => "SELECT COUNT(*) n FROM loan_items i JOIN book_copies c ON c.id=i.book_copy_id WHERE c.inventory_code LIKE 'DUMMY-BN-%' AND i.due_date<DATE(i.borrowed_at)",
    'reservation_owner_mismatch' => "SELECT COUNT(*) n FROM loan_items i JOIN loans l ON l.id=i.loan_id JOIN reservations r ON r.id=i.reservation_id JOIN book_copies c ON c.id=i.book_copy_id WHERE l.user_id<>r.user_id OR r.book_id<>c.book_id OR r.book_copy_id<>i.book_copy_id",
];
$checks = [];
foreach ($sql as $key => $query) {
    $checks[$key] = (int) DB::selectOne($query)->n;
}
$tables = ['users', 'books', 'book_copies', 'authors', 'categories', 'publishers', 'loans', 'loan_items', 'reservations', 'renewals', 'fines', 'fine_payments', 'book_incidents', 'inventory_events', 'app_notifications', 'audit_logs'];
$counts = [];
foreach ($tables as $table) {
    $counts[$table] = DB::table($table)->count();
}
$statuses = [];
foreach (['users', 'book_copies', 'loans', 'reservations', 'renewals', 'fines', 'book_incidents'] as $table) {
    $statuses[$table] = DB::table($table)->selectRaw('status,COUNT(*) total')->groupBy('status')->pluck('total', 'status');
}
$result = ['checked_at' => now()->toIso8601String(), 'counts' => $counts, 'statuses' => $statuses, 'violations' => $checks];
echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE).PHP_EOL;
exit(array_sum($checks) > 0 ? 1 : 0);
