# Frontend Preview Design

Date: 2026-06-08
Project: Ceddy AI
Scope: Full UI-first frontend preview using real Inertia pages and curated sample data

## Overview

This design defines a frontend-first implementation slice for Ceddy AI that allows the full SaaS experience to be visualized before all backend integrations are complete.

The preview will use:
- real Laravel routes
- real Inertia React pages
- the existing authenticated app shell
- a protected demo mode
- centralized sample data for unfinished features

The goal is to let the product be reviewed end-to-end without waiting for OpenAI runtime, embed delivery, or LemonSqueezy integration to be fully wired.

## Product Decisions Captured In This Design

- The preview uses real Inertia pages, not detached mock screens.
- Demo mode is available only inside the authenticated app.
- A demo role switch allows the same account to view either `user` or `admin` experiences.
- Real route structure should stay close to the eventual production route map.
- Sample data should come from a shared backend demo-data layer so pages remain consistent.
- The embedded chatbot experience should be previewed inside the app before the public widget runtime is implemented.

## Goals

- Visualize the full product structure and flow.
- Build reusable frontend pages that survive into production.
- Avoid throwaway prototype code.
- Keep unfinished backend work isolated behind demo props and placeholder actions.
- Make it fast to review both user and admin experiences in one session.

## Non-Goals

This slice does not complete:
- real OpenAI chat inference
- public script delivery to third-party sites
- live LemonSqueezy checkout
- webhook processing
- fully production-ready role authorization
- final OTP registration flow

Those remain follow-up implementation slices after the UI preview is established.

## Architecture

### Shared App Foundation

The current authenticated app shell remains the foundation for the preview. The shell should become role-aware and demo-aware without splitting into separate applications.

Responsibilities:
- shared sidebar and header
- role-aware primary navigation
- role-aware breadcrumbs and page titles
- shared page framing for both user and admin views

### Protected Demo Mode

Demo mode is an authenticated preview layer that swaps unfinished live data sources for curated sample data.

Behavior:
- available only to signed-in users
- controlled by query parameter and/or session state
- can be toggled without leaving the app shell
- can switch between `user` and `admin` perspectives

Recommended state inputs:
- `demo=1`
- `demo_role=user`
- `demo_role=admin`

Session-backed persistence is preferred so the role view stays stable while navigating.

### Centralized Demo Data Layer

Sample data should be provided centrally instead of hardcoded separately in each page.

Responsibilities:
- return demo dashboard metrics
- return demo chatbots, users, billing rows, and usage summaries
- return widget preview conversation data
- keep shared records consistent across pages

This can begin as simple PHP arrays or lightweight DTO-style builders and later be replaced page-by-page with real queries.

## Route Map

### User Routes

- `/dashboard`
- `/chatbots`
- `/chatbots/create`
- `/chatbots/{chatbot}`
- `/chatbots/{chatbot}/edit`
- `/usage`
- `/billing`

### Admin Routes

- `/admin/dashboard`
- `/admin/users`
- `/admin/users/{user}`
- `/admin/chatbots`
- `/admin/chatbots/{chatbot}`
- `/admin/billing`
- `/admin/settings`

### Shared Authenticated Routes

- existing profile and security pages remain shared
- demo mode switch endpoint or controller action

## Page Inventory

### User Experience

#### User Dashboard

Purpose:
- show overall chatbot ownership and activity

Preview content:
- total chatbots
- active chatbots
- inactive chatbots
- recent chatbot cards
- usage summary
- current plan snapshot

#### My Chatbots Index

Purpose:
- give a clear list of bots owned by the user

Preview content:
- chatbot name
- domain
- active status
- FAQ count
- last updated
- quick actions

#### Create Chatbot

Purpose:
- preview the guided setup flow

Preview content:
- chatbot name
- domain
- welcome/fallback content
- tone/persona
- company context
- FAQ builder

#### Edit Chatbot

Purpose:
- preview the management experience after creation

Preview content:
- same form structure as create
- status toggle
- updated preview summary

#### Chatbot Details / Embed Script

Purpose:
- show the final post-creation management page

Preview content:
- chatbot summary
- domain
- embed token or script snippet preview
- copy UI
- widget preview entry point

#### Usage

Purpose:
- visualize how usage and activity will be presented

Preview content:
- conversations
- messages
- token usage
- estimated cost trends

#### Billing

Purpose:
- show plan and subscription state

Preview content:
- current plan card
- plan comparison options
- invoice/history list preview
- upgrade/downgrade CTA layout

### Admin Experience

#### Admin Dashboard

Purpose:
- provide platform-wide visibility

Preview content:
- total users
- active users
- total chatbots
- active chatbots
- recent signups
- recent chatbot creations
- plan distribution snapshot

#### Users Index

Purpose:
- review the user management surface

Preview content:
- paginated table or list
- name
- email
- role
- status
- chatbot count

#### User Details

Purpose:
- preview user-level inspection

Preview content:
- profile summary
- subscription summary
- chatbot list
- recent activity snapshot

#### Admin Chatbots Index

Purpose:
- review platform-wide chatbot inventory

Preview content:
- chatbot name
- owner
- domain
- status
- created date

#### Admin Chatbot Review

Purpose:
- preview moderation and oversight

Preview content:
- chatbot details
- FAQ preview
- config summary
- enable/disable controls

#### Admin Billing Overview

Purpose:
- preview platform billing visibility

Preview content:
- plan mix
- active subscriptions
- churn/cancel snapshot
- recent webhook or billing activity preview

#### Admin Settings

Purpose:
- reserve space for platform controls

Preview content:
- app-level settings sections
- mail/billing/runtime placeholders where helpful

### Shared Preview Support

#### Pricing / Plan Comparison

Purpose:
- preview public-facing monetization messaging

Preview content:
- free, starter, pro cards
- feature comparison
- CTA presentation

#### Widget Preview

Purpose:
- show the embedded chatbot experience before public runtime exists

Preview content:
- floating launcher
- open chat panel
- sample conversation
- branded header
- suggested questions

## Navigation Design

### User Navigation

- Dashboard
- My Chatbots
- Usage
- Billing
- Settings

### Admin Navigation

- Admin Dashboard
- Users
- Chatbots
- Billing
- Settings

### Demo Controls

The app shell should expose lightweight preview controls while demo mode is active:
- current role badge
- switch to `user`
- switch to `admin`
- clear or exit demo mode

These controls should feel clearly temporary and should not be mistaken for production navigation.

## Data Strategy

### Shared Data Contract

Inertia shared props should expose enough context for preview-aware rendering:
- authenticated user
- effective display role
- demo mode enabled/disabled
- lightweight demo context metadata

### Page Props

Each page should receive realistic props shaped like the future backend responses. The UI should not depend on obviously fake frontend-only structures that would need to be rewritten later.

Examples:
- dashboards receive metric cards and recent activity collections
- index pages receive paginated-style collections
- forms receive initial values and option sets
- billing pages receive current plan, plan catalog, and invoices/history preview

## Interaction Model

### Forms

Forms should look and behave like real forms but can submit to placeholder endpoints or remain non-destructive in demo mode.

Recommended preview behavior:
- preserve validation-looking states visually
- use sample success toasts where helpful
- avoid fake persistence claims unless demo mode explicitly communicates that data is illustrative

### Tables And Lists

The UI should prioritize clarity and flow over feature completeness.

For the preview slice:
- pagination can be static or minimal
- filters can be visual-only where needed
- destructive actions can be disabled or confirmation-only

### Widget Preview

The widget preview should simulate:
- initial greeting
- user message bubbles
- assistant replies
- a compact embedded layout suitable for bottom-right placement

This component should be reusable later when the public script runtime is built.

## Visual Direction

The UI should feel like a polished SaaS product rather than starter-kit scaffolding.

Goals:
- distinct dashboard identity
- clear role separation without duplicating layout
- consistent card, table, and form styling
- strong mobile responsiveness
- intentional empty states and preview states

The preview build should preserve existing project patterns where they are solid, while replacing obvious starter placeholders.

## Error Handling And Guardrails

- Non-demo mode pages should continue to behave safely even if live data is incomplete.
- Demo mode should never mutate real production records.
- Admin-only preview routes should still remain visibly admin-oriented, even if hard authorization is refined later.
- Missing live data should fall back to preview-safe empty states rather than broken rendering.

## Testing Strategy

This slice should include:
- route access tests for preview pages
- role-based rendering tests where practical
- page smoke tests for user and admin primary routes
- focused frontend type checks and linting

The goal is not exhaustive business-logic testing yet, but stable navigable UI coverage.

## Implementation Boundaries

This preview slice should stop at:
- navigable pages
- realistic page props
- role-aware shell
- visual flows
- widget preview

It should not attempt to finish:
- chatbot runtime
- live embed script delivery
- payment provider flows
- webhook processors
- final production authorization

## Recommended Build Order

1. add demo mode plumbing and shared preview context
2. add role-aware navigation and app-shell updates
3. replace the current placeholder dashboard with user and admin dashboards
4. build user portal pages
5. build admin portal pages
6. build billing and pricing preview screens
7. build widget preview experience
8. polish responsiveness, states, and consistency

## Success Criteria

This slice is successful when:
- the app can be browsed as a believable end-to-end SaaS product
- both `user` and `admin` experiences are easy to preview
- the major journeys are visible without backend completion
- the resulting pages are reusable for later live-data wiring
- starter placeholders are replaced by intentional product UI
