<?php

namespace App\Http\Controllers;

use App\Models\Author;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Category;
use App\Models\LoanItem;
use App\Models\Publisher;
use App\Services\Activity;
use App\Services\Circulation;
use App\Services\Policy;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CatalogController extends Controller
{
    public function info()
    {
        $p = Policy::get();

        return ['settings' => array_intersect_key($p, array_flip(['library_name', 'contact', 'address', 'timezone', 'date_format', 'self_registration', 'self_loan', 'loan_days', 'max_loans', 'max_reservations', 'pickup_hours', 'fine_per_day', 'damage_fee', 'lost_fee'])),
            'categories' => Category::where('archived', false)->orderBy('name')->get(), 'authors' => Author::where('archived', false)->orderBy('name')->get(), 'publishers' => Publisher::where('archived', false)->orderBy('name')->get(),
            'counts' => ['books' => Book::where('archived', false)->count(), 'copies' => BookCopy::where('status', 'Available')->whereHas('book', fn ($q) => $q->where('archived', false))->count()]];
    }

    public function query(Request $r)
    {
        $q = Book::with(['authors', 'categories', 'publisher'])->withCount(['copies', 'copies as available_count' => fn ($q) => $q->where('status', 'Available')]);
        if ($r->user()?->status !== 'Active' || ! $r->user()?->isStaff() || ! $r->user()?->hasPermission('catalog.manage') || ! $r->boolean('include_archived')) {
            $q->where('archived', false);
        }
        if ($s = $r->query('q')) {
            $q->where(fn ($q) => $q->where('title', 'like', "%$s%")->orWhere('isbn', 'like', "%$s%")->orWhereHas('authors', fn ($q) => $q->where('name', 'like', "%$s%"))->orWhereHas('categories', fn ($q) => $q->where('name', 'like', "%$s%")));
        }
        foreach (['category' => 'categories', 'author' => 'authors'] as $key => $rel) {
            if ($r->filled($key)) {
                $q->whereHas($rel, fn ($q) => $q->where($rel.'.id', $r->query($key)));
            }
        }
        if ($r->filled('publisher')) {
            $q->where('publisher_id', $r->query('publisher'));
        } if ($r->filled('year')) {
            $q->where('year', $r->query('year'));
        }
        if ($r->boolean('available')) {
            $q->whereHas('copies', fn ($q) => $q->where('status', 'Available'));
        }
        if ($r->query('sort') === 'popular') {
            $q->withCount(['copies as popularity' => fn ($q) => $q->join('loan_items', 'book_copies.id', '=', 'loan_items.book_copy_id')->whereNotNull('loan_items.borrowed_at')])->orderByDesc('popularity');
        } elseif ($r->query('sort') === 'year') {
            $q->orderByDesc('year');
        } else {
            $q->orderBy('title');
        }

        return $q->orderBy('id');
    }

    public function index(Request $r)
    {
        return $this->query($r)->paginate(min(48, max(1, (int) $r->query('per_page', 12))));
    }

    public function show(Request $r, Book $book)
    {
        abort_if($book->archived && ! ($r->user()?->status === 'Active' && $r->user()?->isStaff() && $r->user()?->hasPermission('catalog.manage')), 404);
        $book->load(['authors', 'categories', 'publisher']);
        $book->setAttribute('copy_statuses', $book->copies()->selectRaw('status, COUNT(*) as count')->groupBy('status')->get());
        // Inventory codes needed for a loan request, but procurement/history are staff-only.
        $book->setAttribute('copies', ($r->user()?->status === 'Active' && $r->user()?->isStaff() && $r->user()?->hasPermission('inventory.manage')) ? $book->copies()->get() : $book->copies()->get(['id', 'inventory_code', 'status', 'shelf']));

        return $book;
    }

    public function save(Request $r, ?Book $book = null)
    {
        $d = $r->validate(['title' => 'required|string|max:255', 'isbn' => ['nullable', 'string', 'max:30', Rule::unique('books')->ignore($book?->id)], 'synopsis' => 'required|string|max:10000',
            'publisher_id' => 'required|exists:publishers,id', 'year' => 'required|integer|min:1000|max:2200', 'language' => 'required|string|max:60', 'pages' => 'required|integer|min:1|max:100000',
            'cover_url' => 'nullable|url:http,https|max:1000', 'cover_color' => 'required|regex:/^#[0-9a-fA-F]{6}$/', 'author_ids' => 'required|array|min:1', 'author_ids.*' => 'integer|exists:authors,id',
            'category_ids' => 'required|array|min:1', 'category_ids.*' => 'integer|exists:categories,id', 'archived' => 'sometimes|boolean']);

        return app(Circulation::class)->atomic(function () use ($d, $book) {
            $before = $book ? $book->getAttributes() + ['author_ids' => $book->authors()->pluck('authors.id')->all(), 'category_ids' => $book->categories()->pluck('categories.id')->all()] : null;
            $authors = $d['author_ids'];
            $categories = $d['category_ids'];
            unset($d['author_ids'],$d['category_ids']);
            Circulation::fail(Publisher::find($d['publisher_id'])->archived || Author::whereIn('id', $authors)->where('archived', true)->exists() || Category::whereIn('id', $categories)->where('archived', true)->exists(), 'Pilih penulis, kategori, dan penerbit yang aktif.');
            if ($book) {
                $book->update($d);
            } else {
                $book = Book::create($d);
            }
            $book->authors()->sync($authors);
            $book->categories()->sync($categories);
            Activity::log('book.saved', $book, $before, null, $book->getAttributes() + ['author_ids' => $authors, 'category_ids' => $categories]);

            return $book->load('authors', 'categories', 'publisher');
        });
    }

    public function references(Request $r, string $type)
    {
        return $this->referenceModel($type)::orderBy('name')->get();
    }

    private function referenceModel(string $type): string
    {
        return match ($type) {
            'authors' => Author::class,'categories' => Category::class,'publishers' => Publisher::class,default => abort(404)
        };
    }

    public function saveReference(Request $r, string $type, ?int $id = null)
    {
        $class = $this->referenceModel($type);
        $model = $id ? $class::findOrFail($id) : null;
        $d = $r->validate(['name' => ['required', 'string', 'max:150', Rule::unique($type)->ignore($id)], 'archived' => 'required|boolean']);
        $d['name'] = trim(preg_replace('/\s+/u', ' ', $d['name']));
        Circulation::fail($class::whereRaw('LOWER(name) = ?', [mb_strtolower($d['name'])])->when($id, fn ($q) => $q->where('id', '!=', $id))->exists(), 'Nama ini sudah digunakan.');
        $before = $model?->getAttributes();
        if ($model) {
            $model->update($d);
        } else {
            $model = $class::create($d);
        }
        Activity::log('reference.saved', $model, $before);

        return $model;
    }

    public function copies(Request $r)
    {
        return BookCopy::with('book')->when($r->filled('q'), fn ($q) => $q->where(fn ($q) => $q->where('inventory_code', 'like', '%'.$r->query('q').'%')->orWhereHas('book', fn ($q) => $q->where('title', 'like', '%'.$r->query('q').'%'))))
            ->when($r->filled('status'), fn ($q) => $q->where('status', $r->query('status')))->when($r->filled('book_id'), fn ($q) => $q->where('book_id', $r->query('book_id')))->orderByDesc('id')->paginate(20);
    }

    public function copyDetail(BookCopy $copy)
    {
        return $copy->load('book', 'events');
    }

    public function addCopies(Request $r)
    {
        $d = $r->validate(['book_id' => 'required|exists:books,id', 'codes' => 'required|array|min:1|max:100', 'codes.*' => 'required|string|max:60|distinct|unique:book_copies,inventory_code',
            'shelf' => 'required|string|max:100', 'condition' => 'required|string|max:100', 'acquired_at' => 'required|date', 'source' => 'nullable|string|max:255', 'price' => 'required|integer|min:0|max:1000000000']);

        return app(Circulation::class)->atomic(function () use ($d) {
            Circulation::fail(Book::find($d['book_id'])->archived, 'Buku telah diarsipkan.');
            $codes = $d['codes'];
            unset($d['codes']);
            $result = [];
            foreach ($codes as $code) {
                $copy = BookCopy::create($d + ['inventory_code' => $code]);
                Activity::copy($copy, [], 'Inventaris baru');
                $result[] = $copy;
            }

            return $result;
        });
    }

    public function updateCopy(Request $r, BookCopy $copy)
    {
        $d = $r->validate(['status' => ['required', Rule::in(['Available', 'Maintenance', 'Damaged', 'Lost', 'Archived'])], 'shelf' => 'required|string|max:100', 'condition' => 'required|string|max:100', 'reason' => 'required|string|max:2000']);

        return app(Circulation::class)->atomic(function () use ($d, $copy) {
            $copy->refresh();
            Circulation::fail(in_array($copy->status, ['Borrowed', 'Reserved']) || LoanItem::where('active_copy_id', $copy->id)->exists(), 'Selesaikan transaksi atau reservasi sebelum mengubah eksemplar.');
            $reason = $d['reason'];
            unset($d['reason']);
            Activity::copy($copy, $d, $reason);
            app(Circulation::class)->allocate($copy->book_id);

            return $copy->refresh();
        });
    }
}
