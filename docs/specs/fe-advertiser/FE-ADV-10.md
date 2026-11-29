# FE-ADV-10 — Move a free ad into a package (issue #143)

## اللي اتعمل

نقل إعلان مجاني لباقة بتأكيد، وقسم مقيّد بيشرح للمستخدم المجاني ليه مقفول، والإعلان بيعرض حالته بعد النقل.

**الملفات:** `web/app/[locale]/my/ads/page.tsx`

## ليه

النقل بيستهلك مكان من الباقة.

## البدائل

نقل بدون تأكيد: مكلف.

## Acceptance criteria

- [x] The move asks for confirmation first
- [x] A restricted category tells a free user why it is locked
- [x] The ad shows the package state after the move

## التحقق

اتجرّب على التطبيق الشغّال بالـseed data (screenshots في الـPR)، والكود اتراجع.
