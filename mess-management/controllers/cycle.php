<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/expense.php';

class CycleController {
    
    /**
     * Get all cycles
     */
    public static function getAllCycles() {
        $sql = "SELECT * FROM MessCycle ORDER BY start_date DESC";
        return query($sql);
    }
    
    /**
     * Get current cycle
     */
    public static function getCurrentCycle() {
        $today = date('Y-m-d');
        $sql = "SELECT * FROM MessCycle WHERE start_date <= '$today' AND end_date >= '$today' LIMIT 1";
        $result = query($sql);
        return $result ? $result->fetch_assoc() : null;
    }
    
    /**
     * Get cycle by ID
     */
    public static function getCycleById($id) {
        $id = (int)$id;
        $sql = "SELECT * FROM MessCycle WHERE Cycle_id = $id";
        $result = query($sql);
        return $result ? $result->fetch_assoc() : null;
    }
    
    /**
     * Get count of members active during the cycle period
     */
    public static function getActiveMembersCountForCycle($cycle_id) {
        $cycle = self::getCycleById($cycle_id);
        if (!$cycle) return 0;
        $start = $cycle['start_date'];
        $end = $cycle['end_date'];
        // Members who joined on or before cycle end and whose exit_date is after or not set
        $sql = "SELECT COUNT(*) as count FROM Member WHERE is_active = 1 AND join_date <= '$end' AND (exit_date = '0000-00-00' OR exit_date >= '$start')";
        $res = query($sql);
        if (!$res) return 0;
        $row = $res->fetch_assoc();
        return $row['count'] ? $row['count'] : 0;
    }
    
    /**
     * Create new cycle
     */
    public static function createCycle($data) {
        $start_date = escape($data['start_date']);
        $end_date = escape($data['end_date']);

        // total_expense_ will be computed from Expense entries for the cycle
        $sql = "INSERT INTO MessCycle (start_date, end_date, total_expense_, calculated_rate_, closing_balance) 
            VALUES ('$start_date', '$end_date', 0, 0, 0)";
        
        if (query($sql)) {
            return array('success' => true, 'message' => 'Cycle created successfully');
        }
        
        return array('success' => false, 'message' => 'Error creating cycle');
    }
    
    /**
     * Calculate meal rate for cycle
     */
    public static function calculateRate($cycle_id) {
        $cycle_id = (int)$cycle_id;
        
        // Get total meals and expenses
        $cycle = self::getCycleById($cycle_id);
        if (!$cycle) {
            return array('success' => false, 'message' => 'Cycle not found');
        }
        // Total expenses in the cycle (from Expense entries)
        $total_expenses = ExpenseController::getTotalExpensesByCycle($cycle_id);
        // Utilities portion
        $utilities = ExpenseController::getTotalExpensesByCategoryInCycle($cycle_id, 'Utilities');
        // Total meals
        $meals_result = query("SELECT SUM(meal_count) as total FROM Meal WHERE Cycle_id = $cycle_id");
        $total_meals = 0;
        if ($meals_result) {
            $meals_row = $meals_result->fetch_assoc();
            $total_meals = $meals_row['total'] ? $meals_row['total'] : 0;
        }

        // meal rate calculation
        if ($total_meals <= 0) {
            $rate = 0;
        } else {
            $rate = ($total_expenses - $utilities) / $total_meals;
        }

        // Update cycle totals and calculated rate
        global $conn;
        $sql = "UPDATE MessCycle SET total_expense_ = $total_expenses, calculated_rate_ = $rate WHERE Cycle_id = $cycle_id";
        $updateResult = query($sql);
        
        if (!$updateResult) {
            return array('success' => false, 'message' => 'Error updating cycle: ' . ($conn->error ?? 'unknown'));
        }

        return array('success' => true, 'message' => 'Rate calculated successfully. Total Expenses: ৳' . number_format($total_expenses, 2) . ', Rate: ৳' . number_format($rate, 2), 'rate' => $rate, 'total_expenses' => $total_expenses, 'utilities' => $utilities, 'total_meals' => $total_meals);
    }
    
    /**
     * Close cycle
     */
    public static function closeCycle($cycle_id) {
        $cycle_id = (int)$cycle_id;
        
        // Get cycle
        $cycle = self::getCycleById($cycle_id);
        if (!$cycle) {
            return array('success' => false, 'message' => 'Cycle not found');
        }
        
        // Recalculate total expenses from Expense table to ensure accuracy
        $total_expenses = ExpenseController::getTotalExpensesByCycle($cycle_id);
        
        // Also update total_expense_ if it's different (in case expenses were added after calculation)
        global $conn;
        $sql = "UPDATE MessCycle SET closing_balance = $total_expenses, total_expense_ = $total_expenses WHERE Cycle_id = $cycle_id";
        
        if (query($sql)) {
            return array('success' => true, 'message' => 'Cycle closed successfully. Closing Balance: ৳' . number_format($total_expenses, 2));
        }
        
        return array('success' => false, 'message' => 'Error closing cycle: ' . ($conn->error ?? 'unknown'));
    }
    
    /**
     * Update cycle
     */
    public static function updateCycle($id, $data) {
        $id = (int)$id;
        $start_date = escape($data['start_date']);
        $end_date = escape($data['end_date']);
        $total_expense = (float)$data['total_expense'];
        
        $sql = "UPDATE MessCycle SET start_date = '$start_date', end_date = '$end_date', 
                total_expense_ = $total_expense WHERE Cycle_id = $id";
        
        if (query($sql)) {
            return array('success' => true, 'message' => 'Cycle updated successfully');
        }
        
        return array('success' => false, 'message' => 'Error updating cycle');
    }
}
?>
