<?php

/**
 * URL Router with route groups, parameter binding, and middleware execution.
 */
class Router
{
    protected $routes = [];
    protected $middlewares = [];
    protected $groupStack = [];

    public function get($path, $handler)
    {
        return $this->addRoute('GET', $path, $handler);
    }

    public function post($path, $handler)
    {
        return $this->addRoute('POST', $path, $handler);
    }

    public function put($path, $handler)
    {
        return $this->addRoute('PUT', $path, $handler);
    }

    public function delete($path, $handler)
    {
        return $this->addRoute('DELETE', $path, $handler);
    }

    public function any($path, $handler)
    {
        return $this->addRoute(['GET', 'POST', 'PUT', 'DELETE'], $path, $handler);
    }

    protected function addRoute($method, $path, $handler)
    {
        $methods = is_array($method) ? $method : [$method];

        $prefix = '';
        $middlewares = [];
        foreach ($this->groupStack as $group) {
            if (!empty($group['prefix'])) {
                $prefix .= '/' . trim($group['prefix'], '/');
            }
            if (!empty($group['middleware'])) {
                $middlewares = array_merge($middlewares, (array) $group['middleware']);
            }
        }

        if ($prefix !== '') {
            $path = $prefix . '/' . ltrim($path, '/');
            $path = $path === '/' ? '/' : rtrim($path, '/');
        }

        $route = [
            'methods' => $methods,
            'path' => $path,
            'handler' => $handler,
            'middleware' => $middlewares
        ];

        $this->routes[] = $route;
        $routeIndex = count($this->routes) - 1;

        return new Route($this, $routeIndex);
    }

    public function group($attributes, $callback)
    {
        $this->groupStack[] = $attributes;
        call_user_func($callback, $this);
        array_pop($this->groupStack);
    }

    public function middleware($middleware, $routeIndex = null)
    {
        if (!empty($this->routes)) {
            $targetIndex = $routeIndex !== null ? (int) $routeIndex : (count($this->routes) - 1);
            if (isset($this->routes[$targetIndex])) {
                $this->routes[$targetIndex]['middleware'] = array_merge(
                    $this->routes[$targetIndex]['middleware'],
                    (array) $middleware
                );
            }
        }
        return $this;
    }

    public function dispatch($method, $uri)
    {
        if (($pos = strpos($uri, '?')) !== false) {
            $uri = substr($uri, 0, $pos);
        }

        $uri = '/' . trim($uri, '/');

        foreach ($this->routes as $route) {
            if (!in_array($method, $route['methods'], true)) {
                continue;
            }

            $pattern = $this->convertRouteToRegex($route['path']);

            if (preg_match($pattern, $uri, $matches)) {
                array_shift($matches);
                // Strip named keys so PHP 8+ receives positional arguments cleanly
                $params = array_values(array_filter($matches, 'is_int', ARRAY_FILTER_USE_KEY));

                foreach ($route['middleware'] as $middleware) {
                    $this->runMiddleware($middleware);
                }

                $this->executeHandler($route['handler'], $params);
                return;
            }
        }

        $this->show404();
    }

    protected function convertRouteToRegex($route)
    {
        $parts = preg_split('/(\{[a-zA-Z_][a-zA-Z0-9_]*\})/', $route, -1, PREG_SPLIT_DELIM_CAPTURE);
        $regex = '';
        foreach ($parts as $part) {
            if ($part === '') {
                continue;
            }
            if (preg_match('/^\{([a-zA-Z_][a-zA-Z0-9_]*)\}$/', $part)) {
                $regex .= '([^/]+)';
            } else {
                $regex .= preg_quote($part, '#');
            }
        }

        return '#^' . $regex . '$#';
    }

    protected function executeHandler($handler, $params = [])
    {
        if (is_callable($handler)) {
            call_user_func_array($handler, $params);
        } elseif (is_string($handler)) {
            list($controller, $method) = explode('@', $handler);

            $controllerClass = $controller . 'Controller';
            // Konversi PascalCase ke snake_case untuk folder modul (mis. MedicalRecord -> medical_record)
            $moduleName = strtolower(preg_replace('/([A-Z])/', '_$1', lcfirst($controller)));
            $controllerFile = __DIR__ . '/../modules/' . $moduleName . '/' . $controllerClass . '.php';

            if (file_exists($controllerFile)) {
                require_once $controllerFile;
                $instance = new $controllerClass();

                if (method_exists($instance, $method)) {
                    $refMethod = new ReflectionMethod($instance, $method);
                    if (!$refMethod->isPublic()) {
                        throw new Exception("Method {$method} in {$controllerClass} is not public");
                    }
                    call_user_func_array([$instance, $method], $params);
                } else {
                    throw new Exception("Method {$method} not found in {$controllerClass}");
                }
            } else {
                throw new Exception("Controller file not found: {$controllerFile}");
            }
        }
    }

    protected function runMiddleware($middleware)
    {
        $middlewareClass = ucfirst($middleware) . 'Middleware';
        $middlewareFile = __DIR__ . '/../middleware/' . $middlewareClass . '.php';

        if (file_exists($middlewareFile)) {
            require_once $middlewareFile;
            $instance = new $middlewareClass();
            $instance->handle();
        } else {
            throw new Exception("Middleware not found: {$middlewareClass}");
        }
    }

    protected function show404()
    {
        http_response_code(404);
        require __DIR__ . '/../templates/errors/404.php';
        exit;
    }
}

class Route
{
    protected $router;
    protected $routeIndex;

    public function __construct($router, $routeIndex)
    {
        $this->router = $router;
        $this->routeIndex = $routeIndex;
    }

    public function middleware($middleware)
    {
        $this->router->middleware($middleware, $this->routeIndex);
        return $this;
    }
}
