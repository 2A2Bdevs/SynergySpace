<?php
$workspace = $result['workspace'] ?? null;
$message = $result['message'] ?? '';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Workspace Details | SynergySpace</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 30px;
            background: #f5f7fb;
            color: #1f2937;
        }

        .details-card {
            max-width: 850px;
            margin: auto;
            padding: 30px;
            background: white;
            border-radius: 12px;
            box-shadow: 0 3px 15px rgba(0, 0, 0, 0.08);
        }

        h1 {
            color: #1e3a8a;
        }

        .detail-row {
            margin: 15px 0;
        }

        .label {
            font-weight: bold;
        }

        .back-link {
            display: inline-block;
            margin-top: 25px;
            color: #2563eb;
            text-decoration: none;
            font-weight: bold;
        }

        .error {
            max-width: 700px;
            margin: auto;
            padding: 20px;
            background: #fee2e2;
            color: #991b1b;
            border-radius: 8px;
        }

        .map-link {
            display: inline-block;
            margin-top: 10px;
            color: #2563eb;
        }
    </style>
</head>

<body>

<?php if (!$workspace): ?>

    <div class="error">
        <?= htmlspecialchars(
            $message !== ''
                ? $message
                : 'Workspace not found.',
            ENT_QUOTES,
            'UTF-8'
        ) ?>
    </div>

<?php else: ?>

    <main class="details-card">

        <h1>
            <?= htmlspecialchars(
                $workspace['title'],
                ENT_QUOTES,
                'UTF-8'
            ) ?>
        </h1>

        <div class="detail-row">
            <?= nl2br(
                htmlspecialchars(
                    $workspace['description'],
                    ENT_QUOTES,
                    'UTF-8'
                )
            ) ?>
        </div>

        <div class="detail-row">
            <span class="label">Workspace type:</span>
            <?= htmlspecialchars(
                $workspace['workspace_type'],
                ENT_QUOTES,
                'UTF-8'
            ) ?>
        </div>

        <div class="detail-row">
            <span class="label">Address:</span>
            <?= htmlspecialchars(
                $workspace['address'],
                ENT_QUOTES,
                'UTF-8'
            ) ?>
        </div>

        <div class="detail-row">
            <span class="label">City:</span>
            <?= htmlspecialchars(
                $workspace['city'],
                ENT_QUOTES,
                'UTF-8'
            ) ?>
        </div>

        <div class="detail-row">
            <span class="label">Owner:</span>
            <?= htmlspecialchars(
                $workspace['owner_name'],
                ENT_QUOTES,
                'UTF-8'
            ) ?>
        </div>

        <div class="detail-row">
            <span class="label">Capacity:</span>
            <?= (int) $workspace['capacity'] ?>
        </div>

        <?php if ($workspace['hourly_rate'] !== null): ?>
            <div class="detail-row">
                <span class="label">Hourly rate:</span>
                <?= htmlspecialchars(
                    $workspace['hourly_rate'],
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>
            </div>
        <?php endif; ?>

        <?php if ($workspace['daily_rate'] !== null): ?>
            <div class="detail-row">
                <span class="label">Daily rate:</span>
                <?= htmlspecialchars(
                    $workspace['daily_rate'],
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>
            </div>
        <?php endif; ?>

        <?php if ($workspace['monthly_rate'] !== null): ?>
            <div class="detail-row">
                <span class="label">Monthly rate:</span>
                <?= htmlspecialchars(
                    $workspace['monthly_rate'],
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>
            </div>
        <?php endif; ?>

        <?php if (
            $workspace['latitude'] !== null &&
            $workspace['longitude'] !== null
        ): ?>

            <div class="detail-row">
                <span class="label">Location coordinates:</span>
                <?= htmlspecialchars(
                    $workspace['latitude'],
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>,

                <?= htmlspecialchars(
                    $workspace['longitude'],
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>
            </div>

            <a
                class="map-link"
                target="_blank"
                href="https://www.openstreetmap.org/?mlat=<?= urlencode($workspace['latitude']) ?>&mlon=<?= urlencode($workspace['longitude']) ?>#map=16/<?= urlencode($workspace['latitude']) ?>/<?= urlencode($workspace['longitude']) ?>"
            >
                View location on OpenStreetMap
            </a>

        <?php endif; ?>

        <br>

        <a
            class="back-link"
            href="/SynergySpace/public/workspaces.php"
        >
            ← Back to workspaces
        </a>

    </main>

<?php endif; ?>

</body>
</html>