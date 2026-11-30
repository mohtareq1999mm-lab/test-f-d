# Reviews — التقييمات والبلاغات

`app/Modules/Reviews/`

## المسؤولية

تقييم الإعلان والمعلن، شروط مين يحق له يقيّم، المودريشن، والبلاغات وأسبابها.

## الطبقات

**الـProvider** (1)

- `ReviewsServiceProvider`

**الـRoutes** (1)

- `api`

**الموديلز** (3)

- `Report`
- `ReportReason`
- `Review`

**Enums** (2)

- `ReportStatus`
- `ReviewStatus`

**الـActions** (11)

- `ApproveReview`
- `ApproveReviews`
- `BulkDecision`
- `Eligible`
- `HandleReport`
- `RefreshCounts`
- `RejectReview`
- `RejectReviews`
- `ReportAd`
- `SubmitReview`
- `UpdateReview`

**الخدمات** (2)

- `ReportService`
- `ReviewService`

**عقود الـRepositories** (3)

- `ReportReasonRepository`
- `ReportRepository`
- `ReviewRepository`

**تنفيذ الـRepositories** (3)

- `EloquentReportReasonRepository`
- `EloquentReportRepository`
- `EloquentReviewRepository`

**Controllers** (5)

- `Admin/AdminReportController`
- `Admin/AdminReportReasonController`
- `Admin/AdminReviewController`
- `ReportController`
- `ReviewController`

**FormRequests** (10)

- `Admin/AdminReportHandleRequest`
- `Admin/AdminReportIndexRequest`
- `Admin/AdminReportSuspendRequest`
- `Admin/AdminReviewBulkApproveRequest`
- `Admin/AdminReviewBulkRejectRequest`
- `Admin/AdminReviewIndexRequest`
- `Admin/AdminReviewRejectRequest`
- `ReportStoreRequest`
- `ReviewStoreRequest`
- `ReviewUpdateRequest`

**Resources** (3)

- `ReportReasonResource`
- `ReportResource`
- `ReviewResource`

**الـmigrations** (1)

- `2026_11_29_090000_create_reviews_and_reports_tables`

**اختبارات Feature** (2)

- `ReportsTest`
- `ReviewsTest`

## ملاحظات

- `ReviewService` لسه بيملك `bulkApprove` و`bulkReject`؛ التقييم الفردي بقى Actions.
- `Eligible` هو شرط الحق في التقييم: لازم يكون فيه تواصل مسجّل على الإعلان، ومش صاحب الإعلان، وتقييم واحد لكل مستخدم لكل إعلان.
- `RefreshCounts` بيفصل عدّادات التقييم عن مسار المودريشن عشان يتنادى من أكتر من مكان.
- البلاغات في نفس الوحدة لأنها بتخص التقييم: `HandleReport` بيقرر التعليق أو الرفض.

المجموع: 47 ملف PHP.
