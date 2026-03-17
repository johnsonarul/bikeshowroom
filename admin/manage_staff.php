<?php
require_once '../includes/db.php';
require_once '../includes/functions.php';
checkRole(['admin']);

// Handle Form Submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add_staff'])) {
        $name = sanitize($conn, $_POST['name']);
        $username = sanitize($conn, $_POST['username']);
        $email = sanitize($conn, $_POST['email']);
        $phone = sanitize($conn, $_POST['phone']);
        $gender = sanitize($conn, $_POST['gender']);
        $dob = sanitize($conn, $_POST['dob']);
        $age = intval($_POST['age']);
        $address = sanitize($conn, $_POST['address']);
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $role = 'staff';
        
        $sql = "INSERT INTO users (name, username, email, phone, gender, dob, age, address, password, role) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
             die("Prepare failed: " . $conn->error);
        }
        $stmt->bind_param("ssssssisss", $name, $username, $email, $phone, $gender, $dob, $age, $address, $password, $role);
        
        try {
            if ($stmt->execute()) {
                setFlashMessage('success', 'Staff added successfully.');
            } else {
                throw new Exception($stmt->error);
            }
        } catch (Exception $e) {
             if (strpos($e->getMessage(), 'Duplicate entry') !== false) {
                setFlashMessage('error', 'Error: Username or Email already exists.');
            } else {
                setFlashMessage('error', 'Error adding staff: ' . $e->getMessage());
            }
        }
    } 
    elseif (isset($_POST['toggle_status'])) {
        $id = intval($_POST['user_id']);
        $status = $_POST['status'] == 'active' ? 'inactive' : 'active';
        $conn->query("UPDATE users SET status='$status' WHERE user_id=$id");
        setFlashMessage('success', 'Staff status updated.');
    }
    elseif (isset($_POST['delete_staff'])) {
        $id = intval($_POST['user_id']);
        $conn->query("DELETE FROM users WHERE user_id=$id");
        setFlashMessage('success', 'Staff deleted successfully.');
    }
    redirect('manage_staff.php');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Staff - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body>

<div class="container-fluid">
    <div class="row">
        <?php include 'includes/sidebar.php'; ?>

        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2 class="fw-bold text-dark mb-0">Staff Management</h2>
                <button class="btn btn-primary btn-lg rounded-pill px-4 shadow-sm" data-bs-toggle="modal" data-bs-target="#addStaffModal">
                    <i class="fas fa-plus-circle me-2"></i> Add New Staff
                </button>
            </div>
            
            <?php if(function_exists('displayFlashMessage')) displayFlashMessage(); ?>

            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>ID</th>
                                    <th>Info</th>
                                    <th>Contact</th>
                                    <th>Role Data</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $res = $conn->query("SELECT * FROM users WHERE role = 'staff' ORDER BY created_at DESC");
                                if ($res->num_rows > 0):
                                    while($row = $res->fetch_assoc()):
                                ?>
                                <tr>
                                    <td>#<?php echo $row['user_id']; ?></td>
                                    <td>
                                        <div class="fw-bold"><?php echo htmlspecialchars($row['name']); ?></div>
                                        <div class="small text-muted">
                                            <?php echo ($row['gender'] ? htmlspecialchars($row['gender']) : '-'); ?>, 
                                            <?php echo ($row['age'] ? $row['age'] . ' yrs' : '-'); ?>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="small"><i class="fas fa-envelope text-primary me-2" style="width:15px"></i><?php echo htmlspecialchars($row['email']); ?></div>
                                        <div class="small"><i class="fas fa-phone text-success me-2" style="width:15px"></i><?php echo htmlspecialchars($row['phone']); ?></div>
                                    </td>
                                    <td>
                                        <div class="small">User: <span class="badge bg-light text-dark font-monospace"><?php echo htmlspecialchars($row['username'] ?? 'N/A'); ?></span></div>
                                        <div class="small text-muted mt-1">Joined: <?php echo date('d M Y', strtotime($row['created_at'])); ?></div>
                                    </td>
                                    <td>
                                        <span class="badge bg-<?php echo $row['status'] == 'active' ? 'success' : 'secondary'; ?> rounded-pill px-3">
                                            <?php echo ucfirst($row['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="btn-group shadow-sm rounded">
                                            <form method="POST" class="d-inline" onsubmit="return confirm('Change status for this staff member?');">
                                                <input type="hidden" name="user_id" value="<?php echo $row['user_id']; ?>">
                                                <input type="hidden" name="status" value="<?php echo $row['status']; ?>">
                                                <input type="hidden" name="toggle_status" value="1">
                                                <button type="submit" class="btn btn-sm btn-white text-warning border" title="Toggle Active/Inactive">
                                                    <i class="fas fa-power-off"></i>
                                                </button>
                                            </form>
                                            <form method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this staff member?');">
                                                <input type="hidden" name="user_id" value="<?php echo $row['user_id']; ?>">
                                                <input type="hidden" name="delete_staff" value="1">
                                                <button type="submit" class="btn btn-sm btn-white text-danger border" title="Delete Staff"><i class="fas fa-trash-alt"></i></button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>

                                <?php endwhile; else: ?>
                                    <tr><td colspan="6" class="text-center">No staff found.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<!-- Add Staff Modal -->
<div class="modal fade" id="addStaffModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <form method="POST" class="modal-content border-0 shadow-lg" style="background-color: #ffffff !important;">
            <input type="hidden" name="add_staff" value="1">
            <div class="modal-header border-bottom-0 pt-4 px-4" style="background-color: #ffffff !important;">
                <h5 class="modal-title fw-bold text-dark">Add New Staff Account</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body px-4 pb-4" style="background-color: #ffffff !important;">
                <div class="row g-3">
                    <div class="col-md-6 mt-0">
                        <label class="form-label small fw-bold text-muted text-uppercase">Full Name</label>
                        <input type="text" name="name" class="form-control form-control-lg bg-light border-0" required placeholder="Ex: John Doe">
                    </div>
                    <div class="col-md-6 mt-0">
                        <label class="form-label small fw-bold text-muted text-uppercase">Username</label>
                        <input type="text" name="username" class="form-control form-control-lg bg-light border-0" required placeholder="Choose a username">
                    </div>
                    <div class="col-md-6 mt-3">
                        <label class="form-label small fw-bold text-muted text-uppercase">Email Address</label>
                        <input type="email" name="email" class="form-control form-control-lg bg-light border-0" required placeholder="staff@example.com">
                    </div>
                    <div class="col-md-6 mt-3">
                        <label class="form-label small fw-bold text-muted text-uppercase">Phone Number</label>
                        <input type="text" name="phone" class="form-control form-control-lg bg-light border-0" required placeholder="+91 00000 00000">
                    </div>
                    <div class="col-md-4 mt-3">
                        <label class="form-label small fw-bold text-muted text-uppercase">Gender</label>
                        <select name="gender" class="form-select form-select-lg bg-light border-0">
                            <option value="Male">Male</option>
                            <option value="Female">Female</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                    <div class="col-md-4 mt-3">
                        <label class="form-label small fw-bold text-muted text-uppercase">Date of Birth</label>
                        <input type="date" name="dob" class="form-control form-control-lg bg-light border-0">
                    </div>
                    <div class="col-md-4 mt-3">
                        <label class="form-label small fw-bold text-muted text-uppercase">Age</label>
                        <input type="number" name="age" class="form-control form-control-lg bg-light border-0" placeholder="Years">
                    </div>
                    <div class="col-12 mt-3">
                        <label class="form-label small fw-bold text-muted text-uppercase">Residential Address</label>
                        <textarea name="address" class="form-control bg-light border-0" rows="2" placeholder="Complete address details..."></textarea>
                    </div>
                    <div class="col-12 mt-3">
                        <label class="form-label small fw-bold text-muted text-uppercase">Initial Password</label>
                        <input type="password" name="password" class="form-control form-control-lg bg-light border-0" required minlength="6" placeholder="Set a temporary password">
                    </div>
                </div>
            </div>
            <div class="modal-footer border-top-0 px-4 pb-4" style="background-color: #ffffff !important;">
                <button type="button" class="btn btn-light px-4" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary px-5 fw-bold shadow-sm">Save Staff</button>
            </div>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
