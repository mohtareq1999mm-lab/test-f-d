# FE-ADM-06 — Payment request review (issue #154)

## اللي اتعمل

الإثبات بيفتح من الطابور، القبول بيصدر الفاتورة، والرفض بيطلب سبب.

**الملفات:** `web/app/[locale]/admin/payments/page.tsx`

## ليه

القبول بيفعّل الاشتراك عند الـAPI.

## البدائل

قبول بدون عرض الإثبات: خطر.

## Acceptance criteria

- [x] The proof opens from the queue
- [x] Approving issues the invoice the API returns
- [x] Rejecting asks for a reason

## التحقق

اتجرّب على التطبيق الشغّال بالـseed data (screenshots في الـPR)، والكود اتراجع.
