<?php

namespace Xesau;

use Exception;
use InvalidArgumentException;

/**
 * A simple regex->callback based router that is easy in use
 *
 * @author Xesau
 */
class Router
{
    
    const NO_ROUTE_FOUND_MSG = 'No route found';

    /**
     * @var array[][] $routes        The defined routes
     * @var callback  $error         The error handler, invoked as ($method, $path)
     * @var string    $baseNamespace The base namespace
     * @var string    $currentPrefix The current route prefix
     * @var mixed     $services      Application-wide service 
     */
    private $routes;
    private $error;
    private $baseNamespace;
    private $currentPrefix;
    private $service = null;
    
    /**
     * Initiates the router and sets some default values
     *
     * @param callable $error         The error handler (string method, string path, int statusCode, Exception ex)
     * @param string   $baseNamespace The base namespace
     */
    public function __construct($error, $baseNamespace = '')
    {
        $this->routes = [];
        $this->error = $error;
        $this->baseNamespace = $baseNamespace == '' ? '' : $baseNamespace.'\\';
        $this->currentPrefix = '';
    }

    /**
     * Sets a service object, which will be passed as first parameter to every call.
     *
     * @param mixed $service The service
     */
    public function setService($service) {
        $this->service = $service;
    }
    
    /**
     * Gets the currently set service
     *
     * @return mixed|null The service, or null if none is set.
     */
    public function getService() {
        return $this->service;
    }
    
    /**
     * Adds a route to the specified collection
     *
     * @param string|string[] $method  The method(s) this route will react to
     * @param callable        $handler The handler
     */
    public function route($method, $regex, $handler)
    {
        if ($method == '*') {
            $method = ['GET', 'PUT', 'DELETE', 'OPTIONS', 'TRACE', 'POST', 'HEAD'];
        }
        
        foreach ((array)$method as $m) {
            $this->addRoute($m, $regex, $handler);
        }
        
        return $this;
    }
    
    /**
     * Joins a base path and a relative path with normalized slashes.
     *
     * @param string $base Base path or prefix
     * @param string $path Route path or sub-prefix
     * @return string Normalized path starting with '/'
     */
    public static function joinPaths(string $base, string $path): string
    {
        $parts = [];
        $baseTrimmed = trim($base, '/');
        $pathTrimmed = trim($path, '/');

        if ($baseTrimmed !== '') {
            $parts[] = $baseTrimmed;
        }
        if ($pathTrimmed !== '') {
            $parts[] = $pathTrimmed;
        }

        return '/' . implode('/', $parts);
    }

    private function addRoute($method, $regex, $handler) {
        $fullRegex = self::joinPaths($this->currentPrefix, (string)$regex);
        $this->routes[strtoupper($method)][$fullRegex] = [$handler, $this->service];
    }

    /**
     * Start a fluent route group with a URL prefix.
     *
     * @param string $prefix The URL prefix (e.g. '/admin' or 'api/v1')
     * @return RouteGroup
     */
    public function prefix(string $prefix): RouteGroup
    {
        return (new RouteGroup($this))->prefix($prefix);
    }

    /**
     * Start a fluent route group with a base namespace for @Controller handlers.
     *
     * @param string $namespace The sub-namespace
     * @return RouteGroup
     */
    public function namespace(string $namespace): RouteGroup
    {
        return (new RouteGroup($this))->namespace($namespace);
    }

    /**
     * Group routes with shared attributes (prefix, service, namespace).
     * Supports both:
     *   $router->group(['prefix' => '/admin'], function ($router) { ... });
     *   $router->group(function ($router) { ... });
     *
     * @param array|callable $attributes Group attributes or callback when no attributes are needed
     * @param callable|null  $routes     Callback receiving the Router instance
     * @return $this
     */
    public function group($attributes, ?callable $routes = null)
    {
        if (is_callable($attributes) && $routes === null) {
            $routes = $attributes;
            $attributes = [];
        }

        if (!is_array($attributes) || !is_callable($routes)) {
            throw new InvalidArgumentException('Group requires an attributes array and a callable, or a single callable.');
        }

        $previousPrefix = $this->currentPrefix;
        $previousService = $this->service;
        $previousNamespace = $this->baseNamespace;

        if (isset($attributes['prefix']) && $attributes['prefix'] !== '') {
            $this->currentPrefix = self::joinPaths($previousPrefix, (string)$attributes['prefix']);
        }

        if (array_key_exists('service', $attributes)) {
            $this->service = $attributes['service'];
        }

        if (isset($attributes['namespace']) && $attributes['namespace'] !== '') {
            $ns = trim((string)$attributes['namespace'], '\\');
            if ($ns !== '') {
                $this->baseNamespace = $previousNamespace . $ns . '\\';
            }
        }

        try {
            $routes($this);
        } finally {
            $this->currentPrefix = $previousPrefix;
            $this->service = $previousService;
            $this->baseNamespace = $previousNamespace;
        }

        return $this;
    }

    /**
     * Prefix a group of routes
     *
     * @param string $prefix The prefix
     * @param callable $routes callable(Router) wherein the mounted routes be added
     * @param mixed|mixed[]|false Custom service(s) for this route group
     */
    public function mount($prefix, callable $routes, $service = false) {
        $attributes = ['prefix' => $prefix];
        if ($service !== false) {
            $attributes['service'] = $service;
        }
        return $this->group($attributes, $routes);
    }
    
    /**
     * Adds a route to the GET route collection
     *
     * @param string $regex    The path, allowing regex
     * @param string $callable The handler
     */
    public function get($regex, $handler)
    {
        $this->addRoute('GET', $regex, $handler);
        return $this;
    }

    /**
     * Adds a route to the POST route collection
     *
     * @param string $regex    The path, allowing regex
     * @param string $callable The handler
     */
    public function post($regex, $handler)
    {
        $this->addRoute('POST', $regex, $handler);
        return $this;
    }

    /**
     * Adds a route to the PUT route collection
     *
     * @param string $regex    The path, allowing regex
     * @param string $callable The handler
     */
    public function put($regex, $handler)
    {
        $this->addRoute('PUT', $regex, $handler);
        return $this;
    }

    /**
     * Adds a route to the HEAD route collection
     *
     * @param string $regex    The path, allowing regex
     * @param string $callable The handler
     */
    public function head($regex, $handler)
    {
        $this->addRoute('HEAD', $regex, $handler);
        return $this;
    }

    /**
     * Adds a route to the DELETE route collection
     *
     * @param string $regex    The path, allowing regex
     * @param string $callable The handler
     */
    public function delete($regex, $handler)
    {
        $this->addRoute('DELETE', $regex, $handler);
        return $this;
    }
    
    /**
     * Adds a route to the OPTIONS route collection
     *
     * @param string $regex    The path, allowing regex
     * @param string $callable The handler
     */
    public function options($regex, $handler)
    {
        $this->addRoute('OPTIONS', $regex, $handler);
        return $this;
    }

    /**
     * Adds a route to the TRACE route collection
     *
     * @param string $regex    The path, allowing regex
     * @param string $callable The handler
     */
    public function trace($regex, $handler)
    {
        $this->addRoute('TRACE', $regex, $handler);
        return $this;
    }

    /**
     * Adds a route to the CONNECT route collection
     *
     * @param string $regex    The path, allowing regex
     * @param string $callable The handler
     */
    public function connect($regex, $handler)
    {
        $this->addRoute('CONNECT', $regex, $handler);
        return $this;
    }

    /**
     * Dispatches the router
     *
     * @param string $method The HTTP method, most likely from $_SERVER['REQUEST_METHOD']
     * @param string $path   The request path, most likely from some URL rewrite ?r=
     * @return mixed The router output
     */
    public function dispatch($method, $path)
    {
        $method = strtoupper($method);
        $path = self::joinPaths('', (string)$path);

        // If there are no routes for that method, just error immediately
        if (!isset($this->routes[$method])) {
            $params = [$method, $path, 404, new HttpRequestException(self::NO_ROUTE_FOUND_MSG)];
            return $this->call($this->error, $this->service == null ? $params : array_merge([$this->service], $params));
        } else {
            // Loop over all given routes
            foreach ($this->routes[$method] as $regex => $route) {
                $len = strlen($regex);
                if ($len > 0) {
                    // Get route
                    $callback = $route[0];
                    $service = isset($route[1]) ? $route[1] : null;

                    // Fix missing begin-/
                    if ($regex[0] != '/') {
                        $regex = '/' . $regex;
                        $len++;
                    }

                    // Fix trailing /
                    if ($len > 1 && $regex[$len - 1] == '/') {
                        $regex = substr($regex, 0, -1);
                    }

                    // Prevent @ collision
                    $regex = str_replace('@', '\\@', $regex);
                    
                    // If the path matches the pattern
                    if (preg_match('@^' . $regex . '$@', $path, $params)) {

                        // Pass the params to the callback, without the full url
                        array_shift($params);
                        try {
                            return $this->call($callback, $service == null ? $params : array_merge([$service], $params));
                        } catch (HttpRequestException $ex) {
                            $params = [$method, $path, $ex->getCode(), $ex];
                            return $this->call($this->error, $this->service == null ? $params : array_merge([$this->service], $params));
                        } catch (Exception $ex) {
                            $params = [$method, $path, 500, $ex];
                            return $this->call($this->error, $this->service == null ? $params : array_merge([$this->service], $params));
                        }
                    }
                }
            }
        }

        // Nothing found --> error handler
        return $this->call($this->error,
            array_merge($this->service == null ? [] : [$this->service], [$method, $path, 404, new HttpRequestException(self::NO_ROUTE_FOUND_MSG)]));
    }
    
    /**
     * Internal function to parse and call custom callables
     * 
     * @param mixed $callable string, string[] or callable to call
     * @param array $params   The parameters to send to call_user_func_array
     * @return mixed The results from the call
     */
    private function call($callable, array $params = []) {
        if (is_string($callable)) {
            if (strlen($callable) > 0) {
                if ($callable[0] == '@') {
                    $callable = $this->baseNamespace . substr($callable, 1);
                }
            } else {
                throw new InvalidArgumentException('Route/error callable as string must not be empty.');
            }
            $callable = str_replace('.', '\\', $callable);
        }
        if (is_array($callable)) {
            if (count($callable) !== 2)
                throw new InvalidArgumentException('Route/error callable as array must contain and contain only two strings.');
            if (strlen($callable[0]) > 0) {
                if ($callable[0][0] == '@') {
                    $callable[0] = $this->baseNamespace . substr($callable[0], 1);
                }
            } else {
                throw new InvalidArgumentException('Route/error callable as array must contain and contain only two strings.');
            }
            $callable[0] = str_replace('.', '\\', $callable[0]);
        }
        
        // Call the callable
        return call_user_func_array($callable, $params);
    }

    /**
     * Dispatches the router using data from the $_SERVER global
     *
     * @return mixed Router output
     */
    public function dispatchGlobal()
    {
        $pos = strpos($_SERVER['REQUEST_URI'], '?');
        return $this->dispatch(
            $_SERVER['REQUEST_METHOD'],
            '/'. trim(
                substr($pos !== false
                ?   substr($_SERVER['REQUEST_URI'], 0, $pos)
                :   $_SERVER['REQUEST_URI'],
                strlen(implode('/', array_slice(explode('/', $_SERVER['SCRIPT_NAME']), 0, -1)) .'/')),
                '/'
            )
        );
    }

}

class RouteGroup
{
    private Router $router;
    private array $attributes = [];

    public function __construct(Router $router, array $attributes = [])
    {
        $this->router = $router;
        $this->attributes = $attributes;
    }

    public function prefix(string $prefix): self
    {
        if (isset($this->attributes['prefix']) && $this->attributes['prefix'] !== '') {
            $this->attributes['prefix'] = Router::joinPaths($this->attributes['prefix'], $prefix);
        } else {
            $this->attributes['prefix'] = $prefix;
        }
        return $this;
    }

    public function service($service): self
    {
        $this->attributes['service'] = $service;
        return $this;
    }

    public function namespace(string $namespace): self
    {
        $ns = trim($namespace, '\\');
        if ($ns !== '') {
            if (isset($this->attributes['namespace']) && $this->attributes['namespace'] !== '') {
                $this->attributes['namespace'] = trim($this->attributes['namespace'], '\\') . '\\' . $ns;
            } else {
                $this->attributes['namespace'] = $ns;
            }
        }
        return $this;
    }

    public function group(callable $routes): Router
    {
        return $this->router->group($this->attributes, $routes);
    }
}

class HttpRequestException extends Exception {

}

