<?php
$workspaces = $result['workspaces'] ?? [];
$city = $_GET['city'] ?? '';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Workspaces | SynergySpace</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 30px;
            background: #f5f7fb;
            color: #1f2937;
        }

        .container {
            max-width: 1100px;
            margin: auto;
        }

        .search-form {
            display: flex;
            gap: 10px;
            margin-bottom: 25px;
        }

        .search-form input {
            flex: 1;
            padding: 11px;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
        }

        button {
            padding: 11px 18px;
            border: none;
            border-radius: 6px;
            background: #2563eb;
            color: white;
            cursor: pointer;
        }

        .workspace-grid {
            display: grid;
            grid-template-columns:
                repeat(auto-fit, minmax(280px, 1fr));
            gap: 20px;
        }

        .workspace-card {
            padding: 20px;
            background: white;
            border-radius: 10px;
            box-shadow: 0 3px 12px rgba(0, 0, 0, 0.08);
        }

        .workspace-card h2 {
            margin-top: 0;
            color: #1e3a8a;
        }

        .workspace-card a {
            display: inline-block;
            margin-top: 15px;
            color: #2563eb;
            text-decoration: none;
            font-weight: bold;
        }

        .empty-message {
            padding: 20px;
            background: white;
            border-radius: 8px;
        }
    </style>
</head>

<body>

<div class="container">

    <h1>Available Workspaces</h1>

    <form
        class="search-form"
        method="GET"
        action="/SynergySpace/public/workspaces.php"
    >
        <input
            type="text"
            name="city"
            value="<?= htmlspecialchars(
                $city,
                ENT_QUOTES,
                'UTF-8'
            ) ?>"
            placeholder="Search by city"
        >

        <button type="submit">
            Search
        </button>
    </form>

    <?php if (count($workspaces) === 0): ?>

        <div class="empty-message">
            No published workspaces were found.
        </div>

    <?php else: ?>

        <div class="workspace-grid">

            <?php foreach ($workspaces as $workspace): ?>

                <article class="workspace-card">

                    <h2>
                        <?= htmlspecialchars(
                            $workspace['title'],
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>
                    </h2>

                    <p>
                        <?= htmlspecialchars(
                            $workspace['description'],
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>
                    </p>

                    <p>
                        <strong>Type:</strong>
                        <?= htmlspecialchars(
                            $workspace['workspace_type'],
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>
                    </p>

                    <p>
                        <strong>City:</strong>
                        <?= htmlspecialchars(
                            $workspace['city'],
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>
                    </p>

                    <p>
                        <strong>Owner:</strong>
                        <?= htmlspecialchars(
                            $workspace['owner_name'],
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>
                    </p>

                    <p>
                        <strong>Capacity:</strong>
                        <?= (int) $workspace['capacity'] ?>
                    </p>

                    <?php if ($workspace['hourly_rate'] !== null): ?>
                        <p>
                            <strong>Hourly rate:</strong>
                            <?= htmlspecialchars(
                                $workspace['hourly_rate'],
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>
                        </p>
                    <?php endif; ?>

                    <a
                        href="/SynergySpace/public/workspace-details.php?id=<?= (int) $workspace['workspace_id'] ?>"
                    >
                        View details
                    </a>

                </article>

            <?php endforeach; ?>

        </div>

    <?php endif; ?>

</div>

</body>
</html>