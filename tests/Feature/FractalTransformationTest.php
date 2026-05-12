<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\User;
use App\Models\Post;
use App\Models\Comment;

class FractalTransformationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test 1: Verify Fractal transform works for single Post item
     */
    public function test_fractal_transforms_single_post_correctly()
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
            'user_id' => $user->id,
            'image' => 'images/test_image.jpg'
        ]);

        // Get single post
        $response = $this->getJson("/api/v1/posts/{$post->id}");

        $this->assertEquals(200, $response->status());
        $this->assertArrayHasKey('data', $response->json());

        $data = $response->json('data');

        // Verify transformed fields exist
        $this->assertArrayHasKey('id', $data);
        $this->assertArrayHasKey('title', $data);
        $this->assertArrayHasKey('status', $data);
        $this->assertArrayHasKey('content', $data);
        $this->assertArrayHasKey('image_url', $data);
        $this->assertArrayHasKey('user_id', $data);

        // Verify field values
        $this->assertEquals($post->id, $data['id']);
        $this->assertEquals('Test Post', $data['title']);
        $this->assertEquals('published', $data['status']);
        $this->assertNotNull($data['image_url']);
    }

    /**
     * Test 2: Verify Fractal transforms collection with pagination metadata
     */
    public function test_fractal_transforms_post_collection_with_metadata()
    {
        $this->withoutMiddleware();

        $user = User::create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => bcrypt('password123')
        ]);

        // Create multiple posts
        for ($i = 1; $i <= 12; $i++) {
            Post::create([
                'title' => "Post $i",
                'content' => "Content $i",
                'status' => 'published',
                'user_id' => $user->id
            ]);
        }

        // Get posts with pagination
        $response = $this->getJson('/api/v1/posts?page=1');

        $this->assertEquals(200, $response->status());

        $json = $response->json();

        // Verify structure
        $this->assertArrayHasKey('data', $json);
        $this->assertArrayHasKey('meta', $json);

        // Verify metadata
        $this->assertArrayHasKey('total_records', $json['meta']);
        $this->assertArrayHasKey('current_page', $json['meta']);
        $this->assertArrayHasKey('last_page', $json['meta']);

        // Verify values
        $this->assertEquals(12, $json['meta']['total_records']);
        $this->assertEquals(1, $json['meta']['current_page']);
        $this->assertEquals(2, $json['meta']['last_page']); // 12 posts / 10 per page = 2 pages

        // Verify collection has transformed items
        $this->assertIsArray($json['data']);
        $this->assertGreaterThan(0, count($json['data']));
        $this->assertArrayHasKey('id', $json['data'][0]);
        $this->assertArrayHasKey('title', $json['data'][0]);
    }

    /**
     * Test 3: Verify null image_url when post has no image
     */
    public function test_fractal_returns_null_image_url_when_no_image()
    {
        $this->withoutMiddleware();

        $user = User::create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => bcrypt('password123')
        ]);

        $post = Post::create([
            'title' => 'Post without image',
            'content' => 'Content',
            'status' => 'published',
            'user_id' => $user->id,
            'image' => null
        ]);

        $response = $this->getJson("/api/v1/posts/{$post->id}");

        $this->assertEquals(200, $response->status());
        $data = $response->json('data');
        $this->assertNull($data['image_url']);
    }

    /**
     * Test 4: Verify Fractal transforms single Comment item
     */
    public function test_fractal_transforms_single_comment_correctly()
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

        $comment = Comment::create([
            'comment' => 'This is a test comment',
            'post_id' => $post->id,
            'user_id' => $user->id
        ]);

        // Get single comment
        $response = $this->getJson("/api/v1/comments/{$comment->id}");

        $this->assertEquals(200, $response->status());
        $this->assertArrayHasKey('data', $response->json());

        $data = $response->json('data');

        // Verify transformed fields exist
        $this->assertArrayHasKey('id', $data);
        $this->assertArrayHasKey('comment', $data);
        $this->assertArrayHasKey('post_id', $data);
        $this->assertArrayHasKey('user_id', $data);

        // Verify field values
        $this->assertEquals($comment->id, $data['id']);
        $this->assertEquals('This is a test comment', $data['comment']);
        $this->assertEquals($post->id, $data['post_id']);
    }

    /**
     * Test 5: Verify Fractal transforms Comment collection
     */
    public function test_fractal_transforms_comment_collection_correctly()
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

        // Create multiple comments
        for ($i = 1; $i <= 5; $i++) {
            Comment::create([
                'comment' => "Comment $i",
                'post_id' => $post->id,
                'user_id' => $user->id
            ]);
        }

        // Get comments
        $response = $this->getJson('/api/v1/comments?page=1');

        $this->assertEquals(200, $response->status());

        $json = $response->json();

        // Verify structure
        $this->assertArrayHasKey('data', $json);
        $this->assertArrayHasKey('meta', $json);

        // Verify data is array with transformed items
        $this->assertIsArray($json['data']);
        $this->assertEquals(5, count($json['data']));

        // Verify first comment has all fields
        $firstComment = $json['data'][0];
        $this->assertArrayHasKey('id', $firstComment);
        $this->assertArrayHasKey('comment', $firstComment);
        $this->assertArrayHasKey('post_id', $firstComment);
        $this->assertArrayHasKey('user_id', $firstComment);
    }

    /**
     * Test 6: Verify Fractal transforms updated Post via PATCH
     */
    public function test_fractal_transforms_post_on_update()
    {
        $this->withoutMiddleware();

        $user = User::create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => bcrypt('password123')
        ]);

        $this->actingAs($user);

        $post = Post::create([
            'title' => 'Original Title',
            'content' => 'Original Content',
            'status' => 'draft',
            'user_id' => $user->id
        ]);

        // Update post
        $response = $this->patchJson("/api/v1/posts/{$post->id}", [
            'title' => 'Updated Title',
            'status' => 'published'
        ]);

        $this->assertEquals(200, $response->status());
        $this->assertArrayHasKey('data', $response->json());

        $data = $response->json('data');

        // Verify transformed fields
        $this->assertArrayHasKey('id', $data);
        $this->assertArrayHasKey('title', $data);
        $this->assertArrayHasKey('status', $data);

        // Verify updated values
        $this->assertEquals('Updated Title', $data['title']);
        $this->assertEquals('published', $data['status']);
    }

    /**
     * Test 7: Verify Fractal is used in response format consistency
     */
    public function test_fractal_ensures_response_format_consistency()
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

        // Get from index
        $indexResponse = $this->getJson('/api/v1/posts?page=1');
        $indexData = $indexResponse->json('data')[0];

        // Get from show
        $showResponse = $this->getJson("/api/v1/posts/{$post->id}");
        $showData = $showResponse->json('data');

        // Both should have same fields
        $this->assertEquals(array_keys($indexData), array_keys($showData));

        // Both should have same values
        $this->assertEquals($indexData['id'], $showData['id']);
        $this->assertEquals($indexData['title'], $showData['title']);
        $this->assertEquals($indexData['status'], $showData['status']);
    }

    /**
     * Test 8: Verify Fractal does not expose hidden fields
     */
    public function test_fractal_does_not_expose_unwanted_fields()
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

        // Verify only expected fields are present
        $expectedFields = ['id', 'title', 'status', 'content', 'image_url', 'user_id'];
        $actualFields = array_keys($data);

        $this->assertEquals($expectedFields, $actualFields);
    }

    /**
     * Test 9: Verify transformer handles null/empty values gracefully
     */
    public function test_transformer_handles_null_values_gracefully()
    {
        $this->withoutMiddleware();

        $user = User::create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => bcrypt('password123')
        ]);

        $post = Post::create([
            'title' => 'Test',
            'content' => '',  // Empty content
            'status' => 'draft',
            'user_id' => $user->id,
            'image' => null  // Null image
        ]);

        $response = $this->getJson("/api/v1/posts/{$post->id}");

        $this->assertEquals(200, $response->status());
        $data = $response->json('data');

        // Should still have all fields
        $this->assertArrayHasKey('content', $data);
        $this->assertArrayHasKey('image_url', $data);
        $this->assertEquals('', $data['content']);
        $this->assertNull($data['image_url']);
    }

    /**
     * Test 10: Verify Fractal preserves data through cache
     */
    public function test_fractal_preserves_transformed_data_through_cache()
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

        // First request - cache miss
        $response1 = $this->getJson("/api/v1/posts/{$post->id}");
        $data1 = $response1->json('data');

        // Second request - cache hit
        $response2 = $this->getJson("/api/v1/posts/{$post->id}");
        $data2 = $response2->json('data');

        // Data should be identical
        $this->assertEquals($data1, $data2);
    }
}
