# l11-multi-connection

A pending migration that creates its table on the second database (`fixture_second`); the migrations table stays on the default connection. After `--migrate CODE` the table is in `plf_fx_second`, the record in `plf_fx_main`.
