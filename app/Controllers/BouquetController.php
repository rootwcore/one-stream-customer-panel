<?php

declare(strict_types=1);

namespace OneStreamPanel\Controllers;

use RuntimeException;
use OneStreamPanel\Core\Csrf;
use OneStreamPanel\Services\OneStreamClient;

final class BouquetController
{
    public function index(): void
    {
        $user = require_auth();
        $client = new OneStreamClient();

        $allowed = [];
        $active = [];
        $bouquets = [];
        $bouquetMap = [];

        try {
            $bouquets = $client->getBouquets((string)$user['auth_token']);
            $allowed = $client->bouquetIds($bouquets);
            $active = $client->activeBouquetIds($bouquets);
            $bouquetMap = $client->bouquetMap($bouquets);
        } catch (RuntimeException $e) {
            if ((bool)config('features.show_raw_api_errors', false)) {
                flash('danger', $e->getMessage());
            } else {
                flash('danger', 'Bouquet information could not be loaded right now.');
            }
        }

        view('bouquets', [
            'title' => 'Bouquet Management',
            'allowed' => $allowed,
            'active' => $active,
            'bouquetMap' => $bouquetMap,
            'bouquets' => $bouquets,
        ]);
    }

    public function update(): void
    {
        $user = require_auth();

        if (!Csrf::verify($_POST['csrf_token'] ?? null)) {
            flash('danger', 'Session verification failed.');
            redirect('bouquets');
        }

        $selected = $_POST['bouquets'] ?? [];
        if (!is_array($selected)) {
            $selected = [];
        }

        $selected = array_values(array_unique(array_map('intval', $selected)));
        $selected = array_values(array_filter($selected, static fn (int $id): bool => $id > 0));

        try {
            $client = new OneStreamClient();
            $token = (string)$user['auth_token'];
            $bouquets = $client->getBouquets($token);
            $allowed = $client->bouquetIds($bouquets);
            $active = $client->activeBouquetIds($bouquets);

            if ($allowed === []) {
                throw new RuntimeException('The bouquet list assigned to your account could not be loaded.');
            }

            $unauthorized = array_diff($selected, $allowed);
            if ($unauthorized !== []) {
                throw new RuntimeException('A bouquet that is not assigned to your account was selected.');
            }

            $activeLookup = array_flip($active);
            $selectedLookup = array_flip($selected);
            $updated = 0;

            foreach ($allowed as $bouquetId) {
                $currentlyEnabled = isset($activeLookup[(int)$bouquetId]);
                $shouldBeEnabled = isset($selectedLookup[(int)$bouquetId]);

                if ($currentlyEnabled === $shouldBeEnabled) {
                    continue;
                }

                $client->setBouquetState($token, (int)$bouquetId, $shouldBeEnabled);
                $updated++;
            }

            $message = $updated > 0
                ? 'Your bouquet preferences have been saved. Refresh the channel list on your device.'
                : 'No bouquet changes were needed.';
            flash('success', $message);
        } catch (RuntimeException $e) {
            $message = (bool)config('features.show_raw_api_errors', false)
                ? $e->getMessage()
                : 'Bouquet preferences could not be updated. Please try again later.';
            flash('danger', $message);
        }

        redirect('bouquets');
    }
}
