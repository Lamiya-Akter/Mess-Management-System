<?php
require_once __DIR__ . '/../config/db.php';

class SeatAssignmentController {
    
    /**
     * Get all seat assignments
     */
    public static function getAllAssignments() {
        $sql = "SELECT sa.*, m.name, s.seat_number, r.room_number FROM Seat_Assignment sa 
                JOIN Member m ON sa.member_id = m.member_id 
                JOIN Seat s ON sa.seat_id = s.seat_id 
                JOIN Room r ON s.room_id = r.room_id 
                ORDER BY sa.start_date DESC";
        return query($sql);
    }
    
    /**
     * Get assignments by member
     */
    public static function getAssignmentsByMember($member_id) {
        $member_id = (int)$member_id;
        $sql = "SELECT sa.*, m.name, s.seat_number, r.room_number FROM Seat_Assignment sa 
                JOIN Member m ON sa.member_id = m.member_id 
                JOIN Seat s ON sa.seat_id = s.seat_id 
                JOIN Room r ON s.room_id = r.room_id 
                WHERE sa.member_id = $member_id 
                ORDER BY sa.start_date DESC";
        return query($sql);
    }
    
    /**
     * Get current assignment for member
     */
    public static function getCurrentAssignmentByMember($member_id) {
        $member_id = (int)$member_id;
        $today = date('Y-m-d');
        $sql = "SELECT sa.*, m.name, s.seat_number, r.room_number FROM Seat_Assignment sa 
                JOIN Member m ON sa.member_id = m.member_id 
                JOIN Seat s ON sa.seat_id = s.seat_id 
                JOIN Room r ON s.room_id = r.room_id 
                WHERE sa.member_id = $member_id AND sa.start_date <= '$today' AND sa.end_date >= '$today' 
                LIMIT 1";
        $result = query($sql);
        return $result ? $result->fetch_assoc() : null;
    }
    
    /**
     * Get current assignment for seat (which member is currently assigned to this seat)
     */
    public static function getCurrentAssignmentBySeat($seat_id) {
        $seat_id = (int)$seat_id;
        $today = date('Y-m-d');
        $sql = "SELECT sa.*, m.name, m.member_id FROM Seat_Assignment sa 
                JOIN Member m ON sa.member_id = m.member_id 
                WHERE sa.seat_id = $seat_id AND sa.start_date <= '$today' AND (sa.end_date = '0000-00-00' OR sa.end_date >= '$today')
                ORDER BY sa.start_date DESC
                LIMIT 1";
        $result = query($sql);
        return $result ? $result->fetch_assoc() : null;
    }
    
    /**
     * Get assignment by ID
     */
    public static function getAssignmentById($id) {
        $id = (int)$id;
        $sql = "SELECT sa.*, m.name, s.seat_id, s.seat_number, r.room_number FROM Seat_Assignment sa 
                JOIN Member m ON sa.member_id = m.member_id 
                JOIN Seat s ON sa.seat_id = s.seat_id 
                JOIN Room r ON s.room_id = r.room_id 
                WHERE sa.assign_id = $id";
        $result = query($sql);
        return $result ? $result->fetch_assoc() : null;
    }
    
    /**
     * Assign seat to member
     */
    public static function assignSeat($data) {
        $start_date = escape($data['start_date']);
        $end_date = isset($data['end_date']) && $data['end_date'] ? escape($data['end_date']) : '0000-00-00';
        $member_id = (int)$data['member_id'];
        $seat_id = (int)$data['seat_id'];
        
        // Check if seat exists
        $seat = query("SELECT seat_id FROM Seat WHERE seat_id = $seat_id");
        if (!$seat || $seat->num_rows == 0) {
            return array('success' => false, 'message' => 'Seat not found');
        }
        
        // Check if member already has an active assignment
        $today = date('Y-m-d');
        $memberAssignment = query("SELECT * FROM Seat_Assignment WHERE member_id = $member_id 
                                   AND start_date <= '$today' AND (end_date = '0000-00-00' OR end_date >= '$today')");
        if ($memberAssignment && $memberAssignment->num_rows > 0) {
            return array('success' => false, 'message' => 'Member already has an active seat assignment');
        }
        
        // Check for conflicting assignments on this seat
        // Check if there's any overlap with existing assignments
        if ($end_date === '0000-00-00') {
            // Open-ended assignment - check if there's any active or future assignment
            $conflict = query("SELECT * FROM Seat_Assignment WHERE seat_id = $seat_id 
                              AND (end_date = '0000-00-00' OR end_date >= '$start_date')");
        } else {
            // Fixed date range - check for any overlap
            $conflict = query("SELECT * FROM Seat_Assignment WHERE seat_id = $seat_id 
                              AND (
                                  (end_date = '0000-00-00' AND start_date <= '$end_date') OR
                                  (start_date <= '$end_date' AND (end_date = '0000-00-00' OR end_date >= '$start_date'))
                              )");
        }
        
        if ($conflict && $conflict->num_rows > 0) {
            $conflictRow = $conflict->fetch_assoc();
            $memberName = query("SELECT name FROM Member WHERE member_id = " . $conflictRow['member_id']);
            $memberNameRow = $memberName ? $memberName->fetch_assoc() : null;
            $conflictMember = $memberNameRow ? $memberNameRow['name'] : 'Unknown';
            return array('success' => false, 'message' => "Seat is already assigned to $conflictMember for this period");
        }
        
        global $conn;
        $sql = "INSERT INTO Seat_Assignment (start_date, end_date, member_id, seat_id) 
                VALUES ('$start_date', '$end_date', $member_id, $seat_id)";
        
        if (query($sql)) {
            // Mark seat as unavailable if assignment is active or starts today
            if ($start_date <= $today) {
                query("UPDATE Seat SET is_available = 0 WHERE seat_id = $seat_id");
            }
            return array('success' => true, 'message' => 'Seat assigned successfully');
        }
        
        return array('success' => false, 'message' => 'Error assigning seat: ' . ($conn->error ?? 'unknown'));
    }
    
    /**
     * End seat assignment
     */
    public static function endAssignment($assign_id) {
        $assign_id = (int)$assign_id;
        
        $assignment = self::getAssignmentById($assign_id);
        if (!$assignment) {
            return array('success' => false, 'message' => 'Assignment not found');
        }
        
        $today = date('Y-m-d');
        global $conn;
        $sql = "UPDATE Seat_Assignment SET end_date = '$today' WHERE assign_id = $assign_id";
        
        if (query($sql)) {
            // Sync seat availability - check if there are other active assignments for this seat
            $hasActiveAssignment = query("SELECT 1 FROM Seat_Assignment WHERE seat_id = " . $assignment['seat_id'] . " 
                                        AND assign_id != $assign_id
                                        AND start_date <= '$today' 
                                        AND (end_date = '0000-00-00' OR end_date >= '$today') 
                                        LIMIT 1");
            $isAvailable = ($hasActiveAssignment && $hasActiveAssignment->num_rows > 0) ? 0 : 1;
            query("UPDATE Seat SET is_available = $isAvailable WHERE seat_id = " . $assignment['seat_id']);
            return array('success' => true, 'message' => 'Assignment ended successfully');
        }
        
        return array('success' => false, 'message' => 'Error ending assignment: ' . ($conn->error ?? 'unknown'));
    }
    
    /**
     * Update seat assignment
     */
    public static function updateAssignment($assign_id, $data) {
        $assign_id = (int)$assign_id;
        $start_date = escape($data['start_date']);
        $end_date = isset($data['end_date']) && $data['end_date'] ? escape($data['end_date']) : '0000-00-00';
        $new_seat_id = isset($data['seat_id']) ? (int)$data['seat_id'] : null;
        
        $assignment = self::getAssignmentById($assign_id);
        if (!$assignment) {
            return array('success' => false, 'message' => 'Assignment not found');
        }
        
        // Use new seat_id if provided, otherwise keep the old one
        $seat_id = $new_seat_id ? $new_seat_id : $assignment['seat_id'];
        $old_seat_id = $assignment['seat_id'];
        if ($end_date === '0000-00-00') {
            // Open-ended assignment - check if there's any active or future assignment
            $conflict = query("SELECT * FROM Seat_Assignment WHERE seat_id = $seat_id AND assign_id != $assign_id 
                              AND (end_date = '0000-00-00' OR end_date >= '$start_date')");
        } else {
            // Fixed date range - check for any overlap
            $conflict = query("SELECT * FROM Seat_Assignment 
                          WHERE seat_id = $seat_id AND assign_id != $assign_id
                          AND (
                              (end_date = '0000-00-00' AND start_date <= '$end_date') OR
                              (start_date <= '$end_date' AND (end_date = '0000-00-00' OR end_date >= '$start_date'))
                          )");
        }
        
        if ($conflict && $conflict->num_rows > 0) {
            $conflictRow = $conflict->fetch_assoc();
            $memberName = query("SELECT name FROM Member WHERE member_id = " . $conflictRow['member_id']);
            $memberNameRow = $memberName ? $memberName->fetch_assoc() : null;
            $conflictMember = $memberNameRow ? $memberNameRow['name'] : 'Unknown';
            return array('success' => false, 'message' => "Seat is already assigned to $conflictMember for this period");
        }
        
        global $conn;
        // Update assignment with new seat_id if changed
        $sql = "UPDATE Seat_Assignment SET start_date = '$start_date', end_date = '$end_date', seat_id = $seat_id WHERE assign_id = $assign_id";
        
        if (query($sql)) {
            // Sync seat availability for both old and new seats
            $today = date('Y-m-d');
            
            // Update old seat availability (if seat was changed)
            if ($old_seat_id != $seat_id) {
                $hasActiveOnOld = query("SELECT 1 FROM Seat_Assignment WHERE seat_id = $old_seat_id 
                                        AND start_date <= '$today' 
                                        AND (end_date = '0000-00-00' OR end_date >= '$today') 
                                        LIMIT 1");
                $isAvailableOld = ($hasActiveOnOld && $hasActiveOnOld->num_rows > 0) ? 0 : 1;
                query("UPDATE Seat SET is_available = $isAvailableOld WHERE seat_id = $old_seat_id");
            }
            
            // Update new seat availability
            $hasActiveAssignment = query("SELECT 1 FROM Seat_Assignment WHERE seat_id = $seat_id 
                                        AND start_date <= '$today' 
                                        AND (end_date = '0000-00-00' OR end_date >= '$today') 
                                        LIMIT 1");
            $isAvailable = ($hasActiveAssignment && $hasActiveAssignment->num_rows > 0) ? 0 : 1;
            query("UPDATE Seat SET is_available = $isAvailable WHERE seat_id = $seat_id");
            
            return array('success' => true, 'message' => 'Assignment updated successfully');
        }
        
        return array('success' => false, 'message' => 'Error updating assignment: ' . ($conn->error ?? 'unknown'));
    }
    
    /**
     * Sync seat availability based on actual assignments
     * Call this to fix any inconsistencies
     */
    public static function syncSeatAvailability() {
        $today = date('Y-m-d');
        // Mark all seats as available first
        query("UPDATE Seat SET is_available = 1");
        // Mark seats with active assignments as unavailable
        query("UPDATE Seat s 
               INNER JOIN Seat_Assignment sa ON s.seat_id = sa.seat_id 
               SET s.is_available = 0 
               WHERE sa.start_date <= '$today' 
               AND (sa.end_date = '0000-00-00' OR sa.end_date >= '$today')");
    }
}
?>
