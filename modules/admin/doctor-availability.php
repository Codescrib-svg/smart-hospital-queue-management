
<?php
// ================================================
// ADMINISTRATOR DOCTOR SCHEDULE MANAGEMENT
// ================================================

if (!isset($user) || ($user['role'] ?? '') !== 'administrator') {
    http_response_code(403);
    exit('Access denied.');
}

$pdo = getDatabaseConnection();

$doctors = getAdminDoctorList($pdo);
$schedules = getAdminDoctorSchedules($pdo);

$editingSchedule = null;

if (isset($_GET['edit_schedule'])) {
    $editId = filter_var(
        $_GET['edit_schedule'],
        FILTER_VALIDATE_INT
    );

    if ($editId && $editId > 0) {
        $editingSchedule = getDoctorScheduleForAdmin(
            $pdo,
            (int) $editId
        );
    }
}

$selectedDoctorId = $editingSchedule['doctor_id']
    ?? ($_GET['doctor_id'] ?? '');

$selectedDate = $editingSchedule['available_date'] ?? '';
$selectedStart = $editingSchedule['start_time'] ?? '';
$selectedEnd = $editingSchedule['end_time'] ?? '';
$selectedStatus = $editingSchedule['status'] ?? 'available';
?>

<div class="container-fluid py-4">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold mb-1">Doctor Schedule Management</h2>
            <p class="text-muted mb-0">
                Create, update and manage doctor availability.
            </p>
        </div>

        <a href="index.php?page=dashboard"
           class="btn btn-outline-secondary">
            Back to Dashboard
        </a>
    </div>

    <!-- Schedule Form -->
    <div class="card shadow-sm mb-4">

        <div class="card-header bg-primary text-white">
            <h5 class="mb-0">
                <?= $editingSchedule
                    ? 'Edit Doctor Schedule'
                    : 'Create Doctor Schedule' ?>
            </h5>
        </div>

        <div class="card-body">

            <form method="POST" action="index.php">

                <input type="hidden" name="csrf_token"
                       value="<?= htmlspecialchars(csrf_token()) ?>">

                <input type="hidden" name="action"
                       value="<?= $editingSchedule
                           ? 'update_doctor_schedule'
                           : 'create_doctor_schedule' ?>">

                <?php if ($editingSchedule): ?>
                    <input type="hidden" name="schedule_id"
                           value="<?= (int) $editingSchedule['schedule_id'] ?>">
                <?php endif; ?>

                <div class="row g-3">

                    <div class="col-md-6">
                        <label class="form-label">Doctor</label>

                        <select name="doctor_id"
                                class="form-select"
                                required>

                            <option value="">Select doctor</option>

                            <?php foreach ($doctors as $doctor): ?>
                                <option
                                    value="<?= (int) $doctor['doctor_id'] ?>"
                                    <?= (string) $selectedDoctorId ===
                                        (string) $doctor['doctor_id']
                                        ? 'selected'
                                        : '' ?>>

                                    <?= htmlspecialchars($doctor['full_name']) ?>
                                    —
                                    <?= htmlspecialchars($doctor['specialization']) ?>

                                </option>
                            <?php endforeach; ?>

                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Available Date</label>

                        <input type="date"
                               name="available_date"
                               class="form-control"
                               value="<?= htmlspecialchars($selectedDate) ?>"
                               required>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Start Time</label>

                        <input type="time"
                               name="start_time"
                               class="form-control"
                               value="<?= htmlspecialchars($selectedStart) ?>"
                               required>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">End Time</label>

                        <input type="time"
                               name="end_time"
                               class="form-control"
                               value="<?= htmlspecialchars($selectedEnd) ?>"
                               required>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Schedule Status</label>

                        <select name="status" class="form-select" required>
                            <option value="available"
                                <?= $selectedStatus === 'available'
                                    ? 'selected'
                                    : '' ?>>
                                Available
                            </option>

                            <option value="unavailable"
                                <?= $selectedStatus === 'unavailable'
                                    ? 'selected'
                                    : '' ?>>
                                Unavailable
                            </option>
                        </select>
                    </div>

                </div>

                <div class="mt-4">

                    <button type="submit" class="btn btn-primary">
                        <?= $editingSchedule
                            ? 'Update Schedule'
                            : 'Create Schedule' ?>
                    </button>

                    <?php if ($editingSchedule): ?>
                        <a href="index.php?page=admin-doctor-schedules"
                           class="btn btn-outline-secondary ms-2">
                            Cancel Editing
                        </a>
                    <?php endif; ?>

                </div>

            </form>

        </div>
    </div>

    <!-- Doctor Availability -->
    <div class="card shadow-sm mb-4">

        <div class="card-header">
            <h5 class="mb-0">Doctor Availability Status</h5>
        </div>

        <div class="card-body table-responsive">

            <table class="table table-bordered table-hover align-middle">

                <thead class="table-light">
                    <tr>
                        <th>Doctor</th>
                        <th>Specialization</th>
                        <th>Phone</th>
                        <th>Availability</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (empty($doctors)): ?>
                        <tr>
                            <td colspan="5" class="text-center text-muted">
                                No doctor accounts found.
                            </td>
                        </tr>
                    <?php else: ?>

                        <?php foreach ($doctors as $doctor): ?>
                            <tr>
                                <td>
                                    <?= htmlspecialchars($doctor['full_name']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($doctor['specialization']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($doctor['phone'] ?? '—') ?>
                                </td>

                                <td>
                                    <?php if ((int) $doctor['is_available'] === 1): ?>
                                        <span class="badge bg-success">
                                            Available
                                        </span>
                                    <?php else: ?>
                                        <span class="badge bg-danger">
                                            Unavailable
                                        </span>
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <form method="POST"
                                          action="index.php"
                                          class="d-inline">

                                        <input type="hidden"
                                               name="csrf_token"
                                               value="<?= htmlspecialchars(csrf_token()) ?>">

                                        <input type="hidden"
                                               name="action"
                                               value="update_doctor_availability">

                                        <input type="hidden"
                                               name="doctor_id"
                                               value="<?= (int) $doctor['doctor_id'] ?>">

                                        <input type="hidden"
                                               name="is_available"
                                               value="<?= (int) $doctor['is_available'] === 1
                                                   ? '0'
                                                   : '1' ?>">

                                        <button type="submit"
                                                class="btn btn-sm <?= (int) $doctor['is_available'] === 1
                                                    ? 'btn-outline-danger'
                                                    : 'btn-outline-success' ?>">

                                            <?= (int) $doctor['is_available'] === 1
                                                ? 'Mark Unavailable'
                                                : 'Mark Available' ?>

                                        </button>

                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>

                    <?php endif; ?>

                </tbody>
            </table>

        </div>
    </div>

    <!-- Existing Schedules -->
    <div class="card shadow-sm">

        <div class="card-header">
            <h5 class="mb-0">Doctor Schedules</h5>
        </div>

        <div class="card-body table-responsive">

            <table class="table table-bordered table-hover align-middle">

                <thead class="table-light">
                    <tr>
                        <th>Doctor</th>
                        <th>Specialization</th>
                        <th>Date</th>
                        <th>Start Time</th>
                        <th>End Time</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (empty($schedules)): ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted">
                                No doctor schedules have been created.
                            </td>
                        </tr>
                    <?php else: ?>

                        <?php foreach ($schedules as $schedule): ?>
                            <tr>

                                <td>
                                    <?= htmlspecialchars($schedule['doctor_name']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($schedule['specialization']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($schedule['available_date']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars(substr($schedule['start_time'], 0, 5)) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars(substr($schedule['end_time'], 0, 5)) ?>
                                </td>

                                <td>
                                    <?php if ($schedule['status'] === 'available'): ?>
                                        <span class="badge bg-success">
                                            Available
                                        </span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">
                                            Unavailable
                                        </span>
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <a href="index.php?page=admin-doctor-schedules&amp;edit_schedule=<?= (int) $schedule['schedule_id'] ?>"
                                       class="btn btn-sm btn-outline-primary">
                                        Edit
                                    </a>

                                    <form method="POST"
                                          action="index.php"
                                          class="d-inline"
                                          onsubmit="return confirm('Delete this doctor schedule?');">

                                        <input type="hidden"
                                               name="csrf_token"
                                               value="<?= htmlspecialchars(csrf_token()) ?>">

                                        <input type="hidden"
                                               name="action"
                                               value="delete_doctor_schedule">

                                        <input type="hidden"
                                               name="schedule_id"
                                               value="<?= (int) $schedule['schedule_id'] ?>">

                                        <button type="submit"
                                                class="btn btn-sm btn-outline-danger">
                                            Delete
                                        </button>

                                    </form>
                                </td>

                            </tr>
                        <?php endforeach; ?>

                    <?php endif; ?>

                </tbody>
            </table>

        </div>
    </div>

</div>
