<?php
$message = $result['message'] ?? '';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | SynergySpace</title>
</head>
<body>

<h1>Login to SynergySpace</h1>

<?php if ($message !== ''): ?>
    <p style="color: red;">
        <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
    </p>
<?php endif; ?>

<form method="POST" action="/SynergySpace/public/login.php">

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
        required
    >

    <br><br>

    <button type="submit">Login</button>

</form>

</body>
</html>