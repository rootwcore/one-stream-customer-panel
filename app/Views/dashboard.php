<?php
$expDate = array_get_any($line, ['expire_at', 'exp', 'expiry_date', 'expiration'], $user['expire_at'] ?? null);
$remaining = days_remaining($expDate);
$maxConnections = array_get_any($line, ['max_connections', 'max_connections_count'], '-');
$activeConnections = array_get_any($line, ['active_connections', 'active_cons', 'connections'], '0');
$statusValue = array_get_any($line, ['status'], null);
$authValue = array_get_any($line, ['auth'], null);
$status = $statusValue !== null ? (string)$statusValue : ($authValue !== null ? (normalize_bool($authValue) ? 'Active' : 'Inactive') : 'Unknown');
$allowedCount = count($allowedBouquets ?? []);
$activeCount = count($activeBouquets ?? []);
$dnsUrl = panel_dns_url();
$outputFormats = array_get_any($line, ['allowed_output_formats'], []);
$outputFormatsText = is_array($outputFormats) ? implode(', ', array_map('strval', $outputFormats)) : (string)$outputFormats;
$serverTime = array_get_any($serverInfo ?? [], ['time_now'], null);
$showXmlEpg = (bool)config('features.show_xml_epg_url', false);
?>
<section class="hero-panel">
    <div>
        <span class="eyebrow">Welcome Back</span>
        <h1>Hello, <?= e($user['username'] ?? '-') ?></h1>
        <p>Manage your 1-Stream bouquet/channel groups.</p>
    </div>
    <div class="hero-actions">
        <a class="btn primary" href="<?= e(app_url('bouquets')) ?>">Manage Bouquets</a>
    </div>
</section>

<section class="grid cards-4">
    <article class="stat-card glow cyan">
        <span class="stat-icon">⏳</span>
        <small>Remaining Time</small>
        <strong><?= $remaining === null ? 'Unknown' : e((string)$remaining . ' days') ?></strong>
        <em>Expires: <?= e(format_datetime_from_epoch($expDate)) ?></em>
    </article>
    <article class="stat-card purple">
        <span class="stat-icon">🔌</span>
        <small>Connection</small>
        <strong><?= e(is_array($activeConnections) ? (string)count($activeConnections) : (string)$activeConnections) ?> / <?= e(is_array($maxConnections) ? '-' : (string)$maxConnections) ?></strong>
        <em>Current / Maximum Connections</em>
    </article>
    <article class="stat-card green">
        <span class="stat-icon">✅</span>
        <small>Account Status</small>
        <strong><?= e($status) ?></strong>
        <em>Your account access status.</em>
    </article>
    <article class="stat-card orange">
        <span class="stat-icon">🧩</span>
        <small>Bouquet</small>
        <strong><?= e((string)$activeCount) ?> / <?= e((string)$allowedCount) ?></strong>
        <em>Active / Available Bouquets</em>
    </article>
</section>

<section class="panel account-panel">
    <div class="panel-head compact-head">
        <div>
            <span class="eyebrow">Account Summary</span>
            <h2>Your Details</h2>
        </div>
    </div>
    <div class="info-list summary-grid">
        <div><span>Username</span><strong><?= e($user['username'] ?? '-') ?></strong></div>
        <div><span>DNS URL</span><strong><?= e($dnsUrl !== '' ? $dnsUrl : '-') ?></strong></div>
        <div><span>Expiry Date</span><strong><?= e(format_datetime_from_epoch($expDate)) ?></strong></div>
        <div><span>Allowed Outputs</span><strong><?= e($outputFormatsText !== '' ? $outputFormatsText : '-') ?></strong></div>
    </div>
</section>

<section class="panel activity-panel">
    <div class="panel-head compact-head">
        <div>
            <span class="eyebrow">1-Stream Player API</span>
            <h2>Available Customer Functions</h2>
            <p class="muted">This panel uses the B2C Player API. Password changing and M3U generation are not shown because they are not available in the supplied B2C API document.</p>
        </div>
    </div>
    <div class="info-list playlist-grid">
        <div class="playlist-box">
            <span>Bouquet Control</span>
            <strong>Enabled</strong>
        </div>
        <div class="playlist-box">
            <span>Server Time</span>
            <strong><?= e($serverTime !== null ? format_datetime($serverTime) : '-') ?></strong>
        </div>
        <?php if ($showXmlEpg && $xmlEpgUrl !== ''): ?>
            <div class="playlist-box wide">
                <span>XML EPG URL</span>
                <div class="copy-field">
                    <input type="text" value="<?= e($xmlEpgUrl) ?>" readonly data-copy-source>
                    <button class="copy-btn" type="button" data-copy-button>Copy</button>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>
