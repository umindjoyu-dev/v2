<?php
// src/Helpers/Response.php

declare(strict_types=1);

class Response {
    public static function json(string $status, string $message, array $data = [], int $http_code = 200): void {
        if (ob_get_length()) ob_clean();

        header('Content-Type: application/json; charset=utf-8');
        http_response_code($http_code);

        echo json_encode([
            "status"  => $status,
            "message" => $message,
            "data"    => $data
        ], JSON_UNESCAPED_UNICODE);
        exit();
    }
}
