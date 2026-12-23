ALTER TABLE tasks
    ADD COLUMN assigned_member_id INT NULL,
    ADD CONSTRAINT fk_tasks_assigned_member
    FOREIGN KEY (assigned_member_id)
    REFERENCES project_members(id)
    ON DELETE SET NULL;