<?php

/**
 * Legacy URL-to-controller front router.
 */
class App
{
    protected $controller = 'DashboardController';
    protected $method = 'index';
    protected $params = [];

    public function __construct()
    {
        $url = $this->parseUrl();

        if (isset($url[0])) {
            // Strip unexpected characters so module lookup cannot traverse directories
            $moduleName = preg_replace('/[^a-zA-Z0-9_-]/', '', $url[0]);

            if (empty($moduleName) || $moduleName !== $url[0]) {
                $this->show404();
                return;
            }

            $controllerBase = str_replace(' ', '', ucwords(str_replace(['-', '_'], ' ', $moduleName)));
            $controllerName = $controllerBase . 'Controller';
            $snakeDir = strtolower(preg_replace('/([A-Z])/', '_$1', lcfirst($controllerBase)));
            $controllerFile = __DIR__ . '/../modules/' . $snakeDir . '/' . $controllerName . '.php';
            if (!file_exists($controllerFile)) {
                $controllerFile = __DIR__ . '/../modules/' . $moduleName . '/' . $controllerName . '.php';
            }

            if (file_exists($controllerFile)) {
                $this->controller = $controllerName;
                unset($url[0]);
                require_once $controllerFile;
            } else {
                $this->show404();
                return;
            }
        } else {
            require_once __DIR__ . '/../modules/dashboard/DashboardController.php';
        }

        $this->controller = new $this->controller;

        if (isset($url[1])) {
            if (method_exists($this->controller, $url[1]) && (new ReflectionMethod($this->controller, $url[1]))->isPublic()) {
                $this->method = $url[1];
                unset($url[1]);
            } else {
                $this->show404();
                return;
            }
        }

        $this->params = $url ? array_values($url) : [];
        call_user_func_array([$this->controller, $this->method], $this->params);
    }

    protected function parseUrl()
    {
        if (isset($_GET['url'])) {
            $url = rtrim((string) $_GET['url'], '/');
            $url = filter_var($url, FILTER_SANITIZE_URL);
            return explode('/', (string) $url);
        }
        return [];
    }

    protected function show404()
    {
        http_response_code(404);
        require_once __DIR__ . '/../templates/errors/404.php';
        exit;
    }
}
