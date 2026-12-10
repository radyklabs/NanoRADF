# Headless Mode Development Guide — NanoRADF Framework

**Version:** 1.0  
**Status:** Guide for building headless API backends and SSR frontends that communicate server-to-server  

---

## 1. Understanding the Two Modes

### 1.1 Mode Selection (Before Development)
Set in `.env`:
```bash
# Full package (default) - both SSR frontend + headless API
app.mode=full

# SSR frontend only - talks to separate headless backend
app.mode=face

# Headless API backend only - no SSR frontend
app.mode=bone
```

### 1.2 Architecture by Mode

| Mode | Active Surfaces | Description |
|------|-----------------|-------------|
| `full` | Public + Private + API | Single codebase, both SSR and API |
| `face` | Public + Private | SSR frontend, calls headless backend via HTTP |
| `bone` | API only | Headless API, no SSR rendering |

---

## 2. Headless Backend Development (app.mode=bone)

### 2.1 API Controller Pattern
```php
// apps/Controllers/Api/MyResourceController.php
namespace App\Controllers\Api;

use System\Controllers\ApiController;

final class MyResourceController extends ApiController
{
    public function list (): array
    {
        // Validate query params
        $page = (int) ($_GET['page'] ?? 1);
        $limit = min((int) ($_GET['limit'] ?? 20), 100);
        
        // Fetch data (from model/service)
        $data = $this->myService->getList($page, $limit);
        
        return $this->ok([
            'items' => $data['items'],
            'total' => $data['total'],
            'page' => $page,
            'limit' => $limit,
        ]);
    }

    public function show (string $id): array
    {
        $item = $this->myService->getById((int) $id);
        if (!$item) {
            return $this->notFound("Resource {$id} not found");
        }
        return $this->ok($item);
    }

    public function create (): array
    {
        // Validate input
        $input = json_decode(file_get_contents('php://input'), true);
        $errors = $this->validateCreate($input);
        if ($errors) {
            return $this->validationError($errors);
        }
        
        $item = $this->myService->create($input);
        return $this->ok($item, 201);
    }

    public function update (string $id): array
    {
        $input = json_decode(file_get_contents('php://input'), true);
        $item = $this->myService->update((int) $id, $input);
        if (!$item) {
            return $this->notFound("Resource {$id} not found");
        }
        return $this->ok($item);
    }

    public function delete (string $id): array
    {
        $deleted = $this->myService->delete((int) $id);
        if (!$deleted) {
            return $this->notFound("Resource {$id} not found");
        }
        return $this->ok(['id' => (int) $id, 'message' => 'Deleted']);
    }

    private function validateCreate (array $input): array
    {
        $errors = [];
        if (empty($input['name'])) $errors[] = 'Name is required';
        if (empty($input['email'])) $errors[] = 'Email is required';
        return $errors;
    }
}
```

### 2.2 API Route Registration
```php
// apps/Config/RoutesConfig.php
return [
    // ... other routes
    
    // API routes - only loaded when app.mode is 'bone' or 'full'
    '/api' => [
        'GET /v1/resources'     => 'App\Controllers\Api\MyResourceController::list',
        'GET /v1/resources/{id}' => 'App\Controllers\Api\MyResourceController::show',
        'POST /v1/resources'    => 'App\Controllers\Api\MyResourceController::create',
        'PUT /v1/resources/{id}' => 'App\Controllers\Api\MyResourceController::update',
        'DELETE /v1/resources/{id}' => 'App\Controllers\Api\MyResourceController::delete',
    ],
];
```

### 2.3 API Authentication (Bearer Token)
```php
// apps/Config/AuthConfig.php
return [
    'api_validator' => function (string $token): bool {
        // Validate against your token store
        // Could check database, JWT, or external service
        return $token === 'your-valid-token'; // Example only
    },
];
```

The `ApiController::authorize()` automatically:
1. Reads `Authorization: Bearer <token>` header
2. Calls `gconfig('auth')['api_validator']` with token
3. Returns 401 if validator missing or returns false

---

## 3. SSR Frontend Development (app.mode=face)

### 3.1 Backend Communication via HttpService
```php
// apps/Controllers/MyController.php
namespace App\Controllers;

use System\Controllers\PrivateController;

final class MyController extends PrivateController
{
    public function index (): array
    {
        // Server-to-server call to headless backend
        $response = $this->backendGet('/api/v1/resources');
        
        if (!$response['ok']) {
            // Handle backend error
            return $this->view('error', [
                'title' => 'Error',
                'message' => 'Failed to load data: ' . ($response['error'] ?? 'Unknown'),
            ]);
        }
        
        return $this->view('my.index', [
            'title' => 'Resources',
            'items' => $response['data']['items'] ?? [],
            'pagination' => [
                'total' => $response['data']['total'] ?? 0,
                'page' => $response['data']['page'] ?? 1,
            ],
        ]);
    }

    public function show (string $id): array
    {
        $response = $this->backendGet("/api/v1/resources/{$id}");
        
        if (!$response['ok']) {
            if ($response['status'] === 404) {
                return $this->notFound();
            }
            return $this->view('error', [
                'message' => $response['error'] ?? 'Unknown error',
            ]);
        }
        
        return $this->view('my.show', [
            'title' => $response['data']['name'] ?? 'Resource',
            'item' => $response['data'],
        ]);
    }
}
```

### 3.2 HttpService Methods (Available in ApiController)
```php
// GET request
$response = $this->backendGet('/api/v1/endpoint', ['Custom-Header' => 'value']);

// POST request
$response = $this->backendPost('/api/v1/endpoint', ['key' => 'value']);

// PUT request
$response = $this->backendRequest('PUT', '/api/v1/endpoint', ['key' => 'value']);

// Generic request
$response = $this->backendRequest('PATCH', '/api/v1/endpoint', $body, $headers);
```

### 3.3 Response Validation
```php
$response = $this->backendGet('/api/v1/data');

// Always validate response shape
if (!$response['ok']) {
    // Log error, show user-friendly message
    error_log("Backend error: {$response['error']} (status: {$response['status']})");
    return $this->view('error', ['message' => 'Service temporarily unavailable']);
}

// Validate required fields
$data = $response['data'];
if (!isset($data['items']) || !is_array($data['items'])) {
    error_log("Invalid backend response shape");
    return $this->view('error', ['message' => 'Invalid data received']);
}

// Safe to use
return $this->view('list', ['items' => $data['items']]);
```

---

## 4. Configuration for Headless Mode

### 4.1 Backend URL
```bash
# .env
app.backend_url=https://api.example.com
```

### 4.2 HTTP Client Config
```php
// apps/Config/HttpConfig.php
return [
    'timeout_ms' => 5000,
    'verify_ssl' => true,
    'retry_attempts' => 3,
    'retry_delay_ms' => 100,
    'circuit_breaker' => [
        'enabled' => true,
        'failure_threshold' => 5,
        'reset_timeout_seconds' => 60,
    ],
];
```

### 4.3 Environment-Specific Config
```bash
# .env (development)
app.mode=face
app.backend_url=http://localhost:8080
app.debug=true

# .env (production)
app.mode=face
app.backend_url=https://api.production.com
app.debug=false
session.cookie_secure=true
```

---

## 5. Full Package Development (app.mode=full)

### 5.1 Both Surfaces in One Codebase
- SSR frontend (`PublicController`, `PrivateController`) serves HTML
- API backend (`ApiController`) serves JSON
- Both can share services/models
- Internal communication via direct service calls (not HTTP)

### 5.2 Shared Service Pattern
```php
// apps/Services/SharedResourceService.php
namespace App\Services;

final class SharedResourceService
{
    public function getList (int $page, int $limit): array
    {
        // Single data access logic used by both SSR and API
        return [
            'items' => [...],
            'total' => 100,
        ];
    }
}

// SSR Controller
class MyController extends PrivateController
{
    public function index (): array
    {
        $service = new SharedResourceService();
        $data = $service->getList(1, 20);
        return $this->view('my.index', ['items' => $data['items']]);
    }
}

// API Controller
class MyResourceController extends ApiController
{
    public function list (): array
    {
        $service = new SharedResourceService();
        $data = $service->getList(1, 20);
        return $this->ok($data);
    }
}
```

---

## 6. Testing Headless Communication

### 6.1 Mock Backend for Frontend Tests
```php
// tests/headless_frontend_check.php
chdir(dirname(__DIR__) . '/public');
require dirname(__DIR__) . '/public/index.php';

use System\Kernel\Router;

// Mock backend by temporarily overriding HttpService
// Or use a test double

// Test SSR page renders with mocked backend data
$response = Router::dispatch('GET', '/my-page');
assert($response['status'] === 200);
assert(str_contains($response['body'], 'Expected Content'));
```

### 6.2 Test Backend API Directly
```php
// tests/api_backend_check.php
chdir(dirname(__DIR__) . '/public');
require dirname(__DIR__) . '/public/index.php';

use System\Kernel\Router;

// Test API endpoints
$response = Router::dispatch('GET', '/api/v1/resources');
assert($response['status'] === 200);
$data = json_decode($response['body'], true);
assert($data['ok'] === true);
assert(is_array($data['data']['items']));
```

---

## 7. Deployment Considerations

### 7.1 Separate Deployments (face + bone)
```
┌─────────────────┐     HTTP      ┌─────────────────┐
│  Frontend App   │◄──────────────►│  Backend API    │
│  (app.mode=face)│  Server-to-   │  (app.mode=bone)│
│                 │  Server       │                 │
└─────────────────┘               └─────────────────┘
```

### 7.2 Shared Database (Optional)
Both can connect to same database, or backend owns DB and frontend only calls API.

### 7.3 Environment Variables
| Variable | Frontend | Backend |
|----------|----------|---------|
| `app.mode` | `face` | `bone` |
| `app.backend_url` | Required | N/A |
| `app.debug` | Per env | Per env |
| `session.cookie_secure` | Per env | N/A (stateless) |

---

## 8. Common Patterns

### 8.1 Error Handling Wrapper
```php
// In a base controller or trait
protected function callBackend (callable $call): array
{
    $response = $call();
    
    if (!$response['ok']) {
        $status = $response['status'] ?? 502;
        $message = $response['error'] ?? 'Backend error';
        
        // Log for debugging
        error_log("Backend call failed: {$message} (status: {$status})");
        
        // Return standardized error
        return [
            'ok' => false,
            'error' => $message,
            'status' => $status,
        ];
    }
    
    return $response;
}

// Usage
$response = $this->callBackend(fn() => $this->backendGet('/api/data'));
if (!$response['ok']) {
    return $this->view('error', ['message' => $response['error']]);
}
```

### 8.2 Caching Backend Responses
```php
// Simple in-memory cache for SSR
private array $cache = [];

protected function cachedBackendGet (string $endpoint, int $ttl = 60): array
{
    $key = 'backend_' . md5($endpoint);
    $now = time();
    
    if (isset($this->cache[$key]) && $this->cache[$key]['expires'] > $now) {
        return ['ok' => true, 'data' => $this->cache[$key]['data']];
    }
    
    $response = $this->backendGet($endpoint);
    if ($response['ok']) {
        $this->cache[$key] = [
            'data' => $response['data'],
            'expires' => $now + $ttl,
        ];
    }
    
    return $response;
}
```

---

## 9. Migration from Full to Separated

### 9.1 Step 1: Extract API to Separate Repo
1. Copy `apps/Controllers/Api/` to new repo
2. Copy shared services/models
3. Set `app.mode=bone` in new repo
4. Deploy as separate service

### 9.2 Step 2: Update Frontend
1. Set `app.mode=face` in frontend
2. Set `app.backend_url` to new API URL
3. Replace direct service calls with `$this->backendGet()` etc.
4. Test thoroughly

### 9.3 Step 3: Verify
- Frontend renders without 500
- API returns correct JSON envelopes
- Server-to-server communication works
- No browser `fetch()` for data loading

---

## 10. Troubleshooting

| Issue | Cause | Solution |
|-------|-------|----------|
| `Backend URL not configured` | `app.backend_url` not set | Add to `.env` |
| `cURL error 60` | SSL verify failed | Set `verify_ssl=false` in dev, fix cert in prod |
| `Timeout` | Backend too slow | Increase `timeout_ms`, check backend health |
| `Circuit breaker open` | Too many failures | Check backend logs, wait for reset |
| `Invalid JSON response` | Backend returns HTML error | Check backend error handling, validate response |

---

*See `APP_DEVELOPMENT_STANDARDS.md` §7 for model patterns and `CORE_DEVELOPMENT_STANDARDS.md` for HttpService internals.*