<?php
require_once '../../config/db.php';
require_once '../../config/auth.php';
require_once '../../config/middleware.php';
require_once '../../controllers/bill.php';
require_once '../../controllers/deposit.php';
require_once '../../controllers/meal.php';
require_once '../../controllers/expense.php';
require_once '../../controllers/cycle.php';

Middleware::requireLogin();

$user = Auth::getUser();
$memberId = $user['id'];
$bills = BillController::getBillsByMember($memberId);

// handle pay with balance action
$payMessage = '';
if (isset($_GET['pay_balance']) && isset($_GET['id'])) {
    global $conn;
    $billId = (int)$_GET['id'];
    // fetch bill
    $billRes = query("SELECT * FROM Bill WHERE bill_id = $billId AND member_id = $memberId");
    if (!$billRes) {
        $payMessage = 'Error: ' . ($conn->error ?? 'Failed to fetch bill');
    } else {
        $bill = $billRes->fetch_assoc();
        if (!$bill) {
            $payMessage = 'Bill not found';
        } else {
            $closing = (float)$bill['Closing_balance'];
            $needed = $closing < 0 ? -$closing : 0;

            // Calculate net balance: deposits minus total charges
            $totalDeposits = (float)DepositController::getTotalDepositsByMember($memberId);
            $totalChargesRes = query("SELECT SUM(total_meal_charge_) as total FROM Bill WHERE member_id = $memberId");
            if (!$totalChargesRes) {
                $payMessage = 'Error calculating charges: ' . ($conn->error ?? 'unknown');
            } else {
                $totalChargesRow = $totalChargesRes->fetch_assoc();
                $totalCharges = $totalChargesRow && $totalChargesRow['total'] ? (float)$totalChargesRow['total'] : 0;
                $netBalance = $totalDeposits - $totalCharges;

                if ($needed <= 0) {
                    // Bill already paid, but check if it needs to be marked as settled
                    if ($closing >= 0 && !$bill['is_settled_']) {
                        $updateSql = "UPDATE Bill SET is_settled_ = 1 WHERE bill_id = $billId";
                        $update = query($updateSql);
                        if ($update) {
                            $payMessage = 'Bill status updated to settled';
                            $bills = BillController::getBillsByMember($memberId);
                        } else {
                            $payMessage = 'Error updating bill status: ' . ($conn->error ?? 'unknown');
                        }
                    } else {
                        $payMessage = 'Bill already has no due amount';
                    }
                } elseif ($netBalance > 0 && $netBalance >= $needed) {
                    // create a negative deposit to consume balance and update bill
                    $today = escape(date('Y-m-d'));
                    $negAmount = -1 * $needed;
                    $paymentMethod = escape('Balance');
                    $insertSql = "INSERT INTO Deposit (date, amount, payment_method, member_id) VALUES ('$today', $negAmount, '$paymentMethod', $memberId)";
                    $insert = query($insertSql);
                    if ($insert) {
                        $newClosing = $closing + $needed; // should reach >=0
                        $isSettled = $newClosing >= 0 ? 1 : 0;
                        $updateSql = "UPDATE Bill SET Closing_balance = $newClosing, is_settled_ = $isSettled WHERE bill_id = $billId";
                        $update = query($updateSql);
                        if ($update) {
                            $payMessage = 'Payment applied from balance and bill settled (net balance: ' . number_format($netBalance,2) . ', needed: ' . number_format($needed,2) . ')';
                            // refresh bills so the page shows updated status
                            $bills = BillController::getBillsByMember($memberId);
                        } else {
                            $payMessage = 'Error updating bill: ' . ($conn->error ?? 'unknown');
                        }
                    } else {
                        $payMessage = 'Error applying payment: ' . ($conn->error ?? 'unknown');
                    }
                } else {
                    $payMessage = 'Insufficient balance. Net balance: ' . number_format($netBalance,2) . ', needed: ' . number_format($needed,2) . '. Please deposit more money.';
                }
            }
        }
    }
    // do not redirect; allow page to render and display $payMessage
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Bills - Mess Management System</title>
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
            <li class="sidebar-menu-item active"><a href="my_bills.php" class="sidebar-menu-link">📋 My Bills</a></li>
            <li class="sidebar-menu-item"><a href="my_deposits.php" class="sidebar-menu-link">💳 My Deposits</a></li>
        </ul>
    </aside>

    <nav class="navbar">
        <button class="sidebar-toggle">☰</button>
        <div class="navbar-title">My Bills</div>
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
                <h1 class="page-title">My Bills</h1>
            </div>

            <?php if (!empty($payMessage)): ?>
                <div class="alert alert-<?php echo strpos($payMessage, 'Error') !== false || strpos($payMessage, 'Insufficient') !== false ? 'danger' : 'success'; ?>">
                    <?php echo htmlspecialchars($payMessage); ?>
                    <button class="alert-close">&times;</button>
                </div>
            <?php endif; ?>

            <div class="card">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Meal Count</th>
                                    <th>Meal Rate</th>
                                    <th>Meal Cost</th>
                                    <th>Housing Cost</th>
                                    <th>Total Cost</th>
                                    <th>Balance</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($bills && $bills->num_rows > 0): ?>
                                    <?php while($row = $bills->fetch_assoc()): ?>
                                        <?php
                                            $cycle_id = $row['Cycle_id'];
                                            $meal_count = MealController::getTotalMealsByMemberInCycle($memberId, $cycle_id);
                                            $meal_rate = (float)$row['meal_rate'];
                                            $meal_cost = $meal_count * $meal_rate;
                                            $utilities = ExpenseController::getTotalExpensesByCategoryInCycle($cycle_id, 'Utilities');
                                            $active_members = CycleController::getActiveMembersCountForCycle($cycle_id);
                                            $housing_cost = $active_members > 0 ? ($utilities / $active_members) : 0;
                                            $total_cost = $meal_cost + $housing_cost;
                                        ?>
                                        <tr>
                                            <td><?php echo date('d-m-Y', strtotime($row['date'])); ?></td>
                                            <td><?php echo $meal_count; ?></td>
                                            <td>৳<?php echo number_format($meal_rate, 2); ?></td>
                                            <td>৳<?php echo number_format($meal_cost, 2); ?></td>
                                            <td>৳<?php echo number_format($housing_cost, 2); ?></td>
                                            <td>৳<?php echo number_format($total_cost, 2); ?></td>
                                            <td>৳<?php echo number_format($row['Closing_balance'], 2); ?></td>
                                            <td>
                                                <span class="status-badge <?php echo $row['is_settled_'] ? 'active' : 'pending'; ?>">
                                                    <?php echo $row['is_settled_'] ? 'Settled' : 'Pending'; ?>
                                                </span>
                                            </td>
                                            <td class="table-actions">
                                                <?php if (!$row['is_settled_']): ?>
                                                    <a href="?pay_balance=1&id=<?php echo $row['bill_id']; ?>" class="btn btn-sm btn-success" onclick="return confirm('Use your net balance to pay this bill?')">Pay with Balance</a>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr><td colspan="9" style="text-align: center; padding: 20px;">No bills found</td></tr>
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
