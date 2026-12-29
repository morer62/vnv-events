-- Apply after the existing recruitment schema. No existing account, assignment or application is changed.
CREATE TABLE IF NOT EXISTS vnv_staff_areas (
    area_key VARCHAR(48) NOT NULL PRIMARY KEY,
    label VARCHAR(100) NOT NULL,
    sort_order SMALLINT UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO vnv_staff_areas (area_key,label,sort_order) VALUES
    ('production','Event Production',1),
    ('hospitality','Gourmet & Hospitality',2),
    ('entertainment','Entertainment & Media',3),
    ('visual','Visual Experiences',4);

CREATE TABLE IF NOT EXISTS vnv_staff_roles (
    role_key VARCHAR(48) NOT NULL PRIMARY KEY,
    area_key VARCHAR(48) NOT NULL,
    label VARCHAR(100) NOT NULL,
    sort_order SMALLINT UNSIGNED NOT NULL,
    FOREIGN KEY (area_key) REFERENCES vnv_staff_areas (area_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO vnv_staff_roles (role_key,area_key,label,sort_order) VALUES
    ('production-crew','production','Production crew & event coordination',1),
    ('content-creator','production','Field content creator',2),
    ('sponsor-outreach','production','Sponsorship & partnerships',3),
    ('event-sales','production','Event sales',4),
    ('kitchen-captain','hospitality','Kitchen lead / captain',1),
    ('line-cook','hospitality','Cook & culinary support',2),
    ('bartender','hospitality','Bartender',3),
    ('service-captain','hospitality','Service captain & event servers',4),
    ('dj','entertainment','DJ',1),
    ('photographer','entertainment','Event photographer',2),
    ('videographer','entertainment','Event videographer',3),
    ('host','entertainment','MC & event entertainer',4),
    ('av-tech','entertainment','Sound & AV technician',5),
    ('floral-designer','visual','Floral designer',1),
    ('balloon-designer','visual','Balloon décor artist',2),
    ('decor-installer','visual','Décor & set installer',3);

CREATE TABLE IF NOT EXISTS vnv_candidate_access (
    id_owner INT NOT NULL,
    application_id BIGINT UNSIGNED NOT NULL,
    verification_hash CHAR(64) DEFAULT NULL,
    expires_at DATETIME DEFAULT NULL,
    password_hash VARCHAR(255) DEFAULT NULL,
    verified_at DATETIME DEFAULT NULL,
    activated_at DATETIME DEFAULT NULL,
    PRIMARY KEY (id_owner,application_id),
    UNIQUE KEY candidate_challenge (verification_hash),
    FOREIGN KEY (application_id) REFERENCES vnv_recruitment_applications (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS vnv_staff_role_reviews (
    id_owner INT NOT NULL,
    subject_key VARCHAR(32) NOT NULL,
    role_key VARCHAR(48) NOT NULL,
    status VARCHAR(24) NOT NULL,
    interview_at DATETIME DEFAULT NULL,
    updated_at DATETIME NOT NULL,
    PRIMARY KEY (id_owner,subject_key,role_key),
    KEY staff_role_filter (id_owner,role_key,status),
    FOREIGN KEY (role_key) REFERENCES vnv_staff_roles (role_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS vnv_staff_role_history (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    id_owner INT NOT NULL,
    subject_key VARCHAR(32) NOT NULL,
    role_key VARCHAR(48) NOT NULL,
    previous_status VARCHAR(24) DEFAULT NULL,
    status VARCHAR(24) NOT NULL,
    interview_at DATETIME DEFAULT NULL,
    actor_id INT DEFAULT NULL,
    created_at DATETIME NOT NULL,
    KEY staff_role_history (id_owner,subject_key,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS vnv_staff_availability (
    id_owner INT NOT NULL,
    user_id INT NOT NULL,
    weekly_schedule TEXT NOT NULL,
    updated_at DATETIME NOT NULL,
    PRIMARY KEY (id_owner,user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
