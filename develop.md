Ceddy AI
ceddyai.com

SaaS Development Plan
Laravel 13 + React (Inertia) | OpenAI API | LemonSqueezy

Project Overview
Ceddy AI is a SaaS chatbot platform where each registered user can create and manage unlimited chatbots tied to specific domains. Each chatbot will eventually generate an embeddable script that can be placed on the user's website.

Current Verified Status
As of June 8, 2026, the project is partially complete.

Completed
- Phase 1 database foundation is implemented and verified.
- User roles and status fields exist.
- Chatbots, chatbot FAQs, usage logs, subscription plans, user subscriptions, and billing webhook event tables exist.
- Seeders and database tests are in place.

Not Completed
- The portal foundation is not implemented yet.
- User and admin dashboards are still starter placeholders.
- Chatbot creation and management flows are not built yet.
- OpenAI chatbot runtime and website embed delivery are not built yet.
- LemonSqueezy checkout and subscription lifecycle handling are not built yet.
- The planned email OTP registration flow is not implemented yet.

Phases

Phase 1 | Database Development | Status: Completed
Scope
- Schema design
- Migrations
- Models
- Factories
- Seeders
- Database tests

Delivered
- `users` extended with `role`, `status`, and `last_login_at`
- `chatbots`
- `chatbot_faqs`
- `chatbot_usage_logs`
- `subscription_plans`
- `user_subscriptions`
- `billing_webhook_events`

Phase 2 | Frontend + Backend Integration | Status: In Progress
Goal
Build the actual SaaS experience on top of the completed database layer.

Phase 2A | Portal Foundation | Status: Not Started
Tasks
- Add role-based login redirects
- Add role middleware for admin-only routes
- Add `/dashboard` for users
- Add `/admin/dashboard` for admins
- Add `/chatbots` for users
- Add `/admin/users` for admins
- Add `/admin/chatbots` for admins
- Replace placeholder dashboard UI with real dashboard pages
- Add role-aware sidebar navigation
- Keep settings/account pages shared where appropriate

Phase 2B | User Chatbot Management | Status: Not Started
Tasks
- Build `My Chatbots` listing page
- Build create chatbot flow
- Build edit chatbot flow
- Build FAQ management UI
- Build chatbot settings UI
- Add enable/disable chatbot actions
- Show generated embed script after chatbot creation
- Add ownership-based access protection for user chatbot actions

Phase 2C | Admin Portal Management | Status: Not Started
Tasks
- Build admin users list
- Build admin chatbots list
- Add user activate/deactivate actions
- Add chatbot enable/disable actions
- Add optional admin create/edit chatbot flow on behalf of users

Phase 2D | Chat Runtime + Embed Delivery | Status: Not Started
Tasks
- Install and configure OpenAI integration
- Build prompt/context assembly from chatbot fields, FAQ data, and company context
- Build public chat endpoint for embedded widget requests
- Enforce one-domain-per-chatbot validation
- Log usage from real chat activity
- Generate embeddable script tag per chatbot
- Build script delivery endpoint
- Build website widget UI that renders bottom-right on customer sites
- Add basic abuse protection and rate limiting

Phase 2E | Authentication Gaps | Status: Not Started
Tasks
- Decide whether to keep standard email verification or replace it with email OTP verification
- If OTP is required, build OTP issue, delivery, validation, and activation flow
- Finalize role-aware post-login redirects
- Verify production-ready mail configuration

Phase 3 | Subscription + Billing | Status: Not Started
Goal
Monetize the platform with LemonSqueezy and enforce account-level subscription state.

Tasks
- Connect LemonSqueezy checkout flow
- Store hosted checkout references and customer references
- Build webhook endpoint and signature verification
- Sync subscription lifecycle events into `user_subscriptions`
- Build upgrade, downgrade, and cancellation flows
- Build billing/account page for the user portal
- Add billing history and invoice links if supported
- Enforce plan rules and usage limits in application logic

Fully Functional SaaS Checklist

Core Product
- User can register and log in
- User lands on the correct dashboard
- User can create a chatbot
- User can edit chatbot content and settings
- User can copy an embed script
- Embedded chatbot can talk on the user's website
- Chat requests use the correct chatbot context

Admin Operations
- Admin can view platform metrics
- Admin can manage users
- Admin can view and manage all chatbots

Billing
- User can subscribe through LemonSqueezy
- Subscription state updates automatically through webhooks
- Billing status affects allowed app behavior

Security + Reliability
- Role-based access control is enforced
- User ownership is enforced on chatbot resources
- Domain restrictions are enforced on embedded usage
- Usage is logged accurately
- Key product flows are covered by feature tests

Recommended Implementation Order
1. Phase 2A Portal Foundation
2. Phase 2B User Chatbot Management
3. Phase 2D Chat Runtime + Embed Delivery
4. Phase 2C Admin Portal Management
5. Phase 3 Subscription + Billing
6. Final hardening, QA, and deployment readiness
