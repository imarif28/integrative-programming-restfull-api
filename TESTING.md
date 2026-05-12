# API Testing Documentation

## Overview

Proyek ini menggunakan **PHPUnit** sebagai framework testing utama untuk unit testing, feature testing, dan integration testing API.

---

## 1. PHPUnit Testing (Primary Framework)

### Running Tests

```bash
# Run all tests
php artisan test

# Run specific test file (Validation tests)
php artisan test tests/Feature/ApiValidationTest.php

# Run with coverage
php artisan test --coverage

# Run with verbose output
php artisan test --verbose
```

### Test Suites

#### **tests/Feature/ApiValidationTest.php** (5 tests)
- **Purpose:** API endpoint authentication and Fractal response validation tests
- **Coverage:**
  - `test_validate_post_creation_without_jwt_returns_401` - Rejects unauthenticated requests
  - `test_validate_post_creation_with_jwt_returns_201` - Accepts authenticated requests
  - `test_invalid_jwt_token_returns_401` - Rejects invalid JWT tokens
  - `test_post_creation_without_auth_header_returns_401` - Rejects missing Authorization
  - `test_post_creation_response_uses_fractal_transformer` - Validates Fractal response format

#### **tests/Feature/FractalTransformationTest.php** (10 tests)
- **Purpose:** Validate Fractal transformer output across all CRUD operations
- **Coverage:** Single/collection transformation, null handling, field exposure

#### **tests/Feature/FractalConsistencyTest.php** (7 tests)
- **Purpose:** Ensure consistent Fractal usage across endpoints
- **Coverage:** store/show format consistency, data wrapping, field exposure

#### **tests/Feature/ApiAuditTest.php** (12 tests)
- **Purpose:** Comprehensive API versioning and security audit
- **Coverage:** v1 prefix, rate limiting, JWT validation, token blacklist

#### **tests/Feature/PostApiTest.php** (2 tests)
- **Purpose:** Integration tests with image upload
- **Coverage:** List posts, create post with image

#### **tests/Unit/ExampleTest.php** (1 test)
- **Purpose:** Example unit test
- **Coverage:** Basic assertion

#### **tests/Feature/ExampleTest.php** (1 test)
- **Purpose:** Example feature test
- **Coverage:** HTTP response handling

### Test Statistics

```
Total Tests: 38
Total Assertions: 148
Duration: ~0.93 seconds
Status: ✅ ALL PASS
```

---

## 2. Test Response Format Validation

### Expected Fractal Response Format

All API responses follow this structure:

```json
{
  "message": "Success message",
  "data": {
    "id": 1,
    "title": "Article Title",
    "status": "published",
    "content": "Article content",
    "image_url": "http://localhost/storage/images/...",
    "user_id": 1
  }
}
```

### Error Response Format

```json
{
  "message": "Error message",
  "errors": {
    "field": ["Error details"]
  }
}
```

---

## 4. Authentication & JWT Testing

### JWT Token Generation

```php
use Tymon\JWTAuth\Facades\JWTAuth;

$user = User::create([
    'name' => 'Test User',
    'email' => 'test@example.com',
    'password' => bcrypt('password')
]);

$token = JWTAuth::fromUser($user);
```

### Using Token in Tests

```php
// PHPUnit
$response = $this->withHeaders([
    'Authorization' => "Bearer {$token}"
])->postJson('/api/v1/posts', $data);

$response->assertStatus(201);
$response->assertJson(['data' => ['id' => 1]]);
```

### Token Blacklist Testing

The API prevents token reuse via Redis blacklist:
- Tokens are blacklisted on logout
- Cache key: `bl_{token_hash}`
- TTL: Based on JWT expiration

---

## 5. Environment Setup

### .env.testing

```env
APP_NAME=Laravel
APP_ENV=testing
APP_DEBUG=true
APP_KEY=base64:...

DB_CONNECTION=sqlite
DB_DATABASE=:memory:

CACHE_DRIVER=array
SESSION_DRIVER=array
QUEUE_DRIVER=sync

JWT_SECRET=your_jwt_secret_here
```

### Running Tests with Specific Environment

```bash
# Run with testing database
php artisan test --env=testing

# Reset testing database
php artisan migrate:refresh --env=testing
```

## 6. Best Practices

1. **Use RefreshDatabase Trait** - Ensures clean state for each test
   ```php
   use Illuminate\Foundation\Testing\RefreshDatabase;
   
   class YourTest extends TestCase {
       use RefreshDatabase;
   }
   ```

2. **Test Authentication First** - Verify JWT validation before other tests

3. **Test Fractal Transformation** - Ensure API response format consistency

4. **Test Rate Limiting** - Verify throttle middleware

5. **Test Error Handling** - Verify 404, 401, 422 responses

6. **Use Meaningful Test Names** - Test names should describe what they verify

---

## 7. Quick Reference

```bash
# Run all tests (38 tests, 148 assertions)
php artisan test

# Run specific test file
php artisan test tests/Feature/ApiValidationTest.php

# Run with verbose output
php artisan test --verbose

# View test coverage
php artisan test --coverage

# Run single test method
php artisan test tests/Feature/ApiValidationTest.php::test_validate_post_creation_with_jwt_returns_201
```

---

## 8. Test Results Summary

✅ **PHPUnit:** 38/38 passing, 148 assertions  
✅ **Fractal Transformation:** All 10 tests passing  
✅ **API Security:** All 12 audit tests passing  
✅ **Consistency Checks:** All 7 tests passing  
✅ **Integration Tests:** All 2 tests passing  

---

**Last Updated:** 2025-05-11  
**Framework Versions:**
- Laravel 13.x
- PHPUnit 12.5.12
- Fractal 1.0
- JWT Auth 2.3
- Intervention Image 3.0
