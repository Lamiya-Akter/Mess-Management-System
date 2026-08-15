-- Fix Room table
ALTER TABLE Seat DROP FOREIGN KEY seat_ibfk_1;
DROP TABLE IF EXISTS Seat;
DROP TABLE IF EXISTS Room;

CREATE TABLE Room (
  id INT NOT NULL AUTO_INCREMENT,
  room_number VARCHAR(20) NOT NULL,
  capacity INT NOT NULL,
  PRIMARY KEY (id)
);

CREATE TABLE Seat (
  id INT NOT NULL AUTO_INCREMENT,
  room_id INT NOT NULL,
  seat_number INT NOT NULL,
  is_available TINYINT NOT NULL DEFAULT 1,
  PRIMARY KEY (id),
  FOREIGN KEY (room_id) REFERENCES Room(id)
);

-- Fix Expense_Category table
DROP TABLE IF EXISTS Expense_Category;
CREATE TABLE Expense_Category (
  id INT NOT NULL AUTO_INCREMENT,
  category VARCHAR(100) NOT NULL,
  PRIMARY KEY (id)
);

-- Fix MessCycle table
DROP TABLE IF EXISTS Bill;
DROP TABLE IF EXISTS Expense;
DROP TABLE IF EXISTS Meal;
DROP TABLE IF EXISTS MessCycle;

CREATE TABLE Cycle (
  id INT NOT NULL AUTO_INCREMENT,
  start_date DATE NOT NULL,
  end_date DATE NOT NULL,
  is_closed TINYINT NOT NULL DEFAULT 0,
  PRIMARY KEY (id)
);

CREATE TABLE Expense (
  id INT NOT NULL AUTO_INCREMENT,
  category INT NOT NULL,
  amount DECIMAL(10,2) NOT NULL,
  description VARCHAR(255),
  date DATE NOT NULL,
  manager_id INT,
  Cycle_id INT NOT NULL,
  PRIMARY KEY (id),
  FOREIGN KEY (category) REFERENCES Expense_Category(id),
  FOREIGN KEY (Cycle_id) REFERENCES Cycle(id)
);

CREATE TABLE Meal (
  id INT NOT NULL AUTO_INCREMENT,
  member_id INT NOT NULL,
  date DATE NOT NULL,
  meal_count INT NOT NULL,
  Cycle_id INT NOT NULL,
  PRIMARY KEY (id),
  FOREIGN KEY (member_id) REFERENCES Member(id),
  FOREIGN KEY (Cycle_id) REFERENCES Cycle(id)
);

CREATE TABLE Bill (
  id INT NOT NULL AUTO_INCREMENT,
  member_id INT NOT NULL,
  Cycle_id INT NOT NULL,
  total DECIMAL(10,2) NOT NULL,
  is_paid TINYINT NOT NULL DEFAULT 0,
  date DATE NOT NULL,
  PRIMARY KEY (id),
  FOREIGN KEY (member_id) REFERENCES Member(member_id),
  FOREIGN KEY (Cycle_id) REFERENCES Cycle(id)
);

-- Fix Member table
ALTER TABLE Member MODIFY member_id INT NOT NULL;
ALTER TABLE Member ADD COLUMN id INT PRIMARY KEY AUTO_INCREMENT FIRST;

-- Fix Deposit table
DROP TABLE IF EXISTS Deposit;
CREATE TABLE Deposit (
  id INT NOT NULL AUTO_INCREMENT,
  member_id INT NOT NULL,
  date DATE NOT NULL,
  amount DECIMAL(10,2) NOT NULL,
  PRIMARY KEY (id),
  FOREIGN KEY (member_id) REFERENCES Member(member_id)
);

-- Fix Seat_Assignment table
DROP TABLE IF EXISTS Seat_Assignment;
CREATE TABLE Seat_Assignment (
  id INT NOT NULL AUTO_INCREMENT,
  member_id INT NOT NULL,
  seat_id INT NOT NULL,
  start_date DATE NOT NULL,
  end_date DATE NOT NULL,
  PRIMARY KEY (id),
  FOREIGN KEY (member_id) REFERENCES Member(member_id),
  FOREIGN KEY (seat_id) REFERENCES Seat(id)
);
