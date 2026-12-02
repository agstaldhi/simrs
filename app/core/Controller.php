<?php

/**
 * Base Controller providing shared view rendering, auth guards, request helpers, and audit logging.
 */
class Controller
{
    protected function model($model)
    {
        $snakeModule = strtolower(preg_replace('/([A-Z])/', '_$1', lcfirst($model)));
        $candidates = array_unique([
            __DIR__ . '/../modules/' . $snakeModule . '/' . $model . 'Model.php',
            __DIR__ . '/../modules/' . strtolower($model) . '/' . $model . 'Model.php',
        ]);

        foreach ($candidates as $modelFile) {
            if (file_exists($modelFile)) {
                require_once $modelFile;
                $modelClass = $model . 'Model';
                return new $modelClass();
            }
        }

        throw new Exception("Model {$model} not found");
    }

    protected function view($view, $data = [], $useLayout = true)
    {
        // Prevent template variables from overwriting local scope symbols
        extract($data, EXTR_SKIP);

        ob_start();
        $viewFile = __DIR__ . '/../modules/' . $view . '.php';

        try {
            if (file_exists($viewFile)) {
                require $viewFile;
            } else {
                throw new Exception("View {$view} not found");
            }
            $content = ob_get_clean();
        } catch (Throwable $e) {
            if (ob_get_level() > 0) {
                ob_end_clean();
            }
            throw $e;
        }

        if ($useLayout) {
            require __DIR__ . '/../templates/layout.php';
        } else {
            echo $content;
        }
    }

    protected function partial($view, $data = [])
    {
        $this->view($view, $data, false);
    }

    protected function redirect($url)
    {
        $target = rtrim(BASE_URL, '/') . '/' . ltrim((string) $url, '/');
        header('Location: ' . $target);
        exit;
    }

    protected function json($data, $statusCode = 200)
    {
        http_response_code($statusCode);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit;
    }

    protected function setFlash($type, $message)
    {
        $_SESSION['flash'] = [
            'type' => $type,
            'message' => $message
        ];
    }

    protected function getFlash()
    {
        if (isset($_SESSION['flash'])) {
            $flash = $_SESSION['flash'];
            unset($_SESSION['flash']);
            return $flash;
        }
        return null;
    }

    protected function isLoggedIn()
    {
        return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
    }

    protected function requireAuth()
    {
        if (!$this->isLoggedIn()) {
            $this->setFlash('error', 'Silakan login terlebih dahulu');
            $this->redirect('auth/login');
        }
    }

    protected function hasPermission($permission)
    {
        if (!isset($_SESSION['permissions'])) {
            return false;
        }
        return in_array($permission, $_SESSION['permissions']);
    }

    protected function denyForbidden($message = 'Anda tidak memiliki izin untuk mengakses sumber daya ini.')
    {
        http_response_code(403);
        if (isAjax()) {
            $this->json([
                'success' => false,
                'message' => $message
            ], 403);
        }
        require __DIR__ . '/../templates/errors/403.php';
        exit;
    }

    protected function requirePermission($permission)
    {
        if (!$this->hasPermission($permission)) {
            $this->denyForbidden();
        }
    }

    protected function isPatientOnlyUser()
    {
        return Auth::hasRole('patient') && !Auth::hasRole('admin') && !$this->hasPermission('patients.view');
    }

    protected function getLinkedPatientIds()
    {
        $user = $this->getCurrentUser();
        if (!$user || empty($user['id'])) {
            return [-1];
        }

        try {
            $cols = Database::getTableColumns('patients');
            $colNames = array_column($cols, 'Field');
            if (in_array('user_id', $colNames, true)) {
                $rows = Database::fetchAll("SELECT id FROM patients WHERE user_id = ? AND is_active = 1", [$user['id']]);
                if (!empty($rows)) {
                    return array_map('intval', array_column($rows, 'id'));
                }
            }
        } catch (Throwable $e) {
            // Fall back to email linkage when user_id column does not exist yet
        }

        if (!empty($user['email'])) {
            $rows = Database::fetchAll("SELECT id FROM patients WHERE email = ? AND is_active = 1", [$user['email']]);
            if (!empty($rows)) {
                return array_map('intval', array_column($rows, 'id'));
            }
        }

        return [-1];
    }

    protected function assertCanAccessPatient($patientId)
    {
        if ($this->isPatientOnlyUser()) {
            $allowedIds = $this->getLinkedPatientIds();
            if (!in_array((int) $patientId, $allowedIds, true)) {
                $this->denyForbidden('Anda hanya diizinkan mengakses data milik Anda sendiri.');
            }
        }
    }

    protected function getCurrentUser()
    {
        if (!$this->isLoggedIn()) {
            return null;
        }

        return [
            'id' => $_SESSION['user_id'] ?? null,
            'username' => $_SESSION['username'] ?? null,
            'full_name' => $_SESSION['full_name'] ?? null,
            'email' => $_SESSION['email'] ?? null,
            'roles' => $_SESSION['roles'] ?? [],
            'permissions' => $_SESSION['permissions'] ?? []
        ];
    }

    protected function validateCsrf()
    {
        $token = $_POST['_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
        return CSRF::validate($token);
    }

    protected function requireCsrf()
    {
        if (!$this->validateCsrf()) {
            http_response_code(403);
            if (isAjax() || !empty($_SERVER['HTTP_X_CSRF_TOKEN'])) {
                $this->json([
                    'success' => false,
                    'message' => 'Invalid CSRF token'
                ], 403);
            }
            require __DIR__ . '/../templates/errors/403.php';
            exit;
        }
    }

    protected function post($key = null, $default = null)
    {
        if ($key === null) {
            return $_POST;
        }
        return $_POST[$key] ?? $default;
    }

    protected function get($key = null, $default = null)
    {
        if ($key === null) {
            return $_GET;
        }
        return $_GET[$key] ?? $default;
    }

    protected function sanitize($data)
    {
        return sanitize($data);
    }

    protected function validate($data, $rules)
    {
        return Validator::validate($data, $rules);
    }

    protected function logAudit($action, $module, $table = null, $recordId = null, $description = null)
    {
        $user = $this->getCurrentUser();

        $data = [
            'user_id' => $user['id'] ?? null,
            'username' => $user['username'] ?? 'guest',
            'action' => $action,
            'module' => $module,
            'table_name' => $table,
            'record_id' => $recordId,
            'description' => $description,
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? null,
            'request_method' => $_SERVER['REQUEST_METHOD'] ?? null,
            'request_url' => $_SERVER['REQUEST_URI'] ?? null
        ];

        try {
            Database::insert('audit_logs', $data);
        } catch (Exception $e) {
            error_log("Failed to log audit: " . $e->getMessage());
        }
    }
}
