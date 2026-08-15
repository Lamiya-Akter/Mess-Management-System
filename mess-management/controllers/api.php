<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/meal.php';
require_once __DIR__ . '/deposit.php';
require_once __DIR__ . '/expense.php';
require_once __DIR__ . '/cycle.php';

header('Content-Type: application/json');

$action = isset($_GET['action']) ? $_GET['action'] : '';

if ($action === 'get_meal_count') {
    $member_id = isset($_GET['member_id']) ? (int)$_GET['member_id'] : 0;
    $cycle_id = isset($_GET['cycle_id']) && $_GET['cycle_id'] !== '' ? (int)$_GET['cycle_id'] : null;
    if (!$member_id) {
        echo json_encode(['success' => false, 'message' => 'member_id required']);
        exit();
    }
    if ($cycle_id) {
        $count = MealController::getTotalMealsByMemberInCycle($member_id, $cycle_id);
    } else {
        $res = query("SELECT SUM(meal_count) as total FROM Meal WHERE member_id = $member_id");
        $row = $res ? $res->fetch_assoc() : null;
        $count = $row && $row['total'] ? $row['total'] : 0;
    }
    echo json_encode(['success' => true, 'meal_count' => (int)$count]);
    exit();
}

if ($action === 'get_member_deposits') {
    $member_id = isset($_GET['member_id']) ? (int)$_GET['member_id'] : 0;
    if (!$member_id) {
        echo json_encode(['success' => false, 'message' => 'member_id required']);
        exit();
    }
    $total = DepositController::getTotalDepositsByMember($member_id);
    echo json_encode(['success' => true, 'total_deposits' => (float)$total]);
    exit();
}

if ($action === 'get_cycle_calc') {
    $cycle_id = isset($_GET['cycle_id']) ? (int)$_GET['cycle_id'] : 0;
    if (!$cycle_id) {
        echo json_encode(['success' => false, 'message' => 'cycle_id required']);
        exit();
    }
    $total_expenses = ExpenseController::getTotalExpensesByCycle($cycle_id);
    $utilities = ExpenseController::getTotalExpensesByCategoryInCycle($cycle_id, 'Utilities');
    $total_meals = MealController::getTotalMealsByCycle($cycle_id);
    $active_members = CycleController::getActiveMembersCountForCycle($cycle_id);

    $meal_rate = $total_meals > 0 ? (($total_expenses - $utilities) / $total_meals) : 0;
    $housing_cost = $active_members > 0 ? ($utilities / $active_members) : 0;

    echo json_encode([
        'success' => true,
        'total_expenses' => (float)$total_expenses,
        'utilities' => (float)$utilities,
        'total_meals' => (int)$total_meals,
        'active_members' => (int)$active_members,
        'meal_rate' => (float)$meal_rate,
        'housing_cost' => (float)$housing_cost
    ]);
    exit();
}

echo json_encode(['success' => false, 'message' => 'invalid action']);
exit();
