USE railfan_journal;

START TRANSACTION;

-- clear data

SET FOREIGN_KEY_CHECKS = 0;

TRUNCATE TABLE PhotoAssociation;
TRUNCATE TABLE Photo;

TRUNCATE TABLE Expense;
TRUNCATE TABLE RideEquipment;
TRUNCATE TABLE RideSegment;
TRUNCATE TABLE Ride;
TRUNCATE TABLE Journey;

TRUNCATE TABLE SightingEquipment;
TRUNCATE TABLE Sighting;
TRUNCATE TABLE Session;
TRUNCATE TABLE Location;

TRUNCATE TABLE ServiceSegment;
TRUNCATE TABLE RouteSegment;
TRUNCATE TABLE Service;
TRUNCATE TABLE Station;
TRUNCATE TABLE Equipment;
TRUNCATE TABLE EquipmentModel;
TRUNCATE TABLE Manufacturer;
TRUNCATE TABLE Railroad;

TRUNCATE TABLE User;

SET FOREIGN_KEY_CHECKS = 1;

-- account management

-- Development-only sample account. The personal sample records belong to it.
-- Login: sample_railfan / railfan123
INSERT IGNORE INTO User (username, password_hash)
VALUES (
    'sample_railfan',
    '$2y$12$8xYmNC3jn1gHM3FKyOFFWuwHFcb13cSkWUcf7Oc7.F6LHElufSbBi'
);

SET @sample_user_id = (
    SELECT user_id FROM User WHERE username = 'sample_railfan'
);

-- railroad encyclopedia

INSERT INTO Railroad (name, abbreviation)
VALUES
    ('Amtrak', 'AMTK'),
    ('CSX Transportation', 'CSX'),
    ('Norfolk Southern', 'NS');

INSERT INTO Manufacturer (name)
VALUES
    ('GE Transportation'),
    ('Siemens Mobility'),
    ('Budd Company'),
    ('Morrison-Knudsen'),
    ('CAF');

INSERT INTO EquipmentModel (manufacturer_id, name, type)
VALUES
    (1, 'P42DC', 'Diesel Locomotive'),
    (2, 'ALC-42', 'Diesel Locomotive'),
    (2, 'ACS-64', 'Electric Locomotive'),
    (3, 'Amfleet I', 'Passenger Car'),
    (3, 'Amfleet II', 'Passenger Car'),
    (4, 'Viewliner I', 'Passenger Car'),
    (5, 'Viewliner II', 'Passenger Car');

INSERT INTO Equipment (model_id, railroad_id, unit_number)
VALUES
    (1, 1, '145');

INSERT INTO Station (station_code, name, city, state, latitude, longitude)
VALUES
    ('CVS', 'Union Station', 'Charlottesville', 'VA', 38.0315, -78.4917),
    ('CLP', 'Culpeper Station', 'Culpeper', 'VA', 38.4724, -77.9934),
    ('WAS', 'Union Station', 'Washington', 'DC', 38.8971, -77.0064),
    ('ALX', 'Alexandria Union Station', 'Alexandria', 'VA', 38.8065, -77.0625),
    ('MSS', 'Manassas Station', 'Manassas', 'VA', 38.7502, -77.4728),
    ('LYH', 'Kemper Street Station', 'Lynchburg', 'VA', 37.4066, -79.1569),
    ('RNK', 'Roanoke Station', 'Roanoke', 'VA', 37.2726, -79.9408),
    ('STA', 'Staunton Station', 'Staunton', 'VA', 38.1479, -79.0719),
    ('DAN', 'Danville Station', 'Danville', 'VA', 36.5859, -79.3845);

INSERT INTO Service (name)
VALUES
    ('Northeast Regional'),
    ('Crescent'),
    ('Cardinal');

INSERT INTO RouteSegment (station_a, station_b, distance)
VALUES
    ('CVS', 'CLP', 44.00),
    ('WAS', 'ALX', 8.00),
    ('ALX', 'MSS', 26.00),
    ('MSS', 'CLP', 35.00),
    ('CVS', 'LYH', 60.00),
    ('LYH', 'RNK', 53.00),
    ('LYH', 'DAN', 67.00),
    ('CVS', 'STA', 39.00);

INSERT INTO ServiceSegment (service_id, segment_id, segment_order)
VALUES
    -- Northeast Regional (Roanoke branch)
    (1, 2, 1),
    (1, 3, 2),
    (1, 4, 3),
    (1, 1, 4),
    (1, 5, 5),
    (1, 6, 6),

    -- Crescent
    (2, 2, 1),
    (2, 3, 2),
    (2, 4, 3),
    (2, 1, 4),
    (2, 5, 5),
    (2, 7, 6),

    -- Cardinal
    (3, 2, 1),
    (3, 3, 2),
    (3, 4, 3),
    (3, 1, 4),
    (3, 8, 5);


-- railfan tracker

INSERT INTO Location (name, city, state, latitude, longitude)
VALUES
    ('Charlottesville Union Station', 'Charlottesville', 'VA', 38.0315, -78.4917);

INSERT INTO Session (user_id, location_id, date, start_time, end_time, notes)
VALUES
    (@sample_user_id, 1, '2026-12-01', '10:00:00', '12:00:00', 'Morning train watching');

INSERT INTO Sighting (user_id, session_id, railroad_id, service_id, train_number, date, time, direction)
VALUES
    (@sample_user_id, 1, 1, 1, '151', '2026-12-01', '10:15:00', 'Southbound'),
    (@sample_user_id, 1, 1, 2, '20', '2026-12-01', '11:30:00', 'Northbound');

INSERT INTO SightingEquipment (sighting_id, equipment_id)
VALUES
    (1, 1);


-- amtrak travel journal

INSERT INTO Journey (user_id, title, destination, start_date, end_date, notes)
VALUES
    (@sample_user_id, 'Day Trip to Culpeper', 'Culpeper, VA', '2026-12-05', '2026-12-05', 'Weekend trip');

INSERT INTO Ride (
    journey_id,
    service_id,
    train_number,
    origin_station,
    destination_station,
    scheduled_departure,
    actual_departure,
    scheduled_arrival,
    actual_arrival,
    travel_class
)
VALUES
    (
        1, 1, '156', 'CVS', 'CLP',
        '2026-12-05 11:18:00',
        '2026-12-05 11:23:00',
        '2026-12-05 12:05:00',
        '2026-12-05 12:10:00',
        'Coach'
    ),
    (
        1, 1, '147', 'CLP', 'CVS',
        '2026-12-05 18:45:00',
        '2026-12-05 18:50:00',
        '2026-12-05 19:30:00',
        '2026-12-05 19:35:00',
        'Coach'
    );

INSERT INTO RideSegment (ride_id, segment_id)
VALUES
    (1, 1),
    (2, 1);

INSERT INTO RideEquipment (ride_id, equipment_id)
VALUES
    (1, 1);

INSERT INTO Expense (journey_id, date, category, amount, description)
VALUES
    (1, '2026-12-05', 'Transportation', 20.00, 'Outbound Amtrak ticket'),
    (1, '2026-12-05', 'Transportation', 20.00, 'Return Amtrak ticket'),
    (1, '2026-12-05', 'Food', 15.00, 'Lunch');


-- photo gallery

INSERT INTO Photo (user_id, file_path, date, caption)
VALUES
    (@sample_user_id, 'photos/sample1.jpg', '2026-12-01', 'Amtrak locomotive at Charlottesville'),
    (@sample_user_id, 'photos/sample2.jpg', '2026-12-05', 'Day trip to Culpeper');

INSERT INTO PhotoAssociation (photo_id, sighting_id, equipment_id)
VALUES
    (1, 1, 1);

INSERT INTO PhotoAssociation (photo_id, journey_id, ride_id)
VALUES
    (2, 1, 1);


COMMIT;
