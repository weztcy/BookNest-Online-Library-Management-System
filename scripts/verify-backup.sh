#!/bin/sh
set -eu
mariadb -uroot -p"$MARIADB_ROOT_PASSWORD" <<'SQL'
CREATE DATABASE IF NOT EXISTS booknest_restore_check;
SQL
mariadb -uroot -p"$MARIADB_ROOT_PASSWORD" booknest_restore_check < /tmp/booknest-restore-check.sql
mariadb -uroot -p"$MARIADB_ROOT_PASSWORD" booknest_restore_check <<'SQL'
SELECT COUNT(*) AS books FROM books;
SELECT COUNT(*) AS loans FROM loans;
CHECK TABLE books, book_copies, loans, loan_items, fines, fine_payments;
SQL
