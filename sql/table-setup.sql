USE railfan_journal;

CREATE TABLE IF NOT EXISTS User (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL
);

CREATE TABLE IF NOT EXISTS Railroad (
    railroad_id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    abbreviation VARCHAR(20) NOT NULL,
    wikipedia_url VARCHAR(255)
);

CREATE TABLE IF NOT EXISTS Manufacturer (
    manufacturer_id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    wikipedia_url VARCHAR(255)
);

CREATE TABLE IF NOT EXISTS EquipmentModel (
    model_id INT AUTO_INCREMENT PRIMARY KEY,
    manufacturer_id INT NOT NULL,
    name VARCHAR(100) NOT NULL,
    type VARCHAR(50) NOT NULL,
    wikipedia_url VARCHAR(255),
    FOREIGN KEY (manufacturer_id) REFERENCES Manufacturer(manufacturer_id)
);

CREATE TABLE IF NOT EXISTS Equipment (
    equipment_id INT AUTO_INCREMENT PRIMARY KEY,
    model_id INT NOT NULL,
    railroad_id INT NOT NULL,
    unit_number VARCHAR(20) NOT NULL,
    FOREIGN KEY (model_id) REFERENCES EquipmentModel(model_id),
    FOREIGN KEY (railroad_id) REFERENCES Railroad(railroad_id),
    UNIQUE (railroad_id, unit_number)
);

CREATE TABLE IF NOT EXISTS Station (
    station_code VARCHAR(10) PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    city VARCHAR(100) NOT NULL,
    state VARCHAR(50) NOT NULL,
    latitude DECIMAL(9,6) NOT NULL,
    longitude DECIMAL(9,6) NOT NULL,
    wikipedia_url VARCHAR(255)
);

CREATE TABLE IF NOT EXISTS Service (
    service_id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    wikipedia_url VARCHAR(255)
);

CREATE TABLE IF NOT EXISTS RouteSegment (
    segment_id INT AUTO_INCREMENT PRIMARY KEY,
    station_a VARCHAR(10) NOT NULL,
    station_b VARCHAR(10) NOT NULL,
    distance DECIMAL(8,2) NOT NULL,
    FOREIGN KEY (station_a) REFERENCES Station(station_code),
    FOREIGN KEY (station_b) REFERENCES Station(station_code)
);

CREATE TABLE IF NOT EXISTS ServiceSegment (
    service_id INT NOT NULL,
    segment_id INT NOT NULL,
    segment_order INT NOT NULL,
    PRIMARY KEY (service_id, segment_id),
    UNIQUE (service_id, segment_order),
    FOREIGN KEY (service_id) REFERENCES Service(service_id),
    FOREIGN KEY (segment_id) REFERENCES RouteSegment(segment_id)
);

CREATE TABLE IF NOT EXISTS Location (
    location_id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    city VARCHAR(100) NOT NULL,
    state VARCHAR(50) NOT NULL,
    latitude DECIMAL(9,6),
    longitude DECIMAL(9,6)
);

CREATE TABLE IF NOT EXISTS Session (
    session_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    location_id INT NOT NULL,
    date DATE NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME,
    notes TEXT,
    FOREIGN KEY (user_id) REFERENCES User(user_id),
    FOREIGN KEY (location_id) REFERENCES Location(location_id)
);

CREATE TABLE IF NOT EXISTS Sighting (
    sighting_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    session_id INT,
    location_id INT,
    railroad_id INT NOT NULL,
    service_id INT,
    train_number VARCHAR(10),
    date DATE NOT NULL,
    time TIME,
    direction VARCHAR(20),
    notes TEXT,
    FOREIGN KEY (user_id) REFERENCES User(user_id),
    FOREIGN KEY (session_id) REFERENCES Session(session_id),
    FOREIGN KEY (location_id) REFERENCES Location(location_id),
    FOREIGN KEY (railroad_id) REFERENCES Railroad(railroad_id),
    FOREIGN KEY (service_id) REFERENCES Service(service_id),
    CHECK (
        (session_id IS NOT NULL AND location_id IS NULL)
        OR
        (session_id IS NULL AND location_id IS NOT NULL)
    )
);

CREATE TABLE IF NOT EXISTS SightingEquipment (
    sighting_id INT NOT NULL,
    equipment_id INT NOT NULL,
    PRIMARY KEY (sighting_id, equipment_id),
    FOREIGN KEY (sighting_id) REFERENCES Sighting(sighting_id),
    FOREIGN KEY (equipment_id) REFERENCES Equipment(equipment_id)
);

CREATE TABLE IF NOT EXISTS Journey (
    journey_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(100) NOT NULL,
    destination VARCHAR(100) NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE,
    notes TEXT,
    FOREIGN KEY (user_id) REFERENCES User(user_id)
);

CREATE TABLE IF NOT EXISTS Ride (
    ride_id INT AUTO_INCREMENT PRIMARY KEY,
    journey_id INT NOT NULL,
    service_id INT NOT NULL,
    train_number VARCHAR(10),
    origin_station VARCHAR(10) NOT NULL,
    destination_station VARCHAR(10) NOT NULL,
    scheduled_departure DATETIME,
    actual_departure DATETIME,
    scheduled_arrival DATETIME,
    actual_arrival DATETIME,
    travel_class VARCHAR(50),
    car_number VARCHAR(20),
    seat_number VARCHAR(10),
    notes TEXT,
    FOREIGN KEY (journey_id) REFERENCES Journey(journey_id),
    FOREIGN KEY (service_id) REFERENCES Service(service_id),
    FOREIGN KEY (origin_station) REFERENCES Station(station_code),
    FOREIGN KEY (destination_station) REFERENCES Station(station_code)
);

CREATE TABLE IF NOT EXISTS RideSegment (
    ride_id INT NOT NULL,
    segment_id INT NOT NULL,
    PRIMARY KEY (ride_id, segment_id),
    FOREIGN KEY (ride_id) REFERENCES Ride(ride_id),
    FOREIGN KEY (segment_id) REFERENCES RouteSegment(segment_id)
);

CREATE TABLE IF NOT EXISTS RideEquipment (
    ride_id INT NOT NULL,
    equipment_id INT NOT NULL,
    PRIMARY KEY (ride_id, equipment_id),
    FOREIGN KEY (ride_id) REFERENCES Ride(ride_id),
    FOREIGN KEY (equipment_id) REFERENCES Equipment(equipment_id)
);

CREATE TABLE IF NOT EXISTS Expense (
    expense_id INT AUTO_INCREMENT PRIMARY KEY,
    journey_id INT NOT NULL,
    date DATE NOT NULL,
    category VARCHAR(50) NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    description TEXT,
    FOREIGN KEY (journey_id) REFERENCES Journey(journey_id)
);

-- photo gallery

CREATE TABLE IF NOT EXISTS Photo (
    photo_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    file_path VARCHAR(255) NOT NULL,
    date DATE,
    caption TEXT,
    FOREIGN KEY (user_id) REFERENCES User(user_id)
);

CREATE TABLE IF NOT EXISTS PhotoAssociation (
    association_id INT AUTO_INCREMENT PRIMARY KEY,
    photo_id INT NOT NULL,
    sighting_id INT,
    equipment_id INT,
    journey_id INT,
    ride_id INT,
    FOREIGN KEY (photo_id) REFERENCES Photo(photo_id),
    FOREIGN KEY (sighting_id) REFERENCES Sighting(sighting_id),
    FOREIGN KEY (equipment_id) REFERENCES Equipment(equipment_id),
    FOREIGN KEY (journey_id) REFERENCES Journey(journey_id),
    FOREIGN KEY (ride_id) REFERENCES Ride(ride_id),
    CHECK (
        sighting_id IS NOT NULL
        OR equipment_id IS NOT NULL
        OR journey_id IS NOT NULL
        OR ride_id IS NOT NULL
    )
);

SHOW TABLES;
