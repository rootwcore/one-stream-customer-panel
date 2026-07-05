<?php

declare(strict_types=1);

namespace OneStreamPanel\Services;

use RuntimeException;

final class OneStreamClient
{
    private string $baseUrl;
    private string $apiRoot;
    private bool $verifySsl;
    private int $timeout;

    public function __construct()
    {
        $this->baseUrl = rtrim((string)config('one_stream.base_url'), '/');
        $this->apiRoot = trim((string)config('one_stream.api_root', 'play/b2c/v1'), '/');
        $this->verifySsl = (bool)config('one_stream.verify_ssl', true);
        $this->timeout = (int)config('one_stream.timeout', 15);

        if ($this->baseUrl === '' || str_contains($this->baseUrl, 'your-1stream-panel.com')) {
            throw new RuntimeException('The 1-Stream panel connection is not configured.');
        }
    }

    public function authenticatePlayer(string $username, string $password): array
    {
        $response = $this->request('POST', $this->endpoint('auth'), [
            'username' => $username,
            'password' => $password,
        ]);

        $token = (string)($response['auth_token'] ?? '');
        if ($token === '') {
            $message = $this->responseErrorText($response) ?? 'Failed to auth';
            throw new RuntimeException($message);
        }

        $userInfoResponse = $this->userInfo($token);
        $userInfo = is_array($userInfoResponse['user_info'] ?? null) ? $userInfoResponse['user_info'] : [];
        $status = strtolower((string)($userInfo['status'] ?? ''));
        $auth = $userInfo['auth'] ?? null;

        if ($auth !== null && (string)$auth !== '1') {
            throw new RuntimeException('Invalid information.');
        }

        if ($status !== '' && !in_array($status, ['active', 'enabled'], true)) {
            throw new RuntimeException('This account is not active.');
        }

        $response['user_info'] = $userInfo;
        $response['server_info'] = is_array($userInfoResponse['server_info'] ?? null) ? $userInfoResponse['server_info'] : [];

        return $response;
    }

    public function userInfo(string $token): array
    {
        return $this->request('GET', $this->endpoint('user-info'), [], $token);
    }

    public function getBouquets(string $token): array
    {
        $response = $this->request('GET', $this->endpoint('bouquets'), [], $token);
        $content = $response['content'] ?? [];

        return is_array($content) ? array_values(array_filter($content, 'is_array')) : [];
    }

    public function setBouquetState(string $token, int $bouquetId, bool $enabled): array
    {
        if ($bouquetId <= 0) {
            throw new RuntimeException('Invalid bouquet ID.');
        }

        $state = $enabled ? 'on' : 'off';
        $response = $this->request('POST', $this->endpoint('bouquet/' . $bouquetId . '/' . $state), [], $token);

        if (!$this->isSuccessful($response)) {
            throw new RuntimeException($this->responseErrorText($response) ?? 'Bouquet state could not be updated.');
        }

        return $response;
    }

    public function bouquetMap(array $bouquets): array
    {
        $map = [];
        foreach ($bouquets as $bouquet) {
            if (!is_array($bouquet)) {
                continue;
            }

            $id = $bouquet['id'] ?? $bouquet['bouquet_id'] ?? null;
            if ($id === null || $id === '' || !is_numeric((string)$id)) {
                continue;
            }

            $name = $bouquet['name'] ?? $bouquet['bouquet_name'] ?? $bouquet['title'] ?? ('Bouquet #' . $id);
            $map[(int)$id] = (string)$name;
        }

        return $map;
    }

    public function bouquetIds(array $bouquets): array
    {
        $ids = [];
        foreach ($bouquets as $bouquet) {
            if (!is_array($bouquet)) {
                continue;
            }

            $id = $bouquet['id'] ?? $bouquet['bouquet_id'] ?? null;
            if ($id !== null && is_numeric((string)$id)) {
                $ids[] = (int)$id;
            }
        }

        $ids = array_values(array_unique(array_filter($ids, static fn (int $id): bool => $id > 0)));
        sort($ids);
        return $ids;
    }

    public function activeBouquetIds(array $bouquets): array
    {
        $ids = [];
        foreach ($bouquets as $bouquet) {
            if (!is_array($bouquet)) {
                continue;
            }

            $id = $bouquet['id'] ?? $bouquet['bouquet_id'] ?? null;
            $enabled = $bouquet['is_enabled'] ?? $bouquet['enabled'] ?? null;

            if ($id !== null && is_numeric((string)$id) && normalize_bool($enabled)) {
                $ids[] = (int)$id;
            }
        }

        $ids = array_values(array_unique(array_filter($ids, static fn (int $id): bool => $id > 0)));
        sort($ids);
        return $ids;
    }

    public function xmlEpgUrl(string $token): string
    {
        if ($token === '') {
            return '';
        }

        return $this->endpoint('xml-epg') . '?' . http_build_query(['token' => $token]);
    }

    private function endpoint(string $path): string
    {
        return $this->baseUrl . '/' . $this->apiRoot . '/' . ltrim($path, '/');
    }

    private function request(string $method, string $url, array $params = [], ?string $token = null): array
    {
        $method = strtoupper($method);
        if (!function_exists('\curl_init')) {
            throw new RuntimeException('PHP cURL extension is required.');
        }

        $ch = \curl_init();
        if ($ch === false) {
            throw new RuntimeException('cURL could not be initialized.');
        }

        if ($method === 'GET' && $params !== []) {
            $url .= (str_contains($url, '?') ? '&' : '?') . http_build_query($params);
        }

        $headers = [
            'Accept: application/json',
            'User-Agent: OneStream-Customer-Panel/1.0',
        ];

        if ($token !== null && $token !== '') {
            $headers[] = 'Authorization: ' . $token;
        }

        \curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => $this->timeout,
            CURLOPT_TIMEOUT => $this->timeout,
            CURLOPT_SSL_VERIFYPEER => $this->verifySsl,
            CURLOPT_SSL_VERIFYHOST => $this->verifySsl ? 2 : 0,
            CURLOPT_HTTPHEADER => $headers,
        ]);

        if ($method !== 'GET') {
            \curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
            $body = $params === [] ? '{}' : json_encode($params, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            \curl_setopt($ch, CURLOPT_POSTFIELDS, $body === false ? '{}' : $body);
            $headers[] = 'Content-Type: application/json';
            \curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        }

        $raw = \curl_exec($ch);
        $errno = \curl_errno($ch);
        $error = \curl_error($ch);
        $httpCode = (int)\curl_getinfo($ch, CURLINFO_HTTP_CODE);
        \curl_close($ch);

        if ($errno !== 0) {
            throw new RuntimeException('1-Stream connection error: ' . $error);
        }

        $decoded = [];
        if (is_string($raw) && trim($raw) !== '') {
            $json = json_decode($raw, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($json)) {
                $decoded = $json;
            } else {
                $decoded = ['raw' => $raw];
            }
        }

        if ($httpCode >= 400) {
            $message = $this->responseErrorText($decoded) ?? ('1-Stream HTTP error code: ' . $httpCode);
            throw new RuntimeException($message);
        }

        return $decoded;
    }

    private function isSuccessful(array $response): bool
    {
        if ($response === []) {
            return false;
        }

        foreach (['status', 'success', 'result'] as $key) {
            if (!array_key_exists($key, $response)) {
                continue;
            }

            $value = $response[$key];
            if (is_bool($value)) {
                return $value;
            }

            $text = strtolower((string)$value);
            if (in_array($text, ['1', 'true', 'success', 'ok'], true)) {
                return true;
            }
            if (in_array($text, ['0', 'false', 'error', 'failed', 'fail'], true)) {
                return false;
            }
        }

        return !isset($response['error'], $response['errors']);
    }

    private function responseErrorText(array $response): ?string
    {
        if (isset($response['errors']) && is_array($response['errors'])) {
            $message = $response['errors']['message'] ?? null;
            if ($message !== null && $message !== '') {
                return (string)$message;
            }
        }

        foreach (['error', 'message', 'msg'] as $key) {
            if (array_key_exists($key, $response) && $response[$key] !== null && $response[$key] !== '') {
                return (string)$response[$key];
            }
        }

        return null;
    }
}
