-- Reversión segura: se detiene si todavía existen cuentas de seguridad.
DELIMITER //
CREATE PROCEDURE rollback_security_role()
BEGIN
    IF EXISTS (SELECT 1 FROM users WHERE role = 'security' LIMIT 1) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'No se puede revertir: existen cuentas con rol security';
    END IF;

    ALTER TABLE users
        MODIFY role ENUM('admin', 'driver') NOT NULL DEFAULT 'driver';
END//
DELIMITER ;

CALL rollback_security_role();
DROP PROCEDURE rollback_security_role;
