export type Translatable = Record<string, string>;

export type Paginated<T> = {
  data: T[];
  meta: {
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    sort?: string;
    unread_count?: number;
  };
};

export type AdCard = {
  id: number;
  address: string;
  path: string;
  title: Translatable | null;
  image: { url: string; name: string } | null;
  location: { id: number; name: Translatable } | null;
  price: string | null;
  published_at: string | null;
  posted_since: string | null;
  badges: { featured: boolean; new: boolean };
};

export type AdFieldAnswer = {
  field_id: number;
  key: string;
  label: Translatable;
  type: string | null;
  value: unknown;
  options?: Record<string, Translatable>;
};

export type AdMedia = {
  images: Array<{ id: number; url: string; name: string }>;
  video: string | null;
  video_link: string | null;
};

export type AdPage = {
  id: number;
  address: string;
  path: string;
  title: Translatable | null;
  description: Translatable | null;
  price: string | null;
  category: { id: number; name: Translatable; slug: string } | null;
  location: { id: number; name: Translatable; parent_id: number | null } | null;
  fields: AdFieldAnswer[];
  media: AdMedia;
  contact: { whatsapp: boolean; phone: boolean };
  published_at: string | null;
  expires_at: string | null;
  rating: { ad: { average: number; count: number }; advertiser: { average: number } | null };
  related: AdCard[];
  meta: { title: Translatable; description: Translatable };
};

export type MyAd = AdCard & {
  status: string;
  funding: string;
  rejection_reason: string | null;
  suspension_reason: string | null;
  has_pending_edit: boolean;
  draft: { title: Translatable; submitted_at: string } | null;
  deleted_at: string | null;
};

export type MyAdDetail = AdPage & {
  status: string;
  funding: string;
  rejection_reason: string | null;
  suspension_reason: string | null;
  has_pending_edit: boolean;
  contact_whatsapp: boolean;
  contact_phone: boolean;
  whatsapp_number: string | null;
  phone_number: string | null;
  category_id: number;
  location_id: number | null;
  values: Record<string, unknown>;
};

export type Category = {
  id: number;
  parent_id: number | null;
  name: Translatable;
  slug: string;
  position: number;
  is_hidden: boolean;
  is_restricted: boolean;
  children: Category[];
};

export type Location = {
  id: number;
  parent_id: number | null;
  name: Translatable;
  slug: string;
  position: number;
  is_hidden: boolean;
  children: Location[];
};

export type CategoryField = {
  id: number;
  category_id: number;
  key: string;
  type: string | null;
  label: Translatable;
  placeholder: Translatable | null;
  is_required: boolean;
  is_filterable: boolean;
  position: number;
  is_hidden: boolean;
  allows_link: boolean;
  options: Array<{ id?: number; value: string; name: Translatable; position?: number }>;
};

export type CategoryForm = { category: Category; fields: CategoryField[] };

export type SearchFilters = {
  category_id: number | null;
  fields: Array<{
    field_id: number;
    key: string;
    label: Translatable;
    type: string | null;
    options: Array<{ id: number; value: string; name: Translatable }>;
  }>;
  sorts: string[];
};

export type User = {
  id: number;
  name: string;
  email: string;
  mobile: string | null;
  area: string | null;
  location_id: number | null;
  status: string;
  locale: string;
  direction: string;
  email_verified_at: string | null;
  needs_profile_details: boolean;
  roles?: string[];
  permissions?: string[];
  created_at?: string;
};

export type Session = { access_token: string; token_type: string; expires_in: number; data: User };

export type HomeSection = {
  id: number;
  type: 'banner' | 'categories' | 'ads_slider' | 'text_block';
  title: Translatable | null;
  position: number;
  body?: Translatable | null;
  image?: string | null;
  link?: string | null;
  categories?: Category[];
  ads?: AdCard[];
};

export type Package = {
  id: number;
  name: Translatable;
  slug: string;
  price: string;
  is_active: boolean;
  ads_count: number;
  period_days: number;
  rights: {
    home_ads_count: number;
    top_of_category: boolean;
    related_ads: boolean;
    slots?: Array<{
      id: number;
      position: number;
      max_images: number;
      max_image_kb: number;
      max_video_files: number;
      max_video_kb: number;
    }>;
    category_ids?: number[];
  };
};

export type PaymentMethod = {
  id: number;
  name: Translatable;
  instructions: Translatable | null;
  account_number: string;
  type: string;
  is_enabled: boolean;
  position: number;
};

export type PaymentRequest = {
  id: number;
  status: string;
  package: { id: number; name: Translatable };
  payment_method: { id: number; name: Translatable; account_number: string } | null;
  price: string;
  discount_amount: string;
  total_amount: string;
  coupon_code: string | null;
  note: string | null;
  rejection_reason: string | null;
  proof: { file_name: string; mime_type: string; size: number; url: string } | null;
  subscription_id: number | null;
  invoice: { id: number; number: string } | null;
  user?: { id: number; name: string; email: string } | null;
  created_at: string;
  reviewed_at: string | null;
};

export type Invoice = {
  id: number;
  number: string;
  package_name: Translatable;
  price: string;
  discount_amount: string;
  total_amount: string;
  currency: string;
  coupon_code: string | null;
  issued_at: string;
  pdf: { file_name: string; size: number; url: string } | null;
};

export type Subscription = {
  id: number;
  package: { id: number; name: Translatable; ads_count: number };
  status: string;
  source: string;
  starts_at: string | null;
  ends_on: string | null;
  remaining_ads: number;
  used_ads: number;
};

export type Dashboard = {
  ads: Array<{
    id: number;
    address: string;
    title: Translatable | null;
    status: string;
    waiting_for_approval: boolean;
    rating: { count: number; average: number; good: number };
    stats: Record<string, number>;
  }>;
  allowance: {
    ads_count?: number;
    quota?: number;
    used?: number;
    remaining?: number;
    duration_days?: number;
    renews_monthly?: boolean;
    cycle_started_on?: string | null;
    [key: string]: unknown;
  };
  package: { id: number; name: Translatable; ends_at: string | null } | null;
  payment_requests: Array<{
    id: number;
    package_name: Translatable;
    total_amount: number;
    status: string;
    created_at: string;
  }>;
  invoices: Array<{ id: number; number: string; total_amount: number; currency: string; issued_at: string }>;
  unread_notifications: number;
};

export type Notification = {
  id: string;
  type: string | null;
  data: { type?: string; title?: string; body?: string; message?: string; url?: string; [key: string]: unknown };
  read_at: string | null;
  created_at: string;
};

export type Review = {
  id: number;
  ad_id: number;
  rating: number;
  advertiser_rating: number | null;
  comment: string | null;
  status: string;
  author: string | null;
  rejection_reason: string | null;
  created_at: string;
};

export type Report = {
  id: number;
  ad_id: number;
  reason: { id: number; name: Translatable } | null;
  note: string | null;
  status: string;
  handler_note: string | null;
  handled_at: string | null;
  created_at: string;
};

export type ReportReason = { id: number; name: Translatable; is_active: boolean; position: number };

export type AdminAd = AdCard & {
  status: string;
  funding: string;
  rejection_reason: string | null;
  suspension_reason: string | null;
  is_pinned?: boolean;
  owner: { id: number; name: string; mobile: string | null } | null;
  category: { id: number; name: Translatable } | null;
  pending_edit: { version: number; title: Translatable; submitted_at: string } | null;
};

export type AdminDashboard = {
  ads: { pending: number; live: number; expired: number; pending_edits: number };
  reports: { open: number };
  reviews: { pending: number };
  payments: { pending: number };
  users: { total: number };
  subscriptions: { active: number };
};

export type Setting = { key: string; value: unknown; type: string; group: string; updated_at: string | null };

export type Role = { id: number; name: string; permissions?: string[]; users_count?: number };

export type AuditLog = {
  id: number;
  actor_id: number | null;
  action: string;
  target_type: string | null;
  target_id: number | null;
  old_values: Record<string, unknown> | null;
  new_values: Record<string, unknown> | null;
  created_at: string;
};

export type Page = {
  id: number;
  slug: string;
  type: string;
  title: Translatable;
  body: Translatable;
  version: number;
  is_published: boolean;
  updated_at: string;
};

export type Partner = {
  id: number;
  name: Translatable;
  slug: string;
  is_active: boolean;
  note: string | null;
  batches_count?: number;
  coupons?: { total: number; unused: number; reserved: number; used: number; expired: number };
};

export type CouponBatch = {
  id: number;
  partner: { id: number; name: Translatable } | null;
  name: Translatable;
  quantity: number;
  prefix: string;
  digits: number;
  discount_type: string;
  discount_value: string;
  starts_at: string;
  ends_at: string;
  total_uses: number | null;
  uses_per_code: number;
  uses_per_user: number;
  packages: Array<{ id: number; name: Translatable }>;
  codes: Record<string, number> | null;
  created_at: string;
};

export type Coupon = {
  id: number;
  code: string;
  state: string;
  batch: { id: number; name: Translatable } | null;
  uses: { confirmed: number; reserved: number };
};

export type QueueEntry = {
  id: number;
  position: number;
  ad: { id: number; title: Translatable | null; address: string; is_pinned: boolean; published_at: string | null };
  hold_hours: number;
  holds_until: string | null;
  arranged: boolean;
};

export type HomePlacement = {
  id: number;
  position: number;
  ad: { id: number; title: Translatable | null; address: string } | null;
  starts_at: string | null;
  ends_at: string | null;
  is_override: boolean;
  showing: boolean;
};

export type HomeSectionAdmin = {
  id: number;
  type: string;
  position: number;
  is_visible: boolean;
  visible_from: string | null;
  visible_until: string | null;
  title: Translatable;
  body: Translatable | null;
  settings: Record<string, unknown> | null;
  image: string | null;
};

export type FreeAllowance = {
  ads_count: number;
  duration_days: number;
  renews_monthly: boolean;
  auto_grant: boolean;
  home_ads_count: number;
  top_of_category: boolean;
  related_ads: boolean;
  places: Array<{ id?: number; position: number; ads_count?: number }>;
  [key: string]: unknown;
};
