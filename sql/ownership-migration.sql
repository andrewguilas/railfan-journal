USE railfan_journal;

START TRANSACTION;

-- Existing personal records are assigned to the first account.
-- Create at least one User before running this migration.

ALTER TABLE Session
    ADD COLUMN user_id INT NULL AFTER session_id,
    ADD INDEX idx_session_user_id (user_id);

UPDATE Session
SET user_id = (SELECT MIN(user_id) FROM User);

ALTER TABLE Session
    MODIFY user_id INT NOT NULL,
    ADD CONSTRAINT fk_session_user FOREIGN KEY (user_id) REFERENCES User(user_id);

ALTER TABLE Sighting
    ADD COLUMN user_id INT NULL AFTER sighting_id,
    ADD INDEX idx_sighting_user_id (user_id);

UPDATE Sighting
SET user_id = (SELECT MIN(user_id) FROM User);

ALTER TABLE Sighting
    MODIFY user_id INT NOT NULL,
    ADD CONSTRAINT fk_sighting_user FOREIGN KEY (user_id) REFERENCES User(user_id);

ALTER TABLE Journey
    ADD COLUMN user_id INT NULL AFTER journey_id,
    ADD INDEX idx_journey_user_id (user_id);

UPDATE Journey
SET user_id = (SELECT MIN(user_id) FROM User);

ALTER TABLE Journey
    MODIFY user_id INT NOT NULL,
    ADD CONSTRAINT fk_journey_user FOREIGN KEY (user_id) REFERENCES User(user_id);

ALTER TABLE Photo
    ADD COLUMN user_id INT NULL AFTER photo_id,
    ADD INDEX idx_photo_user_id (user_id);

UPDATE Photo
SET user_id = (SELECT MIN(user_id) FROM User);

ALTER TABLE Photo
    MODIFY user_id INT NOT NULL,
    ADD CONSTRAINT fk_photo_user FOREIGN KEY (user_id) REFERENCES User(user_id);

COMMIT;
