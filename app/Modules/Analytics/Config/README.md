# Config

Analytics reporting needs no settings of its own: periods and groupings come
from each request. A fixed analytics setting, such as a retention window for
aggregates, would belong in this folder as `analytics.php`, registered with
`mergeConfigFrom` in the module provider.
