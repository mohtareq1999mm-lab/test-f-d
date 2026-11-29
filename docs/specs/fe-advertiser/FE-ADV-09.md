# FE-ADV-09 — Advertiser dashboard (issue #141)

## اللي اتعمل

اللوحة بتقرا /my/dashboard، كل إعلان بمشاهداته وتواصله، والباقة الفعالة بتاريخ انتهائها والمتبقي.

**الملفات:** `web/app/[locale]/my/page.tsx`

## ليه

أرقام واحدة من الـAPI.

## البدائل

عدّ من الـlists: بطيء.

## Acceptance criteria

- [x] The dashboard reads `/my/dashboard`
- [x] Each ad shows its views and contact counts
- [x] The active package shows its end date and remaining ads

## التحقق

اتجرّب على التطبيق الشغّال بالـseed data (screenshots في الـPR)، والكود اتراجع.
