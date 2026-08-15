DROP TABLE IF EXISTS role_permission;
ALTER TABLE Member DROP FOREIGN KEY member_ibfk_1;
DROP TABLE IF EXISTS Role;
CREATE TABLE Role (
  Role_id INT NOT NULL AUTO_INCREMENT,
  name VARCHAR(100) NOT NULL,
  description VARCHAR(255),
  PRIMARY KEY (Role_id)
);
ALTER TABLE Member ADD FOREIGN KEY (Role_id) REFERENCES Role(Role_id);
CREATE TABLE role_permission (
  Role_id INT NOT NULL,
  Permission_id INT NOT NULL,
  PRIMARY KEY (Role_id, Permission_id),
  FOREIGN KEY (Role_id) REFERENCES Role(Role_id),
  FOREIGN KEY (Permission_id) REFERENCES Permission(Permission_id)
);
