# Config

Coupons are data the Admin creates, and their rules (usage limits, validity
windows) are columns on the coupon itself. No coupon setting is global today.
If one appears, such as a platform-wide usage cap, it would belong in this
folder as `coupons.php`, registered with `mergeConfigFrom` in the module
provider.
