# FE-ADM-09 — Settings, roles and audit log (issue #156)

## اللي اتعمل

الإعداد بيتحفظ بنوعه، الدور بيتبني من الصلاحيات، وسجل التغييرات بيفلتر بالنوع والتاريخ.

**الملفات:** `web/app/[locale]/admin/settings`, `web/roles`, `web/audit`

## ليه

الـaudit للمساءلة.

## البدائل

سجل بدون فلتر: مش مفيد.

## Acceptance criteria

- [x] A setting saves with its type respected
- [x] A role can be created from permissions
- [x] The audit log filters by action and date

## التحقق

اتجرّب على التطبيق الشغّال بالـseed data (screenshots في الـPR)، والكود اتراجع.
