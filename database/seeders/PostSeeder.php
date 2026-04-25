<?php

namespace Database\Seeders;

use App\Models\Post;
use Illuminate\Database\Seeder;
use Faker\Factory as Faker;

class PostSeeder extends Seeder
{
    public function run(): void
    {
        // Inisialisasi Faker dengan lokalisasi bahasa Indonesia
        $faker = Faker::create('id_ID');

        // Lakukan perulangan untuk membuat 20 artikel tiruan
        for ($i = 0; $i < 20; $i++) {
            Post::create([
                'title' => $faker->sentence(mt_rand(3, 6)), // Judul acak 3-6 kata
                'content' => $faker->paragraphs(mt_rand(2, 4), true), // Paragraf acak
                'status' => $faker->randomElement(['draft', 'published']), // Status acak
                // Karena relasi ke user wajib, kita set ke ID 1 (pastikan user ID 1 ada di database Anda)
                'user_id' => 1, 
            ]);
        }
    }
}