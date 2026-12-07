DELIMITER ;
CREATE TABLE IF NOT EXISTS pug_texts (
    path VARCHAR(255) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    content LONGTEXT NOT NULL,
    PRIMARY KEY (path),
    CONSTRAINT chk_pug_texts_path CHECK (path REGEXP '^[A-Za-z0-9_%-][A-Za-z0-9_.%-]*(/[A-Za-z0-9_%-][A-Za-z0-9_.%-]*)*$')
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CALL fill_ds('pug_texts');
CALL fill_ds_column('pug_texts');

UPDATE ds SET title='Pug-Texte', searchfield='path', displayfield='path', sortfield='path'
WHERE table_name='pug_texts';

INSERT IGNORE INTO ds_column_list_label (table_name, column_name, language, label, xtype, position, hidden, active)
VALUES ('pug_texts', 'path', 'DE', 'Textschlüssel', 'gridcolumn', 0, 0, 1);

INSERT IGNORE INTO ds_column_form_label (table_name, column_name, language, label, xtype, position, hidden, active, allowempty)
VALUES
    ('pug_texts', 'path', 'DE', 'Textschlüssel', 'textfield', 0, 0, 1, 0),
    ('pug_texts', 'content', 'DE', 'Text / Markdown', 'textarea', 1, 0, 1, 1);

INSERT IGNORE INTO ds_access (`role`, table_name, `read`, `write`, `delete`, append, existsreal)
VALUES ('administration', 'pug_texts', 1, 1, 0, 1, 0);
