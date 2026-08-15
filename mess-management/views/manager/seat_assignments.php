<?php
require_once '../../config/db.php';
require_once '../../config/auth.php';
require_once '../../config/middleware.php';
require_once '../../controllers/seat_assign.php';
require_once '../../controllers/seat.php';
require_once '../../controllers/member.php';

Middleware::requireManager();

$user = Auth::getUser();
$message = '';

// Handle assign seat form submission FIRST (before fetching data)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['assign_seat'])) {
    $result = SeatAssignmentController::assignSeat($_POST);
    if ($result['success']) {
        // Sync seat availability after assignment
        SeatAssignmentController::syncSeatAvailability();
        header('Location: seat_assignments.php?msg=' . urlencode($result['message']));
        exit();
    } else {
        $message = 'Error: ' . $result['message'];
    }
}

// Handle end assignment
if (isset($_GET['end']) && isset($_GET['id'])) {
    $result = SeatAssignmentController::endAssignment((int)$_GET['id']);
    if ($result['success']) {
        // Sync seat availability after ending assignment
        SeatAssignmentController::syncSeatAvailability();
        header('Location: seat_assignments.php?msg=' . urlencode($result['message']));
        exit();
    } else {
        $message = 'Error: ' . $result['message'];
    }
}

// Handle update assignment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_assignment'])) {
    $result = SeatAssignmentController::updateAssignment((int)$_POST['assign_id'], $_POST);
    if ($result['success']) {
        // Sync seat availability after update
        SeatAssignmentController::syncSeatAvailability();
        header('Location: seat_assignments.php?msg=' . urlencode($result['message']));
        exit();
    } else {
        $message = 'Error: ' . $result['message'];
    }
}

if (isset($_GET['msg'])) {
    $message = $_GET['msg'];
}

// Sync seat availability to fix any inconsistencies
SeatAssignmentController::syncSeatAvailability();

$assignments = SeatAssignmentController::getAllAssignments();
// Fetch members without current seat and available seats for the assign modal
$membersWithoutSeat = MemberController::getMembersWithoutSeat();
$availableSeats = SeatController::getAvailableSeats();

// Store members and seats in arrays to avoid result set consumption issues
$membersArray = array();
if ($membersWithoutSeat && $membersWithoutSeat->num_rows > 0) {
    while($m = $membersWithoutSeat->fetch_assoc()) {
        $membersArray[] = $m;
    }
}

$seatsArray = array();
if ($availableSeats && $availableSeats->num_rows > 0) {
    while($s = $availableSeats->fetch_assoc()) {
        $seatsArray[] = $s;
    }
}

// Sync seat availability on page load to fix any inconsistencies
SeatAssignmentController::syncSeatAvailability();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Seat Assignments - Mess Management System</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
    <link rel="stylesheet" href="../../assets/css/layout.css">
    <link rel="stylesheet" href="../../assets/css/dashboard.css">
</head>
<body>
    <aside class="sidebar">
        <div class="sidebar-brand">Mess Manager</div>
        <ul class="sidebar-menu">
            <li class="sidebar-menu-item"><a href="dashboard.php" class="sidebar-menu-link">📊 Dashboard</a></li>
            <li class="sidebar-menu-item active"><a href="#" class="sidebar-menu-link">🏠 Rooms & Seats</a></li>
        </ul>
    </aside>

    <nav class="navbar">
        <button class="sidebar-toggle">☰</button>
        <div class="navbar-title">Seat Assignments</div>
        <div class="navbar-user">
                <div class="user-dropdown">
                <div class="user-name" data-dropdown-toggle="userDropdown">👤 <?php echo htmlspecialchars($user['name']); ?></div>
                <div class="dropdown-menu" id="userDropdown">
                    <a href="dashboard.php" class="dropdown-menu-item">Admin View</a>
                    <a href="../member/dashboard.php" class="dropdown-menu-item">Member View</a>
                    <a href="../../logout.php" class="dropdown-menu-item">Logout</a>
                </div>
            </div>
        </div>
    </nav>

    <main class="main-wrapper">
        <div class="main-content">
            <div class="page-header">
                <h1 class="page-title">Seat Assignments</h1>
                <div class="page-actions">
                    <button class="btn btn-primary" onclick="showModal('assignSeatModal')">+ Assign Seat</button>
                </div>
            </div>

            <?php if (!empty($message)): ?>
                <div class="alert alert-<?php echo strpos($message, 'Error') !== false ? 'danger' : 'success'; ?>">
                    <?php echo htmlspecialchars($message); ?>
                    <button class="alert-close">&times;</button>
                </div>
            <?php endif; ?>

            <div class="card">
                <div class="card-body">
                    <div class="table-filter">
                        <input type="text" class="table-search" data-table-search="assignmentsTable" placeholder="Search assignments...">
                    </div>

                    <div class="table-responsive">
                        <table id="assignmentsTable" class="table table-striped">
                            <thead>
                                <tr>
                                    <th>Member</th>
                                    <th>Room</th>
                                    <th>Seat</th>
                                    <th>From Date</th>
                                    <th>To Date</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($assignments && $assignments->num_rows > 0): ?>
                                    <?php 
                                        $today = date('Y-m-d');
                                        while($row = $assignments->fetch_assoc()): 
                                            $isActive = ($row['start_date'] <= $today && ($row['end_date'] == '0000-00-00' || $row['end_date'] >= $today));
                                    ?>
                                        <tr style="<?php echo $isActive ? '' : 'opacity: 0.6; background-color: #f9f9f9;'; ?>">
                                            <td><?php echo htmlspecialchars($row['name']); ?></td>
                                            <td>Room <?php echo htmlspecialchars($row['room_number']); ?></td>
                                            <td><?php echo $row['seat_number']; ?></td>
                                            <td><?php echo date('d-m-Y', strtotime($row['start_date'])); ?></td>
                                            <td>
                                                <?php if ($row['end_date'] == '0000-00-00'): ?>
                                                    <span class="status-badge active">Ongoing</span>
                                                <?php else: ?>
                                                    <?php echo date('d-m-Y', strtotime($row['end_date'])); ?>
                                                    <?php if (!$isActive): ?>
                                                        <span class="status-badge inactive" style="margin-left: 5px;">Ended</span>
                                                    <?php endif; ?>
                                                <?php endif; ?>
                                            </td>
                                            <td class="table-actions">
                                                <button onclick="editAssignment(<?php echo $row['assign_id']; ?>, '<?php echo htmlspecialchars($row['name'], ENT_QUOTES); ?>', <?php echo $row['seat_id']; ?>, '<?php echo $row['start_date']; ?>', '<?php echo $row['end_date'] == '0000-00-00' ? '' : $row['end_date']; ?>', '<?php echo htmlspecialchars($row['room_number']); ?>', '<?php echo $row['seat_number']; ?>')" class="btn btn-sm btn-primary">Edit</button>
                                                <?php if ($isActive): ?>
                                                    <a href="?end=1&id=<?php echo $row['assign_id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('End this seat assignment? The seat will become available.')">End</a>
                                                <?php else: ?>
                                                    <span class="text-muted" style="font-size: 12px;">Ended</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr><td colspan="6" style="text-align: center; padding: 20px;">No assignments found</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Edit Assignment Modal -->
    <div class="modal" id="editAssignmentModal">
        <div class="modal-dialog">
            <div class="modal-header">
                <h2 class="modal-title">Edit Seat Assignment</h2>
                <button class="modal-close" onclick="hideModal('editAssignmentModal')">&times;</button>
            </div>
            <div class="modal-body">
                <form id="editAssignmentForm" method="POST">
                    <input type="hidden" name="update_assignment" value="1">
                    <input type="hidden" name="assign_id" id="edit_assign_id">
                    <div class="form-group">
                        <label>Member</label>
                        <input type="text" id="edit_member_name" readonly style="background-color: #f5f5f5;">
                        <small>Member cannot be changed. Create a new assignment to change member.</small>
                    </div>
                    <div class="form-group">
                        <label>Seat *</label>
                        <select name="seat_id" id="edit_seat_id" required>
                            <option value="">Select Seat</option>
                            <?php 
                                // Get all seats for selection
                                $allSeats = SeatController::getAllSeats();
                                if ($allSeats && $allSeats->num_rows > 0): 
                                    while($s = $allSeats->fetch_assoc()): 
                            ?>
                                <option value="<?php echo $s['seat_id']; ?>">
                                    Room <?php echo htmlspecialchars($s['room_number']); ?> - Seat <?php echo htmlspecialchars($s['seat_number']); ?>
                                </option>
                            <?php 
                                    endwhile;
                                endif; 
                            ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Start Date *</label>
                        <input type="date" name="start_date" id="edit_start_date" required>
                    </div>
                    <div class="form-group">
                        <label>End Date (optional)</label>
                        <input type="date" name="end_date" id="edit_end_date">
                        <small>If left empty, assignment will be open-ended until you end it.</small>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" onclick="hideModal('editAssignmentModal')">Cancel</button>
                        <button type="submit" class="btn btn-success">Update</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Assign Seat Modal -->
    <div class="modal" id="assignSeatModal">
        <div class="modal-dialog">
            <div class="modal-header">
                <h2 class="modal-title">Assign Seat</h2>
                <button class="modal-close" onclick="hideModal('assignSeatModal')">&times;</button>
            </div>
            <div class="modal-body">
                <form id="seatAssignmentForm" method="POST" action="">
                    <input type="hidden" name="assign_seat" value="1">
                    <div class="form-group">
                        <label>Member *</label>
                        <select name="member_id" id="assign_member_id" required>
                            <option value="">Select Member</option>
                            <?php if (!empty($membersArray)): ?>
                                <?php 
                                    $today = date('Y-m-d');
                                    foreach($membersArray as $m): 
                                        // Check if member has active assignment
                                        $hasActiveCheck = query("SELECT 1 FROM Seat_Assignment WHERE member_id = " . $m['member_id'] . " 
                                                               AND start_date <= '$today' 
                                                               AND (end_date = '0000-00-00' OR end_date >= '$today') 
                                                               LIMIT 1");
                                        $hasActive = $hasActiveCheck && $hasActiveCheck->num_rows > 0;
                                        $disabled = $hasActive ? 'disabled' : '';
                                        $note = $hasActive ? ' (Has active assignment)' : '';
                                ?>
                                    <option value="<?php echo $m['member_id']; ?>" <?php echo $disabled; ?>>
                                        <?php echo htmlspecialchars($m['name']); ?> (ID: <?php echo $m['member_id']; ?>)<?php echo $note; ?>
                                    </option>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <option value="">No active members found</option>
                            <?php endif; ?>
                        </select>
                        <small>Members with active assignments are disabled. End their current assignment first.</small>
                    </div>
                    <div class="form-group">
                        <label>Seat *</label>
                        <select name="seat_id" id="assign_seat_id" required>
                            <option value="">Select Seat</option>
                            <?php if (!empty($seatsArray)): ?>
                                <?php foreach($seatsArray as $s): ?>
                                    <option value="<?php echo $s['seat_id']; ?>">Room <?php echo htmlspecialchars($s['room_number']); ?> - Seat <?php echo htmlspecialchars($s['seat_number']); ?></option>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <option value="">No available seats</option>
                            <?php endif; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Start Date *</label>
                        <input type="date" name="start_date" value="<?php echo date('Y-m-d'); ?>" required>
                    </div>
                    <div class="form-group">
                        <label>End Date (optional)</label>
                        <input type="date" name="end_date" value="">
                        <small>If left empty, assignment will be open-ended until you end it.</small>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" onclick="hideModal('assignSeatModal')">Cancel</button>
                        <button type="submit" class="btn btn-success">Assign</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="../../assets/js/main.js"></script>
    <script src="../../assets/js/form_validation.js"></script>
    <script src="../../assets/js/dashboard.js"></script>
    <script>
        function editAssignment(assignId, memberName, seatId, startDate, endDate, roomNumber, seatNumber) {
            document.getElementById('edit_assign_id').value = assignId;
            document.getElementById('edit_member_name').value = memberName;
            document.getElementById('edit_seat_id').value = seatId;
            document.getElementById('edit_start_date').value = startDate;
            document.getElementById('edit_end_date').value = endDate || '';
            showModal('editAssignmentModal');
        }
    </script>
</body>
</html>
