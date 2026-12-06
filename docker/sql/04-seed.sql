-- Testovací používatelia VybavTo
-- Heslo všetkých účtov: VybavTo2026!
-- Hash bol vytvorený pomocou PHP password_hash().

INSERT INTO users (name, email, password_hash, created_at)
VALUES ('Adam Test',
        'owner@vybavto.test',
        '$2y$12$.K6HESJpVRS9WMK4AwfLXOIUdcBSZvN6L9AFtg8fwcWGKFP6Dr/52',
        NOW()),
       ('Peter Test',
        'editor@vybavto.test',
        '$2y$12$.K6HESJpVRS9WMK4AwfLXOIUdcBSZvN6L9AFtg8fwcWGKFP6Dr/52',
        NOW()),
       ('Jana Test',
        'viewer@vybavto.test',
        '$2y$12$.K6HESJpVRS9WMK4AwfLXOIUdcBSZvN6L9AFtg8fwcWGKFP6Dr/52',
        NOW());

-- Ukážkový projekt VAII nastavíme ako tímový.

UPDATE projects
SET type = 'team'
WHERE name = 'VAII';

-- Adam bude vlastníkom ukážkových projektov.

INSERT INTO project_members (project_id, user_id, role)
SELECT p.id, u.id, 'owner'
FROM projects p
         CROSS JOIN users u
WHERE u.email = 'owner@vybavto.test'
  AND p.name IN ('VAII', 'MaS', 'POS');

-- Peter bude Editor projektu VAII.

INSERT INTO project_members (project_id, user_id, role)
SELECT p.id, u.id, 'editor'
FROM projects p
         CROSS JOIN users u
WHERE p.name = 'VAII'
  AND u.email = 'editor@vybavto.test';

-- Jana bude Viewer projektu VAII.

INSERT INTO project_members (project_id, user_id, role)
SELECT p.id, u.id, 'viewer'
FROM projects p
         CROSS JOIN users u
WHERE p.name = 'VAII'
  AND u.email = 'viewer@vybavto.test';
