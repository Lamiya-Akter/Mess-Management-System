<?php
require_once __DIR__ . '/../config/db.php';

class SeatController {
    
    /**
     * Get all seats
     */
    public static function getAllSeats() {
        $sql = "SELECT s.*, r.room_number FROM Seat s 
                JOIN Room r ON s.room_id = r.room_id 
                ORDER BY s.seat_id";
        return query($sql);
    }
    
    /**
     * Get seats by room
     */
    public static function getSeatsByRoom($room_id) {
        $room_id = (int)$room_id;
        $sql = "SELECT s.*, r.room_number FROM Seat s 
                JOIN Room r ON s.room_id = r.room_id 
                WHERE s.room_id = $room_id ORDER BY s.seat_number";
        return query($sql);
    }
    
    /**
     * Get seat by ID
     */
    public static function getSeatById($id) {
        $id = (int)$id;
        $sql = "SELECT s.*, r.room_number FROM Seat s 
                JOIN Room r ON s.room_id = r.room_id 
                WHERE s.seat_id = $id";
        $result = query($sql);
        return $result ? $result->fetch_assoc() : null;
    }
    
    /**
     * Get available seats (seats without active assignments)
     */
    public static function getAvailableSeats() {
        $today = date('Y-m-d');
        // Get seats that don't have active assignments
        $sql = "SELECT s.*, r.room_number FROM Seat s 
                JOIN Room r ON s.room_id = r.room_id 
                WHERE NOT EXISTS (
                    SELECT 1 FROM Seat_Assignment sa 
                    WHERE sa.seat_id = s.seat_id 
                    AND sa.start_date <= '$today' 
                    AND (sa.end_date = '0000-00-00' OR sa.end_date >= '$today')
                )
                ORDER BY r.room_number, s.seat_number";
        return query($sql);
    }
    
    /**
     * Get available seats count
     */
    public static function getAvailableSeatsCount() {
        $result = query("SELECT COUNT(*) as count FROM Seat WHERE is_available = 1");
        if (!$result) {
            return 0;
        }
        $row = $result->fetch_assoc();
        return $row['count'] ?? 0;
    }
    
    /**
     * Toggle seat availability
     */
    public static function toggleAvailability($seat_id) {
        $seat_id = (int)$seat_id;
        
        $seat = self::getSeatById($seat_id);
        if (!$seat) {
            return array('success' => false, 'message' => 'Seat not found');
        }
        
        $new_status = $seat['is_available'] ? 0 : 1;
        
        // If marking seat as available, end all active assignments for this seat
        // Set end_date to yesterday so the assignment is not considered active for today
        if ($new_status == 1) {
            $today = date('Y-m-d');
            $yesterday = date('Y-m-d', strtotime('-1 day'));
            // End all active assignments for this seat by updating their end_date to yesterday
            query("UPDATE Seat_Assignment SET end_date = '$yesterday' 
                WHERE seat_id = $seat_id 
                AND start_date <= '$today' 
                AND (end_date = '0000-00-00' OR end_date >= '$today')");
        }
        
        global $conn;
        $sql = "UPDATE Seat SET is_available = $new_status WHERE seat_id = $seat_id";
        
        if (query($sql)) {
            return array('success' => true, 'message' => 'Seat availability updated');
        }
        
        return array('success' => false, 'message' => 'Error updating seat: ' . ($conn->error ?? 'unknown'));
    }
    
    /**
     * Create seat
     */
    public static function createSeat($data) {
        $seat_number = (int)$data['seat_number'];
        $room_id = (int)$data['room_id'];
        
        $sql = "INSERT INTO Seat (seat_number, is_available, room_id) 
                VALUES ($seat_number, 1, $room_id)";
        
        if (query($sql)) {
            return array('success' => true, 'message' => 'Seat created successfully');
        }
        
        return array('success' => false, 'message' => 'Error creating seat');
    }
}
?>
