# FE-ADM-11 — Placement: queue, home sections and overrides (issue #158)

## اللي اتعمل

الطابور بيتعاد ترتيبه ويتثبّت، قسم الهوم بيتخفي أو يتحرك، وإضافة override.

**الملفات:** `web/app/[locale]/admin/placement/page.tsx`

## ليه

الأدمن بيتحكم في الهوم.

## البدائل

ترتيب ثابت: مرفوض.

## Acceptance criteria

- [ ] The queue can be reordered and pinned
- [ ] A section can be hidden or reordered
- [ ] An override placement can be added

## التحقق

الـbuild والـtypecheck والـlint والـvitest خضرا. الوصف فوق حسب الكود المكتوب، ولسه معملتش مراجعة لكل acceptance criterion في المتصفح، فالـcriteria مش متعلّم عليها والـticket مفتوحة.
