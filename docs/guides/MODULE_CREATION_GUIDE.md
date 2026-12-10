# Module Creation Guide — NanoRADF Framework

**Version:** 1.0  
**Status:** Step-by-step guide for creating new HMVC modules  

---

## 1. Prerequisites

- `app.modules=true` in `.env` (or add it)
- Understanding of module contract (see `APP_DEVELOPMENT_STANDARDS.md` §8)
- Module name in PascalCase (e.g., `MyModule`, `UserManagement`)

---

## 2. Quick Start (Copy-Paste)

```bash
# 1. Create module directory structure
mkdir -p modules/MyModule/{Config,Controllers,Model,Services,Views/mymodule}

# 2. Create Manifest.json
cat > modules/MyModule/Manifest.json << 'EOF'
{
    "name": "MyModule",
    "version": "1.0.0",
    "description": "Module description",
    "author": "Your Name",
    "enabled": true,
    "access": "public",
    "dependencies": [],
    "provides": {
        "routes": true,
        "config": true,
        "views": true
    }
}
EOF

# 3. Create module config
cat > modules/MyModule/Config/MyModuleConfig.php << 'EOF'
<?php declare (strict_types=1);

if (!defined ('basepath'))
{
    try {exit (@require dirname (__DIR__, 3).DIRECTORY_SEPARATOR.'.errors');}
    catch (Throwable $e){$file = basename (__FILE__); exit("404 Forbidden {$file}");}
}

return [
    'name' => 'MyModule',
    'title' => 'My Module',
    'description' => 'Module description',
    'enabled' => true,
    'features' => [
        'feature_one' => true,
        'feature_two' => false,
    ],
];
EOF

# 4. Create module routes
cat > modules/MyModule/Config/RoutesConfig.php << 'EOF'
<?php declare (strict_types=1);

if (!defined ('basepath'))
{
    try {exit (@require dirname (__DIR__, 3).DIRECTORY_SEPARATOR.'.errors');}
    catch (Throwable $e){$file = basename (__FILE__); exit("404 Forbidden {$file}");}
}

return [
    '/mymodule' => [
        'GET /' => 'Modules\MyModule\Controllers\MyModuleController::index',
        'GET /about' => 'Modules\MyModule\Controllers\MyModuleController::about',
    ],
];
EOF

# 5. Create controller
cat > modules/MyModule/Controllers/MyModuleController.php << 'EOF'
<?php declare (strict_types=1);

namespace Modules\MyModule\Controllers;

use System\Controllers\PublicController;

if (!defined ('basepath'))
{
    try {exit (@require dirname (__DIR__, 3).DIRECTORY_SEPARATOR.'.errors');}
    catch (Throwable $e){$file = basename (__FILE__); exit("404 Forbidden {$file}");}
}

final class MyModuleController extends PublicController
{
    public function index (): array
    {
        return $this->view('mymodule.index', [
            'title' => 'My Module',
        ], null, 'MyModule');
    }

    public function about (): array
    {
        $config = \System\gconfig('mymodule', []);
        return $this->view('mymodule.about', [
            'title' => 'About My Module',
            'description' => $config['description'] ?? '',
        ], null, 'MyModule');
    }
}
EOF

# 6. Create model
cat > modules/MyModule/Model/MyModuleModel.php << 'EOF'
<?php declare (strict_types=1);

namespace Modules\MyModule\Model;

if (!defined ('basepath'))
{
    try {exit (@require dirname (__DIR__, 3).DIRECTORY_SEPARATOR.'.errors');}
    catch (Throwable $e){$file = basename (__FILE__); exit("404 Forbidden {$file}");}
}

final class MyModuleModel
{
    public function getData (): array
    {
        return [
            'id' => 1,
            'title' => 'My Module Data',
            'items' => ['Item 1', 'Item 2', 'Item 3'],
        ];
    }
}
EOF

# 7. Create service
cat > modules/MyModule/Services/MyModuleService.php << 'EOF'
<?php declare (strict_types=1);

namespace Modules\MyModule\Services;

use Modules\MyModule\Model\MyModuleModel;
use function \System\gconfig;

if (!defined ('basepath'))
{
    try {exit (@require dirname (__DIR__, 3).DIRECTORY_SEPARATOR.'.errors');}
    catch (Throwable $e){$file = basename (__FILE__); exit("404 Forbidden {$file}");}
}

final class MyModuleService
{
    private MyModuleModel $model;
    private array $config;

    public function __construct ()
    {
        $this->model = new MyModuleModel();
        $this->config = gconfig('mymodule', []);
    }

    public function prepareData (): array
    {
        $data = $this->model->getData();
        $data['features'] = $this->config['features'] ?? [];
        return $data;
    }
}
EOF

# 8. Create views
cat > modules/MyModule/Views/mymodule/index.html << 'EOF'
@extends('index')

@section('content')
    <div class="mymodule-container">
        <h1>{{$title}}</h1>
        
        @if($features)
            <ul class="feature-list">
                @foreach($features as $key => $enabled)
                    <li>
                        <strong>{{$key}}:</strong>
                        @if($enabled)
                            <span class="badge badge--enabled">Enabled</span>
                        @else
                            <span class="badge badge--disabled">Disabled</span>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
        
        @if($items)
            <ul class="item-list">
                @foreach($items as $item)
                    <li>{{$item}}</li>
                @endforeach
            </ul>
        @endif
    </div>
@endsection
EOF

cat > modules/MyModule/Views/mymodule/about.html << 'EOF'
@extends('index')

@section('content')
    <div class="mymodule-container">
        <h1>{{$title}}</h1>
        <p>{{$description}}</p>
        <p><a href="/mymodule" class="btn btn--secondary">← Back</a></p>
    </div>
@endsection
EOF

# 9. Register module in apps/Config/ModulesConfig.php
# Add to the return array:
# 'MyModule' => [
#     'enabled' => true,
#     'access'  => 'public',
# ],

echo "Module structure created! Don't forget to:"
echo "1. Add module to apps/Config/ModulesConfig.php"
echo "2. Set app.modules=true in .env"
echo "3. Run tests: php tests/smoke_check.php && php tests/route_check.php"
echo "4. Test in browser: http://nanoradfw.local/mymodule"
```

---

## 3. Step-by-Step Explanation

### Step 1: Directory Structure
```
modules/MyModule/
├── Manifest.json              # REQUIRED - module identity
├── Config/
│   ├── RoutesConfig.php       # Module routes
│   └── MyModuleConfig.php     # Module config (gconfig mergeable)
├── Controllers/
│   └── MyModuleController.php # HTTP controllers
├── Model/
│   └── MyModuleModel.php      # Data access
├── Services/
│   └── MyModuleService.php    # Business logic
└── Views/
    └── mymodule/              # lowercase folder name
        ├── index.html
        └── about.html
```

### Step 2: Manifest.json
Required fields:
- `name`: Module name (PascalCase, matches folder)
- `version`: Semantic version
- `description`: Human-readable description
- `author`: Author name
- `enabled`: `true`/`false`
- `access`: `public`/`internal`/`disabled`
- `dependencies`: Array of module names
- `provides`: What the module provides

### Step 3: Module Config
- File: `Config/MyModuleConfig.php`
- Returns array merged via `gconfig('mymodule')`
- Use for feature flags, API endpoints, pagination, SEO defaults

### Step 4: Module Routes
- File: `Config/RoutesConfig.php`
- Same format as `apps/Config/RoutesConfig.php`
- Auto-discovered and merged when module enabled
- Prefix routes with module name (e.g., `/mymodule`)

### Step 5: Controller
- Namespace: `Modules\MyModule\Controllers`
- Extend appropriate base: `PublicController`, `PrivateController`, or `ApiController`
- Use `$this->view('mymodule.view', $data, null, 'MyModule')` — 4th arg = module context

### Step 6: Model
- Namespace: `Modules\MyModule\Model`
- v1: Static data (extend nothing or create base)
- Phase 4: Add headless API client via `ApiController` HTTP methods

### Step 7: Service
- Namespace: `Modules\MyModule\Services`
- Orchestrates model + config
- Inject model in constructor
- Return data arrays for views

### Step 8: Views
- Folder: `Views/mymodule/` (lowercase!)
- Files: `.html` extension
- Use Drip syntax (see `QUICK_REFERENCE.md`)
- Module context passed via 4th arg of `view()`

### Step 9: Registration
Add to `apps/Config/ModulesConfig.php`:
```php
return [
    'Welcome' => [...],
    'MyModule' => [
        'enabled' => true,
        'access'  => 'public',
    ],
];
```

---

## 4. Verification Checklist

After creating module:

- [ ] `php tests/smoke_check.php` → exit 0
- [ ] `php tests/layout_check.php` → both modes PASS
- [ ] `php tests/route_check.php` → PASS
- [ ] `php tests/view_check.php` → PASS
- [ ] Browser: `http://nanoradfw.local/mymodule` → 200, renders correctly
- [ ] Browser: `http://nanoradfw.local/mymodule/about` → 200
- [ ] Module config accessible: `gconfig('mymodule')` returns merged config
- [ ] Module views resolve: `ViewsService::path('MyModule.index', 'MyModule')` returns correct path

---

## 5. Common Pitfalls

| Pitfall | Solution |
|---------|----------|
| Views not found | Check folder is lowercase: `Views/mymodule/` not `Views/MyModule/` |
| Module context missing | Pass 4th arg to `view()`: `null, 'MyModule'` |
| Routes not loading | Check `ModulesConfig.php` has `'enabled' => true` |
| Config not merging | Use `gconfig('mymodule')` not `gconfig('MyModule')` |
| Autoload fails | Namespace must match: `Modules\MyModule\...` |
| `app.modules` not set | Add `app.modules=true` to `.env` |

---

## 6. Module Access Modes

| Mode | Routes | Autoload | Use Case |
|------|--------|----------|----------|
| `public` | ✅ Registered | ✅ Yes | Public-facing features |
| `internal` | ❌ Not registered | ✅ Yes | Internal services, no HTTP routes |
| `disabled` | ❌ Not registered | ✅ Yes (PSR-4) | Disabled but classes available |

Set in `ModulesConfig.php`:
```php
'MyModule' => [
    'enabled' => true,
    'access'  => 'public', // or 'internal', 'disabled'
],
```

---

## 7. Advanced: Module Dependencies

In `Manifest.json`:
```json
{
    "dependencies": ["Welcome", "AuthModule"]
}
```

Framework will load dependencies first (future enhancement).

---

## 8. Testing Module Code

Create test in `/tests/`:
```php
// tests/mymodule_check.php
chdir(dirname(__DIR__) . '/public');
require dirname(__DIR__) . '/public/index.php';

use System\Kernel\Router;
use Modules\MyModule\Services\MyModuleService;

// Test service
$service = new MyModuleService();
$data = $service->prepareData();
assert(isset($data['title']));
assert(is_array($data['items']));

// Test route
$response = Router::dispatch('GET', '/mymodule');
assert($response['status'] === 200);
assert(str_contains($response['body'], 'My Module'));
```

Run: `php tests/mymodule_check.php`

---

*Follow this guide for consistent module creation. See `APP_DEVELOPMENT_STANDARDS.md` §8 for standards.*