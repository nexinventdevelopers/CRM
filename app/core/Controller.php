<?php
declare(strict_types=1);

namespace App\Core;

abstract class Controller
{
    protected function view(string $view, array $data = [], string $layout = 'app'): void
    {
        echo View::render($view, $data, $layout);
    }

    protected function json(mixed $data, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    protected function input(string $key, mixed $default = null): mixed
    {
        $v = $_POST[$key] ?? $_GET[$key] ?? $default;
        return is_string($v) ? trim($v) : $v;
    }

    /**
     * Validate request input. On failure: JSON 422 for AJAX, otherwise redirect back with errors + old input.
     */
    protected function validate(array $rules, ?array $data = null): array
    {
        [$clean, $errors] = Validator::make($data ?? $_POST, $rules);
        if ($errors) {
            if (wants_json()) {
                $this->json(['message' => 'Please fix the highlighted fields.', 'errors' => $errors], 422);
            }
            Session::flash('_errors', $errors);
            Session::flash('_old', $_POST);
            Session::flash('toast', ['type' => 'error', 'message' => 'Please fix the highlighted fields.']);
            back();
        }
        return $clean;
    }

    protected function findOr404(string $sql, array $params): array
    {
        $row = Database::one($sql, $params);
        if (!$row) {
            throw new HttpException(404);
        }
        return $row;
    }

    protected function authorizeOwner(?int $ownerId): void
    {
        if (!Auth::canModify($ownerId)) {
            throw new HttpException(403, 'Only the record owner or an admin can change this.');
        }
    }

    protected function success(string $message, ?string $redirectTo = null): never
    {
        if (wants_json()) {
            $this->json(['message' => $message]);
        }
        toast($message);
        $redirectTo ? redirect($redirectTo) : back();
    }
}
