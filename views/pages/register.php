<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Account | SynergySpace</title>
</head>
<body>

<h1>Create a SynergySpace account</h1>

<?php if (!empty($result['message'])): ?>
    <p>
        <?= htmlspecialchars($result['message'], ENT_QUOTES, 'UTF-8') ?>
    </p>
<?php endif; ?>

<form method="POST" action="register.php">

    <label for="full_name">Full name</label><br>
    <input
        type="text"
        id="full_name"
        name="full_name"
        required
    >

    <br><br>

    <label for="email">Email address</label><br>
    <input
        type="email"
        id="email"
        name="email"
        required
    >

    <br><br>

    <label for="password">Password</label><br>
    <input
        type="password"
        id="password"
        name="password"
        minlength="8"
        required
    >

    <br><br>

    <button type="submit">Create account</button>

</form>

</body>
</html>