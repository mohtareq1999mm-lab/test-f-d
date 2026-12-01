# Config

The catalog needs no settings of its own: categories and locations are data in
the database, and the platform-wide values it uses (locales, currency,
business timezone) live in `Core/Config/core.php`. A catalog-specific setting,
such as a maximum category depth, would belong in this folder as
`catalog.php`, registered with `mergeConfigFrom` in the module provider.
