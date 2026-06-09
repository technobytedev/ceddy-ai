# Phase 2 Portal Foundation Design

Date: 2026-06-08
Project: Ceddy AI
Scope: Phase 2 portal foundation for authenticated admin and user experiences

## Overview

This design defines the first implementation slice of Phase 2 for Ceddy AI. The goal is to establish the authenticated application foundation that all later frontend and backend integration work will sit on.

This slice focuses on:

- role-based portal routing
- shared authenticated shell structure
- admin and user dashboards
- initial index pages for chatbots and users
- backend access control for admin-only areas

This slice does not yet include chatbot creation forms, chatbot editing flows, OpenAI runtime integration, or embed script delivery. Those belong to later Phase 2 slices after the portal foundation is stable.

## Product Decisions Captured In This Design

- Admins and end users share the same authenticated app shell.
- Navigation and content are role-aware rather than using totally separate frontend layouts.
- Route entry points are split by role:
  - users land on `/dashboard`
  - admins land on `/admin/dashboard`
- Authenticated settings pages remain shared where appropriate.
- Admin-only pages live under `/admin/*`.
- User-owned data views are always scoped to the authenticated user.

## Chosen Architecture

The portal foundation uses one shared shell and separate route groups.

Why this approach:

- It avoids duplicating layout and navigation infrastructure.
- It keeps the visual language of the product consistent.
- It makes backend authorization and breadcrumb logic cleaner than branching everything inside one dashboard route.
- It gives later features a stable route structure without requiring a redesign when admin capabilities grow.

## Portal Structure

### Shared Authenticated Shell

The current authenticated app layout remains the base shell for both roles.

Purpose:

- provides sidebar, header, breadcrumb, and content frame behavior
- keeps a single navigation system and design system in use
- reduces duplicate layout code

The shell will become role-aware by receiving different navigation items and page context depending on the authenticated user's role.

### User Portal

User-facing portal pages:

- `/dashboard`
- `/chatbots`
- shared account and security settings pages

Purpose:

- let normal users enter their own workspace quickly
- keep all chatbot management scoped to the authenticated account

Navigation:

- `Dashboard`
- `My Chatbots`
- `Settings`

### Admin Portal

Admin-facing portal pages:

- `/admin/dashboard`
- `/admin/users`
- `/admin/chatbots`
- shared account and security settings pages

Purpose:

- give administrators a global management view over the platform
- separate privileged operations from normal self-service routes

Navigation:

- `Admin Dashboard`
- `Users`
- `Chatbots`
- `Settings`

## Routing Design

### User Route Group

Protected user routes:

- `/dashboard`
- `/chatbots`

Behavior:

- authenticated normal users can access these routes
- admins may also access shared user-facing routes if desired, but the primary admin experience should remain under `/admin/*`

### Admin Route Group

Protected admin routes:

- `/admin/dashboard`
- `/admin/users`
- `/admin/chatbots`

Behavior:

- only authenticated admins can access these routes
- normal users are denied access

### Shared Settings

Existing profile and security pages remain shared authenticated pages.

Purpose:

- avoid duplicating personal account management by role
- keep account settings outside the admin-vs-user route split unless a later need appears

## Access Control Design

### Middleware Layering

Recommended route protection stack:

- `auth`
- verified email requirement if portal access should be limited to verified users
- role middleware for admin-only routes

Rules:

- all portal pages require authentication
- normal users cannot access `/admin/*`
- admin pages are globally scoped, not user-owned
- user chatbot pages only ever query records owned by the authenticated user

### Ownership Rules

User portal:

- chatbots shown under `/chatbots` must belong to `auth()->user()`
- dashboard stats must be computed only from the authenticated user's records

Admin portal:

- users index is global
- chatbots index is global
- dashboard metrics are platform-wide

## Page Inventory

### User Pages

- `UserDashboardPage`
- `UserChatbotsIndexPage`

### Admin Pages

- `AdminDashboardPage`
- `AdminUsersIndexPage`
- `AdminChatbotsIndexPage`

### Shared Shell Pieces

- role-aware sidebar navigation configuration
- role-aware breadcrumbs
- reusable stat-card and list-card UI pieces where helpful

## Data Shape

### User Dashboard Data

The user dashboard should receive:

- authenticated user display name
- total chatbots owned by the user
- active chatbots count
- inactive chatbots count
- recent chatbot list
- optional simple usage summary aggregated from `chatbot_usage_logs`

This page should answer: what does this user own right now, and what is the current state of those chatbots?

### Admin Dashboard Data

The admin dashboard should receive:

- total users
- active users
- total chatbots
- active chatbots
- recent users
- recent chatbots
- optional aggregate usage totals

This page should answer: what is happening across the entire platform?

### Admin Users Index Data

The users index should receive paginated rows with:

- name
- email
- role
- status
- created date
- chatbot count per user

### Admin Chatbots Index Data

The admin chatbots index should receive paginated rows with:

- chatbot name
- domain
- owner name
- owner email
- active status
- created date

### User Chatbots Index Data

The user chatbots index should receive only the authenticated user's chatbots, including:

- chatbot name
- domain
- active status
- FAQ count
- created date

Embed script preview can wait for a later Phase 2 slice.

## Frontend Behavior

### Role-Aware Navigation

The sidebar should render different primary navigation items based on the authenticated user's role.

Purpose:

- keep navigation relevant to the current user
- avoid exposing admin route links to normal users
- preserve one shell while still creating a distinct admin experience

### Dashboard Experience

The current placeholder dashboard should be replaced with real role-specific pages.

User dashboard:

- focuses on owned chatbot counts and recent activity

Admin dashboard:

- focuses on platform-wide counts and recent records

### List Pages

Initial list pages should prioritize clarity over feature density.

This first slice should provide:

- readable tables or card/list hybrids
- consistent empty states
- clear active/inactive indicators
- simple responsive layouts that work on desktop and mobile

This slice should not yet include complex filtering, inline editing, or bulk actions.

## Backend Responsibilities

This slice requires backend support for:

- role-based route protection
- post-login role-aware redirect behavior
- dashboard data queries
- paginated user and chatbot index queries
- owner-scoped user chatbot queries

OpenAI integration and widget runtime are explicitly deferred.

## Recommended Build Order

1. add role middleware and login redirect behavior
2. add backend route groups for user and admin portals
3. replace placeholder dashboard with a real user dashboard
4. add admin dashboard
5. add role-aware sidebar navigation
6. add user chatbots index page
7. add admin users index page
8. add admin chatbots index page

This order establishes the route and authorization frame first, then fills in the primary landing pages and navigation, then adds list pages on top of the stable shell.

## Explicit Deferrals

These items are intentionally not part of this portal-foundation slice:

- chatbot create form
- chatbot edit form
- FAQ management UI
- admin create or edit actions
- OpenAI chat runtime
- public widget script delivery
- embed script preview UX
- OTP email flow redesign
- subscription and billing UI

Those should be designed and implemented in later Phase 2 or Phase 3 slices.

## Success Criteria

This portal-foundation slice is complete when:

- authenticated users and admins land in role-appropriate dashboards
- admin-only routes are protected correctly
- the shared app shell renders role-aware navigation
- the placeholder dashboard is replaced with real dashboard pages
- user chatbots, admin users, and admin chatbots list pages are functional
- backend queries are correctly scoped by role and ownership

