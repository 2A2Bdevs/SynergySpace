<?php
$images = $result['images'] ?? [];
$message = $result['message'] ?? '';
$success = $result['success'] ?? false;
$workspaceId = $result['workspaceId'] ?? null;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Workspace Images | SynergySpace</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 30px;
            background: #f5f7fb;
            color: #1f2937;
        }

        .container {
            max-width: 900px;
            margin: auto;
        }

        .panel {
            padding: 25px;
            margin-bottom: 25px;
            background: white;
            border-radius: 10px;
            box-shadow: 0 3px 12px rgba(0, 0, 0, 0.08);
        }

        input {
            padding: 10px;
            margin-right: 10px;
        }

        button {
            padding: 10px 18px;
            border: none;
            border-radius: 6px;
            background: #2563eb;
            color: white;
            cursor: pointer;
        }

        .message {
            padding: 12px;
            margin-bottom: 15px;
            border-radius: 6px;
        }

        .success {
            background: #dcfce7;
            color: #166534;
        }

        .error {
            background: #fee2e2;
            color: #991b1b;
        }

        .image-grid {
            display: grid;
            grid-template-columns:
                repeat(auto-fit, minmax(220px, 1fr));
            gap: 18px;
        }

        .image-card {
            padding: 10px;
            background: #f8fafc;
            border-radius: 8px;
        }

        .image-card img {
            width: 100%;
            height: 180px;
            object-fit: cover;
            border-radius: 6px;
        }

        .primary-label {
            margin-top: 8px;
            color: #166534;
            font-weight: bold;
        }
    </style>
</head>

<body>

<p><a href="/SynergySpace/public/my-workspaces.php">← My workspaces</a>
<?php if ($workspaceId): ?>
    · <a href="/SynergySpace/public/workspace-settings.php?workspace_id=<?= (int) $workspaceId ?>">Amenities and availability</a>
<?php endif; ?>
</p>

<div class="container">

    <h1>Workspace Images</h1>

    <div class="panel">

        <?php if ($message !== ''): ?>
            <div class="message <?= $success ? 'success' : 'error' ?>">
                <?= htmlspecialchars(
                    $message,
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>
            </div>
        <?php endif; ?>

        <?php if ($workspaceId): ?>

            <form
                method="POST"
                action="/SynergySpace/public/workspace-images.php?workspace_id=<?= (int) $workspaceId ?>"
                enctype="multipart/form-data"
            >
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(AuthSession::csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
                <label for="workspace_image">
                    Select workspace image
                </label>

                <br><br>

                <input
                    type="file"
                    id="workspace_image"
                    name="workspace_image"
                    accept="image/jpeg,image/png,image/webp"
                    required
                >

                <button type="submit">
                    Upload image
                </button>
            </form>

        <?php endif; ?>

    </div>

    <div class="panel">

        <h2>Uploaded images</h2>

        <?php if (count($images) === 0): ?>

            <p>No images have been uploaded yet.</p>

        <?php else: ?>

            <div class="image-grid">

                <?php foreach ($images as $image): ?>

                    <div class="image-card">

                        <img
                            src="/SynergySpace/public/<?= htmlspecialchars(
                                $image['image_path'],
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>"
                            alt="Workspace image"
                        >

                        <?php if ((int) $image['is_primary'] === 1): ?>
                            <div class="primary-label">
                                Primary image
                            </div>
                        <?php endif; ?>

                    </div>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>

    </div>

</div>

</body>
</html>