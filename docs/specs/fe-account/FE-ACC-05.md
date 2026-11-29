# FE-ACC-05 — Notifications list and unread badge (issue #133)

## اللي اتعمل

العدّاد بيحسب غير المقروء، فتح التنبيه بيعلّمه مقروء، و"اقرأ الكل" بتصفّر العدّاد.

**الملفات:** `web/app/[locale]/my/notifications/page.tsx`, `web/components/Header.tsx`

## ليه

الـAPI فيه unread filter وread-all.

## البدائل

polling بدون filter: بيحمّل كل التنبيهات.

## Acceptance criteria

- [x] The badge counts the unread items
- [x] Opening an item marks it read
- [x] Mark all read clears the badge

## التحقق

اتجرّب على التطبيق الشغّال بالـseed data (screenshots في الـPR)، والكود اتراجع.
