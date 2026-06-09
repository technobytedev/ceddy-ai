# OpenAI Runtime Foundation Design

Date: 2026-06-10
Project: Ceddy AI
Scope: Phase 2D runtime foundation for public OpenAI-backed chat requests

## Overview

This design defines the first live chatbot runtime slice for Ceddy AI.

The goal is to move from preview-only widget behavior to a real public chat API that can answer with OpenAI, persist conversation state, and enforce domain restrictions per chatbot.

This slice focuses on:

- public chat API for embedded chatbot requests
- exact-host validation against each chatbot's saved domain
- persistent multi-turn conversations
- anonymous visitor identity via conversation token
- OpenAI `Responses` API integration
- message persistence for both user and assistant turns
- daily usage logging for successful chat activity

This slice does not yet include public script delivery, an embeddable loader script, billing enforcement, admin mutation workflows, or visitor email capture.

## Product Decisions Captured In This Design

- The first live runtime should use the OpenAI `Responses` API.
- Conversation state should persist now rather than staying stateless.
- Embedded visitors should remain anonymous for this slice and be tracked with a generated visitor token.
- The first live runtime slice should be API-only; public script delivery can come later.
- Domain enforcement should use exact host matching.
- Runtime behavior should live in focused backend services rather than one large controller.
- The app should use the existing `.env` key through Laravel config, not direct `env()` access in runtime code.

## Goals

- Make one chatbot respond through a real public API using saved chatbot data and OpenAI.
- Persist multi-turn conversation state for anonymous visitors.
- Enforce that a chatbot only answers requests from its exact configured host.
- Store enough runtime data to support later widget delivery and debugging.
- Reuse the Phase 1 usage log table for real activity accounting.

## Non-Goals

This slice does not complete:

- embeddable script generation or delivery
- public JavaScript widget loader
- browser-side widget storage implementation
- billing-aware rate limits or plan limits
- visitor authentication or email capture
- moderation dashboard or transcript review UI
- admin-side conversation management
- asynchronous queue-based response generation

## Architecture

### Public Route Structure

This slice should add an API-only public route for runtime requests.

Recommended route in scope:

- `POST /api/public/chat`

The request payload should include:

- `embed_token`
- `visitor_token`
- `origin_host`
- `message`
- optional `conversation_token`

The API should return:

- assistant reply content
- `conversation_token`
- `visitor_token`
- assistant message metadata needed for the next turn

### Backend Units

Recommended backend pieces:

- `PublicChatController`
- `PublicChatRequest`
- `DomainValidator`
- `ConversationManager`
- `OpenAiChatRuntime`
- `UsageLogger`

Responsibilities:

- `PublicChatController` accepts the public request, resolves the chatbot, and coordinates the runtime services
- `PublicChatRequest` validates payload shape, sizes, and required fields
- `DomainValidator` enforces exact host matching against the chatbot's saved domain
- `ConversationManager` finds or creates the active conversation and stores user and assistant messages
- `OpenAiChatRuntime` builds the model context and calls OpenAI
- `UsageLogger` updates the daily `chatbot_usage_logs` rollup after successful assistant replies

### Persistence Units

This slice requires new persistence tables and models because Phase 1 did not yet include runtime conversations.

Recommended new tables:

- `chatbot_conversations`
- `chatbot_messages`

Recommended new models:

- `ChatbotConversation`
- `ChatbotMessage`

Responsibilities:

- `ChatbotConversation` represents one anonymous visitor thread for one chatbot
- `ChatbotMessage` stores each user and assistant turn in order
- the conversation should retain the last OpenAI response reference needed to continue the thread cleanly

## Data Model Design

### Chatbot Conversations

Recommended fields:

- `id`
- `chatbot_id`
- `user_id`
- `visitor_token`
- `conversation_token`
- `origin_host`
- `status`
- `last_openai_response_id`
- `last_message_at`
- timestamps

Behavior:

- each conversation belongs to one chatbot
- each conversation is associated with the chatbot owner through `user_id`
- `conversation_token` should be generated server-side and returned to the client
- `status` can start simple, such as `active` and `closed`
- `last_openai_response_id` is the required upstream reference for continuing the thread in this slice

Uniqueness expectations:

- `conversation_token` must be globally unique
- a chatbot can have many conversations for the same `visitor_token` over time

### Chatbot Messages

Recommended fields:

- `id`
- `chatbot_conversation_id`
- `chatbot_id`
- `user_id`
- `role`
- `content`
- `provider`
- `provider_message_id`
- `input_tokens`
- `output_tokens`
- `metadata`
- timestamps

Behavior:

- `role` should at minimum support `user` and `assistant`
- every persisted message belongs to exactly one conversation
- token and provider fields can be nullable when not available
- `metadata` can hold structured OpenAI response details needed later for debugging

## Runtime Data Flow

### New Conversation Flow

1. Public client sends `POST /api/public/chat`
2. Request validates `embed_token`, `visitor_token`, `origin_host`, and `message`
3. Backend looks up the chatbot by `embed_token`
4. Backend rejects the request if `origin_host` does not exactly match the chatbot's saved domain
5. `ConversationManager` creates a new conversation when no valid `conversation_token` is present
6. Backend persists the incoming user message
7. `OpenAiChatRuntime` assembles model instructions from the chatbot's saved fields and recent message history
8. Backend calls OpenAI using the configured API key
9. Backend persists the assistant reply
10. Backend updates conversation OpenAI reference fields
11. `UsageLogger` increments the chatbot's daily usage rollup
12. API returns reply content and identifiers for the next turn

### Existing Conversation Flow

1. Public client sends the same endpoint with both `visitor_token` and `conversation_token`
2. `ConversationManager` resolves the conversation by chatbot, visitor token, and conversation token
3. Backend persists the new user message into the same conversation
4. `OpenAiChatRuntime` loads recent persisted messages and OpenAI reference data
5. Backend requests the next assistant reply from OpenAI
6. Backend stores the assistant message and updates conversation state
7. API returns the assistant reply and the same `conversation_token`

## Prompt And OpenAI Design

### OpenAI API Choice

The runtime should use the OpenAI `Responses` API.

The official documentation describes the Responses API as OpenAI's main response interface and documents request fields such as `model`, `input`, `instructions`, `previous_response_id`, and conversation support.

Sources:

- https://platform.openai.com/docs/api-reference/responses
- https://developers.openai.com/api/docs/guides/text

### Prompt Assembly

The runtime should assemble context from:

- chatbot `instructions`
- chatbot `welcome_message`
- chatbot `fallback_message`
- chatbot `tone`
- chatbot `company_context`
- saved FAQ rows
- recent conversation messages

Recommended instruction structure:

- first define the chatbot's identity and role
- then include the domain-specific behavioral instructions
- then include the FAQ and company context as trusted context
- then include conversation history
- then provide the latest user message

The runtime should be explicit that the assistant is answering on behalf of one domain-bound chatbot and should remain within the provided context when possible.

### Model Configuration

This slice should centralize model settings in config.

Recommended configurable values:

- API key
- model name
- timeout
- max output tokens
- temperature

The application code should read these values through `config()`, while `.env` can provide the underlying values. The user's current `OPEN_AI_KEY` can be mapped in config so the app uses the existing key name without direct `.env` reads in the runtime classes.

## Domain Validation Design

### Exact Host Matching

This slice uses exact host matching.

Rules:

- chatbot saved as `support.example.com` only answers requests from `support.example.com`
- `www.example.com` is not accepted unless the chatbot is saved with that exact host
- the validator should normalize case before comparing
- scheme and path are not part of the comparison; the comparison is host-to-host

This keeps enforcement simple and predictable for the first live runtime slice.

## Anonymous Visitor Identity

### Visitor Token Behavior

The client should provide a stable anonymous `visitor_token`.

Rules:

- the token represents one browser-level anonymous visitor
- the server should not require an email or login for runtime access
- the server should allow new conversations to start without a prior `conversation_token`
- the server should return a generated `conversation_token` for continued turns

This gives the future public widget a clean persistence contract without adding visitor account logic too early.

## Usage Logging

### Daily Rollup Updates

The existing `chatbot_usage_logs` table should be reused for successful replies.

Recommended behavior:

- one successful assistant reply increments `messages_count`
- a newly started conversation increments `conversations_count`
- token counts update from OpenAI usage data when available
- estimated cost is computed from the configured model pricing strategy or left at zero until pricing rules are formalized

If OpenAI usage details are missing for a response, message persistence should still succeed and the usage row should still update what is known safely.

## Error Handling

### Public API Responses

Recommended failure behavior:

- unknown `embed_token` returns `404`
- invalid payload returns `422`
- domain mismatch returns `403`
- missing `conversation_token` starts a new conversation
- invalid `conversation_token` for the given chatbot and visitor token returns `404`
- OpenAI upstream failure returns `502`

The public API should return safe, generic error messages and avoid exposing internal exception details.

### Persistence Safety

Rules:

- persist the user message before the OpenAI call only when the conversation has been resolved successfully
- do not persist an assistant message when the OpenAI call fails
- do not update OpenAI reference fields when no assistant response was produced
- usage logging should run only after the assistant reply is saved

## Security And Abuse Protection

### Public Endpoint Protection

This slice should include lightweight baseline protection:

- request validation on payload size
- route-level throttling
- exact-host validation
- embed-token lookup through server-owned tokens only

This slice does not need advanced abuse tooling yet, but it should not leave the public runtime unthrottled.

## Testing Strategy

### Feature Coverage

This slice should include feature tests for:

- valid public request creates a new conversation
- valid follow-up request continues an existing conversation
- exact-host validation blocks mismatched hosts
- unknown `embed_token` returns `404`
- user and assistant messages persist on success
- usage logs update on successful assistant replies
- OpenAI failure returns safe errors and does not persist assistant messages

### Unit-Style Coverage

Focused tests are recommended for:

- domain normalization and exact-match logic
- conversation creation and lookup behavior
- prompt assembly behavior for FAQs and company context
- usage aggregation updates

### External Dependency Strategy

Tests should fake or mock the OpenAI transport boundary rather than calling the real API.

This keeps the suite deterministic while still verifying:

- correct runtime orchestration
- correct persistence behavior
- correct error handling

## Recommended Build Order

1. add failing feature tests for public chat requests, domain enforcement, and persistence
2. add conversation and message schema plus models
3. add the public request, controller, and route
4. add domain validation and conversation management services
5. add the OpenAI runtime service wired through config
6. add usage logging updates for successful responses
7. verify focused tests and configuration behavior

## Explicit Deferrals

These items are intentionally deferred:

- public script endpoint
- hosted widget JavaScript
- frontend widget storage contract beyond returned tokens
- billing-aware usage enforcement
- visitor email capture
- moderation and transcript tooling
- admin conversation review
- queued background response generation

## Success Criteria

This slice is complete when:

- a valid public request can get a real OpenAI-backed assistant reply
- exact-host checks are enforced per chatbot
- anonymous visitor conversations persist across turns
- user and assistant messages are stored in conversation order
- successful replies update chatbot usage logs
- OpenAI failures return safe public errors without corrupting conversation state
