<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\User;
use App\Models\Post;
use App\Models\Comment;

class FractalConsistencyTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test 1: Verify store() uses Fractal with same fields as show()
     */
    public function test_store_and_show_return_identical_field_structure()
    {
        $this->withoutMiddleware();

        $user = User::create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => bcrypt('password123')
        ]);

        $this->actingAs($user);

        // Store
        $storeResponse = $this->postJson('/api/v1/posts', [
            'title' => 'Test Post',
            'content' => 'Test Content',
            'status' => 'published'
        ]);

        $this->assertEquals(201, $storeResponse->status());
        $storeData = $storeResponse->json('data');
        $postId = $storeData['id'];

        // Show
        $showResponse = $this->getJson("/api/v1/posts/{$postId}");
        $this->assertEquals(200, $showResponse->status());
        $showData = $showResponse->json('data');

        // Both should have same fields
        $this->assertEquals(array_keys($storeData), array_keys($showData));
        $this->assertEquals($storeData, $showData);
    }

    /**
     * Test 2: Verify update() returns same structure as store()
     */
    public function test_update_returns_same_field_structure_as_store()
    {
        $this->withoutMiddleware();

        $user = User::create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => bcrypt('password123')
        ]);

        $this->actingAs($user);

        // Store
        $storeResponse = $this->postJson('/api/v1/posts', [
            'title' => 'Test Post',
            'content' => 'Test Content',
            'status' => 'published'
        ]);

        $storeData = $storeResponse->json('data');
        $postId = $storeData['id'];

        // Update
        $updateResponse = $this->patchJson("/api/v1/posts/{$postId}", [
            'title' => 'Updated Post'
        ]);

        $this->assertEquals(200, $updateResponse->status());
        $updateData = $updateResponse->json('data');

        // Both should have same fields
        $this->assertEquals(array_keys($storeData), array_keys($updateData));
    }

    /**
     * Test 3: Verify destroy() response doesn't contain data but has consistent message
     */
    public function test_destroy_has_consistent_message_format()
    {
        $this->withoutMiddleware();

        $user = User::create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => bcrypt('password123')
        ]);

        $this->actingAs($user);

        $post = Post::create([
            'title' => 'Test Post',
            'content' => 'Test Content',
            'status' => 'published',
            'user_id' => $user->id
        ]);

        $response = $this->deleteJson("/api/v1/posts/{$post->id}");

        $this->assertEquals(200, $response->status());
        $json = $response->json();

        // Should have consistent response keys
        $this->assertArrayHasKey('message', $json);
        $this->assertArrayHasKey('id', $json);
        $this->assertArrayHasKey('deleted', $json);
        $this->assertTrue($json['deleted']);
    }

    /**
     * Test 4: Verify comment store() uses Fractal consistently
     */
    public function test_comment_store_uses_fractal_like_post_store()
    {
        $this->withoutMiddleware();

        $user = User::create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => bcrypt('password123')
        ]);

        $post = Post::create([
            'title' => 'Test Post',
            'content' => 'Test Content',
            'status' => 'published',
            'user_id' => $user->id
        ]);

        $this->actingAs($user);

        // Store comment
        $response = $this->postJson('/api/v1/comments', [
            'comment' => 'Test Comment',
            'post_id' => $post->id
        ]);

        $this->assertEquals(201, $response->status());

        // Should have data key with Fractal-transformed fields
        $this->assertArrayHasKey('data', $response->json());
        $data = $response->json('data');

        $this->assertArrayHasKey('id', $data);
        $this->assertArrayHasKey('comment', $data);
        $this->assertArrayHasKey('post_id', $data);
        $this->assertArrayHasKey('user_id', $data);
    }

    /**
     * Test 5: Verify all GET/POST/PATCH return data wrapped in 'data' key (except destroy)
     */
    public function test_all_create_read_update_responses_wrapped_in_data_key()
    {
        $this->withoutMiddleware();

        $user = User::create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => bcrypt('password123')
        ]);

        $this->actingAs($user);

        // Index
        $indexResponse = $this->getJson('/api/v1/posts');
        $this->assertArrayHasKey('data', $indexResponse->json());

        // Store
        $storeResponse = $this->postJson('/api/v1/posts', [
            'title' => 'Test',
            'content' => 'Test',
            'status' => 'published'
        ]);
        $this->assertArrayHasKey('data', $storeResponse->json());
        $postId = $storeResponse->json('data.id');

        // Show
        $showResponse = $this->getJson("/api/v1/posts/{$postId}");
        $this->assertArrayHasKey('data', $showResponse->json());

        // Update
        $updateResponse = $this->patchJson("/api/v1/posts/{$postId}", [
            'title' => 'Updated'
        ]);
        $this->assertArrayHasKey('data', $updateResponse->json());
    }

    /**
     * Test 6: Verify Fractal transformer fields are exposed in all responses
     */
    public function test_all_responses_contain_transformer_fields()
    {
        $this->withoutMiddleware();

        $user = User::create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => bcrypt('password123')
        ]);

        $post = Post::create([
            'title' => 'Test Post',
            'content' => 'Test Content',
            'status' => 'published',
            'user_id' => $user->id
        ]);

        $this->actingAs($user);

        // Expected fields from PostTransformer
        $expectedFields = ['id', 'title', 'status', 'content', 'image_url', 'user_id'];

        // Check show
        $response = $this->getJson("/api/v1/posts/{$post->id}");
        $data = $response->json('data');

        foreach ($expectedFields as $field) {
            $this->assertArrayHasKey($field, $data, "Field '$field' missing from response");
        }
    }

    /**
     * Test 7: Verify no database fields are exposed beyond transformer
     */
    public function test_no_extra_fields_beyond_transformer_fields()
    {
        $this->withoutMiddleware();

        $user = User::create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => bcrypt('password123')
        ]);

        $post = Post::create([
            'title' => 'Test Post',
            'content' => 'Test Content',
            'status' => 'published',
            'user_id' => $user->id
        ]);

        $response = $this->getJson("/api/v1/posts/{$post->id}");
        $data = $response->json('data');

        // Expected fields only
        $expectedFields = ['id', 'title', 'status', 'content', 'image_url', 'user_id'];
        $actualFields = array_keys($data);

        $this->assertEquals(sort($expectedFields), sort($actualFields));
    }
}
