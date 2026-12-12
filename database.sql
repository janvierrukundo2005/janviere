CREATE TABLE districts (
    district_id INT AUTO_INCREMENT PRIMARY KEY,
    district_name VARCHAR(100) NOT NULL UNIQUE
);

CREATE TABLE sectors (
    sector_id INT AUTO_INCREMENT PRIMARY KEY,
    district_id INT NOT NULL,
    sector_name VARCHAR(100) NOT NULL,
    FOREIGN KEY (district_id) REFERENCES districts(district_id),
    UNIQUE (district_id, sector_name)
);

CREATE TABLE cells (
    cell_id INT AUTO_INCREMENT PRIMARY KEY,
    sector_id INT NOT NULL,
    cell_name VARCHAR(100) NOT NULL,
    FOREIGN KEY (sector_id) REFERENCES sectors(sector_id),
    UNIQUE (sector_id, cell_name)
);

CREATE TABLE villages (
    village_id INT AUTO_INCREMENT PRIMARY KEY,
    cell_id INT NOT NULL,
    village_name VARCHAR(100) NOT NULL,
    FOREIGN KEY (cell_id) REFERENCES cells(cell_id),
    UNIQUE (cell_id, village_name)
);

CREATE TABLE users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(150) NOT NULL,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(20),
    role ENUM('admin', 'intore', 'family') NOT NULL DEFAULT 'family',
    sector_id INT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (sector_id) REFERENCES sectors(sector_id)
);

CREATE TABLE families (
    family_id INT AUTO_INCREMENT PRIMARY KEY,
    family_code VARCHAR(50) NOT NULL UNIQUE,
    village_id INT NOT NULL,
    head_member_id INT NULL,
    address VARCHAR(255),
    phone VARCHAR(20),
    registration_source ENUM('family', 'intore', 'admin') NOT NULL,
    created_by INT NULL,
    registered_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (village_id) REFERENCES villages(village_id),
    FOREIGN KEY (created_by) REFERENCES users(user_id) ON DELETE SET NULL
);

CREATE TABLE family_members (
    member_id INT AUTO_INCREMENT PRIMARY KEY,
    family_id INT NOT NULL,
    national_id VARCHAR(20) UNIQUE,
    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(100) NOT NULL,
    gender ENUM('Male', 'Female') NOT NULL,
    date_of_birth DATE NOT NULL,
    relationship_to_head VARCHAR(50) NOT NULL,
    martial_status VARCHAR(50),
    education_level VARCHAR(100),
    occupation VARCHAR(100),
    phone VARCHAR(20),
    is_head TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (family_id) REFERENCES families(family_id) ON DELETE CASCADE
);

ALTER TABLE families
ADD CONSTRAINT fk_family_head
FOREIGN KEY (head_member_id) REFERENCES family_members(member_id)
ON DELETE SET NULL;

ALTER TABLE users
ADD COLUMN family_id INT NULL,
ADD CONSTRAINT fk_user_family
FOREIGN KEY (family_id) REFERENCES families(family_id)
ON DELETE SET NULL;

CREATE TABLE performance_contracts (
    contract_id INT AUTO_INCREMENT PRIMARY KEY,
    family_id INT NOT NULL,
    contract_title VARCHAR(200) NOT NULL,
    contract_year YEAR NOT NULL,
    objectives TEXT,
    start_date DATE,
    end_date DATE,
    status ENUM('Draft', 'Active', 'Completed') NOT NULL DEFAULT 'Draft',
    created_by INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (family_id) REFERENCES families(family_id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES users(user_id) ON DELETE SET NULL,
    UNIQUE (family_id, contract_year)
);

CREATE TABLE individual_duties (
    duty_id INT AUTO_INCREMENT PRIMARY KEY,
    contract_id INT NOT NULL,
    member_id INT NOT NULL,
    duty_title VARCHAR(200) NOT NULL,
    description TEXT,
    target VARCHAR(255),
    due_date DATE,
    status ENUM('Pending', 'In Progress', 'Completed') NOT NULL DEFAULT 'Pending',
    progress_percentage TINYINT UNSIGNED NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (contract_id) REFERENCES performance_contracts(contract_id) ON DELETE CASCADE,
    FOREIGN KEY (member_id) REFERENCES family_members(member_id) ON DELETE CASCADE
);

CREATE TABLE shared_duties (
    shared_duty_id INT AUTO_INCREMENT PRIMARY KEY,
    contract_id INT NOT NULL,
    duty_title VARCHAR(200) NOT NULL,
    description TEXT,
    target VARCHAR(255),
    due_date DATE,
    status ENUM('Pending', 'In Progress', 'Completed') NOT NULL DEFAULT 'Pending',
    progress_percentage TINYINT UNSIGNED NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (contract_id) REFERENCES performance_contracts(contract_id) ON DELETE CASCADE
);

CREATE TABLE shared_duty_members (
    id INT AUTO_INCREMENT PRIMARY KEY,
    shared_duty_id INT NOT NULL,
    member_id INT NOT NULL,
    UNIQUE (shared_duty_id, member_id),
    FOREIGN KEY (shared_duty_id) REFERENCES shared_duties(shared_duty_id) ON DELETE CASCADE,
    FOREIGN KEY (member_id) REFERENCES family_members(member_id) ON DELETE CASCADE
);

CREATE TABLE activity_logs (
    log_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    action VARCHAR(100) NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE SET NULL
);

-- Nyagatare District and its 14 sectors. Each is inserted once.
INSERT INTO districts (district_name) VALUES ('Nyagatare');

INSERT INTO sectors (district_id, sector_name)
SELECT district_id, 'Gatunda' FROM districts WHERE district_name = 'Nyagatare';
INSERT INTO sectors (district_id, sector_name)
SELECT district_id, 'Karama' FROM districts WHERE district_name = 'Nyagatare';
INSERT INTO sectors (district_id, sector_name)
SELECT district_id, 'Karangazi' FROM districts WHERE district_name = 'Nyagatare';
INSERT INTO sectors (district_id, sector_name)
SELECT district_id, 'Katabagemu' FROM districts WHERE district_name = 'Nyagatare';
INSERT INTO sectors (district_id, sector_name)
SELECT district_id, 'Kiyombe' FROM districts WHERE district_name = 'Nyagatare';
INSERT INTO sectors (district_id, sector_name)
SELECT district_id, 'Matimba' FROM districts WHERE district_name = 'Nyagatare';
INSERT INTO sectors (district_id, sector_name)
SELECT district_id, 'Mimuli' FROM districts WHERE district_name = 'Nyagatare';
INSERT INTO sectors (district_id, sector_name)
SELECT district_id, 'Mukama' FROM districts WHERE district_name = 'Nyagatare';
INSERT INTO sectors (district_id, sector_name)
SELECT district_id, 'Musheli' FROM districts WHERE district_name = 'Nyagatare';
INSERT INTO sectors (district_id, sector_name)
SELECT district_id, 'Nyagatare' FROM districts WHERE district_name = 'Nyagatare';
INSERT INTO sectors (district_id, sector_name)
SELECT district_id, 'Rukomo' FROM districts WHERE district_name = 'Nyagatare';
INSERT INTO sectors (district_id, sector_name)
SELECT district_id, 'Rwempasha' FROM districts WHERE district_name = 'Nyagatare';
INSERT INTO sectors (district_id, sector_name)
SELECT district_id, 'Rwimiyaga' FROM districts WHERE district_name = 'Nyagatare';
INSERT INTO sectors (district_id, sector_name)
SELECT district_id, 'Tabagwe' FROM districts WHERE district_name = 'Nyagatare';

-- Add a default cell for each Nyagatare sector and the requested villages.
-- Replace the cell names later through Manage Locations if official cell
-- names are available.
INSERT INTO cells (sector_id, cell_name)
SELECT s.sector_id, 'Karama' FROM sectors s
JOIN districts d ON s.district_id = d.district_id
WHERE d.district_name = 'Nyagatare' AND s.sector_name = 'Karama';
INSERT INTO cells (sector_id, cell_name)
SELECT s.sector_id, 'Karangazi' FROM sectors s
JOIN districts d ON s.district_id = d.district_id
WHERE d.district_name = 'Nyagatare' AND s.sector_name = 'Karangazi';
INSERT INTO cells (sector_id, cell_name)
SELECT s.sector_id, 'Katabagemu' FROM sectors s
JOIN districts d ON s.district_id = d.district_id
WHERE d.district_name = 'Nyagatare' AND s.sector_name = 'Katabagemu';
INSERT INTO cells (sector_id, cell_name)
SELECT s.sector_id, 'Kiyombe' FROM sectors s
JOIN districts d ON s.district_id = d.district_id
WHERE d.district_name = 'Nyagatare' AND s.sector_name = 'Kiyombe';
INSERT INTO cells (sector_id, cell_name)
SELECT s.sector_id, 'Matimba' FROM sectors s
JOIN districts d ON s.district_id = d.district_id
WHERE d.district_name = 'Nyagatare' AND s.sector_name = 'Matimba';
INSERT INTO cells (sector_id, cell_name)
SELECT s.sector_id, 'Mimuli' FROM sectors s
JOIN districts d ON s.district_id = d.district_id
WHERE d.district_name = 'Nyagatare' AND s.sector_name = 'Mimuli';
INSERT INTO cells (sector_id, cell_name)
SELECT s.sector_id, 'Mukama' FROM sectors s
JOIN districts d ON s.district_id = d.district_id
WHERE d.district_name = 'Nyagatare' AND s.sector_name = 'Mukama';
INSERT INTO cells (sector_id, cell_name)
SELECT s.sector_id, 'Musheli' FROM sectors s
JOIN districts d ON s.district_id = d.district_id
WHERE d.district_name = 'Nyagatare' AND s.sector_name = 'Musheli';
INSERT INTO cells (sector_id, cell_name)
SELECT s.sector_id, 'Nyagatare' FROM sectors s
JOIN districts d ON s.district_id = d.district_id
WHERE d.district_name = 'Nyagatare' AND s.sector_name = 'Nyagatare';
INSERT INTO cells (sector_id, cell_name)
SELECT s.sector_id, 'Rukomo' FROM sectors s
JOIN districts d ON s.district_id = d.district_id
WHERE d.district_name = 'Nyagatare' AND s.sector_name = 'Rukomo';
INSERT INTO cells (sector_id, cell_name)
SELECT s.sector_id, 'Rwempasha' FROM sectors s
JOIN districts d ON s.district_id = d.district_id
WHERE d.district_name = 'Nyagatare' AND s.sector_name = 'Rwempasha';
INSERT INTO cells (sector_id, cell_name)
SELECT s.sector_id, 'Rwimiyaga' FROM sectors s
JOIN districts d ON s.district_id = d.district_id
WHERE d.district_name = 'Nyagatare' AND s.sector_name = 'Rwimiyaga';
INSERT INTO cells (sector_id, cell_name)
SELECT s.sector_id, 'Tabagwe' FROM sectors s
JOIN districts d ON s.district_id = d.district_id
WHERE d.district_name = 'Nyagatare' AND s.sector_name = 'Tabagwe';

INSERT INTO villages (cell_id, village_name)
SELECT c.cell_id, 'Kabeza' FROM cells c
JOIN sectors s ON c.sector_id = s.sector_id
WHERE s.sector_name = 'Karama' AND c.cell_name = 'Karama';
INSERT INTO villages (cell_id, village_name)
SELECT c.cell_id, 'Bugarama' FROM cells c
JOIN sectors s ON c.sector_id = s.sector_id
WHERE s.sector_name = 'Karangazi' AND c.cell_name = 'Karangazi';
INSERT INTO villages (cell_id, village_name)
SELECT c.cell_id, 'Urumuri' FROM cells c
JOIN sectors s ON c.sector_id = s.sector_id
WHERE s.sector_name = 'Katabagemu' AND c.cell_name = 'Katabagemu';
INSERT INTO villages (cell_id, village_name)
SELECT c.cell_id, 'Gahama' FROM cells c
JOIN sectors s ON c.sector_id = s.sector_id
WHERE s.sector_name = 'Kiyombe' AND c.cell_name = 'Kiyombe';
INSERT INTO villages (cell_id, village_name)
SELECT c.cell_id, 'Rugaga' FROM cells c
JOIN sectors s ON c.sector_id = s.sector_id
WHERE s.sector_name = 'Matimba' AND c.cell_name = 'Matimba';
INSERT INTO villages (cell_id, village_name)
SELECT c.cell_id, 'Nyagahita' FROM cells c
JOIN sectors s ON c.sector_id = s.sector_id
WHERE s.sector_name = 'Mimuli' AND c.cell_name = 'Mimuli';
INSERT INTO villages (cell_id, village_name)
SELECT c.cell_id, 'Kireranyana' FROM cells c
JOIN sectors s ON c.sector_id = s.sector_id
WHERE s.sector_name = 'Mukama' AND c.cell_name = 'Mukama';
INSERT INTO villages (cell_id, village_name)
SELECT c.cell_id, 'Kijojo' FROM cells c
JOIN sectors s ON c.sector_id = s.sector_id
WHERE s.sector_name = 'Musheli' AND c.cell_name = 'Musheli';
INSERT INTO villages (cell_id, village_name)
SELECT c.cell_id, 'Cyabaga' FROM cells c
JOIN sectors s ON c.sector_id = s.sector_id
WHERE s.sector_name = 'Nyagatare' AND c.cell_name = 'Nyagatare';
INSERT INTO villages (cell_id, village_name)
SELECT c.cell_id, 'Nyamirambo' FROM cells c
JOIN sectors s ON c.sector_id = s.sector_id
WHERE s.sector_name = 'Rukomo' AND c.cell_name = 'Rukomo';
INSERT INTO villages (cell_id, village_name)
SELECT c.cell_id, 'Uwinkiko' FROM cells c
JOIN sectors s ON c.sector_id = s.sector_id
WHERE s.sector_name = 'Rwempasha' AND c.cell_name = 'Rwempasha';
INSERT INTO villages (cell_id, village_name)
SELECT c.cell_id, 'Rukundo' FROM cells c
JOIN sectors s ON c.sector_id = s.sector_id
WHERE s.sector_name = 'Rwimiyaga' AND c.cell_name = 'Rwimiyaga';
INSERT INTO villages (cell_id, village_name)
SELECT c.cell_id, 'Gakamba' FROM cells c
JOIN sectors s ON c.sector_id = s.sector_id
WHERE s.sector_name = 'Tabagwe' AND c.cell_name = 'Tabagwe';
