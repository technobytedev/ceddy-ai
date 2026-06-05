# Phase 1 Database Design

Date: 2026-06-06
Project: Ceddy AI
Scope: Phase 1 database foundation with future-ready subscription and billing schema

## Overview

This design defines the initial database structure for Ceddy AI, a SaaS chatbot platform built with Laravel and React. The goal is to establish a clean Phase 1 schema for authentication-adjacent account data, chatbot ownership, chatbot content, usage tracking, and forward-compatible billing records.

The schema follows a balanced hybrid approach:

- Important business entities are modeled as first-class tables.
- Flexible chatbot behavior and configuration are stored in JSON columns where requirements are expected to evolve.
- Subscription and webhook tables are included now so Phase 3 billing integration can be added without disruptive schema changes.

## Product Decisions Captured In This Design

- One user account is identified by one email address.
- One user can own unlimited chatbots.
- Each chatbot is tied to exactly one domain.
- Chatbot knowledge uses a hybrid model:
  - FAQs are stored in a dedicated child table.
  - Flexible company context and widget settings are stored in JSON columns.
- Admins and normal users share the same `users` table and are differentiated by role.
- Billing belongs to the user account, not to individual chatbots.

## Chosen Architecture

The selected approach is a balanced hybrid schema.

Why this approach:

- It avoids under-modeling important entities like chatbots, subscriptions, and webhook events.
- It avoids over-modeling early product details that are still likely to change.
- It supports Phase 2 dashboards and chatbot management cleanly.
- It keeps Phase 3 LemonSqueezy integration straightforward.

## Data Model

### Users

The existing `users` table remains the central account table and will be extended with application-specific fields.

Purpose:

- Stores all application users, including admins.
- Acts as the owner of chatbots and subscriptions.

New fields:

- `role`: `admin` or `user`
- `status`: `active`, `inactive`, or `suspended`
- `last_login_at`: nullable timestamp for portal visibility and audit usefulness

Rules:

- `email` remains unique
- All admins and end users live in the same table

### Chatbots

The `chatbots` table is the core product table.

Purpose:

- Represents one embeddable chatbot owned by one user.
- Stores configuration required to render, personalize, and secure the widget.

Fields:

- `user_id`
- `name`
- `slug`
- `domain`
- `description` nullable
- `is_active`
- `welcome_message` nullable
- `fallback_message` nullable
- `tone` nullable
- `model` nullable
- `instructions` nullable text
- `company_context` nullable JSON
- `widget_settings` nullable JSON
- `embed_token` unique
- `last_trained_at` nullable timestamp
- timestamps

Rules:

- A chatbot belongs to exactly one user
- A chatbot is tied to exactly one domain
- `embed_token` must be unique
- `slug` must be unique per user with a composite unique index on `user_id` and `slug`

### Chatbot FAQs

The `chatbot_faqs` table stores structured knowledge items for chatbot editing and retrieval.

Purpose:

- Holds question and answer pairs attached to a chatbot
- Supports ordered editing in the user portal

Fields:

- `chatbot_id`
- `question`
- `answer`
- `sort_order` default `0`
- `is_active` default `true`
- timestamps

Rules:

- Each FAQ belongs to one chatbot
- Index `chatbot_id, sort_order` supports ordered retrieval

### Chatbot Usage Logs

The `chatbot_usage_logs` table stores daily rollups per chatbot.

Purpose:

- Supports dashboard statistics
- Provides a billing-ready foundation without storing raw message history yet

Fields:

- `user_id`
- `chatbot_id`
- `event_date`
- `conversations_count` default `0`
- `messages_count` default `0`
- `tokens_in` default `0`
- `tokens_out` default `0`
- `estimated_cost` nullable decimal
- timestamps

Rules:

- One record per chatbot per day
- Composite unique index on `chatbot_id` and `event_date`

This table intentionally stores daily aggregates rather than raw chat events. That keeps Phase 1 simpler while still supporting analytics and future billing calculations.

### Subscription Plans

The `subscription_plans` table stores available commercial plans.

Purpose:

- Defines plan catalog metadata
- Supports future LemonSqueezy plan mapping

Fields:

- `name`
- `slug`
- `provider` default `lemonsqueezy`
- `provider_variant_id` nullable unique
- `price`
- `billing_interval`
- `is_active`
- `features` nullable JSON
- timestamps

Rules:

- `slug` must be unique
- `provider_variant_id` should be unique when present

Even though users can own unlimited chatbots, a plans table is still useful for subscription state, pricing, feature exposure, and future usage-related controls.

### User Subscriptions

The `user_subscriptions` table stores user-level subscription history and current state.

Purpose:

- Attaches billing state to a user account
- Preserves subscription lifecycle data over time

Fields:

- `user_id`
- `subscription_plan_id` nullable
- `provider` default `lemonsqueezy`
- `provider_customer_id` nullable
- `provider_subscription_id` nullable unique
- `provider_order_id` nullable
- `status`
- `trial_ends_at` nullable timestamp
- `renews_at` nullable timestamp
- `ends_at` nullable timestamp
- `cancelled_at` nullable timestamp
- `meta` nullable JSON
- timestamps

Rules:

- A user can have many subscription records over time
- At most one subscription is expected to be active operationally at a time
- Historical subscriptions remain preserved even if a linked plan later changes

### Billing Webhook Events

The `billing_webhook_events` table stores raw provider webhook payloads and processing status.

Purpose:

- Makes billing synchronization replayable
- Preserves webhook payloads for troubleshooting and audit

Fields:

- `provider` default `lemonsqueezy`
- `event_name`
- `provider_event_id` nullable unique
- `payload` JSON
- `processed_at` nullable timestamp
- `status` default `pending`
- `error_message` nullable text
- timestamps

Rules:

- Webhook rows are append-only operational records
- Unique provider event IDs prevent duplicate processing when available

## Relationships

- `User` has many `Chatbot`
- `User` has many `UserSubscription`
- `Chatbot` belongs to `User`
- `Chatbot` has many `ChatbotFaq`
- `Chatbot` has many `ChatbotUsageLog`
- `UserSubscription` belongs to `User`
- `UserSubscription` belongs to `SubscriptionPlan` with a nullable foreign key
- `BillingWebhookEvent` is standalone

## Deletion Strategy

Recommended foreign key behavior:

- `users -> chatbots`: cascade
- `chatbots -> chatbot_faqs`: cascade
- `chatbots -> chatbot_usage_logs`: cascade
- `subscription_plans -> user_subscriptions`: set null
- `users -> user_subscriptions`: restrict

Rationale:

- Chatbot-owned data should be removed with the chatbot.
- Historical billing records should not be destroyed accidentally.
- Subscription plan deletion should not invalidate historical subscription rows.

## Migration Order

1. Extend `users`
2. Create `chatbots`
3. Create `chatbot_faqs`
4. Create `chatbot_usage_logs`
5. Create `subscription_plans`
6. Create `user_subscriptions`
7. Create `billing_webhook_events`

## Model Boundaries

Phase 1 should introduce these Eloquent models:

- `Chatbot`
- `ChatbotFaq`
- `ChatbotUsageLog`
- `SubscriptionPlan`
- `UserSubscription`
- `BillingWebhookEvent`

The existing `User` model should be updated with:

- fillable attributes for new columns
- casts for new timestamps and JSON fields where relevant through relationships
- relationships to chatbots and subscriptions

## Seed Data

Phase 1 seeders should include:

- One admin user
- Default plans:
  - `free`
  - `starter`
  - `pro`
- Optional local development sample data:
  - one demo user
  - one sample chatbot
  - a few sample FAQs

## Testing Scope

Phase 1 testing should cover:

- migrations run successfully
- foreign key relationships work as expected
- cascade and restrict behavior match the design
- user can own many chatbots
- chatbot can own many FAQs
- subscription belongs to user and optionally to a plan

The initial test layer can stay focused on feature tests and model relationship assertions rather than business logic.

## Explicit Deferrals

These items are intentionally not part of Phase 1:

- raw per-message chat transcript storage
- team or workspace membership tables
- invoice tables
- per-chatbot billing
- advanced audit trail tables beyond webhook persistence

These can be added later without breaking the selected ownership model.

## Success Criteria

Phase 1 is complete when:

- the database schema matches this design
- migrations can be applied cleanly
- Eloquent models and relationships are implemented
- seeders provide usable local development data
- basic tests validate the schema and relationships

