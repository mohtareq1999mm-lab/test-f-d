-- index ad_contact_events_ad_id_type_index
CREATE INDEX "ad_contact_events_ad_id_type_index" on "ad_contact_events" ("ad_id", "type")
-- index ad_contents_ad_id_version_unique
CREATE UNIQUE INDEX "ad_contents_ad_id_version_unique" on "ad_contents" ("ad_id", "version")
-- index ad_contents_status_index
CREATE INDEX "ad_contents_status_index" on "ad_contents" ("status")
-- index ad_field_values_ad_content_id_category_field_id_unique
CREATE UNIQUE INDEX "ad_field_values_ad_content_id_category_field_id_unique" on "ad_field_values" ("ad_content_id", "category_field_id")
-- index ad_field_values_category_field_id_index
CREATE INDEX "ad_field_values_category_field_id_index" on "ad_field_values" ("category_field_id")
-- index ad_queue_entries_ad_id_unique
CREATE UNIQUE INDEX "ad_queue_entries_ad_id_unique" on "ad_queue_entries" ("ad_id")
-- index ad_queue_entries_category_id_position_index
CREATE INDEX "ad_queue_entries_category_id_position_index" on "ad_queue_entries" ("category_id", "position")
-- index ad_visits_ad_id_visitor_key_unique
CREATE UNIQUE INDEX "ad_visits_ad_id_visitor_key_unique" on "ad_visits" ("ad_id", "visitor_key")
-- index ads_expires_at_index
CREATE INDEX "ads_expires_at_index" on "ads" ("expires_at")
-- index ads_is_pinned_index
CREATE INDEX "ads_is_pinned_index" on "ads" ("is_pinned")
-- index ads_price_index
CREATE INDEX "ads_price_index" on "ads" ("price")
-- index ads_slug_index
CREATE INDEX "ads_slug_index" on "ads" ("slug")
-- index ads_status_index
CREATE INDEX "ads_status_index" on "ads" ("status")
-- index ads_status_published_at_index
CREATE INDEX "ads_status_published_at_index" on "ads" ("status", "published_at")
-- index ads_user_id_status_index
CREATE INDEX "ads_user_id_status_index" on "ads" ("user_id", "status")
-- index audit_logs_action_index
CREATE INDEX "audit_logs_action_index" on "audit_logs" ("action")
-- index audit_logs_created_at_index
CREATE INDEX "audit_logs_created_at_index" on "audit_logs" ("created_at")
-- index audit_logs_target_type_index
CREATE INDEX "audit_logs_target_type_index" on "audit_logs" ("target_type")
-- index cache_expiration_index
CREATE INDEX "cache_expiration_index" on "cache" ("expiration")
-- index cache_locks_expiration_index
CREATE INDEX "cache_locks_expiration_index" on "cache_locks" ("expiration")
-- index categories_parent_id_position_index
CREATE INDEX "categories_parent_id_position_index" on "categories" ("parent_id", "position")
-- index categories_slug_unique
CREATE UNIQUE INDEX "categories_slug_unique" on "categories" ("slug")
-- index category_field_options_category_field_id_value_unique
CREATE UNIQUE INDEX "category_field_options_category_field_id_value_unique" on "category_field_options" ("category_field_id", "value")
-- index category_fields_category_id_key_unique
CREATE UNIQUE INDEX "category_fields_category_id_key_unique" on "category_fields" ("category_id", "key")
-- index category_fields_category_id_position_index
CREATE INDEX "category_fields_category_id_position_index" on "category_fields" ("category_id", "position")
-- index coupon_usages_coupon_id_status_index
CREATE INDEX "coupon_usages_coupon_id_status_index" on "coupon_usages" ("coupon_id", "status")
-- index coupon_usages_user_id_status_index
CREATE INDEX "coupon_usages_user_id_status_index" on "coupon_usages" ("user_id", "status")
-- index coupons_code_unique
CREATE UNIQUE INDEX "coupons_code_unique" on "coupons" ("code")
-- index failed_jobs_connection_queue_failed_at_index
CREATE INDEX "failed_jobs_connection_queue_failed_at_index" on "failed_jobs" ("connection", "queue", "failed_at")
-- index failed_jobs_uuid_unique
CREATE UNIQUE INDEX "failed_jobs_uuid_unique" on "failed_jobs" ("uuid")
-- index field_types_key_unique
CREATE UNIQUE INDEX "field_types_key_unique" on "field_types" ("key")
-- index free_grants_status_created_at_index
CREATE INDEX "free_grants_status_created_at_index" on "free_grants" ("status", "created_at")
-- index free_places_position_unique
CREATE UNIQUE INDEX "free_places_position_unique" on "free_places" ("position")
-- index home_placements_starts_at_ends_at_index
CREATE INDEX "home_placements_starts_at_ends_at_index" on "home_placements" ("starts_at", "ends_at")
-- index home_placements_subscription_id_is_override_index
CREATE INDEX "home_placements_subscription_id_is_override_index" on "home_placements" ("subscription_id", "is_override")
-- index home_sections_is_visible_position_index
CREATE INDEX "home_sections_is_visible_position_index" on "home_sections" ("is_visible", "position")
-- index invoices_number_unique
CREATE UNIQUE INDEX "invoices_number_unique" on "invoices" ("number")
-- index jobs_queue_index
CREATE INDEX "jobs_queue_index" on "jobs" ("queue")
-- index locations_parent_id_position_index
CREATE INDEX "locations_parent_id_position_index" on "locations" ("parent_id", "position")
-- index locations_slug_unique
CREATE UNIQUE INDEX "locations_slug_unique" on "locations" ("slug")
-- index media_model_type_model_id_index
CREATE INDEX "media_model_type_model_id_index" on "media" ("model_type", "model_id")
-- index media_order_column_index
CREATE INDEX "media_order_column_index" on "media" ("order_column")
-- index media_uuid_unique
CREATE UNIQUE INDEX "media_uuid_unique" on "media" ("uuid")
-- index model_has_permissions_model_id_model_type_index
CREATE INDEX "model_has_permissions_model_id_model_type_index" on "model_has_permissions" ("model_id", "model_type")
-- index model_has_roles_model_id_model_type_index
CREATE INDEX "model_has_roles_model_id_model_type_index" on "model_has_roles" ("model_id", "model_type")
-- index notifications_notifiable_type_notifiable_id_index
CREATE INDEX "notifications_notifiable_type_notifiable_id_index" on "notifications" ("notifiable_type", "notifiable_id")
-- index package_slots_package_id_position_unique
CREATE UNIQUE INDEX "package_slots_package_id_position_unique" on "package_slots" ("package_id", "position")
-- index packages_is_active_position_index
CREATE INDEX "packages_is_active_position_index" on "packages" ("is_active", "position")
-- index packages_slug_unique
CREATE UNIQUE INDEX "packages_slug_unique" on "packages" ("slug")
-- index page_versions_page_id_version_unique
CREATE UNIQUE INDEX "page_versions_page_id_version_unique" on "page_versions" ("page_id", "version")
-- index pages_slug_unique
CREATE UNIQUE INDEX "pages_slug_unique" on "pages" ("slug")
-- index pages_type_is_published_index
CREATE INDEX "pages_type_is_published_index" on "pages" ("type", "is_published")
-- index partners_slug_unique
CREATE UNIQUE INDEX "partners_slug_unique" on "partners" ("slug")
-- index payment_methods_is_enabled_position_index
CREATE INDEX "payment_methods_is_enabled_position_index" on "payment_methods" ("is_enabled", "position")
-- index payment_requests_invoice_id_index
CREATE INDEX "payment_requests_invoice_id_index" on "payment_requests" ("invoice_id")
-- index payment_requests_status_index
CREATE INDEX "payment_requests_status_index" on "payment_requests" ("status")
-- index payment_requests_user_id_package_id_status_index
CREATE INDEX "payment_requests_user_id_package_id_status_index" on "payment_requests" ("user_id", "package_id", "status")
-- index permissions_name_guard_name_unique
CREATE UNIQUE INDEX "permissions_name_guard_name_unique" on "permissions" ("name", "guard_name")
-- index refresh_tokens_session_id_index
CREATE INDEX "refresh_tokens_session_id_index" on "refresh_tokens" ("session_id")
-- index refresh_tokens_token_hash_unique
CREATE UNIQUE INDEX "refresh_tokens_token_hash_unique" on "refresh_tokens" ("token_hash")
-- index reports_ad_id_status_index
CREATE INDEX "reports_ad_id_status_index" on "reports" ("ad_id", "status")
-- index reports_user_id_status_index
CREATE INDEX "reports_user_id_status_index" on "reports" ("user_id", "status")
-- index reviews_ad_id_status_index
CREATE INDEX "reviews_ad_id_status_index" on "reviews" ("ad_id", "status")
-- index reviews_ad_id_user_id_unique
CREATE UNIQUE INDEX "reviews_ad_id_user_id_unique" on "reviews" ("ad_id", "user_id")
-- index roles_name_guard_name_unique
CREATE UNIQUE INDEX "roles_name_guard_name_unique" on "roles" ("name", "guard_name")
-- index sessions_last_activity_index
CREATE INDEX "sessions_last_activity_index" on "sessions" ("last_activity")
-- index sessions_user_id_index
CREATE INDEX "sessions_user_id_index" on "sessions" ("user_id")
-- index settings_key_unique
CREATE UNIQUE INDEX "settings_key_unique" on "settings" ("key")
-- index subscription_reminders_subscription_id_milestone_unique
CREATE UNIQUE INDEX "subscription_reminders_subscription_id_milestone_unique" on "subscription_reminders" ("subscription_id", "milestone")
-- index subscriptions_status_ends_at_index
CREATE INDEX "subscriptions_status_ends_at_index" on "subscriptions" ("status", "ends_at")
-- index subscriptions_user_id_status_index
CREATE INDEX "subscriptions_user_id_status_index" on "subscriptions" ("user_id", "status")
-- index users_email_unique
CREATE UNIQUE INDEX "users_email_unique" on "users" ("email")
-- index users_google_id_unique
CREATE UNIQUE INDEX "users_google_id_unique" on "users" ("google_id")
-- index users_mobile_unique
CREATE UNIQUE INDEX "users_mobile_unique" on "users" ("mobile")
-- index users_status_index
CREATE INDEX "users_status_index" on "users" ("status")
-- index verification_codes_user_id_purpose_sent_at_index
CREATE INDEX "verification_codes_user_id_purpose_sent_at_index" on "verification_codes" ("user_id", "purpose", "sent_at")
-- table ad_contact_events
CREATE TABLE "ad_contact_events" ("id" integer primary key autoincrement not null, "ad_id" integer not null, "user_id" integer, "type" varchar not null, "created_at" datetime, "updated_at" datetime, foreign key("ad_id") references "ads"("id") on delete cascade, foreign key("user_id") references "users"("id") on delete set null)
-- table ad_contents
CREATE TABLE "ad_contents" ("id" integer primary key autoincrement not null, "ad_id" integer not null, "version" integer not null default '1', "status" varchar not null default 'pending', "title" text not null, "description" text, "slug" varchar, "video_link" varchar, "rejection_reason" text, "reviewed_by" integer, "reviewed_at" datetime, "created_at" datetime, "updated_at" datetime, "search_text" text, "title_text" text, foreign key("ad_id") references "ads"("id") on delete cascade, foreign key("reviewed_by") references "users"("id") on delete set null)
-- table ad_field_values
CREATE TABLE "ad_field_values" ("id" integer primary key autoincrement not null, "ad_content_id" integer not null, "category_field_id" integer not null, "value" text not null, "created_at" datetime, "updated_at" datetime, foreign key("ad_content_id") references "ad_contents"("id") on delete cascade, foreign key("category_field_id") references "category_fields"("id") on delete cascade)
-- table ad_queue_entries
CREATE TABLE "ad_queue_entries" ("id" integer primary key autoincrement not null, "category_id" integer not null, "ad_id" integer not null, "position" integer not null, "hold_hours" integer, "holds_until" datetime, "arranged" tinyint(1) not null default '0', "created_at" datetime, "updated_at" datetime, foreign key("category_id") references "categories"("id") on delete cascade, foreign key("ad_id") references "ads"("id") on delete cascade)
-- table ad_visits
CREATE TABLE "ad_visits" ("id" integer primary key autoincrement not null, "ad_id" integer not null, "user_id" integer, "visitor_key" varchar not null, "views" integer not null default '1', "first_seen_at" datetime not null, "last_seen_at" datetime not null, "created_at" datetime, "updated_at" datetime, foreign key("ad_id") references "ads"("id") on delete cascade, foreign key("user_id") references "users"("id") on delete set null)
-- table ads
CREATE TABLE "ads" ("id" integer primary key autoincrement not null, "user_id" integer not null, "category_id" integer not null, "location_id" integer, "status" varchar not null default ('pending'), "funding_source" varchar not null default ('free'), "free_cycle_started_on" date, "slug" varchar, "contact_whatsapp" tinyint(1) not null default ('0'), "contact_phone" tinyint(1) not null default ('0'), "whatsapp_number" varchar, "phone_number" varchar, "published_at" datetime, "expires_at" datetime, "rejection_reason" text, "suspension_reason" text, "created_at" datetime, "updated_at" datetime, "deleted_at" datetime, "subscription_id" integer, "package_slot_id" integer, "free_place_id" integer, "price" numeric, "is_pinned" tinyint(1) not null default '0', "queue_rank" integer, "reviews_count" integer not null default '0', "good_reviews_count" integer not null default '0', "rating_avg" numeric not null default '0', "advertiser_rating_avg" numeric not null default '0', foreign key("package_slot_id") references "package_slots"("id") on delete set null on update no action, foreign key("subscription_id") references "subscriptions"("id") on delete set null on update no action, foreign key("user_id") references "users"("id") on delete cascade on update no action, foreign key("category_id") references "categories"("id") on delete restrict on update no action, foreign key("location_id") references "locations"("id") on delete set null on update no action, foreign key("free_place_id") references "free_places"("id") on delete set null)
-- table audit_logs
CREATE TABLE "audit_logs" ("id" integer primary key autoincrement not null, "actor_id" integer, "action" varchar not null, "target_type" varchar not null, "target_id" varchar, "old_values" text, "new_values" text, "ip" varchar, "user_agent" varchar, "created_at" datetime not null, foreign key("actor_id") references "users"("id") on delete set null)
-- table cache
CREATE TABLE "cache" ("key" varchar not null, "value" text not null, "expiration" integer not null, primary key ("key"))
-- table cache_locks
CREATE TABLE "cache_locks" ("key" varchar not null, "owner" varchar not null, "expiration" integer not null, primary key ("key"))
-- table categories
CREATE TABLE "categories" ("id" integer primary key autoincrement not null, "parent_id" integer, "name" text not null, "slug" varchar not null, "position" integer not null default '0', "is_hidden" tinyint(1) not null default '0', "hidden_at" datetime, "created_at" datetime, "updated_at" datetime, "is_restricted" tinyint(1) not null default '0', foreign key("parent_id") references "categories"("id") on delete cascade)
-- table category_field_options
CREATE TABLE "category_field_options" ("id" integer primary key autoincrement not null, "category_field_id" integer not null, "value" varchar not null, "name" text not null, "position" integer not null default '0', "created_at" datetime, "updated_at" datetime, foreign key("category_field_id") references "category_fields"("id") on delete cascade)
-- table category_fields
CREATE TABLE "category_fields" ("id" integer primary key autoincrement not null, "category_id" integer not null, "field_type_id" integer not null, "key" varchar not null, "label" text not null, "placeholder" text, "is_required" tinyint(1) not null default '0', "is_filterable" tinyint(1) not null default '0', "position" integer not null default '0', "is_hidden" tinyint(1) not null default '0', "hidden_at" datetime, "allows_link" tinyint(1) not null default '0', "created_at" datetime, "updated_at" datetime, foreign key("category_id") references "categories"("id") on delete cascade, foreign key("field_type_id") references "field_types"("id") on delete restrict)
-- table coupon_batch_package
CREATE TABLE "coupon_batch_package" ("coupon_batch_id" integer not null, "package_id" integer not null, foreign key("coupon_batch_id") references "coupon_batches"("id") on delete cascade, foreign key("package_id") references "packages"("id") on delete cascade, primary key ("coupon_batch_id", "package_id"))
-- table coupon_batches
CREATE TABLE "coupon_batches" ("id" integer primary key autoincrement not null, "partner_id" integer not null, "name" text not null, "quantity" integer not null, "prefix" varchar not null, "digits" integer not null default '6', "discount_type" varchar not null, "discount_value" numeric not null, "starts_at" datetime not null, "ends_at" datetime not null, "total_uses" integer, "uses_per_code" integer not null default '1', "uses_per_user" integer not null default '1', "created_by" integer, "created_at" datetime, "updated_at" datetime, foreign key("partner_id") references "partners"("id") on delete cascade, foreign key("created_by") references "users"("id") on delete set null)
-- table coupon_usages
CREATE TABLE "coupon_usages" ("id" integer primary key autoincrement not null, "coupon_id" integer not null, "user_id" integer not null, "payment_request_id" integer, "status" varchar not null, "discount_amount" numeric not null default '0', "confirmed_at" datetime, "released_at" datetime, "created_at" datetime, "updated_at" datetime, foreign key("coupon_id") references "coupons"("id") on delete cascade, foreign key("user_id") references "users"("id") on delete cascade, foreign key("payment_request_id") references "payment_requests"("id") on delete set null)
-- table coupons
CREATE TABLE "coupons" ("id" integer primary key autoincrement not null, "coupon_batch_id" integer not null, "code" varchar not null, "created_at" datetime, "updated_at" datetime, foreign key("coupon_batch_id") references "coupon_batches"("id") on delete cascade)
-- table failed_jobs
CREATE TABLE "failed_jobs" ("id" integer primary key autoincrement not null, "uuid" varchar not null, "connection" varchar not null, "queue" varchar not null, "payload" text not null, "exception" text not null, "failed_at" datetime not null default CURRENT_TIMESTAMP)
-- table field_types
CREATE TABLE "field_types" ("id" integer primary key autoincrement not null, "key" varchar not null, "name" text not null, "validation_rule" varchar not null, "is_media" tinyint(1) not null default '0', "has_options" tinyint(1) not null default '0', "created_at" datetime, "updated_at" datetime)
-- table free_grants
CREATE TABLE "free_grants" ("id" integer primary key autoincrement not null, "granted_by" integer, "status" varchar not null, "total_users" integer not null default '0', "granted_count" integer not null default '0', "started_at" datetime, "finished_at" datetime, "created_at" datetime, "updated_at" datetime, foreign key("granted_by") references "users"("id") on delete set null)
-- table free_places
CREATE TABLE "free_places" ("id" integer primary key autoincrement not null, "position" integer not null, "max_images" integer not null default '10', "max_image_kb" integer not null default '5120', "max_video_files" integer not null default '1', "max_video_kb" integer not null default '51200', "created_at" datetime, "updated_at" datetime)
-- table home_placements
CREATE TABLE "home_placements" ("id" integer primary key autoincrement not null, "ad_id" integer not null, "subscription_id" integer, "starts_at" datetime not null, "ends_at" datetime not null, "position" integer not null default '0', "is_override" tinyint(1) not null default '0', "created_by" integer, "created_at" datetime, "updated_at" datetime, foreign key("ad_id") references "ads"("id") on delete cascade, foreign key("subscription_id") references "subscriptions"("id") on delete set null, foreign key("created_by") references "users"("id") on delete set null)
-- table home_sections
CREATE TABLE "home_sections" ("id" integer primary key autoincrement not null, "type" varchar not null, "position" integer not null default '0', "is_visible" tinyint(1) not null default '1', "visible_from" datetime, "visible_until" datetime, "title" text, "body" text, "settings" text, "created_at" datetime, "updated_at" datetime)
-- table invoice_counters
CREATE TABLE "invoice_counters" ("year" integer not null, "last_number" integer not null default '0', primary key ("year"))
-- table invoices
CREATE TABLE "invoices" ("id" integer primary key autoincrement not null, "number" varchar not null, "user_id" integer not null, "payment_request_id" integer, "subscription_id" integer, "package_name" text not null, "user_name" varchar not null, "user_email" varchar not null, "price" numeric not null, "discount_amount" numeric not null default '0', "total_amount" numeric not null, "currency" varchar not null default 'EGP', "coupon_code" varchar, "issued_at" datetime not null, "created_at" datetime, "updated_at" datetime, foreign key("user_id") references "users"("id") on delete restrict, foreign key("payment_request_id") references "payment_requests"("id") on delete set null, foreign key("subscription_id") references "subscriptions"("id") on delete set null)
-- table job_batches
CREATE TABLE "job_batches" ("id" varchar not null, "name" varchar not null, "total_jobs" integer not null, "pending_jobs" integer not null, "failed_jobs" integer not null, "failed_job_ids" text not null, "options" text, "cancelled_at" integer, "created_at" integer not null, "finished_at" integer, primary key ("id"))
-- table jobs
CREATE TABLE "jobs" ("id" integer primary key autoincrement not null, "queue" varchar not null, "payload" text not null, "attempts" integer not null, "reserved_at" integer, "available_at" integer not null, "created_at" integer not null)
-- table locations
CREATE TABLE "locations" ("id" integer primary key autoincrement not null, "parent_id" integer, "name" text not null, "slug" varchar not null, "position" integer not null default '0', "is_hidden" tinyint(1) not null default '0', "created_at" datetime, "updated_at" datetime, foreign key("parent_id") references "locations"("id") on delete cascade)
-- table media
CREATE TABLE "media" ("id" integer primary key autoincrement not null, "model_type" varchar not null, "model_id" integer not null, "uuid" varchar, "collection_name" varchar not null, "name" varchar not null, "file_name" varchar not null, "mime_type" varchar, "disk" varchar not null, "conversions_disk" varchar, "size" integer not null, "manipulations" text not null, "custom_properties" text not null, "generated_conversions" text not null, "responsive_images" text not null, "order_column" integer, "created_at" datetime, "updated_at" datetime)
-- table migrations
CREATE TABLE "migrations" ("id" integer primary key autoincrement not null, "migration" varchar not null, "batch" integer not null)
-- table model_has_permissions
CREATE TABLE "model_has_permissions" ("permission_id" integer not null, "model_type" varchar not null, "model_id" integer not null, foreign key("permission_id") references "permissions"("id") on delete cascade, primary key ("permission_id", "model_id", "model_type"))
-- table model_has_roles
CREATE TABLE "model_has_roles" ("role_id" integer not null, "model_type" varchar not null, "model_id" integer not null, foreign key("role_id") references "roles"("id") on delete cascade, primary key ("role_id", "model_id", "model_type"))
-- table notifications
CREATE TABLE "notifications" ("id" varchar not null, "type" varchar not null, "notifiable_type" varchar not null, "notifiable_id" integer not null, "data" text not null, "read_at" datetime, "created_at" datetime, "updated_at" datetime, primary key ("id"))
-- table package_category
CREATE TABLE "package_category" ("package_id" integer not null, "category_id" integer not null, foreign key("package_id") references "packages"("id") on delete cascade, foreign key("category_id") references "categories"("id") on delete cascade, primary key ("package_id", "category_id"))
-- table package_slots
CREATE TABLE "package_slots" ("id" integer primary key autoincrement not null, "package_id" integer not null, "position" integer not null, "max_images" integer not null default '10', "max_image_kb" integer not null default '5120', "max_video_files" integer not null default '1', "max_video_kb" integer not null default '51200', "created_at" datetime, "updated_at" datetime, foreign key("package_id") references "packages"("id") on delete cascade)
-- table packages
CREATE TABLE "packages" ("id" integer primary key autoincrement not null, "name" text not null, "slug" varchar not null, "price" numeric not null default '0', "ads_count" integer not null, "period_days" integer not null, "home_ads_count" integer not null default '0', "top_of_category" tinyint(1) not null default '0', "related_ads" tinyint(1) not null default '0', "is_active" tinyint(1) not null default '1', "position" integer not null default '0', "created_at" datetime, "updated_at" datetime)
-- table page_versions
CREATE TABLE "page_versions" ("id" integer primary key autoincrement not null, "page_id" integer not null, "version" integer not null, "title" text not null, "body" text not null, "created_by" integer, "created_at" datetime, "updated_at" datetime, foreign key("page_id") references "pages"("id") on delete cascade, foreign key("created_by") references "users"("id") on delete set null)
-- table pages
CREATE TABLE "pages" ("id" integer primary key autoincrement not null, "slug" varchar not null, "type" varchar not null default 'page', "title" text not null, "body" text not null, "is_published" tinyint(1) not null default '0', "current_version" integer not null default '1', "created_at" datetime, "updated_at" datetime)
-- table partners
CREATE TABLE "partners" ("id" integer primary key autoincrement not null, "name" text not null, "slug" varchar not null, "is_active" tinyint(1) not null default '1', "note" text, "created_at" datetime, "updated_at" datetime)
-- table payment_methods
CREATE TABLE "payment_methods" ("id" integer primary key autoincrement not null, "name" text not null, "instructions" text, "account_number" varchar not null, "type" varchar not null default 'manual', "is_enabled" tinyint(1) not null default '1', "position" integer not null default '0', "created_at" datetime, "updated_at" datetime)
-- table payment_requests
CREATE TABLE "payment_requests" ("id" integer primary key autoincrement not null, "user_id" integer not null, "package_id" integer not null, "payment_method_id" integer, "package_name" text not null, "price" numeric not null, "discount_amount" numeric not null default '0', "total_amount" numeric not null, "coupon_code" varchar, "coupon_reference" varchar, "status" varchar not null default 'pending', "note" text, "rejection_reason" text, "reviewed_by" integer, "reviewed_at" datetime, "subscription_id" integer, "invoice_id" integer, "created_at" datetime, "updated_at" datetime, foreign key("user_id") references "users"("id") on delete cascade, foreign key("package_id") references "packages"("id") on delete restrict, foreign key("payment_method_id") references "payment_methods"("id") on delete set null, foreign key("reviewed_by") references "users"("id") on delete set null, foreign key("subscription_id") references "subscriptions"("id") on delete set null)
-- table permissions
CREATE TABLE "permissions" ("id" integer primary key autoincrement not null, "name" varchar not null, "guard_name" varchar not null, "created_at" datetime, "updated_at" datetime)
-- table refresh_tokens
CREATE TABLE "refresh_tokens" ("id" integer primary key autoincrement not null, "user_id" integer not null, "session_id" varchar not null, "token_hash" varchar not null, "expires_at" datetime not null, "revoked_at" datetime, "user_agent" varchar, "ip" varchar, "created_at" datetime, "updated_at" datetime, foreign key("user_id") references "users"("id") on delete cascade)
-- table report_reasons
CREATE TABLE "report_reasons" ("id" integer primary key autoincrement not null, "name" text not null, "is_active" tinyint(1) not null default '1', "position" integer not null default '0', "created_at" datetime, "updated_at" datetime)
-- table reports
CREATE TABLE "reports" ("id" integer primary key autoincrement not null, "ad_id" integer not null, "user_id" integer not null, "report_reason_id" integer, "note" text, "status" varchar not null default 'open', "handled_by" integer, "handled_at" datetime, "handler_note" text, "created_at" datetime, "updated_at" datetime, foreign key("ad_id") references "ads"("id") on delete cascade, foreign key("user_id") references "users"("id") on delete cascade, foreign key("report_reason_id") references "report_reasons"("id") on delete set null, foreign key("handled_by") references "users"("id") on delete set null)
-- table reviews
CREATE TABLE "reviews" ("id" integer primary key autoincrement not null, "ad_id" integer not null, "user_id" integer not null, "ad_rating" integer not null, "advertiser_rating" integer, "comment" text, "status" varchar not null default 'pending', "rejection_reason" varchar, "reviewed_by" integer, "reviewed_at" datetime, "created_at" datetime, "updated_at" datetime, foreign key("ad_id") references "ads"("id") on delete cascade, foreign key("user_id") references "users"("id") on delete cascade, foreign key("reviewed_by") references "users"("id") on delete set null)
-- table role_has_permissions
CREATE TABLE "role_has_permissions" ("permission_id" integer not null, "role_id" integer not null, foreign key("permission_id") references "permissions"("id") on delete cascade, foreign key("role_id") references "roles"("id") on delete cascade, primary key ("permission_id", "role_id"))
-- table roles
CREATE TABLE "roles" ("id" integer primary key autoincrement not null, "name" varchar not null, "guard_name" varchar not null, "created_at" datetime, "updated_at" datetime)
-- table sessions
CREATE TABLE "sessions" ("id" varchar not null, "user_id" integer, "ip_address" varchar, "user_agent" text, "payload" text not null, "last_activity" integer not null, primary key ("id"))
-- table settings
CREATE TABLE "settings" ("id" integer primary key autoincrement not null, "key" varchar not null, "value" text, "type" varchar not null default 'string', "group" varchar not null default 'general', "updated_by" integer, "created_at" datetime, "updated_at" datetime, foreign key("updated_by") references "users"("id") on delete set null)
-- table subscription_reminders
CREATE TABLE "subscription_reminders" ("id" integer primary key autoincrement not null, "subscription_id" integer not null, "milestone" varchar not null, "sent_at" datetime not null, "created_at" datetime, "updated_at" datetime, foreign key("subscription_id") references "subscriptions"("id") on delete cascade)
-- table subscriptions
CREATE TABLE "subscriptions" ("id" integer primary key autoincrement not null, "user_id" integer not null, "package_id" integer not null, "status" varchar not null, "source" varchar not null, "approved_at" datetime, "starts_at" datetime, "ends_at" datetime, "ended_at" datetime, "granted_by" integer, "note" varchar, "created_at" datetime, "updated_at" datetime, foreign key("user_id") references "users"("id") on delete cascade, foreign key("package_id") references "packages"("id") on delete restrict, foreign key("granted_by") references "users"("id") on delete set null)
-- table users
CREATE TABLE "users" ("id" integer primary key autoincrement not null, "name" varchar, "email" varchar not null, "mobile" varchar, "area" varchar, "email_verified_at" datetime, "password" varchar, "google_id" varchar, "status" varchar not null default ('pending'), "locale" varchar not null default ('ar'), "terms_version" varchar, "terms_accepted_at" datetime, "token_version" integer not null default ('0'), "suspended_at" datetime, "last_login_at" datetime, "remember_token" varchar, "created_at" datetime, "updated_at" datetime, "location_id" integer, "free_granted_at" datetime, "free_cycle_started_on" date, foreign key("location_id") references "locations"("id") on delete set null)
-- table verification_codes
CREATE TABLE "verification_codes" ("id" integer primary key autoincrement not null, "user_id" integer not null, "purpose" varchar not null, "code_hash" varchar not null, "expires_at" datetime not null, "attempts" integer not null default '0', "consumed_at" datetime, "sent_at" datetime not null, "ip" varchar, "created_at" datetime, "updated_at" datetime, foreign key("user_id") references "users"("id") on delete cascade)

-- migrations in the order they ran
0001_01_01_000000_create_users_table
0001_01_01_000001_create_cache_table
0001_01_01_000002_create_jobs_table
2026_11_28_203229_create_permission_tables
2026_11_28_210000_create_verification_codes_table
2026_11_28_220000_create_refresh_tokens_table
2026_11_28_230000_create_audit_logs_table
2026_11_28_231733_create_media_table
2026_11_28_235000_create_settings_table
2026_11_28_240000_create_categories_table
2026_11_28_241000_create_field_types_table
2026_11_28_242000_create_category_fields_table
2026_11_28_243000_create_category_field_options_table
2026_11_28_244000_create_locations_table
2026_11_29_000000_drop_media_limits_from_category_fields
2026_11_29_010000_create_ads_table
2026_11_29_011000_create_ad_contents_table
2026_11_29_012000_create_ad_field_values_table
2026_11_29_013000_create_ad_contact_events_table
2026_11_29_014000_create_notifications_table
2026_11_29_020000_create_packages_table
2026_11_29_021000_create_package_slots_table
2026_11_29_022000_create_package_category_table
2026_11_29_023000_add_is_restricted_to_categories_table
2026_11_29_024000_create_subscriptions_table
2026_11_29_025000_add_subscription_to_ads_table
2026_11_29_030000_create_free_places
2026_11_29_031000_create_free_grants
2026_11_29_040000_create_payment_methods_table
2026_11_29_050000_create_payment_requests_table
2026_11_29_051000_create_invoices_table
2026_11_29_060000_create_partners_table
2026_11_29_061000_create_coupon_batches_table
2026_11_29_062000_create_coupon_usages_table
2026_11_29_070000_add_search_columns
2026_11_29_080000_create_placement_and_page_tables
2026_11_29_090000_create_reviews_and_reports_tables
2026_11_29_100000_create_analytics_and_reminder_tables
