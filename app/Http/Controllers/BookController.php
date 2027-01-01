<?php

namespace App\Http\Controllers;

use App\Http\Resources\BookAboutResource;
use App\Models\Book;
use App\Services\BookMetadata;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use ZipArchive;

class BookController extends Controller
{
    private function admin(): void
    {
        abort_unless(Auth::user() && Auth::user()->user && Auth::user()->user->role === 'admin', 403);
    }

    private function listQuery()
    {
        return DB::table('books')->leftJoin('genres', 'books.genre_book_id', '=', 'genres.id')
            ->leftJoin('book_status', 'books.book_status_id', '=', 'book_status.id')
            ->select('books.id', 'books.title', 'books.bookimg', 'books.reting', 'books.author', 'books.release', 'genres.genre', 'genres.genrename', 'book_status.status');
    }

    public function search(Request $request)
    {
        $data = $request->validate(['query' => 'nullable|string|max:200']);
        $search = trim($data['query'] ?? '');
        if ($search === '') {
            return response()->json(['data' => []]);
        }
        $pattern = '%'.$search.'%';
        $books = $this->listQuery()->where(function ($query) use ($pattern) {
            $query->where('books.title', 'like', $pattern)->orWhere('books.author', 'like', $pattern)
                ->orWhere('books.release', 'like', $pattern)->orWhere('genres.genrename', 'like', $pattern);
        })->orderByDesc('books.id')->limit(100)->get();
        return response()->json(['data' => $books]);
    }

    public function getgenres()
    {
        return response()->json(['data' => DB::table('genres')->select('genre', 'id', 'genrename')->get()]);
    }

    public function getgenre($genre)
    {
        $row = DB::table('genres')->where('genre', $genre)->select('genre', 'id', 'genrename')->first();
        return $row ? response()->json(['data' => $row]) : response()->json(['error' => 'Genre not found'], 404);
    }

    public function creategenre(Request $request)
    {
        $this->admin();
        $validator = Validator::make($request->all(), ['genre' => 'required|string|max:100|unique:genres', 'genrename' => 'required|string|max:100']);
        if ($validator->fails()) {
            return response()->json(['error' => $validator->errors()], 422);
        }
        DB::table('genres')->insert($validator->validated());
        return response()->noContent();
    }

    public function createstatus(Request $request)
    {
        $this->admin();
        $validator = Validator::make($request->all(), ['status' => 'required|string|max:100|unique:book_status']);
        if ($validator->fails()) {
            return response()->json(['error' => $validator->errors()], 422);
        }
        DB::table('book_status')->insert($validator->validated());
        return response()->noContent();
    }

    public function getStatus()
    {
        return response()->json(['data' => DB::table('book_status')->get()]);
    }

    public function getbookid($bookid)
    {
        $book = Book::find($bookid);
        if (!$book) {
            return response()->json(['error' => 'Book not found'], 404);
        }
        return response()->json(['data' => BookAboutResource::make($book), 'watch' => DB::table('watchbooks')->where('watch_book_id', $bookid)->count()]);
    }

    private function bookRules(bool $update): array
    {
        $required = $update ? 'sometimes|required' : 'required';
        return [
            'title' => $required.'|string|max:255', 'author' => $required.'|string|max:255',
            'description' => 'nullable|string|max:50000',
            'genre_book_id' => 'nullable|integer|exists:genres,id', 'book_status_id' => 'nullable|integer|exists:book_status,id',
            'reting' => 'nullable|numeric|min:0|max:5', 'release' => 'nullable|string|max:100',
            'bookimg' => 'nullable|file|mimes:jpeg,jpg,png,gif,webp|max:4096',
            'bookurl' => 'nullable|file|mimes:zip|max:20480',
            'metadata_provider' => 'nullable|required_with:metadata_id|in:openlibrary,gutenberg',
            'metadata_id' => 'nullable|required_with:metadata_provider|string|max:32',
        ];
    }

    private function validateMetadataSource($validator, Request $request): void
    {
        $validator->after(function ($validation) use ($request) {
            $input = $request->all();
            if (array_key_exists('metadata_provider', $input) !== array_key_exists('metadata_id', $input)) {
                $validation->errors()->add('metadata_id', 'Укажите источник и идентификатор одновременно.');
            }
            if ($request->filled('metadata_provider') && $request->filled('metadata_id')) {
                $provider = $request->input('metadata_provider');
                $id = $request->input('metadata_id');
                if (!is_string($provider) || !is_string($id) || BookMetadata::sourceUrl($provider, $id) === null) {
                    $validation->errors()->add('metadata_id', 'Некорректный идентификатор источника метаданных.');
                }
            }
        });
    }

    private function bookData(Request $request, array $data): array
    {
        unset($data['bookimg'], $data['bookurl']);
        foreach (['bookimg' => 'public/images', 'bookurl' => 'public/path'] as $field => $dir) {
            if ($request->hasFile($field)) {
                $data[$field] = $request->file($field)->store($dir);
            }
        }
        return $data;
    }

    public function createbook(Request $request)
    {
        $this->admin();
        $validator = Validator::make($request->all(), $this->bookRules(false));
        $this->validateMetadataSource($validator, $request);
        if ($validator->fails()) {
            return response()->json(['error' => $validator->errors()], 422);
        }
        Book::create($this->bookData($request, $validator->validated()));
        return response()->noContent();
    }

    public function getgenrebooks($genreid)
    {
        $books = $this->listQuery()->where('genres.genre', $genreid)->orderByDesc('books.reting')->paginate(30);
        return response()->json(['data' => $books]);
    }

    public function getnewbooks()
    {
        return response()->json(['data' => BookAboutResource::collection(Book::orderByDesc('id')->limit(30)->get())]);
    }

    public function getpopularbooks()
    {
        return response()->json(['data' => BookAboutResource::collection(Book::orderByDesc('reting')->orderByDesc('id')->limit(30)->get())]);
    }

    private function storedBook($id)
    {
        $book = Book::find($id);
        if (!$book || !$book->bookurl || !preg_match('~^public/[a-zA-Z0-9._/-]+$~D', $book->bookurl) || strpos($book->bookurl, '..') !== false || !Storage::exists($book->bookurl)) {
            return null;
        }
        return $book->bookurl;
    }

    public function doumlonddook($id)
    {
        $path = $this->storedBook($id);
        return $path ? Storage::download($path) : response()->json(['error' => 'Book file not found'], 404);
    }

    public function read($id)
    {
        $path = $this->storedBook($id);
        if (!$path) {
            return response()->json(['error' => 'Book file not found'], 404);
        }
        $zip = new ZipArchive();
        if ($zip->open(Storage::path($path)) !== true) {
            return response()->json(['error' => 'Unsupported book file'], 422);
        }
        try {
            // Avoid decompressing an arbitrary archive or binary files. The
            // reader only displays bounded UTF-8/CP1251 plain text (TXT/FB2).
            for ($i = 0; $i < min($zip->numFiles, 100); $i++) {
                $entry = $zip->statIndex($i);
                if (!$entry || !preg_match('/\.(txt|fb2)$/iD', $entry['name'])) {
                    continue;
                }
                if ($entry['size'] > 5 * 1024 * 1024) {
                    return response()->json(['error' => 'Book text is too large'], 422);
                }
                $content = $zip->getFromIndex($i, 5 * 1024 * 1024 + 1);
                if (!is_string($content)) {
                    continue;
                }
                if (strlen($content) > 5 * 1024 * 1024) {
                    return response()->json(['error' => 'Book text is too large'], 422);
                }
                if (!mb_check_encoding($content, 'UTF-8')) {
                    $content = mb_convert_encoding($content, 'UTF-8', 'Windows-1251');
                }
                if (preg_match('/\.fb2$/iD', $entry['name'])) {
                    $content = preg_replace('/<\/(p|title|section)>/i', "\n", $content);
                    $content = html_entity_decode(strip_tags($content), ENT_QUOTES | ENT_XML1, 'UTF-8');
                }
                return response()->json(['data' => str_replace(["\r\n", "\r"], "\n", (substr($content, 0, 3) === "\xEF\xBB\xBF" ? substr($content, 3) : $content))]);
            }
            return response()->json(['error' => 'No readable text in archive'], 422);
        } finally {
            $zip->close();
        }
    }

    public function DeleteBooks($id)
    {
        $this->admin();
        return Book::whereKey($id)->delete() ? response()->noContent() : response()->json(['error' => 'Book not found'], 404);
    }

    public function Update(Request $request)
    {
        $this->admin();
        $validator = Validator::make($request->all(), ['id' => 'required|integer|exists:books,id'] + $this->bookRules(true));
        $this->validateMetadataSource($validator, $request);
        if ($validator->fails()) {
            return response()->json(['error' => $validator->errors()], 422);
        }
        $data = $this->bookData($request, $validator->validated());
        $book = Book::findOrFail($data['id']);
        unset($data['id']);
        $book->update($data);
        return response()->noContent();
    }

    public function getbooksFilter($filter)
    {
        if ($filter === 'new') {
            return $this->getnewbooks();
        }
        if ($filter === 'popular') {
            return $this->getpopularbooks();
        }
        if ($filter === 'topview') {
            $views = DB::table('watchbooks')->selectRaw('watch_book_id, COUNT(*) AS views')->groupBy('watch_book_id');
            $books = Book::query()->leftJoinSub($views, 'views', 'books.id', '=', 'views.watch_book_id')->select('books.*')->orderByRaw('COALESCE(views.views, 0) DESC')->orderByDesc('books.id')->limit(30)->get();
            return response()->json(['data' => BookAboutResource::collection($books)]);
        }
        return response()->json(['error' => 'Unknown filter'], 404);
    }
}
