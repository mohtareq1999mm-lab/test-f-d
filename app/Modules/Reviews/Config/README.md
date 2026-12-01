# Config

Review rules are fixed in code where they are enforced (the rating range, one
review per ad per account). No review setting is meant to change at runtime
today. If one becomes tunable, such as a maximum review length, it would
belong in this folder as `reviews.php`, registered with `mergeConfigFrom` in
the module provider.
