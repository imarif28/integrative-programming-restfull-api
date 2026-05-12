<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class PostApiTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Tes 1: Memastikan API daftar artikel mengembalikan JSON yang benar.
     */
    public function test_bisa_mendapatkan_daftar_artikel()
    {
        $this->withoutMiddleware();

        $user = \App\Models\User::create([
            'name' => 'Pengguna Tes',
            'email' => 'tes@contoh.com',
            'password' => bcrypt('rahasia123')
        ]);

        \App\Models\Post::create([
            'title' => 'Artikel Tes PHPUnit',
            'content' => 'Ini adalah konten tes.',
            'status' => 'published',
            'user_id' => $user->id, 
        ]);

        $response = $this->getJson('/api/v1/posts');

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'data',
            'meta' => [
                'total_records',
                'current_page'
            ]
        ]);
    }

    /**
     * Tes 2: Menguji Skenario A (Intervention) & Skenario B (ImageFormatter)
     */
    public function test_bisa_membuat_artikel_dengan_gambar()
    {
        $this->withoutMiddleware();

        // 1. Buat User dan "login" sebagai user tersebut agar auth()->id() tidak null
        $user = \App\Models\User::create([
            'name' => 'Pengguna Upload',
            'email' => 'upload@contoh.com',
            'password' => bcrypt('rahasia123')
        ]);
        $this->actingAs($user);

        // 2. Siapkan penyimpanan palsu dan gambar palsu berukuran 600x600 px
        Storage::fake('public');
        $file = UploadedFile::fake()->image('foto_profil.jpg', 600, 600);

        // 3. Pukul endpoint POST dengan membawa gambar
        $response = $this->postJson('/api/v1/posts', [
            'title' => 'Uji Coba Gambar Integrasi',
            'content' => 'Membuktikan Skenario A dan B sukses.',
            'status' => 'published',
            'image' => $file,
        ]);

        // 4. Validasi status harus 201 Created
        $response->assertStatus(201);

        // 5. Validasi bahwa image_url TIDAK null (artinya berhasil diproses Intervention & Autoloader)
        $this->assertNotNull($response->json('data.image_url'));
        
        // 6. (Opsional) Tampilkan respons di terminal untuk kita lihat hasilnya
        dump($response->json()); 
    }
}