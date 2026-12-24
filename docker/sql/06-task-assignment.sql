ALTER TABLE tasks
    ADD COLUMN assigned_member_id INT NULL,
    ADD CONSTRAINT fk_tasks_assigned_member
    FOREIGN KEY (assigned_member_id)
    REFERENCES project_members(id)
    ON DELETE SET NULL;

UPDATE tasks t
    JOIN projects p ON p.id = t.project_id
    JOIN project_members pm ON pm.project_id = p.id
    JOIN users u ON u.id = pm.user_id
    SET t.assigned_member_id = pm.id
WHERE p.name = 'VAII'
  AND (
    (t.title = 'Navrhnúť databázový model'
  AND u.email = 'owner@vybavto.test')
   OR
    (t.title = 'Implementovať správu úloh'
  AND u.email = 'editor@vybavto.test')
    );