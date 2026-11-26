
<div class="auth-card">
    <div class="text-center mb-4">
        <div class="brand-icon">+</div>
        <h2>Create Patient Account</h2>
        <p class="text-muted">Register to access hospital services.</p>
    </div>

    <form method="POST" action="index.php?page=register">

        <input type="hidden" name="action" value="register">

        <input type="hidden"
               name="csrf_token"
               value="<?= e(csrf_token()) ?>">

        <div class="mb-3">
            <label class="form-label">Full Name</label>
            <input type="text"
                   name="full_name"
                   class="form-control"
                   maxlength="150"
                   placeholder="Enter your full name"
                   required>
        </div>

        <div class="mb-3">
            <label class="form-label">Username</label>
            <input type="text"
                   name="username"
                   class="form-control"
                   minlength="3"
                   maxlength="80"
                   placeholder="Choose a username"
                   autocomplete="username"
                   required>
        </div>

        <div class="mb-3">
            <label class="form-label">Email Address</label>
            <input type="email"
                   name="email"
                   class="form-control"
                   maxlength="190"
                   placeholder="example@email.com"
                   autocomplete="email"
                   required>
        </div>

        <div class="mb-3">
            <label class="form-label">Phone Number</label>
            <input type="tel"
                   name="phone"
                   class="form-control"
                   maxlength="25"
                   placeholder="Enter phone number"
                   required>
        </div>

        <div class="mb-3">
            <label class="form-label">Gender</label>

            <select name="gender"
                    class="form-select"
                    required>

                <option value="">Select gender</option>
                <option value="Male">Male</option>
                <option value="Female">Female</option>
                <option value="Other">Other</option>
                <option value="Prefer not to say">
                    Prefer not to say
                </option>

            </select>
        </div>

        <div class="mb-3">
            <label class="form-label">Password</label>
            <input type="password"
                   name="password"
                   class="form-control"
                   minlength="10"
                   autocomplete="new-password"
                   placeholder="At least 10 characters"
                   required>
        </div>

        <div class="mb-4">
            <label class="form-label">Confirm Password</label>
            <input type="password"
                   name="confirm_password"
                   class="form-control"
                   minlength="10"
                   autocomplete="new-password"
                   placeholder="Repeat your password"
                   required>
        </div>

        <button type="submit"
                class="btn btn-primary w-100">
            Create Account
        </button>

    </form>

    <p class="text-center mt-4 mb-0">
        Already registered?
        <a href="index.php?page=login">Sign in</a>
    </p>
</div>
