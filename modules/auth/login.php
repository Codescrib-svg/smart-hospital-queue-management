
<div class="auth-card">
    <div class="text-center mb-4">
        <div class="brand-icon">+</div>
        <h2>Welcome Back</h2>
        <p class="text-muted">
            Sign in to your hospital account.
        </p>
    </div>

    <form method="POST" action="index.php?page=login">

        <input type="hidden" name="action" value="login">

        <input type="hidden"
               name="csrf_token"
               value="<?= e(csrf_token()) ?>">

        <div class="mb-3">
            <label class="form-label">
                Username or Email
            </label>

            <input type="text"
                   name="identifier"
                   class="form-control"
                   placeholder="Enter username or email"
                   autocomplete="username"
                   required>
        </div>

        <div class="mb-4">
            <label class="form-label">Password</label>

            <input type="password"
                   name="password"
                   class="form-control"
                   placeholder="Enter your password"
                   autocomplete="current-password"
                   required>
        </div>

        <button type="submit"
                class="btn btn-primary w-100">
            Sign In
        </button>

    </form>

    <p class="text-center mt-4 mb-0">
        New patient?
        <a href="index.php?page=register">
            Create an account
        </a>
    </p>
</div>
