# FE-ADM-07 — Categories, fields and locations (issue #153)

## اللي اتعمل

إنشاء وتعديل وإخفاء قسم، إضافة حقل بنوعه وخياراته، وتعديل شجرة المناطق.

**الملفات:** `web/app/[locale]/admin/categories`, `web/app/[locale]/admin/locations`

## ليه

الأدمن بيبني الأقسام بدون كود.

## البدائل

أقسام في الكود: مرفوض.

## Acceptance criteria

- [ ] A category can be created, renamed and hidden
- [ ] A field can be added with its type and options
- [ ] A location tree can be edited

## التحقق

الـbuild والـtypecheck والـlint والـvitest خضرا. الوصف فوق حسب الكود المكتوب، ولسه معملتش مراجعة لكل acceptance criterion في المتصفح، فالـcriteria مش متعلّم عليها والـticket مفتوحة.
