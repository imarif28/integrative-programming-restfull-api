<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\User;
use Tymon\JWTAuth\Facades\JWTAuth;

class ApiValidationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test 1: Validasi penolakan pembuatan artikel tanpa otentikasi JWT
     */
    public function test_validate_post_creation_without_jwt_returns_401()
    {
        // Scenario: Attempt to create post without JWT token
        // Expected: Response 401 Unauthorized

        $postData = [
            'title' => 'Artikel Ilegal',
            'content' => 'Konten ini seharusnya ditolak oleh pelindung rute.',
            'status' => 'draft',
        ];

        // Send POST request without authentication
        $response = $this->postJson('/api/v1/posts', $postData);

        // Validate response code is 401 Unauthorized
        $response->assertStatus(401);
        $response->assertJson([
            'message' => 'Unauthenticated.'
        ]);
    }

    /**
     * Test 2: Validasi persetujuan pembuatan artikel dengan otentikasi JWT
     */
    public function test_validate_post_creation_with_jwt_returns_201()
    {
        // Scenario: Create post with valid JWT token
        // Expected: Response 201 Created with Fractal-transformed data

        // 1. Create fake user
        $user = User::create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => bcrypt('password123')
        ]);
        
        // 2. Generate JWT token for user
        $token = JWTAuth::fromUser($user);

        // 3. Prepare post data
        $postData = [
            'title' => 'Artikel Terotentikasi',
            'content' => 'Data ini diproses setelah token JWT dinyatakan valid.',
            'status' => 'published',
        ];

        // 4. Send POST request with JWT token in Authorization header
        $response = $this->withHeaders([
            'Authorization' => "Bearer {$token}"
        ])->postJson('/api/v1/posts', $postData);

        // 5. Validate response code is 201 Created
        $response->assertStatus(201);
        
        // 6. Validate response has 'data' key with Fractal-transformed output
        $response->assertJsonStructure([
            'message',
            'data' => [
                'id',
                'title',
                'status',
                'content',
                'image_url',
                'user_id',
            ]
        ]);

        // 7. Validate the created post data matches request
        $response->assertJson([
            'data' => [
                'title' => 'Artikel Terotentikasi',
                'status' => 'published',
                'content' => 'Data ini diproses setelah token JWT dinyatakan valid.',
                'user_id' => $user->id,
            ]
        ]);

        // 8. Verify post was saved to database
        $this->assertDatabaseHas('posts', [
            'title' => 'Artikel Terotentikasi',
            'status' => 'published',
            'user_id' => $user->id,
        ]);
    }

    /**
     * Test 3: Validate JWT token validation in Authorization header
     */
    public function test_invalid_jwt_token_returns_401()
    {
        $postData = [
            'title' => 'Test Post',
            'content' => 'Test Content',
            'status' => 'published',
        ];

        // Send POST with invalid JWT token
        $response = $this->withHeaders([
            'Authorization' => 'Bearer invalid.jwt.token'
        ])->postJson('/api/v1/posts', $postData);

        // Should return 401 Unauthorized
        $response->assertStatus(401);
    }

    /**
     * Test 4: Validate creating post without Authorization header
     */
    public function test_post_creation_without_auth_header_returns_401()
    {
        $postData = [
            'title' => 'Test Post',
            'content' => 'Test Content',
            'status' => 'published',
        ];

        // Send POST without any Authorization header
        $response = $this->postJson('/api/v1/posts', $postData);

        // Should return 401 Unauthorized
        $response->assertStatus(401);
        $response->assertJson([
            'message' => 'Unauthenticated.'
        ]);
    }

    /**
     * Test 5: Validate Fractal response format consistency
     */
    public function test_post_creation_response_uses_fractal_transformer()
    {
        $user = User::create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => bcrypt('password123')
        ]);
        $token = JWTAuth::fromUser($user);

        $postData = [
            'title' => 'Fractal Test Post',
            'content' => 'Testing Fractal transformer output format.',
            'status' => 'draft',
        ];

        $response = $this->withHeaders([
            'Authorization' => "Bearer {$token}"
        ])->postJson('/api/v1/posts', $postData);

        $response->assertStatus(201);

        // Verify response structure matches PostTransformer
        $response->assertJson([
            'message' => 'Artikel berhasil dibuat',
        ]);

        // Verify 'data' contains transformed fields
        $data = $response->json('data');
        $this->assertArrayHasKey('id', $data);
        $this->assertArrayHasKey('title', $data);
        $this->assertArrayHasKey('status', $data);
        $this->assertArrayHasKey('content', $data);
        $this->assertArrayHasKey('image_url', $data);
        $this->assertArrayHasKey('user_id', $data);

        // Verify no extra fields exposed
        $expectedFields = ['id', 'title', 'status', 'content', 'image_url', 'user_id'];
        $this->assertEquals($expectedFields, array_keys($data));
    }
}
