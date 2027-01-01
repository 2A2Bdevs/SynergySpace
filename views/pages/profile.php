<?php
$profile = $result['profile'] ?? null;
$message = $result['message'] ?? '';
$success = $result['success'] ?? false;

$availableSkills = $result['availableSkills'] ?? [];
$availableInterests = $result['availableInterests'] ?? [];

$selectedSkillIds = [];

foreach (($profile['skills'] ?? []) as $skill) {
    $selectedSkillIds[] = (int) $skill['skill_id'];
}

$selectedInterestIds = [];

foreach (($profile['interests'] ?? []) as $interest) {
    $selectedInterestIds[] = (int) $interest['interest_id'];
}

function profileValue(
    ?array $profile,
    string $key
): string {
    return htmlspecialchars(
        (string) ($profile[$key] ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile | SynergySpace</title>
</head>
<body>

<p><a href="/SynergySpace/public/index.php">Home</a> · <a href="/SynergySpace/public/my-workspaces.php">My workspaces</a> · <a href="/SynergySpace/public/my-bookings.php">My bookings</a> · <a href="/SynergySpace/public/booking-requests.php">Booking requests</a></p>
<h1>My SynergySpace Profile</h1>

<?php if ($message !== ''): ?>
    <p style="color: <?= $success ? 'green' : 'red' ?>;">
        <?= htmlspecialchars(
            $message,
            ENT_QUOTES,
            'UTF-8'
        ) ?>
    </p>
<?php endif; ?>

<?php if ($profile): ?>

    <p>
        <strong>Email:</strong>
        <?= profileValue($profile, 'email') ?>
    </p>

    <form method="POST" action="/SynergySpace/public/profile.php">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(AuthSession::csrfToken(), ENT_QUOTES, 'UTF-8') ?>">

        <label for="full_name">Full name</label><br>
        <input
            type="text"
            id="full_name"
            name="full_name"
            value="<?= profileValue($profile, 'full_name') ?>"
            required
        >

        <br><br>

        <label for="phone">Phone</label><br>
        <input
            type="text"
            id="phone"
            name="phone"
            value="<?= profileValue($profile, 'phone') ?>"
        >

        <br><br>

        <label for="city">City</label><br>
        <input
            type="text"
            id="city"
            name="city"
            value="<?= profileValue($profile, 'city') ?>"
        >

        <br><br>

        <label for="biography">Biography</label><br>
        <textarea
            id="biography"
            name="biography"
            rows="6"
            cols="50"
        ><?= profileValue($profile, 'biography') ?></textarea>

        <br><br>

        <h3>Professional skills</h3>

        <?php foreach ($availableSkills as $skill): ?>
            <?php
            $skillId = (int) $skill['skill_id'];
            $checked = in_array(
                $skillId,
                $selectedSkillIds,
                true
            );
            ?>

            <label>
                <input
                    type="checkbox"
                    name="skill_ids[]"
                    value="<?= $skillId ?>"
                    <?= $checked ? 'checked' : '' ?>
                >
                <?= htmlspecialchars(
                    $skill['skill_name'],
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>
            </label>

            <br>
        <?php endforeach; ?>

        <br>

        <h3>Project interests</h3>

        <?php foreach ($availableInterests as $interest): ?>
            <?php
            $interestId = (int) $interest['interest_id'];
            $checked = in_array(
                $interestId,
                $selectedInterestIds,
                true
            );
            ?>

            <label>
                <input
                    type="checkbox"
                    name="interest_ids[]"
                    value="<?= $interestId ?>"
                    <?= $checked ? 'checked' : '' ?>
                >
                <?= htmlspecialchars(
                    $interest['interest_name'],
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>
            </label>

            <br>
        <?php endforeach; ?>

        <br>

        <label for="visibility">Profile visibility</label><br>

        <select id="visibility" name="visibility">
            <option
                value="public"
                <?= $profile['visibility'] === 'public'
                    ? 'selected'
                    : '' ?>
            >
                Public
            </option>

            <option
                value="connections"
                <?= $profile['visibility'] === 'connections'
                    ? 'selected'
                    : '' ?>
            >
                Connections only
            </option>

            <option
                value="private"
                <?= $profile['visibility'] === 'private'
                    ? 'selected'
                    : '' ?>
            >
                Private
            </option>
        </select>

        <br><br>

        <button type="submit">
            Save profile
        </button>

    </form>

<?php else: ?>

    <p>Profile information is unavailable.</p>

<?php endif; ?>

</body>
</html>