Backlog Completion Addendum
Product: Advertising & Services Subscription Platform
Release: Release 1 — MVP
Document: Backlog Completion Addendum
Baseline: Consolidated Requirements Baseline and Existing Backlog EP-01–EP-23
Date: November 2, 2026
Languages: English and Arabic
Status: Additive completion backlog — existing IDs remain unchanged

1. Backlog Continuity Rules
This document extends the existing backlog. It does not replace the original 23 Epics or 62 User Stories.
1.1 Existing Backlog
The existing backlog remains:
Epics: EP-01 to EP-23
Parent User Stories: US-001 to US-062
1.2 New Backlog IDs
The new work starts from:
Epics: EP-24 to EP-27
Parent User Stories: US-063 onward
Child subtasks use the parent User Story ID as their prefix.
Example:
US-063 — Parent User Story
US-063-PROD-01 — Product / Business Analysis subtask
US-063-QA-01 — Requirements Validation subtask
The child task must remain linked to its parent. Do not create standalone subtasks without a parent User Story.
1.3 Status and Estimation
All new work starts with:
Status: Backlog
Estimate: Not Estimated
Sprint: Not Scheduled
Assignee: Unassigned
No task should be marked Done based only on this document. Completion requires implementation or an approved decision artifact, together with the relevant evidence.
1.4 Important Decision Rule
The Open Decision stories in EP-24 are decision and requirements-closure tasks. They do not authorize developers to invent business rules.
A technical implementation story that depends on an unresolved decision must remain blocked until the decision is documented and approved.

2. EP-24 — Open Decisions and Requirements Closure
Epic ID: EP-24
Epic Name: Open Decisions and Requirements Closure
Priority: Critical
Objective: Close the outstanding business, operational, and technical decisions that affect implementation. Each decision must have an explicit outcome, rationale, affected requirements, and approval record.
Epic Acceptance Criteria
Every currently recorded Open Decision has an owner and a tracked resolution task.
Each decision has an approved outcome or is explicitly retained as unresolved.
The decision record explains the selected option and its impact on the affected User Stories.
No dependent implementation begins using an assumed answer.
The PRD, backlog, acceptance criteria, and relevant technical designs are updated after approval.
The decision history remains traceable.
US-063 — Define Published Listing Visibility During Edit Review
Priority: Critical
Type: Product Decision
PRD Reference: OI-01 — Published listing visibility while edited content is under review.
User Story:
As a platform stakeholder, I want to define what visitors see when an owner submits changes to an already published listing, so that the review process has predictable publication behavior.
Acceptance Criteria
The decision explicitly defines whether the last approved version remains publicly visible during edit review.
The decision defines which version is shown in the owner dashboard.
The decision defines what happens when the submitted edit is approved.
The decision defines what happens when the submitted edit is rejected or returned for changes.
The decision does not allow unapproved edited content to become publicly visible.
The existing listing ID and moderation history remain traceable.
The selected behavior is documented and approved before implementation.
Subtasks
US-063-PROD-01 — Document the available publication behavior options.
Describe the impact of retaining the previous approved version.
Describe the impact of temporarily hiding the listing.
Identify the effect on search indexing, owner experience, and listing analytics.
Acceptance Criteria: A comparison of the available options and their business consequences is documented.
US-063-PROD-02 — Obtain and record the final decision.
Record the selected option.
Record the rationale and approval.
Update the PRD and US-024 acceptance criteria accordingly.
Acceptance Criteria: One explicit, approved behavior is recorded and referenced by the affected backlog items.
US-063-QA-01 — Validate the updated moderation scenarios.
Prepare scenarios for edit submission, approval, rejection, and request for changes.
Confirm the scenarios follow the selected publication policy.
Acceptance Criteria: The test scenarios are traceable to the approved decision.
US-064 — Define Listing Rejection Retry and Expiration Rules
Priority: Critical
Type: Product Decision
PRD Reference: OI-02 — Rejection timer reset and maximum rejection attempts.
User Story:
As a platform stakeholder, I want to define the rejection retry policy, so that rejected listings have a consistent lifecycle and cannot remain indefinitely in an undefined state.
Acceptance Criteria
The policy defines whether editing and resubmitting a rejected listing resets the 48-hour soft-deletion timer.
The policy defines whether the maximum number of rejection attempts exists.
When a maximum exists, the policy defines the limit and the outcome after reaching it.
The policy distinguishes Rejected from Request Changes.
Existing behavior remains unchanged until the decision is approved.
The decision is reflected in the listing lifecycle and moderation acceptance criteria.
Subtasks
US-064-PROD-01 — Compare rejection lifecycle options.
Document timer reset alternatives.
Document unlimited versus limited retry alternatives.
Identify the operational and user-experience impact.
Acceptance Criteria: The available alternatives and their consequences are documented.
US-064-PROD-02 — Approve the rejection policy.
Record the selected timer behavior.
Record the selected retry policy.
Update the PRD and US-025.
Acceptance Criteria: The final policy is approved and unambiguous.
US-064-QA-01 — Build rejection lifecycle test scenarios.
Cover initial rejection.
Cover editing and resubmission.
Cover expiration.
Cover the maximum-attempt outcome, if applicable.
Acceptance Criteria: Every approved lifecycle branch has a test scenario.
US-065 — Define Comment Editing and Deletion Rules
Priority: High
Type: Product Decision
PRD Reference: OI-03 — Comment editing and deletion.
User Story:
As a platform stakeholder, I want to define who can edit or delete comments and under which conditions, so that comment moderation and ownership rules are enforceable.
Acceptance Criteria
The policy defines whether comment authors can edit their comments.
The policy defines whether comment authors can delete their comments.
The policy defines whether an edited comment requires Admin approval again.
The policy defines whether Admins can hide or delete comments.
The policy defines the effect of deleting the related listing.
The policy preserves the existing requirement that comments require Admin approval before publication.
No additional moderation power is assumed without approval.
Subtasks
US-065-PROD-01 — Document comment ownership and moderation options.
Identify author actions.
Identify Admin actions.
Identify the impact of editing on approval status.
Acceptance Criteria: A complete comment lifecycle proposal is documented.
US-065-PROD-02 — Approve the comment lifecycle.
Record author and Admin permissions.
Record the approval behavior after editing.
Update the PRD and US-041.
Acceptance Criteria: The final permissions and lifecycle are approved.
US-065-QA-01 — Validate comment permission scenarios.
Prepare tests for author, another user, and Admin.
Include approved, pending, and rejected comments.
Acceptance Criteria: Tests enforce the approved comment permissions.
US-066 — Define Review Retention After Listing Deletion
Priority: High
Type: Product Decision
PRD Reference: OI-04 — Historical review retention after listing deletion.
User Story:
As a platform stakeholder, I want to define how reviews are retained after the related listing is deleted, so that public visibility and historical records are handled consistently.
Acceptance Criteria
The decision defines whether reviews are permanently removed or retained internally.
The decision distinguishes public visibility from internal record retention.
The policy covers soft deletion and any applicable permanent deletion process.
The policy does not allow reviews for deleted listings to remain publicly visible where the baseline requires their removal.
The policy is consistent with privacy and retention requirements.
Subtasks
US-066-PROD-01 — Document review retention alternatives.
Compare deletion, internal retention, and anonymized retention where relevant.
Identify consequences for moderation history and analytics.
Acceptance Criteria: Retention alternatives and consequences are documented.
US-066-PROD-02 — Approve the review retention policy.
Record the final retention behavior.
Update the PRD and US-040.
Acceptance Criteria: The approved policy clearly distinguishes public display and retained records.
US-066-QA-01 — Define listing deletion review tests.
Cover listing soft deletion.
Cover listing removal from public display.
Cover the approved historical retention outcome.
Acceptance Criteria: The tests verify public visibility and internal retention separately.
US-067 — Define Interaction Analytics Deduplication
Priority: High
Type: Product Decision
PRD Reference: OI-05 — Interaction deduplication window.
User Story:
As a platform stakeholder, I want to define how repeated views and contact interactions are counted, so that analytics are meaningful and consistent.
Acceptance Criteria
The policy defines whether duplicate view events are suppressed.
The policy defines whether duplicate phone, WhatsApp, and external contact clicks are suppressed.
The policy defines the deduplication key or identity basis where appropriate.
The policy defines the time window for deduplication.
The policy distinguishes a recorded click from a confirmed conversation, sale, or service.
The policy is compatible with privacy and analytics retention requirements.
Subtasks
US-067-PROD-01 — Define the analytics counting rules.
Compare event-level and deduplicated counting.
Define the expected treatment of repeated events.
Identify how the rules affect advertiser analytics.
Acceptance Criteria: Counting alternatives and their impact are documented.
US-067-PROD-02 — Approve the deduplication policy.
Record the event types covered.
Record the deduplication window.
Record the selected identity or session basis.
Update US-039 and the analytics specification.
Acceptance Criteria: The final counting rules are explicit and approved.
US-067-QA-01 — Prepare analytics deduplication tests.
Cover repeated views.
Cover repeated contact clicks.
Cover events outside the approved deduplication window.
Acceptance Criteria: Test expectations follow the approved counting policy.
US-068 — Define Financial and Administrative Record Retention
Priority: Critical
Type: Product / Compliance Decision
PRD Reference: OI-06 — Financial and administrative retention periods.
User Story:
As a platform stakeholder, I want to define the retention policy for financial and administrative records, so that the platform does not delete records prematurely or retain them indefinitely without an approved basis.
Acceptance Criteria
The policy identifies the financial records covered.
The policy identifies the administrative and audit records covered.
The policy defines retention periods or the applicable rule for each record group.
The policy distinguishes financial retention from interaction analytics retention.
The policy defines any permitted archival or anonymization behavior.
The policy is approved before any automatic deletion process is implemented.
Subtasks
US-068-PROD-01 — Inventory retained record types.
Identify payment transactions, subscription records, proof submissions, coupon usage, audit records, and other relevant administrative records.
Identify dependencies between related records.
Acceptance Criteria: A record inventory and retention classification are documented.
US-068-PROD-02 — Approve retention periods and rules.
Record the approved policy for each record group.
Identify any external legal or accounting requirement that must be verified by the responsible stakeholder.
Update the PRD and data retention specification.
Acceptance Criteria: Each record group has an approved retention rule or is explicitly marked unresolved.
US-068-BE-01 — Design retention enforcement after policy approval.
Define archival and deletion boundaries.
Ensure protected financial and audit records are excluded from unrelated cleanup jobs.
Acceptance Criteria: The design enforces only approved retention rules and does not implement unapproved deletion.
US-068-QA-01 — Validate retention behavior.
Test eligible and ineligible records.
Test record relationships and protected records.
Acceptance Criteria: No record is removed before its approved retention condition is met.
US-069 — Define Lead and Conversion Metrics
Priority: High
Type: Product / Analytics Decision
PRD Reference: OI-07 — Lead and Conversion definitions.
User Story:
As a platform stakeholder, I want to define Lead and Conversion metrics, so that advertiser and Admin reports do not present unsupported or misleading business outcomes.
Acceptance Criteria
The decision defines whether a Lead is a recorded contact action or another explicitly measurable event.
The decision defines whether Conversion is included in Release 1.
The decision identifies the available evidence for every metric.
Phone, WhatsApp, and external contact clicks are not represented as confirmed conversations or sales.
Any metric that cannot be reliably measured is excluded or clearly labeled as an interaction metric.
Subtasks
US-069-PROD-01 — Document measurable analytics events.
List views and contact-click events.
Identify what the platform cannot observe.
Acceptance Criteria: Measurable and non-measurable outcomes are clearly separated.
US-069-PROD-02 — Approve metric definitions.
Define Lead, if included.
Define Conversion, if included.
Define metric labels and dashboard descriptions.
Update US-039, US-055, and US-056.
Acceptance Criteria: Every displayed metric has an approved definition and data source.
US-069-QA-01 — Validate dashboard metric accuracy.
Verify that events contribute only to the metrics for which they qualify.
Verify that unsupported sales or conversation claims are not displayed.
Acceptance Criteria: Dashboard outputs match the approved definitions.
US-070 — Define Detailed Tax Calculation Rules
Priority: Critical
Type: Commercial / Financial Decision
PRD Reference: OI-08 — Detailed tax policy.
User Story:
As a platform stakeholder, I want to define the detailed tax calculation and display rules, so that package prices and payment amounts are calculated consistently.
Acceptance Criteria
The policy confirms how the existing Admin tax enable/disable setting is applied.
The policy defines whether tax is included in or added to the displayed package price.
The policy defines calculation precision and rounding.
The policy defines whether coupons apply before or after tax.
The policy identifies any applicable jurisdiction, tax registration, or invoice requirement that must be verified by the responsible stakeholder.
The policy defines how the applied tax rate is preserved in a purchase snapshot.
No tax behavior is inferred from the basic tax toggle alone.
Subtasks
US-070-PROD-01 — Document tax calculation alternatives.
Compare tax-inclusive and tax-exclusive display.
Define the possible order of coupon and tax calculations.
Identify rounding and snapshot implications.
Acceptance Criteria: Calculation alternatives and their commercial impact are documented.
US-070-PROD-02 — Obtain financial policy approval.
Record the selected calculation formula.
Record the required display labels.
Record any applicable jurisdictional requirements confirmed by the responsible stakeholder.
Update US-016 and the pricing specification.
Acceptance Criteria: A complete approved tax policy is available before payment implementation is finalized.
US-070-BE-01 — Design deterministic price calculation after approval.
Define the calculation sequence.
Define decimal precision and rounding.
Define immutable purchase price and tax snapshots.
Acceptance Criteria: The design produces reproducible amounts and preserves the values used for each purchase.
US-070-QA-01 — Validate price and tax calculations.
Test tax enabled and disabled.
Test coupon combinations permitted by the policy.
Test rounding boundaries.
Acceptance Criteria: Calculated amounts and stored snapshots match approved examples.
US-071 — Define Reportable Entity Types and Moderation Outcomes
Priority: High
Type: Product Decision
PRD Reference: OI-09 — Report targets and handling beyond listings.
User Story:
As a platform stakeholder, I want to define which entities users can report and how each report type is handled, so that reporting is consistent and does not trigger unintended moderation actions.
Acceptance Criteria
The decision confirms whether Release 1 reports cover listings only or include additional entity types.
Each supported report target has an explicit reason list or reason policy.
The decision defines whether reports are handled through a common moderation queue.
Report counts alone do not automatically suspend a listing or account unless a separately approved rule defines otherwise.
The decision defines the expected Admin outcome and status tracking for supported reports.
Subtasks
US-071-PROD-01 — Inventory reportable entities.
Review listings, users, advertisers, reviews, comments, and other potential targets.
Identify operational requirements for each target.
Acceptance Criteria: A report-target matrix is documented.
US-071-PROD-02 — Approve Release 1 reporting scope.
Record supported targets.
Record reason and moderation rules.
Update the PRD and US-042.
Acceptance Criteria: Release 1 reporting scope is approved and explicit.
US-071-QA-01 — Validate report permissions and outcomes.
Test supported and unsupported report targets.
Test report submission and Admin handling.
Confirm that report volume alone does not cause an unapproved automatic suspension.
Acceptance Criteria: Tests reflect the approved reporting scope and moderation policy.
US-072 — Approve File Storage Provider and Administrative Configuration
Priority: High
Type: Technical / Product Decision
PRD Reference: OI-10 — Storage provider and Admin settings.
User Story:
As a platform stakeholder, I want to approve the file storage approach and its administrative configuration requirements, so that listing media and other uploaded files have a defined storage lifecycle.
Acceptance Criteria
The selected storage approach is documented.
The decision distinguishes application configuration from user-facing Admin settings.
The decision defines which storage controls, if any, are exposed in the Admin Portal.
The policy covers access control, upload limits, file deletion, and storage failures.
Provider-specific assumptions are not embedded in the application before approval.
Subtasks
US-072-ARCH-01 — Compare storage architecture options.
Identify supported storage approaches.
Compare operational complexity, security, scalability, and migration implications.
Acceptance Criteria: A provider-neutral architecture comparison is documented.
US-072-PROD-01 — Decide Admin configuration scope.
Identify which settings are safe and necessary for Admin configuration.
Separate operational secrets from ordinary Admin-editable settings.
Acceptance Criteria: An approved list of configurable settings and protected secrets is documented.
US-072-PROD-02 — Record the selected storage policy.
Record the selected provider or approved abstraction.
Record file access and deletion expectations.
Update US-029, US-049, and US-088 where relevant.
Acceptance Criteria: The storage decision is approved and traceable.
US-072-QA-01 — Validate storage requirements.
Define upload, retrieval, access denial, and deletion test cases.
Acceptance Criteria: Storage test cases reflect the approved security and lifecycle rules.
US-073 — Define Package-Granted Temporary Placement Activation
Priority: High
Type: Commercial / Product Decision
PRD Reference: OI-11 — Package entitlement activation mechanism.
User Story:
As a platform stakeholder, I want to define how a package-granted temporary category placement is activated, so that purchasing a package does not trigger an unintended placement behavior.
Acceptance Criteria
The decision distinguishes entitlement availability from actual placement activation.
The decision confirms whether activation is automatic or requires an explicit owner action or request.
The decision defines when the placement duration begins.
The decision defines what happens if the owner does not activate the entitlement.
The decision defines the behavior when the related subscription expires or becomes unavailable.
The decision preserves the distinction between Featured and Temporary Category Placement.
No activation mechanism is implemented before approval.
Subtasks
US-073-PROD-01 — Compare activation models.
Document automatic activation.
Document owner-initiated activation or request.
Compare capacity, duration, and user-experience consequences.
Acceptance Criteria: Activation options are documented without choosing one by assumption.
US-073-PROD-02 — Approve the activation lifecycle.
Record activation trigger.
Record duration start and expiry behavior.
Record ownership and subscription dependency rules.
Update US-034 and the placement specification.
Acceptance Criteria: The full entitlement-to-placement lifecycle is approved.
US-073-QA-01 — Prepare placement entitlement scenarios.
Cover entitlement availability without activation.
Cover the approved activation path.
Cover expiry and unavailable subscription scenarios.
Acceptance Criteria: Every approved activation state has a test scenario.
US-074 — Approve the Platform Timezone Identifier
Priority: High
Type: Platform Configuration Decision
PRD Reference: OI-12 — Exact timezone ID.
User Story:
As a platform stakeholder, I want to approve the platform's exact timezone identifier, so that displayed times, deadlines, scheduled jobs, and date-based rules are interpreted consistently.
Acceptance Criteria
A concrete IANA timezone identifier is approved.
The application stores timestamps in UTC.
The application converts timestamps for display and business-date calculations according to the approved platform timezone.
The same timezone is used consistently for subscription expiry, coupon dates, placement expiry, moderation timers, and notification schedules.
The policy defines how daylight-saving changes are handled through the timezone database.
The approved timezone is stored as configuration, not duplicated as hard-coded offsets.
Subtasks
US-074-PROD-01 — Confirm the business timezone.
Present the supported timezone identifier and its implications.
Obtain approval from the responsible stakeholder.
Acceptance Criteria: One exact IANA timezone identifier is recorded.
US-074-ARCH-01 — Define timezone handling.
Define UTC persistence.
Define conversion boundaries for display and business rules.
Define scheduled job behavior.
Acceptance Criteria: A single timezone handling standard is documented.
US-074-QA-01 — Prepare date and timezone tests.
Cover timestamps near midnight.
Cover date-boundary expiry.
Cover daylight-saving transitions when applicable to the selected timezone.
Acceptance Criteria: The test matrix verifies consistent timestamp interpretation.
US-075 — Approve Performance and Capacity Targets
Priority: High
Type: Non-Functional Requirements Decision
PRD Reference: OI-13 — Numeric performance and SLA targets.
User Story:
As a platform stakeholder, I want to define measurable performance and capacity targets, so that performance testing has an approved basis rather than arbitrary thresholds.
Acceptance Criteria
The decision identifies expected launch traffic and workload assumptions.
The decision defines measurable response-time targets for critical flows.
The decision defines search response expectations.
The decision defines relevant background processing expectations.
The decision defines availability or service-level expectations, if required.
The targets distinguish normal load from peak load.
Numeric targets are approved before they are used as release gates.
Subtasks
US-075-ARCH-01 — Document workload assumptions.
Identify expected concurrent users and request patterns.
Identify critical paths such as login, search, listing detail, subscription purchase, and Admin moderation.
Acceptance Criteria: Workload assumptions are documented and identify unknown values.
US-075-PROD-01 — Approve non-functional targets.
Define measurable performance and capacity targets.
Define the critical user journeys covered.
Acceptance Criteria: Every approved target has a measurement method and an owner.
US-075-QA-01 — Create the performance test plan.
Map approved targets to load and stress scenarios.
Identify the test environment requirements.
Acceptance Criteria: The test plan measures the approved targets without inventing additional release thresholds.

3. EP-25 — Localization, Bilingual Coverage, and RTL/LTR
Epic ID: EP-25
Epic Name: Localization and Bilingual Experience
Priority: High
Objective: Ensure that Arabic and English are supported consistently across the platform, including public pages, authenticated areas, Admin screens, system messages, and transactional communications.
Epic Acceptance Criteria
The platform supports Arabic and English.
Users can switch between supported languages.
Arabic screens use appropriate right-to-left behavior.
English screens use appropriate left-to-right behavior.
Translated content is available for all required platform-controlled content.
Missing translations follow an explicit fallback policy.
Language changes do not alter business data or permissions.
Both language directions are covered by UI testing.
US-076 — Implement Consistent Language Selection and Persistence
Priority: High
User Story:
As a platform user, I want to select Arabic or English and retain my language preference, so that I can use the platform consistently.
Acceptance Criteria
Arabic and English are selectable.
The selected language is preserved according to the approved preference strategy.
Language selection is available in the relevant public and authenticated interfaces.
The interface updates its translated labels and messages without changing underlying business data.
An explicit fallback is used when a translation is unavailable.
The selected language is not treated as an authorization or account-security control.
Subtasks
US-076-ARCH-01 — Define language preference handling.
Decide how the selected language is represented and persisted.
Define the behavior for unauthenticated visitors and authenticated users.
Acceptance Criteria: The language preference strategy is documented and consistent.
US-076-BE-01 — Implement language preference support.
Provide the required language resolution behavior.
Apply the approved persistence strategy.
Acceptance Criteria: The backend or application layer resolves the selected supported language consistently.
US-076-FE-01 — Implement the language selector.
Provide Arabic and English options.
Apply the selected language across the interface.
Acceptance Criteria: Users can switch between both languages and see the correct interface translations.
US-076-QA-01 — Test language selection and persistence.
Test public and authenticated usage.
Test page navigation and language switching.
Test the approved fallback behavior.
Acceptance Criteria: Language selection behaves consistently across supported interfaces.
US-077 — Implement RTL and LTR Layout Behavior
Priority: High
User Story:
As a platform user, I want the interface layout to match the selected language direction, so that Arabic and English are both readable and usable.
Acceptance Criteria
Arabic uses right-to-left layout behavior.
English uses left-to-right layout behavior.
Navigation, forms, labels, tables, dialogs, and dashboards respect the active direction.
Directional icons and alignment are handled correctly.
Mixed Arabic and English content remains readable.
Responsive layouts remain usable in both directions.
Direction is controlled by the active locale, not by manually reversing individual screens.
Subtasks
US-077-UX-01 — Define RTL/LTR design rules.
Document alignment, spacing, navigation, and directional component behavior.
Identify components requiring special handling.
Acceptance Criteria: An approved RTL/LTR design specification is available.
US-077-FE-01 — Implement direction-aware layout behavior.
Apply the correct document direction.
Handle navigation, forms, tables, and dialogs.
Handle directional icons and component alignment.
Acceptance Criteria: Shared components render correctly in both directions.
US-077-QA-01 — Test RTL/LTR visual behavior.
Test key pages in Arabic and English.
Test responsive breakpoints.
Test mixed-language content.
Acceptance Criteria: No critical direction, alignment, or usability defect remains in the approved UI scope.
US-078 — Ensure Bilingual Content Management and Translation Coverage
Priority: High
User Story:
As an Admin, I want platform-managed content to support Arabic and English, so that users receive consistent localized information.
Acceptance Criteria
Supported platform-managed content has the required Arabic and English values.
Content management workflows can identify missing translations.
Category names and descriptions support both languages where applicable.
Package names and descriptions support both languages.
CMS pages, FAQs, homepage sections, and SEO content support both languages.
Admins can distinguish missing translation from intentionally empty optional content.
User-generated listing content remains separate from platform-managed translations.
Subtasks
US-078-BE-01 — Support bilingual managed-content data.
Review content models and APIs used by categories, packages, CMS, FAQ, and homepage sections.
Ensure the required language fields or translation mechanism are available.
Acceptance Criteria: Platform-managed content can be retrieved in the requested supported language.
US-078-FE-01 — Implement bilingual Admin content forms.
Provide Arabic and English fields where required.
Indicate missing translations.
Acceptance Criteria: Admins can enter and review both language versions.
US-078-UX-01 — Define translation completeness indicators.
Define how missing and incomplete translations are displayed.
Acceptance Criteria: Admins can identify incomplete bilingual content before publication.
US-078-QA-01 — Validate bilingual content coverage.
Test categories, packages, CMS, FAQs, homepage sections, and SEO fields.
Acceptance Criteria: All required managed-content areas support the approved bilingual behavior.
US-079 — Localize System Messages and Transactional Communications
Priority: High
User Story:
As a user, I want system messages and email notifications to use my supported language, so that important account, payment, subscription, and listing events are understandable.
Acceptance Criteria
Required transactional email templates support Arabic and English.
In-App notification content supports Arabic and English.
OTP communication follows the approved language behavior.
Validation and error messages are localized.
The message language follows the approved user-language resolution policy.
Notification content preserves the meaning of the original business event.
Localization does not change notification triggers or delivery rules.
Subtasks
US-079-BE-01 — Implement localized message resolution.
Resolve the applicable language for system messages.
Provide translated message content for required events.
Acceptance Criteria: The message layer returns the correct language for supported events.
US-079-FE-01 — Localize client-side validation and system messages.
Translate validation errors, notifications, and user-facing status messages.
Acceptance Criteria: Client-side messages follow the active language.
US-079-UX-01 — Review transactional message content.
Review wording, clarity, and direction for Arabic and English.
Acceptance Criteria: Approved localized message templates are available.
US-079-QA-01 — Test localized notifications and messages.
Cover account, OTP, payment, subscription, listing, and moderation events.
Acceptance Criteria: Both language versions display correctly and preserve the same business meaning.

4. EP-26 — Background Processing and Integration Reliability
Epic ID: EP-26
Epic Name: Background Processing and Integration Reliability
Priority: Critical
Objective: Make time-based operations, external integrations, and asynchronous processing reliable, observable, and safe against duplicate execution.
Epic Acceptance Criteria
Time-based business rules execute consistently.
Retryable failures do not silently lose required work.
Duplicate processing does not create duplicate business effects.
External integrations fail safely.
Failed jobs and integration events can be identified and investigated.
Existing business rules remain the source of truth.
Background processing does not independently change business states outside the authorized domain services.
US-080 — Implement Scheduled Domain Processing
Priority: Critical
PRD References: US-013, US-025, US-030, US-033, US-044, OI-12.
User Story:
As a platform operator, I want scheduled domain processes to execute reliably, so that expiration, reminder, and time-based lifecycle rules occur without requiring manual intervention.
Acceptance Criteria
Scheduled processing uses the approved platform timezone for business-date interpretation.
UTC remains the persistence standard for timestamps.
Subscription expiry follows the approved subscription lifecycle.
Listing expiry follows the approved subscription and listing lifecycle.
Featured and Temporary Category Placement expiry follow their respective entitlement rules.
Expiry reminders follow the approved schedule: 7 days, 3 days, 1 day, and at expiry.
Repeated execution does not duplicate notifications or business effects.
The scheduler does not bypass the responsible domain service or state-transition authority.
Subtasks
US-080-ARCH-01 — Design scheduled processing ownership.
Identify every time-based business process.
Identify its authoritative service and state transition.
Define execution frequency and safe retry behavior.
Acceptance Criteria: A scheduled-process inventory identifies the owner of each process.
US-080-BE-01 — Implement subscription and listing expiry processing.
Execute approved subscription expiry rules.
Apply the corresponding listing visibility behavior.
Acceptance Criteria: Expiry follows the approved lifecycle and does not extend subscriptions or transfer listings automatically.
US-080-BE-02 — Implement Featured and Placement expiry processing.
Execute the approved entitlement expiry behavior.
Preserve the distinction between Featured and Temporary Category Placement.
Acceptance Criteria: Expired entitlements are no longer treated as active.
US-080-BE-03 — Implement expiry reminder scheduling.
Schedule the approved reminder milestones.
Prevent duplicate reminders for the same milestone.
Acceptance Criteria: Each required reminder is generated once per applicable subscription and milestone.
US-080-QA-01 — Test scheduled domain processing.
Test boundary dates and repeated scheduler runs.
Test expired and non-expired records.
Test timezone boundaries.
Acceptance Criteria: Repeated and delayed execution does not produce invalid state transitions or duplicate business effects.
US-081 — Implement Reliable Queue Processing and Failure Recovery
Priority: High
User Story:
As a platform operator, I want asynchronous jobs to be processed reliably, so that temporary failures do not permanently lose notifications or other required background work.
Acceptance Criteria
Background jobs have explicit success and failure outcomes.
Retryable failures use a controlled retry policy.
Non-retryable failures are not retried indefinitely.
Permanently failed jobs can be identified and investigated.
Retrying a job does not duplicate its business effect.
Critical domain state changes remain protected by their authoritative services.
Queue monitoring exposes failures and processing health.
Subtasks
US-081-ARCH-01 — Define queue reliability rules.
Classify retryable and non-retryable job failures.
Define retry limits and failure handling.
Define how failed jobs are surfaced for investigation.
Acceptance Criteria: A queue reliability policy is documented.
US-081-BE-01 — Implement controlled retry behavior.
Apply the approved retry policy.
Prevent uncontrolled retry loops.
Acceptance Criteria: Jobs retry only under the approved conditions.
US-081-BE-02 — Implement safe failure handling.
Record permanent failures.
Preserve sufficient diagnostic information.
Provide a controlled recovery path where appropriate.
Acceptance Criteria: Failed jobs can be identified without silently changing business records.
US-081-QA-01 — Test queue failure and recovery.
Simulate temporary failure.
Simulate permanent failure.
Execute repeated delivery attempts.
Acceptance Criteria: Retry behavior is predictable and duplicate business effects are prevented.
US-082 — Implement OTP and Email Provider Resilience
Priority: High
PRD References: US-002, US-043, US-045.
User Story:
As a user, I want verification and required email communications to be delivered reliably, so that I can complete account and platform workflows despite temporary provider failures.
Acceptance Criteria
OTP delivery uses the configured providers.
The approved provider fallback and circuit-breaker behavior is enforced.
OTP validation remains independent from provider delivery.
An unavailable provider does not result in a falsely successful delivery status.
Email delivery failures are recorded and handled according to the retry policy.
OTP expiry, attempt limits, and purpose-specific validation remain enforced.
Provider credentials are not exposed to users or ordinary Admin interfaces.
Subtasks
US-082-ARCH-01 — Define provider failure handling.
Define provider health and failover behavior.
Define when a circuit breaker opens, recovers, and switches provider.
Acceptance Criteria: Provider resilience rules are documented.
US-082-BE-01 — Implement OTP provider resilience.
Integrate approved provider routing and failover.
Preserve OTP purpose, expiry, and validation rules.
Acceptance Criteria: Provider failure does not bypass OTP verification or falsely mark delivery as successful.
US-082-BE-02 — Implement email delivery recovery.
Apply retry and failure tracking.
Preserve notification identity to prevent duplicate business notifications.
Acceptance Criteria: Email delivery failure is observable and handled according to policy.
US-082-QA-01 — Test provider failure scenarios.
Test primary provider failure.
Test fallback provider behavior.
Test circuit-breaker recovery.
Test expired and already-used OTPs.
Acceptance Criteria: Provider failure never weakens OTP security or creates invalid account verification.
US-083 — Implement Reliable Payment Callback and Webhook Processing
Priority: Critical
PRD References: US-014, US-015, US-061.
User Story:
As a platform operator, I want payment callbacks and webhooks to be processed securely and idempotently, so that verified payment events produce the correct purchase outcome exactly once.
Acceptance Criteria
Incoming payment events are authenticated or verified according to the provider's supported mechanism.
The backend does not trust frontend payment success claims.
Duplicate callbacks do not duplicate payment completion or subscription activation.
Invalid events cannot activate subscriptions.
Provider timeouts and repeated delivery are handled safely.
Payment completion uses the authoritative payment and subscription services.
The original provider event and processing outcome are traceable.
Payment state transitions remain consistent with the approved purchase lifecycle.
Subtasks
US-083-ARCH-01 — Define payment event processing flow.
Document callback and webhook entry points.
Define verification, idempotency, and completion boundaries.
Identify the authoritative services responsible for state changes.
Acceptance Criteria: An approved payment event flow is documented.
US-083-BE-01 — Implement secure event verification.
Verify provider events.
Reject invalid or unverifiable events.
Acceptance Criteria: Only valid provider-confirmed events can enter the payment completion flow.
US-083-BE-02 — Implement idempotent event handling.
Identify duplicate provider events.
Prevent repeated payment completion and subscription activation.
Acceptance Criteria: Reprocessing the same provider event produces no duplicate business effect.
US-083-BE-03 — Implement payment failure observability.
Record verification and processing outcomes.
Preserve diagnostic references.
Acceptance Criteria: Failed and rejected events can be investigated without exposing secrets.
US-083-QA-01 — Test payment event scenarios.
Test valid, invalid, duplicated, delayed, and out-of-order events.
Test provider timeout and retry scenarios.
Acceptance Criteria: Payment state and subscription entitlement remain correct in every tested scenario.
US-084 — Implement Search Index Consistency and Recovery
Priority: High
PRD Reference: US-035, US-036, US-037.
User Story:
As a platform operator, I want the search index to remain consistent with the database, so that users do not receive stale or incorrect listing results.
Acceptance Criteria
The database remains the source of truth.
Eligible listing changes are propagated to the search index.
Ineligible, expired, suspended, or otherwise non-public listings are removed from public search according to the approved visibility rules.
Failed indexing operations are observable and recoverable.
Reprocessing does not corrupt the search index.
A controlled full or scoped reindexing process is available.
Search synchronization does not change listing business status.
Subtasks
US-084-ARCH-01 — Define search synchronization rules.
Map listing lifecycle events to indexing actions.
Identify the source-of-truth fields.
Define recovery and reconciliation behavior.
Acceptance Criteria: Each relevant listing state has a documented indexing outcome.
US-084-BE-01 — Implement reliable indexing updates.
Propagate approved listing changes.
Handle indexing failures.
Acceptance Criteria: Indexing failures are recoverable and do not alter database state.
US-084-BE-02 — Implement controlled reindexing.
Support a safe reindexing operation.
Prevent unauthorized or accidental production-wide destructive reindexing.
Acceptance Criteria: Reindexing can rebuild the index from authoritative database data.
US-084-QA-01 — Test index consistency.
Test listing publication and removal.
Test category and searchable-field changes.
Test failed updates and reindexing.
Acceptance Criteria: Search results reflect the approved database visibility and eligibility rules.
US-085 — Implement Analytics Retention and Cleanup Processing
Priority: High
PRD References: US-039, US-055, OI-05, OI-06, OI-07.
User Story:
As a platform operator, I want analytics data to follow the approved retention policy, so that detailed interaction data is not retained beyond its permitted lifecycle.
Acceptance Criteria
Detailed interaction data is retained during the applicable subscription period and for one month afterward.
After the approved retention period, detailed records are deleted or irreversibly aggregated according to the approved policy.
Aggregated analytics cannot be used to reconstruct deleted individual interaction records.
Financial and administrative records are not removed by analytics cleanup.
Cleanup is repeatable and safe.
Retention behavior follows the approved timezone and timestamp rules.
All cleanup operations are traceable.
Subtasks
US-085-ARCH-01 — Define analytics retention boundaries.
Identify detailed interaction records.
Identify permitted aggregate records.
Define the relationship to the subscription lifecycle.
Acceptance Criteria: A retention mapping is documented and approved.
US-085-BE-01 — Implement eligible analytics cleanup.
Find records beyond the approved retention condition.
Delete or irreversibly aggregate according to the approved policy.
Acceptance Criteria: Only eligible analytics records are affected.
US-085-BE-02 — Protect financial and administrative records.
Ensure cleanup boundaries exclude protected records.
Acceptance Criteria: Analytics cleanup cannot delete payment, subscription, or protected audit records.
US-085-QA-01 — Test analytics retention.
Test before, at, and after the retention boundary.
Test repeated cleanup execution.
Test financial and administrative record protection.
Acceptance Criteria: Cleanup follows the approved retention policy without affecting protected data.

5. EP-27 — Production Readiness and Operational Foundation
Epic ID: EP-27
Epic Name: Production Readiness and Operational Foundation
Priority: Critical
Objective: Prepare the application and its required runtime services for a controlled Release 1 deployment without assuming a specific hosting provider or infrastructure vendor.
Epic Acceptance Criteria
Required environments are configured consistently.
Secrets and sensitive configuration are protected.
Required application services are deployable and monitored.
Files and media use the approved storage approach.
Database backups and restoration are tested.
Deployments and migrations have a controlled recovery strategy.
Critical operational failures can be detected and investigated.
Release readiness is supported by evidence rather than assumptions.
US-086 — Establish Environment and Configuration Management
Priority: Critical
User Story:
As an engineering team, we want environment configuration to be explicit and secure, so that development, testing, staging, and production behave predictably.
Acceptance Criteria
Environment-specific configuration is separated from application code.
Secrets are not committed to source control.
Required configuration is documented.
Missing or invalid critical configuration produces a clear startup or health-check failure.
Production configuration cannot be accidentally replaced by development defaults.
Configuration values have a documented owner and source.
Sensitive values are never returned through public APIs or ordinary logs.
Subtasks
US-086-ARCH-01 — Define the environment configuration inventory.
Identify required application settings.
Identify external service credentials.
Identify operational settings such as timezone and queue configuration.
Acceptance Criteria: A configuration inventory identifies required, optional, and secret values.
US-086-BE-01 — Implement secure configuration loading.
Load values from the approved environment configuration mechanism.
Validate required settings.
Acceptance Criteria: The application fails safely when critical configuration is invalid or missing.
US-086-OPS-01 — Configure environment separation.
Define development, testing, staging, and production values where applicable.
Ensure environment secrets are isolated.
Acceptance Criteria: One environment cannot accidentally reuse another environment's production-sensitive configuration.
US-086-QA-01 — Validate configuration safety.
Test missing values.
Test invalid values.
Test secret exposure risks.
Acceptance Criteria: Sensitive configuration is protected and critical configuration failures are detectable.
US-087 — Configure Secure File and Media Storage
Priority: High
PRD References: US-029, US-072.
User Story:
As a platform operator, I want uploaded files and listing media to use the approved secure storage configuration, so that files are accessible only through permitted application behavior.
Acceptance Criteria
The implementation follows the approved storage decision.
Listing media is associated with the correct listing and owner.
Uploads enforce approved file types and size limits.
File access follows the approved public or protected visibility rules.
Removed or replaced media follows the approved deletion lifecycle.
Storage failures do not create falsely successful listing submissions.
Storage credentials are protected.
The implementation does not assume that a public file URL grants permission to access unrelated application records.
Subtasks
US-087-ARCH-01 — Finalize the storage integration design.
Apply the approved OI-10 decision.
Define storage access and URL behavior.
Acceptance Criteria: Storage design is consistent with the approved provider and access policy.
US-087-BE-01 — Implement media storage integration.
Store files through the approved abstraction or provider.
Associate stored files with the correct business records.
Acceptance Criteria: Upload and retrieval use the approved storage layer.
US-087-BE-02 — Implement file lifecycle handling.
Handle replacement and deletion.
Prevent orphaned files where possible.
Acceptance Criteria: File lifecycle actions are consistent with listing lifecycle operations.
US-087-SEC-01 — Enforce upload security controls.
Validate file type and size.
Apply content and access checks appropriate to the approved file policy.
Acceptance Criteria: Unsupported or unauthorized uploads are rejected safely.
US-087-QA-01 — Test storage and upload behavior.
Test valid and invalid files.
Test access restrictions.
Test replacement, deletion, and storage failure.
Acceptance Criteria: File storage behavior matches the approved access and lifecycle rules.
US-088 — Prepare Required Runtime Services
Priority: Critical
User Story:
As an engineering team, we want all required runtime services to be configured, so that the application can execute its core business workflows in the target environment.
Acceptance Criteria
The required database service is available.
The required search service is available.
Queue processing is configured.
Scheduled processing is configured.
Required outbound communication services are configured.
Service availability and configuration failures are detectable.
Runtime service versions and compatibility are documented.
The implementation does not assume an unapproved infrastructure provider.
Subtasks
US-088-ARCH-01 — Document runtime service dependencies.
List required services.
Document connectivity, configuration, and health requirements.
Acceptance Criteria: A runtime dependency map is available.
US-088-OPS-01 — Configure database and search connectivity.
Apply approved environment settings.
Validate service connectivity.
Acceptance Criteria: The application can connect to its required database and search service in the target environment.
US-088-OPS-02 — Configure queue and scheduler execution.
Configure queue workers.
Configure scheduled task execution.
Acceptance Criteria: Required background jobs can execute in the target environment.
US-088-OPS-03 — Configure outbound service connectivity.
Configure approved email and OTP providers.
Configure payment provider connectivity where applicable.
Acceptance Criteria: Required external service connectivity is verified without exposing credentials.
US-088-QA-01 — Run environment dependency checks.
Verify service connectivity.
Verify required runtime processes.
Verify behavior when a dependency is unavailable.
Acceptance Criteria: Required runtime dependencies are validated and failures are visible.
US-089 — Establish Database Backup and Restoration
Priority: Critical
User Story:
As a platform operator, I want database backup and restoration procedures, so that platform data can be recovered after an operational failure.
Acceptance Criteria
A database backup policy is documented.
Backup execution is automated or follows an approved controlled process.
Backups are stored according to the approved operational security policy.
Restoration steps are documented.
Restoration is tested in a non-production environment.
Sensitive backup files are protected.
Backup success and failure are observable.
Backup retention is not confused with business record retention.
Subtasks
US-089-OPS-01 — Define backup requirements.
Identify data requiring backup.
Define frequency and retention with the responsible operator.
Identify encryption and access requirements.
Acceptance Criteria: An approved backup policy is documented.
US-089-OPS-02 — Implement database backups.
Configure the approved backup mechanism.
Record backup outcomes.
Acceptance Criteria: A valid backup can be produced and its outcome can be verified.
US-089-OPS-03 — Document and test restoration.
Document restoration steps.
Restore a backup in a non-production environment.
Acceptance Criteria: The restoration procedure is successfully tested and recorded.
US-089-QA-01 — Verify backup integrity.
Validate backup accessibility.
Validate restored database availability and integrity.
Acceptance Criteria: The tested backup can restore a usable database state.
US-090 — Establish Controlled Deployment and Rollback
Priority: Critical
User Story:
As an engineering team, we want a controlled deployment process, so that releases can be deployed, validated, and recovered safely.
Acceptance Criteria
Deployment steps are documented and repeatable.
Required migrations and release tasks are identified.
Destructive migration risks are reviewed before production deployment.
The release process defines how application and database compatibility is maintained.
A rollback or recovery strategy is documented for each release.
The deployment process includes post-deployment health checks.
Production secrets are not embedded in deployment artifacts.
A release is not considered successful until its required checks pass.
Subtasks
US-090-ARCH-01 — Define the release deployment strategy.
Document application deployment steps.
Identify database migration dependencies.
Identify rollback limitations.
Acceptance Criteria: A deployment and recovery strategy is approved.
US-090-OPS-01 — Implement the deployment pipeline or controlled procedure.
Automate repeatable steps where supported.
Separate build, deployment, and verification stages.
Acceptance Criteria: The approved deployment process is repeatable and documented.
US-090-BE-01 — Review database migration safety.
Identify destructive or compatibility-sensitive migrations.
Define safe execution order.
Acceptance Criteria: Production migrations have a reviewed execution and recovery plan.
US-090-QA-01 — Validate deployment and recovery.
Deploy to a non-production environment.
Run post-deployment checks.
Test the documented recovery procedure where feasible.
Acceptance Criteria: Deployment evidence and recovery limitations are documented.
US-091 — Implement Operational Monitoring and Diagnostics
Priority: High
User Story:
As a platform operator, I want operational failures and critical service health to be visible, so that production problems can be identified and investigated.
Acceptance Criteria
Application errors are recorded with useful diagnostic context.
Secrets and sensitive user data are not exposed in logs.
Queue and scheduled-job failures are observable.
Payment integration failures are observable.
Search and storage failures are observable.
Critical service health can be checked.
Monitoring alerts use approved thresholds.
Monitoring does not expose private user or payment information to unauthorized roles.
Subtasks
US-091-ARCH-01 — Define monitoring requirements.
Identify critical services and workflows.
Identify required health indicators and error categories.
Acceptance Criteria: A monitoring coverage matrix is documented.
US-091-BE-01 — Implement structured application diagnostics.
Record relevant errors and operational events.
Apply sensitive-data redaction.
Acceptance Criteria: Errors are diagnosable without exposing protected values.
US-091-OPS-01 — Configure service health monitoring.
Monitor required runtime dependencies.
Monitor queue and scheduler health.
Acceptance Criteria: Critical service health and failures are visible to authorized operators.
US-091-OPS-02 — Configure approved operational alerts.
Map alert conditions to the approved monitoring policy.
Define the responsible recipient or operational channel.
Acceptance Criteria: Approved critical failures generate actionable alerts.
US-091-QA-01 — Validate monitoring and alerting.
Simulate representative failures.
Verify alert delivery and diagnostic usefulness.
Acceptance Criteria: Critical simulated failures are detected and do not reveal sensitive information.
US-092 — Complete Production Security and Release Readiness Checks
Priority: Critical
PRD References: US-060, US-061, US-062.
User Story:
As a release owner, I want a verified production-readiness checklist, so that Release 1 is not deployed with known critical security or operational gaps.
Acceptance Criteria
Authentication and authorization checks pass.
Critical Admin permissions are verified.
Public APIs enforce the approved access restrictions.
Upload and file-access security checks pass.
Payment verification and idempotency checks pass.
Sensitive configuration and logging checks pass.
Backup and restoration evidence is available.
Critical user journeys pass regression testing.
Known unresolved risks are documented and explicitly accepted or block the release.
No new feature is considered production-ready without its required acceptance and regression evidence.
Subtasks
US-092-SEC-01 — Run security release checks.
Validate authentication and session restrictions.
Validate authorization and IDOR protection.
Validate input, upload, and API security.
Acceptance Criteria: Critical security checks pass or have documented release-blocking findings.
US-092-QA-01 — Execute the Release 1 regression suite.
Run critical account, subscription, payment, listing, moderation, search, and Admin journeys.
Acceptance Criteria: Critical regression scenarios pass and failures are recorded.
US-092-OPS-01 — Verify production operational readiness.
Verify configuration, backups, runtime services, monitoring, and deployment recovery.
Acceptance Criteria: Required operational evidence is available.
US-092-PROD-01 — Approve release readiness.
Review unresolved decisions and risks.
Confirm release scope and acceptance evidence.
Acceptance Criteria: The release owner records an explicit Go / No-Go decision.

6. EP-28 — Technical Design, Traceability, and Acceptance Planning
Epic ID: EP-28
Epic Name: Technical Design and Delivery Traceability
Priority: Critical
Objective: Establish the technical and testing contracts required to implement the approved PRD without creating conflicting interpretations across Backend, Frontend, UI/UX, and QA.
Epic Acceptance Criteria
The domain model reflects approved business concepts and relationships.
API contracts are documented before dependent frontend integration.
Important business states and transitions are explicit.
The backlog is traceable to PRD requirements.
Parent stories and child subtasks have clear ownership and dependencies.
Critical user journeys have end-to-end acceptance scenarios.
Unresolved decisions are visible as blockers rather than hidden assumptions.
US-093 — Define the Domain Model and Data Relationships
Priority: Critical
User Story:
As an engineering team, we want an approved domain and data model, so that the application stores business entities and their relationships consistently.
Acceptance Criteria
The domain model covers users, roles, profiles, categories, attributes, packages, entitlements, subscriptions, payment requests, payment records, coupons, listings, media, placements, reviews, comments, reports, notifications, and audit records.
Each entity has a defined purpose and ownership boundary.
Relationships and cardinality are documented.
Important unique constraints and data integrity rules are identified.
Purchase and subscription snapshots preserve historical commercial values where required.
The data model respects the approved lifecycle and state ownership rules.
No duplicate source of truth is introduced for the same business fact.
The model is updated when approved Open Decisions change its assumptions.
Subtasks
US-093-ARCH-01 — Build the domain entity inventory.
List each business entity.
Define its responsibility and lifecycle.
Acceptance Criteria: Every major PRD domain has a corresponding entity or an explicit documented reason why it does not require one.
US-093-ARCH-02 — Define entity relationships and constraints.
Document one-to-one, one-to-many, and many-to-many relationships where applicable.
Identify foreign-key, uniqueness, and integrity requirements.
Acceptance Criteria: The relationship model is internally consistent and traceable to the PRD.
US-093-ARCH-03 — Define snapshot and history requirements.
Identify data that must remain immutable after purchase or approval.
Identify records that require history or audit data.
Acceptance Criteria: Historical commercial and administrative records have explicit preservation rules.
US-093-BE-01 — Translate the approved domain model into implementation design.
Map entities to the selected persistence model.
Identify indexes and constraints.
Acceptance Criteria: Backend data design follows the approved domain model and does not introduce conflicting business ownership.
US-093-QA-01 — Validate data integrity scenarios.
Review ownership, uniqueness, snapshot, and lifecycle constraints.
Acceptance Criteria: Critical integrity rules have corresponding tests or validation methods.
US-094 — Define API Contracts Across Frontend and Backend
Priority: Critical
User Story:
As a Frontend and Backend team, we want stable API contracts, so that both sides implement the same request, response, validation, and authorization expectations.
Acceptance Criteria
Every Release 1 user journey has identified API operations.
Request and response structures are documented.
Validation errors have a consistent documented format.
Authentication and authorization requirements are defined per operation.
Pagination, filtering, sorting, and search parameters are documented where applicable.
Upload and media operations define their request behavior.
Admin and user operations have separate permission expectations where necessary.
API contracts do not expose internal sensitive fields.
The API documentation reflects approved business states and decision outcomes.
Subtasks
US-094-ARCH-01 — Define API resource boundaries.
Map user and Admin workflows to API resources.
Identify ownership and operation boundaries.
Acceptance Criteria: Each API resource has a documented responsibility.
US-094-ARCH-02 — Define request and response contracts.
Document request fields, response fields, validation errors, and pagination.
Document state and entitlement information returned to the client.
Acceptance Criteria: Each documented operation has an explicit contract.
US-094-SEC-01 — Define API access requirements.
Identify public, authenticated-user, owner-only, and Admin-only operations.
Document ownership validation and permission requirements.
Acceptance Criteria: Every operation has an explicit access policy.
US-094-BE-01 — Implement APIs against approved contracts.
Apply the documented request and response behavior.
Acceptance Criteria: Backend responses conform to the approved API contracts.
US-094-FE-01 — Integrate Frontend against approved contracts.
Consume the documented operations and response structures.
Handle validation and authorization failures.
Acceptance Criteria: Frontend integration does not depend on undocumented response assumptions.
US-094-QA-01 — Validate API contract compliance.
Test successful and failure responses.
Test unauthorized and invalid requests.
Acceptance Criteria: Backend responses and access behavior match the API documentation.
US-095 — Define Business State Machines and Transition Ownership
Priority: Critical
User Story:
As an engineering team, we want important business states and transitions documented, so that different modules cannot independently produce conflicting state changes.
Acceptance Criteria
Subscription request states and transitions are documented.
Subscription states and expiry behavior are documented.
Payment states and confirmation ownership are documented.
Listing states and moderation transitions are documented.
Featured and Temporary Category Placement states are documented separately.
Coupon reservation and consumption transitions are documented.
Each transition has an authoritative service or operation owner.
Invalid transitions are rejected.
The state model incorporates approved Open Decision outcomes.
Subtasks
US-095-ARCH-01 — Document subscription and payment transitions.
Map request creation, payment pending, confirmation, failure, and expiry.
Map subscription activation and natural expiry.
Acceptance Criteria: Subscription and payment transition diagrams identify their authoritative owners.
US-095-ARCH-02 — Document listing and moderation transitions.
Map Draft, Pending Review, Request Changes, Rejected, Active/Published, Admin Suspended, Owner Paused, and Soft Deleted.
Document allowed and forbidden transitions.
Acceptance Criteria: Every listing state and transition is documented.
US-095-ARCH-03 — Document entitlements and coupon transitions.
Map entitlement granting, availability, use, and expiry.
Map coupon reservation, consumption, and release.
Acceptance Criteria: Entitlement and coupon lifecycle rules are explicit and consistent.
US-095-ARCH-04 — Define transition ownership.
Assign each important state change to its authoritative application service or operation.
Identify cross-module operations that require atomic behavior.
Acceptance Criteria: No important business transition has ambiguous ownership.
US-095-QA-01 — Create state-transition test matrices.
List valid and invalid transitions.
Define permission and concurrency scenarios.
Acceptance Criteria: Each critical state machine has a test matrix.
US-096 — Establish PRD-to-Backlog Traceability and End-to-End Acceptance
Priority: Critical
User Story:
As a Product Owner and delivery team, we want every approved requirement to be traceable to backlog tasks and acceptance tests, so that Release 1 completeness can be verified objectively.
Acceptance Criteria
Each PRD requirement is mapped to an Epic or an explicit scope decision.
Each User Story is mapped to its relevant PRD reference.
Each User Story has acceptance criteria.
Each implementation story has its required Backend, Frontend, UI/UX, and QA subtasks where applicable.
Cross-story dependencies are documented.
Critical user journeys have end-to-end tests.
Excluded features are recorded to prevent accidental scope expansion.
No requirement is considered covered merely because a similarly named task exists.
Open Decisions remain traceable until approved or explicitly deferred.
Subtasks
US-096-PROD-01 — Build the requirement traceability matrix.
Map PRD sections to Epics and User Stories.
Identify any requirement without a backlog item.
Acceptance Criteria: Every in-scope Release 1 requirement is mapped or explicitly marked as a gap.
US-096-PROD-02 — Review backlog completeness and duplication.
Identify missing requirements.
Identify duplicate or overlapping stories.
Identify stories with unapproved assumptions.
Acceptance Criteria: The review produces an approved gap and duplication report.
US-096-QA-01 — Create end-to-end acceptance scenarios.
Cover registration and verification.
Cover subscription purchase and payment confirmation.
Cover listing creation and moderation.
Cover listing publication, pause, suspension, and expiry.
Cover Featured and Temporary Category Placement.
Cover search, contact interaction, and analytics.
Cover Admin moderation and configuration.
Acceptance Criteria: Critical user journeys have end-to-end acceptance scenarios.
US-096-QA-02 — Establish acceptance evidence requirements.
Define what constitutes passing evidence for each critical journey.
Define defect recording and retesting requirements.
Acceptance Criteria: A story cannot be marked Done without its required acceptance evidence.
US-096-PROD-03 — Approve the Release 1 scope baseline.
Review the traceability matrix.
Review unresolved decisions and deferred requirements.
Record the final Release 1 scope.
Acceptance Criteria: The approved scope identifies included work, excluded work, and unresolved blockers.

7. Additional Requirement Checks Before Estimation
The following items were not promoted into confirmed implementation requirements because their final rules must be verified against the complete approved PRD. They are validation checkpoints, not permission to invent new product behavior.
Check ID
Requirement to verify
Required outcome
RC-01
Password recovery
Confirm the supported recovery method, verification requirements, and session behavior.
RC-02
Email and phone changes
Confirm whether changing verified contact details requires re-verification and how it affects login.
RC-03
User logout and session management
Confirm normal logout behavior and whether users can terminate other active sessions.
RC-04
Pending purchase request expiry
Confirm the payment/request deadline and how abandoned requests release reserved coupon usage and other temporary resources.
RC-05
Currency and monetary precision
Confirm the supported currency, decimal precision, and rounding policy. Do not infer these from the tax setting.
RC-06
Category or attribute configuration changes
Confirm how changes to category fields affect existing listings and historical submitted values.
RC-07
Media restrictions
Confirm allowed file types, maximum file sizes, media duration limits, and external video URL rules.
RC-08
Listing URL changes
Confirm slug uniqueness and whether old URLs require redirects after a listing title or URL change.
RC-09
User-generated content retention
Confirm retention and visibility behavior for comments, reviews, and reports when their related records change state.
RC-10
Legal and privacy content
Confirm whether any required user acknowledgment or consent must be recorded when users accept the published terms or privacy policy.

Acceptance Criteria for this validation section
Every checkpoint is compared with the complete PRD.
Existing confirmed requirements are referenced rather than duplicated.
Missing requirements are added to the formal Open Decision register only after the Product Owner confirms that a decision is required.
No implementation task is created from an unapproved interpretation.
The final result is recorded in the requirements traceability matrix.

8. Cross-Epic Dependencies
The following dependencies define the recommended implementation order. They are not a substitute for the detailed acceptance criteria within each story.
Dependency
Prerequisite
Dependent work
Reason
DEP-01
US-001 to US-004
User Dashboard, owner operations, Admin access
Authentication, identity, and permissions are required before protected workflows.
DEP-02
US-006 to US-008
Listing creation and search filters
Listing forms depend on the approved category tree and dynamic attributes.
DEP-03
US-009 to US-010
Subscription and listing entitlements
Packages must define the limits and permissions consumed by subscriptions and listings.
DEP-04
US-011 to US-016
Listing publishing entitlement
A subscription must be validly activated before its entitlements can be used.
DEP-05
US-017 to US-019
Subscription purchase with coupon
Coupon reservation and consumption must be integrated with the purchase lifecycle.
DEP-06
US-020 to US-029
Listing publication and moderation
Listing data, media, and moderation must be ready before public listing publication.
DEP-07
US-023 to US-028
Search eligibility and public visibility
Search results must follow the authoritative listing lifecycle.
DEP-08
US-030 to US-034
Featured and Temporary Category Placement displays
Both features depend on entitlement rules and their independent expiry behavior.
DEP-09
US-035 to US-037 and US-084
Public search experience
Search UI, indexing, and recovery depend on consistent listing eligibility.
DEP-10
US-038 to US-039 and US-067 to US-069
Advertiser analytics and Admin reports
Metrics must be defined before the dashboard presents them as business outcomes.
DEP-11
US-040 to US-042 and US-071
Reviews, comments, and reports
User-generated content requires approved permission and moderation policies.
DEP-12
US-043 to US-045 and US-079 to US-082
Transactional communication
Event triggers, language resolution, provider handling, and retry behavior must work together.
DEP-13
US-047 to US-049
Admin operations
The Admin Portal must expose the required controls for manual launch operations.
DEP-14
US-050 to US-054 and US-078
Public content and SEO
CMS, bilingual content, and indexing eligibility must be aligned before public launch.
DEP-15
EP-24 decisions
All dependent implementation stories
An unresolved business decision blocks implementation that depends on it.
DEP-16
US-093 to US-095
Backend and Frontend implementation
Domain, API, and state-transition contracts reduce implementation conflicts.
DEP-17
US-086 to US-091
Production deployment
Production release depends on secure configuration, runtime services, storage, recovery, and monitoring.
DEP-18
US-096 and US-092
Release 1 approval
The release must pass traceability, acceptance, security, and operational readiness checks.

Dependency Rules
A dependency means the required contract or prerequisite must be available before dependent work can be completed.
Independent tasks may proceed in parallel.
A Frontend task may start with approved mock contracts, but it must not invent API behavior.
A Backend implementation must not hard-code a pending business decision.
A technical design may progress while a decision is pending only when it clearly isolates the unresolved part.
A dependency must be represented in the project management tool, not kept only in this document.

9. Recommended Release 1 Execution Sequence
This sequence is a delivery order, not a sprint commitment. Estimates, capacity, team size, and calendar dates must be determined separately.
Phase 0 — Requirements and Architecture Readiness
Required work:
EP-24: resolve implementation-blocking Open Decisions.
US-093: domain model and relationships.
US-094: API contracts.
US-095: state machines and transition ownership.
US-096: traceability matrix and acceptance plan.
EP-25: localization and RTL/LTR design rules.
Exit Criteria
Critical business decisions are approved or explicitly excluded from the affected implementation scope.
The domain model is reviewed.
API contracts exist for the first implementation journeys.
Critical state transitions and their owners are documented.
Requirements have backlog traceability.
Arabic and English UI direction rules are approved.
Phase 1 — Platform Foundations
Required work:
EP-01: Identity and Access.
EP-02: User Profile.
EP-03: Categories and Dynamic Attributes.
EP-18: Initial Admin Portal and permission setup.
EP-25: Language selection and foundational RTL/LTR behavior.
EP-27: Environment and configuration foundation.
Exit Criteria
Users can register and authenticate through the approved flows.
Admin roles and permissions are enforced.
User profiles can satisfy the approved publishing requirements.
Categories and dynamic attributes can be managed and consumed.
Both supported interface languages work in the foundation screens.
Phase 2 — Commercial Core
Required work:
EP-04: Packages and Entitlements.
EP-05: Subscription Management.
EP-06: Payments and Pricing.
EP-07: Coupon Management.
EP-26: Payment callback reliability and scheduled processing foundations.
Exit Criteria
Packages and entitlements are configurable.
Subscription requests and active subscriptions are distinct.
A subscription cannot become active based on a frontend success claim.
Manual payment proof can be submitted and reviewed.
Electronic payment confirmation is verified and idempotent.
Coupon reservation, consumption, and release follow the approved lifecycle.
Purchase snapshots preserve the applicable commercial values.
Phase 3 — Listing Lifecycle and Moderation
Required work:
EP-08: Listing Management.
EP-09: Listing Moderation.
EP-10: Listing Media.
EP-18: Admin moderation operations.
EP-27: Secure media storage.
Exit Criteria
Owners can create listings within valid subscription entitlements.
Listing validation uses the selected category and its dynamic attributes.
New listings follow the moderation process.
Published edits follow the approved edit-review policy.
Owner Pause, Admin Suspension, Rejected, Soft Deleted, and other states follow their approved rules.
Media limits and storage access are enforced.
Capacity consumption follows the confirmed status rules.
Phase 4 — Discovery and Placement
Required work:
EP-11: Featured Listings.
EP-12: Temporary Category Placement.
EP-13: Search and Discovery.
EP-20: SEO.
EP-26: Search indexing consistency and recovery.
Exit Criteria
Featured remains distinct from Temporary Category Placement.
Entitlements and expiry are enforced.
The Featured Master Switch preserves underlying entitlement data.
Search results follow listing visibility and eligibility rules.
Search indexing can recover from failed updates.
SEO metadata and public indexing rules are applied to eligible content only.
Phase 5 — Engagement and User Communication
Required work:
EP-14: External Contact and Interaction Analytics.
EP-15: Reviews, Comments, and Reports.
EP-16: Notifications.
EP-25: Localized system messages.
EP-26: Email, OTP, retention, and scheduled-processing reliability.
Exit Criteria
External contact options follow Admin settings.
Views and contact clicks are recorded separately.
Analytics labels do not claim an unobserved conversation or sale.
Review, comment, and report permissions are enforced.
Required In-App and email notifications are delivered in the correct language.
Analytics retention follows the approved policy.
Phase 6 — Admin, Content, and Reporting Completion
Required work:
EP-17: User Dashboard.
EP-18: Admin Portal completion.
EP-19: CMS, FAQ, and Homepage Management.
EP-21: Analytics and Reporting.
EP-22: Audit, Settings, and Time Governance.
Exit Criteria
Users can manage their listings, subscriptions, payments, coupons, and notifications.
Admins can manage required commercial and moderation operations.
CMS, FAQ, and homepage content can be managed without code changes for normal content updates.
Analytics and reports use approved metric definitions.
Sensitive administrative actions are audited.
UTC persistence and the approved platform timezone are applied consistently.
Phase 7 — Release Hardening and Launch Approval
Required work:
EP-23: Security, Performance, and Quality Engineering.
EP-27: Backups, deployment, monitoring, and recovery.
EP-28: Traceability and end-to-end acceptance.
US-092: Production Readiness.
Exit Criteria
Critical end-to-end journeys pass.
Critical security checks pass.
Approved performance targets are measured.
Backup restoration is tested.
Production services are monitored.
Deployment and recovery procedures are documented.
Open risks and deferred decisions are recorded.
A formal Release 1 Go / No-Go decision is recorded.

10. Release 1 Scope Protection
The following items remain outside Release 1 according to the current baseline and must not be introduced as unapproved backlog scope:
Internal live chat or real-time messaging.
SMS notifications.
Push notifications.
Listing preview before submission.
User favorites.
Saved searches.
Automatic subscription renewal.
Manual cancellation of active subscriptions by Admin.
Internal marketplace checkout or order fulfillment for listed products.
AI-based listing ranking.
Launch add-ons not included in the approved commercial model.
Account deletion functionality where the approved baseline explicitly excludes it.
Automatic listing transfer or republishing when a subscription expires.
Automatic conversion of contact clicks into confirmed Leads, sales, or service outcomes.
Any change to these exclusions requires an explicit scope decision and impact analysis.

11. Final Backlog Audit Checklist
The following checklist is the required completion gate before estimation and sprint planning.
11.1 Structure
Existing EP-01–EP-23 are preserved.
Existing US-001–US-062 are preserved.
New EP-24–EP-28 are added without ID collisions.
Every new User Story has a unique parent ID.
Every child subtask is linked to exactly one parent.
Every Epic has an objective and acceptance criteria.
Every User Story has a description and acceptance criteria.
Every child task has a description and acceptance criteria.
Backend, Frontend, UI/UX, QA, Product, Architecture, Security, and Operations responsibilities are explicit where relevant.
11.2 Requirements
All confirmed PRD requirements map to backlog work.
All 13 recorded Open Decisions have tracked closure tasks.
Additional requirement checkpoints are checked against the full PRD.
No unresolved business decision is silently treated as approved.
Excluded features remain outside Release 1 unless formally approved.
11.3 Business Rules
Multiple simultaneous subscriptions remain independent.
Subscription activation requires trusted payment confirmation or approved manual proof.
No automatic renewal is introduced.
No manual Admin cancellation of active subscriptions is introduced.
Purchase snapshots preserve historical commercial values.
Coupon reservation, consumption, and release are consistent.
Listing capacity rules are enforced by the approved status.
Listing edits follow the approved moderation policy.
Owner Pause and Admin Suspension remain distinct.
Featured and Temporary Category Placement remain separate.
Search visibility follows the authoritative listing lifecycle.
External contact clicks are not treated as confirmed conversations or sales.
Financial and administrative retention is protected from analytics cleanup.
11.4 Engineering and Quality
Domain relationships are documented.
API contracts are documented.
State-transition ownership is documented.
Authorization is checked at the backend boundary.
Payment events are verified and idempotent.
Queue and scheduler failures are recoverable.
Search indexing can be reconciled.
File storage follows the approved security policy.
Production configuration and secrets are protected.
Backup restoration is tested.
Monitoring and operational alerts are configured.
End-to-end acceptance evidence is recorded.
Performance release gates use approved numeric targets.
11.5 Planning Readiness
Every story has a priority.
Every story has dependencies where applicable.
Every story has an estimate or an explicit reason it is not yet estimable.
Open Decisions blocking implementation are visible.
Cross-team API and data dependencies are identified.
The Release 1 sequence is agreed.
Sprint planning has not started for stories whose critical business rules remain unresolved.

12. Final Backlog Structure
Component
Existing
Added
Combined
Epics
23
5
28
User Stories
62
34
96
New Open Decision tasks
—
13
13
New Localization stories
—
4
4
New Reliability stories
—
6
6
New Production Readiness stories
—
7
7
New Design and Traceability stories
—
4
4

Final Parent Story Range: US-001 to US-096
Final Epic Range: EP-01 to EP-28
The 13 Open Decision stories are tracked as parent stories within the 96-story backlog. Their purpose is to close requirements, not to authorize unapproved implementation.
Important: This is a structured backlog completion addendum, not an assertion that all requirements are already implemented, estimated, or approved. The final requirement-to-story traceability review in US-096 must be completed against the full approved PRD before the backlog is declared fully baselined.

