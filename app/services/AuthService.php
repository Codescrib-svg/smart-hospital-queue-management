
<?php

/*
|--------------------------------------------------------------------------
| Authentication Service
|--------------------------------------------------------------------------
*/

// Create a patient account.
function createPatientAccount(PDO $pdo, array $data): int
{
    try {
        $pdo->beginTransaction();

        // Create central user account.
        $userStatement = $pdo->prepare(
            "INSERT INTO users
                (username, email, password_hash, role)
             VALUES
                (:username, :email, :password_hash, :role)"
        );

        $userStatement->execute([
            ':username' => $data['username'],
            ':email' => $data['email'],
            ':password_hash' => password_hash(
                $data['password'],
                PASSWORD_DEFAULT
            ),
            ':role' => 'patient'
        ]);

        $userId = (int) $pdo->lastInsertId();

        // Create the associated patient profile.
        $patientStatement = $pdo->prepare(
            "INSERT INTO patients
                (user_id, full_name, gender, phone, email)
             VALUES
                (:user_id, :full_name, :gender, :phone, :email)"
        );

        $patientStatement->execute([
            ':user_id' => $userId,
            ':full_name' => $data['full_name'],
            ':gender' => $data['gender'],
            ':phone' => $data['phone'],
            ':email' => $data['email']
        ]);

        $pdo->commit();

        return $userId;

    } catch (Throwable $exception) {

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        throw $exception;
    }
}


// Authenticate an existing user.
function authenticateUser(
    PDO $pdo,
    string $identifier,
    string $password
): ?array {

    // The user can sign in using either username or email.
    $statement = $pdo->prepare(
        "SELECT
            user_id,
            username,
            email,
            password_hash,
            role,
            is_active
         FROM users
         WHERE username = :username
            OR email = :email
         LIMIT 1"
    );

    $statement->execute([
        ':username' => $identifier,
        ':email' => $identifier
    ]);

    $user = $statement->fetch();

    // Reject nonexistent or inactive accounts.
    if (!$user || (int) $user['is_active'] !== 1) {
        return null;
    }

    // Verify the submitted password.
    if (!password_verify($password, $user['password_hash'])) {
        return null;
    }

    // Upgrade password hash when the default algorithm changes.
    if (password_needs_rehash(
        $user['password_hash'],
        PASSWORD_DEFAULT
    )) {
        $newHash = password_hash(
            $password,
            PASSWORD_DEFAULT
        );

        $update = $pdo->prepare(
            "UPDATE users
             SET password_hash = :password_hash
             WHERE user_id = :user_id"
        );

        $update->execute([
            ':password_hash' => $newHash,
            ':user_id' => $user['user_id']
        ]);
    }

    // Prevent session fixation.
    session_regenerate_id(true);

    // Store safe user information in the session.
    $_SESSION['user'] = [
        'user_id' => (int) $user['user_id'],
        'username' => $user['username'],
        'email' => $user['email'],
        'role' => $user['role']
    ];

    return $_SESSION['user'];
}


// Log out the currently authenticated user.
function logoutUser(): void
{
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {

        $params = session_get_cookie_params();

        setcookie(session_name(), '', [
            'expires' => time() - 42000,
            'path' => $params['path'],
            'domain' => $params['domain'],
            'secure' => $params['secure'],
            'httponly' => $params['httponly'],
            'samesite' => $params['samesite'] ?? 'Lax'
        ]);
    }

    session_destroy();
}
