<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/meal.php';
require_once __DIR__ . '/deposit.php';
require_once __DIR__ . '/expense.php';
require_once __DIR__ . '/cycle.php';

class BillController {
    
    /**
     * Get all bills
     */
    public static function getAllBills() {
        $sql = "SELECT b.*, m.name FROM Bill b 
                JOIN Member m ON b.member_id = m.member_id 
                ORDER BY b.date DESC";
        return query($sql);
    }
    
    /**
     * Get bills by cycle
     */
    public static function getBillsByCycle($cycle_id) {
        $cycle_id = (int)$cycle_id;
        $sql = "SELECT b.*, m.name FROM Bill b 
                JOIN Member m ON b.member_id = m.member_id 
                WHERE b.Cycle_id = $cycle_id 
                ORDER BY b.date DESC";
        return query($sql);
    }
    
    /**
     * Get bills by member
     */
    public static function getBillsByMember($member_id) {
        $member_id = (int)$member_id;
        $sql = "SELECT b.*, m.name FROM Bill b 
                JOIN Member m ON b.member_id = m.member_id 
                WHERE b.member_id = $member_id 
                ORDER BY b.date DESC";
        return query($sql);
    }
    
    /**
     * Get bill by ID
     */
    public static function getBillById($id) {
        $id = (int)$id;
        $sql = "SELECT b.*, m.name FROM Bill b 
                JOIN Member m ON b.member_id = m.member_id 
                WHERE b.bill_id = $id";
        $result = query($sql);
        return $result ? $result->fetch_assoc() : null;
    }
    
    /**
     * Generate bills for cycle
     */
    public static function generateBills($cycle_id) {
        $cycle_id = (int)$cycle_id;
        
        // Get cycle info
        $cycle = CycleController::getCycleById($cycle_id);
        if (!$cycle) {
            return array('success' => false, 'message' => 'Cycle not found');
        }

        // Compute totals: total expenses, utilities, total meals and active members
        $total_expenses = ExpenseController::getTotalExpensesByCycle($cycle_id);
        $utilities = ExpenseController::getTotalExpensesByCategoryInCycle($cycle_id, 'Utilities');
        $total_meals = MealController::getTotalMealsByCycle($cycle_id);
        $active_members = CycleController::getActiveMembersCountForCycle($cycle_id);

        // Calculate meal rate as (total_expense - utilities) / total_meals, handle zero meals
        if ($total_meals <= 0) {
            $rate = 0;
        } else {
            $rate = ($total_expenses - $utilities) / $total_meals;
        }

        // Housing cost per member is utilities / active_members
        $housing_cost_per_member = ($active_members > 0) ? ($utilities / $active_members) : 0;
        $today = date('Y-m-d');
        
        // Get all active members
        $members = query("SELECT member_id FROM Member WHERE is_active = 1");
        if (!$members) {
            return array('success' => false, 'message' => 'Error fetching members');
        }
        
        $count = 0;
        while ($member = $members->fetch_assoc()) {
            $member_id = $member['member_id'];
            
            // Check if bill already exists
            $existing = query("SELECT * FROM Bill WHERE member_id = $member_id AND Cycle_id = $cycle_id");
            if ($existing->num_rows > 0) {
                continue;
            }
            
            // Calculate meal count for member in cycle
            $meal_count = MealController::getTotalMealsByMemberInCycle($member_id, $cycle_id);
            $meal_charge = $meal_count * $rate;
            // total charge = meal charge + housing cost per member
            $charge = $meal_charge + $housing_cost_per_member;
            
            // Get deposits for member
            $deposits_total = DepositController::getTotalDepositsByMember($member_id);
            $balance = $deposits_total - $charge;
            
            // Insert bill
            $sql = "INSERT INTO Bill (total_meal_charge_, Closing_balance, is_settled_, date, meal_rate, member_id, Cycle_id) 
                    VALUES ($charge, $balance, 0, '$today', $rate, $member_id, $cycle_id)";
            
            if (query($sql)) {
                $count++;
            }
        }
        
        return array('success' => true, 'message' => "Bills generated for $count members");
    }
    
    /**
     * Mark bill as settled
     */
    public static function markSettled($bill_id) {
        $bill_id = (int)$bill_id;
        $sql = "UPDATE Bill SET is_settled_ = 1 WHERE bill_id = $bill_id";
        
        if (query($sql)) {
            return array('success' => true, 'message' => 'Bill marked as settled');
        }
        
        return array('success' => false, 'message' => 'Error marking bill as settled');
    }

    /**
     * Create a bill for a specific member (manual)
     */
    public static function createBill($data) {
        $member_id = (int)$data['member_id'];
        $rate = (float)$data['meal_rate'];
        $cycle_id = isset($data['cycle_id']) && $data['cycle_id'] ? (int)$data['cycle_id'] : null;
        $today = date('Y-m-d');

        // Calculate meal count
        if ($cycle_id) {
            $meal_count = MealController::getTotalMealsByMemberInCycle($member_id, $cycle_id);
        } else {
            $res = query("SELECT SUM(meal_count) as total FROM Meal WHERE member_id = $member_id");
            $row = $res ? $res->fetch_assoc() : null;
            $meal_count = $row && $row['total'] ? $row['total'] : 0;
        }


        // compute housing cost per member if cycle provided
        $housing_cost_per_member = 0;
        if ($cycle_id) {
            $utilities = ExpenseController::getTotalExpensesByCategoryInCycle($cycle_id, 'Utilities');
            $active_members = CycleController::getActiveMembersCountForCycle($cycle_id);
            $housing_cost_per_member = ($active_members > 0) ? ($utilities / $active_members) : 0;
        }

        $meal_charge = $meal_count * $rate;
        $charge = $meal_charge + $housing_cost_per_member;

        $deposits = DepositController::getTotalDepositsByMember($member_id);
        $balance = $deposits - $charge;

        // Some DB schemas disallow NULL for Cycle_id — default to 0 when not provided
        $cycle_part = $cycle_id ? (int)$cycle_id : 0;

        $sql = "INSERT INTO Bill (total_meal_charge_, Closing_balance, is_settled_, date, meal_rate, member_id, Cycle_id) 
            VALUES ($charge, $balance, 0, '$today', $rate, $member_id, $cycle_part)";

        if (query($sql)) {
            return array('success' => true, 'message' => 'Bill created successfully');
        }

        return array('success' => false, 'message' => 'Error creating bill');
    }
    
    /**
     * Get pending bills count
     */
    public static function getPendingBillsCount() {
        $result = query("SELECT COUNT(*) as count FROM Bill WHERE is_settled_ = 0");
        if (!$result) {
            return 0;
        }
        $row = $result->fetch_assoc();
        return $row['count'] ?? 0;
    }
}
?>
