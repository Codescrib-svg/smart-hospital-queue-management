
<?php

require_once dirname(__DIR__) . '/app/config/bootstrap.php';

try {
    $pdo = getDatabaseConnection();

    $username = 'reception.desk';
    $email = 'reception@example.test';

    // Set a strong password for the receptionist account
    $password = '12345678';

    $check = $pdo->prepare("
        SELECT user_id
        FROM users
        WHERE username = :username
           OR email = :email
        LIMIT 1
    ");

    $check->execute([
        ':username' => $username,
        ':email' => $email
    ]);

    if ($check->fetch()) {
        exit("An account with that username or email already exists.\n");
    }

    $passwordHash = password_hash(
        $password,
        PASSWORD_DEFAULT
    );

    $stmt = $pdo->prepare("
        INSERT INTO users (
            username,
            email,
            password_hash,
            role,
            is_active
        ) VALUES (
            :username,
            :email,
            :password_hash,
            'receptionist',
            1
        )
    ");

    $stmt->execute([
        ':username' => $username,
        ':email' => $email,
        ':password_hash' => $passwordHash
    ]);

    echo "Receptionist account created successfully.\n";
    echo "Username: " . $username . "\n";

} catch (Throwable $exception) {
    echo "Account creation failed: " . $exception->getMessage() . "\n";
}
