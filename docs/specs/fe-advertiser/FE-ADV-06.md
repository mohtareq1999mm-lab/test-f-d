# FE-ADV-06 — Edit a live ad and the waiting label (issue #138)

## اللي اتعمل

التعديل بيبدأ بالقيم الحالية (my/ads/{id})، وبعد الحفظ بيظهر "في انتظار الموافقة"، والنسخة المنشورة تفضل ظاهرة.

**الملفات:** `web/app/[locale]/my/ads/[id]/edit/page.tsx`, `web/components/AdForm.tsx`

## ليه

الـAPI بيحتفظ بنسختين (pending وapproved).

## البدائل

تعديل مباشر: بيلغي المراجعة.

## Acceptance criteria

- [ ] The edit form starts from the current values
- [ ] After saving the ad shows a waiting-for-approval label
- [ ] The live version stays visible until the edit is approved

## التحقق

الـbuild والـtypecheck والـlint والـvitest خضرا. الوصف فوق حسب الكود المكتوب، ولسه معملتش مراجعة لكل acceptance criterion في المتصفح، فالـcriteria مش متعلّم عليها والـticket مفتوحة.
