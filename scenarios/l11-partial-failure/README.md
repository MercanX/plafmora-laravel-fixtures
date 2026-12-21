# l11-partial-failure

The migration creates `fixture_partial`, then fails. After the run the table exists but the migration is not marked as run (B2 M6). Restore the database snapshot afterwards.
