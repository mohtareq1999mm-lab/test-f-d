# PRODUCT.md

## Product
4-DEAL is a classified-ads platform for the Egyptian market. Visitors browse and search ads without an account. Advertisers publish ads, buy a package by bank or wallet transfer with proof of payment, and track their ads. Admins review ads, payments, reviews and reports.

## Users and jobs
- **Visitor:** find a car, flat or device quickly, read the ad, contact the advertiser.
- **Advertiser:** publish an ad within the package rights, pay, see status and invoices.
- **Admin / moderator:** clear the review queue, check payments, handle reports, set placement.

## Platform and language
- Web, mobile first. Arabic (RTL) is the primary language, English is secondary.
- Arabic copy uses a simple Egyptian voice. Technical terms stay in English where people use them.

## Constraints
- Payments are manual: the user uploads proof, an admin approves it, then an invoice is issued.
- Package settings decide image limits and ad rights. Defaults live in the settings table.
- A live ad must be paused before delete. New or edited content waits as a draft until approved.
- Accessibility: labelled form fields, one h1 per page, visible focus, no horizontal scroll at 390px.

## Open decisions
- Google sign-in needs a real client id from the owner.
