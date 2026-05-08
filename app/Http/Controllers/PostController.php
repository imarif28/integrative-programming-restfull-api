<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Http\Resources\PostResource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Database\QueryException;
use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\Gd\Driver;
use Utility\ImageFormatter;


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
            'image' => 'nullable|image|mimes:jpeg,png,jpg|max:4096',
        ], [
            'title.required' => 'Judul artikel wajib diisi.',
            'title.max' => 'Judul maksimal 100 karakter.',
            'status.required' => 'Status wajib diisi.',
            'status.in' => 'Status harus berupa draft atau published.',
            'content.required' => 'Konten artikel wajib diisi.',
            'image.image' => 'Berkas harus berupa gambar.',
            'image.mimes' => 'Format gambar harus jpeg, png, atau jpg.',
            'image.max' => 'Ukuran gambar tidak boleh lebih dari 4MB.',
        ]);

        $validatedData['user_id'] = auth()->id();

        // === LOGIKA INTERVENTION IMAGE ===
        if ($request->hasFile('image')) {
            $imageFile = $request->file('image');

            // Template nama file: post_{timestamp}_{user_id}
            $filename = ImageFormatter::formatName($imageFile->getClientOriginalName(), auth()->id());

            // Lokasi penyimpanan di storage/app/public/images
            $storagePath = storage_path('app/public/images');
            if (!file_exists($storagePath)) {
                mkdir($storagePath, 0755, true);
            }

            $path = $storagePath . '/' . $filename;

            try {
                // Inisialisasi murni Versi 3
                $manager = new ImageManager(new Driver());

                // Gunakan read() dengan memberikan variabel $imageFile langsung
                $image = $manager->read($imageFile);

                // Resize ke maksimal 800px
                $image->scale(width: 800);

                // Simpan format Jpeg kualitas 80%
                $image->toJpeg(80)->save($path);

                // Simpan path relatif ke database (tanpa 'storage/')
                $validatedData['image'] = 'images/' . $filename;
            } catch (\Exception $e) {
                return response()->json([
                    'message' => 'Gagal memproses gambar: ' . $e->getMessage(),
                    'error' => 'Image Processing Failed'
                ], 422);
            }
        }
        $post = Post::create($validatedData);

        // Hapus cache spesifik dan invalidasi daftar halaman post
        Cache::forget("posts.{$post->id}");
        Cache::tags(['posts'])->flush();

        return response()->json([
            'message' => 'Artikel berhasil dibuat',
            'id' => $post->id,
            'image_url' => $post->image ? asset('storage/' . $post->image) : null,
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
            'title' => 'sometimes|max:100',
            'status' => 'sometimes|in:draft,published',
            'content' => 'sometimes',
            'image' => 'nullable|image|mimes:jpeg,png,jpg|max:4096',
        ], [
            'title.max' => 'Judul maksimal 100 karakter.',
            'status.in' => 'Status harus berupa draft atau published.',
            'image.image' => 'Berkas harus berupa gambar.',
            'image.mimes' => 'Format gambar harus jpeg, png, atau jpg.',
            'image.max' => 'Ukuran gambar tidak boleh lebih dari 4MB.',
        ]);

        // === LOGIKA INTERVENTION IMAGE untuk UPDATE ===
        if ($request->hasFile('image')) {
            $imageFile = $request->file('image');

            // Template nama file: post_{timestamp}_{user_id}
            $filename = ImageFormatter::formatName($imageFile->getClientOriginalName(), auth()->id());

            // Lokasi penyimpanan di storage/app/public/images
            $storagePath = storage_path('app/public/images');
            if (!file_exists($storagePath)) {
                mkdir($storagePath, 0755, true);
            }

            $path = $storagePath . '/' . $filename;

            try {
                // Hapus gambar lama jika ada
                if ($post->image) {
                    $oldImagePath = storage_path('app/public/' . $post->image);
                    if (file_exists($oldImagePath)) {
                        try {
                            unlink($oldImagePath);
                        } catch (\Exception $fileError) {
                            // Log warning tapi lanjut dengan upload yang baru
                            \Illuminate\Support\Facades\Log::warning('Failed to delete old image: ' . $oldImagePath, ['error' => $fileError->getMessage()]);
                        }
                    }
                }

                // Inisialisasi Intervention Image v3
                $manager = new ImageManager(new Driver());

                // Baca file image
                $image = $manager->read($imageFile);

                // Resize ke maksimal 800px
                $image->scale(width: 800);

                // Simpan format Jpeg kualitas 80%
                $image->toJpeg(80)->save($path);

                // Simpan path relatif ke database (tanpa 'storage/')
                $validatedData['image'] = 'images/' . $filename;
            } catch (\Exception $e) {
                return response()->json([
                    'message' => 'Gagal memproses gambar: ' . $e->getMessage(),
                    'error' => 'Image Processing Failed'
                ], 422);
            }
        }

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

        // === CLEANUP IMAGE FILE SEBELUM DELETE ===
        if ($post->image) {
            $oldImagePath = storage_path('app/public/' . $post->image);
            if (file_exists($oldImagePath)) {
                try {
                    unlink($oldImagePath);
                } catch (\Exception $e) {
                    // Log error tapi jangan stop deletion
                    \Illuminate\Support\Facades\Log::warning('Failed to delete image file: ' . $oldImagePath, ['error' => $e->getMessage()]);
                }
            }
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
