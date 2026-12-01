# Config

Ad limits are not static settings: the media limits per category and funding
come from `Support/MediaLimits` and the free allowance from the Settings table,
because the Admin changes them without a deploy. A truly fixed ad setting
would belong in this folder as `ads.php`, registered with `mergeConfigFrom` in
the module provider.
