# Config

Packages are data the Admin manages, so their prices, durations and ad counts
are rows, not settings. The values around them that do vary (reminder timing,
grace handling) are business rules in the module's services. A fixed package
setting would belong in this folder as `packages.php`, registered with
`mergeConfigFrom` in the module provider.
