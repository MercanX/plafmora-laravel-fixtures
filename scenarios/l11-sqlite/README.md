# l11-sqlite

`database/database.sqlite` (an empty SQLite file) is in Git. With `DB_CONNECTION=sqlite` the deploy must stop; after `--add-file database/database.sqlite` it passes (L11). With the file kept as a permanent file, the log notes that the folder should be permanent (B15).
