<?php
require_once '../../config/db.php';
require_once '../../config/auth.php';
require_once '../../config/middleware.php';
require_once '../../controllers/bill.php';
require_once '../../controllers/cycle.php';
require_once '../../controllers/member.php';
require_once '../../controllers/meal.php';

Middleware::requireManager();

$user = Auth::getUser();
$bills = BillController::getAllBills();
$cycles = CycleController::getAllCycles();
$message = '';

// Handle bill generation (run before single-create to allow modal to submit generate flag)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['generate_bills'])) {
    $cycle_id = $_POST['cycle_id'];
    $result = BillController::generateBills($cycle_id);
    $message = $result['success'] ? $result['message'] : 'Error: ' . $result['message'];
    if ($result['success']) {
        header("Location: bills.php");
        exit();
    }
}

// Handle manual bill creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_bill'])) {
    $result = BillController::createBill($_POST);
    $message = $result['success'] ? $result['message'] : 'Error: ' . $result['message'];
    if ($result['success']) {
        header('Location: bills.php');
        exit();
    }
}

// Handle mark as settled
if (isset($_GET['settle']) && isset($_GET['id'])) {
    $result = BillController::markSettled($_GET['id']);
    $message = $result['success'] ? $result['message'] : 'Error: ' . $result['message'];
    header("Location: bills.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bills - Mess Management System</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
    <link rel="stylesheet" href="../../assets/css/layout.css">
    <link rel="stylesheet" href="../../assets/css/dashboard.css">
</head>
<body>
    <aside class="sidebar">
        <div class="sidebar-brand">Mess Manager</div>
        <ul class="sidebar-menu">
            <li class="sidebar-menu-item"><a href="dashboard.php" class="sidebar-menu-link">📊 Dashboard</a></li>
            <li class="sidebar-menu-item"><a href="members.php" class="sidebar-menu-link">👥 Members</a></li>
            <li class="sidebar-menu-item"><a href="meals.php" class="sidebar-menu-link">🍽️ Meals</a></li>
            <li class="sidebar-menu-item"><a href="expenses.php" class="sidebar-menu-link">💰 Expenses</a></li>
            <li class="sidebar-menu-item active"><a href="#" class="sidebar-menu-link">📋 Bills</a></li>
            <li class="sidebar-menu-item"><a href="deposits.php" class="sidebar-menu-link">💳 Deposits</a></li>
            <li class="sidebar-menu-item"><a href="rooms.php" class="sidebar-menu-link">🏠 Rooms</a></li>
            <li class="sidebar-menu-item"><a href="seat_assignments.php" class="sidebar-menu-link">🪑 Seat Assignments</a></li>
            <li class="sidebar-menu-item"><a href="cycles.php" class="sidebar-menu-link">🔄 Cycles</a></li>
        </ul>
    </aside>

    <nav class="navbar">
        <button class="sidebar-toggle">☰</button>
        <div class="navbar-title">Bills</div>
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
            <?php if ($message): ?>
                <div class="alert alert-<?php echo strpos($message, 'Error') !== false ? 'danger' : 'success'; ?>">
                    <span><?php echo htmlspecialchars($message); ?></span>
                    <button class="alert-close">&times;</button>
                </div>
            <?php endif; ?>

            <div class="page-header">
                <h1 class="page-title">Bills Management</h1>
                <div class="page-actions">
                    <button class="btn btn-primary" onclick="showModal('createBillModal')">Generate Bills</button>
                </div>
            </div>

            <div class="card">
                <div class="card-body">
                    <div class="table-filter">
                        <input type="text" class="table-search" data-table-search="billsTable" placeholder="Search bills...">
                    </div>

                    <div class="table-responsive">
                        <table id="billsTable" class="table table-striped">
                            <thead>
                                <tr>
                                    <th>Member</th>
                                    <th>Meal Charge</th>
                                    <th>Balance</th>
                                    <th>Status</th>
                                    <th>Date</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($bills && $bills->num_rows > 0): ?>
                                    <?php while($row = $bills->fetch_assoc()): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($row['name']); ?></td>
                                            <td>৳<?php echo number_format($row['total_meal_charge_'], 2); ?></td>
                                            <td>৳<?php echo number_format($row['Closing_balance'], 2); ?></td>
                                            <td>
                                                <span class="status-badge <?php echo $row['is_settled_'] ? 'active' : 'pending'; ?>">
                                                    <?php echo $row['is_settled_'] ? 'Settled' : 'Pending'; ?>
                                                </span>
                                            </td>
                                            <td><?php echo date('d-m-Y', strtotime($row['date'])); ?></td>
                                            <td class="table-actions">
                                                <?php if (!$row['is_settled_']): ?>
                                                    <a href="?settle=1&id=<?php echo $row['bill_id']; ?>" class="btn btn-sm btn-success" onclick="return confirm('Mark this bill as settled?')">Mark Settled</a>
                                                <?php else: ?>
                                                    <span class="text-muted">Settled</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr><td colspan="6" style="text-align: center; padding: 20px;">No bills found. Generate bills for a cycle to get started.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Generate Bills Modal -->
    <div class="modal" id="generateBillsModal">
        <div class="modal-dialog">
            <div class="modal-header">
                <h2 class="modal-title">Generate Bills</h2>
                <button class="modal-close" onclick="hideModal('generateBillsModal')">&times;</button>
            </div>
            <div class="modal-body">
                <form method="POST">
                    <input type="hidden" name="generate_bills" value="1">
                    <div class="form-group">
                        <label>Select Cycle *</label>
                        <select name="cycle_id" required>
                            <?php 
                            $cycles->data_seek(0);
                            while($cycle = $cycles->fetch_assoc()): 
                            ?>
                                <option value="<?php echo $cycle['Cycle_id']; ?>">
                                    Cycle <?php echo $cycle['Cycle_id']; ?> (<?php echo date('d-m-Y', strtotime($cycle['start_date'])); ?> to <?php echo date('d-m-Y', strtotime($cycle['end_date'])); ?>)
                                </option>
                            <?php endwhile; ?>
                        </select>
                        <small>Bills will be generated for all active members in the selected cycle.</small>
                    </div>
                    <div class="form-group">
                        <label>Calculated Meal Rate</label>
                        <input type="text" id="calculated_meal_rate" readonly>
                    </div>
                    <div class="form-group">
                        <label>Housing Cost per Member</label>
                        <input type="text" id="calculated_housing_cost" readonly>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" onclick="hideModal('generateBillsModal')">Cancel</button>
                        <button type="submit" class="btn btn-primary">Generate Bills</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Create Bill Modal -->
    <div class="modal" id="createBillModal">
        <div class="modal-dialog">
            <div class="modal-header">
                <h2 class="modal-title">Create Bill</h2>
                <button class="modal-close" onclick="hideModal('createBillModal')">&times;</button>
            </div>
            <div class="modal-body">
                <form id="createBillForm" method="POST" onsubmit="return submitCreateBill(event)">
                    <input type="hidden" name="create_bill" value="1">
                        <div class="form-group">
                            <label><input type="checkbox" id="generate_for_cycle" name="generate_for_cycle"> Generate bills for selected cycle (all active members)</label>
                        </div>
                    <div class="form-group">
                        <label>Member *</label>
                        <select name="member_id" id="bill_member" required>
                            <option value="">Select Member</option>
                            <?php $members = MemberController::getAllMembers();
                            if ($members) { $members->data_seek(0); while($m = $members->fetch_assoc()): ?>
                                <option value="<?php echo $m['member_id']; ?>"><?php echo htmlspecialchars($m['name']); ?></option>
                            <?php endwhile; } ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Cycle (optional)</label>
                        <select name="cycle_id" id="bill_cycle">
                            <option value="">All cycles</option>
                            <?php $cycles->data_seek(0); while($c = $cycles->fetch_assoc()): ?>
                                <option value="<?php echo $c['Cycle_id']; ?>"><?php echo date('d-m-Y', strtotime($c['start_date'])); ?> - <?php echo date('d-m-Y', strtotime($c['end_date'])); ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Meal Rate *</label>
                        <input type="number" step="0.01" name="meal_rate" id="meal_rate" required>
                    </div>
                    <div class="form-group">
                        <label>Member Meal Count</label>
                        <input type="text" id="member_meal_count" readonly>
                    </div>
                    <div class="form-group">
                        <label>Calculated Charge</label>
                        <input type="text" id="calculated_charge" readonly>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" onclick="hideModal('createBillModal')">Cancel</button>
                        <button type="submit" class="btn btn-primary">Create / Generate</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="../../assets/js/main.js"></script>
    <script src="../../assets/js/dashboard.js"></script>
    <script>
        // Auto-fill meal rate and housing cost when a cycle is selected in Generate Bills modal
        (function(){
            const cycleSelect = document.querySelector('select[name="cycle_id"]');
            const rateInput = document.getElementById('calculated_meal_rate');
            const housingInput = document.getElementById('calculated_housing_cost');

            if (cycleSelect) {
                cycleSelect.addEventListener('change', async function(){
                    const cycleId = this.value;
                    if (!cycleId) {
                        rateInput.value = '';
                        housingInput.value = '';
                        return;
                    }
                    try {
                        const res = await fetch('../../controllers/api.php?action=get_cycle_calc&cycle_id=' + encodeURIComponent(cycleId));
                        const data = await res.json();
                        if (data.success) {
                            rateInput.value = data.meal_rate ? '৳' + parseFloat(data.meal_rate).toFixed(2) : '৳0.00';
                            housingInput.value = data.housing_cost ? '৳' + parseFloat(data.housing_cost).toFixed(2) : '৳0.00';
                        }
                    } catch (err) {
                        console.error(err);
                    }
                });
            }
        })();
        // Page-specific JS: auto-calc meal charge when member/cycle/meal rate changes
        async function updateMealInfo() {
            const member = document.getElementById('bill_member').value;
            const cycle = document.getElementById('bill_cycle').value;
            const rate = parseFloat(document.getElementById('meal_rate').value || 0);
            if (!member) {
                document.getElementById('member_meal_count').value = '';
                document.getElementById('calculated_charge').value = '';
                return;
            }
            try {
                const params = new URLSearchParams();
                params.set('action', 'get_meal_count');
                params.set('member_id', member);
                if (cycle) params.set('cycle_id', cycle);
                    const res = await fetch('../../controllers/api.php?' + params.toString());
                    const data = await res.json();
                    if (data.success) {
                        const count = data.meal_count || 0;
                        document.getElementById('member_meal_count').value = count;
                        // fetch cycle calc for housing cost when a cycle is selected
                        let housing = 0;
                        if (cycle) {
                            try {
                                const r2 = await fetch('../../controllers/api.php?action=get_cycle_calc&cycle_id=' + encodeURIComponent(cycle));
                                const d2 = await r2.json();
                                if (d2.success) {
                                    housing = parseFloat(d2.housing_cost) || 0;
                                    // also auto-fill meal_rate if empty
                                    if (!document.getElementById('meal_rate').value) {
                                        document.getElementById('meal_rate').value = parseFloat(d2.meal_rate || 0).toFixed(2);
                                    }
                                }
                            } catch (err) {
                                console.error(err);
                            }
                        }

                        const mealRate = parseFloat(document.getElementById('meal_rate').value || 0);
                        const mealCost = mealRate * count;
                        const total = (mealCost + housing).toFixed(2);
                        document.getElementById('calculated_charge').value = '৳' + total;
                    }
            } catch (err) {
                console.error(err);
            }
        }

        document.getElementById('bill_member').addEventListener('change', updateMealInfo);
        document.getElementById('bill_cycle').addEventListener('change', updateMealInfo);
        document.getElementById('meal_rate').addEventListener('input', updateMealInfo);

        async function submitCreateBill(e) {
            e.preventDefault();
            const form = document.getElementById('createBillForm');
            // If generate checkbox is checked and a cycle is selected, submit as generate_bills
            const gen = document.getElementById('generate_for_cycle');
            const cycle = document.getElementById('bill_cycle').value;
            if (gen && gen.checked && cycle) {
                // create a hidden input to signal generate
                let inp = document.createElement('input');
                inp.type = 'hidden'; inp.name = 'generate_bills'; inp.value = '1';
                form.appendChild(inp);
                // ensure cycle_id is present
                form.submit();
                return false;
            }

            // otherwise submit as single bill create
            form.submit();
            return false;
        }
    </script>
</body>
</html>
