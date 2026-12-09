# Xesau PHP Router (Laravel-Style Prefix, Groups & Controllers)

A lightweight, single-file PHP router (`Router.php`) extended with Laravel-style **route groups**, **prefixes**, **nested groups**, and **controller method resolution** (`[User::class, 'index']`).

---

## Project Structure

```text
ro/
├── .htaccess                  # Redirects all non-file requests to index.php
├── Router.php                 # Core Router & RouteGroup classes
├── index.php                  # Autoloader, router setup & route definitions
├── app/
│   └── Controllers/
│       └── User.php           # Example controller (App\Controllers\User)
└── views/
    ├── home.html
    └── error.html
```

---

## 1. Apache / XAMPP Setup (`.htaccess`)

Make sure `mod_rewrite` is enabled in Apache and `.htaccess` is present in the project root:

```apache
RewriteEngine on
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule . index.php [L,QSA]
```

This sends every URL (like `/users`, `/admin/users/5`, `/api/v1/status`) to `index.php`.

---

## 2. Autoloading Controllers (`index.php`)

To use `use App\Controllers\User;` without Composer, `index.php` registers a lightweight PSR-4 autoloader mapping `App\` to `app/`:

```php
require_once __DIR__ . '/Router.php';

spl_autoload_register(function (string $class) {
    if (str_starts_with($class, 'App\\')) {
        $file = __DIR__ . '/app/' . str_replace('\\', '/', substr($class, 4)) . '.php';
        if (file_exists($file)) {
            require_once $file;
        }
    }
});
```

> If you use Composer, you can replace the `spl_autoload_register` block with `require_once __DIR__ . '/vendor/autoload.php';` and configure PSR-4 in `composer.json`.

---

## 3. Creating a Controller

Create `app/Controllers/User.php`:

```php
<?php

namespace App\Controllers;

class User
{
    public function index()
    {
        echo 'All Users List';
    }

    public function show($id)
    {
        echo "User Profile ID: " . htmlspecialchars((string)$id);
    }

    public function store()
    {
        header('Content-Type: application/json');
        echo json_encode(['created' => true]);
    }
}
```

`Router` supports **both** non-static controller methods (`[User::class, 'index']`) and static methods (`'PageController::test'` or `['PageController', 'viewPage']`).

---

## 4. Initializing the Router (`index.php`)

```php
use App\Controllers\User;
use Xesau\Router;

$router = new Router(function ($method, $path, $statusCode, $exception) {
    http_response_code($statusCode);
    include 'views/error.html';
});
```

---

## 5. Defining Routes (Laravel-Style)

### Basic Routes & Closures

```php
$router->get('/', function () {
    include 'views/home.html';
});

$router->post('/submit', function () {
    echo 'Form submitted';
});
```

Available HTTP helpers: `get`, `post`, `put`, `delete`, `head`, `options`, `trace`, `connect`, and `route($methods, $regex, $handler)`:

```php
$router->route(['OPTIONS', 'PUT'], '/test', [User::class, 'store']);
$router->route('*', '/any-method', function () {
    echo 'Matches GET, POST, PUT, DELETE, OPTIONS, TRACE, HEAD';
});
```

### Controller Routes

```php
use App\Controllers\User;

$router->get('/users', [User::class, 'index']);
$router->get('/users/(\d+)', [User::class, 'show']);
```

### Dynamic Parameters (Regex)

- **Numbers (`0-9`)** — use `(\d+)`:
  ```php
  $router->get('/users/(\d+)', [User::class, 'show']);
  // Matches: /users/1, /users/42
  // Does NOT match: /users/abc
  ```

- **Slugs / Text** — use `(.*)`:
  ```php
  $router->get('/page/(.*)', function ($slug) {
      echo "Page Slug: " . htmlspecialchars($slug);
  });
  // Matches: /page/about-us, /page/my-first-post
  ```

---

## 6. Route Prefixes & Groups

### Fluent `prefix()->group()`

```php
$router->prefix('/admin')->group(function (Router $router) {
    $router->get('/', function () {
        echo 'Admin Dashboard';
    }); // Matches /admin

    $router->get('/users', [User::class, 'index']);          // Matches /admin/users
    $router->get('/users/(\d+)', [User::class, 'show']);    // Matches /admin/users/5
});
```

### Array `group(['prefix' => ...])` & Nested Groups

```php
$router->group(['prefix' => '/api'], function (Router $router) {
    $router->prefix('/v1')->group(function (Router $router) {
        $router->get('/status', function () {
            header('Content-Type: application/json');
            echo json_encode(['status' => 'ok', 'version' => 'v1']);
        }); // Matches /api/v1/status

        $router->get('/users', [User::class, 'index']);       // Matches /api/v1/users
        $router->get('/users/(\d+)', [User::class, 'show']); // Matches /api/v1/users/10
        $router->post('/users', [User::class, 'store']);     // Matches POST /api/v1/users
    });
});
```

### Group `namespace` & `service` (Optional)

You can also scope a `@Controller` base namespace or a `$service` object to a group:

```php
$router->namespace('App\\Controllers')->prefix('/admin')->group(function (Router $router) {
    $router->get('/users', ['@User', 'index']); // Calls App\Controllers\User::index()
});

$router->group(['prefix' => '/svc', 'service' => $db], function (Router $router) {
    $router->get('/users', function ($db) {
        // $db is passed as the first parameter
    });
});
```

---

## 7. Dispatching the Router

At the bottom of `index.php`:

```php
$router->dispatchGlobal();
```

---

## 8. Testing Locally (XAMPP)

With Apache running in XAMPP, visit:

- `http://localhost/ro/` -> Home page (`views/home.html`)
- `http://localhost/ro/users` -> `All Users List`
- `http://localhost/ro/users/42` -> `User Profile ID: 42`
- `http://localhost/ro/admin` -> `Admin Dashboard`
- `http://localhost/ro/admin/users/7` -> `User Profile ID: 7`
- `http://localhost/ro/api/v1/status` -> `{"status":"ok","version":"v1"}`
- `http://localhost/ro/page/hello-world` -> `Page Slug: hello-world`
