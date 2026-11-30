<?php
declare(strict_types=1);

namespace App\Core;

final class HttpException extends \RuntimeException
{
    public function __construct(public readonly int $status, string $message = '')
    {
        parent::__construct($message ?: match ($status) {
            403 => 'You do not have permission to do that.',
            404 => 'The page you were looking for could not be found.',
            419 => 'Your session expired. Please refresh the page and try again.',
            default => 'Something went wrong.',
        }, $status);
    }
}
