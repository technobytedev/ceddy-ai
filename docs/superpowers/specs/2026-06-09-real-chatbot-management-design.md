# Real Chatbot Management Design

Date: 2026-06-09
Project: Ceddy AI
Scope: Turn the user chatbot preview flow into a real persisted product slice

## Overview

This design defines the first real product implementation layer on top of the completed database schema and preview UI.

The goal is to replace preview-only chatbot management with real database-backed behavior for authenticated users.

This slice focuses on:

- real user-owned chatbot list queries
- real create chatbot flow
- real edit chatbot flow
- real chatbot details page
- real FAQ persistence
- ownership protection and validation

This slice does not yet implement OpenAI inference, live widget runtime, public embed execution, admin-side mutation workflows, or billing enforcement.

## Product Decisions Captured In This Design

- Chatbot create and edit should happen on one full form page with FAQs inline.
- New chatbots should be created as draft first.
- After creation, users should be redirected to the chatbot details page.
- FAQ rows should be saved using a simple replace-on-save strategy.
- Users may only access their own chatbots.
- Admin chatbot pages remain preview-oriented in this slice unless expanded later.

## Goals

- Make the existing user chatbot preview flow actually work.
- Reuse the current Inertia pages rather than replacing them with new screens.
- Validate the Phase 1 schema through real user behavior.
- Prepare the foundation for later embed delivery and runtime work.

## Non-Goals

This slice does not complete:

- OpenAI runtime integration
- live public widget script delivery
- admin chatbot create/edit persistence
- plan enforcement
- billing workflow integration
- message-level usage ingestion

## Architecture

### Shared Route Structure

The current route layout should remain intact, but user chatbot pages should move from preview-data responses to real database-backed responses.

User routes in scope:

- `GET /chatbots`
- `GET /chatbots/create`
- `POST /chatbots`
- `GET /chatbots/{chatbot}`
- `GET /chatbots/{chatbot}/edit`
- `PUT` or `PATCH /chatbots/{chatbot}`
- optional `PATCH /chatbots/{chatbot}/status`

`GET /chatbots/{chatbot}/preview` can remain preview-backed for now.

### Backend Units

Recommended backend pieces:

- `ChatbotController`
- `StoreChatbotRequest`
- `UpdateChatbotRequest`
- `ChatbotPolicy`

Responsibilities:

- `ChatbotController` handles owner-scoped reads and writes
- form requests validate create and update payloads
- the policy protects view and update access by ownership
- the model keeps server-owned fields like `embed_token` under application control

### Frontend Units

The current Inertia pages should be reused:

- `resources/js/pages/chatbots/index.tsx`
- `resources/js/pages/chatbots/create.tsx`
- `resources/js/pages/chatbots/show.tsx`
- `resources/js/pages/chatbots/edit.tsx`

Responsibilities:

- list page renders real chatbots from the database
- create page becomes a real form
- edit page becomes a real form seeded from the saved chatbot
- details page renders the saved chatbot, FAQ count, draft/active status, and embed script

## Data Flow

### Create Flow

1. User opens `/chatbots/create`
2. Backend returns initial empty/default form data
3. User submits chatbot fields and FAQ rows
4. Backend validates the payload
5. Backend creates the chatbot as draft
6. Backend generates slug and retains server-generated embed token
7. Backend saves FAQ rows in display order
8. User is redirected to `/chatbots/{chatbot}`

### Edit Flow

1. User opens `/chatbots/{chatbot}/edit`
2. Backend authorizes ownership
3. Backend returns current chatbot data
4. User updates fields and FAQ rows
5. Backend validates the payload
6. Backend updates chatbot fields
7. Backend replaces FAQs from the submitted array
8. User is redirected to `/chatbots/{chatbot}`

### List Flow

1. User opens `/chatbots`
2. Backend queries only `auth()->user()->chatbots()`
3. Page receives real records with FAQ count and current status

### Details Flow

1. User opens `/chatbots/{chatbot}`
2. Backend authorizes ownership
3. Page receives the saved chatbot, FAQ count, current status, and real embed token
4. User can continue to edit or open widget preview

## Validation Design

### Chatbot Fields

Required:

- `name`
- `domain`

Nullable:

- `welcome_message`
- `fallback_message`
- `tone`
- `instructions`
- `company_context`

Optional update-only flag:

- `is_active`

### FAQ Fields

- `faqs` should be an array
- each FAQ row should require both `question` and `answer` when the row is not empty
- fully blank FAQ rows should be ignored
- `sort_order` should come from the row order in the submitted array

### Slug Rules

- slug should be generated server-side from `name`
- slug must remain unique per user
- collisions should be resolved server-side by suffixing as needed

## Authorization And Ownership

### Ownership Rules

- users may only list their own chatbots
- users may only view their own chatbots
- users may only update their own chatbots
- users may never submit or change `user_id`

### Policy Rules

Recommended `ChatbotPolicy` methods:

- `view`
- `update`

Possibly later:

- `delete`
- `toggleStatus`

### Server-Controlled Fields

These fields must remain under backend control:

- `user_id`
- `slug`
- `embed_token`

## FAQ Persistence Strategy

The recommended approach for this slice is replace-on-save.

Why:

- simpler than per-row diffing
- lower risk for the first persisted form slice
- works well with inline FAQ ordering
- easy to reason about in tests

Behavior:

- delete existing FAQs for the chatbot
- insert the cleaned FAQ array in the new order
- assign `sort_order` from the array index

## UI Behavior

### My Chatbots

The page should now show real records with:

- chatbot name
- domain
- status
- FAQ count
- updated timestamp

### Create Chatbot

The current preview form page should become a real Inertia form with:

- text inputs and textareas for the main chatbot fields
- inline FAQ rows
- draft-first save behavior
- redirect to details page after success

### Edit Chatbot

The edit page should reuse the same structure as create, prefilled from the saved record.

### Chatbot Details

The details page should render:

- real saved data
- real draft/active state
- real embed script based on the saved `embed_token`
- navigation to edit and widget preview

## Testing Strategy

This slice should include feature tests for:

- authenticated user can create a chatbot
- chatbot is owned by the authenticated user
- FAQs are persisted in order
- user cannot access another user's chatbot
- authenticated user can update their chatbot
- details page shows the saved record

Frontend verification should include:

- `npm run types:check`

## Recommended Build Order

1. add failing feature tests for real chatbot create, view, update, and ownership
2. add policy and owner-scoped controller methods
3. add form requests for create and update
4. add real store and update routes
5. convert create and edit pages into real Inertia forms
6. replace preview list and details data with real database props
7. verify tests and TypeScript

## Success Criteria

This slice is complete when:

- authenticated users can create chatbots that persist to the database
- new chatbots are saved as draft first
- users are redirected to the chatbot details page after creation
- FAQ rows are persisted correctly
- users can edit their own chatbots
- users cannot access or edit another user's chatbot
- the existing preview chatbot pages now function as real product pages
