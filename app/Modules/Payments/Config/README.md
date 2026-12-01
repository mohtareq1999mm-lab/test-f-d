# Config

Payment provider credentials and endpoints belong to the environment, so they
are read from `.env` through the provider's own configuration rather than
duplicated here. A fixed payments setting that is not a credential, such as a
webhook tolerance, would belong in this folder as `payments.php`, registered
with `mergeConfigFrom` in the module provider.
