<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Transformers\PostTransformer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Database\QueryException;
use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\Gd\Driver;
use Utility\ImageFormatter;
use Throwable;

class PostController extends Controller
{
    /**
     * Mengambil daftar seluruh artikel.
     */
    public function index(Request $request)
    {
        $page = $request->input('page', 1);

        $paginatedData = Cache::tags(['posts'])->remember("posts.page.{$page}", 120, function () {
            $posts = Post::paginate(10);

            // Fractal: transformasi collection dengan metadata paginasi
            $transformed = fractal()
                ->collection($posts, new PostTransformer())
                ->serializeWith(new \League\Fractal\Serializer\ArraySerializer())
                ->toArray();

            return [
                'data' => $transformed['data'],
                'meta' => [
                    'total_records' => $posts->total(),
                    'current_page'  => $posts->currentPage(),
                    'last_page'     => $posts->lastPage(),
                ]
            ];
        });

        return response()->json($paginatedData);
    }

    /**
     * Menyimpan artikel baru ke MySQL.
     */
    public function store(Request $request)
    {
        $validatedData = $request->validate([
            'title'   => 'required|max:100',
            'status'  => 'required|in:draft,published',
            'content' => 'required',
            'image'   => 'nullable|image|mimes:jpeg,png,jpg|max:4096',
        ], [
            'title.required'   => 'Judul artikel wajib diisi.',
            'title.max'        => 'Judul maksimal 100 karakter.',
            'status.required'  => 'Status wajib diisi.',
            'status.in'        => 'Status harus berupa draft atau published.',
            'content.required' => 'Konten artikel wajib diisi.',
            'image.image'      => 'Berkas harus berupa gambar.',
            'image.mimes'      => 'Format gambar harus jpeg, png, atau jpg.',
            'image.max'        => 'Ukuran gambar tidak boleh lebih dari 4MB.',
        ]);

        $validatedData['user_id'] = auth()->id();

        if ($request->hasFile('image')) {
            $imageFile  = $request->file('image');
            $filename   = ImageFormatter::formatName($imageFile->getClientOriginalName(), auth()->id());
            $storagePath = storage_path('app/public/images');

            if (!file_exists($storagePath)) {
                mkdir($storagePath, 0755, true);
            }

            try {
                $manager = new ImageManager(new Driver());
                $manager->read($imageFile)->scale(width: 800)->toJpeg(80)->save($storagePath . '/' . $filename);
                $validatedData['image'] = 'images/' . $filename;
            } catch (\Exception $e) {
                return response()->json([
                    'message' => 'Gagal memproses gambar: ' . $e->getMessage(),
                    'error'   => 'Image Processing Failed'
                ], 422);
            }
        }

        $post = Post::create($validatedData);

        Cache::forget("posts.{$post->id}");
        Cache::tags(['posts'])->flush();

        // Fractal: transformasi output create untuk konsistensi
        $transformed = fractal()
            ->item($post, new PostTransformer())
            ->serializeWith(new \League\Fractal\Serializer\ArraySerializer())
            ->toArray();

        return response()->json([
            'message' => 'Artikel berhasil dibuat',
            'data'    => $transformed
        ], 201);
    }

    /**
     * Mengambil satu artikel spesifik berdasarkan ID.
     */
    public function show(string $id)
    {
        $post = Cache::remember("posts.{$id}", 120, function () use ($id) {
            $data = Post::find($id);

            // Fractal: transformasi single item
            return $data
                ? fractal()
                    ->item($data, new PostTransformer())
                    ->serializeWith(new \League\Fractal\Serializer\ArraySerializer())
                    ->toArray()
                : null;
        });

        if (!$post) {
            return response()->json([
                'message' => 'Artikel tidak ditemukan.',
                'error'   => 'Not Found'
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

        if (!$post) {
            return response()->json([
                'message' => 'Gagal memperbarui. Artikel dengan ID tersebut tidak ditemukan.',
                'error'   => 'Not Found'
            ], 404);
        }

        if ($post->user_id !== auth()->id()) {
            return response()->json([
                'message' => 'Anda tidak memiliki izin untuk memperbarui artikel ini.',
                'error'   => 'Unauthorized'
            ], 403);
        }

        $validatedData = $request->validate([
            'title'   => 'sometimes|max:100',
            'status'  => 'sometimes|in:draft,published',
            'content' => 'sometimes',
            'image'   => 'nullable|image|mimes:jpeg,png,jpg|max:4096',
        ], [
            'title.max'   => 'Judul maksimal 100 karakter.',
            'status.in'   => 'Status harus berupa draft atau published.',
            'image.image' => 'Berkas harus berupa gambar.',
            'image.mimes' => 'Format gambar harus jpeg, png, atau jpg.',
            'image.max'   => 'Ukuran gambar tidak boleh lebih dari 4MB.',
        ]);

        if ($request->hasFile('image')) {
            $imageFile   = $request->file('image');
            $filename    = ImageFormatter::formatName($imageFile->getClientOriginalName(), auth()->id());
            $storagePath = storage_path('app/public/images');

            if (!file_exists($storagePath)) {
                mkdir($storagePath, 0755, true);
            }

            try {
                if ($post->image) {
                    $oldPath = storage_path('app/public/' . $post->image);
                    if (file_exists($oldPath)) {
                        unlink($oldPath);
                    }
                }

                $manager = new ImageManager(new Driver());
                $manager->read($imageFile)->scale(width: 800)->toJpeg(80)->save($storagePath . '/' . $filename);
                $validatedData['image'] = 'images/' . $filename;
            } catch (\Exception $e) {
                return response()->json([
                    'message' => 'Gagal memproses gambar: ' . $e->getMessage(),
                    'error'   => 'Image Processing Failed'
                ], 422);
            }
        }

        $post->update($validatedData);

        Cache::forget("posts.{$id}");
        Cache::tags(['posts'])->flush();

        // Fractal: transformasi output update
        $transformed = fractal()
            ->item($post, new PostTransformer())
            ->serializeWith(new \League\Fractal\Serializer\ArraySerializer())
            ->toArray();

        return response()->json([
            'message' => 'Artikel berhasil diperbarui.',
            'data'    => $transformed
        ]);
    }

    /**
     * Menghapus artikel dari MySQL.
     */
    public function destroy(string $id)
    {
        $post = Post::find($id);

        if (!$post) {
            return response()->json([
                'message' => 'Gagal menghapus. Artikel tidak ditemukan.',
                'error'   => 'Not Found'
            ], 404);
        }

        if ($post->user_id !== auth()->id()) {
            return response()->json([
                'message' => 'Anda tidak memiliki izin untuk menghapus artikel ini.',
                'error'   => 'Unauthorized'
            ], 403);
        }

        if ($post->image) {
            $oldPath = storage_path('app/public/' . $post->image);
            if (file_exists($oldPath)) {
                try {
                    unlink($oldPath);
                } catch (\Exception $e) {
                    \Illuminate\Support\Facades\Log::warning('Failed to delete image: ' . $oldPath);
                }
            }
        }

        try {
            $post->delete();
        } catch (Throwable $e) {
            if ($e instanceof QueryException && $e->getCode() == '23000') {
                return response()->json([
                    'message' => 'Gagal menghapus artikel. Masih ada komentar yang terhubung.',
                    'error'   => 'Foreign Key Constraint'
                ], 409);
            }
            throw $e;
        }

        Cache::forget("posts.{$id}");
        Cache::tags(['posts'])->flush();

        return response()->json([
            'id'      => $id,
            'deleted' => true,
            'message' => 'Artikel telah berhasil dihapus dari sistem.'
        ]);
    }
}