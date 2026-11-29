# FE-VIS-08 — Contact reveal with a return to the ad (issue #124)

## اللي اتعمل

الزائر المش مسجّل بيروح لتسجيل الدخول (next=) ويرجع للإعلان، والكشف بيعرض الأرقام من الـAPI، وكل ضغطة بتسجّل event.

**الملفات:** `web/components/ContactBox.tsx`

## ليه

الأرقام مبتتبعتش للزوار المجهولين، وعدّاد التواصل بيتحسب من الـevents.

## البدائل

تسجيل على الـclient بس: بيضيع لو القفل اتقفل قبل الـrequest.

## Acceptance criteria

- [x] A logged-out visitor is sent to sign in and returned to the ad
- [x] Revealing shows the numbers the API returns
- [x] Each action records its event

## التحقق

اتجرّب على التطبيق الشغّال بالـseed data (screenshots في الـPR)، والكود اتراجع.
