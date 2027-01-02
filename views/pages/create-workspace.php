<?php
declare(strict_types=1);

$message = $result['message'] ?? '';
$success = $result['success'] ?? false;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Create Workspace | SynergySpace</title>

    <link
        rel="stylesheet"
        href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
    >

    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 30px;
            background: #f5f7fb;
            color: #1f2937;
        }

        .workspace-form {
            max-width: 760px;
            margin: auto;
            padding: 30px;
            background: white;
            border-radius: 12px;
            box-shadow: 0 3px 15px rgba(0, 0, 0, 0.08);
        }

        h1 {
            margin-top: 0;
            color: #1e3a8a;
        }

        h3 {
            margin-top: 28px;
            color: #374151;
        }

        label {
            display: block;
            margin-top: 16px;
            margin-bottom: 6px;
            font-weight: bold;
        }

        input,
        textarea,
        select {
            width: 100%;
            box-sizing: border-box;
            padding: 10px;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            font-size: 15px;
        }

        textarea {
            resize: vertical;
        }

        button {
            margin-top: 24px;
            padding: 12px 22px;
            border: none;
            border-radius: 6px;
            background: #2563eb;
            color: white;
            font-size: 15px;
            cursor: pointer;
        }

        button:hover {
            background: #1d4ed8;
        }

        .message {
            padding: 12px;
            margin-bottom: 20px;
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

        #workspace-map {
            width: 100%;
            height: 380px;
            margin-top: 10px;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
        }

        .coordinates {
            margin-top: 12px;
            padding: 10px;
            background: #f1f5f9;
            border-radius: 6px;
            font-family: monospace;
        }

        .required {
            color: #dc2626;
        }

        .help-text {
            color: #64748b;
            font-size: 14px;
        }
    </style>
</head>

<body>

<main class="workspace-form">

    <p><a href="/SynergySpace/public/my-workspaces.php">← My workspaces</a></p>
    <h1>Create a Workspace Listing</h1>
    <p class="help-text">After saving the listing, add its amenities, photos and available dates.</p>

    <?php if ($message !== ''): ?>
        <div class="message <?= $success ? 'success' : 'error' ?>">
            <?= htmlspecialchars(
                $message,
                ENT_QUOTES,
                'UTF-8'
            ) ?>
        </div>
    <?php endif; ?>

    <form
        method="POST"
        action="/SynergySpace/public/create-workspace.php"
    >
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(AuthSession::csrfToken(), ENT_QUOTES, 'UTF-8') ?>">

        <label for="title">
            Workspace title <span class="required">*</span>
        </label>

        <input
            type="text"
            id="title"
            name="title"
            placeholder="Modern coworking office"
            required
        >

        <label for="description">
            Description <span class="required">*</span>
        </label>

        <textarea
            id="description"
            name="description"
            rows="6"
            placeholder="Describe the workspace, facilities and environment"
            required
        ></textarea>

        <label for="workspace_type">
            Workspace type <span class="required">*</span>
        </label>

        <select
            id="workspace_type"
            name="workspace_type"
            required
        >
            <option value="">Select workspace type</option>
            <option value="desk">Desk</option>
            <option value="room">Private room</option>
            <option value="office">Office</option>
        </select>

        <label for="address">
            Address <span class="required">*</span>
        </label>

        <input
            type="text"
            id="address"
            name="address"
            placeholder="Enter the street address"
            required
        >

        <label for="city">
            City <span class="required">*</span>
        </label>

        <input
            type="text"
            id="city"
            name="city"
            placeholder="Enter the city"
            required
        >

        <h3>Workspace location</h3>

        <p class="help-text">
            Click on the map to select the exact workspace location.
        </p>

        <div id="workspace-map"></div>

        <input
            type="hidden"
            id="latitude"
            name="latitude"
        >

        <input
            type="hidden"
            id="longitude"
            name="longitude"
        >

        <div class="coordinates">
            Selected latitude:
            <span id="latitude-display">Not selected</span>
            <br>

            Selected longitude:
            <span id="longitude-display">Not selected</span>
        </div>

        <label for="hourly_rate">
            Hourly rate (per person)
        </label>

        <input
            type="number"
            id="hourly_rate"
            name="hourly_rate"
            min="0"
            step="0.01"
            placeholder="Example: 10.00"
        >

        <label for="daily_rate">
            Daily rate (per person, uninterrupted full day)
        </label>

        <input
            type="number"
            id="daily_rate"
            name="daily_rate"
            min="0"
            step="0.01"
            placeholder="Example: 50.00"
        >

        <label for="monthly_rate">
            Monthly rate (display only for now)
        </label>

        <input
            type="number"
            id="monthly_rate"
            name="monthly_rate"
            min="0"
            step="0.01"
            placeholder="Example: 500.00"
        >

        <label for="capacity">
            Shared capacity (maximum people at the same time) <span class="required">*</span>
        </label>

        <input
            type="number"
            id="capacity"
            name="capacity"
            min="1"
            value="1"
            required
        >

        <label for="status">
            Publication status
        </label>

        <select id="status" name="status">
            <option value="draft">Save as draft</option>
            <option value="published">Submit for administrator verification</option>
        </select>

        <button type="submit">
            Create workspace
        </button>

    </form>

</main>

<script
    src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js">
</script>

<script>
    const map = L.map('workspace-map').setView(
        [30.2741, 120.1551],
        12
    );

    L.tileLayer(
        'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',
        {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap contributors'
        }
    ).addTo(map);

    let selectedMarker = null;

    map.on('click', function (event) {
        const latitude = event.latlng.lat.toFixed(7);
        const longitude = event.latlng.lng.toFixed(7);

        document.getElementById('latitude').value = latitude;
        document.getElementById('longitude').value = longitude;

        document.getElementById('latitude-display')
            .textContent = latitude;

        document.getElementById('longitude-display')
            .textContent = longitude;

        if (selectedMarker !== null) {
            map.removeLayer(selectedMarker);
        }

        selectedMarker = L.marker([
            latitude,
            longitude
        ]).addTo(map);

        selectedMarker
            .bindPopup('Selected workspace location')
            .openPopup();
    });
</script>

</body>
</html>