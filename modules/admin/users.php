
<?php

if (($user['role'] ?? '') !== 'administrator') {
    http_response_code(403);
    exit('Access denied.');
}

$pdo = getDatabaseConnection();

$search = trim($_GET['search'] ?? '');
$role = trim($_GET['role'] ?? '');

$users = getAdminUsers($pdo, $search, $role);

// Load a staff account when the administrator selects Edit.
$editRequested = isset($_GET['edit_user_id']);

$editUserId = $editRequested
    ? filter_var($_GET['edit_user_id'], FILTER_VALIDATE_INT)
    : null;

$editingAccount = (
    $editUserId !== false
    && $editUserId !== null
    && $editUserId > 0
)
    ? getStaffAccountForEditing($pdo, $editUserId)
    : null;

$editError = $editRequested && !$editingAccount;

?>

<section class="dashboard-section">

    <div class="card shadow-sm mb-4">
        <div class="card-header">
            <h4 class="mb-0">Create Staff Account</h4>
        </div>

        <div class="card-body">
            <form method="POST" action="index.php?page=admin-users">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>"
                >

                <input
                    type="hidden"
                    name="action"
                    value="create_staff_account"
                >

                <div class="row g-3">

                    <div class="col-md-6">
                        <label for="staff_username" class="form-label">
                            Username
                        </label>

                        <input
                            type="text"
                            class="form-control"
                            id="staff_username"
                            name="username"
                            maxlength="80"
                            required
                        >
                    </div>

                    <div class="col-md-6">
                        <label for="staff_email" class="form-label">
                            Email Address
                        </label>

                        <input
                            type="email"
                            class="form-control"
                            id="staff_email"
                            name="email"
                            maxlength="190"
                            required
                        >
                    </div>

                    <div class="col-md-6">
                        <label for="staff_password" class="form-label">
                            Initial Password
                        </label>

                        <input
                            type="password"
                            class="form-control"
                            id="staff_password"
                            name="password"
                            minlength="8"
                            autocomplete="new-password"
                            required
                        >
                        <small class="text-muted">
                            Minimum 8 characters.
                        </small>
                    </div>

                    <div class="col-md-6">
                        <label for="staff_role" class="form-label">
                            Staff Role
                        </label>

                        <select
                            class="form-select"
                            id="staff_role"
                            name="role"
                            required
                        >
                            <option value="">Select role</option>
                            <option value="doctor">Doctor</option>
                            <option value="receptionist">Receptionist</option>
                        </select>
                    </div>

                    <div id="doctor_fields" class="row g-3 mt-1" hidden>

                        <div class="col-md-6">
                            <label for="staff_full_name" class="form-label">
                                Doctor Full Name
                            </label>

                            <input
                                type="text"
                                class="form-control"
                                id="staff_full_name"
                                name="full_name"
                                maxlength="150"
                            >
                        </div>

                        <div class="col-md-6">
                            <label for="staff_specialization" class="form-label">
                                Specialization
                            </label>

                            <input
                                type="text"
                                class="form-control"
                                id="staff_specialization"
                                name="specialization"
                                maxlength="120"
                            >
                        </div>

                        <div class="col-md-6">
                            <label for="staff_phone" class="form-label">
                                Phone Number
                            </label>

                            <input
                                type="tel"
                                class="form-control"
                                id="staff_phone"
                                name="phone"
                                maxlength="25"
                            >
                        </div>

                    </div>

                    <div class="col-12">
                        <button
                            type="submit"
                            class="btn btn-primary"
                        >
                            Create Staff Account
                        </button>
                    </div>

                </div>
            </form>
        </div>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function () {
        const roleSelect = document.getElementById('staff_role');
        const doctorFields = document.getElementById('doctor_fields');

        const fullName = document.getElementById('staff_full_name');
        const specialization = document.getElementById('staff_specialization');

        function toggleDoctorFields() {
            const isDoctor = roleSelect.value === 'doctor';

            doctorFields.hidden = !isDoctor;

            fullName.required = isDoctor;
            specialization.required = isDoctor;
        }

        roleSelect.addEventListener('change', toggleDoctorFields);

        toggleDoctorFields();
    });
    </script>

    <?php if ($editError): ?>

        <div class="alert alert-warning">
            The selected account could not be found or is not an editable staff account.
        </div>

    <?php endif; ?>

    <?php if ($editingAccount): ?>

        <div class="card shadow-sm mb-4">

            <div class="card-header">
                <h4 class="mb-0">
                    Edit <?= e(ucfirst($editingAccount['role'])) ?> Account
                </h4>
            </div>

            <div class="card-body">

                <form method="POST" action="index.php?page=admin-users">

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= e(csrf_token()) ?>"
                    >

                    <input
                        type="hidden"
                        name="action"
                        value="update_staff_account"
                    >

                    <input
                        type="hidden"
                        name="user_id"
                        value="<?= e((string) $editingAccount['user_id']) ?>"
                    >

                    <div class="row g-3">

                        <div class="col-md-6">
                            <label for="edit_username" class="form-label">
                                Username
                            </label>

                            <input
                                type="text"
                                class="form-control"
                                id="edit_username"
                                name="username"
                                maxlength="80"
                                value="<?= e($editingAccount['username']) ?>"
                                required
                            >
                        </div>

                        <div class="col-md-6">
                            <label for="edit_email" class="form-label">
                                Email Address
                            </label>

                            <input
                                type="email"
                                class="form-control"
                                id="edit_email"
                                name="email"
                                maxlength="190"
                                value="<?= e($editingAccount['email'] ?? '') ?>"
                                required
                            >
                        </div>

                        <?php if ($editingAccount['role'] === 'doctor'): ?>

                            <div class="col-md-6">
                                <label for="edit_full_name" class="form-label">
                                    Doctor Full Name
                                </label>

                                <input
                                    type="text"
                                    class="form-control"
                                    id="edit_full_name"
                                    name="full_name"
                                    maxlength="150"
                                    value="<?= e($editingAccount['full_name'] ?? '') ?>"
                                    required
                                >
                            </div>

                            <div class="col-md-6">
                                <label for="edit_specialization" class="form-label">
                                    Specialization
                                </label>

                                <input
                                    type="text"
                                    class="form-control"
                                    id="edit_specialization"
                                    name="specialization"
                                    maxlength="120"
                                    value="<?= e($editingAccount['specialization'] ?? '') ?>"
                                    required
                                >
                            </div>

                            <div class="col-md-6">
                                <label for="edit_phone" class="form-label">
                                    Phone Number
                                </label>

                                <input
                                    type="tel"
                                    class="form-control"
                                    id="edit_phone"
                                    name="phone"
                                    maxlength="25"
                                    value="<?= e($editingAccount['phone'] ?? '') ?>"
                                >
                            </div>

                        <?php endif; ?>

                        <div class="col-12">

                            <button type="submit" class="btn btn-primary">
                                Save Changes
                            </button>

                            <a
                                href="index.php?page=admin-users"
                                class="btn btn-secondary"
                            >
                                Cancel
                            </a>

                        </div>

                    </div>

                </form>

            </div>

        </div>

    <?php endif; ?>

    <div class="section-header">
        <h2>User Management</h2>
        <p>View and manage registered hospital accounts.</p>
    </div>

    <form method="GET" action="index.php" class="filter-form">

        <input type="hidden" name="page" value="admin-users">

        <div class="form-group">
            <label for="search">Search username or email</label>

            <input
                type="text"
                id="search"
                name="search"
                value="<?= e($search) ?>"
                placeholder="Enter username or email"
            >
        </div>

        <div class="form-group">
            <label for="role">Filter by role</label>

            <select id="role" name="role">
                <option value="">All roles</option>

                <option value="patient"
                    <?= $role === 'patient' ? 'selected' : '' ?>>
                    Patient
                </option>

                <option value="doctor"
                    <?= $role === 'doctor' ? 'selected' : '' ?>>
                    Doctor
                </option>

                <option value="receptionist"
                    <?= $role === 'receptionist' ? 'selected' : '' ?>>
                    Receptionist
                </option>

                <option value="administrator"
                    <?= $role === 'administrator' ? 'selected' : '' ?>>
                    Administrator
                </option>
            </select>
        </div>

        <button type="submit" class="btn btn-primary">
            Search
        </button>

        <a href="index.php?page=admin-users" class="btn btn-secondary">
            Clear
        </a>

    </form>

    <div class="table-responsive">

        <table class="table">

            <thead>
                <tr>
                    <th>User ID</th>
                    <th>Username</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Account Status</th>
                    <th>Action</th>
                </tr>
            </thead>

            <tbody>

                <?php if (empty($users)): ?>

                    <tr>
                        <td colspan="6">
                            No user accounts found.
                        </td>
                    </tr>

                <?php else: ?>

                    <?php foreach ($users as $account): ?>

                        <tr>
                            <td>
                                <?= e((string) $account['user_id']) ?>
                            </td>

                            <td>
                                <?= e($account['username']) ?>
                            </td>

                            <td>
                                <?= e($account['email'] ?? 'Not provided') ?>
                            </td>

                            <td>
                                <?= e(ucfirst($account['role'])) ?>
                            </td>

                            <td>
                                <?php if ((int) $account['is_active'] === 1): ?>
                                    <span class="badge bg-success">
                                        Active
                                    </span>
                                <?php else: ?>
                                    <span class="badge bg-danger">
                                        Inactive
                                    </span>
                                <?php endif; ?>
                            </td>

                            <td>

                                <?php
                                $isCurrentUser =
                                    (int) $account['user_id']
                                    === (int) $user['user_id'];
                                ?>

                                <?php if ($isCurrentUser): ?>

                                    <span>Current account</span>

                                <?php else: ?>

                                    <?php if (in_array($account['role'], ['doctor', 'receptionist'], true)): ?>

                                        <a
                                            href="index.php?page=admin-users&edit_user_id=<?= e((string) $account['user_id']) ?>"
                                            class="btn btn-primary btn-sm mb-2"
                                        >
                                            Edit
                                        </a>

                                    <?php endif; ?>

                                    <form
                                        method="POST"
                                        action="index.php?page=admin-users"
                                    >

                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= e(csrf_token()) ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="action"
                                            value="update_user_status"
                                        >

                                        <input
                                            type="hidden"
                                            name="user_id"
                                            value="<?= e((string) $account['user_id']) ?>"
                                        >

                                        <?php if ((int) $account['is_active'] === 1): ?>

                                            <input
                                                type="hidden"
                                                name="is_active"
                                                value="0"
                                            >

                                            <button
                                                type="submit"
                                                class="btn btn-danger"
                                                onclick="return confirm('Deactivate this user account?');"
                                            >
                                                Deactivate
                                            </button>

                                        <?php else: ?>

                                            <input
                                                type="hidden"
                                                name="is_active"
                                                value="1"
                                            >

                                            <button
                                                type="submit"
                                                class="btn btn-success"
                                            >
                                                Activate
                                            </button>

                                        <?php endif; ?>

                                    </form>

                                <?php endif; ?>

                            </td>
                        </tr>

                    <?php endforeach; ?>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

    <p>
        Showing up to 100 accounts. Use the search and role filters
        to find specific users.
    </p>

</section>
