<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Http\Resources\PostResource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Database\QueryException;

class PostController extends Controller
{
    /**
     * Mengambil daftar seluruh artikel.
     * Data diakses dari memori Redis. Jika tidak ditemukan, MySQL diakses dan data disimpan ke Redis.
     */
    public function index(Request $request)
    {
        $page = $request->input('page', 1);

        $paginatedData = Cache::tags(['posts'])->remember("posts.page.{$page}", 120, function () {
            $posts = Post::paginate(10);
            return [
                'data' => PostResource::collection($posts)->resolve(),
                'meta' => [
                    'total_records' => $posts->total(),
                    'current_page' => $posts->currentPage(),
                    'last_page' => $posts->lastPage(),
                ]
            ];
        });

        return response()->json($paginatedData);
    }

    /**
     * Menyimpan artikel baru ke MySQL.
     * Cache daftar artikel pada Redis dihapus untuk memastikan konsistensi data.
     */
    public function store(Request $request)
    {
        $validatedData = $request->validate([
            'title' => 'required|max:100',
            'status' => 'required|in:draft,published',
            'content' => 'required',
        ], [
            'title.required' => 'Judul artikel wajib diisi.',
            'title.max' => 'Judul maksimal 100 karakter.',
            'status.required' => 'Status wajib diisi.',
            'status.in' => 'Status harus berupa draft atau published.',
            'content.required' => 'Konten artikel wajib diisi.',
        ]);

        $validatedData['user_id'] = auth()->id();

        $post = Post::create($validatedData);

        // Hapus cache spesifik dan invalidasi daftar halaman post
        Cache::forget("posts.{$post->id}");
        Cache::tags(['posts'])->flush();

        return response()->json([
            'message' => 'Artikel berhasil dibuat',
            'id' => $post->id,
            'link' => "/posts/{$post->id}"
        ], 201);
    }

    /**
     * Mengambil satu artikel spesifik berdasarkan ID.
     */
    public function show(string $id)
    {
        $post = Cache::remember("posts.{$id}", 120, function () use ($id) {
            $data = Post::find($id);
            return $data ? (new PostResource($data))->resolve() : null;
        });

        if (!$post) {
            return response()->json([
                'message' => 'Artikel tidak ditemukan.',
                'error' => 'Not Found'
            ], 404);
        }

        return response()->json(['data' => $post]);
    }

    /**
     * Memperbarui data artikel pada MySQL.
     */
    public function update(Request $request, string $id)
    {
        $post = Post::find($id);

        // Error Handling: Jika ID tidak ada
        if (!$post) {
            return response()->json([
                'message' => 'Gagal memperbarui. Artikel dengan ID tersebut tidak ditemukan.',
                'error' => 'Not Found'
            ], 404);
        }

        if ($post->user_id !== auth()->id()) {
            return response()->json([
                'message' => 'Anda tidak memiliki izin untuk memperbarui artikel ini.',
                'error' => 'Unauthorized'
            ], 403);
        }

        $validatedData = $request->validate([
            'title' => 'sometimes|required|max:100',
            'status' => 'sometimes|required|in:draft,published',
            'content' => 'sometimes|required',
        ], [
            'title.max' => 'Judul maksimal 100 karakter.',
            'status.in' => 'Status harus berupa draft atau published.',
        ]);

        $post->update($validatedData);

        // Membersihkan cache spesifik dan invalidasi daftar halaman post
        Cache::forget("posts.{$id}");
        Cache::tags(['posts'])->flush();

        return response()->json([
            'message' => 'Artikel berhasil diperbarui.',
            'data' => (new PostResource($post))->resolve()
        ]);
    }

    /**
     * Menghapus artikel dari MySQL.
     */
    public function destroy(string $id)
    {
        $post = Post::find($id);

        // Error Handling: Jika ID tidak ada
        if (!$post) {
            return response()->json([
                'message' => 'Gagal menghapus. Artikel tidak ditemukan.',
                'error' => 'Not Found'
            ], 404);
        }

        if ($post->user_id !== auth()->id()) {
            return response()->json([
                'message' => 'Anda tidak memiliki izin untuk menghapus artikel ini.',
                'error' => 'Unauthorized'
            ], 403);
        }

        try {
            $post->delete();
        } catch (QueryException $e) {
            if ($e->getCode() == '23000') {
                return response()->json([
                    'message' => 'Gagal menghapus artikel. Masih ada komentar yang terhubung dengan artikel ini. Hapus komentar terlebih dahulu sebelum menghapus artikel.',
                    'error' => 'Foreign Key Constraint'
                ], 409);
            }
            throw $e;
        }

        Cache::forget("posts.{$id}");
        Cache::tags(['posts'])->flush();

        return response()->json([
            'id' => $id,
            'deleted' => true,
            'message' => 'Artikel telah berhasil dihapus dari sistem.'
        ]);
    }
}