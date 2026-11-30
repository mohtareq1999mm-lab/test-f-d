# Catalog — الأقسام والحقول والمناطق

`app/Modules/Catalog/`

## المسؤولية

شجرة الأقسام، الحقول اللي كل قسم بيسألها وخياراتها، أنواع الحقول، والمناطق.
وده اللي بيحدد شكل أي إعلان.

## الطبقات

**الـProvider** (1)

- `CatalogServiceProvider`

**الـRoutes** (1)

- `api`

**الموديلز** (5)

- `Category`
- `CategoryField`
- `CategoryFieldOption`
- `FieldType`
- `Location`

**الـActions** (6)

- `CreateCategory`
- `CreateLocation`
- `DeleteCategory`
- `DeleteLocation`
- `ReorderCategories`
- `ReorderLocations`

**الخدمات** (4)

- `CategoryFieldService`
- `CategoryMediaRules`
- `CategoryService`
- `LocationService`

**Support** (4)

- `AdUsage`
- `CategoryFieldResolver`
- `HasTree`
- `NoAdsYet`

**عقود الـRepositories** (3)

- `CategoryRepository`
- `FieldTypeRepository`
- `LocationRepository`

**تنفيذ الـRepositories** (3)

- `EloquentCategoryRepository`
- `EloquentFieldTypeRepository`
- `EloquentLocationRepository`

**Controllers** (6)

- `Admin/CategoryController`
- `Admin/CategoryFieldController`
- `Admin/FieldTypeController`
- `Admin/LocationController`
- `CategoryController`
- `LocationController`

**FormRequests** (5)

- `Admin/CategoryFieldUpdateRequest`
- `Admin/CategoryReorderRequest`
- `Admin/CategoryStoreRequest`
- `Admin/LocationReorderRequest`
- `Admin/LocationStoreRequest`

**Resources** (3)

- `CategoryFieldResource`
- `CategoryResource`
- `LocationResource`

**الـmigrations** (7)

- `2026_11_28_240000_create_categories_table`
- `2026_11_28_241000_create_field_types_table`
- `2026_11_28_242000_create_category_fields_table`
- `2026_11_28_243000_create_category_field_options_table`
- `2026_11_28_244000_create_locations_table`
- `2026_11_29_000000_drop_media_limits_from_category_fields`
- `2026_11_29_023000_add_is_restricted_to_categories_table`

**الـseeders** (1)

- `FieldTypesSeeder`

**اختبارات Feature** (5)

- `CategoriesTest`
- `FieldChangesTest`
- `InheritedFieldsTest`
- `LocationsTest`
- `MediaLimitsTest`

## ملاحظات

- `CategoryFieldService` لسه بيملك `create` و`update` و`hide`؛ الـActions اللي اتعملت للأقسام والمناطق بس.
- `CategoryFieldResolver` بيجاوب من الـrelation لو كانت محمّلة، وبيعمل query لو مش محمّلة. ده اللي خلّى صفحة الإعلانات ما تسألش عن الحقول لكل إعلان.
- `CategoryMediaRules` بيفصل قواعد الصور عن الخدمة نفسها عشان الـvalidation والـendpoint يستخدموا نفس الأرقام.
- ترتيب الحقول والخيارات بيتحفظ في `position`، وإعادة الترتيب بتمشي في `ReorderCategories` و`ReorderLocations`.

المجموع: 54 ملف PHP.
