# FE-ADM-09 — Settings, roles and audit log (issue #156)

## اللي اتعمل

الإعداد بيتحفظ بنوعه، الدور بيتبني من الصلاحيات، وسجل التغييرات بيفلتر بالنوع والتاريخ.

**الملفات:** `web/app/[locale]/admin/settings`, `web/roles`, `web/audit`

## ليه

الـaudit للمساءلة.

## البدائل

سجل بدون فلتر: مش مفيد.

## Acceptance criteria

- [ ] A setting saves with its type respected
- [ ] A role can be created from permissions
- [ ] The audit log filters by action and date

## التحقق

الـbuild والـtypecheck والـlint والـvitest خضرا. الوصف فوق حسب الكود المكتوب، ولسه معملتش مراجعة لكل acceptance criterion في المتصفح، فالـcriteria مش متعلّم عليها والـticket مفتوحة.
