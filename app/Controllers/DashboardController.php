<?php

declare(strict_types=1);

namespace OneStreamPanel\Controllers;

use RuntimeException;
use OneStreamPanel\Services\OneStreamClient;

final class DashboardController
{
    public function index(): void
    {
        $user = require_auth();
        $client = new OneStreamClient();

        $line = [];
        $serverInfo = [];
        $allowedBouquets = [];
        $activeBouquets = [];
        $xmlEpgUrl = '';

        try {
            $info = $client->userInfo((string)$user['auth_token']);
            $line = is_array($info['user_info'] ?? null) ? $info['user_info'] : [];
            $serverInfo = is_array($info['server_info'] ?? null) ? $info['server_info'] : [];

            $bouquets = $client->getBouquets((string)$user['auth_token']);
            $allowedBouquets = $client->bouquetIds($bouquets);
            $activeBouquets = $client->activeBouquetIds($bouquets);
            $xmlEpgUrl = $client->xmlEpgUrl((string)$user['auth_token']);
        } catch (RuntimeException $e) {
            if ((bool)config('features.show_raw_api_errors', false)) {
                flash('danger', $e->getMessage());
            } else {
                flash('warning', 'Account information could not be refreshed right now.');
            }
        }

        view('dashboard', [
            'title' => 'Dashboard',
            'user' => $user,
            'line' => $line,
            'serverInfo' => $serverInfo,
            'allowedBouquets' => $allowedBouquets,
            'activeBouquets' => $activeBouquets,
            'xmlEpgUrl' => $xmlEpgUrl,
        ]);
    }
}
