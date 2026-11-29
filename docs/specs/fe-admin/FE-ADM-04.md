# FE-ADM-04 — Review moderation queue (issue #151)

## اللي اتعمل

طابور التقييمات، قبول ورفض بيحدّث الصف، والعملية الجماعية بتعرض كام واحد اتغيّر.

**الملفات:** `web/app/[locale]/admin/reviews/page.tsx`

## ليه

الـAPI بيرجّع العدد.

## البدائل

عملية فردية بس: بطيئة.

## Acceptance criteria

- [x] The queue shows the pending reviews
- [x] Approve and reject update the row
- [x] The bulk action reports how many changed

## التحقق

اتجرّب على التطبيق الشغّال بالـseed data (screenshots في الـPR)، والكود اتراجع.
