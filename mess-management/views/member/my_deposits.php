<?php
require_once '../../config/db.php';
require_once '../../config/auth.php';
require_once '../../config/middleware.php';
require_once '../../controllers/deposit.php';

Middleware::requireLogin();

$user = Auth::getUser();
$memberId = $user['id'];
$deposits = DepositController::getDepositsByMember($memberId);
$totalDeposits = DepositController::getTotalDepositsByMember($memberId);
// compute total charges and net balance to show available balance
$totalChargesRes = query("SELECT SUM(total_meal_charge_) as total FROM Bill WHERE member_id = $memberId");
$totalChargesRow = $totalChargesRes ? $totalChargesRes->fetch_assoc() : null;
$totalCharges = $totalChargesRow && $totalChargesRow['total'] ? $totalChargesRow['total'] : 0;
$netBalance = $totalDeposits - $totalCharges;
// Handle member self-deposit
$depositError = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_deposit'])) {
    // ensure the deposit is recorded against the logged in member
    $_POST['member_id'] = $memberId;
    $result = DepositController::addDeposit($_POST);
    if ($result['success']) {
        header('Location: my_deposits.php');
        exit();
    } else {
        $depositError = $result['message'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Deposits - Mess Management System</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
    <link rel="stylesheet" href="../../assets/css/layout.css">
    <link rel="stylesheet" href="../../assets/css/dashboard.css">
</head>
<body>
    <aside class="sidebar">
        <div class="sidebar-brand">My Mess</div>
        <ul class="sidebar-menu">
            <li class="sidebar-menu-item"><a href="dashboard.php" class="sidebar-menu-link">📊 Dashboard</a></li>
            <li class="sidebar-menu-item"><a href="my_meals.php" class="sidebar-menu-link">🍽️ My Meals</a></li>
            <li class="sidebar-menu-item"><a href="my_bills.php" class="sidebar-menu-link">📋 My Bills</a></li>
            <li class="sidebar-menu-item active"><a href="my_deposits.php" class="sidebar-menu-link">💳 My Deposits</a></li>
        </ul>
    </aside>

    <nav class="navbar">
        <button class="sidebar-toggle">☰</button>
        <div class="navbar-title">My Deposits</div>
        <div class="navbar-user">
            <div class="user-dropdown">
                <div class="user-name" data-dropdown-toggle="userDropdown">👤 <?php echo htmlspecialchars($user['name']); ?></div>
                <div class="dropdown-menu" id="userDropdown">
                    <?php if ($user['role_name'] === 'Manager'): ?>
                        <a href="../manager/dashboard.php" class="dropdown-menu-item">Admin Panel</a>
                    <?php elseif ($user['role_name'] === 'Assistant Manager'): ?>
                        <a href="../assistant_manager/dashboard.php" class="dropdown-menu-item">Admin Panel</a>
                    <?php endif; ?>
                    <a href="../../logout.php" class="dropdown-menu-item">Logout</a>
                </div>
            </div>
        </div>
    </nav>

    <main class="main-wrapper">
        <div class="main-content">
            <div class="page-header">
                <h1 class="page-title">My Deposits</h1>
            </div>

            <div class="card" style="margin-bottom: 20px;">
                <div class="card-header">
                    <h3>Total Deposited</h3>
                </div>
                <div class="card-body">
                    <?php if ($depositError): ?>
                        <div class="alert alert-danger">
                            <?php echo htmlspecialchars($depositError); ?>
                        </div>
                    <?php endif; ?>

                    <form method="POST" id="memberDepositForm" style="margin-bottom:16px; display:flex; gap:12px; align-items:end; flex-wrap:wrap;">
                        <input type="hidden" name="add_deposit" value="1">
                        <div style="flex:1; min-width:150px;">
                            <label>Date</label>
                            <input type="date" name="date" value="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                        <div style="flex:1; min-width:150px;">
                            <label>Amount (৳)</label>
                            <input type="number" step="0.01" name="amount" required>
                        </div>
                        <div style="flex:1; min-width:160px;">
                            <label>Payment Method</label>
                            <select name="payment_method" required>
                                    <option value="Cash">Cash</option>
                                    <option value="Bkash">Bkash</option>
                                    <option value="Nagad">Nagad</option>
                                    <option value="Card">Card</option>
                                </select>
                        </div>
                        <div>
                            <button type="submit" class="btn btn-primary">Pay / Deposit</button>
                        </div>
                    </form>

                    <div style="display:flex; gap:24px; align-items:center; flex-wrap:wrap;">
                        <div style="font-size: 28px; font-weight: 700; color: #2c3e50;">Total Deposited: ৳<?php echo number_format($totalDeposits, 2); ?></div>
                        <div style="font-size: 20px; font-weight: 600; color: #16a085;">Net Balance: ৳<?php echo number_format($netBalance, 2); ?></div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h3>All Deposits</h3>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Amount</th>
                                    <th>Payment Method</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($deposits && $deposits->num_rows > 0): ?>
                                    <?php while($row = $deposits->fetch_assoc()): ?>
                                        <tr>
                                            <td><?php echo date('d-m-Y', strtotime($row['date'])); ?></td>
                                            <td>৳<?php echo number_format($row['amount'], 2); ?></td>
                                            <td><?php echo htmlspecialchars($row['payment_method']); ?></td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr><td colspan="3" style="text-align: center; padding: 20px;">No deposits found</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script src="../../assets/js/main.js"></script>
    <script src="../../assets/js/dashboard.js"></script>
</body>
</html>
