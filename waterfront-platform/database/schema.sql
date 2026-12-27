-- A fresh Waterfront database only. IDs and relationships do not reference VNV.
CREATE TABLE IF NOT EXISTS club_users (
    id CHAR(32) PRIMARY KEY,
    email VARCHAR(190) NOT NULL UNIQUE,
    name VARCHAR(120) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role VARCHAR(10) NOT NULL DEFAULT 'member',
    status VARCHAR(12) NOT NULL DEFAULT 'pending',
    created_at BIGINT NOT NULL,
    verified_at BIGINT,
    terms_version VARCHAR(24) NOT NULL,
    terms_at BIGINT NOT NULL
);
-- County capacity is locked during each approval or transfer. Existing members
-- without a county remain active, but new approvals must have one assigned.
CREATE TABLE IF NOT EXISTS club_member_regions (
    user_id CHAR(32) PRIMARY KEY,
    county VARCHAR(24) NOT NULL DEFAULT '',
    referral_code CHAR(10) NOT NULL UNIQUE,
    referred_by CHAR(32),
    FOREIGN KEY (user_id) REFERENCES club_users(id) ON DELETE CASCADE,
    FOREIGN KEY (referred_by) REFERENCES club_users(id) ON DELETE SET NULL
);
-- Operational contact corrections do not replace the submitted application or login.
CREATE TABLE IF NOT EXISTS club_user_contacts (
    user_id CHAR(32) PRIMARY KEY,
    phone VARCHAR(32) NOT NULL,
    contact_email VARCHAR(190) NOT NULL DEFAULT '',
    updated_at BIGINT NOT NULL,
    FOREIGN KEY (user_id) REFERENCES club_users(id) ON DELETE CASCADE
);
CREATE TABLE IF NOT EXISTS club_service_counties (
    county VARCHAR(24) PRIMARY KEY,
    enabled SMALLINT NOT NULL,
    updated_at BIGINT NOT NULL,
    updated_by CHAR(32)
);
-- Private onboarding material is shared explicitly with the reviewing administrator.
CREATE TABLE IF NOT EXISTS club_member_invites (
    user_id CHAR(32) PRIMARY KEY,
    program VARCHAR(10) NOT NULL,
    phone VARCHAR(32) NOT NULL,
    organization VARCHAR(140) NOT NULL DEFAULT '',
    description VARCHAR(2000) NOT NULL DEFAULT '',
    website VARCHAR(300) NOT NULL DEFAULT '',
    invited_at BIGINT NOT NULL,
    FOREIGN KEY (user_id) REFERENCES club_users(id) ON DELETE CASCADE
);
CREATE TABLE IF NOT EXISTS club_application_profiles (
    user_id CHAR(32) PRIMARY KEY,
    introduction VARCHAR(400) NOT NULL,
    phone VARCHAR(32) NOT NULL,
    jpeg MEDIUMBLOB NOT NULL,
    updated_at BIGINT NOT NULL,
    FOREIGN KEY (user_id) REFERENCES club_users(id) ON DELETE CASCADE
);
-- Optional application answers are private to the applicant and Level 1.
CREATE TABLE IF NOT EXISTS club_application_preferences (
    user_id CHAR(32) PRIMARY KEY,
    interests TEXT NOT NULL,
    outings TEXT NOT NULL,
    social_links TEXT NOT NULL,
    updated_at BIGINT NOT NULL,
    FOREIGN KEY (user_id) REFERENCES club_application_profiles(user_id) ON DELETE CASCADE
);
-- Public interest is independent of registration and paid membership.
CREATE TABLE IF NOT EXISTS club_website_requests (
    id CHAR(32) PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    email VARCHAR(190) NOT NULL,
    phone VARCHAR(32) NOT NULL,
    city VARCHAR(120) NOT NULL,
    county VARCHAR(24) NOT NULL,
    interests TEXT NOT NULL,
    status VARCHAR(12) NOT NULL,
    received_at BIGINT NOT NULL,
    updated_at BIGINT NOT NULL,
    updated_by CHAR(32) NULL
);
-- An operator approval prepares an offer and never grants club access.
-- A signed agreement does not grant a term or imply payment.
CREATE TABLE IF NOT EXISTS club_membership_requests (
    id CHAR(32) PRIMARY KEY,
    user_id CHAR(32) NOT NULL,
    kind VARCHAR(12) NOT NULL,
    state VARCHAR(24) NOT NULL DEFAULT 'requested',
    created_at BIGINT NOT NULL,
    decided_at BIGINT,
    decided_by CHAR(32),
    FOREIGN KEY (user_id) REFERENCES club_users(id) ON DELETE CASCADE,
    FOREIGN KEY (decided_by) REFERENCES club_users(id) ON DELETE SET NULL
);
-- The exact agreement and price are set by an operator for each offer.
-- A signed PDF is kept inside the Waterfront database, never the web root.
CREATE TABLE IF NOT EXISTS club_membership_offers (
    id CHAR(32) PRIMARY KEY,
    request_id CHAR(32) NOT NULL UNIQUE,
    user_id CHAR(32) NOT NULL,
    concept VARCHAR(160) NOT NULL,
    amount_cents INT NOT NULL,
    agreement_text TEXT NOT NULL,
    state VARCHAR(16) NOT NULL DEFAULT 'draft',
    created_by CHAR(32) NOT NULL,
    created_at BIGINT NOT NULL,
    offered_at BIGINT,
    signed_at BIGINT,
    signer_name VARCHAR(120),
    signature_method VARCHAR(12),
    signed_ip VARCHAR(45),
    pdf_sha256 CHAR(64),
    signed_pdf MEDIUMBLOB,
    FOREIGN KEY (request_id) REFERENCES club_membership_requests(id),
    FOREIGN KEY (user_id) REFERENCES club_users(id),
    FOREIGN KEY (created_by) REFERENCES club_users(id)
);
-- Additive program marker: an ordinary membership payment can never grant
-- sponsor privileges. Existing offers have no row and remain member offers.
CREATE TABLE IF NOT EXISTS club_membership_offer_programs (
    offer_id CHAR(32) PRIMARY KEY,
    program VARCHAR(12) NOT NULL,
    monthly_cents INT,
    interval_unit VARCHAR(8) NOT NULL DEFAULT 'year',
    FOREIGN KEY (offer_id) REFERENCES club_membership_offers(id) ON DELETE CASCADE
);
-- Membership pricing. opens_at is retained for legacy installations only.
CREATE TABLE IF NOT EXISTS club_membership_billing (
    id INT PRIMARY KEY,
    member_cents INT NOT NULL,
    founder_cents INT NOT NULL,
    sponsor_cents INT NULL,
    member_monthly_cents INT NULL,
    sponsor_monthly_cents INT NULL,
    payments_enabled INT NOT NULL DEFAULT 0,
    opens_at BIGINT NULL,
    updated_at BIGINT NOT NULL,
    updated_by CHAR(32) NULL
);
-- Level 5 uses the existing identity. The track is not an access grant.
CREATE TABLE IF NOT EXISTS club_membership_paths (
    user_id CHAR(32) PRIMARY KEY,
    program VARCHAR(12) NULL,
    founder_cents INT NULL,
    vendor_title VARCHAR(140) NULL,
    vendor_plan VARCHAR(600) NULL,
    vendor_price VARCHAR(250) NULL,
    updated_at BIGINT NOT NULL,
    FOREIGN KEY (user_id) REFERENCES club_users(id) ON DELETE CASCADE
);
CREATE TABLE IF NOT EXISTS club_sponsor_profiles (
    user_id CHAR(32) PRIMARY KEY,
    organization VARCHAR(140) NOT NULL,
    description VARCHAR(2000) NOT NULL,
    website VARCHAR(300) NOT NULL DEFAULT '',
    state VARCHAR(12) NOT NULL DEFAULT 'pending',
    updated_at BIGINT NOT NULL,
    reviewed_at BIGINT,
    reviewed_by CHAR(32),
    FOREIGN KEY (user_id) REFERENCES club_users(id) ON DELETE CASCADE,
    FOREIGN KEY (reviewed_by) REFERENCES club_users(id) ON DELETE SET NULL
);
CREATE TABLE IF NOT EXISTS club_sponsor_details (
    user_id CHAR(32) PRIMARY KEY,
    vendor SMALLINT NOT NULL,
    categories TEXT NOT NULL,
    social_links TEXT NOT NULL,
    business_address VARCHAR(240) NOT NULL DEFAULT '',
    show_address SMALLINT NOT NULL DEFAULT 0,
    show_phone SMALLINT NOT NULL DEFAULT 0,
    show_social SMALLINT NOT NULL DEFAULT 0,
    show_photo SMALLINT NOT NULL DEFAULT 0,
    photo MEDIUMBLOB NOT NULL,
    first_experience_id CHAR(32) NULL,
    FOREIGN KEY (user_id) REFERENCES club_sponsor_profiles(user_id) ON DELETE CASCADE
);
CREATE TABLE IF NOT EXISTS club_sponsor_services (
    id CHAR(32) PRIMARY KEY,
    user_id CHAR(32) NOT NULL,
    title VARCHAR(120) NOT NULL,
    description VARCHAR(2000) NOT NULL,
    min_cents INT NOT NULL,
    max_cents INT NOT NULL,
    jpeg MEDIUMBLOB NOT NULL,
    updated_at BIGINT NOT NULL,
    FOREIGN KEY (user_id) REFERENCES club_sponsor_profiles(user_id) ON DELETE CASCADE
);
-- Sponsor coverage is independent from an existing member renewal schedule.
-- It is added only by Level 1 after a signed sponsor agreement is fulfilled.
CREATE TABLE IF NOT EXISTS club_sponsor_terms (
    offer_id CHAR(32) PRIMARY KEY,
    user_id CHAR(32) NOT NULL,
    starts_at BIGINT NOT NULL,
    ends_at BIGINT NOT NULL,
    FOREIGN KEY (offer_id) REFERENCES club_membership_offers(id),
    FOREIGN KEY (user_id) REFERENCES club_users(id)
);
-- A checkout reference belongs to a signed legacy agreement or authorized
-- annual membership charge. No card data is stored; return URLs cannot mark it paid.
CREATE TABLE IF NOT EXISTS club_membership_checkouts (
    offer_id CHAR(32) PRIMARY KEY,
    provider_account VARCHAR(100) NOT NULL,
    provider_session VARCHAR(190) NOT NULL UNIQUE,
    checkout_url VARCHAR(1000) NOT NULL,
    created_at BIGINT NOT NULL,
    FOREIGN KEY (offer_id) REFERENCES club_membership_offers(id)
);
-- Provider confirmation is recorded separately. Payment alone never grants
-- member or sponsor access; Level 1 explicitly activates the term.
CREATE TABLE IF NOT EXISTS club_membership_verified_payments (
    offer_id CHAR(32) PRIMARY KEY,
    provider_session VARCHAR(190) NOT NULL UNIQUE,
    provider_payment VARCHAR(190) NOT NULL UNIQUE,
    amount_cents INT NOT NULL,
    currency CHAR(3) NOT NULL,
    verified_at BIGINT NOT NULL,
    FOREIGN KEY (offer_id) REFERENCES club_membership_offers(id)
);
-- Hosted Sandbox results never settle an annual membership or activate access.
CREATE TABLE IF NOT EXISTS club_membership_sandbox_checkouts (
    offer_id CHAR(32) PRIMARY KEY,
    provider_account VARCHAR(100) NOT NULL,
    provider_session VARCHAR(190) NOT NULL UNIQUE,
    checkout_url VARCHAR(1000) NOT NULL,
    created_at BIGINT NOT NULL,
    interval_unit VARCHAR(8) NOT NULL DEFAULT 'year',
    FOREIGN KEY (offer_id) REFERENCES club_membership_offers(id)
);
CREATE TABLE IF NOT EXISTS club_membership_sandbox_payments (
    offer_id CHAR(32) PRIMARY KEY,
    provider_session VARCHAR(190) NOT NULL UNIQUE,
    provider_payment VARCHAR(190) NOT NULL UNIQUE,
    amount_cents INT NOT NULL,
    currency CHAR(3) NOT NULL,
    verified_at BIGINT NOT NULL,
    FOREIGN KEY (offer_id) REFERENCES club_membership_offers(id)
);
-- One immutable term per signed offer. Stripe terms require captured-payment
-- verification; Level 1 manual terms have a separate, auditable grant record.
CREATE TABLE IF NOT EXISTS club_membership_terms (
    id CHAR(32) PRIMARY KEY,
    offer_id CHAR(32) NOT NULL UNIQUE,
    user_id CHAR(32) NOT NULL,
    provider_session VARCHAR(190) NOT NULL UNIQUE,
    provider_payment VARCHAR(190) NOT NULL UNIQUE,
    amount_cents INT NOT NULL,
    currency CHAR(3) NOT NULL,
    paid_at BIGINT NOT NULL,
    starts_at BIGINT NOT NULL,
    ends_at BIGINT NOT NULL,
    FOREIGN KEY (offer_id) REFERENCES club_membership_offers(id),
    FOREIGN KEY (user_id) REFERENCES club_users(id)
);
-- Level 1 manual fulfillment is never represented as a verified Stripe payment.
-- The linked term uses a clearly marked internal reference, not a provider ID.
CREATE TABLE IF NOT EXISTS club_manual_membership_grants (
    id CHAR(32) PRIMARY KEY,
    offer_id CHAR(32) NOT NULL UNIQUE,
    term_id CHAR(32) NOT NULL UNIQUE,
    grant_type VARCHAR(20) NOT NULL,
    external_reference VARCHAR(160),
    reason VARCHAR(500) NOT NULL,
    recorded_by CHAR(32) NOT NULL,
    recorded_at BIGINT NOT NULL,
    FOREIGN KEY (offer_id) REFERENCES club_membership_offers(id),
    FOREIGN KEY (term_id) REFERENCES club_membership_terms(id),
    FOREIGN KEY (recorded_by) REFERENCES club_users(id)
);
-- Direct courtesy access, independent of the signed-order and payment ledgers.
CREATE TABLE IF NOT EXISTS club_complimentary_terms (
    id CHAR(32) PRIMARY KEY,
    user_id CHAR(32) NOT NULL,
    program VARCHAR(10) NOT NULL,
    starts_at BIGINT NOT NULL,
    ends_at BIGINT NOT NULL,
    reason VARCHAR(500) NOT NULL,
    recorded_by CHAR(32),
    recorded_at BIGINT NOT NULL,
    UNIQUE (user_id,program,ends_at),
    FOREIGN KEY (user_id) REFERENCES club_users(id) ON DELETE CASCADE,
    FOREIGN KEY (recorded_by) REFERENCES club_users(id) ON DELETE SET NULL
);
-- Only Level 1 may choose the destination account. API/webhook secrets stay in
-- the server environment and are never stored in this database.
CREATE TABLE IF NOT EXISTS club_payment_settings (
    id INT PRIMARY KEY,
    stripe_account_id VARCHAR(100) NOT NULL,
    test_checkout_enabled INT NOT NULL DEFAULT 0,
    updated_by CHAR(32) NOT NULL,
    updated_at BIGINT NOT NULL,
    FOREIGN KEY (updated_by) REFERENCES club_users(id)
);
-- Dedicated Waterfront provider vault. Never share VNV's credential rows or
-- encryption key. Activation is explicit and limited to verified providers.
CREATE TABLE IF NOT EXISTS club_payment_providers (
    id CHAR(32) PRIMARY KEY,
    provider_type VARCHAR(12) NOT NULL,
    provider_name VARCHAR(100) NOT NULL,
    environment VARCHAR(12) NOT NULL,
    currency CHAR(3) NOT NULL DEFAULT 'USD',
    public_key VARCHAR(255) NOT NULL DEFAULT '',
    secret_cipher TEXT NOT NULL,
    webhook_cipher TEXT NOT NULL,
    location_id VARCHAR(100) NOT NULL DEFAULT '',
    is_active INT NOT NULL DEFAULT 0,
    is_verified INT NOT NULL DEFAULT 0,
    last_verified_at BIGINT,
    updated_by CHAR(32) NOT NULL,
    updated_at BIGINT NOT NULL,
    FOREIGN KEY (updated_by) REFERENCES club_users(id)
);
-- Provider tokens and display details only. Each card has its own renewal authorization.
CREATE TABLE IF NOT EXISTS club_client_saved_payment_methods (
    id CHAR(32) PRIMARY KEY,
    user_id CHAR(32) NOT NULL,
    provider_id CHAR(32) NOT NULL,
    provider_customer_id VARCHAR(190) NOT NULL,
    provider_payment_method_id VARCHAR(190),
    setup_checkout_id VARCHAR(190) UNIQUE,
    brand VARCHAR(32),
    last4 CHAR(4),
    exp_month INT,
    exp_year INT,
    is_default INT NOT NULL DEFAULT 0,
    authorized_at BIGINT,
    phone_authorized_at BIGINT,
    revoked_at BIGINT,
    state VARCHAR(16) NOT NULL,
    created_at BIGINT NOT NULL,
    UNIQUE (provider_id,provider_payment_method_id),
    FOREIGN KEY (user_id) REFERENCES club_users(id) ON DELETE CASCADE,
    FOREIGN KEY (provider_id) REFERENCES club_payment_providers(id)
);
-- Waterfront schedules each renewal. Stripe stores the card, identified by its payment method ID.
CREATE TABLE IF NOT EXISTS club_membership_subscriptions (
    id CHAR(32) PRIMARY KEY,
    user_id CHAR(32) NOT NULL,
    provider_id CHAR(32) NOT NULL,
    program VARCHAR(12) NOT NULL,
    interval_unit VARCHAR(8) NOT NULL,
    amount_cents INT NOT NULL,
    checkout_id VARCHAR(190) NOT NULL UNIQUE,
    subscription_id VARCHAR(190) UNIQUE,
    customer_id VARCHAR(190),
    payment_method_id VARCHAR(190),
    cycle_anchor BIGINT,
    intent_id VARCHAR(190),
    attempt_id CHAR(32),
    setup_checkout_id VARCHAR(190),
    environment VARCHAR(12) NOT NULL DEFAULT 'production',
    state VARCHAR(24) NOT NULL,
    due_at BIGINT NOT NULL,
    created_at BIGINT NOT NULL,
    FOREIGN KEY (user_id) REFERENCES club_users(id),
    FOREIGN KEY (provider_id) REFERENCES club_payment_providers(id)
);
-- A declined card may be tried only once per renewal period.
CREATE TABLE IF NOT EXISTS club_membership_renewal_attempts (
    id CHAR(32) PRIMARY KEY,
    plan_id CHAR(32) NOT NULL,
    due_at BIGINT NOT NULL,
    method_id CHAR(32) NOT NULL,
    intent_id VARCHAR(190) NOT NULL UNIQUE,
    state VARCHAR(16) NOT NULL,
    created_at BIGINT NOT NULL,
    FOREIGN KEY (plan_id) REFERENCES club_membership_subscriptions(id)
);
-- Waterfront's own SMTP settings become active after a successful Level 1 test.
-- The encryption key is private server configuration, never stored here.
CREATE TABLE IF NOT EXISTS club_smtp_settings (
    id INT PRIMARY KEY,
    smtp_host VARCHAR(255) NOT NULL,
    smtp_port INT NOT NULL,
    smtp_security VARCHAR(8) NOT NULL,
    smtp_user VARCHAR(255) NOT NULL,
    smtp_password_cipher TEXT NOT NULL,
    from_email VARCHAR(190) NOT NULL,
    from_name VARCHAR(120) NOT NULL,
    verified_at BIGINT NOT NULL,
    updated_by CHAR(32) NOT NULL,
    updated_at BIGINT NOT NULL,
    FOREIGN KEY (updated_by) REFERENCES club_users(id)
);
CREATE TABLE IF NOT EXISTS club_capacities (
    scope VARCHAR(24) PRIMARY KEY,
    max_members INT NOT NULL
);
CREATE TABLE IF NOT EXISTS club_partner_categories (
    slug VARCHAR(32) PRIMARY KEY,
    description VARCHAR(400) NOT NULL,
    image_url VARCHAR(500) NOT NULL DEFAULT '',
    sort_order INT NOT NULL DEFAULT 0
);
CREATE TABLE IF NOT EXISTS club_partners (
    id CHAR(32) PRIMARY KEY,
    category_slug VARCHAR(32) NOT NULL,
    name VARCHAR(140) NOT NULL,
    summary VARCHAR(500) NOT NULL,
    area VARCHAR(120) NOT NULL DEFAULT '',
    benefit VARCHAR(250) NOT NULL DEFAULT '',
    website VARCHAR(500) NOT NULL DEFAULT '',
    logo_url VARCHAR(500) NOT NULL DEFAULT '',
    status VARCHAR(12) NOT NULL DEFAULT 'draft',
    sort_order INT NOT NULL DEFAULT 0,
    created_at BIGINT NOT NULL,
    updated_at BIGINT NOT NULL,
    FOREIGN KEY (category_slug) REFERENCES club_partner_categories(slug)
);
CREATE TABLE IF NOT EXISTS club_partner_logos (
    partner_id CHAR(32) PRIMARY KEY,
    jpeg MEDIUMBLOB NOT NULL,
    FOREIGN KEY (partner_id) REFERENCES club_partners(id) ON DELETE CASCADE
);
CREATE TABLE IF NOT EXISTS club_partner_accounts (
    partner_id CHAR(32) PRIMARY KEY,
    user_id CHAR(32) UNIQUE,
    FOREIGN KEY (partner_id) REFERENCES club_partners(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES club_users(id) ON DELETE SET NULL
);
CREATE TABLE IF NOT EXISTS club_partner_codes (
    code VARCHAR(16) PRIMARY KEY,
    partner_id CHAR(32) NOT NULL,
    member_id CHAR(32) NOT NULL,
    created_at BIGINT NOT NULL,
    redeemed_at BIGINT DEFAULT NULL,
    redeemed_by CHAR(32) DEFAULT NULL,
    FOREIGN KEY (partner_id) REFERENCES club_partners(id),
    FOREIGN KEY (member_id) REFERENCES club_users(id),
    FOREIGN KEY (redeemed_by) REFERENCES club_users(id)
);
-- Waterfront CRM is isolated from VNV Events CRM and from the public member directory.
CREATE TABLE IF NOT EXISTS club_crm_categories (
    id CHAR(32) PRIMARY KEY,
    name VARCHAR(120) NOT NULL UNIQUE,
    created_at BIGINT NOT NULL
);
CREATE TABLE IF NOT EXISTS club_crm_stages (
    id CHAR(32) PRIMARY KEY,
    name VARCHAR(120) NOT NULL UNIQUE,
    sort_order INT NOT NULL DEFAULT 0,
    created_at BIGINT NOT NULL
);
CREATE TABLE IF NOT EXISTS club_crm_statuses (
    id CHAR(32) PRIMARY KEY,
    name VARCHAR(120) NOT NULL UNIQUE,
    created_at BIGINT NOT NULL
);
CREATE TABLE IF NOT EXISTS club_crm_leads (
    id CHAR(32) PRIMARY KEY,
    name VARCHAR(140) NOT NULL,
    email VARCHAR(190) NOT NULL UNIQUE,
    phone VARCHAR(40) NOT NULL DEFAULT '',
    address VARCHAR(300) NOT NULL DEFAULT '',
    language VARCHAR(20) NOT NULL DEFAULT 'english',
    comments VARCHAR(1000) NOT NULL DEFAULT '',
    category_id CHAR(32) NOT NULL,
    stage_id CHAR(32) NOT NULL,
    status_id CHAR(32) NOT NULL,
    archived INT NOT NULL DEFAULT 0,
    created_by CHAR(32) NOT NULL,
    updated_by CHAR(32) NOT NULL,
    created_at BIGINT NOT NULL,
    updated_at BIGINT NOT NULL,
    FOREIGN KEY (category_id) REFERENCES club_crm_categories(id),
    FOREIGN KEY (stage_id) REFERENCES club_crm_stages(id),
    FOREIGN KEY (status_id) REFERENCES club_crm_statuses(id),
    FOREIGN KEY (created_by) REFERENCES club_users(id),
    FOREIGN KEY (updated_by) REFERENCES club_users(id)
);
CREATE TABLE IF NOT EXISTS club_crm_history (
    id CHAR(32) PRIMARY KEY,
    lead_id CHAR(32) NOT NULL,
    revision INT NOT NULL,
    old_stage VARCHAR(120) NOT NULL DEFAULT '',
    new_stage VARCHAR(120) NOT NULL DEFAULT '',
    old_status VARCHAR(120) NOT NULL DEFAULT '',
    new_status VARCHAR(120) NOT NULL DEFAULT '',
    note VARCHAR(1000) NOT NULL DEFAULT '',
    actor_id CHAR(32) NOT NULL,
    created_at BIGINT NOT NULL,
    FOREIGN KEY (lead_id) REFERENCES club_crm_leads(id) ON DELETE CASCADE,
    FOREIGN KEY (actor_id) REFERENCES club_users(id),
    UNIQUE (lead_id, revision)
);
CREATE TABLE IF NOT EXISTS club_crm_category_profiles (
    category_id CHAR(32) PRIMARY KEY,
    profile VARCHAR(12) NOT NULL,
    FOREIGN KEY (category_id) REFERENCES club_crm_categories(id) ON DELETE CASCADE
);
CREATE TABLE IF NOT EXISTS club_crm_lead_details (
    lead_id CHAR(32) PRIMARY KEY,
    fields TEXT NOT NULL,
    FOREIGN KEY (lead_id) REFERENCES club_crm_leads(id) ON DELETE CASCADE
);
CREATE TABLE IF NOT EXISTS club_crm_defaults (
    default_id CHAR(32) PRIMARY KEY
);
CREATE TABLE IF NOT EXISTS club_tokens (
    digest CHAR(64) PRIMARY KEY,
    user_id CHAR(32) NOT NULL,
    purpose VARCHAR(16) NOT NULL,
    expires_at BIGINT NOT NULL,
    FOREIGN KEY (user_id) REFERENCES club_users(id) ON DELETE CASCADE
);
CREATE TABLE IF NOT EXISTS club_limits (
    bucket CHAR(64) PRIMARY KEY,
    hits INT NOT NULL,
    expires_at BIGINT NOT NULL
);
CREATE TABLE IF NOT EXISTS club_experiences (
    id CHAR(32) PRIMARY KEY,
    title VARCHAR(140) NOT NULL,
    description TEXT NOT NULL,
    category VARCHAR(24) NOT NULL,
    location VARCHAR(160) NOT NULL,
    starts_at BIGINT NOT NULL,
    ends_at BIGINT NOT NULL,
    deadline BIGINT NOT NULL,
    capacity INT NOT NULL,
    status VARCHAR(12) NOT NULL,
    method VARCHAR(12) NOT NULL
);
-- Listing photos are independent of event albums and never give access to attendee photos.
CREATE TABLE IF NOT EXISTS club_experience_addresses (
    experience_id CHAR(32) PRIMARY KEY,
    address VARCHAR(240) NOT NULL,
    FOREIGN KEY (experience_id) REFERENCES club_experiences(id) ON DELETE CASCADE
);
CREATE TABLE IF NOT EXISTS club_experience_images (
    experience_id CHAR(32) NOT NULL,
    slot INT NOT NULL,
    revision CHAR(32) NOT NULL,
    jpeg MEDIUMBLOB NOT NULL,
    PRIMARY KEY (experience_id,slot),
    FOREIGN KEY (experience_id) REFERENCES club_experiences(id) ON DELETE CASCADE
);
-- A host link classifies an experience even if its host later closes their account.
CREATE TABLE IF NOT EXISTS club_experience_hosts (
    experience_id CHAR(32) PRIMARY KEY,
    user_id CHAR(32),
    organization VARCHAR(140) NOT NULL,
    review_state VARCHAR(12) NOT NULL,
    review_note VARCHAR(500) NOT NULL DEFAULT '',
    submitted_at BIGINT,
    reviewed_at BIGINT,
    reviewed_by CHAR(32),
    FOREIGN KEY (experience_id) REFERENCES club_experiences(id),
    FOREIGN KEY (user_id) REFERENCES club_users(id) ON DELETE SET NULL,
    FOREIGN KEY (reviewed_by) REFERENCES club_users(id) ON DELETE SET NULL
);
CREATE TABLE IF NOT EXISTS club_experience_organizer_channels (
    experience_id CHAR(32) PRIMARY KEY,
    checkout_url VARCHAR(2048) NOT NULL DEFAULT '',
    contact_kind VARCHAR(12) NOT NULL DEFAULT '',
    contact_value VARCHAR(190) NOT NULL DEFAULT '',
    FOREIGN KEY (experience_id) REFERENCES club_experience_hosts(experience_id) ON DELETE CASCADE
);
-- Invitations and external payment reports do not reserve capacity or collect funds.
CREATE TABLE IF NOT EXISTS club_host_guests (
    experience_id CHAR(32) NOT NULL,
    user_id CHAR(32) NOT NULL,
    invited_at BIGINT,
    reported_at BIGINT,
    verified_at BIGINT,
    verified_by CHAR(32),
    PRIMARY KEY (experience_id,user_id),
    FOREIGN KEY (experience_id) REFERENCES club_experience_hosts(experience_id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES club_users(id) ON DELETE CASCADE,
    FOREIGN KEY (verified_by) REFERENCES club_users(id) ON DELETE SET NULL
);
CREATE TABLE IF NOT EXISTS club_host_contacts (
    id CHAR(32) PRIMARY KEY,
    owner_id CHAR(32) NOT NULL,
    name VARCHAR(140) NOT NULL,
    email VARCHAR(190) NOT NULL DEFAULT '',
    phone VARCHAR(40) NOT NULL DEFAULT '',
    category VARCHAR(16) NOT NULL,
    source_id CHAR(32),
    notes VARCHAR(1000) NOT NULL DEFAULT '',
    updated_at BIGINT NOT NULL,
    FOREIGN KEY (owner_id) REFERENCES club_users(id) ON DELETE CASCADE,
    FOREIGN KEY (source_id) REFERENCES club_experience_hosts(experience_id) ON DELETE SET NULL
);
-- Archiving is a separate administrative view, not a lifecycle status: completed
-- published events must remain readable by their checked-in gallery members.
CREATE TABLE IF NOT EXISTS club_archived_experiences (
    experience_id CHAR(32) PRIMARY KEY,
    archived_at BIGINT NOT NULL,
    actor_id CHAR(32) NOT NULL,
    FOREIGN KEY (experience_id) REFERENCES club_experiences(id),
    FOREIGN KEY (actor_id) REFERENCES club_users(id)
);
-- Draft ticket configuration follows VNV's ticket types, sales stages and inventory.
-- This configuration does not enable paid checkout.
CREATE TABLE IF NOT EXISTS club_event_ticket_types (
    id CHAR(32) PRIMARY KEY,
    experience_id CHAR(32) NOT NULL,
    name VARCHAR(120) NOT NULL,
    description VARCHAR(500) NOT NULL,
    price_cents INT NOT NULL,
    FOREIGN KEY (experience_id) REFERENCES club_experiences(id)
);
CREATE TABLE IF NOT EXISTS club_event_ticket_stages (
    id CHAR(32) PRIMARY KEY,
    experience_id CHAR(32) NOT NULL,
    name VARCHAR(120) NOT NULL,
    starts_at BIGINT NOT NULL,
    ends_at BIGINT NOT NULL,
    discount_percent INT NOT NULL,
    FOREIGN KEY (experience_id) REFERENCES club_experiences(id)
);
CREATE TABLE IF NOT EXISTS club_event_ticket_inventory (
    ticket_type_id CHAR(32) NOT NULL,
    stage_id CHAR(32) NOT NULL,
    quantity INT NOT NULL,
    PRIMARY KEY (ticket_type_id,stage_id),
    FOREIGN KEY (ticket_type_id) REFERENCES club_event_ticket_types(id),
    FOREIGN KEY (stage_id) REFERENCES club_event_ticket_stages(id)
);
CREATE TABLE IF NOT EXISTS club_ticket_categories (
    ticket_type_id CHAR(32) PRIMARY KEY,
    category VARCHAR(16) NOT NULL,
    FOREIGN KEY (ticket_type_id) REFERENCES club_event_ticket_types(id)
);
CREATE TABLE IF NOT EXISTS club_ticket_sales (
    id CHAR(32) PRIMARY KEY,
    experience_id CHAR(32) NOT NULL,
    user_id CHAR(32) NOT NULL,
    ticket_type_id CHAR(32) NOT NULL,
    stage_id CHAR(32) NOT NULL,
    provider_id CHAR(32) NOT NULL,
    environment VARCHAR(12) NOT NULL,
    reference VARCHAR(190) NOT NULL UNIQUE,
    amount_cents INT NOT NULL,
    status VARCHAR(12) NOT NULL,
    created_at BIGINT NOT NULL,
    expires_at BIGINT NOT NULL,
    paid_at BIGINT,
    FOREIGN KEY (experience_id) REFERENCES club_experiences(id),
    FOREIGN KEY (user_id) REFERENCES club_users(id),
    FOREIGN KEY (provider_id) REFERENCES club_payment_providers(id),
    FOREIGN KEY (ticket_type_id,stage_id) REFERENCES club_event_ticket_inventory(ticket_type_id,stage_id)
);
CREATE TABLE IF NOT EXISTS club_event_messages (
    id CHAR(32) PRIMARY KEY,
    experience_id CHAR(32) NOT NULL,
    member_id CHAR(32) NOT NULL,
    from_club INT NOT NULL,
    body VARCHAR(2000) NOT NULL,
    created_at BIGINT NOT NULL,
    FOREIGN KEY (experience_id) REFERENCES club_experiences(id),
    FOREIGN KEY (member_id) REFERENCES club_users(id) ON DELETE CASCADE
);
CREATE TABLE IF NOT EXISTS club_reservations (
    id CHAR(32) PRIMARY KEY,
    user_id CHAR(32) NOT NULL,
    experience_id CHAR(32) NOT NULL,
    status VARCHAR(12) NOT NULL,
    created_at BIGINT NOT NULL,
    checked_in_at BIGINT,
    UNIQUE (experience_id, user_id),
    FOREIGN KEY (user_id) REFERENCES club_users(id) ON DELETE CASCADE,
    FOREIGN KEY (experience_id) REFERENCES club_experiences(id)
);
-- Confidential guest feedback and incident cases. One of each per guest and experience.
CREATE TABLE IF NOT EXISTS club_experience_reports (
    id CHAR(32) PRIMARY KEY,
    experience_id CHAR(32) NOT NULL,
    member_id CHAR(32) NOT NULL,
    kind VARCHAR(12) NOT NULL,
    rating VARCHAR(12),
    message TEXT NOT NULL,
    status VARCHAR(12) NOT NULL,
    created_at BIGINT NOT NULL,
    reviewed_at BIGINT,
    reviewed_by CHAR(32),
    UNIQUE (experience_id, member_id, kind),
    FOREIGN KEY (experience_id) REFERENCES club_experiences(id),
    FOREIGN KEY (member_id) REFERENCES club_users(id) ON DELETE CASCADE,
    FOREIGN KEY (reviewed_by) REFERENCES club_users(id) ON DELETE SET NULL
);
CREATE TABLE IF NOT EXISTS club_courtesy_tickets (
    reservation_id CHAR(32) PRIMARY KEY,
    ticket_type_id CHAR(32),
    stage_id CHAR(32),
    recorded_by CHAR(32),
    recorded_at BIGINT NOT NULL,
    FOREIGN KEY (reservation_id) REFERENCES club_reservations(id) ON DELETE CASCADE,
    FOREIGN KEY (ticket_type_id,stage_id) REFERENCES club_event_ticket_inventory(ticket_type_id,stage_id),
    FOREIGN KEY (recorded_by) REFERENCES club_users(id) ON DELETE SET NULL
);
CREATE TABLE IF NOT EXISTS club_staff_assignments (
    experience_id CHAR(32) NOT NULL,
    user_id CHAR(32) NOT NULL,
    PRIMARY KEY (experience_id, user_id),
    FOREIGN KEY (user_id) REFERENCES club_users(id) ON DELETE CASCADE,
    FOREIGN KEY (experience_id) REFERENCES club_experiences(id)
);
CREATE TABLE IF NOT EXISTS club_editorial_marks (
    user_id CHAR(32) NOT NULL,
    item_key VARCHAR(70) NOT NULL,
    PRIMARY KEY (user_id, item_key),
    FOREIGN KEY (user_id) REFERENCES club_users(id) ON DELETE CASCADE
);
CREATE TABLE IF NOT EXISTS club_notices (
    id CHAR(32) PRIMARY KEY,
    user_id CHAR(32) NOT NULL,
    kind VARCHAR(32) NOT NULL,
    title VARCHAR(160) NOT NULL,
    created_at BIGINT NOT NULL,
    read_at BIGINT,
    FOREIGN KEY (user_id) REFERENCES club_users(id) ON DELETE CASCADE
);
CREATE TABLE IF NOT EXISTS club_audit (
    id CHAR(32) PRIMARY KEY,
    actor_id CHAR(32),
    action VARCHAR(40) NOT NULL,
    subject VARCHAR(40),
    created_at BIGINT NOT NULL,
    FOREIGN KEY (actor_id) REFERENCES club_users(id) ON DELETE SET NULL
);
CREATE TABLE IF NOT EXISTS club_profiles (
    user_id CHAR(32) PRIMARY KEY,
    bio VARCHAR(400) NOT NULL,
    area VARCHAR(80) NOT NULL,
    tag_opt_in INT NOT NULL DEFAULT 0,
    FOREIGN KEY (user_id) REFERENCES club_users(id) ON DELETE CASCADE
);
CREATE TABLE IF NOT EXISTS club_galleries (
    experience_id CHAR(32) PRIMARY KEY,
    enabled INT NOT NULL,
    FOREIGN KEY (experience_id) REFERENCES club_experiences(id)
);
CREATE TABLE IF NOT EXISTS club_photos (
    id CHAR(32) PRIMARY KEY,
    experience_id CHAR(32) NOT NULL,
    uploader_id CHAR(32) NOT NULL,
    state VARCHAR(12) NOT NULL,
    created_at BIGINT NOT NULL,
    consent_version VARCHAR(32) NOT NULL,
    jpeg MEDIUMBLOB NOT NULL,
    UNIQUE (experience_id, id),
    FOREIGN KEY (experience_id) REFERENCES club_galleries(experience_id),
    FOREIGN KEY (uploader_id) REFERENCES club_users(id) ON DELETE CASCADE
);
-- Only an explicit club-wide share creates a timeline post. Earlier album photos stay private.
CREATE TABLE IF NOT EXISTS club_photo_posts (
    photo_id CHAR(32) PRIMARY KEY,
    caption VARCHAR(500) NOT NULL DEFAULT '',
    FOREIGN KEY (photo_id) REFERENCES club_photos(id) ON DELETE CASCADE
);
CREATE TABLE IF NOT EXISTS club_profile_links (
    user_id CHAR(32) PRIMARY KEY,
    FOREIGN KEY (user_id) REFERENCES club_users(id) ON DELETE CASCADE
);
-- Explicit Level 1 publication of an organization and its reviewed first experience.
CREATE TABLE IF NOT EXISTS club_sponsor_publications (
    user_id CHAR(32) PRIMARY KEY,
    request_id CHAR(32) NOT NULL,
    first_experience_id CHAR(32),
    approved_by CHAR(32) NOT NULL,
    approved_at BIGINT NOT NULL,
    FOREIGN KEY (user_id) REFERENCES club_users(id) ON DELETE CASCADE,
    FOREIGN KEY (request_id) REFERENCES club_membership_requests(id) ON DELETE CASCADE,
    FOREIGN KEY (first_experience_id) REFERENCES club_experience_hosts(experience_id) ON DELETE SET NULL,
    FOREIGN KEY (approved_by) REFERENCES club_users(id)
);
CREATE TABLE IF NOT EXISTS club_sponsor_follows (
    user_id CHAR(32) NOT NULL,
    sponsor_id CHAR(32) NOT NULL,
    created_at BIGINT NOT NULL,
    PRIMARY KEY (user_id,sponsor_id),
    FOREIGN KEY (user_id) REFERENCES club_users(id) ON DELETE CASCADE,
    FOREIGN KEY (sponsor_id) REFERENCES club_sponsor_profiles(user_id) ON DELETE CASCADE
);
CREATE TABLE IF NOT EXISTS club_community_locations (
    user_id CHAR(32) PRIMARY KEY,
    city VARCHAR(120) NOT NULL,
    FOREIGN KEY (user_id) REFERENCES club_users(id) ON DELETE CASCADE
);
CREATE TABLE IF NOT EXISTS club_blocks (
    actor_id CHAR(32) NOT NULL,
    blocked_id CHAR(32) NOT NULL,
    PRIMARY KEY (actor_id, blocked_id),
    FOREIGN KEY (actor_id) REFERENCES club_users(id) ON DELETE CASCADE,
    FOREIGN KEY (blocked_id) REFERENCES club_users(id) ON DELETE CASCADE
);
-- Connections are private, mutual and limited to checked-in adult members.
-- The ordered pair prevents duplicate or crossed requests.
CREATE TABLE IF NOT EXISTS club_connection_visibility (
    user_id CHAR(32) PRIMARY KEY,
    enabled INT NOT NULL DEFAULT 0,
    FOREIGN KEY (user_id) REFERENCES club_users(id) ON DELETE CASCADE
);
CREATE TABLE IF NOT EXISTS club_connections (
    member_a CHAR(32) NOT NULL,
    member_b CHAR(32) NOT NULL,
    requester_id CHAR(32) NOT NULL,
    state VARCHAR(12) NOT NULL,
    created_at BIGINT NOT NULL,
    updated_at BIGINT NOT NULL,
    PRIMARY KEY (member_a, member_b),
    FOREIGN KEY (member_a) REFERENCES club_users(id) ON DELETE CASCADE,
    FOREIGN KEY (member_b) REFERENCES club_users(id) ON DELETE CASCADE,
    FOREIGN KEY (requester_id) REFERENCES club_users(id) ON DELETE CASCADE
);
CREATE TABLE IF NOT EXISTS club_profile_details (
    user_id CHAR(32) PRIMARY KEY,
    share_with_attendees INT NOT NULL DEFAULT 0,
    interests TEXT NOT NULL,
    social_links TEXT NOT NULL,
    FOREIGN KEY (user_id) REFERENCES club_users(id) ON DELETE CASCADE
);
CREATE TABLE IF NOT EXISTS club_profile_images (
    user_id CHAR(32) NOT NULL,
    slot INT NOT NULL,
    jpeg MEDIUMBLOB NOT NULL,
    PRIMARY KEY (user_id, slot),
    FOREIGN KEY (user_id) REFERENCES club_users(id) ON DELETE CASCADE
);
-- A thread belongs to an existing mutual connection. Disconnecting removes its history.
CREATE TABLE IF NOT EXISTS club_direct_messages (
    id CHAR(32) PRIMARY KEY,
    member_a CHAR(32) NOT NULL,
    member_b CHAR(32) NOT NULL,
    sender_id CHAR(32) NOT NULL,
    sent_at BIGINT NOT NULL,
    read_at BIGINT,
    body VARCHAR(1500) NOT NULL,
    photo_id CHAR(32),
    UNIQUE (member_a, member_b, sent_at, id),
    FOREIGN KEY (member_a, member_b) REFERENCES club_connections(member_a, member_b) ON DELETE CASCADE,
    FOREIGN KEY (sender_id) REFERENCES club_users(id) ON DELETE CASCADE,
    FOREIGN KEY (photo_id) REFERENCES club_photos(id) ON DELETE SET NULL
);
CREATE TABLE IF NOT EXISTS club_direct_message_experiences (
    message_id CHAR(32) PRIMARY KEY,
    experience_id CHAR(32) NOT NULL,
    FOREIGN KEY (message_id) REFERENCES club_direct_messages(id) ON DELETE CASCADE,
    FOREIGN KEY (experience_id) REFERENCES club_experiences(id) ON DELETE CASCADE
);
CREATE TABLE IF NOT EXISTS club_photo_tags (
    photo_id CHAR(32) NOT NULL,
    recipient_id CHAR(32) NOT NULL,
    state VARCHAR(12) NOT NULL,
    PRIMARY KEY (photo_id, recipient_id),
    FOREIGN KEY (photo_id) REFERENCES club_photos(id) ON DELETE CASCADE,
    FOREIGN KEY (recipient_id) REFERENCES club_users(id) ON DELETE CASCADE
);
CREATE TABLE IF NOT EXISTS club_photo_reports (
    photo_id CHAR(32) NOT NULL,
    reporter_id CHAR(32) NOT NULL,
    reason VARCHAR(20) NOT NULL,
    created_at BIGINT NOT NULL,
    resolved_at BIGINT,
    PRIMARY KEY (photo_id, reporter_id),
    FOREIGN KEY (photo_id) REFERENCES club_photos(id) ON DELETE CASCADE,
    FOREIGN KEY (reporter_id) REFERENCES club_users(id) ON DELETE CASCADE
);
CREATE TABLE IF NOT EXISTS club_member_reports (
    photo_id CHAR(32) NOT NULL,
    reporter_id CHAR(32) NOT NULL,
    reason VARCHAR(20) NOT NULL,
    created_at BIGINT NOT NULL,
    resolved_at BIGINT,
    PRIMARY KEY (photo_id, reporter_id),
    FOREIGN KEY (photo_id) REFERENCES club_photos(id) ON DELETE CASCADE,
    FOREIGN KEY (reporter_id) REFERENCES club_users(id) ON DELETE CASCADE
);
