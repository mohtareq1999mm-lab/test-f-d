# Config

Which search engine serves the queries is an environment choice (the
`SCOUT_DRIVER` env var), not a module setting. A fixed search setting, such as
a results-per-page bound, would belong in this folder as `search.php`,
registered with `mergeConfigFrom` in the module provider.
